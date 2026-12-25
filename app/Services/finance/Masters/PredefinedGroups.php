<?php

namespace App\Services\Finance\Masters;

/**
 * Official TallyPrime primary groups and predefined subgroups.
 * Classification is stored on the row. Reports do not infer it from the name.
 */
class PredefinedGroups
{
    /**
     * @return array<int,array<string,mixed>>
     */
    public static function all()
    {
        $bs = 'balance_sheet';
        $pl = 'profit_loss';
        $rows = array(
            array('BRANCH_DIVISIONS', 'Branch/Divisions', null, 'credit', $bs, 0, 1, 10),
            array('CAPITAL_ACCOUNT', 'Capital Account', null, 'credit', $bs, 0, 1, 20),
            array('CURRENT_ASSETS', 'Current Assets', null, 'debit', $bs, 0, 1, 30),
            array('CURRENT_LIABILITIES', 'Current Liabilities', null, 'credit', $bs, 0, 1, 40),
            array('FIXED_ASSETS', 'Fixed Assets', null, 'debit', $bs, 0, 1, 50),
            array('INVESTMENTS', 'Investments', null, 'debit', $bs, 0, 1, 60),
            array('LOANS_LIABILITY', 'Loans (Liability)', null, 'credit', $bs, 0, 1, 70),
            array('MISC_EXPENSES_ASSET', 'Misc. Expenses (ASSET)', null, 'debit', $bs, 0, 1, 80),
            array('SUSPENSE', 'Suspense A/c', null, 'credit', $bs, 0, 1, 90),
            array('DIRECT_EXPENSES', 'Direct Expenses', null, 'debit', $pl, 1, 1, 100),
            array('DIRECT_INCOMES', 'Direct Incomes', null, 'credit', $pl, 1, 1, 110),
            array('INDIRECT_EXPENSES', 'Indirect Expenses', null, 'debit', $pl, 0, 1, 120),
            array('INDIRECT_INCOMES', 'Indirect Incomes', null, 'credit', $pl, 0, 1, 130),
            array('PURCHASE_ACCOUNTS', 'Purchase Accounts', null, 'debit', $pl, 1, 1, 140),
            array('SALES_ACCOUNTS', 'Sales Accounts', null, 'credit', $pl, 1, 1, 150),
            array('BANK_ACCOUNTS', 'Bank Accounts', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 160),
            array('CASH_IN_HAND', 'Cash-in-hand', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 170),
            array('DEPOSITS_ASSET', 'Deposits (Asset)', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 180),
            array('LOANS_ADVANCES_ASSET', 'Loans & Advances (Asset)', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 190),
            array('STOCK_IN_HAND', 'Stock-in-hand', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 200),
            array('SUNDRY_DEBTORS', 'Sundry Debtors', 'CURRENT_ASSETS', 'debit', $bs, 0, 0, 210),
            array('DUTIES_TAXES', 'Duties & Taxes', 'CURRENT_LIABILITIES', 'credit', $bs, 0, 0, 220),
            array('PROVISIONS', 'Provisions', 'CURRENT_LIABILITIES', 'credit', $bs, 0, 0, 230),
            array('SUNDRY_CREDITORS', 'Sundry Creditors', 'CURRENT_LIABILITIES', 'credit', $bs, 0, 0, 240),
            array('RESERVES_SURPLUS', 'Reserves & Surplus', 'CAPITAL_ACCOUNT', 'credit', $bs, 0, 0, 250),
            array('BANK_OD', 'Bank OD A/c', 'LOANS_LIABILITY', 'credit', $bs, 0, 0, 260),
            array('SECURED_LOANS', 'Secured Loans', 'LOANS_LIABILITY', 'credit', $bs, 0, 0, 270),
            array('UNSECURED_LOANS', 'Unsecured Loans', 'LOANS_LIABILITY', 'credit', $bs, 0, 0, 280),
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'system_code' => $row[0],
                'name' => $row[1],
                'parent_code' => $row[2],
                'nature' => $row[3],
                'statement' => $row[4],
                'affects_gross' => $row[5],
                'is_primary' => $row[6],
                'sort_order' => $row[7],
            );
        }
        return $out;
    }
}
