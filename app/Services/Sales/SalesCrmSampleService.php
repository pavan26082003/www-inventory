<?php

namespace App\Services\Sales;

/**
 * Seeds starter CRM workspace rows when the tenant CRM lists are empty.
 * Opt out with SALES_SEED_CRM_SAMPLES=0. Never invents Communications/Campaigns data.
 * PHP 7.4 compatible.
 */
class SalesCrmSampleService
{
    /** @var SalesLeadService */
    protected $leads;
    /** @var SalesCustomerService */
    protected $customers;
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->leads = new SalesLeadService();
        $this->customers = new SalesCustomerService();
        $this->model = new \App\Models\Sales\SalesBaseModel();
    }

    public function allowed(array $context): bool
    {
        $raw = getenv('SALES_SEED_CRM_SAMPLES');
        if ($raw !== false && $raw !== null && $raw !== '') {
            $v = strtolower(trim((string) $raw));
            if (in_array($v, array('0', 'false', 'no', 'off'), true)) {
                return false;
            }
            if (in_array($v, array('1', 'true', 'yes', 'on'), true)) {
                return true;
            }
        }
        // Default: do not seed in production unless demo_mode or explicit opt-in.
        if (!empty($context['demo_mode'])) {
            return true;
        }
        return false;
    }

    /**
     * @return int number of leads created
     */
    public function seedLeadsIfEmpty(array $context): int
    {
        if (!$this->allowed($context) || !$this->model->tableExists('sales_leads')) {
            return 0;
        }
        $access = new SalesAccessService();
        if (!$access->isCrmModuleEnabled($context)) {
            return 0;
        }

        $this->ensureLeadOriginColumns();

        $builder = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($builder, $context);
        if ($this->columnExists('sales_leads', 'origin_module')) {
            $builder->where('origin_module', 'crm');
        } else {
            return 0;
        }
        $count = (int) $builder->countAllResults();
        if ($count > 0) {
            return 0;
        }

        $samples = array(
            array('company' => 'ABC Industries', 'contact' => 'Rahul Sharma', 'phone' => '+91 98765 44120', 'email' => 'rahul.sharma@abcindustries.in', 'product' => 'IoT Controller', 'budget' => 1250000, 'source' => 'Website', 'territory' => 'West', 'status' => 'Contacted', 'qualification_status' => 'In Progress'),
            array('company' => 'SmartWorks Pvt Ltd', 'contact' => 'Vikram Desai', 'phone' => '+91 98200 11880', 'email' => 'vikram.d@smartworks.in', 'product' => 'Industrial Gateway', 'budget' => 570000, 'source' => 'IndiaMART', 'territory' => 'South', 'status' => 'Need Assessment', 'qualification_status' => 'In Progress'),
            array('company' => 'Rays Technologies', 'contact' => 'Kabir Singh', 'phone' => '+91 97654 22001', 'email' => 'kabir.s@raystech.in', 'product' => 'Smart Plug', 'budget' => 180000, 'source' => 'Referral', 'territory' => 'West', 'status' => 'New', 'qualification_status' => 'Pending'),
            array('company' => 'Helios Energy', 'contact' => 'Ananya Rao', 'phone' => '+91 90000 77661', 'email' => 'ananya.rao@helios.in', 'product' => 'Sensor Node', 'budget' => 310000, 'source' => 'WhatsApp', 'territory' => 'West', 'status' => 'Qualified', 'qualification_status' => 'Qualified'),
            array('company' => 'Nova Automation', 'contact' => 'Elena Brooks', 'phone' => '+91 98111 33445', 'email' => 'elena.b@novaauto.in', 'product' => 'Automation Panel', 'budget' => 1920000, 'source' => 'Google', 'territory' => 'North', 'status' => 'Contacted', 'qualification_status' => 'In Progress'),
            array('company' => 'Orbit Textiles', 'contact' => 'Ravi Menon', 'phone' => '+91 98430 11990', 'email' => 'ravi.m@orbittex.in', 'product' => 'Industrial Gateway', 'budget' => 342000, 'source' => 'IndiaMART', 'territory' => 'South', 'status' => 'New', 'qualification_status' => 'Pending'),
            array('company' => 'Apex Castings', 'contact' => 'Karan Joshi', 'phone' => '+91 98231 44012', 'email' => 'karan.j@apexcast.in', 'product' => 'Automation Panel', 'budget' => 640000, 'source' => 'Walk-in', 'territory' => 'West', 'status' => 'Qualified', 'qualification_status' => 'Qualified'),
            array('company' => 'Trade Desk Media', 'contact' => 'Omar Farouk', 'phone' => '+91 98877 22110', 'email' => 'omar.f@tradedesk.in', 'product' => 'Smart Plug', 'budget' => 95000, 'source' => 'Facebook', 'territory' => 'East', 'status' => 'Contacted', 'qualification_status' => 'Pending'),
            array('company' => 'Bright Homes Retail', 'contact' => 'Dev Malhotra', 'phone' => '+91 88990 11223', 'email' => 'dev.m@gmail.com', 'product' => 'Smart Plug', 'budget' => 45000, 'source' => 'Instagram', 'territory' => 'West', 'status' => 'New', 'qualification_status' => 'Pending'),
            array('company' => 'Coastal Foods', 'contact' => 'Meera Iyer', 'phone' => '+91 97777 12001', 'email' => 'meera.i@coastalfoods.in', 'product' => 'Annual Maintenance', 'budget' => 200000, 'source' => 'Justdial', 'territory' => 'South', 'status' => 'Need Assessment', 'qualification_status' => 'In Progress'),
            array('company' => 'Skyline Logistics', 'contact' => 'Arjun Patel', 'phone' => '+91 96661 33440', 'email' => 'arjun.p@skylinelog.in', 'product' => 'IoT Controller', 'budget' => 880000, 'source' => 'Ads', 'territory' => 'North', 'status' => 'Contacted', 'qualification_status' => 'In Progress'),
            array('company' => 'GreenField Solar', 'contact' => 'Sneha Kapoor', 'phone' => '+91 95550 22119', 'email' => 'sneha.k@greenfield.in', 'product' => 'Sensor Node', 'budget' => 420000, 'source' => 'Website', 'territory' => 'West', 'status' => 'Qualified', 'qualification_status' => 'Qualified'),
        );

        $created = 0;
        foreach ($samples as $sample) {
            try {
                $row = $this->leads->create($context, array_merge($sample, array(
                    'origin_module' => 'crm',
                )));
                $nid = (int) ($row['numeric_id'] ?? 0);
                if ($nid > 0 && (!empty($sample['status']) || !empty($sample['qualification_status']))) {
                    $this->model->db()->table('sales_leads')->where('id', $nid)->update(array(
                        'status' => (string) ($sample['status'] ?? 'New'),
                        'qualification_status' => (string) ($sample['qualification_status'] ?? 'Pending'),
                    ));
                }
                $created++;
            } catch (\Throwable $e) {
                // continue seeding remaining rows
            }
        }
        return $created;
    }

    /**
     * @return int number of accounts created
     */
    public function seedAccountsIfEmpty(array $context): int
    {
        if (!$this->allowed($context) || !$this->model->tableExists('sales_accounts')) {
            return 0;
        }
        $access = new SalesAccessService();
        if (!$access->isCrmModuleEnabled($context)) {
            return 0;
        }

        $builder = $this->model->db()->table('sales_accounts');
        $this->model->applyTenant($builder, $context);
        if ($this->columnExists('sales_accounts', 'origin_module')) {
            $builder->where('origin_module', 'crm');
        }
        if ((int) $builder->countAllResults() > 0) {
            return 0;
        }

        $samples = array(
            array('name' => 'ABC Industries', 'email' => 'accounts@abcindustries.in', 'phone' => '+91 98765 44120', 'gst' => '27AABCA1180Q1Z1', 'type' => 'CRM Account'),
            array('name' => 'SmartWorks Pvt Ltd', 'email' => 'ops@smartworks.in', 'phone' => '+91 98200 11880', 'gst' => '33AABCS2041P1Z8', 'type' => 'CRM Account'),
            array('name' => 'Helios Energy', 'email' => 'hello@helios.in', 'phone' => '+91 90000 77661', 'gst' => '27AABCH0412P1Z8', 'type' => 'CRM Account'),
            array('name' => 'Nova Automation', 'email' => 'sales@novaauto.in', 'phone' => '+91 98111 33445', 'gst' => '06AABCN4410Q1Z3', 'type' => 'CRM Account'),
            array('name' => 'GreenField Solar', 'email' => 'info@greenfield.in', 'phone' => '+91 95550 22119', 'gst' => '24AABCG8821R1Z2', 'type' => 'CRM Account'),
        );

        $created = 0;
        foreach ($samples as $sample) {
            try {
                $this->customers->create($context, array_merge($sample, array('origin_module' => 'crm')));
                $created++;
            } catch (\Throwable $e) {
                // skip duplicates
            }
        }
        return $created;
    }

    protected function columnExists(string $table, string $column): bool
    {
        try {
            if (!$this->model->tableExists($table)) {
                return false;
            }
            foreach ($this->model->db()->query('SHOW COLUMNS FROM `' . $table . '`')->getResultArray() as $c) {
                if (strcasecmp((string) $c['Field'], $column) === 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }

    protected function ensureLeadOriginColumns(): void
    {
        if (!$this->model->tableExists('sales_leads')) {
            return;
        }
        $alters = array(
            'origin_module' => "ALTER TABLE `sales_leads` ADD COLUMN `origin_module` VARCHAR(20) NOT NULL DEFAULT 'sales'",
            'handed_to_sales_at' => "ALTER TABLE `sales_leads` ADD COLUMN `handed_to_sales_at` DATETIME NULL",
            'handed_to_sales_by' => "ALTER TABLE `sales_leads` ADD COLUMN `handed_to_sales_by` INT UNSIGNED NULL",
            'sales_inquiry_lead_id' => "ALTER TABLE `sales_leads` ADD COLUMN `sales_inquiry_lead_id` INT UNSIGNED NULL",
        );
        foreach ($alters as $col => $sql) {
            if (!$this->columnExists('sales_leads', $col)) {
                try {
                    $this->model->db()->query($sql);
                } catch (\Throwable $e) {
                }
            }
        }
    }
}
