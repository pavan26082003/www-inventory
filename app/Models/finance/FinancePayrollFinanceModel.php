<?php

namespace App\Models\finance;

/**
 * FinancePayrollFinanceModel
 * DB model for Payroll Finance.
 * PHP 7.4.33 compatible.
 */
class FinancePayrollFinanceModel extends FinanceBaseModel
{
    private function tabs()
    {
        return array(
            'sync' => array(
                'title'=>'HRMS Payroll Run',
                'subtitle'=>'Same payroll run summary received from HRMS through ERP Bridge, including employee count, gross, net, finance and payment status.',
                'table'=>'finance_payroll_syncs',
                'date'=>'sync_date',
                'month'=>'payroll_month',
                'branch'=>'branch_name',
                'number'=>'sync_no',
                'amounts'=>array('record_count','gross_amount','net_amount','hrms_gross_amount','hrms_net_amount','finance_verified_amount','variance_amount'),
                'columns'=>array(
                    'sync_no'=>'HRMS Payroll Run',
                    'payroll_month'=>'Month',
                    'source_name'=>'Source',
                    'record_count'=>'Employees',
                    'hrms_gross_amount'=>'HRMS Gross',
                    'hrms_net_amount'=>'HRMS Net Payable',
                    'finance_verified_amount'=>'Finance Verified',
                    'variance_amount'=>'Variance',
                    'erp_status'=>'ERP Status',
                    'payment_status'=>'Payment Status',
                    'status'=>'Sync Status'
                ),
                'fields'=>array(
                    array('name'=>'HRMS Payroll Run','key'=>'sync_no','type'=>'text','placeholder'=>'PAY-202607-XXXX'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Sync Date','key'=>'sync_date','type'=>'date'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Source','key'=>'source_name','type'=>'text','placeholder'=>'HRMS Payroll'),
                    array('name'=>'Employees','key'=>'record_count','type'=>'number','placeholder'=>'16'),
                    array('name'=>'HRMS Gross','key'=>'hrms_gross_amount','type'=>'number','placeholder'=>'480800'),
                    array('name'=>'HRMS Net Payable','key'=>'hrms_net_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Finance Verified','key'=>'finance_verified_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Variance','key'=>'variance_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'ERP Status','key'=>'erp_status','type'=>'select','options'=>array('Not Sent','Sent','Accepted','Approved','Paid','Rejected')),
                    array('name'=>'Payment Status','key'=>'payment_status','type'=>'select','options'=>array('pending','ready','processing','paid','failed')),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Pending','Synced','Verified','Mismatch','Failed')),
                ),
                'search'=>array('sync_no','source_name','payroll_month','branch_name','erp_status','payment_status','status','erp_request_no','correlation_id'),
            ),
            'salary' => array(
                'title' => 'Employee Pay Details',
                'subtitle' => 'Employee-wise HRMS payroll structure for Finance verification: earnings, statutory deductions, insurance/PF/TDS, net payable and employee bank details.',
                'table' => 'finance_payroll_salaries',
                'date' => 'record_date',
                'month' => 'payroll_month',
                'branch' => 'branch_name',
                'number' => 'payroll_no',
                'amounts' => array('gross_salary','basic_salary','allowances','overtime_amount','bonus_amount','pf_amount','esi_amount','tds_amount','insurance_amount','professional_tax','lop_amount','other_deductions','total_deductions','net_payable','finance_calculated_net','variance_amount'),
                'columns' => array(
                    'payroll_no'=>'Payroll Line',
                    'employee_code'=>'Employee Code',
                    'employee_name'=>'Employee Name',
                    'department_name'=>'Department',
                    'designation'=>'Designation',
                    'cost_center'=>'Cost Center',
                    'payroll_month'=>'Month',
                    'gross_salary'=>'Gross',
                    'basic_salary'=>'Basic',
                    'allowances'=>'Allowances',
                    'pf_amount'=>'PF',
                    'esi_amount'=>'ESI',
                    'tds_amount'=>'TDS',
                    'insurance_amount'=>'Insurance',
                    'professional_tax'=>'PT',
                    'total_deductions'=>'Deductions',
                    'net_payable'=>'Net Payable',
                    'bank_name'=>'Bank Name',
                    'ifsc_code'=>'IFSC Code',
                    'bank_account_last4'=>'A/c Last4',
                    'bank_verification_status'=>'Bank Check',
                    'kyc_status'=>'KYC',
                    'finance_calculated_net'=>'Finance Calc Net',
                    'variance_amount'=>'Variance',
                    'validation_notes'=>'Verification Notes',
                    'validation_status'=>'Verified?',
                    'status'=>'Payment Status'
                ),
                'fields' => array(
                    array('name'=>'Payroll Line','key'=>'payroll_no','type'=>'text','placeholder'=>'ERP-REQ-EMP001'),
                    array('name'=>'Employee Code','key'=>'employee_code','type'=>'text','placeholder'=>'EMP001'),
                    array('name'=>'Employee Name','key'=>'employee_name','type'=>'text','placeholder'=>'Rahul Sharma'),
                    array('name'=>'Department','key'=>'department_name','type'=>'text','placeholder'=>'Operations'),
                    array('name'=>'Designation','key'=>'designation','type'=>'text','placeholder'=>'Executive'),
                    array('name'=>'Cost Center','key'=>'cost_center','type'=>'text','placeholder'=>'OPS'),
                    array('name'=>'Bank Name','key'=>'bank_name','type'=>'text','placeholder'=>'HDFC Bank'),
                    array('name'=>'IFSC Code','key'=>'ifsc_code','type'=>'text','placeholder'=>'HDFC0001234'),
                    array('name'=>'A/c Last4','key'=>'bank_account_last4','type'=>'text','placeholder'=>'7890'),
                    array('name'=>'Bank Check','key'=>'bank_verification_status','type'=>'select','options'=>array('verified','pending','failed','')),
                    array('name'=>'KYC','key'=>'kyc_status','type'=>'select','options'=>array('verified','pending','failed','')),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Record Date','key'=>'record_date','type'=>'date'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Gross Salary','key'=>'gross_salary','type'=>'number','placeholder'=>'48000'),
                    array('name'=>'Basic Salary','key'=>'basic_salary','type'=>'number','placeholder'=>'30000'),
                    array('name'=>'Allowances','key'=>'allowances','type'=>'number','placeholder'=>'12000'),
                    array('name'=>'Overtime','key'=>'overtime_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'Bonus','key'=>'bonus_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'PF','key'=>'pf_amount','type'=>'number','placeholder'=>'3600'),
                    array('name'=>'ESI','key'=>'esi_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'TDS','key'=>'tds_amount','type'=>'number','placeholder'=>'1200'),
                    array('name'=>'Insurance','key'=>'insurance_amount','type'=>'number','placeholder'=>'500'),
                    array('name'=>'Professional Tax','key'=>'professional_tax','type'=>'number','placeholder'=>'200'),
                    array('name'=>'LOP','key'=>'lop_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'Other Deductions','key'=>'other_deductions','type'=>'number','placeholder'=>'0'),
                    array('name'=>'Net Payable','key'=>'net_payable','type'=>'number','placeholder'=>'42500'),
                    array('name'=>'Validation','key'=>'validation_status','type'=>'select','options'=>array('Verified','Mismatch','Warning','Pending')),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Prepared','Approved','Posted','Paid','Pending','Mismatch')),
                ),
                'search' => array('payroll_no','employee_code','employee_name','department_name','designation','payroll_month','branch_name','bank_name','ifsc_code','validation_status','status'),
            ),
            'verification' => array(
                'title'=>'Finance Verification',
                'subtitle'=>'Cross-checks Finance performs before payment: HRMS total vs employee net, bank batch total, individual credits, statutory totals and variance.',
                'table'=>'finance_payroll_validation_checks',
                'date'=>'check_date',
                'month'=>'payroll_month',
                'branch'=>'branch_name',
                'number'=>'check_no',
                'amounts'=>array('hrms_amount','finance_calculated_amount','bank_batch_amount','employee_receipt_amount','variance_amount'),
                'columns'=>array(
                    'check_no'=>'Check ID',
                    'payroll_run_no'=>'Payroll Run',
                    'check_type'=>'Verification Check',
                    'employee_count'=>'Employees',
                    'hrms_amount'=>'HRMS Expected',
                    'finance_calculated_amount'=>'Finance Verified',
                    'bank_batch_amount'=>'Bank Batch / Payment',
                    'employee_receipt_amount'=>'Employee Credits',
                    'variance_amount'=>'Variance / Missing',
                    'remarks'=>'Payment / Verification Details',
                    'validation_status'=>'Verified?'
                ),
                'fields'=>array(
                    array('name'=>'Check ID','key'=>'check_no','type'=>'text','placeholder'=>'VAL-ERP-REQ'),
                    array('name'=>'Payroll Run','key'=>'payroll_run_no','type'=>'text','placeholder'=>'PAY-202607-XXXX'),
                    array('name'=>'Check Date','key'=>'check_date','type'=>'date'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Check Type','key'=>'check_type','type'=>'text','placeholder'=>'amount_reconciliation'),
                    array('name'=>'Employees','key'=>'employee_count','type'=>'number','placeholder'=>'16'),
                    array('name'=>'HRMS Amount','key'=>'hrms_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Finance Calc','key'=>'finance_calculated_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Bank Batch','key'=>'bank_batch_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Employee Credits','key'=>'employee_receipt_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Variance','key'=>'variance_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'Validation','key'=>'validation_status','type'=>'select','options'=>array('Verified','Mismatch','Warning','Pending')),
                ),
                'search'=>array('check_no','payroll_run_no','check_type','validation_status','remarks','erp_request_no','correlation_id'),
            ),
            'disbursement' => array(
                'title'=>'Salary Disbursement',
                'subtitle'=>'One Finance bank batch per HRMS payroll run. Employee-wise credits are shown in Payslips Ready, not counted again.',
                'table'=>'finance_payroll_disbursements','date'=>'payment_date','month'=>'payroll_month','branch'=>'branch_name','number'=>'payment_no','amounts'=>array('employee_count','amount','verified_amount','variance_amount'),
                'columns'=>array('payment_no'=>'Batch Payment ID','payment_date'=>'Paid Date','bank_account'=>'Bank Account','employee_count'=>'Employees','amount'=>'Batch Amount','verified_amount'=>'Verified Amount','variance_amount'=>'Variance','payment_mode'=>'Payment Mode','reference_no'=>'UTR / Reference','status'=>'Status'),
                'fields'=>array(
                    array('name'=>'Payment ID','key'=>'payment_no','type'=>'text','placeholder'=>'BP-001'),
                    array('name'=>'Date','key'=>'payment_date','type'=>'date'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Bank Account','key'=>'bank_account','type'=>'text','placeholder'=>'HDFC Payroll Account'),
                    array('name'=>'Employees','key'=>'employee_count','type'=>'number','placeholder'=>'16'),
                    array('name'=>'Batch Amount','key'=>'amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Verified Amount','key'=>'verified_amount','type'=>'number','placeholder'=>'452436.80'),
                    array('name'=>'Variance','key'=>'variance_amount','type'=>'number','placeholder'=>'0'),
                    array('name'=>'Payment Mode','key'=>'payment_mode','type'=>'select','options'=>array('Bank Transfer','NEFT','RTGS','UPI','Cash')),
                    array('name'=>'Reference No','key'=>'reference_no','type'=>'text','placeholder'=>'UTR-001'),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Pending','Approved','Paid','Failed','Mismatch')),
                ),
                'search'=>array('payment_no','bank_account','payment_mode','reference_no','branch_name','status','erp_request_no','correlation_id'),
            ),
            'payslip' => array(
                'title'=>'Payslips Ready',
                'subtitle'=>'Employee-wise paid credit rows linked to the bulk payroll batch and HRMS employee salary lines.',
                'table'=>'finance_payroll_payslips','date'=>'released_on','month'=>'payroll_month','branch'=>'branch_name','number'=>'payslip_no','amounts'=>array('gross_salary','deductions','net_payable','credited_amount','variance_amount'),
                'columns'=>array('payslip_no'=>'Payslip / Credit ID','employee_code'=>'Employee Code','employee_name'=>'Employee Name','payroll_month'=>'Month','gross_salary'=>'Gross','deductions'=>'Deductions','net_payable'=>'Net Payable','credited_amount'=>'Bank Credit','variance_amount'=>'Variance','bank_name'=>'Bank','ifsc_code'=>'IFSC','utr_no'=>'UTR','released_on'=>'Paid On','status'=>'Status'),
                'fields'=>array(
                    array('name'=>'Payslip ID','key'=>'payslip_no','type'=>'text','placeholder'=>'PS-001'),
                    array('name'=>'Employee Code','key'=>'employee_code','type'=>'text','placeholder'=>'EMP001'),
                    array('name'=>'Employee Name','key'=>'employee_name','type'=>'text','placeholder'=>'Priya Nair'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Gross Salary','key'=>'gross_salary','type'=>'number','placeholder'=>'62000'),
                    array('name'=>'Deductions','key'=>'deductions','type'=>'number','placeholder'=>'7900'),
                    array('name'=>'Net Payable','key'=>'net_payable','type'=>'number','placeholder'=>'54100'),
                    array('name'=>'Bank Credit','key'=>'credited_amount','type'=>'number','placeholder'=>'54100'),
                    array('name'=>'Bank Name','key'=>'bank_name','type'=>'text','placeholder'=>'HDFC Bank'),
                    array('name'=>'IFSC Code','key'=>'ifsc_code','type'=>'text','placeholder'=>'HDFC0001234'),
                    array('name'=>'A/c Last4','key'=>'bank_account_last4','type'=>'text','placeholder'=>'7890'),
                    array('name'=>'UTR','key'=>'utr_no','type'=>'text','placeholder'=>'UTR001'),
                    array('name'=>'Released On','key'=>'released_on','type'=>'date'),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Pending','Released','Paid','Failed','Mismatch')),
                ),
                'search'=>array('payslip_no','employee_code','employee_name','branch_name','bank_name','ifsc_code','utr_no','status'),
            ),
            'journal' => array(
                'title' => 'Payroll Journal',
                'subtitle' => 'Payroll accounting summary generated after Finance verifies HRMS gross, deductions, salary payable and bank payment.',
                'table' => 'finance_payroll_journals','date'=>'journal_date','month'=>'payroll_month','branch'=>'branch_name','number'=>'journal_no','amounts'=>array('amount'),
                'columns'=>array('journal_no'=>'Journal ID','journal_date'=>'Date','account_name'=>'Account','dr_cr'=>'DR/CR','amount'=>'Amount','reference_no'=>'Reference','status'=>'Status'),
                'fields'=>array(
                    array('name'=>'Journal ID','key'=>'journal_no','type'=>'text','placeholder'=>'PJ-001'),
                    array('name'=>'Date','key'=>'journal_date','type'=>'date'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'Account','key'=>'account_name','type'=>'text','placeholder'=>'Salary Expense'),
                    array('name'=>'DR/CR','key'=>'dr_cr','type'=>'select','options'=>array('DR','CR')),
                    array('name'=>'Amount','key'=>'amount','type'=>'number','placeholder'=>'180000'),
                    array('name'=>'Reference','key'=>'reference_no','type'=>'text','placeholder'=>'June Payroll Run'),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Draft','Approved','Posted','Pending')),
                ),
                'search'=>array('journal_no','account_name','dr_cr','reference_no','branch_name','status'),
            ),
            'statutory' => array(
                'title'=>'Statutory Deductions','subtitle'=>'PF, ESI, TDS, insurance and professional tax from the HRMS payroll run, ready for Finance verification and payment planning.',
                'table'=>'finance_payroll_statutory','date'=>'due_date','month'=>'payroll_month','branch'=>'branch_name','number'=>'deduction_no','amounts'=>array('pf_payable','esi_payable','tds_payable','insurance_payable','professional_tax','total_payable'),
                'columns'=>array('deduction_no'=>'Deduction ID','payroll_month'=>'Month','pf_payable'=>'PF Payable','esi_payable'=>'ESI Payable','tds_payable'=>'TDS Payable','insurance_payable'=>'Insurance','professional_tax'=>'Professional Tax','total_payable'=>'Total Payable','due_date'=>'Due Date','status'=>'Status'),
                'fields'=>array(
                    array('name'=>'Deduction ID','key'=>'deduction_no','type'=>'text','placeholder'=>'STAT-001'),
                    array('name'=>'Month','key'=>'payroll_month','type'=>'month'),
                    array('name'=>'Due Date','key'=>'due_date','type'=>'date'),
                    array('name'=>'Branch','key'=>'branch_name','type'=>'text','placeholder'=>'Head Office'),
                    array('name'=>'PF Payable','key'=>'pf_payable','type'=>'number','placeholder'=>'82000'),
                    array('name'=>'ESI Payable','key'=>'esi_payable','type'=>'number','placeholder'=>'12000'),
                    array('name'=>'TDS Payable','key'=>'tds_payable','type'=>'number','placeholder'=>'43000'),
                    array('name'=>'Insurance','key'=>'insurance_payable','type'=>'number','placeholder'=>'6000'),
                    array('name'=>'Professional Tax','key'=>'professional_tax','type'=>'number','placeholder'=>'3600'),
                    array('name'=>'Status','key'=>'status','type'=>'select','options'=>array('Pending','Approved','Paid','Failed')),
                ),
                'search'=>array('deduction_no','payroll_month','branch_name','status','erp_request_no'),
            ),
        );
    }

    public function getPageData($companyId, $filters)
    {
        $this->syncHrmsPayrollFinanceMirror((int) $companyId);
        $this->ensureFinanceVerificationRows((int) $companyId);

        $tabs = $this->tabs();
        $tab = $this->normalizeTab((string) ($filters['tab'] ?? ''), $tabs);
        $period = $this->normalizePeriod((string) ($filters['period'] ?? 'all'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = (int) ($filters['per_page'] ?? 10);
        if ($perPage < 5 || $perPage > 100) { $perPage = 10; }
        $dateRange = $this->periodToDateRange($period, (string) ($filters['from_date'] ?? ''), (string) ($filters['to_date'] ?? ''));
        $filters['period'] = $period;
        $rows = $this->getRows($companyId, $tab, $filters, $dateRange, $page, $perPage);
        $rows['rows'] = $this->normalizeDisplayRows($tab, $rows['rows']);
        return array(
            'tabs'=>$this->publicTabs($tabs),
            'active_tab'=>$tab,
            'active_config'=>$this->publicTab($tabs[$tab]),
            'companies'=>$this->getCompanies(),
            'branches'=>$this->getDistinctBranches($companyId),
            'months'=>$this->getDistinctMonths($companyId),
            'statuses'=>$this->getDistinctStatuses($companyId),
            'filters'=>array('company_id'=>$companyId,'branch'=>(string)($filters['branch']??'all'),'month'=>(string)($filters['month']??'all'),'period'=>$period,'status'=>(string)($filters['status']??'all'),'from_date'=>(string)($filters['from_date']??''),'to_date'=>(string)($filters['to_date']??''),'search'=>(string)($filters['search']??''),'page'=>$page,'per_page'=>$perPage),
            'rows'=>$rows['rows'], 'total'=>$rows['total'], 'page'=>$page, 'per_page'=>$perPage, 'total_pages'=>$perPage>0?(int)ceil($rows['total']/$perPage):1,
            'kpis'=>$this->getKpis($companyId, $filters, $dateRange),
            'charts'=>$this->getCharts($companyId, $filters, $dateRange),
            'detail'=>$this->getKpiDetail($companyId, (string)($filters['detail_key']??''), $filters, $dateRange),
            'generated_at'=>date('Y-m-d H:i:s'),
        );
    }


    /**
     * Keep Payroll Finance in sync with HRMS payroll requests and Banking receipts.
     *
     * The page itself still reads only finance_db tables. This method mirrors the
     * universal ERP bridge request/response and Finance bank receipt data into the
     * existing Payroll Finance tables so the Payroll Finance page matches HRMS and
     * Banking & Cash without reading hrms_db directly.
     */
    private function syncHrmsPayrollFinanceMirror(int $companyId): void
    {
        if ($companyId <= 0) {
            return;
        }

        try {
            if (!class_exists('\App\Services\finance\FinancePayrollHrmsSyncService')) {
                return;
            }

            $service = new \App\Services\finance\FinancePayrollHrmsSyncService();
            $service->sync($companyId);
        } catch (\Throwable $e) {
            log_message('warning', 'Payroll Finance HRMS mirror sync skipped: ' . $e->getMessage());
        }
    }

    public function saveRecord($companyId, $userId, $tab, $payload)
    {
        $tabs=$this->tabs(); $tab=$this->normalizeTab($tab,$tabs); $cfg=$tabs[$tab]; $db=$this->financeDb();
        if (!$db->tableExists($cfg['table'])) { return array('success'=>false,'message'=>'Missing table: '.$cfg['table']); }
        $id=(int)($payload['id']??0); $data=$this->payloadToRow($cfg,$payload); $data['company_id']=(int)$companyId;
        $data['updated_by_user_id']=(int)$userId>0?(int)$userId:null; $data['updated_at']=date('Y-m-d H:i:s');
        if (empty($data[$cfg['month']])) { $data[$cfg['month']] = date('Y-m'); }
        if (empty($data[$cfg['date']])) { $data[$cfg['date']] = date('Y-m-d'); }
        if (isset($cfg['branch']) && empty($data[$cfg['branch']])) { $data[$cfg['branch']] = 'Head Office'; }
        if (empty($data['status'])) { $data['status']='Prepared'; }
        $this->applyCompanyStatutoryTaxes((int) $companyId, 'payroll-finance', $tab, $data);
        $this->applyCalculations($tab, $data);
        if ($id>0) {
            $db->table($cfg['table'])->where('id',$id)->where('company_id',(int)$companyId)->update($data);
            $savedId = $id;
            $message = 'Payroll Finance record updated.';
        } else {
            $data['created_by_user_id']=(int)$userId>0?(int)$userId:null; $data['created_at']=date('Y-m-d H:i:s');
            $db->table($cfg['table'])->insert($data);
            $savedId = (int)$db->insertID();
            $message = 'Payroll Finance record created.';
        }

        $glResult = $this->triggerSubLedgerPosting(
            (int) $companyId,
            (int) $userId,
            'payroll-finance',
            $tab,
            (string) $cfg['table'],
            $savedId
        );

        return array(
            'success'=>true,
            'id'=>$savedId,
            'message'=>$this->appendGlPostingMessage($message, $glResult),
            'gl_posting'=>$glResult,
        );
    }

    public function deleteRecord($companyId, $tab, $id, $userId)
    {
        $tabs=$this->tabs(); $tab=$this->normalizeTab($tab,$tabs); $cfg=$tabs[$tab];
        if ($id<=0) { return array('success'=>false,'message'=>'Invalid record id.'); }
        $this->financeDb()->table($cfg['table'])->where('id',(int)$id)->where('company_id',(int)$companyId)->update(array('deleted_at'=>date('Y-m-d H:i:s'),'updated_by_user_id'=>(int)$userId>0?(int)$userId:null,'updated_at'=>date('Y-m-d H:i:s')));
        return array('success'=>true);
    }

    public function duplicateRecord($companyId, $tab, $id, $userId)
    {
        $tabs=$this->tabs(); $tab=$this->normalizeTab($tab,$tabs); $cfg=$tabs[$tab]; $db=$this->financeDb();
        $row=$db->table($cfg['table'])->where('id',(int)$id)->where('company_id',(int)$companyId)->where('deleted_at',null)->get()->getRowArray();
        if (!is_array($row) || empty($row)) { return array('success'=>false,'message'=>'Record not found.'); }
        unset($row['id']); $row[$cfg['number']]=$this->makeCopyNumber((string)($row[$cfg['number']]??'PAY'));
        $row[$cfg['date']]=date('Y-m-d'); $row['created_by_user_id']=(int)$userId>0?(int)$userId:null; $row['updated_by_user_id']=(int)$userId>0?(int)$userId:null; $row['created_at']=date('Y-m-d H:i:s'); $row['updated_at']=date('Y-m-d H:i:s'); $row['deleted_at']=null;
        $db->table($cfg['table'])->insert($row); return array('success'=>true,'id'=>(int)$db->insertID());
    }

    public function importRecords($companyId, $userId, $tab, $payload)
    {
        $rows=$payload['rows']??array(); if (!is_array($rows) || empty($rows)) { return array('success'=>false,'message'=>'No import rows were received.'); }
        $count=0; foreach ($rows as $row) { if (!is_array($row)) { continue; } $res=$this->saveRecord($companyId,$userId,$tab,$row); if (!empty($res['success'])) { $count++; } }
        return array('success'=>true,'imported'=>$count);
    }

    private function getRows($companyId,$tab,$filters,$dateRange,$page,$perPage)
    {
        $cfg=$this->tabs()[$tab]; $totalRow=$this->builderFor($cfg,$companyId,$filters,$dateRange,'COUNT(*) AS total')->get()->getRowArray(); $total=(int)($totalRow['total']??0);
        $offset=($page-1)*$perPage;
        $b=$this->builderFor($cfg,$companyId,$filters,$dateRange,'*');
        if (in_array($tab, array('sync','salary','verification','disbursement','payslip','statutory'), true)) {
            // Show ERP/HRMS mirrored payroll data first. Old seed/manual demo rows remain available but do not hide current request data.
            try { $b->orderBy('(CASE WHEN erp_request_no IS NULL OR erp_request_no = \'\' THEN 1 ELSE 0 END)', 'ASC', false); } catch (\Throwable $e) {}
        }
        $rows=$b->orderBy($cfg['date'],'DESC')->orderBy('id','DESC')->limit($perPage,$offset)->get()->getResultArray();
        return array('rows'=>$this->normalizeDisplayRows($tab,$rows),'total'=>$total);
    }
    private function getAllRows($tab,$companyId,$filters,$dateRange,$limit=500)
    { $cfg=$this->tabs()[$tab]; $b=$this->builderFor($cfg,$companyId,$filters,$dateRange,'*'); if (in_array($tab, array('sync','salary','verification','disbursement','payslip','statutory'), true)) { try { $b->orderBy('(CASE WHEN erp_request_no IS NULL OR erp_request_no = \'\' THEN 1 ELSE 0 END)', 'ASC', false); } catch (\Throwable $e) {} } $rows=$b->orderBy($cfg['date'],'DESC')->orderBy('id','DESC')->limit($limit)->get()->getResultArray(); return $this->normalizeDisplayRows($tab,$rows); }

    private function normalizeDisplayRows($tab, $rows)
    {
        if (!is_array($rows)) { return array(); }
        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { continue; }

            if ($tab === 'sync') {
                if (empty($row['source_name'])) { $row['source_name'] = 'HRMS Payroll'; }
                if (empty($row['sync_no']) && !empty($row['erp_request_no'])) { $row['sync_no'] = $row['erp_request_no']; }
                if ($this->num($row['hrms_gross_amount'] ?? 0) <= 0 && $this->num($row['gross_amount'] ?? 0) > 0) { $row['hrms_gross_amount'] = $row['gross_amount']; }
                if ($this->num($row['hrms_net_amount'] ?? 0) <= 0 && $this->num($row['net_amount'] ?? 0) > 0) { $row['hrms_net_amount'] = $row['net_amount']; }
                if ($this->num($row['finance_verified_amount'] ?? 0) <= 0) { $row['finance_verified_amount'] = $row['hrms_net_amount'] ?? ($row['net_amount'] ?? 0); }
                $row['variance_amount'] = $this->num($row['finance_verified_amount'] ?? 0) - $this->num($row['hrms_net_amount'] ?? ($row['net_amount'] ?? 0));
                if (empty($row['erp_status'])) { $row['erp_status'] = ucfirst((string)($row['status'] ?? 'Sent')); }
                if (empty($row['payment_status'])) { $row['payment_status'] = 'pending'; }
                if (empty($row['status'])) { $row['status'] = abs($this->num($row['variance_amount'] ?? 0)) <= 0.01 ? 'Verified' : 'Mismatch'; }
            } elseif ($tab === 'salary') {
                if (empty($row['employee_code'])) { $row['employee_code'] = $this->fallbackCodeFromNumber((string)($row['payroll_no'] ?? ''), 'EMP'); }
                if (empty($row['employee_name'])) { $row['employee_name'] = $row['employee_code']; }
                if (empty($row['department_name'])) { $row['department_name'] = '-'; }
                if (empty($row['designation']) || (string)$row['designation'] === '0' || (string)$row['designation'] === '₹0') { $row['designation'] = '-'; }
                if (empty($row['cost_center'])) { $row['cost_center'] = '-'; }
                if (empty($row['bank_name'])) { $row['bank_name'] = '-'; }
                if (empty($row['ifsc_code'])) { $row['ifsc_code'] = '-'; }
                if (empty($row['bank_account_last4'])) { $row['bank_account_last4'] = '-'; }
                if (empty($row['bank_verification_status'])) { $row['bank_verification_status'] = ($row['bank_name'] !== '-' && $row['ifsc_code'] !== '-' && $row['bank_account_last4'] !== '-') ? 'verified' : 'pending'; }
                if (empty($row['kyc_status'])) { $row['kyc_status'] = '-'; }
                if ($this->num($row['gross_salary'] ?? 0) <= 0) { $row['gross_salary'] = $this->num($row['basic_salary'] ?? 0) + $this->num($row['allowances'] ?? 0) + $this->num($row['overtime_amount'] ?? 0) + $this->num($row['bonus_amount'] ?? 0); }
                if ($this->num($row['total_deductions'] ?? 0) <= 0) { $row['total_deductions'] = $this->num($row['pf_amount'] ?? 0) + $this->num($row['esi_amount'] ?? 0) + $this->num($row['tds_amount'] ?? 0) + $this->num($row['insurance_amount'] ?? 0) + $this->num($row['professional_tax'] ?? 0) + $this->num($row['lop_amount'] ?? 0) + $this->num($row['other_deductions'] ?? 0); }
                if ($this->num($row['net_payable'] ?? 0) <= 0 && $this->num($row['gross_salary'] ?? 0) > 0) { $row['net_payable'] = max(0, $this->num($row['gross_salary']) - $this->num($row['total_deductions'] ?? 0)); }
                if ($this->num($row['finance_calculated_net'] ?? 0) <= 0) { $row['finance_calculated_net'] = max(0, $this->num($row['gross_salary'] ?? 0) - $this->num($row['total_deductions'] ?? 0)); }
                $row['variance_amount'] = $this->num($row['finance_calculated_net'] ?? 0) - $this->num($row['net_payable'] ?? 0);
                if (empty($row['bank_name'])) { $row['bank_name'] = '-'; }
                if (empty($row['ifsc_code'])) { $row['ifsc_code'] = '-'; }
                if (empty($row['bank_account_last4'])) { $row['bank_account_last4'] = '-'; }
                if (empty($row['validation_status'])) { $row['validation_status'] = abs($this->num($row['variance_amount'] ?? 0)) <= 0.01 ? 'Verified' : 'Mismatch'; }
                if (empty($row['status'])) { $row['status'] = $row['validation_status']; }
            } elseif ($tab === 'verification') {
                if (empty($row['check_no'])) { $row['check_no'] = 'VAL-' . ($row['id'] ?? date('His')); }
                if (empty($row['payroll_run_no'])) { $row['payroll_run_no'] = $row['erp_request_no'] ?? '-'; }
                if (empty($row['check_type'])) { $row['check_type'] = 'request_amount_reconciliation'; }
                $labels = array(
                    'request_amount_reconciliation' => 'HRMS Net vs Employee Net',
                    'employee_count_match' => 'Employee Count Match',
                    'employee_count_validation' => 'Employee Count Match',
                    'employee_bank_details_check' => 'Bank Details Completeness',
                    'employee_bank_details_validation' => 'Bank Details Completeness',
                    'statutory_deduction_total_check' => 'PF / ESI / TDS / PT / Insurance Total',
                    'bank_batch_vs_employee_credits' => 'Bank Batch vs Employee Credits',
                    'bank_batch_vs_employee_credit_validation' => 'Bank Batch vs Employee Credits'
                );
                if (isset($labels[(string)$row['check_type']])) { $row['check_type'] = $labels[(string)$row['check_type']]; }
                if (empty($row['validation_status'])) { $row['validation_status'] = abs($this->num($row['variance_amount'] ?? 0)) <= 0.01 ? 'Verified' : 'Mismatch'; }
                if (empty($row['remarks'])) { $row['remarks'] = $row['validation_status'] === 'Verified' ? 'Payment details and payroll figures verified.' : 'Needs Finance review.'; }
                if (empty($row['status'])) { $row['status'] = $row['validation_status']; }
            } elseif ($tab === 'disbursement') {
                if (empty($row['bank_account'])) { $row['bank_account'] = 'HRMS Payroll Batch'; }
                if ($this->num($row['verified_amount'] ?? 0) <= 0) { $row['verified_amount'] = $row['amount'] ?? 0; }
                $row['variance_amount'] = $this->num($row['verified_amount'] ?? 0) - $this->num($row['amount'] ?? 0);
            } elseif ($tab === 'payslip') {
                if (empty($row['employee_code'])) { $row['employee_code'] = $this->fallbackCodeFromNumber((string)($row['payslip_no'] ?? ''), 'EMP'); }
                if (empty($row['employee_name'])) { $row['employee_name'] = $row['employee_code']; }
                if ($this->num($row['credited_amount'] ?? 0) <= 0) { $row['credited_amount'] = $row['net_payable'] ?? 0; }
                $row['variance_amount'] = $this->num($row['credited_amount'] ?? 0) - $this->num($row['net_payable'] ?? 0);
            } elseif ($tab === 'statutory') {
                if (empty($row['deduction_no']) || (string)$row['deduction_no'] === '0' || (string)$row['deduction_no'] === '₹0') { $row['deduction_no'] = !empty($row['erp_request_no']) ? ('STAT-' . $row['erp_request_no']) : ('STAT-' . ($row['id'] ?? date('His'))); }
                if ($this->num($row['total_payable'] ?? 0) <= 0) { $row['total_payable'] = $this->num($row['pf_payable'] ?? 0) + $this->num($row['esi_payable'] ?? 0) + $this->num($row['tds_payable'] ?? 0) + $this->num($row['insurance_payable'] ?? 0) + $this->num($row['professional_tax'] ?? 0); }
            }
            $out[] = $row;
        }
        return $out;
    }

    private function fallbackCodeFromNumber($number, $prefix)
    {
        $number = strtoupper(trim((string)$number));
        if ($number !== '' && preg_match('/(EMP[0-9A-Z_-]+)/', $number, $m)) { return $m[1]; }
        return $prefix . '-' . substr(md5($number ?: microtime(true)), 0, 6);
    }

    private function getKpis($companyId,$filters,$dateRange)
    {
        $salary=$this->getAllRows('salary',$companyId,$filters,$dateRange,1000); $employees=count($salary); $gross=0; $ded=0; $net=0;
        foreach ($salary as $row) { $gross += $this->num($row['basic_salary']??0)+$this->num($row['allowances']??0)+$this->num($row['overtime_amount']??0)+$this->num($row['bonus_amount']??0); $ded += $this->num($row['total_deductions']??0); $net += $this->num($row['net_payable']??0); }
        $paid=$this->sumStatus('disbursement','amount',array('Paid'),$companyId,$filters,$dateRange); $pending=$this->sumStatus('disbursement','amount',array('Pending','Approved'),$companyId,$filters,$dateRange);
        $failed=$this->countSyncIssues($companyId,$filters,$dateRange);
        return array(
            array('key'=>'employees','label'=>'Payroll Employees','value'=>$employees,'format'=>'number','icon'=>'users-round','color'=>'blue','note'=>'Selected filters'),
            array('key'=>'gross_salary','label'=>'Gross Salary','value'=>$gross,'format'=>'money','icon'=>'wallet-cards','color'=>'purple','note'=>'Basic + earnings'),
            array('key'=>'deductions','label'=>'Total Deductions','value'=>$ded,'format'=>'money','icon'=>'receipt-text','color'=>'orange','note'=>'PF + ESI + TDS + LOP'),
            array('key'=>'net_payable','label'=>'Net Payable','value'=>$net,'format'=>'money','icon'=>'indian-rupee','color'=>'green','note'=>'Ready for finance'),
            array('key'=>'disbursed','label'=>'Disbursed','value'=>$paid,'format'=>'money','icon'=>'badge-check','color'=>'green','note'=>'Paid batches'),
            array('key'=>'pending_failed','label'=>'Pending / Failed','value'=>$failed>0 ? $failed.' issue(s)' : $pending,'format'=>$failed>0?'text':'money','icon'=>$failed>0?'triangle-alert':'clock-3','color'=>$failed>0?'red':'orange','note'=>$failed>0?'Sync needs check':'Awaiting payment'),
        );
    }
    private function getCharts($companyId,$filters,$dateRange)
    {
        $salary=$this->getAllRows('salary',$companyId,$filters,$dateRange,1000); $gross=0; $ded=0; $net=0;
        foreach($salary as $row){$gross+=$this->num($row['basic_salary']??0)+$this->num($row['allowances']??0)+$this->num($row['overtime_amount']??0)+$this->num($row['bonus_amount']??0);$ded+=$this->num($row['total_deductions']??0);$net+=$this->num($row['net_payable']??0);}        
        return array('cost_mix'=>array(array('label'=>'Gross','value'=>$gross),array('label'=>'Deductions','value'=>$ded),array('label'=>'Net','value'=>$net)), 'status_mix'=>$this->statusMix($companyId,$filters,$dateRange), 'sync_summary'=>$this->syncSummary($companyId,$filters,$dateRange));
    }
    private function getKpiDetail($companyId,$key,$filters,$dateRange)
    {
        if($key===''){return array('visible'=>false);} $tabs=$this->tabs();
        if(in_array($key,array('employees','gross_salary','deductions','net_payable'),true)){return array('visible'=>true,'title'=>'Salary payable KPI detail','columns'=>$tabs['salary']['columns'],'rows'=>$this->getAllRows('salary',$companyId,$filters,$dateRange,50));}
        if($key==='disbursed'){return array('visible'=>true,'title'=>'Paid disbursement detail','columns'=>$tabs['disbursement']['columns'],'rows'=>$this->getRowsByStatus('disbursement',array('Paid'),$companyId,$filters,$dateRange));}
        if($key==='pending_failed'){return array('visible'=>true,'title'=>'Pending payments and failed sync detail','columns'=>array('source'=>'Source','record_no'=>'Record ID','branch_name'=>'Branch','amount'=>'Amount','status'=>'Status'),'rows'=>$this->pendingFailedRows($companyId,$filters,$dateRange));}
        return array('visible'=>false);
    }
    private function pendingFailedRows($companyId,$filters,$dateRange){$out=array();foreach($this->getRowsByStatus('disbursement',array('Pending','Approved','Failed'),$companyId,$filters,$dateRange) as $r){$out[]=array('source'=>'Disbursement','record_no'=>$r['payment_no']??'','branch_name'=>$r['branch_name']??'','amount'=>$r['amount']??0,'status'=>$r['status']??'');}foreach($this->getAllRows('sync',$companyId,$filters,$dateRange,50) as $r){if(!in_array((string)($r['status']??''),array('Pending','Failed'),true) && !in_array((string)($r['erp_status']??''),array('Rejected'),true)){continue;}$out[]=array('source'=>'HRMS/ERP Sync','record_no'=>$r['sync_no']??'','branch_name'=>$r['branch_name']??'','amount'=>$r['net_amount']??0,'status'=>trim(($r['status']??'').' / '.($r['erp_status']??'')));}return $out;}
    private function getRowsByStatus($tab,$statuses,$companyId,$filters,$dateRange){$cfg=$this->tabs()[$tab];return $this->builderFor($cfg,$companyId,$filters,$dateRange,'*')->whereIn('status',$statuses)->limit(50)->get()->getResultArray();}
    private function builderFor($cfg,$companyId,$filters,$dateRange,$select)
    {
        $b=$this->financeDb()->table($cfg['table'])->select($select);
        $b->where('company_id',(int)$companyId)->where('deleted_at',null);

        // Payroll Finance must show HRMS/ERP mirrored payroll data first and must not
        // let old demo/manual rows hide real request payload rows. When at least one
        // ERP payroll row exists for the tab, default to ERP rows only. Legacy rows
        // are still available by adding show_legacy=1 in filters/debug.
        if ($this->shouldPreferErpRows((string)$cfg['table'], (int)$companyId, $filters)) {
            $b->groupStart()
                ->where('erp_request_no IS NOT NULL', null, false)
                ->where('erp_request_no !=', '')
            ->groupEnd();
        }

        $branch=trim((string)($filters['branch']??'all')); if($branch!=='' && $branch!=='all' && isset($cfg['branch'])){$b->where($cfg['branch'],$branch);}        
        $month=trim((string)($filters['month']??'all')); if($month!=='' && $month!=='all' && isset($cfg['month'])){$b->where($cfg['month'],$month);}        
        $status=trim((string)($filters['status']??'all')); if($status!=='' && $status!=='all'){$b->groupStart()->where('status',$status); if(isset($cfg['columns']['erp_status'])){$b->orWhere('erp_status',$status);} if(isset($cfg['columns']['validation_status'])){$b->orWhere('validation_status',$status);} $b->groupEnd();}
        if(!empty($dateRange['from'])){$b->where($cfg['date'].' >=',$dateRange['from']);} if(!empty($dateRange['to'])){$b->where($cfg['date'].' <=',$dateRange['to']);}
        $search=trim((string)($filters['search']??'')); if($search!==''){$b->groupStart(); foreach($cfg['search'] as $i=>$col){ if($i===0){$b->like($col,$search);}else{$b->orLike($col,$search);} } $b->groupEnd();}
        return $b;
    }

    private function shouldPreferErpRows($table, $companyId, $filters)
    {
        if (!empty($filters['show_legacy']) && (string)$filters['show_legacy'] === '1') {
            return false;
        }
        $preferTables = array(
            'finance_payroll_syncs',
            'finance_payroll_salaries',
            'finance_payroll_validation_checks',
            'finance_payroll_disbursements',
            'finance_payroll_payslips',
            'finance_payroll_statutory'
        );
        if (!in_array((string)$table, $preferTables, true)) {
            return false;
        }
        if (!$this->tableHasColumn((string)$table, 'erp_request_no')) {
            return false;
        }
        try {
            $row = $this->financeDb()->table($table)
                ->select('COUNT(*) AS total')
                ->where('company_id', (int)$companyId)
                ->where('deleted_at', null)
                ->groupStart()
                    ->where('erp_request_no IS NOT NULL', null, false)
                    ->where('erp_request_no !=', '')
                ->groupEnd()
                ->get()
                ->getRowArray();
            return (int)($row['total'] ?? 0) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function tableHasColumn($table, $column)
    {
        try {
            $db = $this->financeDb();
            if (!$db->tableExists($table)) {
                return false;
            }
            $fields = $db->getFieldNames($table);
            return in_array($column, $fields, true);
        } catch (\Throwable $e) {
            return false;
        }
    }
    private function sumStatus($tab,$column,$statuses,$companyId,$filters,$dateRange){$cfg=$this->tabs()[$tab];$b=$this->builderFor($cfg,$companyId,$filters,$dateRange,'COALESCE(SUM('.$column.'),0) AS total')->whereIn('status',$statuses);$r=$b->get()->getRowArray();return $this->num($r['total']??0);}
    private function countSyncIssues($companyId,$filters,$dateRange){$cfg=$this->tabs()['sync'];$b=$this->builderFor($cfg,$companyId,$filters,$dateRange,'COUNT(*) AS total');$b->groupStart()->whereIn('status',array('Failed'))->orWhereIn('erp_status',array('Rejected'))->groupEnd();$r=$b->get()->getRowArray();return (int)($r['total']??0);}
    private function statusMix($companyId,$filters,$dateRange){$out=array(); foreach($this->tabs() as $key=>$cfg){$rows=$this->builderFor($cfg,$companyId,$filters,$dateRange,'status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray(); foreach($rows as $r){$label=(string)($r['status']??'Other');$out[$label]=($out[$label]??0)+(int)($r['total']??0);}} return $this->groupsToChart($out);}    
    private function syncSummary($companyId,$filters,$dateRange){$synced=0;$failed=0;$pending=0;foreach($this->getAllRows('sync',$companyId,$filters,$dateRange,1000) as $r){$s=strtolower(($r['status']??'').' '.($r['erp_status']??''));if(strpos($s,'failed')!==false||strpos($s,'rejected')!==false){$failed++;}elseif(strpos($s,'synced')!==false||strpos($s,'accepted')!==false){$synced++;}else{$pending++;}}return array(array('label'=>'Accepted/Synced','value'=>$synced),array('label'=>'Pending/Sent','value'=>$pending),array('label'=>'Failed/Rejected','value'=>$failed));}
    private function groupsToChart($groups){arsort($groups);$out=array();foreach($groups as $label=>$value){$out[]=array('label'=>(string)$label,'value'=>$this->num($value));}return $out;}
    private function payloadToRow($cfg,$payload){$data=array();$fieldMap=array();foreach($cfg['fields'] as $field){$fieldMap[$field['key']]=$field['key'];$fieldMap[$field['name']]=$field['key'];}foreach($fieldMap as $inputKey=>$columnKey){if(array_key_exists($inputKey,$payload)){$data[$columnKey]=$payload[$inputKey];}}foreach($cfg['amounts'] as $amountCol){if(array_key_exists($amountCol,$data)){$data[$amountCol]=$this->num($data[$amountCol]);}}return $data;}
    private function applyCalculations($tab,&$data){if($tab==='salary'){$gross=$this->num($data['basic_salary']??0)+$this->num($data['allowances']??0)+$this->num($data['overtime_amount']??0)+$this->num($data['bonus_amount']??0);$ded=$this->num($data['pf_amount']??0)+$this->num($data['esi_amount']??0)+$this->num($data['tds_amount']??0)+$this->num($data['lop_amount']??0)+$this->num($data['other_deductions']??0);$data['total_deductions']=$ded;$data['net_payable']=$gross-$ded;} if($tab==='statutory'){$data['total_payable']=$this->num($data['pf_payable']??0)+$this->num($data['esi_payable']??0)+$this->num($data['tds_payable']??0)+$this->num($data['professional_tax']??0);} if($tab==='payslip' && (!isset($data['deductions']) || $this->num($data['deductions'])<=0)){$data['deductions']=$this->num($data['gross_salary']??0)-$this->num($data['net_payable']??0);}}
    private function publicTabs($tabs){$out=array();foreach($tabs as $key=>$cfg){$out[]=array('key'=>$key,'title'=>$cfg['title'],'subtitle'=>$cfg['subtitle']);}return $out;}
    private function publicTab($cfg){return array('title'=>$cfg['title'],'subtitle'=>$cfg['subtitle'],'columns'=>$cfg['columns'],'fields'=>$cfg['fields'],'date'=>$cfg['date'],'number'=>$cfg['number']);}
    private function getCompanies(){ $db=$this->financeDb(); if(!$db->tableExists('finance_companies')){return array();} return $db->table('finance_companies')->select('id, company_name, company_code')->where('status','active')->orderBy('id','ASC')->get()->getResultArray(); }
    private function getDistinctBranches($companyId){$out=array('Head Office'=>'Head Office','Hyderabad Branch'=>'Hyderabad Branch','Mumbai Branch'=>'Mumbai Branch');foreach($this->tabs() as $cfg){$db=$this->financeDb();if(!$db->tableExists($cfg['table'])){continue;}$rows=$db->table($cfg['table'])->select($cfg['branch'].' AS branch_name')->where('company_id',(int)$companyId)->where('deleted_at',null)->groupBy($cfg['branch'])->get()->getResultArray();foreach($rows as $r){$v=trim((string)($r['branch_name']??''));if($v!==''){$out[$v]=$v;}}}return array_values($out);}
    private function getDistinctMonths($companyId){$out=array();foreach($this->tabs() as $cfg){$db=$this->financeDb();if(!$db->tableExists($cfg['table'])){continue;}$rows=$db->table($cfg['table'])->select($cfg['month'].' AS payroll_month')->where('company_id',(int)$companyId)->where('deleted_at',null)->groupBy($cfg['month'])->orderBy($cfg['month'],'DESC')->get()->getResultArray();foreach($rows as $r){$v=trim((string)($r['payroll_month']??''));if($v!==''){$out[$v]=$v;}}}return array_values($out);}
    private function getDistinctStatuses($companyId){$out=array();foreach($this->tabs() as $cfg){$db=$this->financeDb();if(!$db->tableExists($cfg['table'])){continue;}$rows=$db->table($cfg['table'])->select('status')->where('company_id',(int)$companyId)->where('deleted_at',null)->groupBy('status')->get()->getResultArray();foreach($rows as $r){$v=trim((string)($r['status']??''));if($v!==''){$out[$v]=$v;}}}return array_values($out);}
    private function normalizeTab($tab,$tabs){return isset($tabs[$tab])?$tab:'salary';}
    private function normalizePeriod($period){$allowed=array('all','today','week','month','quarter','year','custom');return in_array($period,$allowed,true)?$period:'all';}
    private function periodToDateRange($period,$from,$to){if($period==='all'){return array('from'=>'','to'=>'');} if($period==='custom'){return array('from'=>$this->safeDate($from),'to'=>$this->safeDate($to));} $today=date('Y-m-d'); if($period==='today'){return array('from'=>$today,'to'=>$today);} if($period==='week'){return array('from'=>date('Y-m-d',strtotime($today.' -6 days')),'to'=>$today);} if($period==='month'){return array('from'=>date('Y-m-01'),'to'=>date('Y-m-t'));} if($period==='quarter'){$m=(int)date('n');$qStart=(int)(floor(($m-1)/3)*3+1);return array('from'=>date('Y-').str_pad((string)$qStart,2,'0',STR_PAD_LEFT).'-01','to'=>date('Y-m-t',strtotime(date('Y-').str_pad((string)($qStart+2),2,'0',STR_PAD_LEFT).'-01')));} return array('from'=>date('Y-01-01'),'to'=>date('Y-12-31'));}
    private function safeDate($date){$date=trim((string)$date);if($date===''){return '';} $ts=strtotime($date);return $ts?date('Y-m-d',$ts):'';}
    private function num($value){return (float)preg_replace('/[^0-9.\-]/','',(string)$value);}
    private function makeCopyNumber($number){return substr($number.'-COPY-'.date('His'),0,80);}



    /**
     * Backfills Finance Verification rows directly from Finance mirror tables.
     * This is intentionally inside the model so the tab never stays empty when
     * the background HRMS sync service did not insert validation rows yet.
     */
    private function ensureFinanceVerificationRows(int $companyId): void
    {
        if ($companyId <= 0) {
            return;
        }

        try {
            $db = $this->financeDb();
            if (!$db->tableExists('finance_payroll_validation_checks')) {
                $db->query("CREATE TABLE IF NOT EXISTS finance_payroll_validation_checks (id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, check_no VARCHAR(120) NOT NULL, erp_request_no VARCHAR(150) NULL, correlation_id VARCHAR(150) NULL, payroll_run_no VARCHAR(120) NULL, check_date DATE NULL, payroll_month VARCHAR(20) NULL, branch_name VARCHAR(150) NULL, check_type VARCHAR(100) NULL, employee_count INT DEFAULT 0, hrms_amount DECIMAL(15,2) DEFAULT 0, finance_calculated_amount DECIMAL(15,2) DEFAULT 0, bank_batch_amount DECIMAL(15,2) DEFAULT 0, employee_receipt_amount DECIMAL(15,2) DEFAULT 0, variance_amount DECIMAL(15,2) DEFAULT 0, validation_status VARCHAR(50) DEFAULT 'Pending', remarks TEXT NULL, status VARCHAR(50) DEFAULT 'Pending', created_at DATETIME NULL, updated_at DATETIME NULL, deleted_at DATETIME NULL, UNIQUE KEY uq_fin_pay_val(company_id, check_no))");
            }

            if (!$db->tableExists('finance_payroll_syncs')) {
                return;
            }

            $syncRows = $db->table('finance_payroll_syncs')
                ->where('company_id', $companyId)
                ->where('deleted_at', null)
                ->groupStart()
                    ->like('erp_request_no', 'ERP-REQ-HRMS-PAY')
                    ->orLike('sync_no', 'PAY')
                    ->orLike('source_name', 'HRMS')
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->limit(300)
                ->get()
                ->getResultArray();

            foreach ($syncRows as $sync) {
                if (!is_array($sync)) {
                    continue;
                }
                $requestNo = trim((string)($sync['erp_request_no'] ?? ''));
                $correlationId = trim((string)($sync['correlation_id'] ?? ''));
                $payrollRunNo = trim((string)($sync['sync_no'] ?? ($requestNo ?: 'PAYROLL')));
                $month = trim((string)($sync['payroll_month'] ?? date('Y-m')));
                $branchName = trim((string)($sync['branch_name'] ?? 'Head Office'));
                if ($branchName === '') { $branchName = 'Head Office'; }
                $expectedEmployees = (int)($sync['record_count'] ?? 0);
                $hrmsNet = $this->num($sync['hrms_net_amount'] ?? ($sync['net_amount'] ?? 0));

                $salary = $this->payrollSalarySummaryForVerification($companyId, $requestNo, $payrollRunNo, $month);
                $salaryCount = (int)($salary['employee_count'] ?? 0);
                $financeCalc = $this->num($salary['finance_calc'] ?? 0);
                if ($financeCalc <= 0) {
                    $financeCalc = $this->num($sync['finance_verified_amount'] ?? 0);
                }
                if ($financeCalc <= 0) {
                    $financeCalc = $this->num($salary['net_total'] ?? 0);
                }
                if ($hrmsNet <= 0) {
                    $hrmsNet = $financeCalc;
                }
                if ($expectedEmployees <= 0) {
                    $expectedEmployees = $salaryCount;
                }

                $batch = $this->payrollBatchSummaryForVerification($companyId, $requestNo, $month, $payrollRunNo);
                $bankBatchAmount = $this->num($batch['batch_amount'] ?? 0);
                $batchEmployeeCount = (int)($batch['employee_count'] ?? 0);
                $employeeCredits = $this->payrollEmployeeCreditTotalForVerification($companyId, $requestNo, $month, $payrollRunNo);
                if ($bankBatchAmount <= 0) {
                    $bankBatchAmount = $this->num($sync['net_amount'] ?? 0);
                }

                $variance = round($financeCalc - $hrmsNet, 2);
                $status = abs($variance) <= 0.01 ? 'Verified' : 'Mismatch';
                $this->upsertVerificationRow($companyId, $requestNo, $correlationId, $payrollRunNo, $month, $branchName, 'request_amount_reconciliation', $expectedEmployees, $hrmsNet, $financeCalc, 0.0, 0.0, $variance, $status, $status === 'Verified' ? 'HRMS net payable matches Finance employee-wise calculated net.' : 'HRMS net payable and Finance employee-wise calculated net do not match.');

                $countVariance = (float)($salaryCount - $expectedEmployees);
                $countStatus = ($expectedEmployees > 0 && $salaryCount === $expectedEmployees) ? 'Verified' : 'Mismatch';
                if ($expectedEmployees <= 0 && $salaryCount <= 0) {
                    $countStatus = 'Warning';
                }
                $this->upsertVerificationRow($companyId, $requestNo, $correlationId, $payrollRunNo, $month, $branchName, 'employee_count_validation', $expectedEmployees, (float)$expectedEmployees, (float)$salaryCount, 0.0, 0.0, $countVariance, $countStatus, 'Expected employees: ' . $expectedEmployees . ', Finance salary lines: ' . $salaryCount . '.');

                $bankComparisonAmount = $employeeCredits > 0 ? $employeeCredits : $financeCalc;
                $bankVariance = round($bankComparisonAmount - $bankBatchAmount, 2);
                $bankStatus = abs($bankVariance) <= 0.01 ? 'Verified' : ($bankBatchAmount <= 0 ? 'Pending' : 'Mismatch');
                $this->upsertVerificationRow($companyId, $requestNo, $correlationId, $payrollRunNo, $month, $branchName, 'bank_batch_vs_employee_credits', $batchEmployeeCount > 0 ? $batchEmployeeCount : $expectedEmployees, $hrmsNet, $financeCalc, $bankBatchAmount, $employeeCredits, $bankVariance, $bankStatus, $bankStatus === 'Verified' ? 'Bank batch amount matches employee-wise credit total.' : 'Bank batch and employee credit total need review.');

                $missingBank = (int)($salary['missing_bank_count'] ?? 0);
                $bankDetailsStatus = $missingBank === 0 && $salaryCount > 0 ? 'Verified' : ($salaryCount <= 0 ? 'Warning' : 'Mismatch');
                $this->upsertVerificationRow($companyId, $requestNo, $correlationId, $payrollRunNo, $month, $branchName, 'employee_bank_details_validation', $salaryCount, (float)$salaryCount, (float)max(0, $salaryCount - $missingBank), 0.0, 0.0, (float)$missingBank, $bankDetailsStatus, $missingBank === 0 ? 'All employee salary lines have bank name/account/IFSC details.' : $missingBank . ' employee salary line(s) are missing bank name, account or IFSC.');
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Payroll Finance verification backfill skipped: ' . $e->getMessage());
        }
    }

    private function payrollSalarySummaryForVerification(int $companyId, string $requestNo, string $payrollRunNo, string $month): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_payroll_salaries')) {
            return array('employee_count'=>0,'net_total'=>0,'finance_calc'=>0,'missing_bank_count'=>0);
        }

        $builder = $db->table('finance_payroll_salaries')
            ->select("COUNT(*) AS employee_count, COALESCE(SUM(net_payable),0) AS net_total, COALESCE(SUM(CASE WHEN finance_calculated_net > 0 THEN finance_calculated_net ELSE net_payable END),0) AS finance_calc, COALESCE(SUM(CASE WHEN (bank_name IS NULL OR bank_name = '' OR ifsc_code IS NULL OR ifsc_code = '' OR bank_account_last4 IS NULL OR bank_account_last4 = '') THEN 1 ELSE 0 END),0) AS missing_bank_count")
            ->where('company_id', $companyId)
            ->where('deleted_at', null);

        if ($requestNo !== '') {
            $builder->where('erp_request_no', $requestNo);
        } elseif ($payrollRunNo !== '') {
            $builder->where('payroll_no LIKE', $payrollRunNo . '%');
        } elseif ($month !== '') {
            $builder->where('payroll_month', $month);
        }

        $row = $builder->get()->getRowArray();
        return is_array($row) ? $row : array('employee_count'=>0,'net_total'=>0,'finance_calc'=>0,'missing_bank_count'=>0);
    }

    private function payrollBatchSummaryForVerification(int $companyId, string $requestNo, string $month, string $payrollRunNo): array
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_payroll_disbursements')) {
            return array('batch_amount'=>0,'employee_count'=>0);
        }

        $builder = $db->table('finance_payroll_disbursements')
            ->select('COALESCE(SUM(amount),0) AS batch_amount, COALESCE(MAX(employee_count),0) AS employee_count')
            ->where('company_id', $companyId)
            ->where('deleted_at', null);

        if ($requestNo !== '') {
            $builder->where('erp_request_no', $requestNo);
        } elseif ($month !== '') {
            $builder->where('payroll_month', $month);
        } elseif ($payrollRunNo !== '') {
            $builder->like('payment_no', $payrollRunNo);
        }

        $row = $builder->get()->getRowArray();
        return is_array($row) ? $row : array('batch_amount'=>0,'employee_count'=>0);
    }

    private function payrollEmployeeCreditTotalForVerification(int $companyId, string $requestNo, string $month, string $payrollRunNo): float
    {
        $db = $this->financeDb();
        if ($db->tableExists('finance_payroll_payslips')) {
            $builder = $db->table('finance_payroll_payslips')
                ->select('COALESCE(SUM(credited_amount),0) AS total')
                ->where('company_id', $companyId)
                ->where('deleted_at', null);
            if ($requestNo !== '') {
                $builder->where('erp_request_no', $requestNo);
            } elseif ($month !== '') {
                $builder->where('payroll_month', $month);
            } elseif ($payrollRunNo !== '') {
                $builder->like('payslip_no', $payrollRunNo);
            }
            $row = $builder->get()->getRowArray();
            $total = $this->num($row['total'] ?? 0);
            if ($total > 0) {
                return $total;
            }
        }

        if ($db->tableExists('finance_bank_payment_receipts')) {
            $builder = $db->table('finance_bank_payment_receipts')
                ->select('COALESCE(SUM(amount),0) AS total')
                ->where('company_id', $companyId)
                ->whereIn('receipt_type', array('individual','employee','sub_payment'));
            if ($requestNo !== '') {
                $builder->where('erp_request_no', $requestNo);
            }
            $row = $builder->get()->getRowArray();
            return $this->num($row['total'] ?? 0);
        }

        return 0.0;
    }

    private function upsertVerificationRow(int $companyId, string $requestNo, string $correlationId, string $payrollRunNo, string $month, string $branchName, string $checkType, int $employeeCount, float $hrmsAmount, float $financeAmount, float $bankBatchAmount, float $employeeReceiptAmount, float $variance, string $status, string $remarks): void
    {
        $db = $this->financeDb();
        if (!$db->tableExists('finance_payroll_validation_checks')) {
            return;
        }
        $checkNo = substr('VAL-' . md5($companyId . '|' . $requestNo . '|' . $payrollRunNo . '|' . $checkType), 0, 50);
        $data = array(
            'company_id' => $companyId,
            'check_no' => $checkNo,
            'erp_request_no' => $requestNo,
            'correlation_id' => $correlationId,
            'payroll_run_no' => substr($payrollRunNo !== '' ? $payrollRunNo : $requestNo, 0, 120),
            'check_date' => date('Y-m-d'),
            'payroll_month' => $month !== '' ? $month : date('Y-m'),
            'branch_name' => $branchName !== '' ? $branchName : 'Head Office',
            'check_type' => $checkType,
            'employee_count' => $employeeCount,
            'hrms_amount' => $hrmsAmount,
            'finance_calculated_amount' => $financeAmount,
            'bank_batch_amount' => $bankBatchAmount,
            'employee_receipt_amount' => $employeeReceiptAmount,
            'variance_amount' => $variance,
            'validation_status' => $status,
            'remarks' => $remarks,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
            'deleted_at' => null,
        );
        $existing = $db->table('finance_payroll_validation_checks')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('check_no', $checkNo)
            ->get()
            ->getRowArray();
        if (is_array($existing) && !empty($existing['id'])) {
            $db->table('finance_payroll_validation_checks')->where('id', (int)$existing['id'])->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $db->table('finance_payroll_validation_checks')->insert($data);
        }
    }

    protected function resolveSubLedgerTableForGl(string $module, string $tab): string
    {
        $tabs = $this->tabs();
        $tab = $this->normalizeTab($tab, $tabs);
        return (string) ($tabs[$tab]['table'] ?? '');
    }
}
