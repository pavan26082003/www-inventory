<?php
namespace App\Models\HRMS;

use App\Services\HRMS\FactorOrganizationKey;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Employees\EmployeeAssignmentScopeService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;

/** Read-only dashboard projection. Every management aggregate uses an authorized employee/branch scope. */
class HRMSDashboardModel extends HRMSBaseModel
{
    private array $dashboardBranchCache = [];
    private array $dashboardBranchNames = [];

    private function allowed(array $context, array $keys): bool
    {
        $p = (array) ($context['permissions'] ?? []);
        return in_array('*', $p, true) || (bool) array_intersect($keys, $p);
    }

    private function rows(string $sql, array $params): array
    {
        $this->setLastSqlError('');
        $rows = $this->fetchAll($sql, $params);
        if ($this->lastSqlError() !== '') {
            throw new \RuntimeException('Dashboard query failed.');
        }
        return $rows;
    }

    private function one(string $sql, array $params): array
    {
        return $this->rows($sql, $params)[0] ?? [];
    }

    private function section(array &$data, string $key, callable $fn): void
    {
        try {
            $data[$key] = $fn();
            $data['availability'][$key] = 'available';
        } catch (\Throwable $e) {
            $data['availability'][$key] = 'unavailable';
            log_message('error', 'HRMS dashboard section '.$key.' unavailable: '.$e->getMessage());
        }
    }

    private function base(array $context): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kolkata'));
        return ['audience'=>'employee','role_label'=>'My Workspace','heading'=>'HRMS Dashboard',
            'today'=>$now->format('Y-m-d'),'today_label'=>$now->format('d M Y'),'timezone'=>'Asia/Kolkata',
            'range_label'=>$now->format('d M Y'),'month_label'=>$now->format('F Y'),
            'period'=>'today','period_start'=>$now->format('Y-m-d'),'period_end'=>$now->format('Y-m-d'),
            'scope'=>['brand_id'=>FactorOrganizationKey::id($context['brand_id'] ?? ''),
            'branch_id'=>FactorBranchId::normalize($context['branch_id'] ?? ''),'label'=>'Authorized scope'],
            'workspaces'=>[],'availability'=>[],'kpis'=>[],'quick_actions'=>[],'pending_actions'=>[],
            'counts'=>[],'attendance'=>[],'requests'=>[],'payroll'=>[],'leave'=>[],'performance'=>[],
            'team'=>[],'modules'=>[],'activities'=>[],'talent'=>[],'people_watch'=>[],'request_actions'=>[]];
    }

    private function branchIds(array $context, string $brand, string $selected): array
    {
        // A concrete branch is already authorized by the HRMS entry gate. All Branches
        // is not permission to drop the branch predicate: enumerate verified contexts.
        if ($selected !== '') return [$selected];
        $cacheKey = (int)($context['factor_user_id'] ?? 0).':'.$brand;
        if (isset($this->dashboardBranchCache[$cacheKey])) return $this->dashboardBranchCache[$cacheKey];
        $result = (new FactorApiV1Client())->branches((int)($context['factor_user_id'] ?? 0), $brand);
        if (empty($result['ok'])) throw new \RuntimeException('Factor branch scope unavailable.');
        $ids = [];
        foreach ((array)($result['branches'] ?? []) as $row) {
            $id = FactorBranchId::normalize($row['id'] ?? '');
            if ($id === '') continue;
            $ids[] = $id;
            $name = trim((string)($row['branch_name'] ?? ''));
            if ($name !== '') $this->dashboardBranchNames[$id] = $name;
        }
        if (!$ids) throw new \RuntimeException('No concrete authorized branch.');
        return $this->dashboardBranchCache[$cacheKey] = array_values(array_unique($ids));
    }

    /** SQL against current employee master branch, not a missing record-level branch field. */
    private function userScope(string $brand, array $branches, string $mode, int $id): array
    {
        if (!$branches) return ['1=0', []];
        $sql = 'u.brand_id=? AND u.branch_id IN ('.implode(',',array_fill(0,count($branches),'?')).')';
        $p = array_merge([$brand],$branches);
        if ($mode === 'employee') { $sql .= ' AND u.id=?'; $p[]=$id; }
        if ($mode === 'manager') {
            $sql .= " AND EXISTS (SELECT 1 FROM hrms_employee_job_assignments ja WHERE ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.reports_to_user_id=? AND ja.status='active' AND ja.effective_from<=CURDATE() AND (ja.effective_to IS NULL OR ja.effective_to>=CURDATE()))";
            $p[]=$id;
        }
        if ($mode === 'hod') {
            $sql .= " AND EXISTS (SELECT 1 FROM hrms_departments d WHERE d.brand_id=u.brand_id AND d.id=u.department_id AND d.manager_user_id=? AND d.status='active' AND (d.branch_id IS NULL OR d.branch_id='' OR d.branch_id=u.branch_id))";
            $p[]=$id;
        }
        return [$sql,$p];
    }

    private function kpi(array &$d, string $label, $value, string $note, string $icon, string $tone='primary'): void
    { $d['kpis'][]=compact('label','value','note','icon','tone'); }

    private function link(array &$d, string $label, string $route, string $icon, string $desc=''): void
    { $d['quick_actions'][]=compact('label','route','icon','desc'); }

    /** One dashboard, with independent authorized relationship summaries. */
    public function getDashboardData(array $context): array
    {
        // Never let a URL select a wider scope. Legacy workspace URLs now show the same page.
        unset($context['dashboard_workspace']);
        $this->dashboardBranchCache = [];
        $this->dashboardBranchNames = [];
        $d = $this->workspaceProjection($context);
        $d['related'] = [];
        $routes = [];
        foreach ($d['quick_actions'] as $action) $routes[$action['route']] = $action;
        foreach (['hod', 'manager', 'employee'] as $mode) {
            if ($mode === $d['audience'] || !isset($d['workspaces'][$mode])) continue;
            try {
                $scoped = $context;
                $scoped['dashboard_workspace'] = $mode;
                $part = $this->workspaceProjection($scoped);
                if ($part['audience'] !== $mode) continue;
                // Keep each scope separate; company + team totals overlap and must never be summed.
                $d['related'][$mode] = array_intersect_key($part, array_flip([
                    'audience','role_label','scope','availability','workforce','attendance','team',
                    'performance','requests','leave','payroll','field','counts','quick_actions','team_total',
                    'departments','recruitment','recruitment_pipeline','recruitment_extra','corrections',
                    'lifecycle','events','activity','cases','exit','payroll_org','branches_workforce',
                    'charts','spotlight','period','period_start','period_end','range_label','unsupported'
                ]));
                foreach ($part['quick_actions'] as $action) {
                    if (!isset($routes[$action['route']])) $routes[$action['route']] = $action;
                }
            } catch (\Throwable $e) {
                $d['availability']['related_'.$mode] = 'unavailable';
                log_message('error', 'Dashboard related scope unavailable: '.$e->getMessage());
            }
        }
        $d['quick_actions'] = array_values($routes);
        $d['heading'] = 'Dashboard';
        $d['workspaces'] = []; // Functional view tabs never select a data scope.
        return $d;
    }

    private function workspaceProjection(array $context): array
    {
        $d=$this->base($context);
        if (!$this->allowed($context,['dashboard.view']) || empty($context['can_login']) || empty($context['erp_can_access'])) {
            throw new \RuntimeException('Dashboard access denied.');
        }
        $brand=$d['scope']['brand_id']; $selected=$d['scope']['branch_id']; $id=(int)($context['hrms_user_id'] ?? 0);
        if ($brand==='' || $id<=0) throw new \RuntimeException('Dashboard identity unavailable.');
        $branches=$this->branchIds($context,$brand,$selected);
        $actor=$this->one('SELECT id,display_name,first_name,user_type FROM hrms_users WHERE brand_id=? AND id=? AND status=\'active\' LIMIT 1',[$brand,$id]);
        if (!$actor) throw new \RuntimeException('Dashboard employee unavailable.');
        $d['viewer']=['id'=>$id,'name'=>$actor['display_name'],'first_name'=>$actor['first_name']];
        $roles=array_map('strtolower',array_map('strval',array_merge((array)($context['role_keys']??[]),[(string)($context['role_key']??'')])));
        $isAdmin=in_array(strtolower((string)($context['erp_access_level']??'')),['owner','admin'],true);
        $isHr=(bool)array_intersect($roles,['hr','hr_admin','human_resources']);
        if (!$isAdmin && $selected==='') {
            // All-branches context may omit branch-specific permission overrides.
            // Restrict local branch roles and apply the intersection of explicit denies,
            // never union additional grants across branches.
            $roleBranches=[]; $companyRole=false;
            foreach ((array)($context['roles']??[]) as $r) {
                $rb=FactorBranchId::normalize($r['branch_id']??'');
                if ($rb==='') $companyRole=true; else $roleBranches[]=$rb;
            }
            if (!$companyRole && $roleBranches) $branches=array_values(array_intersect($branches,$roleBranches));
            if (!$branches) throw new \RuntimeException('No authorized local branch scope.');
            $denies=$this->rows("SELECT p.permission_key FROM hrms_user_permission_overrides o JOIN hrms_permissions p ON p.id=o.permission_id WHERE o.brand_id=? AND o.user_id=? AND o.allowed=0 AND p.status='active' AND o.factor_branch_id IN (".implode(',',array_fill(0,count($branches),'?')).")",array_merge([$brand,$id],$branches));
            $grants=array_values(array_diff((array)$context['permissions'],['*']));
            foreach ($denies as $r) {
                $key=(string)$r['permission_key'];
                $grants=array_values(array_filter($grants,static function($g)use($key){return $g!==$key && !(substr($key,-5)==='.view' && strpos($g,substr($key,0,-5).'.')===0);}));
            }
            $context['permissions']=$grants;
            if (!$this->allowed($context,['dashboard.view'])) throw new \RuntimeException('Dashboard permission unavailable in combined scope.');
        }

        $canPeople=$this->allowed($context,['users.view']);
        $canAttendance=$this->allowed($context,['attendance.daily.view','attendance.monthly.view']);
        $canRequests=$this->allowed($context,['requests.view','requests.manage']);
        $canField=$this->allowed($context,['field_operations.manage','field_operations.view']);
        $canManageField=$this->allowed($context,['field_operations.manage']);
        $canPerformance=$this->allowed($context,['performance.view']);
        $canTeamPerformance=$this->allowed($context,['performance.team.view','performance.objectives.manage','performance.objectives.verify']);
        $workspaces=[];
        if ($isAdmin) $workspaces['admin']='Company Control Center';
        if ($isHr) $workspaces['hr']='HR Operations Desk';
        // Determine relationships by real active assignments, not role names.
        if ($canPeople || $canAttendance || $canRequests || $canField || $canTeamPerformance) {
            foreach (['hod'=>'Department Overview','manager'=>'My Team'] as $mode=>$label) {
                [$w,$p]=$this->userScope($brand,$branches,$mode,$id);
                try { if ($this->one("SELECT u.id FROM hrms_users u WHERE $w AND u.status='active' LIMIT 1",$p)) $workspaces[$mode]=$label; }
                catch (\Throwable $e) { log_message('error','HRMS dashboard relationship lookup unavailable: '.$e->getMessage()); }
            }
        }
        // Specialist access is permission-driven, but does not imply company-wide personnel visibility.
        if (!$isAdmin && !$isHr && !$workspaces && $this->allowed($context,['users.view','payroll.view','payroll.process','recruitment.jobs.view','field_operations.manage','attendance.corrections.view'])) $workspaces['hr']='Operations Desk';
        if (in_array($actor['user_type'],['employee','contractor'],true)) $workspaces['employee']='My Workspace';
        if (!$workspaces) $workspaces['employee']='My Workspace';
        $requested=(string)($context['dashboard_workspace']??'');
        $mode=isset($workspaces[$requested])?$requested:array_key_first($workspaces);
        $d['workspace_denied']=$requested!=='' && !isset($workspaces[$requested]);
        $d['audience']=$mode; $d['role_label']=$workspaces[$mode]; $d['heading']=$workspaces[$mode]; $d['workspaces']=$workspaces;
        $d['scope']['label']=$selected!=='' ? ((string)($context['erp_branch_name']??'') ?: $selected) : 'Authorized branches';
        $d['scope']['branch_ids']=$branches;
        $personal=$mode==='employee';
        $broad=$mode==='admin' && $isAdmin;
        // HR's broad employee visibility must additionally match the established local directory scope.
        if ($mode==='hr' && $isHr && $canPeople) {
            try {
                $local=(new EmployeeAssignmentScopeService())->resolve($brand,$id,$selected);
                if (!empty($local['ok'])) { $branches=array_values(array_intersect($branches,(array)$local['authorized_branch_ids'])); $broad=(bool)$branches; }
            } catch (\Throwable $e) { log_message('error','Dashboard HR scope unavailable: '.$e->getMessage()); }
        }
        $org=$broad || in_array($mode,['manager','hod'],true);
        $d['scope']['branch_ids']=$branches;
        if ($mode==='hr' && $isHr && $canPeople && !$broad) $d['availability']['workforce_scope']='unavailable';
        [$w,$p]=$this->userScope($brand,$branches,$mode,$id);
        if (!$personal && !$org) { $w='1=0'; $p=[]; }
        $zone=new \DateTimeZone('Asia/Kolkata');
        $now=new \DateTimeImmutable('now',$zone);
        $today=$now->format('Y-m-d');
        $period=(string)($context['dashboard_period']??'today');
        if (!in_array($period,['today','week','month','custom'],true)) $period='today';
        $start=$today; $end=$today;
        if ($period==='week') $start=$now->modify('monday this week')->format('Y-m-d');
        if ($period==='month') $start=$now->format('Y-m-01');
        if ($period==='custom') {
            $from=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)($context['dashboard_from']??''),$zone);
            $to=\DateTimeImmutable::createFromFormat('!Y-m-d',(string)($context['dashboard_to']??''),$zone);
            $fromOk=$from && $from->format('Y-m-d')===(string)$context['dashboard_from'];
            $toOk=$to && $to->format('Y-m-d')===(string)$context['dashboard_to'];
            if ($fromOk && $toOk && $from<=$to && $from->diff($to)->days<=31) { $start=$from->format('Y-m-d'); $end=$to->format('Y-m-d'); }
            else $period='today';
        }
        $d['today']=$today; $d['today_label']=$now->format('d M Y'); $d['timezone']='Asia/Kolkata';
        $d['period']=$period; $d['period_start']=$start; $d['period_end']=$end; $d['month_label']=$now->format('F Y');
        $d['range_label']=$start===$end ? (new \DateTimeImmutable($start,$zone))->format('d M Y') : ((new \DateTimeImmutable($start,$zone))->format('d M').' – '.(new \DateTimeImmutable($end,$zone))->format('d M Y'));
        $d['unsupported']=['Employee birthdays are not stored on the employee master.','Open attendance sessions do not store elapsed live hours, so the dashboard shows completed recorded time only.'];
        if ($org && $canPeople) {
            $this->section($d,'workforce',function()use($w,$p,$start,$end){return $this->one("SELECT COUNT(*) total,COALESCE(SUM(u.status='active'),0) active,COALESCE(SUM(u.status='inactive'),0) inactive,COALESCE(SUM(u.status='active' AND u.employment_stage='notice_period'),0) notice,COALESCE(SUM(u.status='active' AND u.employment_stage='probation'),0) probation,COALESCE(SUM(u.status='active' AND u.employment_stage='onboarding'),0) onboarding,COALESCE(SUM(u.status='active' AND u.employment_type='full_time'),0) full_time,COALESCE(SUM(u.status='active' AND u.employment_type='part_time'),0) part_time,COALESCE(SUM(u.status='active' AND u.employment_type='contract'),0) contract,COALESCE(SUM(u.joining_date BETWEEN ? AND ?),0) joined,COALESCE(SUM(u.exit_date BETWEEN ? AND ?),0) exited FROM hrms_users u WHERE $w AND u.user_type IN ('employee','contractor')",array_merge([$start,$end,$start,$end],$p));});
            if (isset($d['workforce'])) {
                $d['counts']['total_employees']=(int)$d['workforce']['total']; $d['counts']['active_employees']=(int)$d['workforce']['active'];
                $this->kpi($d,$mode==='manager'?'My team':($mode==='hod'?'Department employees':'Employees'),$d['counts']['total_employees'],$d['counts']['active_employees'].' active','users-round');
            }
        }
        if ($org && $canPeople && $mode !== 'manager') {
            $this->section($d,'departments',function()use($w,$p,$today,$branches,$canAttendance){
                if (!$canAttendance) return $this->rows("SELECT d.id dept_id,COALESCE(d.department_name,'Unassigned') name,COUNT(*) total,COALESCE(SUM(u.status='active'),0) active FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id AND (d.branch_id IS NULL OR d.branch_id='' OR d.branch_id=u.branch_id) WHERE $w AND u.user_type IN ('employee','contractor') GROUP BY d.id,d.department_name ORDER BY total DESC,name LIMIT 8",$p);
                $in=implode(',',array_fill(0,count($branches),'?'));
                return $this->rows("SELECT d.id dept_id,COALESCE(d.department_name,'Unassigned') name,COUNT(*) total,COALESCE(SUM(u.status='active'),0) active,COALESCE(SUM(a.id IS NOT NULL),0) recorded,COALESCE(SUM(a.status IN ('present','late','work_from_home')),0) present,COALESCE(SUM(a.status='half_day'),0) half_day,COALESCE(SUM(a.status='on_leave'),0) on_leave,COALESCE(SUM(u.status='active' AND a.id IS NULL),0) pending FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id AND (d.branch_id IS NULL OR d.branch_id='' OR d.branch_id=u.branch_id) LEFT JOIN hrms_daily_attendance a ON a.user_id=u.id AND a.brand_id=u.brand_id AND a.attendance_date=? AND COALESCE(NULLIF(a.branch_id,''),u.branch_id) IN ($in) WHERE $w AND u.user_type IN ('employee','contractor') GROUP BY d.id,d.department_name ORDER BY total DESC,name LIMIT 8",array_merge([$today],$branches,$p));
            });
        }
        if ($personal || ($org && $canAttendance)) {
            $this->section($d,'attendance',function()use($w,$p,$today,$start,$end,$period,$personal,$branches){
                $w .= ' AND COALESCE(NULLIF(a.branch_id,\'\'),u.branch_id) IN ('.implode(',',array_fill(0,count($branches),'?')).')'; $p=array_merge($p,$branches);
                $join=" FROM hrms_daily_attendance a INNER JOIN hrms_users u ON u.id=a.user_id AND u.brand_id=a.brand_id WHERE $w";
                $aggregate="SELECT COUNT(*) total_marked,COALESCE(SUM(a.status IN ('present','late','half_day','work_from_home')),0) present_count,COALESCE(SUM(a.status IN ('present','late','work_from_home')),0) full_day_count,COALESCE(SUM(a.status='half_day'),0) half_day_count,COALESCE(SUM(a.status='pending'),0) pending_count,ROUND(AVG(CASE WHEN a.work_minutes>0 THEN a.work_minutes END),0) avg_work_minutes,COALESCE(SUM(a.status='late' OR a.late_minutes>0),0) late_count,COALESCE(SUM(a.status='absent'),0) absent_count,COALESCE(SUM(a.status='on_leave'),0) leave_count,COALESCE(SUM(a.status='week_off'),0) week_off_count,COALESCE(SUM(a.status='holiday'),0) holiday_count,COALESCE(SUM(a.status='missed_punch'),0) missed_count,COALESCE(SUM(CAST(JSON_UNQUOTE(COALESCE(JSON_EXTRACT(a.calculation_breakdown_json,'$.self_session_calculation.break_minutes'),JSON_EXTRACT(a.calculation_breakdown_json,'$.session_calculation.break_minutes'))) AS UNSIGNED)),0) break_minutes".$join.' AND a.attendance_date BETWEEN ? AND ?';
                $counts=$this->one($aggregate,array_merge($p,[$today,$today]));
                $periodCounts=($start===$today && $end===$today)?$counts:$this->one($aggregate,array_merge($p,[$start,$end]));
                $open=$this->one("SELECT COALESCE(SUM(a.check_in_at IS NOT NULL AND a.check_out_at IS NULL AND a.status NOT IN ('week_off','holiday','absent','on_leave')),0) checked_in".$join.' AND a.attendance_date=?',array_merge($p,[$today]));
                $counts['checked_in']=$open['checked_in']??0;
                $trendStart=$period==='today'?(new \DateTimeImmutable($today))->format('Y-m-01'):$start;
                $trend=$this->rows("SELECT a.attendance_date date,COUNT(*) marked,ROUND(100*SUM(CASE WHEN a.status IN ('present','late','work_from_home') THEN 1 WHEN a.status='half_day' THEN 0.5 ELSE 0 END)/COUNT(*),1) value".$join.' AND a.attendance_date BETWEEN ? AND ? GROUP BY a.attendance_date ORDER BY a.attendance_date',array_merge($p,[$trendStart,$end]));
                $out=['today_counts'=>$counts,'period_counts'=>$periodCounts,'trend'=>$trend,'trend_label'=>$period==='today'?'Month to date':'Selected period'];
                if ($personal) $out['my_today']=$this->one("SELECT a.status,a.check_in_at,a.check_out_at,a.work_minutes,CAST(JSON_UNQUOTE(COALESCE(JSON_EXTRACT(a.calculation_breakdown_json,'$.self_session_calculation.break_minutes'),JSON_EXTRACT(a.calculation_breakdown_json,'$.session_calculation.break_minutes'))) AS UNSIGNED) break_minutes,CAST(JSON_UNQUOTE(COALESCE(JSON_EXTRACT(a.calculation_breakdown_json,'$.self_session_calculation.full_day_minutes'),JSON_EXTRACT(a.calculation_breakdown_json,'$.session_calculation.full_day_minutes'))) AS UNSIGNED) required_minutes,CAST(JSON_UNQUOTE(COALESCE(JSON_EXTRACT(a.calculation_breakdown_json,'$.self_session_calculation.open'),JSON_EXTRACT(a.calculation_breakdown_json,'$.session_calculation.open'))) AS CHAR) session_open".$join.' AND a.attendance_date=? ORDER BY a.id DESC LIMIT 1',array_merge($p,[$today]));
                return $out;
            });
            if (($d['availability']['attendance']??'')==='available') {
                $a=$d['attendance']['today_counts'];
                if (!$personal) {
                    foreach(['present_count'=>'Present / half day','late_count'=>'Late today','absent_count'=>'Absent today'] as $k=>$label) $this->kpi($d,$label,(int)$a[$k],'Recorded attendance','calendar-check-2',$k==='present_count'?'success':'warning');
                    $d['counts']['present_today']=(int)$a['present_count']; $d['counts']['late_today']=(int)$a['late_count']; $d['counts']['absent_today']=(int)$a['absent_count']; $d['counts']['on_leave']=(int)$a['leave_count'];
                }
            }
        }
        if ($canRequests && ($personal || $org)) {
            // For managers/HODs only count requests assigned to the current reviewer, within the relationship scope.
            $rw=$w.' AND COALESCE(NULLIF(r.branch_id,\'\'),u.branch_id) IN ('.implode(',',array_fill(0,count($branches),'?')).')'; $rp=array_merge($p,$branches);
            if (!$personal && !$broad) { $rw.=' AND r.assigned_to_user_id=?'; $rp[]=$id; }
            $this->section($d,'requests',function()use($rw,$rp){
                $from=" FROM hrms_requests r INNER JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id WHERE $rw AND r.status='pending'";
                return ['pending_total'=>(int)$this->one('SELECT COUNT(*) total'.$from,$rp)['total'],
                    'by_type'=>$this->rows('SELECT r.request_type,COUNT(*) total'.$from.' GROUP BY r.request_type ORDER BY total DESC LIMIT 8',$rp),
                    'recent'=>$this->rows('SELECT r.title,r.request_type,r.status,r.created_at,r.from_date,u.display_name requester'.$from.' ORDER BY r.created_at DESC LIMIT 8',$rp)];
            });
            if (isset($d['requests']['pending_total'])) {
                $d['counts']['pending_requests']=$d['requests']['pending_total'];
                $this->kpi($d,$personal?'My pending requests':'Pending requests',$d['requests']['pending_total'],'Within this workspace','inbox','warning');
            }
            $this->link($d,$personal?'My Requests':'Requests','requests','inbox','Open requests workspace');
        }
        if ($personal) {
            $this->section($d,'leave',function()use($brand,$id,$w,$p){return $this->one("SELECT COALESCE(SUM(l.available_days),0) available_days FROM hrms_leave_balances l JOIN hrms_users u ON u.id=l.user_id AND u.brand_id=l.brand_id WHERE $w AND l.status='active' AND l.balance_year=?",array_merge($p,[(int)date('Y')]));});
            if (isset($d['leave']['available_days'])) $this->kpi($d,'Leave balance',(float)$d['leave']['available_days'],'Current balance year','calendar-heart','success');
            $this->section($d,'payroll',function()use($w,$p){return ['latest_payslip'=>$this->one("SELECT s.payslip_number number,s.payslip_month month,s.status FROM hrms_payslips s JOIN hrms_users u ON u.id=s.user_id AND u.brand_id=s.brand_id WHERE $w AND s.status='released' ORDER BY s.payslip_month DESC,s.id DESC LIMIT 1",$p)];});
            $this->link($d,'My Profile','my-profile','user-round','Personal records and released payslips');
        }
        if ($org && $canPeople && in_array($mode,['manager','hod'],true)) {
            if (isset($d['workforce']['active'])) $d['team_total']=(int)$d['workforce']['active'];
            $this->section($d,'team',function()use($w,$p,$today,$canAttendance,$branches){
                $cols="u.display_name name,u.employee_code,COALESCE(g.designation_name,'') designation";
                $from=" FROM hrms_users u LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id";
                $params=$p;
                if ($canAttendance) {
                    $cols.=",COALESCE(a.status,'') attendance_status,a.work_minutes,a.check_in_at,a.check_out_at";
                    $from.=" LEFT JOIN hrms_daily_attendance a ON a.user_id=u.id AND a.brand_id=u.brand_id AND a.attendance_date=? AND COALESCE(NULLIF(a.branch_id,''),u.branch_id) IN (".implode(',',array_fill(0,count($branches),'?')).")";
                    $params=array_merge([$today],$branches,$p);
                }
                return $this->rows("SELECT $cols$from WHERE $w AND u.status='active' AND u.user_type IN ('employee','contractor') ORDER BY u.display_name LIMIT 12",$params);
            });
        }
        if (($personal && $canPerformance) || ($org && $canTeamPerformance)) {
            $this->section($d,'performance',function()use($w,$p,$personal,$mode,$id){
                $pw=$w; $pp=$p;
                if ($mode==='manager') { $pw.=' AND o.manager_id=?'; $pp[]=$id; }
                $from=" FROM hrms_performance_objectives o JOIN hrms_users u ON u.id=o.employee_id AND u.brand_id=o.brand_id WHERE $pw AND o.status<>'cancelled'";
                $out=$this->one("SELECT COUNT(*) kra_total,COALESCE(SUM(o.status='completed'),0) kra_completed,COALESCE(SUM(o.status='in_progress'),0) kra_progress,COALESCE(SUM(o.status='not_started'),0) kra_not_started,COALESCE(SUM(o.status<>'completed' AND o.due_date<CURDATE()),0) kra_overdue".$from,$pp);
                $out['active_kras']=$personal?$this->rows('SELECT o.title,o.status,COALESCE(o.manager_verified_progress,o.employee_progress,0) progress'.$from.' ORDER BY o.due_date,o.id LIMIT 4',$pp):[];
                $out['kpi']=$this->one("SELECT COUNT(*) total,COALESCE(SUM(k.status='verified'),0) verified,COALESCE(SUM(k.status='submitted'),0) submitted FROM hrms_performance_kpis k JOIN hrms_performance_objectives o ON o.id=k.kra_id AND o.brand_id=k.brand_id JOIN hrms_users u ON u.id=o.employee_id AND u.brand_id=o.brand_id WHERE $pw AND o.status<>'cancelled' AND k.status<>'cancelled'",$pp);
                return $out;
            });
            if (isset($d['performance']['kra_total'])) $this->kpi($d,'KRAs completed',(int)$d['performance']['kra_completed'].' / '.(int)$d['performance']['kra_total'],'Recorded objectives','target','success');
            if (!$personal) $this->link($d,'Team Performance','performance-team','target');
        }
        if ($broad && $this->allowed($context,['attendance.corrections.view','attendance.workbench.view'])) {
            $this->section($d,'corrections',function()use($w,$p,$branches){
                return $this->one("SELECT COUNT(*) total FROM hrms_attendance_corrections c JOIN hrms_users u ON u.id=c.user_id AND u.brand_id=c.brand_id WHERE $w AND COALESCE(NULLIF(c.branch_id,''),u.branch_id) IN (".implode(',',array_fill(0,count($branches),'?')).") AND c.status='pending'",array_merge($p,$branches));
            });
            if (isset($d['corrections']['total'])) $d['counts']['pending_corrections']=(int)$d['corrections']['total'];
        }
        if ($broad && $this->allowed($context,['recruitment.jobs.view','recruitment.view','recruitment.manage'])) {
            $this->section($d,'recruitment',function()use($brand,$branches){return $this->one("SELECT COUNT(*) total_jobs,COALESCE(SUM(status='open'),0) open_jobs,COALESCE(SUM(status='draft'),0) draft_jobs,COALESCE(SUM(status='paused'),0) paused_jobs,COALESCE(SUM(status='closed'),0) closed_jobs FROM hrms_recruitment_jobs WHERE brand_id=? AND branch_id IN (".implode(',',array_fill(0,count($branches),'?')).")",array_merge([$brand],$branches));});
            // Application aggregates require their own all-candidate scope, not just jobs.view.
            $permissions=(array)($context['permissions']??[]);
            if (RecruitmentPermissionResolver::can($permissions,'applications.view') && RecruitmentPermissionResolver::can($permissions,'candidates.scope.all')) {
                $this->section($d,'recruitment_pipeline',function()use($brand,$branches){
                    $from=" FROM hrms_recruitment_applications a JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE j.brand_id=? AND j.branch_id IN (".implode(',',array_fill(0,count($branches),'?')).") AND j.status='open'";
                    return $this->rows('SELECT a.application_status status,COUNT(*) total'.$from.' GROUP BY a.application_status ORDER BY total DESC,status',array_merge([$brand],$branches));
                });
            }
        }
        // Field participation is not inferred from a role name. No GPS coordinates or tracking state are returned.
        if ($personal || ($org && $canField)) {
            $this->section($d,'field',function()use($w,$p,$personal,$broad,$id,$branches,$today,$canManageField){
                if (!$branches) return ['eligible'=>false,'active'=>0,'review'=>0,'visits'=>[]];
                $fw=$w.' AND f.branch_id IN ('.implode(',',array_fill(0,count($branches),'?')).')'; $fp=array_merge($p,$branches);
                if (!$personal && (!$broad || !$canManageField)) { $fw.=' AND f.manager_user_id=?'; $fp[]=$id; }
                $from=" FROM hrms_field_assignments f JOIN hrms_users u ON u.id=f.employee_user_id AND u.brand_id=f.brand_id WHERE $fw";
                $counts=$this->one("SELECT COALESCE(SUM(f.status IN ('assigned','accepted','tracking_active','reached')),0) active,COALESCE(SUM(f.status='assigned'),0) assigned,COALESCE(SUM(f.status IN ('accepted','tracking_active','reached')),0) in_progress,COALESCE(SUM(f.status='completed'),0) completed,COALESCE(SUM(f.status IN ('submitted','manager_review')),0) review,COALESCE(SUM(f.expected_end_at IS NOT NULL AND f.expected_end_at<NOW() AND f.status IN ('assigned','accepted','tracking_active','reached')),0) overdue".$from,$fp);
                $eligible=!empty($counts['active'])||!empty($counts['review']);
                if ($personal) $eligible=$eligible || (bool)$this->one("SELECT f.id FROM hrms_field_employee_profiles f JOIN hrms_users u ON u.id=f.user_id AND u.brand_id=f.brand_id WHERE $w AND f.status='active' LIMIT 1",$p);
                $visits=$personal?$this->rows("SELECT f.title,f.site_name,f.status,f.assignment_date".$from." AND f.status IN ('assigned','accepted','tracking_active','reached') AND COALESCE(f.assignment_start_date,f.assignment_date)<=? AND COALESCE(f.assignment_end_date,f.assignment_date)>=? ORDER BY f.expected_start_at,f.id LIMIT 4",array_merge($fp,[$today,$today])):[];
                return ['eligible'=>$eligible,'active'=>(int)$counts['active'],'assigned'=>(int)($counts['assigned']??0),'in_progress'=>(int)($counts['in_progress']??0),'completed'=>(int)($counts['completed']??0),'review'=>(int)$counts['review'],'overdue'=>(int)($counts['overdue']??0),'visits'=>$visits];
            });
            if ($personal && empty($d['field']['eligible'])) unset($d['field']);
            if (isset($d['field'])) {
                $this->link($d,$personal?'My Field Work':'Field Work',$personal?'field-operations-my-work':'field-operations-field-work','map-pinned','Open assignments');
                $this->link($d,$personal?'My Claims':'Expense Claims',$personal?'field-operations-my-claims':'field-operations-travel-claims','receipt','Open claims workspace');
                if (!$personal) $this->kpi($d,'Open field assignments',$d['field']['active'],'Assigned or in progress','map-pinned');
            }
        }
        if (!$personal) {
            if ($canPeople) $this->link($d,'Employee Directory','employee-list','users-round');
            if ($canAttendance) $this->link($d,'Attendance',$this->allowed($context,['attendance.daily.view'])?'daily-attendance':'monthly-attendance','calendar-days');
            if ($this->allowed($context,['attendance.corrections.view','attendance.workbench.view'])) $this->link($d,'Attendance Workbench','attendance-workbench','clipboard-check');
            if (in_array($mode,['admin','hr'],true) && $this->allowed($context,['payroll.view','payroll.process'])) $this->link($d,'Payroll',$this->allowed($context,['payroll.view'])?'payroll':'process-payroll','wallet-cards');
            if ($this->allowed($context,['recruitment.jobs.view','recruitment.view','recruitment.manage'])) $this->link($d,'Recruitment','recruitment-hiring-jobs','briefcase-business');
            if ($this->allowed($context,['exit.view','exit.manage','exit.cases.view','exit.workbench.view','exit.insights.view'])) $this->link($d,'Exit Management','exit-management-v2','log-out');
        }
        if ($canPerformance && $personal) $this->link($d,'My KRAs & KPIs','performance-objectives','target');
        if ($this->allowed($context,['messages.view'])) $this->link($d,'Messages','messages','message-square');
        $this->attachInsights($d,$context,compact('brand','branches','id','mode','personal','org','broad','canPeople','canAttendance','canRequests','canField','canPerformance','canTeamPerformance','w','p','today','start','end','now'));
        return $d;
    }

    /** Extra aggregates for sections the primary queries do not already cover. */
    private function attachInsights(array &$d, array $context, array $s): void
    {
        $brand=$s['brand']; $branches=$s['branches']; $id=(int)$s['id']; $today=$s['today'];
        $start=$s['start']; $end=$s['end']; $now=$s['now']; $w=$s['w']; $p=$s['p'];
        $personal=$s['personal']; $org=$s['org']; $broad=$s['broad'];
        $in=implode(',',array_fill(0,count($branches),'?'));
        if ($org && $s['canPeople'] && count($branches)>1) {
            $this->section($d,'branches_workforce',function()use($w,$p){
                $rows=$this->rows("SELECT u.branch_id,COUNT(*) total,COALESCE(SUM(u.status='active'),0) active FROM hrms_users u WHERE $w AND u.user_type IN ('employee','contractor') GROUP BY u.branch_id ORDER BY total DESC LIMIT 8",$p);
                foreach ($rows as &$row) $row['name']=$this->dashboardBranchNames[$row['branch_id']] ?? (string)$row['branch_id'];
                return $rows;
            });
        }
        if ($org && $s['canPeople']) {
            $this->section($d,'lifecycle',function()use($w,$p,$today){
                $summary=$this->one("SELECT COALESCE(SUM(u.employment_stage='onboarding'),0) onboarding,COALESCE(SUM(u.status='active' AND u.employment_stage='probation' AND u.probation_end_date BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY)),0) probation_due FROM hrms_users u WHERE $w AND u.status='active'",array_merge([$today,$today],$p));
                $summary['upcoming']=$this->rows("SELECT u.display_name name,u.probation_end_date due FROM hrms_users u WHERE $w AND u.status='active' AND u.employment_stage='probation' AND u.probation_end_date BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY) ORDER BY u.probation_end_date LIMIT 6",array_merge($p,[$today,$today]));
                return $summary;
            });
        }
        // Count active scoped employees without a processed row. This is not a scheduled/absent count.
        if ($org && $s['canAttendance'] && isset($d['attendance']['today_counts'])) {
            $this->section($d,'attendance_today_mark',function()use($w,$p,$today,$branches,$in){
                return $this->one("SELECT COUNT(*) total FROM hrms_users u WHERE $w AND u.status='active' AND u.user_type IN ('employee','contractor') AND NOT EXISTS (SELECT 1 FROM hrms_daily_attendance a WHERE a.user_id=u.id AND a.brand_id=u.brand_id AND a.attendance_date=? AND COALESCE(NULLIF(a.branch_id,''),u.branch_id) IN ($in))",array_merge($p,[$today],$branches));
            });
            if (($d['availability']['attendance_today_mark']??'')==='available' && isset($d['attendance_today_mark']['total'])) {
                $d['attendance']['today_counts']['not_recorded']=(int)$d['attendance_today_mark']['total'];
                $d['counts']['not_recorded']=(int)$d['attendance_today_mark']['total'];
            }
        }
        if ($org && $s['canTeamPerformance'] && !empty($d['departments'])) {
            $this->section($d,'department_kra',function()use($w,$p){
                return $this->rows("SELECT u.department_id dept_id,COUNT(*) total,COALESCE(SUM(o.status='completed'),0) done FROM hrms_performance_objectives o JOIN hrms_users u ON u.id=o.employee_id AND u.brand_id=o.brand_id WHERE $w AND o.status<>'cancelled' GROUP BY u.department_id",$p);
            });
            if (!empty($d['department_kra']) && !empty($d['departments'])) {
                $map=[];
                foreach ($d['department_kra'] as $row) $map[(string)$row['dept_id']]=$row;
                foreach ($d['departments'] as &$dept) {
                    $hit=$map[(string)($dept['dept_id']??'')]??null;
                    $dept['kra_done']=$hit?(int)$hit['done']:0;
                    $dept['kra_total']=$hit?(int)$hit['total']:0;
                }
                unset($dept);
            }
        }
        if ($org && $s['canRequests'] && !empty($d['departments'])) {
            $this->section($d,'department_requests',function()use($w,$p,$branches,$in,$broad,$id){
                $extra=''; $xp=[];
                if (!$broad) { $extra=' AND r.assigned_to_user_id=?'; $xp[]=$id; }
                return $this->rows("SELECT u.department_id dept_id,COUNT(*) total FROM hrms_requests r INNER JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id WHERE $w AND COALESCE(NULLIF(r.branch_id,''),u.branch_id) IN ($in) AND r.status='pending'$extra GROUP BY u.department_id",array_merge($p,$branches,$xp));
            });
            if (!empty($d['department_requests'])) {
                $map=[];
                foreach ($d['department_requests'] as $row) $map[(string)$row['dept_id']]=(int)$row['total'];
                foreach ($d['departments'] as &$dept) $dept['pending_requests']=$map[(string)($dept['dept_id']??'')]??0;
                unset($dept);
            }
        }
        if ($broad && $this->allowed($context,['recruitment.jobs.view','recruitment.view','recruitment.manage'])) {
            $permissions=(array)($context['permissions']??[]);
            $canApps=RecruitmentPermissionResolver::can($permissions,'applications.view') && RecruitmentPermissionResolver::can($permissions,'candidates.scope.all');
            $this->section($d,'recruitment_extra',function()use($brand,$branches,$in,$today,$now,$canApps){
                $out=[];
                if ($canApps) {
                    $jobs=" FROM hrms_recruitment_jobs j WHERE j.brand_id=? AND j.branch_id IN ($in)";
                    $jp=array_merge([$brand],$branches);
                    $out['filled']=(int)($this->one('SELECT COALESCE(SUM(j.hired_count),0) total'.$jobs.' AND j.status=\'open\'',$jp)['total']??0);
                    $out['interviews']=(int)($this->one("SELECT COUNT(*) total FROM hrms_recruitment_interviews i JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id WHERE j.brand_id=? AND j.branch_id IN ($in) AND i.status='scheduled' AND i.interview_at>=?",array_merge($jp,[$now->format('Y-m-d H:i:s')]))['total']??0);
                    $offers=$this->one("SELECT COALESCE(SUM(o.offer_status='sent'),0) sent,COALESCE(SUM(o.offer_status='accepted'),0) accepted FROM hrms_recruitment_offers o JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id WHERE j.brand_id=? AND j.branch_id IN ($in)",$jp);
                    $out['offers_sent']=(int)($offers['sent']??0); $out['offers_accepted']=(int)($offers['accepted']??0);
                    $out['joining']=$this->rows("SELECT o.joining_date,j.job_title FROM hrms_recruitment_offers o JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id WHERE j.brand_id=? AND j.branch_id IN ($in) AND o.offer_status='accepted' AND o.joining_date>=? ORDER BY o.joining_date LIMIT 5",array_merge($jp,[$today]));
                }
                return $out;
            });
        }
        if ($broad && $this->allowed($context,['payroll.view','payroll.process'])) {
            $this->section($d,'payroll_org',function()use($brand){
                $runs=$this->rows("SELECT payroll_month,status,approval_status,payment_status,total_employees,net_payable_total,overtime_total FROM hrms_payroll_runs WHERE brand_id=? ORDER BY payroll_month DESC,id DESC LIMIT 6",[$brand]);
                $latest=null; $pending=0;
                foreach ($runs as $run) {
                    if ($run['approval_status']==='pending') $pending++;
                    if ($latest===null && in_array($run['status'],['paid','locked'],true)) $latest=$run;
                    if ($latest===null && ($run['payment_status']??'')==='paid') $latest=$run;
                }
                return ['runs'=>$runs,'pending_approvals'=>$pending,'latest_completed'=>$latest,'current'=>$runs[0]??null];
            });
        }
        if (!$personal && $this->allowed($context,['hr_cases.view','hr_cases.manage','hr_cases.insights.view'])) {
            $this->section($d,'cases',function()use($brand,$branches,$in,$broad){
                $branchSql=$broad ? "(branch_id IS NULL OR branch_id='' OR branch_id IN ($in))" : "branch_id IN ($in)";
                $rows=$this->rows("SELECT status,COUNT(*) total FROM hrms_hr_cases WHERE brand_id=? AND $branchSql GROUP BY status",array_merge([$brand],$branches));
                $out=['by_status'=>$rows,'open'=>0,'resolved'=>0,'overdue'=>0];
                foreach ($rows as $row) {
                    if (in_array($row['status'],['resolved','closed','cancelled'],true)) $out['resolved']+=(int)$row['total'];
                    else $out['open']+=(int)$row['total'];
                }
                $out['overdue']=(int)($this->one("SELECT COUNT(*) total FROM hrms_hr_cases WHERE brand_id=? AND $branchSql AND status NOT IN ('resolved','closed','cancelled') AND due_at IS NOT NULL AND due_at<NOW()",array_merge([$brand],$branches))['total']??0);
                return $out;
            });
            $this->link($d,'Employee Relations','hr-cases-overview','shield');
        }
        if (!$personal && $this->allowed($context,['exit.view','exit.manage','exit.cases.view','exit.workbench.view','exit.insights.view'])) {
            $this->section($d,'exit',function()use($w,$p,$today){
                $from=" FROM hrms_exit_v2_cases c JOIN hrms_users u ON u.id=c.employee_id AND u.brand_id=c.brand_id WHERE $w";
                $counts=$this->one("SELECT COUNT(*) total,COALESCE(SUM(c.status NOT IN ('completed','cancelled','withdrawn','rejected')),0) active,COALESCE(SUM(c.status='completed'),0) completed,COALESCE(SUM(c.confirmed_last_working_date BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY) AND c.status NOT IN ('completed','cancelled','withdrawn','rejected')),0) upcoming".$from,array_merge([$today,$today],$p));
                $counts['clearance']=(int)($this->one("SELECT COUNT(*) total FROM hrms_exit_v2_tasks t JOIN hrms_exit_v2_cases c ON c.id=t.exit_case_id AND c.brand_id=t.brand_id JOIN hrms_users u ON u.id=c.employee_id AND u.brand_id=c.brand_id WHERE $w AND c.status NOT IN ('completed','cancelled','withdrawn','rejected') AND t.status NOT IN ('completed','skipped','cancelled')",$p)['total']??0);
                $counts['settlements']=(int)($this->one("SELECT COUNT(*) total FROM hrms_exit_v2_settlements s JOIN hrms_exit_v2_cases c ON c.id=s.exit_case_id AND c.brand_id=s.brand_id JOIN hrms_users u ON u.id=c.employee_id AND u.brand_id=c.brand_id WHERE $w AND s.status NOT IN ('paid','completed','cancelled')",$p)['total']??0);
                return $counts;
            });
        }
        $this->section($d,'events',function()use($w,$p,$brand,$branches,$in,$today,$personal,$org,$s){
            $events=[];
            $holidays=$this->rows("SELECT event_name name,event_date date,'Holiday' kind FROM hrms_org_calendar_events WHERE brand_id=? AND status='active' AND event_type='holiday' AND event_date BETWEEN ? AND DATE_ADD(?,INTERVAL 21 DAY) AND (branch_id IS NULL OR branch_id='' OR branch_id IN ($in)) ORDER BY event_date LIMIT 6",array_merge([$brand,$today,$today],$branches));
            foreach ($holidays as $row) $events[]=$row;
            if ($org && $s['canPeople']) {
                $mds=[]; $cursor=new \DateTimeImmutable($today);
                for ($i=0;$i<15;$i++) { $mds[]=$cursor->format('m-d'); $cursor=$cursor->modify('+1 day'); }
                $marks=implode(',',array_fill(0,count($mds),'?'));
                $people=$this->rows("SELECT u.display_name name,DATE_FORMAT(u.joining_date,'%m-%d') md,u.joining_date date FROM hrms_users u WHERE $w AND u.status='active' AND u.joining_date IS NOT NULL AND YEAR(u.joining_date)<YEAR(?) AND DATE_FORMAT(u.joining_date,'%m-%d') IN ($marks) AND u.user_type IN ('employee','contractor') LIMIT 8",array_merge($p,[$today],$mds));
                foreach ($people as $person) {
                    $when=new \DateTimeImmutable(substr($today,0,4).'-'.$person['md']);
                    if ($when->format('Y-m-d')<$today) $when=$when->modify('+1 year');
                    $events[]=['name'=>$person['name'],'date'=>$when->format('Y-m-d'),'kind'=>'Work anniversary'];
                }
            }
            if ($personal) {
                $leave=$this->rows("SELECT r.title name,r.from_date date,'Approved leave' kind FROM hrms_requests r JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id WHERE $w AND r.request_type='leave' AND r.status='approved' AND r.from_date>=? ORDER BY r.from_date LIMIT 4",array_merge($p,[$today]));
                foreach ($leave as $row) $events[]=$row;
            }
            if ($org && $s['canPeople']) {
                $docs=$this->rows("SELECT u.display_name name,doc.document_type_name kind,doc.expiry_date date FROM hrms_employee_documents doc JOIN hrms_users u ON u.factor_user_id=doc.factor_user_id AND u.brand_id=doc.brand_id WHERE $w AND doc.deleted=0 AND doc.expiry_date BETWEEN ? AND DATE_ADD(?,INTERVAL 30 DAY) ORDER BY doc.expiry_date LIMIT 5",array_merge($p,[$today,$today]));
                foreach ($docs as $row) $events[]=['name'=>$row['name'],'date'=>$row['date'],'kind'=>'Document expiry · '.$row['kind']];
            }
            usort($events,static function($a,$b){return strcmp((string)$a['date'],(string)$b['date']);});
            $announcements=$this->rows("SELECT title,created_at FROM hrms_announcements WHERE brand_id=? AND status='active' AND scope_type='all' AND (expires_at IS NULL OR expires_at>=?) ORDER BY is_pinned DESC,created_at DESC LIMIT 3",[$brand,$today.' 00:00:00']);
            return ['items'=>array_slice($events,0,8),'announcements'=>$announcements];
        });
        if ($org || $personal) {
            $this->section($d,'activity',function()use($brand,$branches,$in,$personal,$id,$s){
                $branchSql=$s['broad'] ? "(a.branch_id IS NULL OR a.branch_id='' OR a.branch_id IN ($in))" : "a.branch_id IN ($in)";
                $sql="SELECT a.action_key,a.module_key,a.created_at,u.display_name actor FROM hrms_audit_logs a LEFT JOIN hrms_users u ON u.id=a.user_id AND u.brand_id=a.brand_id WHERE a.brand_id=? AND $branchSql";
                $params=array_merge([$brand],$branches);
                if ($personal || !$s['broad']) { $sql.=' AND a.user_id=?'; $params[]=$id; }
                $sql.=' ORDER BY a.id DESC LIMIT 8';
                return $this->rows($sql,$params);
            });
        }
        $this->charts($d);
        $this->spotlight($d,$personal);
    }

    private function shares(array $items): array
    {
        $kept=[];
        foreach ($items as $item) if ((int)$item['value']>0) $kept[]=$item;
        $total=0; foreach ($kept as $item) $total+=(int)$item['value'];
        if ($total<=0) return [];
        $used=0; $remainders=[];
        foreach ($kept as $i=>&$item) {
            $exact=100*(int)$item['value']/$total;
            $item['percent']=(int)floor($exact);
            $used+=$item['percent'];
            $remainders[$i]=$exact-$item['percent'];
        }
        unset($item);
        arsort($remainders,SORT_NUMERIC);
        foreach (array_keys($remainders) as $i) {
            if ($used>=100) break;
            $kept[$i]['percent']++; $used++;
        }
        return $kept;
    }

    private function charts(array &$d): void
    {
        $d['charts']=[];
        if (isset($d['attendance']['today_counts'])) {
            $a=$d['attendance']['today_counts'];
            $d['charts']['attendance']=$this->shares([
                ['label'=>'Full day','value'=>(int)($a['full_day_count']??0),'tone'=>'green'],
                ['label'=>'Half day','value'=>(int)($a['half_day_count']??0),'tone'=>'amber'],
                ['label'=>'Absent','value'=>(int)($a['absent_count']??0),'tone'=>'red'],
                ['label'=>'On leave','value'=>(int)($a['leave_count']??0),'tone'=>'blue'],
                ['label'=>'Week off','value'=>(int)($a['week_off_count']??0),'tone'=>'slate'],
                ['label'=>'Holiday','value'=>(int)($a['holiday_count']??0),'tone'=>'slate'],
                ['label'=>'Missed punch','value'=>(int)($a['missed_count']??0),'tone'=>'amber'],
                ['label'=>'Pending','value'=>(int)($a['pending_count']??0),'tone'=>'slate'],
            ]);
        }
        if (isset($d['workforce'])) {
            $w=$d['workforce'];
            $d['charts']['workforce']=$this->shares([
                ['label'=>'Full time','value'=>(int)($w['full_time']??0),'tone'=>'purple'],
                ['label'=>'Part time','value'=>(int)($w['part_time']??0),'tone'=>'blue'],
                ['label'=>'Contract','value'=>(int)($w['contract']??0),'tone'=>'amber'],
            ]);
        }
        if (isset($d['performance']['kra_total'])) {
            $p=$d['performance'];
            $d['charts']['performance']=$this->shares([
                ['label'=>'Completed','value'=>(int)($p['kra_completed']??0),'tone'=>'green'],
                ['label'=>'In progress','value'=>(int)($p['kra_progress']??0),'tone'=>'blue'],
                ['label'=>'Not started','value'=>(int)($p['kra_not_started']??0),'tone'=>'slate'],
            ]);
        }
        if (!empty($d['recruitment_pipeline'])) {
            $items=[];
            foreach ($d['recruitment_pipeline'] as $row) $items[]=['label'=>ucwords(str_replace('_',' ',(string)$row['status'])),'value'=>(int)$row['total'],'tone'=>'purple'];
            $d['charts']['recruitment']=$this->shares($items);
        }
        if (isset($d['field']['active'])) {
            $f=$d['field'];
            $d['charts']['field']=$this->shares([
                ['label'=>'Assigned','value'=>(int)($f['assigned']??0),'tone'=>'blue'],
                ['label'=>'In progress','value'=>(int)($f['in_progress']??0),'tone'=>'purple'],
                ['label'=>'Awaiting review','value'=>(int)($f['review']??0),'tone'=>'amber'],
                ['label'=>'Completed','value'=>(int)($f['completed']??0),'tone'=>'green'],
            ]);
        }
        if (!empty($d['attendance']['trend'])) {
            $d['charts']['trend']=$d['attendance']['trend'];
        }
    }

    private function spotlight(array &$d, bool $personal): void
    {
        $d['spotlight']=[];
        $add=function($label,$value,$note,$icon,$tone='primary')use(&$d){$d['spotlight'][]=compact('label','value','note','icon','tone');};
        if (isset($d['workforce'])) {
            $w=$d['workforce'];
            $add('Employees',(int)$w['total'],(int)$w['active'].' active · '.(int)($w['inactive']??0).' inactive','users-round');
            $add('Probation',(int)($w['probation']??0),'Active employees in probation','user-round','warning');
        }
        if (isset($d['attendance']['today_counts']) && !$personal) {
            $a=$d['attendance']['today_counts'];
            $add('Full day',(int)$a['full_day_count'],'Present, late, or work from home','calendar-check','success');
            $add('Half day',(int)$a['half_day_count'],'Recorded half day','clock','warning');
            $add('On leave',(int)$a['leave_count'],'Approved leave on the record','calendar-heart');
            if (isset($a['not_recorded'])) $add('Not recorded',(int)$a['not_recorded'],'Active employees without a row today; not absence','circle-alert','warning');
        }
        if ($personal && isset($d['attendance']['my_today'])) {
            $t=$d['attendance']['my_today'];
            $add('Today',ucwords(str_replace('_',' ',(string)($t['status']??'no record'))),'Recorded attendance status','calendar-check');
        }
        if (isset($d['requests']['pending_total'])) $add('Pending requests',(int)$d['requests']['pending_total'],'Waiting in this scope','inbox','warning');
        if (isset($d['field']['active']) && !$personal) $add('Field assignments',(int)$d['field']['active'],((int)($d['field']['review']??0)).' awaiting review','map-pinned');
        if (isset($d['leave']['available_days'])) $add('Leave balance',(float)$d['leave']['available_days'],'Current balance year','calendar-heart','success');
    }

    public function getFallbackDashboardData(array $context): array
    {
        $d=$this->base($context); $d['error']='Dashboard data is unavailable. Refresh or check your authorized branch.'; return $d;
    }

    public function getSummary(array $context): array
    {
        $d=$this->getDashboardData($context);
        return array_intersect_key($d,array_flip(['audience','range_label','kpis','counts','availability','scope']));
    }
}
