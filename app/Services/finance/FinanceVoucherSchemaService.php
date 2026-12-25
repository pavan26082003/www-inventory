<?php

namespace App\Services\finance;

/**
 * Type-specific voucher schemas (backend source of truth for UI + draft validation).
 * PHP 7.4 compatible.
 */
class FinanceVoucherSchemaService
{
    /**
     * @return array<string,mixed>
     */
    public function getSchema($voucherType)
    {
        $type = $this->normalizeType($voucherType);
        $schemas = $this->allSchemas();
        if (!isset($schemas[$type])) {
            throw new \RuntimeException('Unsupported voucher type: ' . $voucherType);
        }
        return $schemas[$type];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listSchemas()
    {
        $out = array();
        foreach ($this->allSchemas() as $schema) {
            $out[] = array(
                'voucher_type' => $schema['voucher_type'],
                'title' => $schema['title'],
                'layout' => $schema['layout'],
                'modes' => $schema['modes'],
                'preview_enabled' => !empty($schema['preview_enabled']),
            );
        }
        return $out;
    }

    public function normalizeType($voucherType)
    {
        $type = strtolower(trim((string) $voucherType));
        $allowed = array(
            'payment', 'receipt', 'journal', 'contra', 'purchase', 'sales',
            'debit_note', 'credit_note', 'opening', 'adjustment',
        );
        if (!in_array($type, $allowed, true)) {
            throw new \RuntimeException('Invalid voucher type.');
        }
        return $type;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    protected function allSchemas()
    {
        $paymentModes = array('Cash', 'Bank Transfer', 'UPI', 'Cheque', 'Card', 'Journal', 'Internal Transfer');

        return array(
            'payment' => $this->twoSidedSchema('payment', 'Payment Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'cash_bank_only' => false,
                'cash_bank_side' => 'credit',
                'debit_label' => 'Paid To / Expense / Vendor Account',
                'credit_label' => 'Cash / Bank Account',
                'default_payment_mode' => 'Bank Transfer',
                'flow' => 'Debit expense/vendor and credit cash or bank. Stock item lines are not allowed.',
            ), $paymentModes),

            'receipt' => $this->twoSidedSchema('receipt', 'Receipt Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'cash_bank_only' => false,
                'cash_bank_side' => 'debit',
                'debit_label' => 'Cash / Bank Account',
                'credit_label' => 'Received From / Customer / Income Account',
                'default_payment_mode' => 'UPI',
                'flow' => 'Debit cash or bank and credit customer/income. Stock item lines are not allowed.',
            ), $paymentModes),

            'contra' => $this->twoSidedSchema('contra', 'Contra Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'cash_bank_only' => true,
                'cash_bank_side' => 'both',
                'debit_label' => 'Transfer To (Cash / Bank)',
                'credit_label' => 'Transfer From (Cash / Bank)',
                'default_payment_mode' => 'Internal Transfer',
                'flow' => 'Both sides must be cash or bank ledgers only.',
            ), $paymentModes),

            'journal' => $this->multiLineSchema('journal', 'Journal Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'auditable' => false,
                'permission' => 'vouchers.create',
                'default_payment_mode' => 'Journal',
                'flow' => 'Balanced multi-line journal. Total debit must equal total credit.',
            ), $paymentModes),

            'opening' => $this->multiLineSchema('opening', 'Opening Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'auditable' => true,
                'permission' => 'vouchers.create',
                'default_payment_mode' => 'Opening Balance',
                'flow' => 'Auditable opening balances. Linked to ledger masters when created from GL.',
            ), $paymentModes),

            'adjustment' => $this->multiLineSchema('adjustment', 'Adjustment Voucher', array(
                'allow_stock_items' => false,
                'require_party' => false,
                'auditable' => true,
                'permission' => 'vouchers.create',
                'permission_note' => 'Adjustment vouchers should be used for period-end corrections only.',
                'default_payment_mode' => 'Journal',
                'flow' => 'Permissioned correcting entry. Total debit must equal total credit.',
            ), $paymentModes),

            'purchase' => $this->partySchema('purchase', 'Purchase Voucher', array(
                'allow_stock_items' => false,
                'require_party' => true,
                'modes' => array('accounting', 'item'),
                'default_mode' => 'accounting',
                'debit_label' => 'Purchase / Expense Account',
                'credit_label' => 'Vendor Payables Account',
                'default_payment_mode' => 'Credit / Payable',
                'flow' => 'Accounting mode posts expense/payable. Item mode stores Finance-owned item snapshots only (no Inventory write).',
            ), $paymentModes),

            'sales' => $this->partySchema('sales', 'Sales Voucher', array(
                'allow_stock_items' => false,
                'require_party' => true,
                'modes' => array('accounting', 'item'),
                'default_mode' => 'accounting',
                'debit_label' => 'Customer Receivables Account',
                'credit_label' => 'Sales Revenue Account',
                'default_payment_mode' => 'Credit / Receivable',
                'flow' => 'Accounting mode posts receivable/revenue. Item mode stores Finance-owned item snapshots only.',
            ), $paymentModes),

            'debit_note' => $this->partySchema('debit_note', 'Debit Note', array(
                'allow_stock_items' => false,
                'require_party' => true,
                'modes' => array('accounting'),
                'default_mode' => 'accounting',
                'duplicate_effect_guard' => true,
                'debit_label' => 'Debit Adjustment Account',
                'credit_label' => 'Linked Party / Control Account',
                'default_payment_mode' => 'Adjustment',
                'flow' => 'Blocks duplicate financial effect when a linked source already carries a debit-note impact.',
            ), $paymentModes),

            'credit_note' => $this->partySchema('credit_note', 'Credit Note', array(
                'allow_stock_items' => false,
                'require_party' => true,
                'modes' => array('accounting'),
                'default_mode' => 'accounting',
                'duplicate_effect_guard' => true,
                'debit_label' => 'Linked Party / Control Account',
                'credit_label' => 'Credit Adjustment Account',
                'default_payment_mode' => 'Adjustment',
                'flow' => 'Blocks duplicate financial effect when a linked source already carries a credit-note impact.',
            ), $paymentModes),
        );
    }

    protected function twoSidedSchema($type, $title, array $opts, array $paymentModes)
    {
        $constraints = array(
            'allow_stock_items' => !empty($opts['allow_stock_items']),
            'require_party' => !empty($opts['require_party']),
            'cash_bank_only' => !empty($opts['cash_bank_only']),
            'cash_bank_side' => isset($opts['cash_bank_side']) ? $opts['cash_bank_side'] : null,
            'must_balance' => true,
            'min_lines' => 2,
            'duplicate_effect_guard' => !empty($opts['duplicate_effect_guard']),
            'auditable' => !empty($opts['auditable']),
            'permission' => isset($opts['permission']) ? $opts['permission'] : 'vouchers.create',
        );

        return array(
            'voucher_type' => $type,
            'version' => 1,
            'title' => $title,
            'layout' => 'two_sided',
            'modes' => null,
            'default_mode' => 'accounting',
            'preview_enabled' => true,
            'constraints' => $constraints,
            'ui' => array(
                'debit_label' => $opts['debit_label'],
                'credit_label' => $opts['credit_label'],
                'default_payment_mode' => $opts['default_payment_mode'],
                'flow' => $opts['flow'],
            ),
            'sections' => array(
                array(
                    'key' => 'header',
                    'title' => 'Header',
                    'fields' => array(
                        array('name' => 'voucher_date', 'type' => 'date', 'label' => 'Voucher Date', 'required' => true),
                        array('name' => 'status', 'type' => 'select', 'label' => 'Status', 'options' => array('draft', 'approved', 'posted')),
                        array('name' => 'party_name', 'type' => 'text', 'label' => 'Party / Particulars', 'required' => !empty($opts['require_party'])),
                        array('name' => 'reference_no', 'type' => 'text', 'label' => 'Reference No'),
                        array('name' => 'bank_reference', 'type' => 'text', 'label' => 'Bank Reference'),
                        array('name' => 'payment_mode', 'type' => 'select', 'label' => 'Payment Mode', 'options' => $paymentModes),
                    ),
                ),
                array(
                    'key' => 'accounts',
                    'title' => 'Accounts',
                    'fields' => array(
                        array('name' => 'debit_account_name', 'type' => 'ledger', 'label' => $opts['debit_label'], 'required' => true, 'side' => 'debit'),
                        array('name' => 'credit_account_name', 'type' => 'ledger', 'label' => $opts['credit_label'], 'required' => true, 'side' => 'credit'),
                        array('name' => 'amount', 'type' => 'number', 'label' => 'Amount', 'required' => true, 'full' => true),
                    ),
                ),
                array(
                    'key' => 'narration',
                    'title' => 'Narration',
                    'fields' => array(
                        array('name' => 'narration', 'type' => 'textarea', 'label' => 'Narration', 'full' => true),
                    ),
                ),
            ),
        );
    }

    protected function multiLineSchema($type, $title, array $opts, array $paymentModes)
    {
        return array(
            'voucher_type' => $type,
            'version' => 1,
            'title' => $title,
            'layout' => 'multi_line',
            'modes' => null,
            'default_mode' => 'accounting',
            'preview_enabled' => true,
            'constraints' => array(
                'allow_stock_items' => false,
                'require_party' => !empty($opts['require_party']),
                'cash_bank_only' => false,
                'must_balance' => true,
                'min_lines' => 2,
                'auditable' => !empty($opts['auditable']),
                'permission' => isset($opts['permission']) ? $opts['permission'] : 'vouchers.create',
                'permission_note' => isset($opts['permission_note']) ? $opts['permission_note'] : null,
            ),
            'ui' => array(
                'debit_label' => 'Debit Account',
                'credit_label' => 'Credit Account',
                'default_payment_mode' => $opts['default_payment_mode'],
                'flow' => $opts['flow'],
            ),
            'sections' => array(
                array(
                    'key' => 'header',
                    'title' => 'Header',
                    'fields' => array(
                        array('name' => 'voucher_date', 'type' => 'date', 'label' => 'Voucher Date', 'required' => true),
                        array('name' => 'status', 'type' => 'select', 'label' => 'Status', 'options' => array('draft', 'approved', 'posted')),
                        array('name' => 'party_name', 'type' => 'text', 'label' => 'Party / Particulars'),
                        array('name' => 'reference_no', 'type' => 'text', 'label' => 'Reference No'),
                        array('name' => 'payment_mode', 'type' => 'select', 'label' => 'Payment Mode', 'options' => $paymentModes),
                    ),
                ),
                array(
                    'key' => 'lines',
                    'title' => 'Journal Lines',
                    'fields' => array(
                        array('name' => 'lines', 'type' => 'journal_lines', 'label' => 'Debit / Credit Lines', 'required' => true, 'full' => true),
                    ),
                ),
                array(
                    'key' => 'narration',
                    'title' => 'Narration',
                    'fields' => array(
                        array('name' => 'narration', 'type' => 'textarea', 'label' => 'Narration', 'full' => true),
                    ),
                ),
            ),
        );
    }

    protected function partySchema($type, $title, array $opts, array $paymentModes)
    {
        $modes = isset($opts['modes']) ? $opts['modes'] : array('accounting');
        $base = $this->twoSidedSchema($type, $title, $opts, $paymentModes);
        $base['layout'] = 'two_sided';
        $base['modes'] = $modes;
        $base['default_mode'] = isset($opts['default_mode']) ? $opts['default_mode'] : 'accounting';
        $base['constraints']['require_party'] = true;
        $base['constraints']['duplicate_effect_guard'] = !empty($opts['duplicate_effect_guard']);
        $base['constraints']['allow_stock_items'] = false;

        array_unshift($base['sections'][0]['fields'], array(
            'name' => 'entry_mode',
            'type' => 'select',
            'label' => 'Entry Mode',
            'options' => $modes,
            'required' => true,
        ));

        if (in_array('item', $modes, true)) {
            $base['sections'][] = array(
                'key' => 'items',
                'title' => 'Item Lines (Finance snapshot only)',
                'visible_when_mode' => 'item',
                'fields' => array(
                    array(
                        'name' => 'items',
                        'type' => 'item_lines',
                        'label' => 'Items',
                        'full' => true,
                        'help' => 'Snapshots for Finance accounting only. Does not write Inventory or Procurement.',
                    ),
                ),
            );
        }

        return $base;
    }
}
