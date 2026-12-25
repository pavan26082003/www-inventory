<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmAccountModel;
use App\Models\Crm\CrmContactModel;
use App\Models\Crm\CrmCustomer360Model;
use App\Models\Crm\CrmOpportunityModel;
use App\Models\Crm\CrmSalesHandoffModel;
use App\Services\Sales\SalesLeadService;

/**
 * Live Prospect / Customer 360 composition over CRM opp + handoff + timeline.
 */
class CrmCustomer360Service
{
    /** @var CrmTimelineService */
    protected $timeline;
    /** @var CrmOpportunityModel */
    protected $opps;
    /** @var CrmSalesHandoffModel */
    protected $handoffs;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmOpportunitySchema();
        $this->timeline = new CrmTimelineService();
        $this->opps = new CrmOpportunityModel();
        $this->handoffs = new CrmSalesHandoffModel();
    }

    public function forAccount(array $context, int $accountId): array
    {
        if ($accountId <= 0) {
            throw new \InvalidArgumentException('Account id is required.');
        }
        $account = (new CrmAccountModel())->findById($context, $accountId);
        if (!$account) {
            throw new \InvalidArgumentException('Account not found.');
        }
        $contacts = array();
        if ($this->opps->tableExists('sales_contacts')) {
            $b = $this->opps->db()->table('sales_contacts');
            $this->opps->applyTenant($b, $context);
            $b->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(50);
            $contacts = $b->get()->getResultArray();
        }

        $oppRows = array();
        if ($this->opps->tableExists('crm_opportunities')) {
            $b = $this->opps->db()->table('crm_opportunities');
            $this->opps->applyTenant($b, $context);
            $b->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(100);
            $oppRows = $b->get()->getResultArray();
        }

        return $this->compose($context, array(
            'mode' => 'account',
            'account' => $account,
            'contacts' => $contacts,
            'opp_rows' => $oppRows,
            'lead' => null,
        ));
    }

    public function forLead(array $context, $leadRef): array
    {
        $svc = new SalesLeadService();
        $row = $svc->findByRef($context, $leadRef);
        if (!$row) {
            throw new \InvalidArgumentException('Lead not found.');
        }
        $leadDto = $svc->enrichCrmLeadDto($context, $svc->toInquiry($row), false);
        $leadId = (int) $row['id'];

        $account = null;
        $contacts = array();
        $accountId = 0;
        $oppRows = array();
        if ($this->opps->tableExists('crm_opportunities')) {
            $b = $this->opps->db()->table('crm_opportunities');
            $this->opps->applyTenant($b, $context);
            $b->where('lead_id', $leadId)->orderBy('id', 'DESC')->limit(50);
            $oppRows = $b->get()->getResultArray();
            foreach ($oppRows as $o) {
                if (!empty($o['account_id'])) {
                    $accountId = (int) $o['account_id'];
                    break;
                }
            }
        }
        if ($accountId > 0) {
            $account = (new CrmAccountModel())->findById($context, $accountId);
            $cb = $this->opps->db()->table('sales_contacts');
            $this->opps->applyTenant($cb, $context);
            $cb->where('account_id', $accountId)->limit(50);
            $contacts = $cb->get()->getResultArray();
            // Also include other account opps
            $b2 = $this->opps->db()->table('crm_opportunities');
            $this->opps->applyTenant($b2, $context);
            $b2->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(100);
            $all = $b2->get()->getResultArray();
            if ($all) {
                $oppRows = $all;
            }
        }

        return $this->compose($context, array(
            'mode' => 'lead',
            'account' => $account,
            'contacts' => $contacts,
            'opp_rows' => $oppRows,
            'lead' => $leadDto,
            'lead_id' => $leadId,
        ));
    }

    public function listAccounts(array $context): array
    {
        $accounts = (new CrmAccountModel())->listCrmAccounts($context, array());
        $items = array();
        foreach ($accounts as $a) {
            $items[] = array(
                'id' => (int) ($a['id'] ?? 0),
                'account_no' => (string) ($a['account_no'] ?? ''),
                'name' => (string) ($a['name'] ?? ''),
                'status' => (string) ($a['status'] ?? ''),
                'type' => (string) ($a['account_type'] ?? 'Prospect'),
            );
        }
        return array('items' => $items, 'total' => count($items));
    }

    protected function compose(array $context, array $parts): array
    {
        $oppRows = $parts['opp_rows'] ?? array();
        $opportunities = array();
        $open = 0;
        $won = 0;
        $wonValue = 0.0;
        $handoffs = array();
        $hasAcceptedHandoff = false;
        $salesLinks = array();
        $oppIds = array();
        $leadIds = array();

        foreach ($oppRows as $row) {
            $dto = $this->opps->toDto($row);
            $oppIds[] = (int) $row['id'];
            if (!empty($row['lead_id'])) {
                $leadIds[] = (int) $row['lead_id'];
            }
            $st = strtolower((string) ($row['status'] ?? $row['stage'] ?? ''));
            if ($st === 'won' || strtolower((string) ($row['stage'] ?? '')) === 'won') {
                $won++;
                $wonValue += (float) ($row['won_value'] ?? $row['expected_value'] ?? 0);
            } elseif ($st !== 'lost' && strtolower((string) ($row['stage'] ?? '')) !== 'lost') {
                $open++;
            }
            $ho = $this->handoffs->findByOpportunity($context, (int) $row['id']);
            if ($ho) {
                $hd = $this->handoffDto($ho);
                $dto['handoff'] = $hd;
                $handoffs[] = $hd;
                if (in_array(strtolower((string) ($ho['status'] ?? '')), array('accepted', 'completed', 'processing'), true)) {
                    $hasAcceptedHandoff = true;
                    if (!empty($hd['open_in_sales'])) {
                        $salesLinks[] = $hd['open_in_sales'];
                    }
                }
            }
            $opportunities[] = $dto;
        }

        if (!empty($parts['lead_id'])) {
            $leadIds[] = (int) $parts['lead_id'];
        }
        $leadIds = array_values(array_unique(array_filter($leadIds)));
        $oppIds = array_values(array_unique(array_filter($oppIds)));

        $timeline = $this->mergeTimeline($context, $parts['account']['id'] ?? 0, $leadIds, $oppIds, $handoffs);
        $postSaleAccountId = (int) ($parts['account']['id'] ?? 0);
        if ($postSaleAccountId > 0) {
            try {
                foreach ((new \App\Services\Sales\SalesPostSaleService())->timelineForAccount($postSaleAccountId) as $event) {
                    $timeline[] = $event;
                }
                usort($timeline, function ($a, $b) {
                    return strcmp((string) ($b['when'] ?? ''), (string) ($a['when'] ?? ''));
                });
            } catch (\Throwable $e) {
            }
        }

        $account = $parts['account'];
        $linkedCustomer = !empty($account['linked_customer_id']);
        $accountType = strtolower(trim((string) ($account['account_type'] ?? $account['type'] ?? '')));
        // Customer 360 only after commercial customer conversion — not merely handoff Accepted
        $isCustomer = $linkedCustomer || $accountType === 'customer';
        $label = $isCustomer ? 'Customer 360' : 'Prospect 360';

        $assignment = array();
        $assignmentHistory = array();
        $followups = array();
        $accountId = (int) ($account['id'] ?? 0);
        if ($accountId > 0) {
            try {
                $asg = new CrmCustomerAssignmentService();
                $assignment = $asg->currentForAccount($context, $accountId);
                $assignmentHistory = $asg->historyForAccount($context, $accountId);
            } catch (\Throwable $e) {
            }
            try {
                $buckets = (new CrmFollowUpWorkflowService())->buckets($context, array());
                $seen = array();
                foreach (array('today', 'overdue', 'upcoming', 'completed', 'completed_today') as $k) {
                    foreach ($buckets[$k] ?? array() as $fu) {
                        $fid = (int) ($fu['numeric_id'] ?? 0);
                        if ($fid > 0 && isset($seen[$fid])) {
                            continue;
                        }
                        $type = strtolower((string) ($fu['related_entity_type'] ?? ''));
                        $rid = (int) ($fu['related_entity_id'] ?? 0);
                        $hit = ($accountId > 0 && $type === 'account' && $rid === $accountId)
                            || (in_array($type, array('lead', 'sales_lead'), true) && in_array($rid, $leadIds, true))
                            || (in_array($type, array('crm_opportunity', 'opportunity'), true) && in_array($rid, $oppIds, true));
                        if (!$hit) {
                            continue;
                        }
                        if ($fid > 0) {
                            $seen[$fid] = true;
                        }
                        $followups[] = $fu;
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $support = array('summary' => array(), 'items' => array());
        if ($accountId > 0) {
            try {
                $support = (new \App\Services\Sales\SalesSupportBridgeService())->forAccount($context, $accountId);
            } catch (\Throwable $e) {
            }
        }

        return array(
            'label' => $label,
            'is_customer' => $isCustomer,
            'handoff_accepted' => $hasAcceptedHandoff,
            'mode' => $parts['mode'] ?? 'account',
            'account' => $account,
            'lead' => $parts['lead'] ?? null,
            'contacts' => $parts['contacts'] ?? array(),
            'opportunities' => $opportunities,
            'handoffs' => $handoffs,
            'assignment' => $assignment,
            'assignment_history' => $assignmentHistory,
            'followups' => $followups,
            'support' => $support,
            'summary' => array(
                'contacts' => count($parts['contacts'] ?? array()),
                'open_opps' => $open,
                'won_opps' => $won,
                'won_value' => $wonValue,
                'handoffs_pending' => count(array_filter($handoffs, function ($h) {
                    return strtolower((string) ($h['status'] ?? '')) === 'pending';
                })),
                'handoffs_accepted' => count(array_filter($handoffs, function ($h) {
                    return in_array(strtolower((string) ($h['status'] ?? '')), array('accepted', 'completed'), true);
                })),
                'open_in_sales' => $salesLinks ? $salesLinks[0] : null,
                'communications' => $this->communicationsSummary($context, (int) ($account['id'] ?? 0), $leadIds),
            ),
            'timeline' => $timeline,
        );
    }

    /**
     * Recent conversations for 360 — link out to Communications inbox (no nested full inbox).
     */
    protected function communicationsSummary(array $context, int $accountId, array $leadIds): array
    {
        try {
            $svc = new CrmCommunicationService();
            $filters = array('per_page' => 5, 'page' => 1);
            if ($accountId > 0) {
                $filters['account_id'] = $accountId;
            } elseif ($leadIds) {
                $filters['lead_id'] = (int) $leadIds[0];
            } else {
                return array('items' => array(), 'open_count' => 0, 'unread_count' => 0, 'href' => '#crm/communications');
            }
            $list = $svc->listConversations($context, $filters);
            $items = $list['items'] ?? array();
            $open = 0;
            $unread = 0;
            foreach ($items as $it) {
                if (!in_array((string) ($it['status'] ?? ''), array('Resolved', 'Closed', 'Spam'), true)) {
                    $open++;
                }
                $unread += (int) ($it['unread_count'] ?? 0);
            }
            return array(
                'items' => $items,
                'open_count' => $open,
                'unread_count' => $unread,
                'last_communication' => $items[0]['last_message_at'] ?? null,
                'preferred_channel' => $items[0]['channel'] ?? null,
                'href' => $accountId > 0
                    ? '#crm/communications?account_id=' . $accountId
                    : '#crm/communications?lead_id=' . (int) ($leadIds[0] ?? 0),
            );
        } catch (\Throwable $e) {
            return array('items' => array(), 'open_count' => 0, 'unread_count' => 0, 'href' => '#crm/communications');
        }
    }

    protected function handoffDto(array $row): array
    {
        return (new CrmSalesHandoffService())->toDto($row);
    }

    protected function mergeTimeline(array $context, $accountId, array $leadIds, array $oppIds, array $handoffs): array
    {
        $events = array();
        $accountId = (int) $accountId;
        if ($accountId > 0) {
            foreach ($this->timeline->list($context, 'account', $accountId) as $e) {
                $events[] = $e;
            }
        }
        foreach ($leadIds as $lid) {
            foreach ($this->timeline->list($context, 'lead', (int) $lid) as $e) {
                $events[] = $e;
            }
        }
        foreach ($oppIds as $oid) {
            foreach ($this->timeline->list($context, 'opportunity', (int) $oid) as $e) {
                $events[] = $e;
            }
        }
        foreach ($handoffs as $h) {
            $hid = (int) ($h['id'] ?? 0);
            if ($hid > 0) {
                foreach ($this->timeline->list($context, 'handoff', $hid) as $e) {
                    $events[] = $e;
                }
            }
        }
        // Dedupe when the same row is pulled via overlapping entity scopes
        $seen = array();
        $unique = array();
        foreach ($events as $e) {
            $key = !empty($e['id'])
                ? 'id:' . (int) $e['id']
                : 'k:' . ($e['when'] ?? '') . '|' . ($e['event'] ?? '') . '|' . ($e['detail'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $e;
        }
        usort($unique, function ($a, $b) {
            return strcmp((string) ($b['when'] ?? ''), (string) ($a['when'] ?? ''));
        });
        return array_slice($unique, 0, 80);
    }
}
