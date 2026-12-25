<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Reports\ReportService;

class ReportsApiController extends FinanceBaseController
{
    public function trialBalance()
    {
        return $this->run('trial');
    }

    public function profitAndLoss()
    {
        return $this->run('pl');
    }

    public function balanceSheet()
    {
        return $this->run('bs');
    }

    public function cashFlow()
    {
        return $this->run('cash');
    }

    public function book()
    {
        return $this->run('book');
    }

    public function ledger()
    {
        return $this->run('ledger');
    }

    public function outstanding()
    {
        return $this->run('outstanding');
    }

    public function stock()
    {
        return $this->run('stock');
    }

    public function exportCsv()
    {
        try {
            $context = $this->financeContext();
            $report = $this->build($context, (string) ($this->request->getGet('report') ?? 'trial'));
            $lines = array();
            $rows = isset($report['rows']) ? $report['rows'] : (isset($report['groups']) ? $report['groups'] : array());
            if ($rows) {
                $lines[] = implode(',', array_keys($rows[0]));
                foreach ($rows as $row) {
                    $cells = array();
                    foreach ($row as $value) {
                        $cells[] = '"' . str_replace('"', '""', (string) $value) . '"';
                    }
                    $lines[] = implode(',', $cells);
                }
            }
            return $this->response->setHeader('Content-Type', 'text/csv')->setBody(implode("\n", $lines));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function run($kind)
    {
        try {
            return $this->ok($this->build($this->financeContext(), $kind));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function build(array $context, $kind)
    {
        $reports = new ReportService();
        list($from, $to) = $reports->range($context);
        $from = (string) ($this->request->getGet('from') ?: $from);
        $to = (string) ($this->request->getGet('to') ?: $to);
        if ($kind === 'pl') {
            return $reports->profitAndLoss($context, $from, $to);
        }
        if ($kind === 'bs') {
            return $reports->balanceSheet($context, $from, $to);
        }
        if ($kind === 'cash') {
            return $reports->cashFlow($context, $from, $to);
        }
        if ($kind === 'book') {
            return array('rows' => $reports->book($context, (string) ($this->request->getGet('book') ?: 'day'), $from, $to));
        }
        if ($kind === 'ledger') {
            return array('rows' => $reports->ledgerVouchers($context, (int) $this->request->getGet('ledger_id'), $from, $to));
        }
        if ($kind === 'outstanding') {
            return array('rows' => $reports->outstanding($context, (string) ($this->request->getGet('party') ?: 'customer')));
        }
        if ($kind === 'stock') {
            return array('rows' => $reports->stockSummary($context));
        }
        return $reports->trialBalance($context, $from, $to);
    }
}
