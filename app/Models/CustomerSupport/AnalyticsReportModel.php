<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 16 saved custom reports and macro-usage audit.
 *
 * PHP 7.4.33 compatible.
 */
class AnalyticsReportModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_reports';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_reports');
    }

    public function listReports($actorId, $canAdmin)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_reports')
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active');

        if (!$canAdmin) {
            $builder->groupStart()
                ->where('visibility', 'SHARED')
                ->orWhere('visibility', 'TEAM');
            if ($actorId) {
                $builder->orWhere('owner_user_id', (string) $actorId);
            }
            $builder->groupEnd();
        }

        return $builder
            ->orderBy('updated_at', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }

    public function getReport($id)
    {
        $id = (int) $id;
        if ($id <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_reports')
            ->where('id', $id)
            ->where('workspace_id', $this->brandId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function saveReport(array $data)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'support_brand_id' => $this->brandId(),
            'name' => (string) $data['name'],
            'dataset' => (string) $data['dataset'],
            'definition_json' => (string) $data['definition_json'],
            'visibility' => (string) $data['visibility'],
            'owner_user_id' => isset($data['owner_user_id']) ? (string) $data['owner_user_id'] : null,
            'status' => 'Active',
            'updated_by' => isset($data['actor_id']) ? (string) $data['actor_id'] : null,
            'updated_at' => $now
        );

        if (!empty($data['id'])) {
            unset($payload['owner_user_id']);
            $this->db->table('cs_reports')
                ->where('id', (int) $data['id'])
                ->where('workspace_id', $this->brandId())
                ->update($payload);
            return (int) $data['id'];
        }

        $payload['created_by'] = isset($data['actor_id']) ? (string) $data['actor_id'] : null;
        $payload['created_at'] = $now;
        $this->db->table('cs_reports')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function softDeleteReport($id, $actorId)
    {
        $id = (int) $id;
        if ($id <= 0 || !$this->isReady()) {
            return false;
        }

        return (bool) $this->db->table('cs_reports')
            ->where('id', $id)
            ->where('workspace_id', $this->brandId())
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_by' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    public function recordRun($reportId, $dataset, $runType, $actorId, $rowCount)
    {
        if (!$this->db->tableExists('cs_report_runs')) {
            return 0;
        }

        $this->db->table('cs_report_runs')->insert(array(
            'report_id' => $reportId ? (int) $reportId : null,
            'support_brand_id' => $this->brandId(),
            'run_type' => (string) $runType,
            'dataset' => (string) $dataset,
            'actor_user_id' => $actorId !== null ? (string) $actorId : null,
            'row_count' => max(0, (int) $rowCount),
            'created_at' => date('Y-m-d H:i:s')
        ));

        return (int) $this->db->insertID();
    }

    public function recordMacroUsage($macroId, $ticketId, $ticketNumber, $actorId)
    {
        if (!$this->db->tableExists('cs_macro_usage')) {
            return 0;
        }

        $this->db->table('cs_macro_usage')->insert(array(
            'support_brand_id' => $this->brandId(),
            'macro_id' => (int) $macroId,
            'ticket_id' => $ticketId ? (int) $ticketId : null,
            'ticket_number' => $ticketNumber !== null ? (string) $ticketNumber : null,
            'actor_user_id' => $actorId !== null ? (string) $actorId : null,
            'created_at' => date('Y-m-d H:i:s')
        ));

        return (int) $this->db->insertID();
    }

    public function macroUsageSummary(array $filters)
    {
        if (!$this->db->tableExists('cs_macro_usage') || !$this->db->tableExists('cs_macros')) {
            return array();
        }

        return $this->db->table('cs_macro_usage u')
            ->select(
                'u.macro_id, m.name AS macro_name, COUNT(*) AS usage_count,'
                . ' COUNT(DISTINCT u.actor_user_id) AS agent_count,'
                . ' COUNT(DISTINCT u.ticket_id) AS ticket_count,'
                . ' MAX(u.created_at) AS last_used_at',
                false
            )
            ->join('cs_macros m', 'm.id = u.macro_id', 'left')
            ->where('u.workspace_id', $this->requireWorkspaceId())
            ->where('u.created_at >=', $filters['date_from_sql'])
            ->where('u.created_at <=', $filters['date_to_sql'])
            ->groupBy('u.macro_id, m.name')
            ->orderBy('usage_count', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();
    }

    public function automationSummary(array $filters)
    {
        if (!$this->db->tableExists('cs_automation_runs')) {
            return array(
                'triggered' => 0,
                'completed' => 0,
                'failed' => 0,
                'partial' => 0,
                'skipped' => 0,
                'by_status' => array(),
                'by_event' => array(),
                'top_rules' => array(),
                'failures' => array()
            );
        }

        $base = $this->db->table('cs_automation_runs r')
            ->join('cs_automation_rules ar', 'ar.id = r.rule_id', 'left')
            ->where('ar.workspace_id', $this->brandId())
            ->where('r.created_at >=', $filters['date_from_sql'])
            ->where('r.created_at <=', $filters['date_to_sql']);

        $totals = (clone $base)
            ->select(
                'COUNT(*) AS triggered,'
                . ' SUM(CASE WHEN r.status = \'Completed\' THEN 1 ELSE 0 END) AS completed,'
                . ' SUM(CASE WHEN r.status = \'Failed\' THEN 1 ELSE 0 END) AS failed,'
                . ' SUM(CASE WHEN r.status = \'PartiallyCompleted\' THEN 1 ELSE 0 END) AS partial,'
                . ' SUM(CASE WHEN r.status = \'Skipped\' THEN 1 ELSE 0 END) AS skipped',
                false
            )
            ->get()
            ->getRowArray();

        $byEvent = $this->db->table('cs_automation_runs r')
            ->select('ar.event AS event_key, COUNT(*) AS total', false)
            ->join('cs_automation_rules ar', 'ar.id = r.rule_id', 'left')
            ->where('ar.workspace_id', $this->brandId())
            ->where('r.created_at >=', $filters['date_from_sql'])
            ->where('r.created_at <=', $filters['date_to_sql'])
            ->groupBy('ar.event')
            ->orderBy('total', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        $topRules = $this->db->table('cs_automation_runs r')
            ->select('ar.id AS rule_id, ar.name AS rule_name, ar.event AS event_key, COUNT(*) AS total,'
                . ' SUM(CASE WHEN r.status = \'Failed\' THEN 1 ELSE 0 END) AS failed', false)
            ->join('cs_automation_rules ar', 'ar.id = r.rule_id', 'left')
            ->where('ar.workspace_id', $this->brandId())
            ->where('r.created_at >=', $filters['date_from_sql'])
            ->where('r.created_at <=', $filters['date_to_sql'])
            ->groupBy('ar.id, ar.name, ar.event')
            ->orderBy('total', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        $failures = $this->db->table('cs_automation_runs r')
            ->select('r.error_message, COUNT(*) AS total', false)
            ->join('cs_automation_rules ar', 'ar.id = r.rule_id', 'left')
            ->where('ar.workspace_id', $this->brandId())
            ->where('r.status', 'Failed')
            ->where('r.created_at >=', $filters['date_from_sql'])
            ->where('r.created_at <=', $filters['date_to_sql'])
            ->where('r.error_message IS NOT NULL', null, false)
            ->groupBy('r.error_message')
            ->orderBy('total', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        return array(
            'triggered' => $totals ? (int) $totals['triggered'] : 0,
            'completed' => $totals ? (int) $totals['completed'] : 0,
            'failed' => $totals ? (int) $totals['failed'] : 0,
            'partial' => $totals ? (int) $totals['partial'] : 0,
            'skipped' => $totals ? (int) $totals['skipped'] : 0,
            'by_event' => $byEvent,
            'top_rules' => $topRules,
            'failures' => $failures
        );
    }
}
