<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmAccountModel;
use App\Models\Crm\CrmContactModel;
use App\Models\Crm\CrmLeadModel;
use App\Models\Sales\SalesBaseModel;

/**
 * Qualify check → find/create Account + Contact → create crm_opportunities.
 */
class CrmLeadConversionService
{
    /** @var SalesBaseModel */
    protected $dbModel;
    /** @var CrmTimelineService */
    protected $timeline;
    /** @var CrmQualificationService */
    protected $qualification;
    /** @var CrmOpportunityService */
    protected $opportunities;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmOpportunitySchema();
        $this->dbModel = new SalesBaseModel();
        $this->timeline = new CrmTimelineService();
        $this->qualification = new CrmQualificationService();
        $this->opportunities = new CrmOpportunityService();
    }

    public function createOpportunityFromLead(array $context, int $leadId, array $payload = array()): array
    {
        if ($leadId <= 0) {
            throw new \InvalidArgumentException('Lead id is required.');
        }
        $lead = (new CrmLeadModel())->findById($context, $leadId);
        if (!$lead) {
            throw new \InvalidArgumentException('Lead not found.');
        }

        // Already converted?
        if ($this->dbModel->db()->fieldExists('crm_opportunity_id', 'sales_leads') && !empty($lead['crm_opportunity_id'])) {
            $existing = $this->opportunities->get($context, (int) $lead['crm_opportunity_id']);
            $existing['conversion'] = array('status' => 'already_converted');
            return $existing;
        }

        $qual = $this->qualification->get($context, $leadId);
        $status = strtolower((string) ($qual['status'] ?? ''));
        $leadStatus = strtolower((string) ($lead['status'] ?? ''));
        $leadQual = strtolower((string) ($lead['qualification_status'] ?? ''));
        $qualified = in_array($status, array('qualified'), true)
            || in_array($leadStatus, array('qualified', 'final qualified'), true)
            || in_array($leadQual, array('qualified', 'completed'), true)
            || !empty($payload['force']);
        $requireQualified = true;
        try {
            $conv = (new CrmLeadConfigService())->conversionSettings($context);
            $requireQualified = !empty($conv['require_qualified']);
        } catch (\Throwable $e) {
        }
        if ($requireQualified && !$qualified) {
            throw new \InvalidArgumentException('Qualify the lead before creating an opportunity.');
        }
        if (!$qualified) {
            $qualified = true;
        }

        $db = $this->dbModel->db();
        $db->transStart();
        try {
            $account = $this->findOrCreateAccount($context, $lead, $payload);
            $contact = $this->findOrCreateContact($context, $lead, $account, $payload);

            $oppName = trim((string) ($payload['name'] ?? ''));
            if ($oppName === '') {
                $product = (string) ($lead['product_interest'] ?? 'Opportunity');
                $company = (string) ($lead['company_name'] ?? $lead['name'] ?? 'Account');
                $oppName = $product . ' · ' . $company;
            }

            $oppContext = $context;
            $leadBranch = trim((string) ($lead['factor_branch_id'] ?? ''));
            if ($leadBranch !== '') {
                $oppContext['factor_branch_id'] = $leadBranch;
                $oppContext['branch_scope'] = 'branch';
            }
            $leadBrand = trim((string) ($lead['factor_brand_id'] ?? ''));
            if ($leadBrand !== '') {
                $oppContext['factor_brand_id'] = $leadBrand;
            }
            $opp = $this->opportunities->create($oppContext, array(
                'name' => $oppName,
                'lead_id' => $leadId,
                'account_id' => (int) $account['id'],
                'contact_id' => (int) $contact['id'],
                'account_name' => (string) ($account['name'] ?? ''),
                'contact_name' => (string) ($contact['name'] ?? ''),
                'product' => (string) ($payload['product'] ?? $lead['product_interest'] ?? ''),
                'expected_value' => (float) ($payload['expected_value'] ?? $payload['amount'] ?? $lead['estimated_value'] ?? 0),
                'probability' => (int) ($payload['probability'] ?? 25),
                'expected_close' => $payload['expected_close'] ?? $lead['expected_purchase_date'] ?? null,
                'stage' => (string) ($payload['stage'] ?? 'Qualification'),
                'owner_user_id' => (int) ($payload['owner_user_id'] ?? $lead['owner_user_id'] ?? $this->dbModel->userId($context)),
                'territory' => (string) ($lead['territory'] ?? ''),
                'source' => (string) ($lead['source'] ?? ''),
                'campaign' => (string) ($lead['campaign'] ?? ''),
                'campaign_id' => (int) ($lead['campaign_id'] ?? 0) ?: null,
                'notes' => (string) ($payload['notes'] ?? ''),
            ));

            $oppNumeric = (int) ($opp['numeric_id'] ?? 0);
            $leadUpdate = array(
                'status' => 'Converted',
                'qualification_status' => 'Converted',
                'updated_by' => $this->dbModel->userId($context),
            );
            if ($this->dbModel->db()->fieldExists('converted_at', 'sales_leads')) {
                $leadUpdate['converted_at'] = date('Y-m-d H:i:s');
                $leadUpdate['converted_by'] = $this->dbModel->userId($context);
            }
            if ($this->dbModel->db()->fieldExists('crm_opportunity_id', 'sales_leads') && $oppNumeric > 0) {
                $leadUpdate['crm_opportunity_id'] = $oppNumeric;
            }
            $db->table('sales_leads')->where('id', $leadId)->update($leadUpdate);

            $this->timeline->add($context, 'lead', $leadId, 'converted', 'Converted to CRM opportunity ' . ($opp['id'] ?? ''), array(
                'opportunity_id' => $oppNumeric,
                'account_id' => (int) $account['id'],
                'contact_id' => (int) $contact['id'],
            ));
            $this->timeline->add($context, 'account', (int) $account['id'], 'linked_opportunity', 'Opportunity ' . ($opp['id'] ?? '') . ' linked from lead');

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Conversion transaction failed.');
            }

            $opp['account'] = $account;
            $opp['contact'] = $contact;
            $opp['conversion'] = array('status' => 'created', 'lead_id' => $leadId);
            return $opp;
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }
    }

    protected function findOrCreateAccount(array $context, array $lead, array $payload): array
    {
        $model = new CrmAccountModel();
        $accountId = (int) ($payload['account_id'] ?? 0);
        if ($accountId > 0) {
            $row = $model->findById($context, $accountId);
            if ($row) {
                return $row;
            }
        }

        $company = trim((string) ($payload['account_name'] ?? $payload['company'] ?? $lead['company_name'] ?? ''));
        if ($company === '') {
            $company = trim((string) ($lead['name'] ?? 'Prospect Account'));
        }

        // Duplicate-aware: match by name (case-insensitive) or email
        $builder = $this->dbModel->db()->table('sales_accounts');
        $this->dbModel->applyTenant($builder, $context);
        $builder->where('name', $company);
        $found = $builder->get()->getRowArray();
        if ($found) {
            return $found;
        }
        $email = trim((string) ($lead['email'] ?? ''));
        if ($email !== '') {
            $b2 = $this->dbModel->db()->table('sales_accounts');
            $this->dbModel->applyTenant($b2, $context);
            $b2->where('email', $email);
            $found = $b2->get()->getRowArray();
            if ($found) {
                return $found;
            }
        }

        $accountNo = $this->dbModel->nextNumber($context, 'ACC', 'ACC-');
        $data = array(
            'account_no' => $accountNo,
            'name' => $company,
            'account_type' => 'Prospect',
            'phone' => (string) ($lead['phone'] ?? ''),
            'email' => $email,
            'territory' => (string) ($lead['territory'] ?? ''),
            'source_lead_id' => (int) ($lead['id'] ?? 0),
            'owner_user_id' => (int) ($lead['owner_user_id'] ?? $this->dbModel->userId($context)),
            'status' => 'Active',
            'created_by' => $this->dbModel->userId($context),
        );
        if ($this->dbModel->db()->fieldExists('origin_module', 'sales_accounts')) {
            $data['origin_module'] = 'crm';
        }
        $accountCtx = $context;
        $accountCtx['_ownership_parent'] = $lead;
        $id = $model->insertRow($accountCtx, $data);
        $row = $model->findById($context, $id);
        $this->timeline->add($context, 'account', $id, 'created', 'Account created from lead conversion');
        return $row ?: array_merge($data, array('id' => $id));
    }

    protected function findOrCreateContact(array $context, array $lead, array $account, array $payload): array
    {
        $model = new CrmContactModel();
        $contactId = (int) ($payload['contact_id'] ?? 0);
        if ($contactId > 0) {
            $row = $model->findById($context, $contactId);
            if ($row) {
                return $row;
            }
        }

        $name = trim((string) ($payload['contact_name'] ?? $payload['contact'] ?? $lead['name'] ?? ''));
        if ($name === '') {
            $name = 'Primary Contact';
        }
        $email = trim((string) ($payload['email'] ?? $lead['email'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? $lead['phone'] ?? ''));
        $accountId = (int) ($account['id'] ?? 0);

        if ($email !== '') {
            $b = $this->dbModel->db()->table('sales_contacts');
            $this->dbModel->applyTenant($b, $context);
            $b->where('email', $email);
            $found = $b->get()->getRowArray();
            if ($found) {
                if ($accountId > 0 && empty($found['account_id'])) {
                    $model->updateRow($context, (int) $found['id'], array('account_id' => $accountId));
                    $found['account_id'] = $accountId;
                }
                return $found;
            }
        }

        $parts = preg_split('/\s+/', $name, 2);
        $contactNo = $this->dbModel->nextNumber($context, 'CON', 'CON-');
        $data = array(
            'contact_no' => $contactNo,
            'account_id' => $accountId ?: null,
            'first_name' => $parts[0] ?? $name,
            'last_name' => $parts[1] ?? '',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'mobile' => $phone,
            'is_primary' => 1,
            'source_lead_id' => (int) ($lead['id'] ?? 0),
            'owner_user_id' => (int) ($lead['owner_user_id'] ?? $this->dbModel->userId($context)),
            'status' => 'Active',
            'created_by' => $this->dbModel->userId($context),
        );
        $contactCtx = $context;
        $contactCtx['_ownership_parent'] = $lead;
        $id = $model->insertRow($contactCtx, $data);
        $row = $model->findById($context, $id);
        $this->timeline->add($context, 'contact', $id, 'created', 'Contact created from lead conversion');
        return $row ?: array_merge($data, array('id' => $id));
    }
}
