<?php

namespace App\Services\HRMS\Payroll;

/**
 * Shared payslip HTML for Classic, Modern and Compact templates.
 * Financial values come only from the supplied snapshot. PHP 7.4 compatible.
 * Markup is table-based so the existing TCPDF writer can paginate it.
 */
class PayslipTemplateRenderer
{
    const VERSION = '3';

    public function templates(): array
    {
        return array(
            'classic' => array('key' => 'classic', 'label' => 'Classic', 'summary' => 'Formal tabular salary slip.'),
            'modern' => array('key' => 'modern', 'label' => 'Modern', 'summary' => 'Branded layout with a clear net payable.'),
            'compact' => array('key' => 'compact', 'label' => 'Compact', 'summary' => 'Single-page statement with tight spacing.'),
            'template1' => array('key' => 'template1', 'label' => 'Standard Professional', 'summary' => 'Formal payslip with employee rows and pay tables.'),
            'template2' => array('key' => 'template2', 'label' => 'Modern Corporate', 'summary' => 'Branded layout with take-home and payment details.'),
            'template3' => array('key' => 'template3', 'label' => 'Detailed Breakdown', 'summary' => 'Salary statement with a full employee block.'),
            'template4' => array('key' => 'template4', 'label' => 'Minimal Payslip', 'summary' => 'Short slip with net pay and a small summary.'),
        );
    }

    public function normalizeKey($key): string
    {
        $key = strtolower(trim((string) $key));
        return isset($this->templates()[$key]) ? $key : 'classic';
    }

    public function render(string $template, array $data): string
    {
        $template = $this->normalizeKey($template);
        $data['template'] = $template;
        $marker = '<!--payslip-template:' . $template . ':' . self::VERSION . '-->';
        $logo = $this->logoMark($data);
        if ($template === 'template1') {
            return $marker . $logo . $this->layoutStandard($data);
        }
        if ($template === 'template2') {
            return $marker . $logo . $this->layoutCorporate($data);
        }
        if ($template === 'template3') {
            return $marker . $logo . $this->layoutDetailed($data);
        }
        if ($template === 'template4') {
            return $marker . $logo . $this->layoutMinimal($data);
        }
        if ($template === 'modern') {
            return $marker . $this->modern($data);
        }
        if ($template === 'compact') {
            return $marker . $this->compact($data);
        }
        return $marker . $this->classic($data);
    }

    private function logoMark(array $data): string
    {
        $src = trim((string) ($data['logo_src'] ?? ''));
        if ($src === '' || !is_file($src)) {
            return '';
        }
        return '<!--payslip-logo-file:' . base64_encode($src) . '-->';
    }

    private function logoImg(array $data): string
    {
        $src = trim((string) ($data['logo_src'] ?? ''));
        if ($src === '' || !is_file($src)) {
            return '';
        }
        return '<img src="' . htmlspecialchars(str_replace('\\', '/', $src), ENT_QUOTES, 'UTF-8') . '" width="42" height="42" />';
    }

    private function rupee($amount): string
    {
        return '₹' . $this->inr($amount);
    }

    private function moneyTable(string $title, array $rows, $total): string
    {
        $head = 'background:#16325c;color:#ffffff;padding:6px 8px;font-weight:700;font-size:11px;';
        $cell = 'border:1px solid #cbd5e1;padding:5px 8px;font-size:11px;';
        $foot = $cell . 'font-weight:700;background:#dde7f3;';
        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
            . '<tr><td colspan="2" style="' . $head . '">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        if (empty($rows)) {
            $html .= '<tr><td colspan="2" style="' . $cell . '">—</td></tr>';
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $html .= '<tr><td style="' . $cell . '">' . $this->lineName($row) . '</td><td align="right" style="' . $cell . 'text-align:right;">' . $this->lineAmount($row) . '</td></tr>';
        }
        return $html . '<tr><td style="' . $foot . '">Total ' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</td><td align="right" style="' . $foot . 'text-align:right;">' . $this->rupee($total) . '</td></tr></table>';
    }

    private function detailTable(array $pairs): string
    {
        $label = 'padding:3px 6px;font-size:11px;font-weight:700;width:34%;';
        $value = 'padding:3px 6px;font-size:11px;';
        $html = '<table width="100%" cellpadding="0" cellspacing="0">';
        foreach ($pairs as $name => $text) {
            $html .= '<tr><td style="' . $label . '">' . htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') . '</td><td style="' . $value . '">: ' . htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        return $html . '</table>';
    }

    private function layoutStandard(array $data): string
    {
        $e = $this->esc($data);
        $left = array(
            'Employee Name' => $this->text($data, 'employee_name'),
            'Employee ID' => $this->text($data, 'employee_code'),
            'Department' => $this->text($data, 'department'),
            'Designation' => $this->text($data, 'designation'),
            'Joining Date' => $this->text($data, 'doj'),
        );
        $right = array(
            'Working Days' => $this->text($data, 'working_days'),
            'Paid Days' => $this->text($data, 'payable_days'),
            'Leave Without Pay' => $this->text($data, 'lop_days'),
            'Payment Mode' => $this->text($data, 'payment_mode'),
            'Payment Status' => $this->text($data, 'payment_status'),
        );
        return '<div style="font-family:DejaVu Sans,sans-serif;color:#1e293b;font-size:11px;">'
            . $this->draftBanner($data)
            . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td width="50">' . $this->logoImg($data) . '</td><td style="font-size:16px;font-weight:700;color:#102542;">' . $e('company_name') . '</td><td align="right" style="font-size:10px;color:#334155;">' . $e('company_address') . '</td></tr></table>'
            . '<table width="100%" cellpadding="6" cellspacing="0" style="margin-top:8px;"><tr><td align="center" style="background:#16325c;color:#ffffff;font-weight:700;">PAYSLIP – ' . $e('period_label') . '</td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;"><tr><td width="50%" valign="top">' . $this->detailTable($left) . '</td><td width="50%" valign="top">' . $this->detailTable($right) . '</td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="4" style="margin-top:8px;"><tr><td width="50%" valign="top">' . $this->moneyTable('Earnings', array_values($data['earnings'] ?? array()), $data['gross'] ?? 0) . '</td><td width="50%" valign="top">' . $this->moneyTable('Deductions', array_values($data['deductions'] ?? array()), $data['deduction_total'] ?? 0) . '</td></tr></table>'
            . '<table width="100%" cellpadding="8" cellspacing="0" style="margin-top:8px;background:#e1f3e8;"><tr><td width="40%" align="center" style="color:#166534;font-weight:700;">NET SALARY PAYABLE<br /><span style="font-size:16px;">' . $this->rupee($data['net'] ?? 0) . '</span></td><td style="font-weight:700;">' . htmlspecialchars($this->inrWords($data['net'] ?? 0), ENT_QUOTES, 'UTF-8') . '</td></tr></table>'
            . $this->employerLine($data, 'padding:4px 6px;font-size:10px;')
            . $this->footer($data)
            . '</div>';
    }

    private function layoutCorporate(array $data): string
    {
        $e = $this->esc($data);
        $info = array(
            'Employee' => $this->text($data, 'employee_name'),
            'Employee ID' => $this->text($data, 'employee_code'),
            'Department' => $this->text($data, 'department'),
            'Designation' => $this->text($data, 'designation'),
            'Joining Date' => $this->text($data, 'doj'),
            'Working Days' => $this->text($data, 'working_days'),
            'Paid Days' => $this->text($data, 'payable_days'),
            'Leave Without Pay' => $this->text($data, 'lop_days'),
        );
        $pay = 'Mode: ' . $this->text($data, 'payment_mode')
            . '<br />Bank: ' . $this->text($data, 'bank_name')
            . '<br />Account: ' . $this->text($data, 'account_masked')
            . '<br />Status: ' . $this->text($data, 'payment_status');
        return '<div style="font-family:DejaVu Sans,sans-serif;color:#1e293b;font-size:11px;">'
            . $this->draftBanner($data)
            . '<table width="100%" cellpadding="8" cellspacing="0"><tr><td width="55%" style="background:#102a54;color:#ffffff;"><div style="font-size:18px;font-weight:700;">PAYSLIP</div><div>' . $e('period_label') . '</div></td><td align="right" style="font-size:16px;font-weight:700;color:#102542;">' . $this->logoImg($data) . ' ' . $e('company_name') . '</td></tr></table>'
            . '<table width="100%" cellpadding="6" cellspacing="0" style="margin-top:8px;background:#eef5fc;"><tr><td colspan="2" style="font-weight:700;color:#16325c;">Employee Information</td></tr><tr><td width="50%" valign="top">' . $this->detailTable(array_slice($info, 0, 4, true)) . '</td><td width="50%" valign="top">' . $this->detailTable(array_slice($info, 4, null, true)) . '</td></tr></table>'
            . '<table width="100%" cellpadding="8" cellspacing="4" style="margin-top:8px;"><tr><td width="50%" style="background:#e6f6ec;color:#166534;font-weight:700;">Total Earnings<br /><span style="font-size:16px;">' . $this->rupee($data['gross'] ?? 0) . '</span></td><td width="50%" style="background:#fce8eb;color:#b91c1c;font-weight:700;">Deductions<br /><span style="font-size:16px;">' . $this->rupee($data['deduction_total'] ?? 0) . '</span></td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="4" style="margin-top:4px;"><tr><td width="50%" valign="top">' . $this->moneyTable('Earnings Breakdown', array_values($data['earnings'] ?? array()), $data['gross'] ?? 0) . '</td><td width="50%" valign="top">' . $this->moneyTable('Deductions Breakdown', array_values($data['deductions'] ?? array()), $data['deduction_total'] ?? 0) . '</td></tr></table>'
            . '<table width="100%" cellpadding="8" cellspacing="0" style="margin-top:8px;background:#16325c;color:#ffffff;"><tr><td width="50%"><div style="font-size:10px;">TAKE HOME SALARY</div><div style="font-size:16px;font-weight:700;">' . $this->rupee($data['net'] ?? 0) . '</div></td><td><strong>Payment Details</strong><br />' . $pay . '</td></tr></table>'
            . $this->footer($data)
            . '</div>';
    }

    private function layoutDetailed(array $data): string
    {
        $e = $this->esc($data);
        $left = array(
            'Name' => $this->text($data, 'employee_name'),
            'Department' => $this->text($data, 'department'),
            'Designation' => $this->text($data, 'designation'),
        );
        $right = array(
            'Working Days' => $this->text($data, 'working_days'),
            'Paid Days' => $this->text($data, 'payable_days'),
            'Leave Without Pay' => $this->text($data, 'lop_days'),
            'Joining Date' => $this->text($data, 'doj'),
        );
        $foot = 'color:#ffffff;padding:8px;font-size:11px;';
        return '<div style="font-family:DejaVu Sans,sans-serif;color:#1e293b;font-size:11px;">'
            . $this->draftBanner($data)
            . '<table width="100%" cellpadding="8" cellspacing="0" style="background:#132c54;color:#ffffff;"><tr><td width="46">' . $this->logoImg($data) . '</td><td style="font-size:15px;font-weight:700;">' . $e('company_name') . '</td><td align="center"><div style="font-size:14px;font-weight:700;">Salary Statement</div><div style="font-size:10px;">' . $e('period_label') . ' | Employee ID: ' . $e('employee_code') . '</div></td></tr></table>'
            . '<table width="100%" cellpadding="4" cellspacing="0" style="margin-top:8px;"><tr><td colspan="2" style="background:#d9e6f4;color:#102542;font-weight:700;">EMPLOYEE DETAILS</td></tr><tr><td width="50%" valign="top">' . $this->detailTable($left) . '</td><td width="50%" valign="top">' . $this->detailTable($right) . '</td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="4" style="margin-top:8px;"><tr><td width="50%" valign="top">' . $this->moneyTable('Earnings', array_values($data['earnings'] ?? array()), $data['gross'] ?? 0) . '</td><td width="50%" valign="top">' . $this->moneyTable('Deductions', array_values($data['deductions'] ?? array()), $data['deduction_total'] ?? 0) . '</td></tr></table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;background:#132c54;"><tr>'
            . '<td align="center" style="' . $foot . '">Gross Earnings<br /><strong>' . $this->rupee($data['gross'] ?? 0) . '</strong></td>'
            . '<td align="center" style="' . $foot . '">Total Deductions<br /><strong>' . $this->rupee($data['deduction_total'] ?? 0) . '</strong></td>'
            . '<td align="center" style="' . $foot . 'color:#facc15;">Net Pay<br /><strong>' . $this->rupee($data['net'] ?? 0) . '</strong></td>'
            . '<td style="' . $foot . '">Payment Mode: ' . $e('payment_mode') . '<br />Payment Status: ' . $e('payment_status') . '</td>'
            . '</tr></table>'
            . $this->footer($data)
            . '</div>';
    }

    private function layoutMinimal(array $data): string
    {
        $e = $this->esc($data);
        $pill = trim((string) ($data['short_period'] ?? ''));
        if ($pill === '') {
            $pill = $this->text($data, 'period_label');
        }
        return '<div style="font-family:DejaVu Sans,sans-serif;color:#1e293b;font-size:11px;">'
            . $this->draftBanner($data)
            . '<table width="100%" cellpadding="4" cellspacing="0" style="border-bottom:1px solid #cbd5e1;"><tr><td width="50">' . $this->logoImg($data) . '</td><td style="font-size:16px;font-weight:700;color:#102542;">' . $e('company_name') . '</td><td align="right"><span style="background:#dce9f9;color:#16325c;font-weight:700;padding:4px 8px;">' . htmlspecialchars($pill, ENT_QUOTES, 'UTF-8') . '</span></td></tr></table>'
            . '<div style="text-align:center;padding:12px 0;"><div style="font-size:16px;font-weight:700;">' . $e('employee_name') . ' | ' . $e('employee_code') . '</div><div style="color:#475569;margin-top:3px;">' . $e('designation') . '</div></div>'
            . '<table width="100%" cellpadding="12" cellspacing="0" style="background:#16325c;color:#ffffff;"><tr><td align="center"><div style="font-size:22px;font-weight:700;">' . $this->rupee($data['net'] ?? 0) . '</div><div>Net salary credited</div></td></tr></table>'
            . '<table width="100%" cellpadding="8" cellspacing="0"><tr>'
            . '<td align="center">Gross Salary<br /><strong style="font-size:14px;">' . $this->rupee($data['gross'] ?? 0) . '</strong></td>'
            . '<td align="center">Deductions<br /><strong style="font-size:14px;">' . $this->rupee($data['deduction_total'] ?? 0) . '</strong></td>'
            . '<td align="center">Paid Days<br /><strong style="font-size:14px;">' . $e('payable_days') . '</strong></td>'
            . '</tr></table>'
            . '<div style="text-align:center;font-size:10px;color:#475569;">This is a computer-generated salary slip.</div>'
            . $this->footer($data)
            . '</div>';
    }

    public function sampleData(): array
    {
        return array(
            'sample' => true,
            'draft' => false,
            'company_name' => 'Sample Company',
            'company_address' => 'Sample address, sample city',
            'period_label' => '1-SEP-2026 TO 30-SEP-2026',
            'run_code' => 'SAMPLE',
            'employee_name' => 'Sample Employee',
            'employee_code' => 'EMP000',
            'department' => 'Sample Department',
            'designation' => 'Sample Role',
            'branch' => 'Sample Town',
            'pf_number' => 'SAMPLE-PF',
            'uan' => '100000000000',
            'esi_number' => 'SAMPLE-ESI',
            'doj' => '01-Apr-2024',
            'account_masked' => 'XXXXXX1234',
            'payment_mode' => 'Bank Transfer',
            'state' => 'Sample State',
            'town' => 'Sample Town',
            'working_days' => '26',
            'payable_days' => '26',
            'present_days' => '24',
            'absent_days' => '0',
            'lop_days' => '0',
            'overtime_minutes' => '0',
            'helpdesk_phone' => '',
            'helpdesk_email' => '',
            'helpdesk_hours' => '',
            'earnings' => array(
                array('name' => 'Basic', 'rate' => 30000, 'amount' => 30000),
                array('name' => 'HRA', 'rate' => 12000, 'amount' => 12000),
            ),
            'deductions' => array(
                array('name' => 'Employee PF', 'amount' => 1800),
            ),
            'employer' => array(
                array('name' => 'Employer PF', 'amount' => 1800),
            ),
            'gross' => 42000,
            'deduction_total' => 1800,
            'net' => 40200,
            'payment_reference' => '',
        );
    }

    public function inr($amount): string
    {
        $amount = round((float) $amount, 2);
        $negative = $amount < 0;
        $amount = abs($amount);
        $raw = number_format($amount, 2, '.', '');
        $parts = explode('.', $raw);
        $int = $parts[0];
        $dec = $parts[1];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest . ',' . $last3;
        }
        return ($negative ? '-' : '') . $int . '.' . $dec;
    }

    public function inrWords($amount): string
    {
        $amount = round((float) $amount, 2);
        if ($amount < 0) {
            return 'Negative ' . $this->inrWords(abs($amount));
        }
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        if ($paise === 100) {
            $rupees++;
            $paise = 0;
        }
        $text = $this->indianWords($rupees) . ' Rupees';
        if ($paise > 0) {
            $text .= ' and ' . $this->indianWords($paise) . ' Paise';
        }
        return $text . ' only';
    }

    private function classic(array $data): string
    {
        return $this->sheet($data, 'classic');
    }

    private function modern(array $data): string
    {
        return $this->sheet($data, 'modern');
    }

    private function compact(array $data): string
    {
        return $this->sheet($data, 'compact');
    }

    private function sheet(array $data, string $mode): string
    {
        $pad = $mode === 'compact' ? '3px 5px' : '5px 7px';
        $size = $mode === 'compact' ? '10px' : '11px';
        $headBg = $mode === 'modern' ? '#1e293b' : '#ffffff';
        $headColor = $mode === 'modern' ? '#ffffff' : '#111827';
        $e = $this->esc($data);
        $cell = 'border:1px solid #111827;padding:' . $pad . ';vertical-align:middle;';
        $label = $cell . 'font-weight:700;background:#f8fafc;';
        $html = '<div style="font-family:DejaVu Sans,sans-serif;color:#111827;font-size:' . $size . ';">'
            . $this->draftBanner($data)
            . '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0;">'
            . '<tr><td align="center" style="' . $cell . 'background:' . $headBg . ';color:' . $headColor . ';font-size:14px;font-weight:700;">' . $e('company_name') . '</td></tr>'
            . '<tr><td align="center" style="' . $cell . 'font-size:10px;">' . $e('company_address') . '</td></tr>'
            . '<tr><td align="center" style="' . $cell . 'font-weight:700;">SALARY SLIP FOR THE PERIOD ' . $e('period_label') . '</td></tr>'
            . '</table>'
            . '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:-1px;table-layout:fixed;">'
            . '<colgroup><col width="22%"><col width="28%"><col width="22%"><col width="28%"></colgroup>'
            . $this->pairRow('Employee Id', $e('employee_code'), 'PF No', $e('pf_number'), $label, $cell)
            . $this->pairRow('Employee Name', $e('employee_name'), 'UAN No', $e('uan'), $label, $cell)
            . $this->pairRow('Designation', $e('designation'), 'ESI No', $e('esi_number'), $label, $cell)
            . $this->pairRow('DOJ', $e('doj'), 'A/c No', $e('account_masked'), $label, $cell)
            . $this->pairRow('Mode of Pay', $e('payment_mode'), 'Payable Days', $e('payable_days'), $label, $cell)
            . $this->pairRow('State', $e('state'), 'Town', $e('town'), $label, $cell)
            . '</table>'
            . $this->componentTable($data, $cell)
            . $this->totalRow('Total Earnings', $this->inr($data['gross'] ?? 0), 'Total Deductions', $this->inr($data['deduction_total'] ?? 0), $cell)
            . '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:-1px;table-layout:fixed;">'
            . '<colgroup><col width="22%"><col width="28%"><col width="22%"><col width="28%"></colgroup>'
            . '<tr><td width="22%" style="' . $label . '">Net payment</td><td colspan="3" style="' . $cell . 'font-weight:700;">₹' . $this->inr($data['net'] ?? 0) . '</td></tr>'
            . '<tr><td width="22%" style="' . $label . '">In words</td><td colspan="3" style="' . $cell . '">' . htmlspecialchars($this->inrWords($data['net'] ?? 0), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . $this->pairRow('Helpdesk Number', $e('helpdesk_phone'), 'Helpdesk Email', $e('helpdesk_email'), $label, $cell)
            . '<tr><td width="22%" style="' . $label . '">Helpdesk Hours</td><td colspan="3" style="' . $cell . '">' . $e('helpdesk_hours') . '</td></tr>'
            . '</table>'
            . $this->employerLine($data, $cell)
            . $this->footer($data)
            . '</div>';
        return $html;
    }

    private function pairRow(string $l1, string $v1, string $l2, string $v2, string $label, string $cell): string
    {
        return '<tr>'
            . '<td width="22%" style="' . $label . '">' . htmlspecialchars($l1, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td width="28%" style="' . $cell . '">' . $v1 . '</td>'
            . '<td width="22%" style="' . $label . '">' . htmlspecialchars($l2, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td width="28%" style="' . $cell . '">' . $v2 . '</td>'
            . '</tr>';
    }

    private function componentTable(array $data, string $cell): string
    {
        $earnings = array_values($data['earnings'] ?? array());
        $deductions = array_values($data['deductions'] ?? array());
        $rows = max(count($earnings), count($deductions), 1);
        $head = $cell . 'font-weight:700;background:#f8fafc;text-align:left;';
        $html = '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:-1px;table-layout:fixed;">'
            . '<colgroup><col width="28%"><col width="14%"><col width="14%"><col width="28%"><col width="16%"></colgroup>'
            . '<tr>'
            . '<td width="28%" style="' . $head . '">Earning</td>'
            . '<td width="14%" style="' . $head . 'text-align:right;">Rate</td>'
            . '<td width="14%" style="' . $head . 'text-align:right;">Amount</td>'
            . '<td width="28%" style="' . $head . '">Deduction</td>'
            . '<td width="16%" style="' . $head . 'text-align:right;">Amount</td>'
            . '</tr>';
        for ($i = 0; $i < $rows; $i++) {
            $earn = isset($earnings[$i]) ? $earnings[$i] : null;
            $ded = isset($deductions[$i]) ? $deductions[$i] : null;
            $html .= '<tr>'
                . '<td width="28%" style="' . $cell . '">' . $this->lineName($earn) . '</td>'
                . '<td width="14%" align="right" style="' . $cell . 'text-align:right;">' . $this->lineRate($earn) . '</td>'
                . '<td width="14%" align="right" style="' . $cell . 'text-align:right;">' . $this->lineAmount($earn) . '</td>'
                . '<td width="28%" style="' . $cell . '">' . $this->lineName($ded) . '</td>'
                . '<td width="16%" align="right" style="' . $cell . 'text-align:right;">' . $this->lineAmount($ded) . '</td>'
                . '</tr>';
        }
        return $html . '</table>';
    }

    private function totalRow(string $l1, string $v1, string $l2, string $v2, string $cell): string
    {
        $strong = $cell . 'font-weight:700;background:#f8fafc;';
        return '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:-1px;table-layout:fixed;">'
            . '<colgroup><col width="28%"><col width="14%"><col width="14%"><col width="28%"><col width="16%"></colgroup>'
            . '<tr>'
            . '<td style="' . $strong . '">' . htmlspecialchars($l1, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td colspan="2" align="right" style="' . $strong . 'text-align:right;">₹' . $v1 . '</td>'
            . '<td style="' . $strong . '">' . htmlspecialchars($l2, ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td align="right" style="' . $strong . 'text-align:right;">₹' . $v2 . '</td>'
            . '</tr></table>';
    }

    private function lineName($row): string
    {
        if (!is_array($row)) {
            return '';
        }
        return htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    }

    private function lineRate($row): string
    {
        if (!is_array($row) || !isset($row['rate']) || $row['rate'] === '' || $row['rate'] === null) {
            return '';
        }
        return '₹' . $this->inr($row['rate']);
    }

    private function lineAmount($row): string
    {
        if (!is_array($row)) {
            return '';
        }
        return '₹' . $this->inr($row['amount'] ?? 0);
    }

    private function employerLine(array $data, string $cell): string
    {
        $rows = array_values($data['employer'] ?? array());
        if (empty($rows)) {
            return '';
        }
        $parts = array();
        foreach ($rows as $row) {
            $parts[] = $this->lineName($row) . ' ₹' . $this->inr($row['amount'] ?? 0);
        }
        return '<table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-top:-1px;">'
            . '<tr><td style="' . $cell . 'font-size:10px;">Employer contributions, not deducted from net pay: ' . implode(' · ', $parts) . '</td></tr></table>';
    }

    private function footer(array $data): string
    {
        $note = 'Generated from the saved payroll snapshot. The account number is masked.';
        if (!empty($data['sample'])) {
            $note = 'SAMPLE VALUES — this preview is not a payroll record and was not saved.';
        }
        return '<div style="margin-top:6px;font-size:9px;color:#4b5563;">' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</div>';
    }

    private function draftBanner(array $data): string
    {
        if (empty($data['draft'])) {
            return '';
        }
        return '<div style="margin-bottom:8px;padding:6px;border:2px solid #b45309;color:#92400e;font-weight:bold;text-align:center;letter-spacing:0.5px;">DRAFT — NOT FOR RELEASE</div>';
    }

    private function esc(array $data): callable
    {
        return function ($key) use ($data) {
            return htmlspecialchars($this->text($data, $key), ENT_QUOTES, 'UTF-8');
        };
    }

    private function text(array $data, string $key): string
    {
        $value = trim((string) ($data[$key] ?? ''));
        return $value !== '' ? $value : '—';
    }

    private function indianWords(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }
        $ones = array('', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen');
        $tens = array('', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety');
        $parts = array();
        $crore = (int) floor($number / 10000000);
        $number %= 10000000;
        $lakh = (int) floor($number / 100000);
        $number %= 100000;
        $thousand = (int) floor($number / 1000);
        $number %= 1000;
        $hundred = (int) floor($number / 100);
        $rest = $number % 100;
        if ($crore) {
            $parts[] = $this->belowHundred($crore, $ones, $tens) . ' Crore';
        }
        if ($lakh) {
            $parts[] = $this->belowHundred($lakh, $ones, $tens) . ' Lakh';
        }
        if ($thousand) {
            $parts[] = $this->belowHundred($thousand, $ones, $tens) . ' Thousand';
        }
        if ($hundred) {
            $parts[] = $ones[$hundred] . ' Hundred';
        }
        if ($rest) {
            $parts[] = $this->belowHundred($rest, $ones, $tens);
        }
        return trim(implode(' ', $parts));
    }

    private function belowHundred(int $number, array $ones, array $tens): string
    {
        if ($number < 20) {
            return $ones[$number];
        }
        $text = $tens[(int) floor($number / 10)];
        if ($number % 10) {
            $text .= ' ' . $ones[$number % 10];
        }
        return $text;
    }
}
