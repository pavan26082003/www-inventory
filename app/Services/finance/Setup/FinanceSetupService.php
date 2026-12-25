<?php

namespace App\Services\Finance\Setup;

use App\Services\Finance\FinanceException;

/**
 * Zoho-style Finance business setup. Appearance stays in common settings.
 */
class FinanceSetupService
{
    /** @var SettingsStore */
    protected $settings;

    public function __construct()
    {
        $this->settings = new SettingsStore();
    }

    public function catalog()
    {
        return array(
            array('id' => 'organization', 'title' => 'Organization Settings', 'items' => array(
                array('id' => 'profile', 'label' => 'Organization'),
                array('id' => 'features', 'label' => 'General'),
                array('id' => 'currencies', 'label' => 'Currencies'),
                array('id' => 'terms', 'label' => 'Payment Terms'),
                array('id' => 'opening-balances', 'label' => 'Opening Balances'),
                array('id' => 'customer-portal', 'label' => 'Customer Portal'),
                array('id' => 'vendor-portal', 'label' => 'Vendor Portal'),
                array('id' => 'locations', 'label' => 'Business Locations'),
            )),
            array('id' => 'items', 'title' => 'Items', 'items' => array(
                array('id' => 'item-preferences', 'label' => 'Item Preferences'),
                array('id' => 'units', 'label' => 'Units and Price Lists'),
            )),
            array('id' => 'contacts', 'title' => 'Customers and Vendors', 'items' => array(
                array('id' => 'contacts', 'label' => 'Contact Preferences'),
                array('id' => 'credit-limits', 'label' => 'Credit Limits'),
                array('id' => 'portals', 'label' => 'Portal Preferences'),
            )),
            array('id' => 'sales', 'title' => 'Sales', 'items' => array(
                array('id' => 'quotes', 'label' => 'Quotes'),
                array('id' => 'sales-orders', 'label' => 'Sales Orders'),
                array('id' => 'invoices', 'label' => 'Invoices'),
                array('id' => 'recurring-invoices', 'label' => 'Recurring Invoices'),
                array('id' => 'delivery-challans', 'label' => 'Delivery Challans'),
                array('id' => 'payments-received', 'label' => 'Payments Received'),
                array('id' => 'credit-notes', 'label' => 'Credit Notes'),
            )),
            array('id' => 'purchases', 'title' => 'Purchases', 'items' => array(
                array('id' => 'purchase-orders', 'label' => 'Purchase Orders'),
                array('id' => 'bills', 'label' => 'Bills'),
                array('id' => 'recurring-bills', 'label' => 'Recurring Bills'),
                array('id' => 'payments-made', 'label' => 'Payments Made'),
                array('id' => 'vendor-credits', 'label' => 'Vendor Credits'),
            )),
            array('id' => 'expenses', 'title' => 'Expenses', 'items' => array(
                array('id' => 'expense-preferences', 'label' => 'Expense Preferences'),
                array('id' => 'expense-claims', 'label' => 'Expense Claims'),
                array('id' => 'mileage', 'label' => 'Travel and Mileage'),
            )),
            array('id' => 'payments', 'title' => 'Online Payments', 'items' => array(
                array('id' => 'customer-payments', 'label' => 'Customer Payments'),
                array('id' => 'vendor-payments', 'label' => 'Vendor Payments'),
                array('id' => 'payment-methods', 'label' => 'Payment Methods'),
            )),
            array('id' => 'customization', 'title' => 'Customization', 'items' => array(
                array('id' => 'custom-fields', 'label' => 'Custom Fields'),
                array('id' => 'validation-rules', 'label' => 'Validation Rules'),
                array('id' => 'custom-buttons', 'label' => 'Custom Buttons'),
                array('id' => 'number-series', 'label' => 'Transaction Number Series'),
            )),
            array('id' => 'templates', 'title' => 'Templates', 'items' => array(
                array('id' => 'pdf-templates', 'label' => 'PDF and Document Templates'),
            )),
            array('id' => 'automation', 'title' => 'Automation', 'items' => array(
                array('id' => 'workflows', 'label' => 'Workflow Rules'),
                array('id' => 'approvals', 'label' => 'Approval Workflows'),
                array('id' => 'reminders', 'label' => 'Payment Reminders'),
            )),
            array('id' => 'integrations', 'title' => 'Integrations', 'items' => array(
                array('id' => 'integrations', 'label' => 'Connected Applications'),
            )),
        );
    }

    public function pages()
    {
        $toggle = function ($key, $label) {
            return array('key' => $key, 'label' => $label, 'type' => 'toggle');
        };
        return array(
            'profile' => array('title' => 'Organization Profile', 'fields' => array(
                array('key' => 'trade_name', 'label' => 'Trade name', 'type' => 'text'),
                array('key' => 'industry', 'label' => 'Industry', 'type' => 'text'),
                array('key' => 'fiscal_label', 'label' => 'Books label', 'type' => 'text'),
            )),
            'features' => array('title' => 'General', 'group' => 'Modules', 'fields' => array(
                $toggle('bill_of_supply', 'Bill of Supply'),
                $toggle('quotes', 'Quotes'),
                $toggle('sales_orders', 'Sales Orders'),
                $toggle('delivery_challans', 'Delivery Challans'),
                $toggle('purchase_orders', 'Purchase Orders'),
                $toggle('time_tracking', 'Time Tracking'),
                $toggle('retainer_invoices', 'Retainer Invoices'),
                $toggle('recurring_invoice', 'Recurring Invoice'),
                $toggle('recurring_expense', 'Recurring Expense'),
                $toggle('recurring_bills', 'Recurring Bills'),
                $toggle('recurring_journals', 'Recurring Journals'),
                $toggle('credit_note', 'Credit Note'),
                $toggle('payment_links', 'Payment Links'),
                array('key' => 'retainer_account', 'label' => 'Default account for retainer payments', 'type' => 'text', 'group' => 'Retainer'),
                array('key' => 'week_start', 'label' => 'First day of the work week', 'type' => 'select', 'group' => 'Week', 'options' => array('Monday', 'Sunday', 'Saturday')),
                $toggle('pdf_attach', 'Attach the PDF while emailing an invoice or quote'),
                $toggle('pdf_receipt', 'Attach the payment receipt PDF'),
                $toggle('pdf_encrypt', 'Encrypt the PDF files that I send'),
                $toggle('einvoice_attach', 'Attach the e-invoice file when invoices are emailed'),
                array('key' => 'discount_level', 'label' => 'Discounts', 'type' => 'radio', 'group' => 'Discounts', 'options' => array('I don\'t give discounts', 'At line item level')),
            )),
            'locations' => array('title' => 'Business Locations', 'fields' => array(
                array('key' => 'primary_location', 'label' => 'Primary location', 'type' => 'text'),
                $toggle('track_location', 'Track location on transactions'),
            )),
            'terms' => array('title' => 'Payment Terms', 'fields' => array(
                array('key' => 'default_terms', 'label' => 'Default payment terms', 'type' => 'select', 'options' => array('Due on receipt', 'Net 15', 'Net 30', 'Net 45', 'Net 60')),
            )),
            'item-preferences' => array('title' => 'Item Preferences', 'fields' => array(
                $toggle('inventory_items', 'Inventory items'),
                $toggle('hsn', 'HSN or SAC on items'),
                $toggle('price_lists', 'Price lists'),
            )),
            'units' => array('title' => 'Units and Price Lists', 'fields' => array(
                array('key' => 'default_unit', 'label' => 'Default unit', 'type' => 'text'),
            )),
            'contacts' => array('title' => 'Contact Preferences', 'fields' => array(
                $toggle('customer_notes', 'Customer notes'),
                $toggle('billing_address', 'Billing address'),
                $toggle('shipping_address', 'Shipping address'),
            )),
            'credit-limits' => array('title' => 'Credit Limits', 'fields' => array(
                $toggle('enforce_credit_limit', 'Warn when a customer exceeds the credit limit'),
            )),
            'portals' => array('title' => 'Portal Preferences', 'fields' => array(
                $toggle('customer_portal', 'Customer portal'),
                $toggle('vendor_portal', 'Vendor portal'),
            )),
            'customer-portal' => array('title' => 'Customer Portal', 'fields' => array(
                array('key' => 'portal_url', 'label' => 'Portal URL', 'type' => 'text'),
                array('key' => 'banner', 'label' => 'Banner message', 'type' => 'text'),
                $toggle('prevent_duplicate', 'Prevent duplicate payments'),
                $toggle('self_signup', 'Allow customers to sign up'),
                $toggle('notify_activity', 'Notify me about portal activity'),
                $toggle('in_app', 'Notify via in-app notification'),
                $toggle('comment_email', 'Email customers when I comment'),
                $toggle('upload_docs', 'Allow customers to upload documents'),
                $toggle('forward_docs', 'Allow customers to forward documents'),
                $toggle('reviews', 'Enable customer reviews'),
                $toggle('view_orders', 'Allow customers to view sales orders'),
                $toggle('view_credits', 'Display credit notes in the portal'),
                $toggle('view_projects', 'Allow customers to view projects and timesheets'),
            )),
            'vendor-portal' => array('title' => 'Vendor Portal', 'fields' => array(
                array('key' => 'portal_url', 'label' => 'Portal URL', 'type' => 'text'),
                array('key' => 'banner', 'label' => 'Banner message', 'type' => 'text'),
                $toggle('notify_activity', 'Notify me of every portal activity'),
                $toggle('notify_vendor', 'Notify the vendor when I comment or reject'),
                $toggle('edit_contact', 'Allow vendors to update contact details'),
                $toggle('upload_docs', 'Allow vendors to upload documents'),
            )),
            'currencies' => array('title' => 'Currencies', 'kind' => 'currencies', 'fields' => array(
                array('key' => 'base_currency', 'label' => 'Base currency', 'type' => 'text'),
            )),
            'opening-balances' => array('title' => 'Opening Balances', 'kind' => 'opening', 'fields' => array(
                array('key' => 'migration_date', 'label' => 'Migration date', 'type' => 'text'),
                array('key' => 'receivable_debit', 'label' => 'Accounts receivable debit', 'type' => 'text'),
                array('key' => 'receivable_credit', 'label' => 'Accounts receivable credit', 'type' => 'text'),
                array('key' => 'payable_debit', 'label' => 'Accounts payable debit', 'type' => 'text'),
                array('key' => 'payable_credit', 'label' => 'Accounts payable credit', 'type' => 'text'),
            )),
            'customer-payments' => array('title' => 'Customer Payments', 'kind' => 'gateways'),
            'vendor-payments' => array('title' => 'Vendor Payments', 'kind' => 'vendor-gateway'),
            'invoices' => array('title' => 'Invoices', 'tabs' => array('General', 'Fields', 'Validation Rules', 'Custom Buttons', 'Approvals'), 'fields' => array(
                $toggle('allow_discounts', 'Allow discounts'),
                $toggle('salesperson', 'Enable salesperson field'),
                $toggle('customer_notes', 'Enable customer notes'),
                $toggle('shipping', 'Enable shipping charges'),
                $toggle('invoice_qr', 'Enable invoice QR code'),
                $toggle('partial_payments', 'Allow partial payments'),
                $toggle('payment_reminders', 'Enable payment reminders'),
                array('key' => 'payment_terms', 'label' => 'Default payment terms', 'type' => 'select', 'options' => array('Due on receipt', 'Net 15', 'Net 30', 'Net 45', 'Net 60')),
            )),
            'quotes' => array('title' => 'Quotes', 'tabs' => array('Preferences', 'Fields', 'Buttons', 'Related Lists'), 'fields' => array(
                $toggle('edit_accepted', 'Allow editing of accepted quotes'),
                $toggle('customer_accept', 'Allow customers to accept or decline quotes'),
                array('key' => 'convert_mode', 'label' => 'Accepted quotes', 'type' => 'radio', 'options' => array('Do not convert automatically', 'Convert to a draft invoice', 'Convert and email the invoice')),
                $toggle('hide_zero', 'Hide zero-value line items'),
                $toggle('keep_notes', 'Retain customer notes'),
                $toggle('keep_terms', 'Retain terms and conditions'),
                $toggle('keep_address', 'Retain the address'),
                array('key' => 'terms', 'label' => 'Terms and conditions', 'type' => 'text'),
                $toggle('allow_discounts', 'Allow discounts'),
                $toggle('expiry', 'Require an expiry date'),
            )),
            'sales-orders' => array('title' => 'Sales Orders', 'fields' => array($toggle('allow_discounts', 'Allow discounts'), $toggle('close_when_invoiced', 'Close when fully invoiced'))),
            'recurring-invoices' => array('title' => 'Recurring Invoices', 'fields' => array($toggle('enabled', 'Create recurring invoice profiles'))),
            'delivery-challans' => array('title' => 'Delivery Challans', 'fields' => array($toggle('enabled', 'Use delivery challans'))),
            'payments-received' => array('title' => 'Payments Received', 'fields' => array($toggle('allocate_invoices', 'Allocate receipts to invoices'), $toggle('bank_charges', 'Record bank charges'))),
            'credit-notes' => array('title' => 'Credit Notes', 'fields' => array($toggle('link_invoice', 'Require the original invoice reference'))),
            'purchase-orders' => array('title' => 'Purchase Orders', 'fields' => array($toggle('allow_discounts', 'Allow discounts'))),
            'bills' => array('title' => 'Bills', 'tabs' => array('General', 'Fields', 'Validation Rules', 'Approvals'), 'fields' => array(
                $toggle('allow_discounts', 'Allow discounts'),
                $toggle('require_supplier_invoice', 'Require the supplier invoice number'),
                $toggle('partial_payments', 'Allow partial payments'),
                array('key' => 'payment_terms', 'label' => 'Default payment terms', 'type' => 'select', 'options' => array('Due on receipt', 'Net 15', 'Net 30', 'Net 45')),
            )),
            'recurring-bills' => array('title' => 'Recurring Bills', 'fields' => array($toggle('enabled', 'Create recurring bill profiles'))),
            'payments-made' => array('title' => 'Payments Made', 'fields' => array($toggle('allocate_bills', 'Allocate payments to bills'))),
            'vendor-credits' => array('title' => 'Vendor Credits', 'fields' => array($toggle('link_bill', 'Require the original bill reference'))),
            'expense-preferences' => array('title' => 'Expense Preferences', 'fields' => array($toggle('categories', 'Use expense categories'), $toggle('receipts', 'Attach receipts'))),
            'expense-claims' => array('title' => 'Expense Claims', 'fields' => array($toggle('approval', 'Claims need approval'))),
            'mileage' => array('title' => 'Travel and Mileage', 'fields' => array(
                $toggle('enabled', 'Record mileage'),
                array('key' => 'rate', 'label' => 'Mileage rate', 'type' => 'text'),
            )),
            'payment-methods' => array('title' => 'Payment Methods', 'fields' => array($toggle('cash', 'Cash'), $toggle('bank', 'Bank transfer'), $toggle('upi', 'UPI'), $toggle('card', 'Card'))),
            'gateways' => array('title' => 'Payment Gateways', 'fields' => array(
                array('key' => 'note', 'label' => 'A gateway is connected only after its credentials are verified. Razorpay stays disconnected until that check succeeds.', 'type' => 'note'),
            )),
            'custom-fields' => array('title' => 'Custom Fields', 'kind' => 'fields'),
            'validation-rules' => array('title' => 'Validation Rules', 'kind' => 'rules'),
            'custom-buttons' => array('title' => 'Custom Buttons', 'kind' => 'buttons'),
            'number-series' => array('title' => 'Transaction Number Series', 'fields' => array(
                array('key' => 'invoice_prefix', 'label' => 'Invoice prefix', 'type' => 'text'),
                array('key' => 'bill_prefix', 'label' => 'Bill prefix', 'type' => 'text'),
            )),
            'pdf-templates' => array('title' => 'PDF Templates', 'kind' => 'templates', 'fields' => array(
                array('key' => 'invoice_template', 'label' => 'Layout', 'type' => 'text'),
                array('key' => 'voucher_type', 'label' => 'Document', 'type' => 'select', 'options' => array('sales', 'purchase', 'payment', 'receipt', 'journal', 'contra', 'credit_note', 'debit_note')),
                array('key' => 'printer', 'label' => 'Printer', 'type' => 'select', 'options' => array('regular', 'thermal')),
                array('key' => 'accent', 'label' => 'Accent', 'type' => 'text'),
                array('key' => 'title_color', 'label' => 'Title color', 'type' => 'text'),
                array('key' => 'document_title', 'label' => 'Document title', 'type' => 'text'),
                array('key' => 'company_name', 'label' => 'Company name', 'type' => 'text'),
                array('key' => 'company_address', 'label' => 'Address', 'type' => 'text'),
                array('key' => 'company_email', 'label' => 'Email', 'type' => 'text'),
                array('key' => 'company_phone', 'label' => 'Phone', 'type' => 'text'),
                array('key' => 'company_gstin', 'label' => 'GSTIN', 'type' => 'text'),
                $toggle('default_printer', 'Default printer'),
                $toggle('repeat_header', 'Repeat header'),
                $toggle('show_company', 'Company name'),
                $toggle('show_logo', 'Company logo'),
                $toggle('show_address', 'Address'),
                $toggle('show_email', 'Email'),
                $toggle('show_phone', 'Phone'),
                $toggle('show_gstin', 'GSTIN'),
            )),
            'workflows' => array('title' => 'Workflow Rules', 'fields' => array($toggle('notify_on_post', 'Notify when a transaction is posted'))),
            'approvals' => array('title' => 'Approval Workflows', 'fields' => array($toggle('invoice_approval', 'Invoices need approval before posting'))),
            'reminders' => array('title' => 'Payment Reminders', 'fields' => array($toggle('before_due', 'Remind before the due date'), $toggle('after_due', 'Remind after the due date'))),
            'integrations' => array('title' => 'Connected Applications', 'kind' => 'integrations'),
        );
    }

    public function read(array $context)
    {
        $companyId = (int) $context['company_id'];
        $saved = $this->settings->read($companyId, 'finance', 'setup');
        return array(
            'catalog' => $this->catalog(),
            'pages' => $this->pages(),
            'surfaces' => $this->surfaces(),
            'preferences' => isset($saved['preferences']) && is_array($saved['preferences']) ? $saved['preferences'] : $this->preferenceDefaults(),
            'custom_fields' => isset($saved['custom_fields']) && is_array($saved['custom_fields']) ? $saved['custom_fields'] : array(),
            'validation_rules' => isset($saved['validation_rules']) && is_array($saved['validation_rules']) ? $saved['validation_rules'] : array(),
            'custom_buttons' => isset($saved['custom_buttons']) && is_array($saved['custom_buttons']) ? $saved['custom_buttons'] : array(),
            'layouts' => isset($saved['layouts']) && is_array($saved['layouts']) ? $saved['layouts'] : array(),
        );
    }

    /**
     * Every Finance surface that can be customized: dashboard widgets and module columns.
     */
    public function surfaces()
    {
        $doc = array(
            array('key' => 'number', 'label' => 'Number'),
            array('key' => 'date', 'label' => 'Date'),
            array('key' => 'party', 'label' => 'Party'),
            array('key' => 'reference', 'label' => 'Reference'),
            array('key' => 'due', 'label' => 'Due date'),
            array('key' => 'total', 'label' => 'Amount'),
            array('key' => 'balance', 'label' => 'Balance'),
            array('key' => 'status', 'label' => 'Status'),
            array('key' => 'voucher', 'label' => 'Voucher'),
        );
        $party = array(
            array('key' => 'name', 'label' => 'Name'),
            array('key' => 'company', 'label' => 'Company'),
            array('key' => 'email', 'label' => 'Email'),
            array('key' => 'phone', 'label' => 'Phone'),
            array('key' => 'outstanding', 'label' => 'Outstanding'),
            array('key' => 'status', 'label' => 'Status'),
        );
        return array(
            'home-dashboard' => array('title' => 'Home dashboard', 'kind' => 'widgets', 'items' => array(
                array('key' => 'receivables', 'label' => 'Receivables'),
                array('key' => 'payables', 'label' => 'Payables'),
                array('key' => 'cash', 'label' => 'Cash and bank'),
                array('key' => 'revenue', 'label' => 'Revenue'),
                array('key' => 'purchases', 'label' => 'Purchases'),
                array('key' => 'expenses', 'label' => 'Expenses'),
                array('key' => 'gross_profit', 'label' => 'Gross profit'),
                array('key' => 'net_profit', 'label' => 'Net profit'),
                array('key' => 'performance', 'label' => 'Performance'),
                array('key' => 'outstanding', 'label' => 'Outstanding'),
                array('key' => 'recent', 'label' => 'Recent transactions'),
                array('key' => 'approvals', 'label' => 'Pending approvals'),
            )),
            'finance-dashboard' => array('title' => 'Finance dashboard', 'kind' => 'widgets', 'items' => array(
                array('key' => 'sales', 'label' => 'Total sales'),
                array('key' => 'purchases', 'label' => 'Purchases'),
                array('key' => 'expenses', 'label' => 'Expenses'),
                array('key' => 'collections', 'label' => 'Collections'),
                array('key' => 'profit', 'label' => 'Profit'),
                array('key' => 'outstanding_bills', 'label' => 'Outstanding bills'),
                array('key' => 'links', 'label' => 'Shortcuts'),
                array('key' => 'cashflow', 'label' => 'Cash flow'),
            )),
            'items' => array('title' => 'Items', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Name'),
                array('key' => 'sku', 'label' => 'SKU'),
                array('key' => 'type', 'label' => 'Type'),
                array('key' => 'description', 'label' => 'Description'),
                array('key' => 'rate', 'label' => 'Rate'),
                array('key' => 'hsn', 'label' => 'HSN'),
                array('key' => 'status', 'label' => 'Status'),
            )),
            'customers' => array('title' => 'Customers', 'kind' => 'columns', 'items' => $party),
            'vendors' => array('title' => 'Vendors', 'kind' => 'columns', 'items' => $party),
            'quotes' => array('title' => 'Quotes', 'kind' => 'columns', 'items' => $doc),
            'sales-orders' => array('title' => 'Sales Orders', 'kind' => 'columns', 'items' => $doc),
            'invoices' => array('title' => 'Invoices', 'kind' => 'columns', 'items' => $doc),
            'credit-notes' => array('title' => 'Credit Notes', 'kind' => 'columns', 'items' => $doc),
            'payments-received' => array('title' => 'Payments Received', 'kind' => 'columns', 'items' => $doc),
            'purchase-orders' => array('title' => 'Purchase Orders', 'kind' => 'columns', 'items' => $doc),
            'bills' => array('title' => 'Bills', 'kind' => 'columns', 'items' => $doc),
            'payments-made' => array('title' => 'Payments Made', 'kind' => 'columns', 'items' => $doc),
            'expenses' => array('title' => 'Expenses', 'kind' => 'columns', 'items' => $doc),
            'documents' => array('title' => 'Documents', 'kind' => 'columns', 'items' => $doc),
            'banking' => array('title' => 'Banking', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Account'),
                array('key' => 'number', 'label' => 'Account number'),
                array('key' => 'ledger', 'label' => 'Ledger'),
                array('key' => 'balance', 'label' => 'Balance'),
                array('key' => 'status', 'label' => 'Status'),
            )),
            'budgets' => array('title' => 'Budgets', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Name'),
                array('key' => 'department', 'label' => 'Department'),
                array('key' => 'amount', 'label' => 'Amount'),
                array('key' => 'status', 'label' => 'Status'),
            )),
            'approvals' => array('title' => 'Approvals', 'kind' => 'columns', 'items' => array(
                array('key' => 'subject', 'label' => 'Subject'),
                array('key' => 'status', 'label' => 'Status'),
                array('key' => 'note', 'label' => 'Note'),
            )),
            'projects' => array('title' => 'Projects and time', 'kind' => 'columns', 'items' => array(
                array('key' => 'project', 'label' => 'Project'),
                array('key' => 'date', 'label' => 'Date'),
                array('key' => 'hours', 'label' => 'Hours'),
                array('key' => 'user', 'label' => 'User'),
            )),
            'planning' => array('title' => 'Financial planning', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Name'),
                array('key' => 'status', 'label' => 'Status'),
            )),
            'gst' => array('title' => 'GST', 'kind' => 'columns', 'items' => array(
                array('key' => 'head', 'label' => 'Head'),
                array('key' => 'supply', 'label' => 'Supply'),
                array('key' => 'taxable', 'label' => 'Taxable'),
                array('key' => 'tax', 'label' => 'Tax'),
            )),
            'profit-loss' => array('title' => 'Profit and Loss', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Account'),
                array('key' => 'amount', 'label' => 'Amount'),
            )),
            'cash-flow' => array('title' => 'Cash Flow', 'kind' => 'columns', 'items' => array(
                array('key' => 'name', 'label' => 'Head'),
                array('key' => 'amount', 'label' => 'Amount'),
            )),
            'reports' => array('title' => 'Financial reports', 'kind' => 'widgets', 'items' => array(
                array('key' => 'trial-balance', 'label' => 'Trial balance'),
                array('key' => 'profit-loss', 'label' => 'Profit and loss'),
                array('key' => 'balance-sheet', 'label' => 'Balance sheet'),
                array('key' => 'cash-flow', 'label' => 'Cash flow'),
                array('key' => 'outstanding', 'label' => 'Outstanding'),
            )),
        );
    }

    public function preferenceDefaults()
    {
        return array(
            'features' => array(
                'quotes' => 1, 'sales_orders' => 1, 'delivery_challans' => 0, 'purchase_orders' => 1,
                'time_tracking' => 1, 'retainer_invoices' => 1, 'recurring_invoice' => 1,
                'recurring_expense' => 1, 'recurring_bills' => 1, 'credit_note' => 1,
                'pdf_attach' => 1, 'pdf_encrypt' => 1, 'einvoice_attach' => 1, 'week_start' => 'Monday',
                'expenses' => 1,
            ),
            'terms' => array('default_terms' => 'Net 30'),
            'invoices' => array(
                'allow_discounts' => 1, 'salesperson' => 1, 'customer_notes' => 1, 'shipping' => 0,
                'invoice_qr' => 0, 'partial_payments' => 1, 'payment_reminders' => 0, 'payment_terms' => 'Net 30',
            ),
            'bills' => array('allow_discounts' => 1, 'require_supplier_invoice' => 1, 'partial_payments' => 1, 'payment_terms' => 'Net 30'),
            'payment-methods' => array('cash' => 1, 'bank' => 1, 'upi' => 1, 'card' => 0),
        );
    }

    public function save(array $context, array $input)
    {
        $data = $this->read($context);
        $section = (string) ($input['section'] ?? '');
        if ($section === 'custom_field') {
            $data['custom_fields'][] = $this->field($input);
        } elseif ($section === 'validation_rule') {
            $data['validation_rules'][] = $this->rule($input);
        } elseif ($section === 'custom_button') {
            $data['custom_buttons'][] = $this->button($input);
        } elseif ($section !== '' && isset($data['pages'][$section])) {
            $values = isset($input['values']) && is_array($input['values']) ? $input['values'] : array();
            $clean = array();
            $fields = isset($data['pages'][$section]['fields']) ? $data['pages'][$section]['fields'] : array();
            foreach ($fields as $field) {
                if (($field['type'] ?? '') === 'note' || empty($field['key'])) {
                    continue;
                }
                $key = (string) $field['key'];
                if (!array_key_exists($key, $values)) {
                    continue;
                }
                if (($field['type'] ?? '') === 'toggle') {
                    $clean[$key] = !empty($values[$key]) ? 1 : 0;
                } elseif (($field['type'] ?? '') === 'select' || ($field['type'] ?? '') === 'radio') {
                    $choice = (string) $values[$key];
                    $options = isset($field['options']) && is_array($field['options']) ? $field['options'] : array();
                    $clean[$key] = in_array($choice, $options, true) ? $choice : (string) (isset($options[0]) ? $options[0] : '');
                } else {
                    $clean[$key] = substr(trim((string) $values[$key]), 0, 160);
                }
            }
            $data['preferences'][$section] = $clean;
        } elseif ($section === 'layout') {
            $data['layouts'][$this->layoutModule($data, $input)] = array('items' => $this->layoutItems($data, $input));
        } else {
            throw new FinanceException('Choose a Finance Setup section to save.');
        }
        $this->settings->write((int) $context['company_id'], (int) ($context['user_id'] ?? 0), 'finance', 'setup', array(
            'preferences' => $data['preferences'],
            'custom_fields' => $data['custom_fields'],
            'validation_rules' => $data['validation_rules'],
            'custom_buttons' => $data['custom_buttons'],
            'layouts' => isset($data['layouts']) && is_array($data['layouts']) ? $data['layouts'] : array(),
        ));
        return $this->read($context);
    }

    public function assertModule(array $context, $module, array $input)
    {
        $data = $this->read($context);
        $prefs = isset($data['preferences'][$module]) ? $data['preferences'][$module] : array();
        if (array_key_exists('allow_discounts', $prefs) && empty($prefs['allow_discounts'])) {
            $discount = (string) ($input['discount'] ?? '0');
            if ($discount !== '' && $discount !== '0' && $discount !== '0.00') {
                throw new FinanceException('Discounts are turned off for this module in Finance Setup.');
            }
        }
        if (!empty($prefs['require_supplier_invoice']) && trim((string) ($input['supplier_invoice_no'] ?? $input['reference'] ?? '')) === '') {
            throw new FinanceException('Finance Setup requires the supplier invoice number.');
        }
        foreach ($data['custom_fields'] as $field) {
            if ((string) ($field['module'] ?? '') !== (string) $module || empty($field['active']) || empty($field['required'])) {
                continue;
            }
            $bag = isset($input['custom_fields']) && is_array($input['custom_fields']) ? $input['custom_fields'] : array();
            if (trim((string) ($bag[$field['key']] ?? '')) === '') {
                throw new FinanceException($field['label'] . ' is required.');
            }
        }
        foreach ($data['validation_rules'] as $rule) {
            if ((string) ($rule['module'] ?? '') !== (string) $module || empty($rule['active'])) {
                continue;
            }
            $this->enforce($rule, $input);
        }
    }

    protected function enforce(array $rule, array $input)
    {
        $field = (string) ($rule['field'] ?? '');
        $actual = isset($input[$field]) ? $input[$field] : '';
        if (isset($input['custom_fields'][$field])) {
            $actual = $input['custom_fields'][$field];
        }
        $op = (string) ($rule['operator'] ?? '');
        $expect = (string) ($rule['value'] ?? '');
        $fail = false;
        if ($op === 'required' && trim((string) $actual) === '') {
            $fail = true;
        } elseif ($op === 'equals' && (string) $actual !== $expect) {
            $fail = true;
        } elseif ($op === 'min' && is_numeric($actual) && is_numeric($expect) && (float) $actual < (float) $expect) {
            $fail = true;
        }
        if ($fail) {
            $message = trim((string) ($rule['message'] ?? ''));
            throw new FinanceException($message !== '' ? $message : 'This transaction does not satisfy a Finance validation rule.');
        }
    }

    public function storeRecordValues(array $context, $recordKey, array $values)
    {
        $recordKey = substr(preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $recordKey)), 0, 40);
        if ($recordKey === '') {
            return;
        }
        $clean = array();
        foreach ($values as $key => $value) {
            $key = (string) $key;
            if (strpos($key, 'cf_') !== 0) {
                continue;
            }
            $clean[$key] = substr(trim((string) $value), 0, 80);
        }
        $all = $this->recordValues((int) $context['company_id']);
        $all[$recordKey] = $clean;
        $this->settings->write((int) $context['company_id'], (int) ($context['user_id'] ?? 0), 'finance', 'record-values', $all);
    }

    public function recordValues($companyId)
    {
        $saved = $this->settings->read((int) $companyId, 'finance', 'record-values');
        return is_array($saved) ? $saved : array();
    }

    protected function layoutModule(array $data, array $input)
    {
        $module = substr(trim((string) ($input['module'] ?? '')), 0, 40);
        if ($module === '' || empty($data['surfaces'][$module])) {
            throw new FinanceException('Choose a Finance module to customize.');
        }
        return $module;
    }

    protected function layoutItems(array $data, array $input)
    {
        $module = $this->layoutModule($data, $input);
        $allowed = array();
        foreach ($data['surfaces'][$module]['items'] as $item) {
            $allowed[$item['key']] = true;
        }
        foreach ($data['custom_fields'] as $field) {
            if ((string) ($field['module'] ?? '') === $module && !empty($field['key'])) {
                $allowed[$field['key']] = true;
            }
        }
        $items = array();
        $rows = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = substr(trim((string) ($row['key'] ?? '')), 0, 40);
            if ($key === '' || (empty($allowed[$key]) && !preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key))) {
                continue;
            }
            $items[] = array('key' => $key, 'visible' => !empty($row['visible']) ? 1 : 0);
            unset($allowed[$key]);
        }
        if (!$items) {
            throw new FinanceException('Choose at least one item to show.');
        }
        $visible = 0;
        foreach ($items as $item) {
            if (!empty($item['visible'])) {
                $visible++;
            }
        }
        if ($visible < 1) {
            throw new FinanceException('At least one item has to stay visible.');
        }
        return $items;
    }

    protected function field(array $input)
    {
        $types = array('text', 'number', 'decimal', 'currency', 'date', 'dropdown', 'checkbox', 'lookup');
        $type = (string) ($input['data_type'] ?? 'text');
        if (!in_array($type, $types, true)) {
            throw new FinanceException('Choose a supported custom field type.');
        }
        $label = substr(trim((string) ($input['label'] ?? '')), 0, 80);
        if ($label === '') {
            throw new FinanceException('A custom field needs a label.');
        }
        $module = substr(trim((string) ($input['module'] ?? 'invoices')), 0, 40);
        return array(
            'key' => 'cf_' . substr(md5($module . '|' . $label), 0, 10),
            'module' => $module,
            'label' => $label,
            'data_type' => $type,
            'default_value' => substr(trim((string) ($input['default_value'] ?? '')), 0, 80),
            'required' => !empty($input['required']) ? 1 : 0,
            'active' => 1,
        );
    }

    protected function rule(array $input)
    {
        $ops = array('required', 'equals', 'min');
        $op = (string) ($input['operator'] ?? '');
        if (!in_array($op, $ops, true) || trim((string) ($input['field'] ?? '')) === '') {
            throw new FinanceException('A validation rule needs a field and a supported operator.');
        }
        return array(
            'module' => substr(trim((string) ($input['module'] ?? 'invoices')), 0, 40),
            'field' => substr(trim((string) $input['field']), 0, 40),
            'operator' => $op,
            'value' => substr(trim((string) ($input['value'] ?? '')), 0, 80),
            'message' => substr(trim((string) ($input['message'] ?? '')), 0, 180),
            'active' => 1,
        );
    }

    protected function button(array $input)
    {
        $actions = array('open_invoices', 'open_bills', 'open_payments', 'record_payment');
        $action = (string) ($input['action'] ?? '');
        if (!in_array($action, $actions, true)) {
            throw new FinanceException('Choose a supported button action. Custom code is not allowed.');
        }
        $label = substr(trim((string) ($input['label'] ?? '')), 0, 40);
        if ($label === '') {
            throw new FinanceException('A custom button needs a label.');
        }
        return array(
            'module' => substr(trim((string) ($input['module'] ?? 'invoices')), 0, 40),
            'label' => $label,
            'action' => $action,
        );
    }
}
