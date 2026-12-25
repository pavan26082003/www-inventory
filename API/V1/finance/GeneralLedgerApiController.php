<?php

namespace APIs\V1\finance;

/**
 * GeneralLedgerApiController
 * Finance API controller for General Ledger.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class GeneralLedgerApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'gl';
    protected $moduleLabel = 'General Ledger';
    protected $defaultResource = 'accounts';

    protected $resources = array(
        'account-groups' => array('table' => 'finance_gl_account_groups', 'label' => 'Account Groups'),
        'accounts' => array('table' => 'finance_gl_accounts', 'label' => 'GL Accounts'),
        'account-balances' => array('table' => 'finance_account_balances', 'label' => 'Account Balances'),
        'journal-entries' => array('table' => 'finance_gl_journal_entries', 'label' => 'Journal Entries'),
        'ledger-entries' => array('table' => 'finance_gl_ledger_entries', 'label' => 'Ledger Entries'),
        'trial-balances' => array('table' => 'finance_gl_trial_balances', 'label' => 'Trial Balances'),
        'posting-previews' => array('table' => 'finance_gl_posting_previews', 'label' => 'Posting Previews'),
        'voucher-entries' => array('table' => 'finance_gl_voucher_entries', 'label' => 'Voucher Entries'),
    );
}
