<?php

namespace App\Services\HRMS\Payroll;

/**
 * Draws a saved payslip with the same browser templates used on the Templates page.
 * The page is what the employee prints with the browser Save as PDF.
 */
class PayslipBrowserDocument
{
    public function fragment(array $contract): string
    {
        return '<style>' . $this->css() . '</style><div class="pay-slip-paper">' . $this->paper($contract) . '</div>';
    }

    public function page(array $contract, string $title, bool $promptPrint): string
    {
        $safeTitle = $this->esc($title !== '' ? $title : 'Payslip');
        $print = $promptPrint
            ? '<script>window.addEventListener("load",function(){setTimeout(function(){window.print();},300);});</script>'
            : '';
        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $safeTitle . '</title><style>' . $this->css() . '</style></head><body>'
            . '<div class="pay-print-bar"><button type="button" onclick="window.print()">Save as PDF</button>'
            . '<span>In the print dialog, choose Save as PDF. This page uses the payslip template.</span></div>'
            . '<div class="pay-slip-paper pay-slip-sheet">' . $this->paper($contract) . '</div>'
            . $print . '</body></html>';
    }

    private function paper(array $contract): string
    {
        $key = strtolower(trim((string) ($contract['template'] ?? 'template1')));
        if ($key === 'template2') {
            return $this->template2($contract);
        }
        if ($key === 'template3') {
            return $this->template3($contract);
        }
        if ($key === 'template4') {
            return $this->template4($contract);
        }
        return $this->template1($contract);
    }

    private function template1(array $contract): string
    {
        $period = $this->monthYear($contract);
        $people = $this->employeeRows($this->detailPairs($contract, array(
            'Employee Name' => 'employee_name',
            'Employee ID' => 'employee_code',
            'Department' => 'department',
            'Designation' => 'designation',
            'Employment Type' => 'employment_type',
            'Joining Date' => 'doj',
            'Working Days' => 'working_days',
            'Paid Days' => 'payable_days',
            'Leave Without Pay' => 'lop_days',
            'Payment Mode' => 'payment_mode',
        )));
        return $this->wrap('tpl1', $contract, '<div class="tpl1-header"><div>' . $this->brand($contract) . '</div><div class="tpl1-company-meta">' . $this->companyMeta($contract) . '</div></div>'
            . '<div class="tpl1-banner">PAYSLIP' . ($period !== '' ? ' – ' . $this->esc($period) : '') . '</div>'
            . '<div class="tpl1-emp-grid">' . $people . '</div>'
            . '<div class="tpl1-tables">' . $this->salaryTable('Earnings', $contract, 'earnings', 'gross') . $this->salaryTable('Deductions', $contract, 'deductions', 'deduction_total') . '</div>'
            . '<div class="tpl1-net-box"><div class="tpl1-net-left"><div class="tpl1-net-label">NET SALARY PAYABLE</div><div class="tpl1-net-amount">' . $this->money($contract['net'] ?? 0) . '</div></div>'
            . '<div class="tpl1-net-words">' . $this->esc($this->rupeesInWords($contract['net'] ?? 0)) . '</div></div>');
    }

    private function template2(array $contract): string
    {
        $period = $this->monthYear($contract);
        $info = '';
        foreach ($this->detailPairs($contract, array(
            'Employee Name' => 'employee_name',
            'Employee ID' => 'employee_code',
            'Department' => 'department',
            'Designation' => 'designation',
            'Employment Type' => 'employment_type',
            'Joining Date' => 'doj',
            'Working Days' => 'working_days',
            'Paid Days' => 'payable_days',
            'Leave Without Pay' => 'lop_days',
        )) as $label => $value) {
            $info .= '<div class="tpl2-info-item"><span class="tpl2-info-label">' . $this->esc($label) . '</span><span>' . $this->esc($value) . '</span></div>';
        }
        $payBits = array();
        if (trim((string) ($contract['payment_mode'] ?? '')) !== '') {
            $payBits[] = 'Mode: ' . $this->esc((string) $contract['payment_mode']);
        }
        if (trim((string) ($contract['bank_name'] ?? '')) !== '') {
            $payBits[] = 'Bank: ' . $this->esc((string) $contract['bank_name']);
        }
        if (trim((string) ($contract['account_masked'] ?? '')) !== '') {
            $payBits[] = 'Account: ' . $this->esc((string) $contract['account_masked']);
        }
        if (trim((string) ($contract['payment_status'] ?? '')) !== '') {
            $payBits[] = 'Status: ' . $this->esc((string) $contract['payment_status']);
        }
        $right = $payBits ? '<strong>Payment Details</strong><br>' . implode('<br>', $payBits) : $this->esc($this->rupeesInWords($contract['net'] ?? 0));
        return $this->wrap('tpl2', $contract, '<div class="tpl2-header"><div class="tpl2-banner"><h2>PAYSLIP</h2><p>' . $this->esc($period !== '' ? $period : 'MONTH YEAR') . '</p></div><div class="tpl2-brand">' . $this->brand($contract) . '</div></div>'
            . '<div class="tpl2-body"><div class="tpl2-info-card"><h3 class="tpl2-info-title">Employee Information</h3><div class="tpl2-info-grid">' . $info . '</div></div>'
            . '<div class="tpl2-kpi-grid"><div class="tpl2-kpi earn"><div><div>Total Earnings</div><div class="tpl2-kpi-value">' . $this->money($contract['gross'] ?? 0) . '</div></div></div>'
            . '<div class="tpl2-kpi deduct"><div><div>Deductions</div><div class="tpl2-kpi-value">' . $this->money($contract['deduction_total'] ?? 0) . '</div></div></div></div>'
            . $this->miniBreakdown($contract)
            . '<div class="tpl2-takehome"><div><div>TAKE HOME SALARY</div><div class="tpl2-takehome-amount">' . $this->money($contract['net'] ?? 0) . '</div></div><div class="tpl2-takehome-right">' . $right . '</div></div></div>'
            . '<div class="tpl2-bottom-bar"></div>');
    }

    private function template3(array $contract): string
    {
        $period = $this->monthYear($contract);
        $code = trim((string) ($contract['employee_code'] ?? ''));
        $subtitle = array();
        if ($period !== '') {
            $subtitle[] = $period;
        }
        if ($code !== '') {
            $subtitle[] = 'Employee ID: ' . $code;
        }
        $left = $this->employeeRows($this->detailPairs($contract, array(
            'Employee Name' => 'employee_name',
            'Department' => 'department',
            'Designation' => 'designation',
        )));
        $right = $this->employeeRows($this->detailPairs($contract, array(
            'Employment Type' => 'employment_type',
            'Working Days' => 'working_days',
            'Paid Days' => 'payable_days',
            'Leave Without Pay' => 'lop_days',
            'Joining Date' => 'doj',
        )));
        $payMeta = '';
        if (trim((string) ($contract['payment_mode'] ?? '')) !== '') {
            $payMeta .= '<div>Payment Mode: ' . $this->esc((string) $contract['payment_mode']) . '</div>';
        }
        if (trim((string) ($contract['payment_status'] ?? '')) !== '') {
            $payMeta .= '<div>Payment Status: <span class="tpl3-paid-badge">' . $this->esc((string) $contract['payment_status']) . '</span></div>';
        }
        return $this->wrap('tpl3', $contract, '<div class="tpl3-header"><div>' . $this->brand($contract) . '</div><div class="tpl3-title"><h2>Salary Statement</h2>'
            . ($subtitle ? '<p>' . $this->esc(implode(' | ', $subtitle)) . '</p>' : '') . '</div></div>'
            . '<div class="tpl3-body"><div class="tpl3-section-bar">EMPLOYEE DETAILS</div><div class="tpl3-emp-grid"><div>' . $left . '</div><div>' . $right . '</div></div>'
            . '<div class="tpl1-tables">' . $this->salaryTable('Earnings', $contract, 'earnings', 'gross') . $this->salaryTable('Deductions', $contract, 'deductions', 'deduction_total') . '</div></div>'
            . '<div class="tpl3-footer-bar"><div class="tpl3-foot-col"><div>Gross Earnings</div><div class="tpl3-foot-val">' . $this->money($contract['gross'] ?? 0) . '</div></div>'
            . '<div class="tpl3-foot-col"><div>Total Deductions</div><div class="tpl3-foot-val">' . $this->money($contract['deduction_total'] ?? 0) . '</div></div>'
            . '<div class="tpl3-foot-col net"><div>Net Pay</div><div class="tpl3-foot-val">' . $this->money($contract['net'] ?? 0) . '</div></div>'
            . '<div class="tpl3-foot-col">' . $payMeta . '</div></div>');
    }

    private function template4(array $contract): string
    {
        $name = trim((string) ($contract['employee_name'] ?? ''));
        $code = trim((string) ($contract['employee_code'] ?? ''));
        $person = trim($name . ($name !== '' && $code !== '' ? ' | ' : '') . $code);
        $role = trim((string) ($contract['designation'] ?? ''));
        $days = $this->dayText($contract['payable_days'] ?? '');
        $extras = array();
        foreach (array(
            'Department' => 'department',
            'Joining Date' => 'doj',
            'Working Days' => 'working_days',
            'Leave Without Pay' => 'lop_days',
            'Payment Mode' => 'payment_mode',
            'Bank Name' => 'bank_name',
            'Bank Account Number' => 'account_masked',
        ) as $label => $key) {
            $value = $key === 'working_days' || $key === 'lop_days' ? $this->dayText($contract[$key] ?? '') : trim((string) ($contract[$key] ?? ''));
            if ($value !== '') {
                $extras[] = $this->esc($label) . ': ' . $this->esc($value);
            }
        }
        $pill = trim((string) ($contract['short_period'] ?? ''));
        if ($pill === '') {
            $pill = $this->monthYear($contract);
        }
        return $this->wrap('tpl4', $contract, '<div class="tpl4-inner"><div class="tpl4-header">' . $this->brand($contract)
            . ($pill !== '' ? '<div class="tpl4-pill">' . $this->esc($pill) . '</div>' : '') . '</div>'
            . '<div class="tpl4-person">' . ($person !== '' ? '<div class="tpl4-person-name">' . $this->esc($person) . '</div>' : '')
            . ($role !== '' ? '<div class="tpl4-person-role">' . $this->esc($role) . '</div>' : '')
            . ($extras ? '<div class="tpl4-extra">' . implode('<br>', $extras) . '</div>' : '') . '</div>'
            . '<div class="tpl4-hero"><div class="tpl4-hero-amount">' . $this->money($contract['net'] ?? 0) . '</div><div>Net salary credited</div></div>'
            . '<div class="tpl4-summary"><div><div>Gross Salary</div><div class="tpl4-sum-val">' . $this->money($contract['gross'] ?? 0) . '</div></div>'
            . '<div><div>Deductions</div><div class="tpl4-sum-val">' . $this->money($contract['deduction_total'] ?? 0) . '</div></div>'
            . ($days !== '' ? '<div><div>Paid Days</div><div class="tpl4-sum-val">' . $this->esc($days) . '</div></div>' : '')
            . '</div><div class="tpl4-footer">This is a computer-generated salary slip.</div></div><div class="tpl4-wave"></div>');
    }

    private function wrap(string $className, array $contract, string $inner): string
    {
        return '<article class="payslip-card ' . $className . '">' . $this->watermark($contract) . '<div class="payslip-content">' . $inner . '</div></article>';
    }

    private function brand(array $contract): string
    {
        $name = trim((string) ($contract['company_name'] ?? ''));
        if ($name === '') {
            $name = 'Company';
        }
        return '<div class="brand-lockup">' . $this->logo($contract, $name) . '<div><div class="brand-name">' . $this->esc($name) . '</div></div></div>';
    }

    private function logo(array $contract, string $name): string
    {
        $uri = trim((string) ($contract['logo_data_uri'] ?? ''));
        if ($uri !== '' && strpos($uri, 'data:image/') === 0) {
            return '<img class="brand-logo-img" src="' . $this->esc($uri) . '" alt="' . $this->esc($name) . ' logo">';
        }
        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
        if ($initial === '') {
            $initial = 'C';
        }
        return '<div class="brand-logo-fallback" aria-hidden="true">' . $this->esc($initial) . '</div>';
    }

    private function watermark(array $contract): string
    {
        $uri = trim((string) ($contract['logo_data_uri'] ?? ''));
        if ($uri !== '' && strpos($uri, 'data:image/') === 0) {
            return '<div class="payslip-watermark" aria-hidden="true"><img src="' . $this->esc($uri) . '" alt=""></div>';
        }
        $name = trim((string) ($contract['company_name'] ?? 'C'));
        $initial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 1));
        return '<div class="payslip-watermark" aria-hidden="true"><span>' . $this->esc($initial !== '' ? $initial : 'C') . '</span></div>';
    }

    private function companyMeta(array $contract): string
    {
        $address = trim((string) ($contract['company_address'] ?? ''));
        return $address !== '' ? $this->esc($address) : '';
    }

    private function salaryTable(string $title, array $contract, string $listKey, string $totalKey): string
    {
        $rows = $this->moneyLines($contract[$listKey] ?? array());
        if (!$rows) {
            $rows = array(array('name' => $title === 'Earnings' ? 'Gross earnings' : 'Deductions', 'amount' => (float) ($contract[$totalKey] ?? 0)));
        }
        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr><td>' . $this->esc((string) ($row['name'] ?? $title)) . '</td><td>' . $this->money($row['amount'] ?? 0) . '</td></tr>';
        }
        return '<table class="navy-table"><thead><tr><th>' . $this->esc($title) . '</th><th>Amount</th></tr></thead><tbody>' . $body
            . '</tbody><tfoot><tr><td>Total ' . $this->esc($title) . '</td><td>' . $this->money($contract[$totalKey] ?? 0) . '</td></tr></tfoot></table>';
    }

    private function miniBreakdown(array $contract): string
    {
        $earned = $this->moneyLines($contract['earnings'] ?? array());
        $deducted = $this->moneyLines($contract['deductions'] ?? array());
        $mini = function (array $items) {
            $html = '';
            foreach ($items as $item) {
                $html .= '<div class="tpl2-mini-row"><span>' . $this->esc((string) ($item['name'] ?? 'Amount')) . '</span><strong>' . $this->money($item['amount'] ?? 0) . '</strong></div>';
            }
            return $html !== '' ? $html : '<div class="tpl2-mini-row"><span>-</span></div>';
        };
        return '<div class="tpl2-mini-breakdown"><div class="tpl2-mini-box"><strong>Earnings Breakdown</strong>' . $mini($earned) . '</div><div class="tpl2-mini-box"><strong>Deductions Breakdown</strong>' . $mini($deducted) . '</div></div>';
    }

    private function employeeRows(array $pairs): string
    {
        $html = '';
        foreach ($pairs as $label => $value) {
            $html .= '<div class="tpl1-emp-row"><span>' . $this->esc($label) . '</span><span>:</span><span>' . $this->esc($value) . '</span></div>';
        }
        return $html;
    }

    private function detailPairs(array $contract, array $map): array
    {
        $pairs = array();
        foreach ($map as $label => $key) {
            $value = in_array($key, array('working_days', 'payable_days', 'lop_days'), true)
                ? $this->dayText($contract[$key] ?? '')
                : trim((string) ($contract[$key] ?? ''));
            if ($value !== '') {
                $pairs[$label] = $value;
            }
        }
        return $pairs;
    }

    private function moneyLines($rows): array
    {
        $lines = array();
        if (!is_array($rows)) {
            return $lines;
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($amount == 0.0) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? $row['label'] ?? 'Amount'));
            $lines[] = array('name' => $name !== '' ? $name : 'Amount', 'amount' => $amount);
        }
        return $lines;
    }

    private function monthYear(array $contract): string
    {
        $month = trim((string) ($contract['month_name'] ?? ''));
        $year = trim((string) ($contract['year_label'] ?? ''));
        $label = trim($month . ' ' . $year);
        if ($label !== '') {
            return $label;
        }
        return trim((string) ($contract['short_period'] ?? ''));
    }

    private function dayText($value): string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }
        if (!is_numeric($text)) {
            return $text;
        }
        $number = (float) $text;
        if (abs($number - round($number)) < 0.001) {
            return (string) (int) round($number);
        }
        return number_format($number, 2, '.', '');
    }

    private function money($amount): string
    {
        return '₹' . number_format((float) $amount, 2, '.', ',');
    }

    private function rupeesInWords($amount): string
    {
        $n = (int) floor(abs((float) $amount));
        if ($n === 0) {
            return 'Zero Rupees Only';
        }
        $parts = array();
        $crore = (int) floor($n / 10000000);
        $n %= 10000000;
        $lakh = (int) floor($n / 100000);
        $n %= 100000;
        $thousand = (int) floor($n / 1000);
        $n %= 1000;
        if ($crore) {
            $parts[] = $this->wordsUnderThousand($crore) . ' Crore';
        }
        if ($lakh) {
            $parts[] = $this->wordsUnderThousand($lakh) . ' Lakh';
        }
        if ($thousand) {
            $parts[] = $this->wordsUnderThousand($thousand) . ' Thousand';
        }
        if ($n) {
            $parts[] = $this->wordsUnderThousand($n);
        }
        return trim(implode(' ', $parts)) . ' Rupees Only';
    }

    private function wordsUnderThousand(int $num): string
    {
        $ones = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
        $tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
        $result = '';
        if ($num >= 100) {
            $result .= $ones[(int) floor($num / 100)] . ' Hundred ';
            $num %= 100;
        }
        if ($num >= 20) {
            $result .= $tens[(int) floor($num / 10)] . ' ';
            $num %= 10;
        }
        if ($num > 0) {
            $result .= $ones[$num] . ' ';
        }
        return trim($result);
    }

    private function esc($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private function css(): string
    {
        return 'body{margin:0;background:#eef2f6;color:#1e293b;font-family:Arial,sans-serif}'
            . '.pay-print-bar{display:flex;gap:12px;align-items:center;justify-content:center;padding:14px 16px;background:#102542;color:#fff;font-size:13px}'
            . '.pay-print-bar button{background:#fff;color:#102542;border:0;border-radius:6px;padding:8px 14px;font-weight:700;cursor:pointer}'
            . '.pay-slip-sheet{max-width:920px;margin:18px auto 28px;padding:12px}'
            . '.pay-slip-paper .payslip-card{position:relative;background:#fff;border:1px solid #d5dde7;border-radius:8px;overflow:hidden;color:#1e293b}'
            . '.pay-slip-paper .payslip-content{position:relative}'
            . '.pay-slip-paper .brand-lockup{display:flex;align-items:center;gap:10px}'
            . '.pay-slip-paper .brand-logo-img{width:46px;height:46px;border-radius:8px;object-fit:cover;background:#fff;flex:0 0 46px}'
            . '.pay-slip-paper .brand-logo-fallback{width:46px;height:46px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#111827;color:#fff;font-size:16px;font-weight:800;flex:0 0 46px}'
            . '.pay-slip-paper .payslip-watermark{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none;opacity:.07;z-index:0}'
            . '.pay-slip-paper .payslip-watermark img{width:220px;height:220px;object-fit:contain}'
            . '.pay-slip-paper .payslip-watermark span{font-size:92px;font-weight:800;color:#142f59}'
            . '.pay-slip-paper .brand-name{font-size:17px;font-weight:700;line-height:1.15;color:#102542}'
            . '.pay-slip-paper .tpl1{padding:22px 24px 18px}'
            . '.pay-slip-paper .tpl1-header,.pay-slip-paper .tpl4-header{display:flex;justify-content:space-between;align-items:center;gap:16px}'
            . '.pay-slip-paper .tpl1-company-meta{text-align:right;font-size:11.5px;line-height:1.5;color:#334155}'
            . '.pay-slip-paper .tpl1-banner{background:#16325c;color:#fff;text-align:center;font-size:16px;font-weight:700;letter-spacing:.4px;padding:9px 14px;margin:14px 0}'
            . '.pay-slip-paper .tpl1-emp-grid,.pay-slip-paper .tpl3-emp-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px 24px;margin-bottom:16px}'
            . '.pay-slip-paper .tpl1-emp-row{display:grid;grid-template-columns:128px 10px minmax(0,1fr);font-size:12.5px;line-height:1.45}'
            . '.pay-slip-paper .tpl1-tables{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px}'
            . '.pay-slip-paper .navy-table{width:100%;border-collapse:collapse;font-size:12.5px}'
            . '.pay-slip-paper .navy-table th{background:#16325c;color:#fff;padding:8px 10px;text-align:left}'
            . '.pay-slip-paper .navy-table td{padding:7px 10px;border:1px solid #cbd5e1}'
            . '.pay-slip-paper .navy-table tfoot td{background:#dde7f3;font-weight:700}'
            . '.pay-slip-paper .navy-table th:last-child,.pay-slip-paper .navy-table td:last-child{text-align:right}'
            . '.pay-slip-paper .tpl1-net-box{display:grid;grid-template-columns:1fr 1.2fr;align-items:center;background:#e1f3e8;border-radius:8px;padding:12px 18px}'
            . '.pay-slip-paper .tpl1-net-left{text-align:center;border-right:1px solid #9cc7ad;padding-right:14px}'
            . '.pay-slip-paper .tpl1-net-label{font-size:11px;font-weight:700;color:#166534}'
            . '.pay-slip-paper .tpl1-net-amount{font-size:24px;font-weight:700;color:#15803d}'
            . '.pay-slip-paper .tpl1-net-words{padding-left:16px;font-size:13px;font-weight:600;text-align:center}'
            . '.pay-slip-paper .tpl2-header{display:grid;grid-template-columns:1.15fr 1fr;align-items:center}'
            . '.pay-slip-paper .tpl2-banner{background:#102a54;color:#fff;padding:18px 28px 22px 24px}'
            . '.pay-slip-paper .tpl2-banner h2{margin:0;color:#fff;font-size:28px}'
            . '.pay-slip-paper .tpl2-banner p{margin:3px 0 0;color:#dbeafe}'
            . '.pay-slip-paper .tpl2-brand{padding:14px 20px;display:flex;justify-content:flex-end}'
            . '.pay-slip-paper .tpl2-body{padding:14px 22px 18px}'
            . '.pay-slip-paper .tpl2-info-card{background:#eef5fc;border-radius:8px;padding:14px 18px;margin-bottom:14px}'
            . '.pay-slip-paper .tpl2-info-title{margin:0 0 10px;font-size:14px;color:#16325c}'
            . '.pay-slip-paper .tpl2-info-grid,.pay-slip-paper .tpl2-kpi-grid,.pay-slip-paper .tpl2-mini-breakdown{display:grid;grid-template-columns:1fr 1fr;gap:8px 18px}'
            . '.pay-slip-paper .tpl2-info-item{display:flex;gap:8px;align-items:center;font-size:12.5px}'
            . '.pay-slip-paper .tpl2-info-label{min-width:110px;color:#475569;font-weight:600}'
            . '.pay-slip-paper .tpl2-kpi{display:flex;gap:12px;align-items:center;padding:14px 16px;border-radius:8px;margin-top:14px}'
            . '.pay-slip-paper .tpl2-kpi.earn{background:#e6f6ec;color:#166534}'
            . '.pay-slip-paper .tpl2-kpi.deduct{background:#fce8eb;color:#b91c1c}'
            . '.pay-slip-paper .tpl2-kpi-value{font-size:22px;font-weight:700}'
            . '.pay-slip-paper .tpl2-mini-box{border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;font-size:12px}'
            . '.pay-slip-paper .tpl2-mini-row{display:flex;justify-content:space-between;padding:3px 0}'
            . '.pay-slip-paper .tpl2-takehome{display:grid;grid-template-columns:1.1fr 1fr;background:#16325c;color:#fff;border-radius:8px;padding:14px 20px;margin-top:14px}'
            . '.pay-slip-paper .tpl2-takehome-amount{font-size:26px;font-weight:700}'
            . '.pay-slip-paper .tpl2-takehome-right{padding-left:18px;font-size:12px;line-height:1.45}'
            . '.pay-slip-paper .tpl3-header{display:grid;grid-template-columns:1fr 1.2fr;align-items:center;background:#132c54;color:#fff;padding:14px 20px}'
            . '.pay-slip-paper .tpl3-header .brand-name,.pay-slip-paper .tpl3-title h2{color:#fff;margin:0}'
            . '.pay-slip-paper .tpl3-title{text-align:center}'
            . '.pay-slip-paper .tpl3-body{padding:14px 20px 0}'
            . '.pay-slip-paper .tpl3-section-bar{background:#d9e6f4;color:#102542;font-size:13px;font-weight:700;padding:6px 12px;margin-bottom:10px}'
            . '.pay-slip-paper .tpl3-footer-bar{display:grid;grid-template-columns:repeat(3,1fr) 1.2fr;background:#132c54;color:#fff;padding:12px 16px;margin-top:14px}'
            . '.pay-slip-paper .tpl3-foot-col{text-align:center;padding:0 8px}'
            . '.pay-slip-paper .tpl3-foot-val{font-size:17px;font-weight:700}'
            . '.pay-slip-paper .tpl3-foot-col.net{color:#facc15}'
            . '.pay-slip-paper .tpl4-inner{padding:22px 26px 18px}'
            . '.pay-slip-paper .tpl4-header{padding-bottom:14px;border-bottom:1px solid #cbd5e1}'
            . '.pay-slip-paper .tpl4-pill{background:#dce9f9;color:#16325c;font-weight:700;font-size:13px;padding:7px 14px;border-radius:999px}'
            . '.pay-slip-paper .tpl4-person{text-align:center;padding:16px 0}'
            . '.pay-slip-paper .tpl4-person-name{font-size:20px;font-weight:700}'
            . '.pay-slip-paper .tpl4-hero{background:#16325c;color:#fff;text-align:center;border-radius:8px;padding:20px 16px}'
            . '.pay-slip-paper .tpl4-hero-amount{font-size:36px;font-weight:700}'
            . '.pay-slip-paper .tpl4-summary{display:grid;grid-template-columns:repeat(3,1fr);text-align:center;padding:16px 0}'
            . '.pay-slip-paper .tpl4-sum-val{font-size:18px;font-weight:700}'
            . '.pay-slip-paper .tpl4-person-role{margin-top:4px;font-size:13px;color:#475569}'
            . '.pay-slip-paper .tpl4-footer{text-align:center;font-size:12px;color:#475569}'
            . '.pay-slip-paper .tpl4-wave{height:12px;background:linear-gradient(90deg,#1d4ed8,#16325c)}'
            . '.pay-slip-paper .tpl4-extra{margin-top:8px;font-size:12px;color:#334155;line-height:1.5}'
            . '.pay-slip-paper .tpl3-paid-badge{display:inline-block;background:#dcfce7;color:#166534;border-radius:999px;padding:1px 8px;font-weight:700}'
            . '.pay-slip-paper .tpl2-bottom-bar{height:8px;background:#102a54}'
            . '@media print{.pay-print-bar{display:none !important}body{background:#fff}.pay-slip-sheet{max-width:none;margin:0;padding:0}.pay-slip-paper .payslip-card{border:0}}';
    }
}
