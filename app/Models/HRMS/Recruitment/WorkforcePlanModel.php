<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/** Workforce Plan read/persistence model. */
class WorkforcePlanModel extends RecruitmentBaseModel
{
    public function getPageData($brandId): array
    {
        $planning = new WorkforcePlanningService();
        $coverage = $planning->getWorkforceCoverage($brandId);
        return array(
            'plans' => $this->getPlans($brandId),
            'coverage' => $coverage,
            'role_pipeline' => $planning->getHiringRolePipeline($brandId, $coverage),
            'lookups' => $this->getLookups($brandId),
            'meta' => array('brand_id' => $brandId, 'source' => 'workforce_plan', 'generated_at' => $this->now()),
        );
    }

    public function getPlans($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) { return array(); }
        $status = $this->safeString($filters['status'] ?? '');
        $where = 'hp.brand_id = ?'; $params = array($brandId);
        if ($status !== '') { $where .= ' AND hp.status = ?'; $params[] = $status; }
        $rows = $this->fetchAll(
            "SELECT hp.*, b.branch_name, b.branch_code, d.department_name, d.department_code,
                    des.designation_name, des.designation_code, des.pay_grade, des.level_name,
                    cu.display_name AS created_by_name, uu.display_name AS updated_by_name
             FROM hrms_headcount_plans hp
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = hp.branch_id AND b.brand_id = hp.brand_id
             LEFT JOIN hrms_departments d ON d.id = hp.department_id AND d.brand_id = hp.brand_id
             LEFT JOIN hrms_designations des ON des.id = hp.designation_id AND des.brand_id = hp.brand_id
             LEFT JOIN hrms_users cu ON cu.id = hp.created_by_user_id AND cu.brand_id = hp.brand_id
             LEFT JOIN hrms_users uu ON uu.id = hp.updated_by_user_id AND uu.brand_id = hp.brand_id
             WHERE {$where}
             ORDER BY hp.status='active' DESC, b.branch_name, d.department_name, des.designation_name, hp.employment_type",
            $params
        );
        foreach ($rows as &$row) { $row = $this->formatRow($row); } unset($row);
        return $rows;
    }

    public function getById($brandId, int $planId): array
    {
        if ($planId <= 0) { return array(); }
        $rows = $this->getPlans($brandId);
        foreach ($rows as $row) { if ((int) ($row['id'] ?? 0) === $planId) { return $row; } }
        return array();
    }

    public function save($brandId, int $actorUserId, array $payload): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) { throw new \RuntimeException('Workforce Plan table is missing.'); }
        $id = (int) ($payload['id'] ?? $payload['plan_id'] ?? 0);
        $departmentId = (int) ($payload['department_id'] ?? 0);
        $designationId = (int) ($payload['designation_id'] ?? 0);
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? '') ?: null;
        $employmentType = $this->normalizeEmploymentType((string) ($payload['employment_type'] ?? 'full_time'));
        $planned = max(0, (int) ($payload['planned_headcount'] ?? $payload['approved_headcount'] ?? $payload['required_headcount'] ?? 0));
        $minimum = max(0, (int) ($payload['minimum_headcount'] ?? 0));
        $status = $this->normalizeStatus((string) ($payload['status'] ?? 'active'));
        if ($departmentId <= 0 || $designationId <= 0) { throw new \InvalidArgumentException('Department and designation are required.'); }
        $this->assertScope($brandId, $branchId, $departmentId, $designationId);

        $data = array(
            'brand_id' => $brandId, 'branch_id' => $branchId, 'department_id' => $departmentId,
            'designation_id' => $designationId, 'employment_type' => $employmentType,
            'planned_headcount' => $planned, 'required_headcount' => $planned, 'minimum_headcount' => $minimum,
            'effective_from' => $this->nullIfEmpty($payload['effective_from'] ?? date('Y-m-d')),
            'effective_to' => $this->nullIfEmpty($payload['effective_to'] ?? null),
            'reason' => $this->nullIfEmpty($payload['reason'] ?? null), 'notes' => $this->nullIfEmpty($payload['notes'] ?? null),
            'status' => $status, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => $this->now(),
        );

        if ($id > 0) {
            if (empty($this->getById($brandId, $id))) { throw new \InvalidArgumentException('Workforce Plan was not found.'); }
            $this->updateRows('hrms_headcount_plans', $data, array('id' => $id, 'brand_id' => $brandId));
        } else {
            $dup = $this->fetchOne(
                "SELECT id FROM hrms_headcount_plans WHERE brand_id=? AND department_id=? AND designation_id=? AND employment_type=?
                 AND ((branch_id=?) OR (branch_id IS NULL AND ? IS NULL)) ORDER BY status='active' DESC,id DESC LIMIT 1",
                array($brandId,$departmentId,$designationId,$employmentType,$branchId,$branchId)
            );
            if (!empty($dup)) {
                $id = (int) $dup['id'];
                $this->updateRows('hrms_headcount_plans', $data, array('id'=>$id,'brand_id'=>$brandId));
            } else {
                $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null; $data['created_at'] = $this->now();
                $id = $this->insertRow('hrms_headcount_plans', $data);
            }
        }
        if ($id <= 0) { throw new \RuntimeException('Unable to save Workforce Plan.'); }
        $row = $this->getById($brandId, $id);
        $this->addAuditLog(array('brand_id'=>$brandId,'user_id'=>$actorUserId ?: null,'action_key'=>'workforce_plan.saved','module_key'=>'recruitment','record_table'=>'hrms_headcount_plans','record_id'=>$id,'new_data'=>$row));
        return $row;
    }

    public function updateStatus($brandId, int $planId, string $status, int $actorUserId): array
    {
        if ($planId <= 0) { throw new \InvalidArgumentException('Invalid Workforce Plan.'); }
        if (empty($this->getById($brandId, $planId))) { throw new \InvalidArgumentException('Workforce Plan was not found.'); }
        $this->updateRows('hrms_headcount_plans', array('status'=>$this->normalizeStatus($status),'updated_by_user_id'=>$actorUserId ?: null,'updated_at'=>$this->now()), array('id'=>$planId,'brand_id'=>$brandId));
        return $this->getById($brandId, $planId);
    }

    public function getLookups($brandId): array
    {
        return array(
            'branches' => $this->fetchAll("SELECT id,branch_name AS name,branch_name,branch_code FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND status='active' ORDER BY branch_name", array($brandId)),
            'departments' => $this->fetchAll("SELECT id,branch_id,department_name AS name,department_name,department_code FROM hrms_departments WHERE brand_id=? AND status='active' ORDER BY department_name", array($brandId)),
            'designations' => $this->fetchAll("SELECT id,department_id,designation_name AS name,designation_name,designation_code,pay_grade,level_name FROM hrms_designations WHERE brand_id=? AND status='active' ORDER BY designation_name", array($brandId)),
            'employees' => $this->fetchAll("SELECT id,display_name AS name,display_name,employee_code,work_email,branch_id,department_id,designation_id,status FROM hrms_users WHERE brand_id=? AND user_type='employee' AND status='active' ORDER BY display_name LIMIT 500", array($brandId)),
            'employment_types' => array(
                array('value'=>'full_time','label'=>'Full Time'), array('value'=>'part_time','label'=>'Part Time'),
                array('value'=>'contract','label'=>'Contract'), array('value'=>'intern','label'=>'Intern'), array('value'=>'consultant','label'=>'Consultant'),
            ),
        );
    }

    private function assertScope($brandId, $branchId, int $departmentId, int $designationId): void
    {
        if ($branchId !== null && empty($this->fetchOne('SELECT id FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches WHERE id=? AND brand_id=? LIMIT 1', array($branchId,$brandId)))) { throw new \InvalidArgumentException('Selected branch was not found.'); }
        if (empty($this->fetchOne('SELECT id FROM hrms_departments WHERE id=? AND brand_id=? LIMIT 1', array($departmentId,$brandId)))) { throw new \InvalidArgumentException('Selected department was not found.'); }
        if (empty($this->fetchOne('SELECT id FROM hrms_designations WHERE id=? AND brand_id=? LIMIT 1', array($designationId,$brandId)))) { throw new \InvalidArgumentException('Selected designation was not found.'); }
    }

    private function formatRow(array $row): array
    {
        foreach (array('id','department_id','designation_id','required_headcount','minimum_headcount','planned_headcount') as $key) { $row[$key]=(int)($row[$key] ?? 0); }
        $row['branch_id'] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '') ?: null;
        if ((int)$row['planned_headcount'] <= 0 && (int)$row['required_headcount'] > 0) { $row['planned_headcount']=(int)$row['required_headcount']; }
        $row['employment_type']=$this->normalizeEmploymentType((string)($row['employment_type'] ?? 'full_time'));
        $row['employment_type_label']=ucwords(str_replace('_',' ',$row['employment_type']));
        $row['branch_name']=$this->valueOrFallback($row['branch_name'] ?? null,'Company-wide');
        $row['department_name']=$this->valueOrFallback($row['department_name'] ?? null,'Not assigned');
        $row['designation_name']=$this->valueOrFallback($row['designation_name'] ?? null,'Not assigned');
        $row['status']=$this->normalizeStatus((string)($row['status'] ?? 'active'));
        return $row;
    }

    private function normalizeEmploymentType(string $value): string
    {
        $value=strtolower(trim(str_replace(array(' ','-'),'_',$value))); $allowed=array('full_time','part_time','contract','intern','consultant');
        return in_array($value,$allowed,true)?$value:'full_time';
    }

    private function normalizeStatus(string $value): string
    {
        $value=strtolower(trim($value)); $allowed=array('draft','active','inactive','archived'); return in_array($value,$allowed,true)?$value:'active';
    }
}
