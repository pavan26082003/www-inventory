<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

class CrmActivityReportsService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function summary(array $context, array $filters): array
    {
        $rows = $this->activityRows($context, $filters);
        $total = count($rows);
        $completed = 0;
        $scheduled = 0;
        $overdue = 0;
        $cancelled = 0;
        $byType = array();
        $out = array();
        $now = time();
        foreach ($rows as $r) {
            $st = strtolower((string) ($r['status'] ?? ''));
            $type = (string) ($r['type'] ?? 'Other');
            $byType[$type] = ($byType[$type] ?? 0) + 1;
            $due = !empty($r['due_at']) ? strtotime($r['due_at']) : null;
            if (strpos($st, 'complete') !== false) {
                $completed++;
            } elseif (strpos($st, 'cancel') !== false) {
                $cancelled++;
            } else {
                $scheduled++;
                if ($due && $due < $now) {
                    $overdue++;
                }
            }
            $out[] = array(
                'id' => (string) ($r['activity_no'] ?? $r['id']),
                'subject' => (string) ($r['subject'] ?? ''),
                'type' => $type,
                'related_entity_type' => (string) ($r['related_entity_type'] ?? ''),
                'related_entity_id' => (int) ($r['related_entity_id'] ?? 0),
                'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                'start_at' => (string) ($r['start_at'] ?? ''),
                'due_at' => (string) ($r['due_at'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'outcome' => (string) ($r['outcome'] ?? ''),
                'completed_at' => (string) ($r['completed_at'] ?? ''),
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'total_activities' => $total,
                'completed' => $completed,
                'scheduled' => $scheduled,
                'overdue' => $overdue,
                'cancelled' => $cancelled,
                'completion_rate' => CrmReportFilterHelper::rate($completed, $total),
                'by_type' => $byType,
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
            'charts' => array('by_type' => array_map(function ($k, $v) {
                return array('stage' => $k, 'value' => $v);
            }, array_keys($byType), array_values($byType))),
        );
    }

    public function overdue(array $context, array $filters): array
    {
        $rows = $this->activityRows($context, $filters);
        $out = array();
        $now = time();
        $daysSum = 0;
        $high = 0;
        $owners = array();
        foreach ($rows as $r) {
            $st = strtolower((string) ($r['status'] ?? ''));
            if (strpos($st, 'complete') !== false || strpos($st, 'cancel') !== false) {
                continue;
            }
            $due = !empty($r['due_at']) ? strtotime($r['due_at']) : null;
            if (!$due || $due >= $now) {
                continue;
            }
            $days = (int) floor(($now - $due) / 86400);
            $daysSum += $days;
            $prio = strtolower((string) ($r['priority'] ?? ''));
            if ($prio === 'high') {
                $high++;
            }
            $owner = (int) ($r['owner_user_id'] ?? 0);
            $owners[$owner] = true;
            $out[] = array(
                'id' => (string) ($r['activity_no'] ?? $r['id']),
                'subject' => (string) ($r['subject'] ?? ''),
                'related_entity_type' => (string) ($r['related_entity_type'] ?? ''),
                'related_entity_id' => (int) ($r['related_entity_id'] ?? 0),
                'owner_user_id' => $owner,
                'due_at' => (string) ($r['due_at'] ?? ''),
                'days_overdue' => $days,
                'priority' => (string) ($r['priority'] ?? ''),
                'status' => (string) ($r['status'] ?? ''),
                'updated_at' => (string) ($r['updated_at'] ?? ''),
            );
        }
        $out = CrmReportFilterHelper::sortRows($out, 'days_overdue', 'desc', array('days_overdue', 'due_at'));
        $page = CrmReportFilterHelper::paginate($out, $filters);
        $n = count($out);
        return array(
            'summary' => array(
                'overdue_count' => $n,
                'average_days_overdue' => $n ? round($daysSum / $n, 1) : 0,
                'high_priority_overdue' => $high,
                'owners_with_overdue' => count($owners),
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function completion(array $context, array $filters): array
    {
        $summary = $this->summary($context, array_merge($filters, array('page' => 1, 'per_page' => 5000)));
        $byOwner = array();
        foreach ($summary['rows'] as $r) {
            $o = (string) ($r['owner_user_id'] ?? '0');
            if (!isset($byOwner[$o])) {
                $byOwner[$o] = array('owner_user_id' => $o, 'total' => 0, 'completed' => 0);
            }
            $byOwner[$o]['total']++;
            if (stripos((string) ($r['status'] ?? ''), 'complete') !== false) {
                $byOwner[$o]['completed']++;
            }
        }
        $rows = array();
        foreach ($byOwner as $r) {
            $r['completion_rate'] = CrmReportFilterHelper::rate($r['completed'], $r['total']);
            $rows[] = $r;
        }
        return array(
            'summary' => $summary['summary'],
            'rows' => $rows,
            'charts' => $summary['charts'],
        );
    }

    protected function activityRows(array $context, array $filters): array
    {
        if (!$this->model->tableExists('sales_activities')) {
            return array();
        }
        $b = $this->model->db()->table('sales_activities');
        $this->model->applyTenant($b, $context);
        $dateCol = 'created_at';
        if ($this->model->db()->fieldExists('due_at', 'sales_activities') && ($filters['date_by'] ?? '') === 'due_at') {
            $dateCol = 'due_at';
        }
        CrmReportFilterHelper::applyDateRange($b, $dateCol, $filters);
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['status'])) {
            $b->like('status', $filters['status']);
        }
        if (!empty($filters['type'])) {
            $b->where('type', $filters['type']);
        }
        $b->orderBy('id', 'DESC')->limit(5000);
        return $b->get()->getResultArray();
    }
}
