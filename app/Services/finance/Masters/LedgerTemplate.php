<?php

namespace App\Services\Finance\Masters;

/**
 * Optional company ledger template. It does not insert customers, suppliers, or bank accounts.
 */
class LedgerTemplate
{
    /**
     * @return array<int,array{0:string,1:string,2:string}>
     */
    public static function factorEnovations()
    {
        return array(
            array('Capital', 'CAPITAL_ACCOUNT', 'capital'),
            array('Drawings', 'CAPITAL_ACCOUNT', 'capital'),
            array('Reserves', 'RESERVES_SURPLUS', 'capital'),
            array('Profit & Loss A/c', 'CAPITAL_ACCOUNT', 'pl'),
            array('Cash', 'CASH_IN_HAND', 'cash'),
            array('Petty Cash', 'CASH_IN_HAND', 'cash'),
            array('Domestic Sales', 'SALES_ACCOUNTS', 'income'),
            array('Export Sales', 'SALES_ACCOUNTS', 'income'),
            array('Sales Returns', 'SALES_ACCOUNTS', 'income'),
            array('Service Income', 'DIRECT_INCOMES', 'income'),
            array('Other Operating Income', 'DIRECT_INCOMES', 'income'),
            array('Interest Received', 'INDIRECT_INCOMES', 'income'),
            array('Discount Received', 'INDIRECT_INCOMES', 'income'),
            array('Miscellaneous Income', 'INDIRECT_INCOMES', 'income'),
            array('Purchases', 'PURCHASE_ACCOUNTS', 'expense'),
            array('Purchase Returns', 'PURCHASE_ACCOUNTS', 'expense'),
            array('Freight Inward', 'DIRECT_EXPENSES', 'expense'),
            array('Wages', 'DIRECT_EXPENSES', 'expense'),
            array('Factory Power', 'DIRECT_EXPENSES', 'expense'),
            array('Consumables', 'DIRECT_EXPENSES', 'expense'),
            array('Carriage Outward', 'INDIRECT_EXPENSES', 'expense'),
            array('Salaries', 'INDIRECT_EXPENSES', 'salary'),
            array('Rent', 'INDIRECT_EXPENSES', 'expense'),
            array('Electricity', 'INDIRECT_EXPENSES', 'expense'),
            array('Telephone', 'INDIRECT_EXPENSES', 'expense'),
            array('Internet', 'INDIRECT_EXPENSES', 'expense'),
            array('Printing and Stationery', 'INDIRECT_EXPENSES', 'expense'),
            array('Office Expenses', 'INDIRECT_EXPENSES', 'expense'),
            array('Travelling Expenses', 'INDIRECT_EXPENSES', 'expense'),
            array('Repairs and Maintenance', 'INDIRECT_EXPENSES', 'expense'),
            array('Insurance', 'INDIRECT_EXPENSES', 'expense'),
            array('Professional Fees', 'INDIRECT_EXPENSES', 'expense'),
            array('Advertisement', 'INDIRECT_EXPENSES', 'expense'),
            array('Bank Charges', 'INDIRECT_EXPENSES', 'expense'),
            array('Depreciation', 'INDIRECT_EXPENSES', 'expense'),
            array('Round Off', 'INDIRECT_EXPENSES', 'expense'),
            array('Bad Debts', 'INDIRECT_EXPENSES', 'expense'),
            array('Rates and Taxes', 'INDIRECT_EXPENSES', 'expense'),
            array('Staff Welfare', 'INDIRECT_EXPENSES', 'expense'),
            array('Input CGST', 'DUTIES_TAXES', 'tax'),
            array('Input SGST', 'DUTIES_TAXES', 'tax'),
            array('Input IGST', 'DUTIES_TAXES', 'tax'),
            array('Output CGST', 'DUTIES_TAXES', 'tax'),
            array('Output SGST', 'DUTIES_TAXES', 'tax'),
            array('Output IGST', 'DUTIES_TAXES', 'tax'),
            array('Input Cess', 'DUTIES_TAXES', 'tax'),
            array('Output Cess', 'DUTIES_TAXES', 'tax'),
            array('TDS Payable', 'DUTIES_TAXES', 'statutory'),
            array('TCS Payable', 'DUTIES_TAXES', 'statutory'),
            array('GST Payable', 'DUTIES_TAXES', 'statutory'),
            array('PF Payable', 'DUTIES_TAXES', 'statutory'),
            array('ESI Payable', 'DUTIES_TAXES', 'statutory'),
            array('Professional Tax Payable', 'DUTIES_TAXES', 'statutory'),
            array('Plant and Machinery', 'FIXED_ASSETS', 'asset'),
            array('Computers', 'FIXED_ASSETS', 'asset'),
            array('Furniture', 'FIXED_ASSETS', 'asset'),
            array('Office Equipment', 'FIXED_ASSETS', 'asset'),
            array('Vehicles', 'FIXED_ASSETS', 'asset'),
            array('Stock', 'STOCK_IN_HAND', 'stock'),
            array('Deposits', 'DEPOSITS_ASSET', 'asset'),
            array('Advance to Employees', 'LOANS_ADVANCES_ASSET', 'asset'),
            array('Investments', 'INVESTMENTS', 'asset'),
            array('Secured Loan', 'SECURED_LOANS', 'loan'),
            array('Unsecured Loan', 'UNSECURED_LOANS', 'loan'),
            array('Bank Overdraft', 'BANK_OD', 'loan'),
            array('Provisions', 'PROVISIONS', 'statutory'),
            array('Suspense', 'SUSPENSE', 'general'),
            array('Branch Current Account', 'BRANCH_DIVISIONS', 'general'),
            array('Preliminary Expenses', 'MISC_EXPENSES_ASSET', 'asset'),
        );
    }
}
