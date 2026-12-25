<?php

namespace App\Services\Crm;

/**
 * Server-side CRM report catalog / registry (Phase 5).
 * Clients cannot invent arbitrary report keys or SQL fields.
 */
class CrmReportRegistry
{
    /**
     * @return array<string,array>
     */
    public static function all(): array
    {
        $defs = array(
            // LEADS
            'lead-funnel' => array('title' => 'Lead Funnel', 'category' => 'Leads', 'description' => 'Lead counts by CRM stage', 'handler' => 'leads', 'method' => 'funnel'),
            'lead-aging' => array('title' => 'Lead Aging', 'category' => 'Leads', 'description' => 'Leads by age bucket', 'handler' => 'leads', 'method' => 'aging'),
            'lead-conversion' => array('title' => 'Lead Conversion', 'category' => 'Leads', 'description' => 'Lead → Qualified → Opportunity → Won', 'handler' => 'leads', 'method' => 'conversion'),
            'leads-by-owner' => array('title' => 'Leads by Owner', 'category' => 'Leads', 'description' => 'Conversion grouped by owner', 'handler' => 'leads', 'method' => 'conversion', 'defaults' => array('group_by' => 'owner')),
            'leads-by-source' => array('title' => 'Leads by Source', 'category' => 'Leads', 'description' => 'Conversion grouped by source', 'handler' => 'leads', 'method' => 'conversion', 'defaults' => array('group_by' => 'source')),
            'leads-by-territory' => array('title' => 'Leads by Territory', 'category' => 'Leads', 'description' => 'Conversion grouped by territory', 'handler' => 'leads', 'method' => 'conversion', 'defaults' => array('group_by' => 'territory')),
            'leads-by-product' => array('title' => 'Leads by Product', 'category' => 'Leads', 'description' => 'Conversion grouped by product interest', 'handler' => 'leads', 'method' => 'conversion', 'defaults' => array('group_by' => 'product')),
            'lead-response-time' => array('title' => 'Lead Response Time', 'category' => 'Leads', 'description' => 'First CRM activity response times', 'handler' => 'leads', 'method' => 'responseTime'),
            'qualification-outcomes' => array('title' => 'Qualification Outcomes', 'category' => 'Leads', 'description' => 'Qualification scores and results', 'handler' => 'leads', 'method' => 'qualification'),
            'unqualified-reasons' => array('title' => 'Unqualified / Lost Reasons', 'category' => 'Leads', 'description' => 'Unqualified lead reasons', 'handler' => 'leads', 'method' => 'unqualified'),

            // OPPORTUNITIES
            'opportunity-pipeline' => array('title' => 'Opportunity Pipeline', 'category' => 'Opportunities', 'description' => 'Open CRM opportunities and values', 'handler' => 'opportunities', 'method' => 'pipeline'),
            'opportunity-aging' => array('title' => 'Opportunity Aging', 'category' => 'Opportunities', 'description' => 'Open opportunities by age', 'handler' => 'opportunities', 'method' => 'aging'),
            'win-loss' => array('title' => 'Win / Loss', 'category' => 'Opportunities', 'description' => 'Won and lost CRM opportunities', 'handler' => 'opportunities', 'method' => 'winLoss'),
            'sales-cycle' => array('title' => 'Sales Cycle', 'category' => 'Opportunities', 'description' => 'CRM cycle durations where timestamps exist', 'handler' => 'opportunities', 'method' => 'salesCycle'),
            'owner-performance' => array('title' => 'Owner Performance', 'category' => 'Opportunities', 'description' => 'Operational CRM performance by owner', 'handler' => 'opportunities', 'method' => 'ownerPerformance'),
            'stage-conversion' => array('title' => 'Stage Conversion', 'category' => 'Opportunities', 'description' => 'Opportunity counts by current stage', 'handler' => 'opportunities', 'method' => 'stageConversion'),

            // ACTIVITIES
            'activity-summary' => array('title' => 'Activity Summary', 'category' => 'Activities', 'description' => 'Activity volume and completion', 'handler' => 'activities', 'method' => 'summary'),
            'overdue-activities' => array('title' => 'Overdue Activities', 'category' => 'Activities', 'description' => 'Open activities past due date', 'handler' => 'activities', 'method' => 'overdue'),
            'activity-completion' => array('title' => 'Activity Completion', 'category' => 'Activities', 'description' => 'Completion rates by type/owner', 'handler' => 'activities', 'method' => 'completion'),

            // MARKETING (Phase 4 reuse)
            'campaign-performance' => array('title' => 'Campaign Performance', 'category' => 'Marketing', 'description' => 'Campaign metrics (Phase 4 definitions)', 'handler' => 'marketing', 'method' => 'campaignPerformance'),
            'lead-source-performance' => array('title' => 'Lead Source Performance', 'category' => 'Marketing', 'description' => 'Source analytics (Phase 4 definitions)', 'handler' => 'marketing', 'method' => 'sourcePerformance'),
            'attribution' => array('title' => 'Attribution', 'category' => 'Marketing', 'description' => 'First / last touch attribution', 'handler' => 'marketing', 'method' => 'attribution'),

            // ACCOUNTS / HANDOFFS
            'prospect-accounts' => array('title' => 'Prospect Accounts', 'category' => 'Accounts', 'description' => 'Prospect accounts with open CRM pipeline', 'handler' => 'accounts', 'method' => 'prospects'),
            'accounts-open-opps' => array('title' => 'Accounts with Open Opportunities', 'category' => 'Accounts', 'description' => 'Accounts holding open CRM opportunities', 'handler' => 'accounts', 'method' => 'openOpps'),
            'handoff-summary' => array('title' => 'Handoff Summary', 'category' => 'CRM → Sales', 'description' => 'Sales handoff statuses and acceptance', 'handler' => 'handoffs', 'method' => 'summary'),
            'handoff-aging' => array('title' => 'Handoff Aging', 'category' => 'CRM → Sales', 'description' => 'Pending/processing handoff age', 'handler' => 'handoffs', 'method' => 'aging'),
            'crm-won-sales-conversion' => array('title' => 'CRM Won → Sales Conversion', 'category' => 'CRM → Sales', 'description' => 'Won opportunities through Sales acceptance', 'handler' => 'handoffs', 'method' => 'wonToSales'),
        );

        foreach ($defs as $key => &$def) {
            $def['key'] = $key;
            $def['permission'] = 'reports.view';
            $def['filters'] = array('period', 'from', 'to', 'owner_user_id', 'territory', 'source', 'campaign_id', 'product', 'status', 'stage', 'group_by', 'q');
        }
        unset($def);
        return $defs;
    }

    public static function get(string $key): ?array
    {
        $all = self::all();
        return $all[$key] ?? null;
    }

    public static function catalog(): array
    {
        $byCat = array();
        foreach (self::all() as $def) {
            $cat = $def['category'];
            if (!isset($byCat[$cat])) {
                $byCat[$cat] = array();
            }
            $byCat[$cat][] = array(
                'key' => $def['key'],
                'title' => $def['title'],
                'description' => $def['description'],
                'category' => $cat,
            );
        }
        $categories = array();
        foreach ($byCat as $name => $reports) {
            $categories[] = array('name' => $name, 'reports' => $reports);
        }
        return array(
            'categories' => $categories,
            'total' => count(self::all()),
        );
    }
}
