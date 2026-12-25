<?php

namespace App\Models\Crm;

/**
 * Aggregates CRM dashboard KPIs from sales_leads (origin crm) + CRM tables.
 */
class CrmDashboardModel extends CrmBaseModel
{
    public function overview(array $context): array
    {
        $leads = new CrmLeadModel($this->db);
        $leadFilters = array();
        if ($this->dashboardIsOwn($context)) {
            $leadFilters['owner_user_id'] = (int) ($context['user_id'] ?? 0);
        }
        $rows = $leads->listCrmLeads($context, $leadFilters);
        $byStatus = $leads->countsByStatus($context);
        $total = 0;
        $qualified = 0;
        $newLeads = 0;
        $contacted = 0;
        foreach ($byStatus as $st => $cnt) {
            $cnt = (int) $cnt;
            $total += $cnt;
            $label = (string) $st;
            if (preg_match('/^new(\s*lead)?$/i', $label)) {
                $newLeads += $cnt;
            }
            if (preg_match('/qualified/i', $label) && !preg_match('/unqualified/i', $label)) {
                $qualified += $cnt;
            }
            if (preg_match('/contacted/i', $label)) {
                $contacted += $cnt;
            }
        }
        $sent = 0;
        $followupsDue = 0;
        $overdueFollowups = 0;
        foreach ($rows as $r) {
            $st = (string) ($r['status'] ?? '');
            if (!empty($r['handed_to_sales_at']) || stripos($st, 'sent') !== false || stripos($st, 'convert') !== false) {
                $sent++;
            }
            if (!empty($r['follow_up_due']) || !empty($r['overdue_follow_up'])) {
                $followupsDue++;
            }
            if (!empty($r['overdue_follow_up'])) {
                $overdueFollowups++;
            }
        }

        // Prefer commercial handoffs (Won CRM opp → Sales) as the real "sent to sales" count.
        try {
            if ($this->tableExists('crm_sales_handoffs')) {
                $hb = $this->db->table('crm_sales_handoffs');
                $this->applyTenant($hb, $context);
                $handoffCount = (int) $hb->countAllResults();
                if ($handoffCount > $sent) {
                    $sent = $handoffCount;
                }
            }
        } catch (\Throwable $e) {
        }

        $topSources = array();
        $topCampaigns = array();
        try {
            $srcAnalytics = new \App\Services\Crm\CrmLeadSourceAnalyticsService();
            $srcList = $srcAnalytics->list($context, array());
            $topSources = array_slice($srcList['items'] ?? array(), 0, 5);
        } catch (\Throwable $e) {
            $sources = new CrmSourceModel($this->db);
            $sources->ensureDefaults($context);
            $topSources = $sources->listRows($context, array(), 5);
        }
        try {
            $campSvc = new \App\Services\Crm\CrmCampaignService();
            $campList = $campSvc->list($context, array('per_page' => 5, 'page' => 1));
            $topCampaigns = $campList['items'] ?? array();
        } catch (\Throwable $e) {
            $campaigns = new CrmCampaignModel($this->db);
            $topCampaigns = $campaigns->listRows($context, array(), 5);
        }

        $qualifiedOut = $qualified;
        $leadKpis = array(
            'total' => $total,
            'new' => $newLeads,
            'new_leads' => $newLeads,
            'qualified' => $qualifiedOut,
            'qualified_leads' => $qualifiedOut,
            'contacted' => $contacted,
            'contacted_leads' => $contacted,
            'sent_to_sales' => $sent,
            'followups_due' => $followupsDue,
            'overdue_followups' => $overdueFollowups,
            'by_status' => $byStatus,
            'conversion_pct' => $total ? round(($sent / $total) * 100, 1) : 0,
        );

        return array(
            'kpis' => array(
                'leads_generated' => $total,
                'qualified_leads' => $qualifiedOut,
                'sent_to_sales' => $sent,
                'qualification_pct' => $total ? round(($qualifiedOut / $total) * 100, 1) : 0,
                'followups_due' => $followupsDue,
                'by_status' => $byStatus,
            ),
            // Authoritative tenant-scoped lead KPIs for the CRM dashboard UI.
            'lead_kpis' => $leadKpis,
            'scope' => array(
                'factor_brand_id' => (string) ($context['factor_brand_id'] ?? ''),
                'factor_branch_id' => (string) ($context['factor_branch_id'] ?? ''),
                'branch_scope' => (string) ($context['branch_scope'] ?? ''),
                'company_id' => (int) ($context['company_id'] ?? 0),
            ),
            'sources' => $topSources,
            'campaigns' => $topCampaigns,
            'top_lead_sources' => $topSources,
            'top_campaigns' => $topCampaigns,
            'recent_leads' => array_slice($rows, 0, 10),
            'module' => 'crm',
            'pipeline' => $this->pipelineSnapshot($context),
            'workspace' => $this->workspace($context),
            'role_workspace' => $this->roleWorkspace($context),
            'salesperson' => $this->salespersonPack($context),
        );
    }

    protected function salespersonPack(array $context)
    {
        if (!$this->dashboardIsOwn($context)) {
            return null;
        }
        try {
            return (new \App\Services\Crm\CrmSalesPerformanceService())->salespersonDesk($context);
        } catch (\Throwable $e) {
            return array('error' => $e->getMessage());
        }
    }

    protected function workspace(array $context): array
    {
        try {
            return (new \App\Services\Crm\CrmSalesPerformanceService())->dashboard($context);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function pipelineSnapshot(array $context): array
    {
        $out = array(
            'open_opportunities' => 0,
            'pipeline_value' => 0,
            'weighted_pipeline' => 0,
            'won_revenue' => 0,
            'actual_won_revenue' => 0,
            'lost_revenue' => 0,
            'sales_ready_value' => 0,
            'handed_to_sales_value' => 0,
            'quotes_awaiting' => 0,
            'closing_this_month' => 0,
            'sales_orders' => 0,
        );
        try {
            if (!$this->tableExists('crm_opportunities')) {
                return $out;
            }
            $handoffByOpp = array();
            if ($this->tableExists('crm_sales_handoffs')) {
                $hb = $this->db->table('crm_sales_handoffs');
                $this->applyTenant($hb, $context);
                foreach ($hb->get()->getResultArray() as $h) {
                    $st = (string) ($h['status'] ?? '');
                    if (in_array($st, array('Rejected', 'Failed'), true)) {
                        continue;
                    }
                    $handoffByOpp[(int) ($h['opportunity_id'] ?? 0)] = $h;
                }
            }
            $dealById = array();
            $dealIds = array();
            foreach ($handoffByOpp as $h) {
                $did = (int) ($h['sales_record_id'] ?? 0);
                if ($did > 0) {
                    $dealIds[] = $did;
                }
            }
            if ($dealIds && $this->tableExists('sales_deals')) {
                $db = $this->db->table('sales_deals');
                $this->applyTenant($db, $context);
                $db->whereIn('id', array_values(array_unique($dealIds)));
                foreach ($db->get()->getResultArray() as $d) {
                    $dealById[(int) $d['id']] = $d;
                }
            }
            $readinessMap = array();
            try {
                $readinessMap = (new \App\Services\Crm\CrmPipelineService())->readinessMap($context);
            } catch (\Throwable $e) {
            }
            $salesOn = !empty($context['modules']['sales']);
            try {
                $salesOn = (new \App\Services\Sales\SalesAccessService())->isSalesModuleEnabled($context);
            } catch (\Throwable $e) {
            }
            $b = $this->db->table('crm_opportunities');
            $this->applyTenant($b, $context);
            $rows = $b->get()->getResultArray();
            $monthStart = date('Y-m-01');
            $monthEnd = date('Y-m-t');
            foreach ($rows as $r) {
                $status = (string) ($r['status'] ?? $r['stage'] ?? '');
                $stage = (string) ($r['stage'] ?? '');
                $stageKey = strtolower($stage);
                $val = (float) ($r['expected_value'] ?? $r['amount'] ?? 0);
                $prob = (int) ($r['probability'] ?? 0);
                $close = (string) ($r['expected_close'] ?? '');
                $oid = (int) ($r['id'] ?? 0);
                $h = $handoffByOpp[$oid] ?? null;
                $handed = is_array($h);
                $deal = null;
                $dealStatus = '';
                if ($handed) {
                    $did = (int) ($h['sales_record_id'] ?? 0);
                    if ($did > 0 && isset($dealById[$did])) {
                        $deal = $dealById[$did];
                        $dealStatus = (string) ($deal['status'] ?? '');
                    }
                }
                $readyKey = isset($readinessMap[$stage]) ? $readinessMap[$stage] : (isset($readinessMap[$stageKey]) ? $readinessMap[$stageKey] : \App\Services\Crm\CrmOpportunityLifecycle::inferReadinessFromStage($stage, ''));
                $salesReady = ($readyKey === 'sales_ready');

                $isWon = false;
                $isLost = false;
                $wonAmt = (float) ($r['won_value'] ?? $val);
                if ($dealStatus !== '') {
                    if (strcasecmp($dealStatus, 'Won') === 0) {
                        $isWon = true;
                        $wonAmt = (float) ($deal['won_amount'] ?? $deal['amount'] ?? $wonAmt);
                    } elseif (strcasecmp($dealStatus, 'Lost') === 0) {
                        $isLost = true;
                    }
                } elseif (!$salesOn || !$handed) {
                    if (strcasecmp($status, 'Won') === 0) {
                        $isWon = true;
                    } elseif (strcasecmp($status, 'Lost') === 0) {
                        $isLost = true;
                    }
                }

                if ($isWon) {
                    $out['won_revenue'] += $wonAmt;
                    $out['actual_won_revenue'] += $wonAmt;
                    continue;
                }
                if ($isLost) {
                    $out['lost_revenue'] += $val;
                    continue;
                }
                $out['open_opportunities']++;
                if ($handed) {
                    $out['handed_to_sales_value'] += $val;
                } elseif ($salesReady) {
                    $out['sales_ready_value'] += $val;
                } else {
                    $out['pipeline_value'] += $val;
                    $out['weighted_pipeline'] += $val * ($prob / 100);
                }
                if ($close >= $monthStart && $close <= $monthEnd) {
                    $out['closing_this_month']++;
                }
            }
        } catch (\Throwable $e) {
        }
        return $out;
    }

    protected function dashboardIsOwn(array $context): bool
    {
        try {
            return !(new \App\Services\Sales\SalesAccessService())->isCrmManager($context);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function roleWorkspace(array $context): array
    {
        try {
            return (new \App\Services\Sales\SalesOperationsService())->dashboard($context);
        } catch (\Throwable $e) {
            return array();
        }
    }
}
