<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;
use Config\ERP_Database;

/**
 * Idempotent Sales/CRM role mapping and linked sample records.
 * Does not change ERP user_type, ERP roles, or existing commercial owners.
 * Praful and Hari stay on the administrator role.
 */
class SalesOperationsBootstrap
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct(?SalesBaseModel $model = null)
    {
        $this->model = $model ?: new SalesBaseModel();
    }

    public function ensure(): array
    {
        if (!$this->model->tableExists('sales_module_settings') || !$this->model->tableExists('sales_roles')) {
            return array('skipped' => true);
        }
        $this->seedRoles();
        $this->seedAssignmentGrants();
        $this->seedSettings();
        $this->seedApprovalRules();
        $this->seedClosureReasons();
        $this->seedCompetitors();
        $map = $this->mapOperationalUsers();
        $this->seedTeams($map);
        $this->seedSampleGraph($map);
        $this->linkCommercialChain($map);
        $this->ensureOperationalSamples();
        $this->ensureSoldGoods();
        $this->ensureCatalogueVolume();
        $this->putSetting(1, 1, 'ops.bootstrap.version', '2026-09-25');
        return array('ready' => true, 'mapped' => array_keys($map));
    }

    protected function seedRoles(): void
    {
        $roles = array(
            array('crm_head', 'CRM Head', 'CRM organisation leadership', 'organisation'),
            array('crm_manager', 'CRM Manager', 'CRM team leadership', 'team'),
            array('crm_executive', 'CRM Executive', 'Own CRM book of work', 'own'),
            array('sales_manager', 'Sales Manager', 'Sales team leadership', 'team'),
            array('operations_user', 'Operations / Fulfilment', 'Orders, dispatch and returns processing', 'team'),
        );
        foreach ($roles as $role) {
            $exists = $this->model->db()->table('sales_roles')->where('code', $role[0])->where('company_id', 0)->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_roles')->insert(array(
                'company_id' => 0,
                'brand_id' => 0,
                'code' => $role[0],
                'name' => $role[1],
                'description' => $role[2],
                'access_scope' => $role[3],
                'is_system' => 1,
                'status' => 'active',
            ));
        }
        $grants = array(
            'crm_executive' => array('sales.access', 'dashboard.view', 'leads.view', 'lead.view', 'leads.create', 'lead.create', 'leads.edit', 'lead.edit', 'activities.view', 'activities.create', 'opportunities.view', 'opportunities.create', 'opportunities.edit', 'crm.view'),
            'crm_manager' => array('sales.access', 'dashboard.view', 'leads.view', 'lead.view', 'leads.assign', 'lead.assign', 'activities.view', 'activities.create', 'opportunities.view', 'opportunities.edit', 'reports.view', 'crm.view', 'assignment.manage'),
            'crm_head' => array('sales.access', 'dashboard.view', 'leads.view', 'lead.view', 'leads.assign', 'lead.assign', 'opportunities.view', 'activities.view', 'activities.create', 'reports.view', 'reports.export', 'crm.view', 'targets.view'),
            'sales_manager' => array('sales.access', 'dashboard.view', 'opportunities.view', 'opportunities.edit', 'quotations.view', 'quotations.approve', 'orders.view', 'reports.view', 'targets.view', 'forecasts.view', 'activities.view', 'activities.create', 'customers.view', 'pricing.view_margin'),
            'operations_user' => array('sales.access', 'dashboard.view', 'orders.view', 'orders.edit', 'returns.view', 'returns.edit', 'customers.view'),
        );
        foreach ($grants as $code => $perms) {
            foreach ($perms as $perm) {
                $row = $this->model->db()->table('sales_role_permissions')
                    ->where('company_id', 0)->where('brand_id', 0)->where('sales_type_id', 0)
                    ->where('role_code', $code)->where('permission_code', $perm)->get()->getRowArray();
                if ($row) {
                    continue;
                }
                $scope = 'own';
                if (in_array($code, array('crm_manager', 'sales_manager', 'operations_user'), true)) {
                    $scope = 'team';
                }
                if (in_array($code, array('crm_head'), true)) {
                    $scope = 'organisation';
                }
                $this->model->db()->table('sales_role_permissions')->insert(array(
                    'company_id' => 0,
                    'brand_id' => 0,
                    'sales_type_id' => 0,
                    'role_code' => $code,
                    'permission_code' => $perm,
                    'scope' => $scope,
                    'is_allowed' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        foreach (array('sales_head', 'regional_sales_manager', 'national_sales_manager') as $code) {
            $row = $this->model->db()->table('sales_role_permissions')
                ->where('company_id', 0)->where('role_code', $code)->where('permission_code', 'activities.view')->get()->getRowArray();
            if ($row) {
                continue;
            }
            $this->model->db()->table('sales_role_permissions')->insert(array(
                'company_id' => 0,
                'brand_id' => 0,
                'sales_type_id' => 0,
                'role_code' => $code,
                'permission_code' => 'activities.view',
                'scope' => $code === 'regional_sales_manager' ? 'territory' : 'organisation',
                'is_allowed' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function seedSettings(): void
    {
        $defaults = array(
            'general.currency' => 'INR',
            'general.date_format' => 'd M Y',
            'general.timezone' => 'Asia/Kolkata',
            'sla.lead_contact_hours' => '4',
            'sla.quote_followup_days' => '2',
            'sla.opportunity_inactive_days' => '7',
            'sla.task_urgent_escalate_hours' => '2',
            'sla.task_normal_escalate_hours' => '24',
            'sla.renewal_reminder_days' => '90,60,30',
            'workload.low_max' => '8',
            'workload.normal_max' => '15',
            'workload.high_max' => '25',
            'quote.validity_days' => '30',
            'handoff.require_contact' => '1',
            'handoff.require_requirement' => '1',
            'handoff.require_value' => '1',
            'handoff.require_close_date' => '1',
            'margin.alert_pct' => '15',
            'sla.handoff_pending_hours' => '48',
            'forecast.commit_probability' => '70',
            'forecast.best_probability' => '40',
            'committee.roles' => 'Decision Maker,Technical Evaluator,Procurement,Finance Approver,End User,Influencer,Champion,Blocker,Other',
        );
        foreach ($defaults as $key => $value) {
            $this->putSetting(1, 1, $key, $value, false);
        }
    }

    protected function seedApprovalRules(): void
    {
        if (!$this->model->tableExists('sales_approval_rules')) {
            return;
        }
        $rules = array(
            array('discount_to_10', 'Discount up to 10%', 'discount_pct', 0, 10, 'sales_executive', 0, 10),
            array('discount_10_20', 'Discount 10 to 20%', 'discount_pct', 10.01, 20, 'sales_manager', 1, 20),
            array('discount_20_30', 'Discount 20 to 30%', 'discount_pct', 20.01, 30, 'sales_head', 1, 30),
            array('discount_above_30', 'Discount above 30%', 'discount_pct', 30.01, 100, 'sales_administrator', 1, 40),
            array('margin_below_15', 'Gross margin below 15%', 'margin_pct', 0, 15, 'sales_head', 1, 50),
        );
        foreach ($rules as $rule) {
            $exists = $this->model->db()->table('sales_approval_rules')
                ->where('company_id', 1)->where('rule_code', $rule[0])->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_approval_rules')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'rule_code' => $rule[0],
                'name' => $rule[1],
                'metric' => $rule[2],
                'min_value' => $rule[3],
                'max_value' => $rule[4],
                'approver_role' => $rule[5],
                'requires_approval' => $rule[6],
                'is_active' => 1,
                'sort_order' => $rule[7],
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function seedClosureReasons(): void
    {
        if (!$this->model->tableExists('sales_lost_reasons')) {
            return;
        }
        if ($this->model->db()->fieldExists('reason_kind', 'sales_lost_reasons')) {
            $won = array(
                array('won_product_fit', 'Product fit'),
                array('won_price', 'Price'),
                array('won_relationship', 'Relationship'),
                array('won_technical', 'Technical capability'),
                array('won_support', 'Support'),
                array('won_availability', 'Availability'),
                array('won_delivery', 'Delivery'),
                array('won_brand', 'Brand preference'),
                array('won_existing', 'Existing customer'),
                array('won_other', 'Other'),
            );
            foreach ($won as $i => $row) {
                $exists = $this->model->db()->table('sales_lost_reasons')->where('company_id', 1)->where('code', $row[0])->get()->getRowArray();
                if ($exists) {
                    continue;
                }
                $this->model->db()->table('sales_lost_reasons')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'code' => $row[0],
                    'name' => $row[1],
                    'category' => 'won',
                    'applies_to' => 'both',
                    'reason_kind' => 'won',
                    'is_active' => 1,
                    'sort_order' => 100 + $i,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function seedCompetitors(): void
    {
        if (!$this->model->tableExists('sales_competitors')) {
            return;
        }
        foreach (array('Siemens Industrial', 'Schneider Electric', 'Rockwell Automation', 'Local Panel Builder') as $name) {
            $exists = $this->model->db()->table('sales_competitors')->where('company_id', 1)->where('name', $name)->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_competitors')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'name' => $name,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    /**
     * @return array<string,int>
     */
    protected function mapOperationalUsers(): array
    {
        $people = $this->erpPeople();
        $byEmail = array();
        foreach ($people as $person) {
            $byEmail[strtolower((string) $person['email'])] = (int) $person['id'];
        }
        $protectedEmails = array(
            'prafulsshah@yahoo.com',
            'harikumarmuthe2025@gmail.com',
            'ikjwala@gmail.com',
        );
        foreach ($protectedEmails as $email) {
            if (!empty($byEmail[$email])) {
                $this->assignRole($byEmail[$email], 'sales_administrator');
            }
        }
        $plan = array(
            'crm_head' => 'keerthi.mupavarapu88@gmail.com',
            'crm_manager' => 'swapnachikky2017@gmail.com',
            'crm_executive' => 'achampeta.shruthi@gmail.com',
            'crm_executive_2' => 'iswari.muthu@gmail.com',
            'sales_head' => 'sateeshh@gmail.com',
            'regional_manager' => 'dksivvam@gmail.com',
            'sales_manager' => 'daliraju.ponnana@gmail.com',
            'salesperson' => 'hrms-demo-user-4@efactor-payroll-demo.local',
            'salesperson_2' => 'factor-user-74@efactor-payroll-demo.local',
            'salesperson_3' => 'factor-user-9102@efactor-payroll-demo.local',
            'operations' => 'sales.dispatch@demo.com',
            'finance' => 'finance.user@demo.com',
        );
        $roleFor = array(
            'crm_head' => 'crm_head',
            'crm_manager' => 'crm_manager',
            'crm_executive' => 'crm_executive',
            'crm_executive_2' => 'crm_executive',
            'sales_head' => 'sales_head',
            'regional_manager' => 'regional_sales_manager',
            'sales_manager' => 'sales_manager',
            'salesperson' => 'sales_executive',
            'salesperson_2' => 'sales_executive',
            'salesperson_3' => 'sales_executive',
            'operations' => 'operations_user',
            'finance' => 'finance_viewer',
        );
        $map = array();
        foreach ($plan as $slot => $email) {
            $id = (int) ($byEmail[strtolower($email)] ?? 0);
            if ($id <= 0 || in_array(strtolower($email), $protectedEmails, true)) {
                continue;
            }
            $this->assignRole($id, $roleFor[$slot]);
            $map[$slot] = $id;
        }
        return $map;
    }

    protected function assignRole(int $userId, string $code): void
    {
        if ($userId <= 0) {
            return;
        }
        $role = $this->model->db()->table('sales_roles')->where('code', $code)->where('status', 'active')->get()->getRowArray();
        if (!$role) {
            return;
        }
        $existingQ = $this->model->db()->table('sales_user_roles')
            ->where('user_id', $userId)->where('status', 'active');
        if ($this->model->salesUserRolesHasColumn('brand_id')) {
            $existingQ->where('brand_id', 'BR26W3Z5V8AD');
        } elseif ($this->model->salesUserRolesHasColumn('company_id')) {
            $existingQ->where('company_id', 1);
        }
        $existing = $existingQ->get()->getRowArray();
        if ($existing) {
            return;
        }
        $insert = array(
            'user_id' => $userId,
            'role_key' => (string) $role['code'],
            'effective_from' => date('Y-m-d'),
            'status' => 'active',
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->salesUserRolesHasColumn('company_id')) {
            $insert['company_id'] = 1;
        }
        if ($this->model->salesUserRolesHasColumn('brand_id')) {
            $insert['brand_id'] = 'BR26W3Z5V8AD';
        }
        if ($this->model->salesUserRolesHasColumn('branch_id')) {
            $insert['branch_id'] = 'BH26NDX76FG5';
        }
        $this->model->db()->table('sales_user_roles')->insert($insert);
    }

    protected function seedTeams(array $map): void
    {
        if (!$this->model->tableExists('sales_teams') || empty($map['sales_manager'])) {
            return;
        }
        $teams = array(
            array('code' => 'sales-west', 'name' => 'West Industrial Sales', 'manager' => 'sales_manager', 'members' => array('salesperson', 'salesperson_2', 'salesperson_3')),
            array('code' => 'crm-hyd', 'name' => 'Hyderabad CRM Desk', 'manager' => 'crm_manager', 'members' => array('crm_executive', 'crm_executive_2')),
        );
        foreach ($teams as $team) {
            if (empty($map[$team['manager']])) {
                continue;
            }
            $row = $this->model->db()->table('sales_teams')->where('company_id', 1)->where('code', $team['code'])->get()->getRowArray();
            if (!$row) {
                $this->model->db()->table('sales_teams')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'code' => $team['code'],
                    'name' => $team['name'],
                    'manager_user_id' => $map[$team['manager']],
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                $teamId = (int) $this->model->db()->insertID();
            } else {
                $teamId = (int) $row['id'];
            }
            $memberSlots = array_merge(array($team['manager']), $team['members']);
            foreach ($memberSlots as $slot) {
                if (empty($map[$slot])) {
                    continue;
                }
                $member = $this->model->db()->table('sales_team_members')
                    ->where('team_id', $teamId)->where('user_id', $map[$slot])->where('status', 'active')->get()->getRowArray();
                if ($member) {
                    continue;
                }
                $this->model->db()->table('sales_team_members')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'team_id' => $teamId,
                    'user_id' => $map[$slot],
                    'member_role' => $slot === $team['manager'] ? 'manager' : 'member',
                    'effective_from' => date('Y-m-d'),
                    'status' => 'active',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        $this->seedTarget($map);
    }

    protected function seedTarget(array $map): void
    {
        if (!$this->model->tableExists('sales_targets') || empty($map['salesperson'])) {
            return;
        }
        $start = date('Y-m-01');
        $end = date('Y-m-t');
        foreach (array('salesperson' => 1800000, 'salesperson_2' => 1500000, 'sales_manager' => 5000000) as $slot => $value) {
            if (empty($map[$slot])) {
                continue;
            }
            $exists = $this->model->db()->table('sales_targets')
                ->where('company_id', 1)->where('owner_user_id', $map[$slot])
                ->where('period_start', $start)->where('metric', 'revenue')->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_targets')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'sales_type_id' => 2,
                'target_level' => 'user',
                'owner_user_id' => $map[$slot],
                'period_type' => 'monthly',
                'period_start' => $start,
                'period_end' => $end,
                'metric' => 'revenue',
                'target_value' => $value,
                'status' => 'Active',
                'notes' => 'Monthly revenue target',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function seedSampleGraph(array $map): void
    {
        if (empty($map['salesperson']) || !$this->model->tableExists('sales_accounts')) {
            return;
        }
        $marker = $this->model->db()->table('sales_accounts')->where('external_ref', 'OPS2026-ABC')->get()->getRowArray();
        if ($marker) {
            return;
        }
        $crm = (int) ($map['crm_executive'] ?? 0);
        $sales = (int) $map['salesperson'];
        $sales2 = (int) ($map['salesperson_2'] ?? $sales);
        $accounts = array(
            array('OPS-ABC', 'ABC Automation Pvt Ltd', 'Hyderabad', 'Discrete manufacturing', 'OPS2026-ABC', $sales, 2500000, 860000),
            array('OPS-NOVA', 'Nova Industries', 'Pune', 'Process', 'OPS2026-NOVA', $sales2, 1500000, 210000),
            array('OPS-TITAN', 'Titan Manufacturing', 'Ahmedabad', 'Automotive', 'OPS2026-TITAN', $sales, 4000000, 0),
            array('OPS-VERTEX', 'Vertex Systems', 'Bengaluru', 'Electronics', 'OPS2026-VERTEX', $sales2, 1200000, 140000),
            array('OPS-PRIME', 'Prime Controls', 'Chennai', 'Utilities', 'OPS2026-PRIME', $sales, 900000, 75000),
        );
        $accountIds = array();
        foreach ($accounts as $a) {
            $this->model->db()->table('sales_accounts')->insert(array(
                'account_no' => $a[0],
                'name' => $a[1],
                'account_type' => 'Customer',
                'industry' => $a[3],
                'city' => $a[2],
                'state' => $a[2] === 'Hyderabad' ? 'Telangana' : 'India',
                'country' => 'India',
                'territory' => 'West',
                'credit_limit' => $a[6],
                'outstanding_amount' => $a[7],
                'external_ref' => $a[4],
                'sales_type_id' => 2,
                'owner_user_id' => $a[5],
                'status' => 'Active',
                'company_id' => 1,
                'brand_id' => 1,
                'created_by' => $crm ?: $sales,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $accountIds[$a[0]] = (int) $this->model->db()->insertID();
        }
        if (!empty($accountIds['OPS-ABC']) && $this->model->db()->fieldExists('parent_account_id', 'sales_accounts')) {
            $this->model->db()->table('sales_accounts')->where('id', $accountIds['OPS-NOVA'])->update(array(
                'parent_account_id' => $accountIds['OPS-ABC'],
            ));
        }
        $contacts = array(
            array('OPS-ABC', 'Meera Iyer', 'Procurement Manager', 'meera.iyer@abc-automation.example'),
            array('OPS-ABC', 'Arvind Rao', 'Plant Head', 'arvind.rao@abc-automation.example'),
            array('OPS-NOVA', 'Kavita Shah', 'Technical Manager', 'kavita.shah@nova-industries.example'),
            array('OPS-TITAN', 'Sanjay Patel', 'Finance Manager', 'sanjay.patel@titan-mfg.example'),
            array('OPS-VERTEX', 'Divya Nair', 'Operations Manager', 'divya.nair@vertex-systems.example'),
        );
        $contactIds = array();
        foreach ($contacts as $c) {
            $this->model->db()->table('sales_contacts')->insert(array(
                'account_id' => $accountIds[$c[0]] ?? null,
                'name' => $c[1],
                'designation' => $c[2],
                'email' => $c[3],
                'phone' => '+91 40 4000 2100',
                'is_primary' => 1,
                'is_decision_maker' => $c[2] === 'Plant Head' || $c[2] === 'Finance Manager' ? 1 : 0,
                'owner_user_id' => $sales,
                'company_id' => 1,
                'brand_id' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $contactIds[$c[1]] = (int) $this->model->db()->insertID();
        }
        $this->seedLead($crm ?: $sales, $accountIds, 'LD-OPS-ABC', 'ABC Automation connectivity enquiry', 'Qualified', 'Website', 1200000, 'Meera Iyer');
        $this->seedLead($crm ?: $sales, $accountIds, 'LD-OPS-NOVA', 'Nova Industries line monitoring', 'Follow-up', 'Trade Show', 850000, 'Kavita Shah');
        $this->seedLead($crm ?: $sales, $accountIds, 'LD-OPS-TITAN', 'Titan plant data capture', 'Sales Ready', 'Referral', 2500000, 'Sanjay Patel');
        if ($this->model->tableExists('crm_opportunities')) {
            $this->model->db()->table('crm_opportunities')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'opp_no' => 'OPP-OPS-TITAN',
                'name' => 'Titan Factory Automation Upgrade',
                'account_id' => $accountIds['OPS-TITAN'] ?? null,
                'contact_id' => $contactIds['Sanjay Patel'] ?? null,
                'account_name' => 'Titan Manufacturing',
                'contact_name' => 'Sanjay Patel',
                'product' => 'Industrial Gateway',
                'quantity' => 15,
                'expected_value' => 2500000,
                'probability' => 60,
                'expected_close' => date('Y-m-d', strtotime('+45 days')),
                'stage' => 'Evaluation',
                'owner_user_id' => $crm ?: $sales,
                'territory' => 'West',
                'source' => 'Referral',
                'next_step' => 'Confirm technical specifications with Plant Engineering',
                'status' => 'Open',
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $oppId = (int) $this->model->db()->insertID();
            if ($oppId && $this->model->tableExists('crm_requirements')) {
                $this->model->db()->table('crm_requirements')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'opportunity_id' => $oppId,
                    'account_id' => $accountIds['OPS-TITAN'] ?? null,
                    'summary' => '15 industrial gateways with Modbus TCP and Ethernet connectivity',
                    'product_service' => 'Industrial Gateway',
                    'quantity' => 15,
                    'technical_requirements' => 'Modbus TCP and Ethernet connectivity for the Ahmedabad press shop.',
                    'use_case' => 'Factory automation upgrade',
                    'budget' => 2500000,
                    'timeline' => 'Decision in 45 days',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
            if ($oppId && $this->model->tableExists('crm_opportunity_contacts')) {
                $this->model->db()->table('crm_opportunity_contacts')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'opportunity_id' => $oppId,
                    'contact_id' => $contactIds['Sanjay Patel'] ?? null,
                    'contact_name' => 'Sanjay Patel',
                    'role_name' => 'Finance Approver',
                    'influence' => 'High',
                    'decision_authority' => 'Budget',
                    'is_primary' => 1,
                    'notes' => 'Signs commercial approval after plant engineering sign-off.',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        $dealId = $this->seedDeal($sales, $accountIds['OPS-ABC'] ?? null, $contactIds['Meera Iyer'] ?? null, 'DL-OPS-ABC', 'ABC Factory Connectivity Upgrade', 'Quotation', 1450000, 55);
        $quoteId = $this->seedQuote($sales, $dealId, $accountIds['OPS-ABC'] ?? null, 'QT-2026-0042', 1450000, 8);
        if ($quoteId && $this->model->tableExists('sales_payment_milestones')) {
            $parts = array(
                array('Advance', 30, 'PO received'),
                array('Before dispatch', 40, 'Ready to ship'),
                array('After delivery', 20, 'Delivery'),
                array('After installation', 10, 'Installation'),
            );
            $i = 1;
            foreach ($parts as $part) {
                $this->model->db()->table('sales_payment_milestones')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'entity_type' => 'quote',
                    'entity_id' => $quoteId,
                    'milestone' => $part[0],
                    'percentage' => $part[1],
                    'amount' => round(1450000 * $part[1] / 100, 2),
                    'due_event' => $part[2],
                    'invoice_status' => 'Not invoiced',
                    'payment_status' => 'Unpaid',
                    'sort_order' => $i++,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        if ($this->model->tableExists('sales_customer_pos') && $quoteId) {
            $this->model->db()->table('sales_customer_pos')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'po_number' => 'PO-ABC-260925-18',
                'po_date' => date('Y-m-d'),
                'account_id' => $accountIds['OPS-ABC'] ?? null,
                'quote_id' => $quoteId,
                'deal_id' => $dealId,
                'amount' => 1450000,
                'payment_terms' => '30% advance, balance against milestones',
                'delivery_terms' => '6 weeks from drawing approval',
                'verification_status' => 'Received',
                'notes' => 'Customer purchase order for the factory connectivity upgrade.',
                'owner_user_id' => $sales,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        if ($this->model->tableExists('sales_contracts')) {
            $this->model->db()->table('sales_contracts')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'contract_no' => 'CT-2026-AMC-014',
                'title' => 'Annual Support and Maintenance Agreement',
                'account_id' => $accountIds['OPS-VERTEX'] ?? null,
                'contract_type' => 'AMC',
                'start_date' => date('Y-m-d', strtotime('-300 days')),
                'end_date' => date('Y-m-d', strtotime('+65 days')),
                'renewal_date' => date('Y-m-d', strtotime('+35 days')),
                'contract_value' => 480000,
                'sla_text' => 'Next business day response for critical faults',
                'payment_terms' => '100% annual in advance',
                'amc_type' => 'Comprehensive',
                'renewal_type' => 'Auto reminder',
                'status' => 'Expiring',
                'notes' => 'Renewal discussion due with Vertex operations.',
                'owner_user_id' => $sales2,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        if ($this->model->tableExists('sales_work_tasks')) {
            $this->model->db()->table('sales_work_tasks')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'task_no' => 'TSK-OPS-001',
                'title' => 'Confirm technical specifications with Plant Engineering',
                'description' => 'Walk through Modbus TCP and Ethernet requirements for the Titan press shop.',
                'instructions' => 'Capture quantity, panel locations and decision timeline.',
                'assigned_by' => (int) ($map['sales_manager'] ?? $sales),
                'assigned_to' => $sales,
                'related_entity_type' => 'account',
                'related_entity_id' => $accountIds['OPS-TITAN'] ?? null,
                'related_label' => 'Titan Manufacturing',
                'priority' => 'High',
                'due_at' => date('Y-m-d 17:00:00'),
                'status' => 'Assigned',
                'next_action' => 'Call plant engineering',
                'source_key' => 'OPS2026-TASK-TITAN',
                'created_by' => (int) ($map['sales_manager'] ?? $sales),
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $taskId = (int) $this->model->db()->insertID();
            if ($taskId && $this->model->tableExists('sales_work_task_events')) {
                $this->model->db()->table('sales_work_task_events')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'task_id' => $taskId,
                    'event_type' => 'assigned',
                    'note' => 'Manager assigned the task',
                    'new_value' => 'Assigned',
                    'actor_user_id' => (int) ($map['sales_manager'] ?? $sales),
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function seedLead(int $owner, array $accounts, string $no, string $name, string $status, string $source, float $value, string $contact): void
    {
        $exists = $this->model->db()->table('sales_leads')->where('lead_no', $no)->get()->getRowArray();
        if ($exists) {
            return;
        }
        $row = array(
            'lead_no' => $no,
            'name' => $contact,
            'company_name' => $name,
            'sales_type_id' => 2,
            'status' => $status,
            'source' => $source,
            'owner_user_id' => $owner,
            'company_id' => 1,
            'brand_id' => 1,
            'origin_module' => 'crm',
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('estimated_value', 'sales_leads')) {
            $row['estimated_value'] = $value;
        }
        if ($this->model->db()->fieldExists('contact_name', 'sales_leads')) {
            $row['contact_name'] = $contact;
        }
        $this->model->db()->table('sales_leads')->insert($row);
    }

    protected function seedDeal(int $owner, $accountId, $contactId, string $no, string $name, string $stage, float $amount, int $prob): int
    {
        $exists = $this->model->db()->table('sales_deals')->where('deal_no', $no)->get()->getRowArray();
        if ($exists) {
            return (int) $exists['id'];
        }
        $deal = array(
            'deal_no' => $no,
            'name' => $name,
            'account_id' => $accountId,
            'primary_contact_id' => $contactId,
            'sales_type_id' => 2,
            'status' => 'Open',
            'probability' => $prob,
            'amount' => $amount,
            'expected_revenue' => round($amount * $prob / 100, 2),
            'cost_estimate' => round($amount * 0.62, 2),
            'owner_user_id' => $owner,
            'company_id' => 1,
            'brand_id' => 1,
            'expected_close_date' => date('Y-m-d', strtotime('+30 days')),
            'next_action' => 'Discuss revised quotation after procurement review',
            'created_at' => date('Y-m-d H:i:s'),
        );
        if ($this->model->db()->fieldExists('stage', 'sales_deals')) {
            $deal['stage'] = $stage;
        }
        $this->model->db()->table('sales_deals')->insert($deal);
        return (int) $this->model->db()->insertID();
    }

    protected function seedQuote(int $owner, int $dealId, $accountId, string $no, float $total, float $discountPct): int
    {
        if (!$this->model->tableExists('sales_quotes')) {
            return 0;
        }
        $exists = $this->model->db()->table('sales_quotes')->where('quote_no', $no)->get()->getRowArray();
        if ($exists) {
            return (int) $exists['id'];
        }
        $subtotal = round($total / (1 - ($discountPct / 100)), 2);
        $discount = round($subtotal - $total, 2);
        $this->model->db()->table('sales_quotes')->insert(array(
            'quote_no' => $no,
            'title' => 'ABC Factory Connectivity Upgrade — Version 2',
            'company_id' => 1,
            'brand_id' => 1,
            'sales_type_id' => 2,
            'deal_id' => $dealId ?: null,
            'account_id' => $accountId,
            'version_count' => 2,
            'currency' => 'INR',
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'discount_pct' => $discountPct,
            'tax_amount' => round($total * 0.18, 2),
            'total_amount' => round($total * 1.18, 2),
            'margin_pct' => 28,
            'valid_until' => date('Y-m-d', strtotime('+21 days')),
            'payment_terms' => 'Milestone schedule',
            'delivery_terms' => '6 weeks from drawing approval',
            'warranty_terms' => '12 months from commissioning',
            'status' => 'Sent',
            'approval_status' => 'Approved',
            'owner_user_id' => $owner,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->model->db()->insertID();
    }

    protected function putSetting(int $companyId, int $brandId, string $key, string $value, bool $overwrite = false): void
    {
        $row = $this->model->db()->table('sales_module_settings')
            ->where('company_id', $companyId)->where('brand_id', $brandId)->where('setting_key', $key)->get()->getRowArray();
        if ($row && !$overwrite) {
            return;
        }
        if ($row) {
            $this->model->db()->table('sales_module_settings')->where('id', $row['id'])->update(array(
                'setting_value' => $value,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            return;
        }
        $this->model->db()->table('sales_module_settings')->insert(array(
            'company_id' => $companyId,
            'brand_id' => $brandId,
            'setting_key' => $key,
            'setting_value' => $value,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * Fill relational gaps on the existing sample graph. Never reassigns owners.
     */
    protected function linkCommercialChain(array $map): void
    {
        $abc = $this->model->db()->table('sales_accounts')->where('external_ref', 'OPS2026-ABC')->get()->getRowArray();
        $titan = $this->model->db()->table('sales_accounts')->where('external_ref', 'OPS2026-TITAN')->get()->getRowArray();
        if (!$abc) {
            return;
        }
        $crm = (int) ($map['crm_executive'] ?? 0);
        $sales = (int) ($map['salesperson'] ?? 0);
        $manager = (int) ($map['sales_manager'] ?? 0);
        $deal = $this->model->db()->table('sales_deals')->where('deal_no', 'DL-OPS-ABC')->get()->getRowArray();
        if ($deal && empty($deal['team_id']) && $this->model->tableExists('sales_teams')) {
            $team = $this->model->db()->table('sales_teams')->where('code', 'sales-west')->get()->getRowArray();
            if ($team) {
                $this->model->db()->table('sales_deals')->where('id', (int) $deal['id'])->update(array('team_id' => (int) $team['id']));
                $deal['team_id'] = (int) $team['id'];
            }
        }
        $quote = $this->model->tableExists('sales_quotes')
            ? $this->model->db()->table('sales_quotes')->where('quote_no', 'QT-2026-0042')->get()->getRowArray()
            : null;
        $meera = $this->model->db()->table('sales_contacts')->where('account_id', (int) $abc['id'])->where('name', 'Meera Iyer')->get()->getRowArray();
        $arvind = $this->model->db()->table('sales_contacts')->where('account_id', (int) $abc['id'])->where('name', 'Arvind Rao')->get()->getRowArray();
        $oppId = 0;
        if ($this->model->tableExists('crm_opportunities')) {
            $opp = $this->model->db()->table('crm_opportunities')->where('opp_no', 'OPP-OPS-ABC')->get()->getRowArray();
            if (!$opp) {
                $this->model->db()->table('crm_opportunities')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'opp_no' => 'OPP-OPS-ABC',
                    'name' => 'ABC Factory Connectivity Upgrade',
                    'account_id' => (int) $abc['id'],
                    'contact_id' => $meera ? (int) $meera['id'] : null,
                    'account_name' => 'ABC Automation Pvt Ltd',
                    'contact_name' => 'Meera Iyer',
                    'product' => 'Industrial Gateway',
                    'quantity' => 10,
                    'expected_value' => 1450000,
                    'probability' => 55,
                    'expected_close' => date('Y-m-d', strtotime('+30 days')),
                    'stage' => 'Handed to Sales',
                    'owner_user_id' => $crm ?: (int) ($abc['owner_user_id'] ?? 0),
                    'source' => 'Website',
                    'next_step' => 'Sales owns the quotation. CRM keeps the requirement and buying committee.',
                    'status' => 'Open',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                $oppId = (int) $this->model->db()->insertID();
            } else {
                $oppId = (int) $opp['id'];
            }
        }
        if ($oppId && $this->model->tableExists('crm_requirements')) {
            $req = $this->model->db()->table('crm_requirements')->where('opportunity_id', $oppId)->get()->getRowArray();
            if (!$req) {
                $this->model->db()->table('crm_requirements')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'opportunity_id' => $oppId,
                    'account_id' => (int) $abc['id'],
                    'summary' => 'Connect the Hyderabad press shop with industrial gateways and panel installation.',
                    'product_service' => 'Industrial Gateway',
                    'quantity' => 10,
                    'technical_requirements' => 'Modbus TCP, Ethernet, and panel-side installation.',
                    'use_case' => 'Factory connectivity upgrade',
                    'budget' => 1450000,
                    'timeline' => 'Procurement review this month',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        if ($oppId && $meera && $this->model->tableExists('crm_opportunity_contacts')) {
            $this->ensureStakeholder($oppId, $meera, 'Procurement', 'High', 'Commercial documents', 1, 'Issues the customer purchase order after finance review.');
        }
        if ($oppId && $arvind) {
            $this->ensureStakeholder($oppId, $arvind, 'Decision Maker', 'High', 'Technical acceptance', 0, 'Plant head confirms the specification before PO release.');
        }
        if ($oppId && $deal && $this->model->tableExists('crm_sales_handoffs')) {
            $handoff = $this->model->db()->table('crm_sales_handoffs')->where('opportunity_id', $oppId)->get()->getRowArray();
            if (!$handoff) {
                $this->model->db()->table('crm_sales_handoffs')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'handoff_no' => 'HO-OPS-ABC',
                    'opportunity_id' => $oppId,
                    'account_id' => (int) $abc['id'],
                    'contact_id' => $meera ? (int) $meera['id'] : null,
                    'final_value' => 1450000,
                    'customer_requirement' => 'Factory connectivity upgrade',
                    'crm_owner_user_id' => $crm,
                    'sales_owner_user_id' => (int) ($deal['owner_user_id'] ?? $sales),
                    'sales_owner_name' => '',
                    'status' => 'Accepted',
                    'sales_record_id' => (int) $deal['id'],
                    'sales_record_type' => 'deal',
                    'sales_record_ref' => 'DL-OPS-ABC',
                    'accepted_at' => date('Y-m-d H:i:s'),
                    'created_by' => $crm,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-5 days')),
                ));
                $handoffId = (int) $this->model->db()->insertID();
                $this->model->db()->table('crm_opportunities')->where('id', $oppId)->update(array(
                    'sales_handoff_id' => $handoffId,
                    'status' => 'Open',
                ));
            }
        }
        if ($deal && $this->model->tableExists('sales_deal_competitors')) {
            $comp = $this->model->db()->table('sales_deal_competitors')->where('deal_id', (int) $deal['id'])->get()->getRowArray();
            if (!$comp) {
                $master = $this->model->tableExists('sales_competitors')
                    ? $this->model->db()->table('sales_competitors')->where('name', 'Siemens Industrial')->get()->getRowArray()
                    : null;
                $row = array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'deal_id' => (int) $deal['id'],
                    'competitor_name' => 'Siemens Industrial',
                    'product_offered' => 'Industrial gateway bundle',
                    'quoted_price' => 1580000,
                    'strengths' => 'Installed base in other ABC plants.',
                    'weaknesses' => 'Longer delivery on Ethernet modules.',
                    'threat_level' => 'High',
                    'notes' => 'Procurement is comparing delivery, not only price.',
                    'created_at' => date('Y-m-d H:i:s'),
                );
                if ($master && $this->model->db()->fieldExists('competitor_id', 'sales_deal_competitors')) {
                    $row['competitor_id'] = (int) $master['id'];
                }
                $this->model->db()->table('sales_deal_competitors')->insert($row);
            }
        }
        if ($quote && $this->model->tableExists('sales_quote_items')) {
            $item = $this->model->db()->table('sales_quote_items')->where('quote_id', (int) $quote['id'])->get()->getRowArray();
            if (!$item) {
                $productId = $this->ensureProductFamily();
                $unit = round(((float) $quote['subtotal']) / 10, 2);
                $this->model->db()->table('sales_quote_items')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'quote_id' => (int) $quote['id'],
                    'product_id' => $productId ?: null,
                    'product_name' => 'Industrial Gateway',
                    'description' => 'Modbus TCP gateway for the Hyderabad press shop.',
                    'quantity' => 10,
                    'uom' => 'Nos',
                    'unit_price' => $unit,
                    'cost_price' => round($unit * 0.72, 2),
                    'discount_pct' => (float) ($quote['discount_pct'] ?? 8),
                    'discount_amount' => round(((float) $quote['discount_amount']) / 10, 2) * 10,
                    'tax_rate' => 18,
                    'tax_amount' => (float) ($quote['tax_amount'] ?? 0),
                    'line_total' => (float) $quote['subtotal'] - (float) $quote['discount_amount'],
                    'sort_order' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        if ($quote && $this->model->tableExists('sales_quote_versions')) {
            $ver = $this->model->db()->table('sales_quote_versions')->where('quote_id', (int) $quote['id'])->get()->getRowArray();
            if (!$ver) {
                $this->model->db()->table('sales_quote_versions')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'quote_id' => (int) $quote['id'],
                    'version_no' => 1,
                    'revision_label' => 'V1',
                    'reason' => 'First commercial offer before procurement review.',
                    'subtotal' => (float) $quote['subtotal'],
                    'discount_amount' => 0,
                    'discount_pct' => 0,
                    'tax_amount' => round((float) $quote['subtotal'] * 0.18, 2),
                    'total_amount' => round((float) $quote['subtotal'] * 1.18, 2),
                    'status' => 'Superseded',
                    'is_current' => 0,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-12 days')),
                ));
                $this->model->db()->table('sales_quote_versions')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'quote_id' => (int) $quote['id'],
                    'version_no' => 2,
                    'revision_label' => 'V2',
                    'reason' => 'Revised after procurement asked for an 8% commercial adjustment.',
                    'subtotal' => (float) $quote['subtotal'],
                    'discount_amount' => (float) $quote['discount_amount'],
                    'discount_pct' => (float) $quote['discount_pct'],
                    'tax_amount' => (float) $quote['tax_amount'],
                    'total_amount' => (float) $quote['total_amount'],
                    'margin_pct' => (float) ($quote['margin_pct'] ?? 0),
                    'status' => 'Sent',
                    'is_current' => 1,
                    'created_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
                ));
            }
        }
        $contract = $this->model->tableExists('sales_contracts')
            ? $this->model->db()->table('sales_contracts')->where('contract_no', 'CT-2026-AMC-014')->get()->getRowArray()
            : null;
        if ($contract && $this->model->tableExists('sales_contract_amendments')) {
            $amend = $this->model->db()->table('sales_contract_amendments')->where('contract_id', (int) $contract['id'])->get()->getRowArray();
            if (!$amend) {
                $this->model->db()->table('sales_contract_amendments')->insert(array(
                    'company_id' => 1,
                    'contract_id' => (int) $contract['id'],
                    'version_no' => 1,
                    'summary' => 'Original annual support terms recorded. Later changes are added, not overwritten.',
                    'snapshot_json' => json_encode(array('value' => $contract['contract_value'], 'end_date' => $contract['end_date'])),
                    'created_at' => date('Y-m-d H:i:s', strtotime('-300 days')),
                ));
            }
            $ms = $this->model->db()->table('sales_payment_milestones')->where('entity_type', 'contract')->where('entity_id', (int) $contract['id'])->get()->getRowArray();
            if (!$ms) {
                $this->model->db()->table('sales_payment_milestones')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'entity_type' => 'contract',
                    'entity_id' => (int) $contract['id'],
                    'milestone' => 'Annual in advance',
                    'percentage' => 100,
                    'amount' => (float) $contract['contract_value'],
                    'due_event' => 'Contract start',
                    'invoice_status' => 'Not invoiced',
                    'payment_status' => 'Unpaid',
                    'sort_order' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        if ($deal && $sales && $manager && $this->model->tableExists('sales_work_tasks')) {
            $this->ensureSampleTask($manager, $sales, 'Discuss revised quotation after procurement review', 'deal', (int) $deal['id'], 'DL-OPS-ABC', 'OPS2026-TASK-ABC-QUOTE', date('Y-m-d 17:00:00', strtotime('+1 day')), 'Assigned');
            $this->ensureSampleTask($manager, $sales, 'Collection follow-up for ABC Automation outstanding', 'account', (int) $abc['id'], 'ABC Automation Pvt Ltd', 'OPS2026-TASK-ABC-COLLECT', date('Y-m-d 11:00:00', strtotime('-2 days')), 'Assigned');
        }
        if ($this->model->tableExists('sales_teams') && $this->model->tableExists('crm_opportunities')) {
            $crmTeam = $this->model->db()->table('sales_teams')->where('code', 'crm-hyd')->get()->getRowArray();
            if ($crmTeam) {
                $this->model->db()->table('crm_opportunities')->whereIn('opp_no', array('OPP-OPS-TITAN', 'OPP-OPS-ABC'))->where('team_id', null)->update(array(
                    'team_id' => (int) $crmTeam['id'],
                ));
            }
        }
        if ($titan && $crm && $this->model->tableExists('crm_opportunities')) {
            $titanOpp = $this->model->db()->table('crm_opportunities')->where('opp_no', 'OPP-OPS-TITAN')->get()->getRowArray();
            if ($titanOpp) {
                $crmManager = (int) ($map['crm_manager'] ?? $crm);
                $this->ensureSampleTask($crmManager, $crm, 'Confirm technical specifications with Plant Engineering', 'opportunity', (int) $titanOpp['id'], 'Titan Factory Automation Upgrade', 'OPS2026-TASK-TITAN-OPP', date('Y-m-d 16:00:00'), 'In Progress');
            }
        }
        if ($this->model->tableExists('sales_targets')) {
            $companyTarget = $this->model->db()->table('sales_targets')->where('company_id', 1)->where('target_level', 'company')->where('period_start', date('Y-m-01'))->get()->getRowArray();
            if (!$companyTarget) {
                $this->model->db()->table('sales_targets')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'target_level' => 'company',
                    'period_type' => 'monthly',
                    'period_start' => date('Y-m-01'),
                    'period_end' => date('Y-m-t'),
                    'metric' => 'revenue',
                    'target_value' => 8000000,
                    'status' => 'Active',
                    'notes' => 'Company revenue target for the current month.',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        $po = $this->model->tableExists('sales_customer_pos')
            ? $this->model->db()->table('sales_customer_pos')->where('po_number', 'PO-ABC-260925-18')->get()->getRowArray()
            : null;
        if ($po && trim((string) $po['billing_address']) === '') {
            $this->model->db()->table('sales_customer_pos')->where('id', (int) $po['id'])->update(array(
                'billing_address' => 'ABC Automation Pvt Ltd, Industrial Estate, Hyderabad, Telangana',
                'shipping_address' => 'Press shop, ABC Automation plant, Hyderabad',
                'attachment_note' => 'Customer PO scan is held with procurement. No external file store is connected.',
            ));
            $po = $this->model->db()->table('sales_customer_pos')->where('id', (int) $po['id'])->get()->getRowArray();
        }
        $this->ensureAbcOrder($po);
        $this->ensureAssignmentSamples($map);
    }

    protected function seedAssignmentGrants(): void
    {
        $extra = array(
            'crm_manager' => array('customers.view', 'customers.edit', 'targets.view', 'targets.edit'),
            'crm_head' => array('customers.view', 'customers.edit', 'assignment.manage', 'targets.edit'),
            'sales_manager' => array('leads.assign', 'lead.assign', 'customers.edit', 'assignment.manage', 'targets.edit'),
            'sales_head' => array('leads.assign', 'assignment.manage', 'customers.edit', 'targets.edit'),
            'regional_sales_manager' => array('leads.assign', 'customers.edit', 'assignment.manage'),
        );
        foreach ($extra as $code => $perms) {
            foreach ($perms as $perm) {
                $row = $this->model->db()->table('sales_role_permissions')
                    ->where('company_id', 0)->where('role_code', $code)->where('permission_code', $perm)->get()->getRowArray();
                if ($row) {
                    continue;
                }
                $this->model->db()->table('sales_role_permissions')->insert(array(
                    'company_id' => 0,
                    'brand_id' => 0,
                    'sales_type_id' => 0,
                    'role_code' => $code,
                    'permission_code' => $perm,
                    'scope' => 'team',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function ensureOperationalSamples(): void
    {
        if (!$this->model->tableExists('sales_customer_pos') || !$this->model->tableExists('sales_accounts')) {
            return;
        }
        $samples = array(
            array('PO-TITAN-MANUAL', 'OPS-TITAN', 'Manual', 'Not required', 860000),
            array('PO-NOVA-UPLOAD', 'OPS-NOVA', 'Upload', 'Not required', 540000),
            array('PO-VERTEX-EMAIL', 'OPS-VERTEX', 'Email', 'Pending', 390000),
        );
        foreach ($samples as $sample) {
            $exists = $this->model->db()->table('sales_customer_pos')->where('po_number', $sample[0])->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $account = $this->model->db()->table('sales_accounts')->where('account_no', $sample[1])->get()->getRowArray();
            if (!$account) {
                continue;
            }
            $row = array(
                'company_id' => 1,
                'brand_id' => 1,
                'po_number' => $sample[0],
                'po_date' => date('Y-m-d', strtotime('-3 days')),
                'account_id' => (int) $account['id'],
                'amount' => $sample[4],
                'verification_status' => 'Received',
                'notes' => $sample[2] === 'Email'
                    ? 'Received via email. Mailbox integration is pending, so no external message was created.'
                    : 'Sales record only. Finance and inventory are not updated from this PO.',
                'attachment_note' => $sample[2] === 'Upload' ? 'Customer PO scan noted in Sales. File storage is the document on the PO.' : '',
                'owner_user_id' => null,
                'created_at' => date('Y-m-d H:i:s'),
            );
            if ($this->model->db()->fieldExists('received_via', 'sales_customer_pos')) {
                $row['received_via'] = $sample[2];
            }
            if ($this->model->db()->fieldExists('integration_status', 'sales_customer_pos')) {
                $row['integration_status'] = $sample[3];
            }
            $this->model->db()->table('sales_customer_pos')->insert($row);
        }
        $fixes = array(
            'PO-TITAN-MANUAL' => array('Manual', 'Not required'),
            'PO-NOVA-UPLOAD' => array('Upload', 'Not required'),
            'PO-VERTEX-EMAIL' => array('Email', 'Pending'),
            'PO-ABC-260925-18' => array('Manual', 'Not required'),
        );
        foreach ($fixes as $number => $pair) {
            try {
                $this->model->db()->query(
                    'UPDATE sales_customer_pos SET received_via = ?, integration_status = ? WHERE po_number = ? AND (received_via IS NULL OR received_via = \'\')',
                    array($pair[0], $pair[1], $number)
                );
            } catch (\Throwable $e) {
            }
        }
        if ($this->model->tableExists('sales_contracts')) {
            $exists = $this->model->db()->table('sales_contracts')->where('contract_no', 'CT-PRIME-AMC-026')->get()->getRowArray();
            $prime = $this->model->db()->table('sales_accounts')->where('account_no', 'OPS-PRIME')->get()->getRowArray();
            if (!$exists && $prime) {
                $this->model->db()->table('sales_contracts')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'contract_no' => 'CT-PRIME-AMC-026',
                    'title' => 'Prime Controls annual maintenance',
                    'account_id' => (int) $prime['id'],
                    'contract_type' => 'AMC',
                    'start_date' => date('Y-m-d', strtotime('-11 months')),
                    'end_date' => date('Y-m-d', strtotime('+20 days')),
                    'renewal_date' => date('Y-m-d', strtotime('+10 days')),
                    'contract_value' => 240000,
                    'status' => 'Expiring',
                    'notes' => 'Renewal is a sales follow-up. No finance invoice is created from this contract.',
                    'owner_user_id' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function ensureAssignmentSamples(array $map): void
    {
        $crm = (int) ($map['crm_executive'] ?? 0);
        if ($crm > 0 && $this->model->tableExists('sales_leads')) {
            $open = $this->model->db()->table('sales_leads')->where('lead_no', 'LD-OPS-OPEN')->get()->getRowArray();
            if (!$open) {
                $team = $this->model->db()->table('sales_teams')->where('code', 'crm-hyd')->get()->getRowArray();
                $lead = array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'sales_type_id' => 2,
                    'lead_no' => 'LD-OPS-OPEN',
                    'name' => 'Kavita Shah',
                    'company_name' => 'Nova Industries',
                    'source' => 'Website',
                    'status' => 'New',
                    'origin_module' => 'crm',
                    'owner_user_id' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                );
                if ($this->model->db()->fieldExists('contact_name', 'sales_leads')) {
                    $lead['contact_name'] = 'Kavita Shah';
                }
                if ($this->model->db()->fieldExists('estimated_value', 'sales_leads')) {
                    $lead['estimated_value'] = 420000;
                }
                if ($team && $this->model->db()->fieldExists('team_id', 'sales_leads')) {
                    $lead['team_id'] = (int) $team['id'];
                }
                $this->model->db()->table('sales_leads')->insert($lead);
            }
        }
        if ($this->model->tableExists('sales_accounts')) {
            $queue = $this->model->db()->table('sales_accounts')->where('account_no', 'OPS-QUEUE')->get()->getRowArray();
            if (!$queue) {
                $this->model->db()->table('sales_accounts')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'account_no' => 'OPS-QUEUE',
                    'name' => 'Unassigned territory account',
                    'account_type' => 'customer',
                    'status' => 'active',
                    'owner_user_id' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
        if ($this->model->tableExists('sales_returns') && $this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->where('order_no', 'SO-OPS-ABC')->get()->getRowArray();
            $exists = $this->model->db()->table('sales_returns')->where('return_no', 'RET-OPS-001')->get()->getRowArray();
            if ($order && !$exists) {
                $row = array(
                    'return_no' => 'RET-OPS-001',
                    'company_id' => 1,
                    'brand_id' => 1,
                    'order_id' => (int) $order['id'],
                    'account_id' => $order['account_id'] ?? null,
                    'amount' => 0,
                    'reason' => 'Damaged item',
                    'status' => 'Approved',
                    'owner_user_id' => (int) ($order['owner_user_id'] ?? 0) ?: null,
                    'created_by' => (int) ($map['sales_manager'] ?? 0) ?: null,
                    'created_at' => date('Y-m-d H:i:s'),
                );
                if ($this->model->db()->fieldExists('resolution', 'sales_returns')) {
                    $row['resolution'] = 'Replacement';
                }
                if ($this->model->db()->fieldExists('inventory_status', 'sales_returns')) {
                    $row['inventory_status'] = 'Awaiting Receipt';
                }
                if ($this->model->db()->fieldExists('credit_note_status', 'sales_returns')) {
                    $row['credit_note_status'] = 'Not Required';
                }
                if ($this->model->db()->fieldExists('qty', 'sales_returns')) {
                    $row['qty'] = 1;
                }
                $this->model->db()->table('sales_returns')->insert($row);
            }
        }
    }

    protected function ensureAbcOrder(?array $po): void
    {
        if (!$po || !$this->model->tableExists('sales_orders')) {
            return;
        }
        $existing = $this->model->db()->table('sales_orders')->where('company_id', 1)->where('customer_po_no', 'PO-ABC-260925-18')->get()->getRowArray();
        if ($existing) {
            if (empty($po['order_id'])) {
                $this->model->db()->table('sales_customer_pos')->where('id', (int) $po['id'])->update(array('order_id' => (int) $existing['id']));
            }
            return;
        }
        $this->model->db()->table('sales_orders')->insert(array(
            'order_no' => 'SO-OPS-ABC',
            'customer_po_no' => 'PO-ABC-260925-18',
            'customer_po_date' => $po['po_date'] ?? date('Y-m-d'),
            'company_id' => 1,
            'brand_id' => 1,
            'account_id' => $po['account_id'] ?? null,
            'deal_id' => $po['deal_id'] ?? null,
            'quote_id' => $po['quote_id'] ?? null,
            'order_date' => date('Y-m-d'),
            'currency' => 'INR',
            'total_amount' => (float) ($po['amount'] ?? 0),
            'balance_amount' => (float) ($po['amount'] ?? 0),
            'payment_terms' => (string) ($po['payment_terms'] ?? ''),
            'delivery_terms' => (string) ($po['delivery_terms'] ?? ''),
            'billing_address' => (string) ($po['billing_address'] ?? ''),
            'delivery_address' => (string) ($po['shipping_address'] ?? ''),
            'status' => 'Confirmed',
            'fulfilment_status' => 'Pending',
            'invoice_status' => 'Pending',
            'payment_status' => 'Unpaid',
            'notes' => 'Linked from PO-ABC-260925-18. Inventory allocation and the finance invoice are not created here.',
            'owner_user_id' => (int) ($po['owner_user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $orderId = (int) $this->model->db()->insertID();
        $this->model->db()->table('sales_customer_pos')->where('id', (int) $po['id'])->update(array(
            'order_id' => $orderId,
            'verification_status' => 'Converted',
        ));
        if ($orderId > 0 && !empty($po['quote_id']) && $this->model->tableExists('sales_quote_items') && $this->model->tableExists('sales_order_items')) {
            $lines = $this->model->db()->table('sales_quote_items')->where('quote_id', (int) $po['quote_id'])->get()->getResultArray();
            foreach ($lines as $line) {
                $this->model->db()->table('sales_order_items')->insert(array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'order_id' => $orderId,
                    'quote_item_id' => (int) ($line['id'] ?? 0) ?: null,
                    'product_id' => $line['product_id'] ?? null,
                    'product_name' => (string) ($line['product_name'] ?? 'Item'),
                    'sku' => (string) ($line['sku'] ?? ''),
                    'quantity' => (float) ($line['quantity'] ?? 1),
                    'delivered_quantity' => 0,
                    'uom' => (string) ($line['uom'] ?? 'Nos'),
                    'unit_price' => (float) ($line['unit_price'] ?? 0),
                    'discount_pct' => (float) ($line['discount_pct'] ?? 0),
                    'tax_rate' => (float) ($line['tax_rate'] ?? 0),
                    'line_total' => (float) ($line['line_total'] ?? 0),
                    'status' => 'Pending',
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }

    protected function ensureStakeholder(int $oppId, array $contact, string $role, string $influence, string $authority, int $primary, string $notes): void
    {
        $exists = $this->model->db()->table('crm_opportunity_contacts')->where('opportunity_id', $oppId)->where('contact_id', (int) $contact['id'])->get()->getRowArray();
        if ($exists) {
            return;
        }
        $this->model->db()->table('crm_opportunity_contacts')->insert(array(
            'company_id' => 1,
            'brand_id' => 1,
            'opportunity_id' => $oppId,
            'contact_id' => (int) $contact['id'],
            'contact_name' => (string) $contact['name'],
            'role_name' => $role,
            'influence' => $influence,
            'decision_authority' => $authority,
            'is_primary' => $primary,
            'notes' => $notes,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function ensureSampleTask(int $by, int $to, string $title, string $type, int $id, string $label, string $key, string $due, string $status): void
    {
        if ($by <= 0 || $to <= 0) {
            return;
        }
        $exists = $this->model->db()->table('sales_work_tasks')->where('company_id', 1)->where('source_key', $key)->get()->getRowArray();
        if ($exists) {
            return;
        }
        $this->model->db()->table('sales_work_tasks')->insert(array(
            'company_id' => 1,
            'brand_id' => 1,
            'task_no' => $key,
            'title' => $title,
            'instructions' => $title,
            'assigned_by' => $by,
            'assigned_to' => $to,
            'related_entity_type' => $type,
            'related_entity_id' => $id,
            'related_label' => $label,
            'priority' => 'High',
            'due_at' => $due,
            'status' => $status,
            'source_key' => $key,
            'created_by' => $by,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $taskId = (int) $this->model->db()->insertID();
        $this->model->db()->table('sales_work_task_events')->insert(array(
            'company_id' => 1,
            'brand_id' => 1,
            'task_id' => $taskId,
            'event_type' => 'assigned',
            'note' => 'Manager assigned the task',
            'new_value' => 'Assigned',
            'actor_user_id' => $by,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if ($status === 'In Progress') {
            $this->model->db()->table('sales_work_task_events')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'task_id' => $taskId,
                'event_type' => 'start',
                'note' => 'Work started with the customer team',
                'old_value' => 'Assigned',
                'new_value' => 'In Progress',
                'actor_user_id' => $to,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function ensureCatalogueVolume(): void
    {
        if (!$this->model->tableExists('sales_products') || !$this->model->tableExists('sales_orders')) {
            return;
        }
        $products = $this->catalogueProducts();
        $ids = array();
        foreach ($products as $index => $product) {
            $existing = $this->model->db()->table('sales_products')->where('company_id', 1)->where('sku', $product['sku'])->get()->getRowArray();
            if ($existing) {
                if ($index < 12) {
                    $ids[] = (int) $existing['id'];
                }
                continue;
            }
            $row = $this->keepColumns('sales_products', array(
                'company_id' => 1,
                'brand_id' => 1,
                'sku' => $product['sku'],
                'name' => $product['name'],
                'description' => $product['name'] . ' for industrial sales orders.',
                'category' => $product['category'],
                'product_type' => 'goods',
                'type' => 'product',
                'product_role' => 'base',
                'uom' => 'Nos',
                'unit' => 'Nos',
                'list_price' => $product['price'],
                'standard_price' => $product['price'],
                'cost_price' => $product['cost'],
                'tax_rate' => 18,
                'tax_pct' => 18,
                'is_subscription' => 0,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $this->model->db()->table('sales_products')->insert($row);
            if ($index < 12) {
                $ids[] = (int) $this->model->db()->insertID();
            }
        }
        if (count($ids) < 12) {
            return;
        }
        $accounts = $this->model->tableExists('sales_accounts')
            ? $this->model->db()->table('sales_accounts')->select('id, name')->where('company_id', 1)->orderBy('id', 'ASC')->limit(8)->get()->getResultArray()
            : array();
        if (!$accounts) {
            return;
        }
        $owners = array(9103, 74, 9102);
        $core = array();
        foreach ($products as $index => $product) {
            if ($index >= 12) {
                break;
            }
            $product['id'] = $ids[$index];
            $core[] = $product;
        }
        for ($n = 1; $n <= 12; $n++) {
            $orderNo = sprintf('SO-CAT-%02d', $n);
            if ($this->model->db()->table('sales_orders')->where('order_no', $orderNo)->countAllResults()) {
                continue;
            }
            $account = $accounts[($n - 1) % count($accounts)];
            $owner = $owners[($n - 1) % count($owners)];
            $subtotal = 0.0;
            $lines = array();
            foreach ($core as $pIndex => $product) {
                $qty = (($n + $pIndex) % 3) + 1;
                $line = round($qty * $product['price'], 2);
                $subtotal += $line;
                $lines[] = array('product' => $product, 'qty' => $qty, 'amount' => $line);
            }
            $tax = round($subtotal * 0.18, 2);
            $total = round($subtotal + $tax, 2);
            $orderDate = date('Y-m-d', strtotime('2026-06-01 +' . ($n * 4) . ' days'));
            $this->model->db()->table('sales_orders')->insert($this->keepColumns('sales_orders', array(
                'order_no' => $orderNo,
                'company_id' => 1,
                'brand_id' => 1,
                'account_id' => (int) $account['id'],
                'order_date' => $orderDate,
                'currency' => 'INR',
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'balance_amount' => $n % 4 === 0 ? 0 : $total,
                'paid_amount' => $n % 4 === 0 ? $total : 0,
                'status' => 'Confirmed',
                'fulfilment_status' => array('Pending', 'Packed', 'Dispatched', 'Delivered')[$n % 4],
                'invoice_status' => 'Issued',
                'payment_status' => $n % 4 === 0 ? 'Paid' : 'Unpaid',
                'owner_user_id' => $owner,
                'created_by' => $owner,
                'created_at' => $orderDate . ' 10:00:00',
            )));
            $orderId = (int) $this->model->db()->insertID();
            foreach ($lines as $sort => $line) {
                $this->model->db()->table('sales_order_items')->insert($this->keepColumns('sales_order_items', array(
                    'company_id' => 1,
                    'brand_id' => 1,
                    'order_id' => $orderId,
                    'product_id' => (int) $line['product']['id'],
                    'product_name' => $line['product']['name'],
                    'sku' => $line['product']['sku'],
                    'quantity' => $line['qty'],
                    'uom' => 'Nos',
                    'unit_price' => $line['product']['price'],
                    'tax_rate' => 18,
                    'tax_amount' => round($line['amount'] * 0.18, 2),
                    'line_total' => round($line['amount'] * 1.18, 2),
                    'sort_order' => $sort + 1,
                    'created_at' => $orderDate . ' 10:00:00',
                )));
            }
            $invNo = sprintf('INV-CAT-%02d', $n);
            $paid = $n % 4 === 0;
            $this->model->db()->table('sales_invoices')->insert($this->keepColumns('sales_invoices', array(
                'invoice_no' => $invNo,
                'company_id' => 1,
                'brand_id' => 1,
                'order_id' => $orderId,
                'account_id' => (int) $account['id'],
                'invoice_date' => $orderDate,
                'due_date' => date('Y-m-d', strtotime($orderDate . ' +30 days')),
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'paid_amount' => $paid ? $total : 0,
                'balance_amount' => $paid ? 0 : $total,
                'status' => $paid ? 'Paid' : 'Issued',
                'payment_status' => $paid ? 'Paid' : 'Unpaid',
                'owner_user_id' => $owner,
                'created_by' => $owner,
                'created_at' => $orderDate . ' 11:00:00',
            )));
            $invoiceId = (int) $this->model->db()->insertID();
            if ($this->model->tableExists('sales_invoice_items')) {
                foreach ($lines as $sort => $line) {
                    $this->model->db()->table('sales_invoice_items')->insert($this->keepColumns('sales_invoice_items', array(
                        'invoice_id' => $invoiceId,
                        'product_id' => (int) $line['product']['id'],
                        'product_name' => $line['product']['name'],
                        'sku' => $line['product']['sku'],
                        'quantity' => $line['qty'],
                        'uom' => 'Nos',
                        'unit_price' => $line['product']['price'],
                        'tax_rate' => 18,
                        'tax_amount' => round($line['amount'] * 0.18, 2),
                        'line_total' => round($line['amount'] * 1.18, 2),
                        'sort_order' => $sort + 1,
                    )));
                }
            }
            $deliveryStatus = array('Pending', 'Packed', 'Dispatched', 'Delivered')[$n % 4];
            $this->model->db()->table('sales_deliveries')->insert($this->keepColumns('sales_deliveries', array(
                'delivery_no' => sprintf('DLV-CAT-%02d', $n),
                'company_id' => 1,
                'brand_id' => 1,
                'order_id' => $orderId,
                'account_id' => (int) $account['id'],
                'status' => $deliveryStatus,
                'transporter' => array('BlueDart', 'Delhivery', 'Company van')[$n % 3],
                'tracking_no' => 'TRK-CAT-' . $n,
                'owner_user_id' => $owner,
                'created_by' => $owner,
                'created_at' => $orderDate . ' 15:00:00',
                'delivered_at' => $deliveryStatus === 'Delivered' ? $orderDate . ' 18:00:00' : null,
            )));
            $this->insertCatalogueReturn($n, $orderId, $orderNo, $invoiceId, $invNo, $account, $owner, $orderDate, $lines);
        }
    }

    protected function insertCatalogueReturn(int $n, int $orderId, string $orderNo, int $invoiceId, string $invNo, array $account, int $owner, string $orderDate, array $lines): void
    {
        if (!$this->model->tableExists('sales_returns')) {
            return;
        }
        $returnNo = sprintf('RET-CAT-%02d', $n);
        $replacement = $n % 2 === 1;
        $goodsBack = $n % 3;
        $received = $goodsBack === 0 ? 'Received' : ($goodsBack === 1 ? 'Partial' : 'Not received');
        $creditSent = !$replacement && $received !== 'Not received';
        $asked = date('Y-m-d H:i:s', strtotime($orderDate . ' +10 days'));
        $qty = 0.0;
        $amount = 0.0;
        $itemRows = array();
        foreach ($lines as $line) {
            $sold = (float) $line['qty'];
            $askedQty = $received === 'Partial' ? max(1, (int) floor($sold / 2)) : $sold;
            if ($askedQty > $sold) {
                $askedQty = $sold;
            }
            $qty += $askedQty;
            $lineAmount = round($askedQty * $line['product']['price'], 2);
            $amount += $lineAmount;
            $itemRows[] = array(
                'company_id' => 1,
                'brand_id' => 1,
                'product_id' => (int) $line['product']['id'],
                'product_name' => $line['product']['name'],
                'sku' => $line['product']['sku'],
                'uom' => 'Nos',
                'sold_qty' => $sold,
                'return_qty' => $askedQty,
                'replacement_qty' => $replacement ? $askedQty : 0,
                'unit_price' => $line['product']['price'],
                'line_total' => $lineAmount,
                'action_type' => $replacement ? 'replacement' : 'return_credit',
                'return_reason' => $replacement ? 'Customer asked for a replacement' : 'Customer asked for a credit note',
                'sort_order' => count($itemRows) + 1,
                'created_at' => $asked,
            );
        }
        $this->model->db()->table('sales_returns')->insert($this->keepColumns('sales_returns', array(
            'return_no' => $returnNo,
            'company_id' => 1,
            'brand_id' => 1,
            'order_id' => $orderId,
            'order_no' => $orderNo,
            'invoice_id' => $invoiceId,
            'invoice_no' => $invNo,
            'account_id' => (int) $account['id'],
            'amount' => $amount,
            'qty' => $qty,
            'reason' => $replacement ? 'Damaged on delivery' : 'Wrong specification',
            'condition_note' => $received === 'Received' ? 'All products received back' : ($received === 'Partial' ? 'Only part of the quantity came back' : 'Goods not received yet'),
            'return_type' => $replacement ? 'replacement' : 'return_credit',
            'resolution' => $replacement ? 'Replacement' : 'Credit Note',
            'inventory_status' => $received,
            'credit_note_status' => $creditSent ? 'Sent' : 'Not sent',
            'credit_note_no' => $creditSent ? sprintf('CN-CAT-%02d', $n) : null,
            'credit_note_amount' => $creditSent ? $amount : 0,
            'credit_note_date' => $creditSent ? date('Y-m-d', strtotime($asked)) : null,
            'status' => $creditSent ? 'Credit Note Issued' : ($replacement && $received === 'Received' ? 'Approved' : 'Under Review'),
            'owner_user_id' => $owner,
            'created_by' => $owner,
            'created_at' => $asked,
        )));
        $returnId = (int) $this->model->db()->insertID();
        if ($this->model->tableExists('sales_return_items')) {
            foreach ($itemRows as $item) {
                $item['return_id'] = $returnId;
                $this->model->db()->table('sales_return_items')->insert($this->keepColumns('sales_return_items', $item));
            }
        }
    }

    protected function catalogueProducts(): array
    {
        $rows = array(
            array('PRD-CAT-01', 'Press shop gateway', 'Automation', 145000, 98000),
            array('PRD-CAT-02', 'Servo drive 5kW', 'Drives', 86000, 54000),
            array('PRD-CAT-03', 'PLC rack 16 slot', 'Controls', 72000, 41000),
            array('PRD-CAT-04', 'HMI panel 15 inch', 'Controls', 48000, 27000),
            array('PRD-CAT-05', 'Encoder kit', 'Sensors', 12500, 6400),
            array('PRD-CAT-06', 'Safety light curtain', 'Safety', 39000, 21000),
            array('PRD-CAT-07', 'VFD panel 15kW', 'Drives', 112000, 76000),
            array('PRD-CAT-08', 'Conveyor motor 3hp', 'Machinery', 28000, 16000),
            array('PRD-CAT-09', 'Hydraulic power pack', 'Machinery', 156000, 99000),
            array('PRD-CAT-10', 'Pneumatic valve bank', 'Pneumatics', 22000, 11000),
            array('PRD-CAT-11', 'Load cell 5 ton', 'Sensors', 18500, 9000),
            array('PRD-CAT-12', 'Industrial switch 8 port', 'Networking', 16000, 7500),
            array('PRD-CAT-13', 'Cable drag chain', 'Accessories', 8400, 3200),
            array('PRD-CAT-14', 'Control transformer', 'Electrical', 9600, 4100),
            array('PRD-CAT-15', 'MCCB 250A', 'Electrical', 14200, 7800),
            array('PRD-CAT-16', 'Proximity sensor M18', 'Sensors', 2800, 900),
            array('PRD-CAT-17', 'Photoelectric sensor', 'Sensors', 3600, 1200),
            array('PRD-CAT-18', 'Linear guide 800mm', 'Mechanics', 19000, 11000),
            array('PRD-CAT-19', 'Ball screw 1200mm', 'Mechanics', 24000, 14000),
            array('PRD-CAT-20', 'Gearbox ratio 20', 'Mechanics', 31000, 18000),
            array('PRD-CAT-21', 'Coolant pump', 'Machinery', 7800, 3400),
            array('PRD-CAT-22', 'Spindle motor 7.5kW', 'Machinery', 94000, 61000),
            array('PRD-CAT-23', 'Tool turret 8 station', 'Machinery', 210000, 146000),
            array('PRD-CAT-24', 'Chuck 250mm', 'Tooling', 42000, 25000),
            array('PRD-CAT-25', 'Collet set', 'Tooling', 6500, 2200),
            array('PRD-CAT-26', 'Coolant nozzle kit', 'Accessories', 1800, 600),
            array('PRD-CAT-27', 'Operator pendant', 'Controls', 27000, 15000),
            array('PRD-CAT-28', 'IO remote rack', 'Controls', 33000, 19000),
            array('PRD-CAT-29', 'Ethernet module', 'Networking', 11500, 5200),
            array('PRD-CAT-30', 'Power supply 24V 20A', 'Electrical', 8900, 4100),
            array('PRD-CAT-31', 'Panel AC 1000W', 'Panels', 46000, 28000),
            array('PRD-CAT-32', 'Floor cabinet 2000mm', 'Panels', 18500, 9000),
            array('PRD-CAT-33', 'Cable gland kit', 'Accessories', 2200, 700),
            array('PRD-CAT-34', 'Terminal block set', 'Electrical', 1500, 400),
            array('PRD-CAT-35', 'Emergency stop station', 'Safety', 3200, 1100),
            array('PRD-CAT-36', 'Safety relay', 'Safety', 7400, 3600),
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('sku' => $row[0], 'name' => $row[1], 'category' => $row[2], 'price' => $row[3], 'cost' => $row[4]);
        }
        return $out;
    }

    protected function keepColumns(string $table, array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            if ($this->model->db()->fieldExists($key, $table)) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function ensureSoldGoods(): void
    {
        if (!$this->model->tableExists('sales_products')) {
            return;
        }
        $exists = $this->model->db()->table('sales_products')->where('company_id', 1)->where('name', 'Industrial Gateway')->get()->getRowArray();
        if ($exists) {
            return;
        }
        $row = array(
            'company_id' => 1,
            'brand_id' => 1,
            'sku' => 'OPS-IGW-100',
            'name' => 'Industrial Gateway',
            'description' => 'Goods sold on SO-OPS-ABC. Stock stays with Inventory.',
            'category' => 'Automation',
            'product_type' => 'goods',
            'type' => 'product',
            'uom' => 'Nos',
            'unit' => 'Nos',
            'list_price' => 145000,
            'standard_price' => 145000,
            'cost_price' => 0,
            'tax_rate' => 18,
            'tax_pct' => 18,
            'is_subscription' => 0,
            'product_role' => 'base',
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        );
        $insert = array();
        foreach ($row as $key => $value) {
            if ($this->model->db()->fieldExists($key, 'sales_products')) {
                $insert[$key] = $value;
            }
        }
        $this->model->db()->table('sales_products')->insert($insert);
    }

    protected function ensureProductFamily(): int
    {
        if (!$this->model->db()->fieldExists('parent_product_id', 'sales_products')) {
            return 0;
        }
        $base = $this->model->db()->table('sales_products')->like('name', 'Gateway')->where('company_id', 1)->get()->getRowArray();
        if (!$base) {
            $base = $this->model->db()->table('sales_products')->where('company_id', 1)->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
        }
        if (!$base) {
            return 0;
        }
        if ($this->model->db()->fieldExists('product_role', 'sales_products') && empty($base['product_role'])) {
            $this->model->db()->table('sales_products')->where('id', (int) $base['id'])->update(array('product_role' => 'base'));
        }
        $children = array(
            array('OPS-GW-INSTALL', 'Gateway installation', 'installation', 45000),
            array('OPS-GW-WAR', 'Extended warranty', 'warranty', 18000),
            array('OPS-GW-AMC', 'Annual maintenance', 'amc', 36000),
        );
        foreach ($children as $child) {
            $exists = $this->model->db()->table('sales_products')->where('company_id', 1)->where('sku', $child[0])->get()->getRowArray();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_products')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'sku' => $child[0],
                'name' => $child[1],
                'category' => (string) ($base['category'] ?? 'Automation'),
                'product_type' => 'service',
                'list_price' => $child[3],
                'cost_price' => round($child[3] * 0.55, 2),
                'tax_rate' => 18,
                'parent_product_id' => (int) $base['id'],
                'product_role' => $child[2],
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        return (int) $base['id'];
    }

    protected function erpPeople(): array
    {
        try {
            $db = ERP_Database::ci();
            if (!$db->tableExists('erp_users')) {
                return array();
            }
            return $db->table('erp_users')->select('id, email, display_name, user_type, status')
                ->where('status', 'active')->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }
}
