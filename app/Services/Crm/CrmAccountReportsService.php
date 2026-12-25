<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

class CrmAccountReportsService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function prospects(array $context, array $filters): array
    {
        if (!$this->model->tableExists('sales_accounts')) {
            return array('summary' => array(), 'rows' => array());
        }
        $b = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($b, $context);
        if ($this->model->db()->fieldExists('account_type', 'sales_accounts')) {
            $b->groupStart()
                ->where('account_type', 'Prospect')
                ->orWhere('account_type', '')
                ->orWhere('account_type IS NULL', null, false)
                ->groupEnd();
        }
        // Exclude commercial customers (Phase 3 rule)
        if ($this->model->db()->fieldExists('linked_customer_id', 'sales_accounts')) {
            $b->groupStart()->where('linked_customer_id IS NULL', null, false)->orWhere('linked_customer_id', 0)->groupEnd();
        }
        $b->orderBy('id', 'DESC')->limit(2000);
        $accounts = $b->get()->getResultArray();
        $out = array();
        foreach ($accounts as $a) {
            if ($this->isCustomer($a)) {
                continue;
            }
            $stats = $this->accountOppStats($context, (int) $a['id']);
            $out[] = array(
                'id' => (int) $a['id'],
                'account_no' => (string) ($a['account_no'] ?? ''),
                'name' => (string) ($a['name'] ?? ''),
                'owner_user_id' => (int) ($a['owner_user_id'] ?? 0),
                'open_opportunities' => $stats['open'],
                'pipeline_value' => $stats['pipeline'],
                'type' => (string) ($a['account_type'] ?? 'Prospect'),
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array('prospect_accounts' => count($out)),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function openOpps(array $context, array $filters): array
    {
        $data = $this->prospects($context, array_merge($filters, array('per_page' => 5000, 'page' => 1)));
        $rows = array_values(array_filter($data['rows'], function ($r) {
            return (int) ($r['open_opportunities'] ?? 0) > 0;
        }));
        // Also include Customer accounts with open opps without reclassifying prospects
        if ($this->model->tableExists('crm_opportunities')) {
            $b = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($b, $context);
            $b->where('account_id IS NOT NULL', null, false)
                ->where('status !=', 'Won')->where('status !=', 'Lost')
                ->where('stage !=', 'Won')->where('stage !=', 'Lost');
            $byAcc = array();
            foreach ($b->get()->getResultArray() as $o) {
                $aid = (int) $o['account_id'];
                if (!isset($byAcc[$aid])) {
                    $byAcc[$aid] = array('open' => 0, 'pipeline' => 0.0, 'next_close' => null);
                }
                $byAcc[$aid]['open']++;
                $byAcc[$aid]['pipeline'] += (float) ($o['expected_value'] ?? 0);
                $close = (string) ($o['expected_close'] ?? '');
                if ($close && ($byAcc[$aid]['next_close'] === null || $close < $byAcc[$aid]['next_close'])) {
                    $byAcc[$aid]['next_close'] = $close;
                }
            }
            $rows = array();
            foreach ($byAcc as $aid => $st) {
                $a = $this->model->db()->table('sales_accounts')->where('id', $aid)->get()->getRowArray();
                if (!$a) {
                    continue;
                }
                $rows[] = array(
                    'account_id' => $aid,
                    'name' => (string) ($a['name'] ?? ''),
                    'opportunity_count' => $st['open'],
                    'pipeline_value' => round($st['pipeline'], 2),
                    'owner_user_id' => (int) ($a['owner_user_id'] ?? 0),
                    'next_close_date' => $st['next_close'],
                    'is_customer' => $this->isCustomer($a),
                );
            }
        }
        $page = CrmReportFilterHelper::paginate($rows, $filters);
        return array(
            'summary' => array('accounts' => count($rows)),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    protected function isCustomer(array $a): bool
    {
        if (!empty($a['linked_customer_id'])) {
            return true;
        }
        return strcasecmp((string) ($a['account_type'] ?? ''), 'Customer') === 0;
    }

    protected function accountOppStats(array $context, int $accountId): array
    {
        $open = 0;
        $pipeline = 0.0;
        if ($accountId <= 0 || !$this->model->tableExists('crm_opportunities')) {
            return array('open' => 0, 'pipeline' => 0.0);
        }
        $b = $this->model->db()->table('crm_opportunities')->where('account_id', $accountId);
        foreach ($b->get()->getResultArray() as $o) {
            $st = strtolower((string) ($o['status'] ?? $o['stage'] ?? ''));
            if ($st === 'won' || $st === 'lost') {
                continue;
            }
            $open++;
            $pipeline += (float) ($o['expected_value'] ?? 0);
        }
        return array('open' => $open, 'pipeline' => round($pipeline, 2));
    }
}
