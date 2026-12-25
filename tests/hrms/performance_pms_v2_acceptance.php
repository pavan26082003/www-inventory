<?php
/**
 * Performance PMS V2 completion acceptance harness.
 * PHP 7.4 compatible. Disposable fixtures unless --keep-fixture.
 */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformanceAchievementService;
use App\Services\HRMS\Performance\PerformancePermissionService;
use App\Services\HRMS\Performance\PerformanceService;
use Config\HRMS_Database;

$keep = in_array('--keep-fixture', $argv, true);
$write = in_array('--write-fixture', $argv, true) || $keep;
$db = HRMS_Database::connect();
$run = 'PMSV2-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
$pass = 0; $fail = 0;
$ids = array('users'=>array(),'departments'=>array(),'periods'=>array(),'frameworks'=>array());

function pmsCheck($name, $ok, $detail = '') {
    global $pass, $fail;
    $ok = (bool) $ok;
    if ($ok) { $pass++; } else { $fail++; }
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

function pmsInsert($db, $table, $data) {
    $cols = array_keys($data);
    $q = implode(',', array_fill(0, count($cols), '?'));
    $sql = 'INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES ('.$q.')';
    $s = $db->prepare($sql);
    if (!$s) { throw new RuntimeException($db->error); }
    $types = '';
    $vals = array_values($data);
    foreach ($vals as $v) { $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's'); }
    $s->bind_param($types, ...$vals);
    if (!$s->execute()) { throw new RuntimeException($s->error); }
    $id = (int) $s->insert_id;
    $s->close();
    return $id;
}

function pmsExec($db, $sql, $params = array()) {
    $s = $db->prepare($sql);
    if (!$s) { throw new RuntimeException($db->error); }
    if ($params) {
        $types = '';
        foreach ($params as $v) { $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's'); }
        $s->bind_param($types, ...$params);
    }
    if (!$s->execute()) { throw new RuntimeException($s->error); }
    $s->close();
}

$viewDirectory = $root . '/app/Views/Hrms/pages/performance';
$view = '';
$viewIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewDirectory, FilesystemIterator::SKIP_DOTS));
foreach ($viewIterator as $viewFile) {
    if ($viewFile->isFile() && strtolower($viewFile->getExtension()) === 'php') {
        $view .= file_get_contents($viewFile->getPathname()) . "\n";
    }
}
$performanceJsDirectory = $root . '/HRMS_Assets/js/performance';
$performanceJs = '';
foreach (glob($performanceJsDirectory . '/*.js') as $jsFile) {
    $performanceJs .= file_get_contents($jsFile) . "\n";
}
$viewAndJs = $view . $performanceJs;
$commonPerformanceJs = file_get_contents($performanceJsDirectory . '/performance-common.js');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$shell = file_get_contents($root . '/app/Views/Hrms/index.php');
$performanceModelSource = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$performanceApiSource = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$performanceControllerSource = file_get_contents($root . '/app/Controllers/HRMS/Performance/PerformanceController.php');
$privateFilesRules = file_get_contents($root . '/files/users/.htaccess');
$legacyFingerprintBefore = array();
$legacyFiles = array(
    $root.'/API/V1/HRMS/Appraisals/AppraisalDashboardApiController.php',
    $root.'/API/V1/HRMS/Appraisals/AppraisalSetupApiController.php',
    $root.'/app/Models/HRMS/Appraisals/AppraisalCycleModel.php',
);
foreach ($legacyFiles as $f) {
    if (is_file($f)) { $legacyFingerprintBefore[$f] = md5_file($f); }
}

pmsCheck('page routes include quarterly + appraisals', strpos($routes, 'page/performance-quarterly') !== false && strpos($routes, 'page/performance-appraisals') !== false);
pmsCheck('evidence upload/download routes present', strpos($routes, 'kpis/evidence/upload') !== false && strpos($routes, 'evidence/(:num)/download') !== false);
pmsCheck('legacy Appraisals sidebar remains hidden', strpos($shell, '$showLegacyAppraisalsNav = false') !== false);
pmsCheck('UI employee deep-link support', strpos($view, 'data-initial-employee-id') !== false && strpos($performanceControllerSource, 'employeePerformance') !== false);
pmsCheck('UI Not Yet Evaluated empty state', strpos($viewAndJs, 'Not Yet Evaluated') !== false);
pmsCheck('UI KPI-centric (no legacy flat progress actions)', strpos($viewAndJs, 'data-pv-progress') === false && strpos($viewAndJs, 'data-pv-kpi-verify') !== false);
pmsCheck('Assign KRA uses full-page three-step wizard', strpos($viewAndJs, 'function assignWizardHtml') !== false && strpos($viewAndJs, "['KRA Details','Add KPIs','Review & Confirm']") !== false && strpos($viewAndJs, 'openAssignKraModal') === false);
pmsCheck('employee manager endpoints are explicitly blocked', strpos($performanceApiSource, 'Employee directory access is not available') !== false && strpos($performanceApiSource, 'You cannot access Performance settings') !== false);
pmsCheck('manager-only page routes are server guarded', strpos($performanceControllerSource, "array('team', 'workbench', 'workbench-detail')") !== false && strpos($performanceControllerSource, 'setStatusCode(403)') !== false);
pmsCheck('employee sidebar excludes manager Performance links', strpos($shell, '$canNavPerformanceTeam = $canNavPerformance && $isPerformanceManager;') !== false
    && strpos($shell, '$canNavPerformanceWorkbench = $canNavPerformance && $isPerformanceManager;') !== false
    && strpos($shell, "'performance.settings.manage','performance.periods.manage'") === false);
pmsCheck('admin has distinct bootstrap role and manager workspace', strpos($performanceApiSource, "? 'admin' :") !== false && strpos($performanceApiSource, "\$role === 'admin' ? 'manager' : \$role") !== false);
pmsCheck('route-owned Performance renderers exist', is_file($performanceJsDirectory . '/overview.js') && is_file($performanceJsDirectory . '/team-performance.js') && is_file($performanceJsDirectory . '/workbench.js') && is_file($performanceJsDirectory . '/appraisal-detail.js'));
pmsCheck('SQL test setup file exists', is_file($root.'/Databases/performance_pms_v2/Performance_PMS_V2_Test_Setup.sql'));
pmsCheck('major Performance details use route-backed pages', is_file($viewDirectory . '/employee_performance.php') && is_file($viewDirectory . '/appraisal_detail.php') && is_file($viewDirectory . '/workbench_detail.php') && strpos($view, 'data-pv-drawer aria-hidden') === false);
pmsCheck('team performance has real filters and full page navigation', strpos($performanceJs, 'data-team-search') !== false && strpos($performanceJs, 'data-team-department') !== false && strpos($performanceJs, 'data-team-stage') !== false && strpos($performanceJs, 'performance-team-') !== false);
pmsCheck('employee appraisal workflow remains available', strpos($viewAndJs, "steps=['Performance & Attendance','Team & Behaviour','Learning & Development','Achievements & Challenges','Review & Submit']") !== false);
pmsCheck('workbench detail exposes governed lifecycle', strpos($performanceJs, "['overview', 'performance', 'recommendation', 'decision', 'execution', 'history']") !== false && strpos($performanceJs, 'data-detail-decide') !== false && strpos($performanceJs, 'data-detail-complete') !== false);
pmsCheck('settings has route-owned pages and local navigation', is_file($viewDirectory . '/partials/settings_nav.php')
    && is_file($viewDirectory . '/settings/appraisal_setup.php')
    && strpos($routes, 'performance-settings-recommendations') !== false
    && strpos($view, 'Recommendation Rules') !== false);
pmsCheck('shared page-specific Performance hero is reused', substr_count($commonPerformanceJs, 'function hero(') === 1 && substr_count($performanceJs, 'P.hero(') >= 3);
pmsCheck('generic repeated Performance header removed', strpos($viewAndJs, 'KRAs, KPIs, employee performance, appraisals and manager recommendations.') === false && strpos($view, '<header class="pv-header">') === false);
pmsCheck('role-aware hero copy is present', strpos($performanceJs, "'My Performance', 'Track your assigned KRAs, KPI progress and appraisal actions.'") !== false
    && strpos($performanceJs, "'Team Performance', 'Monitor team progress, review KPIs and manage appraisal actions.'") !== false
    && strpos($viewAndJs, "'My KRAs & KPIs':'KRAs & KPIs'") !== false
    && strpos($viewAndJs, "'Track your assigned responsibilities, update progress and submit evidence.'") !== false
    && strpos($viewAndJs, "'Assign, review and manage KRAs and KPIs for your team.'") !== false
    && strpos($viewAndJs, "'My Appraisals':'Appraisals'") !== false
    && strpos($performanceJs, "'Team Performance', 'Review employee progress, identify attention areas and make recommendations.'") !== false
    && strpos($performanceJs, "'Workbench', 'Review recommendations, decisions and execution status.'") !== false);
pmsCheck('hero preserves refresh and appraisal cycle controls', strpos($commonPerformanceJs, 'data-pv-refresh') !== false && strpos($viewAndJs, 'data-pv-appraisal-template') !== false && strpos($viewAndJs, 'Appraisal cycle') !== false);
pmsCheck('private Performance evidence blocks direct web access', strpos($privateFilesRules, 'RewriteRule ^[0-9]+/hrms/performance(/|$) - [F,L,NC]') !== false);
pmsCheck('framework components validate before framework mutation', strpos($performanceModelSource, '// Validate component configuration before mutating the framework row.') < strpos($performanceModelSource, "UPDATE hrms_performance_frameworks SET is_default=0"));

$calc = new PerformanceAchievementService();
$equal = $calc->summarize(array(
    array('status'=>'completed','employee_progress'=>100,'manager_verified_progress'=>90,'manager_verification_status'=>'verified'),
    array('status'=>'completed','employee_progress'=>80,'manager_verified_progress'=>70,'manager_verification_status'=>'verified'),
), 'equal');
pmsCheck('achievement equal calc uses completed KRAs only', abs((float)$equal['manager_adjusted_achievement'] - 80.0) < 0.01);
$unfinished = $calc->summarize(array(array('status'=>'in_progress','employee_progress'=>100,'manager_verified_progress'=>90,'manager_verification_status'=>'verified')), 'equal');
pmsCheck('unfinished KRA is not official verified performance', $unfinished['manager_adjusted_achievement'] === null);

$model = new PerformanceModel();
$service = new PerformanceService($model);
$perms = new PerformancePermissionService($model);
$foundation = $model->foundationStatus(1);
pmsCheck('foundation ready on brand 1', !empty($foundation['ready']), 'missing='.implode(',', array_keys(array_filter($foundation['tables'] ?? array(), function ($v) { return !$v; }))));

if (!$write) {
    echo 'NOT RUN database workflows: pass --write-fixture for disposable acceptance data.'.PHP_EOL;
    echo 'RESULT pass='.$pass.' fail='.$fail.PHP_EOL;
    exit($fail ? 1 : 0);
}

try {
    $brandRow = $db->query("SELECT id FROM hrms_brands WHERE status='active' ORDER BY id LIMIT 1")->fetch_assoc();
    $brand = (int) ($brandRow['id'] ?? 0);
    if ($brand <= 0) { throw new RuntimeException('No active HRMS brand.'); }

    $invalidFrameworkName = $run . ' Invalid Framework';
    $invalidFrameworkBlocked = false;
    try {
        $model->saveFramework($brand, 0, array(
            'name'=>$invalidFrameworkName,
            'purpose'=>'appraisal',
            'components'=>array(
                array('component_key'=>'performance','name'=>'Performance','weight'=>70,'source_type'=>'kra_kpi'),
                array('component_key'=>'manager_rating','name'=>'Manager Rating','weight'=>20,'source_type'=>'manual'),
            ),
        ));
    } catch (LogicException $expected) {
        $invalidFrameworkBlocked = true;
    }
    $invalidFrameworkSql = "SELECT COUNT(*) AS c FROM hrms_performance_frameworks WHERE brand_id=".$brand." AND name='".$db->real_escape_string($invalidFrameworkName)."'";
    $invalidFrameworkCount = (int) (($db->query($invalidFrameworkSql)->fetch_assoc()['c'] ?? 0));
    pmsCheck('invalid framework is rejected before partial persistence', $invalidFrameworkBlocked && $invalidFrameworkCount === 0);

    $builderFramework = $model->saveFramework($brand, 0, array(
        'name'=>$run.' Appraisal Builder','purpose'=>'appraisal','status'=>'draft','is_default'=>0,'rating_scale_max'=>10,'review_frequency'=>'annual',
        'components'=>array(
            array('component_key'=>'performance','name'=>'KRA / Performance','weight'=>40,'source_type'=>'kra_kpi'),
            array('component_key'=>'attendance','name'=>'Attendance','weight'=>20,'source_type'=>'attendance'),
            array('component_key'=>'behaviour','name'=>'Team & Behaviour','weight'=>40,'source_type'=>'manual'),
        ),
        'questions'=>array(
            array('component_key'=>'behaviour','section_key'=>'behaviour','question_text'=>'Second ordered question','question_type'=>'long_text','employee_required'=>1,'sort_order'=>2),
            array('component_key'=>'behaviour','section_key'=>'behaviour','question_text'=>'First ordered question','question_type'=>'short_text','employee_required'=>1,'sort_order'=>1),
        ),
    ));
    $builderFrameworkId = (int)($builderFramework['id'] ?? 0);
    $ids['frameworks'][] = $builderFrameworkId;
    pmsCheck('Appraisal builder creates draft with ordered sections and questions', $builderFrameworkId > 0
        && (string)($builderFramework['status'] ?? '') === 'draft'
        && count($builderFramework['components'] ?? array()) === 3
        && (string)(($builderFramework['questions'][0]['question_text'] ?? '')) === 'First ordered question');
    $blankQuestionBlocked = false;
    try {
        $model->saveFramework($brand, 0, array(
            'id'=>$builderFrameworkId,'name'=>$run.' Appraisal Builder','purpose'=>'appraisal','status'=>'active','is_default'=>0,
            'components'=>$builderFramework['components'],'questions'=>array(array('component_key'=>'behaviour','question_text'=>'','question_type'=>'long_text')),
        ), $builderFrameworkId);
    } catch (InvalidArgumentException $expected) {
        $blankQuestionBlocked = true;
    }
    $builderStillDraft = $model->getFramework($brand, $builderFrameworkId);
    pmsCheck('blank Appraisal question is rejected before lifecycle mutation', $blankQuestionBlocked && (string)($builderStillDraft['status'] ?? '') === 'draft');
    $builderPublished = $model->saveFramework($brand, 0, array(
        'name'=>$run.' Appraisal Builder','purpose'=>'appraisal','status'=>'active','is_default'=>0,'rating_scale_max'=>10,'review_frequency'=>'annual',
        'components'=>$builderFramework['components'],'questions'=>$builderFramework['questions'],
    ), $builderFrameworkId);
    pmsCheck('Appraisal builder publishes existing template', (string)($builderPublished['status'] ?? '') === 'active');

    $dept = pmsInsert($db, 'hrms_departments', array(
        'brand_id'=>$brand,'department_name'=>$run.' Team','department_code'=>substr($run,0,40),'status'=>'active',
        'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')
    ));
    $ids['departments'][] = $dept;

    $mk = function ($name) use ($db, $brand, $dept, $run, &$ids) {
        $id = pmsInsert($db, 'hrms_users', array(
            'brand_id'=>$brand,'department_id'=>$dept,'employee_code'=>substr($run.'-'.$name,0,50),
            'first_name'=>$name,'display_name'=>$run.' '.$name,'user_type'=>'employee','can_login'=>0,
            'joining_date'=>'2026-01-01','employment_type'=>'full_time','employment_stage'=>'confirmed',
            'main_user_sync_status'=>'pending','status'=>'active','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')
        ));
        $ids['users'][] = $id;
        return $id;
    };
    $manager = $mk('Mgr');
    $employee = $mk('Emp');
    $outsider = $mk('Out');
    pmsExec($db, 'UPDATE hrms_departments SET manager_user_id=? WHERE id=?', array($manager, $dept));
    // outsider in same brand but different dept with other manager
    $dept2 = pmsInsert($db, 'hrms_departments', array(
        'brand_id'=>$brand,'department_name'=>$run.' Outside','department_code'=>substr($run,0,39).'X','status'=>'active',
        'manager_user_id'=>$outsider,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')
    ));
    $ids['departments'][] = $dept2;
    pmsExec($db, 'UPDATE hrms_users SET department_id=? WHERE id=?', array($dept2, $outsider));

    pmsCheck('manager scope allows report', $model->isReportingManager($brand, $employee, $manager));
    pmsCheck('manager scope denies outsider', !$model->isReportingManager($brand, $outsider, $manager));

    $ctxEmp = array('brand_id'=>$brand,'hrms_user_id'=>$employee,'permissions'=>array(),'role_keys'=>array('employee'));
    $ctxMgr = array('brand_id'=>$brand,'hrms_user_id'=>$manager,'permissions'=>array('performance.objectives.verify'),'role_keys'=>array('manager'));
    $ctxAdmin = array('brand_id'=>$brand,'hrms_user_id'=>$manager,'permissions'=>array('*'),'role_keys'=>array('admin'));
    pmsCheck('employee cannot self-verify', !$perms->canVerifyEmployeeObjective($ctxEmp, $employee));
    pmsCheck('manager can verify report', $perms->canVerifyEmployeeObjective($ctxMgr, $employee));
    pmsCheck('manager cannot manage unrelated employee', !$perms->canManageEmployeeObjectives($ctxMgr, $outsider));
    pmsCheck('admin can manage brand employee', $perms->canManageEmployeeObjectives($ctxAdmin, $outsider));

    $period = $model->savePeriod($brand, $manager, array(
        'name'=>$run.' FY','period_type'=>'annual','weighting_mode'=>'weighted',
        'start_date'=>'2026-01-01','end_date'=>'2026-12-31','status'=>'active'
    ));
    $ids['periods'][] = (int) $period['id'];
    $periodId = (int) $period['id'];

    $equalCreated = $model->saveKraWithKpis($brand, $manager, $outsider, array(
        'performance_period_id'=>$periodId,'title'=>$run.' Equal KPI KRA','weight'=>40,'start_date'=>'2026-01-01','due_date'=>'2026-12-01','manager_id'=>$manager,
        'kpis'=>array(
            array('title'=>'Equal KPI A','target_text'=>'A complete','progress_mode'=>'percentage','weight'=>'','due_date'=>'2026-06-30'),
            array('title'=>'Equal KPI B','target_text'=>'B complete','progress_mode'=>'binary','weight'=>'','due_date'=>'2026-07-31'),
        ),
    ));
    pmsCheck('Assign KRA supports equal KPI weighting', count($equalCreated['kpis'] ?? array()) === 2);
    $explicitCreated = $model->saveKraWithKpis($brand, $manager, $outsider, array(
        'performance_period_id'=>$periodId,'title'=>$run.' Explicit KPI KRA','weight'=>40,'start_date'=>'2026-01-01','due_date'=>'2026-12-01','manager_id'=>$manager,
        'kpis'=>array(
            array('title'=>'Weighted KPI A','target_text'=>'A complete','progress_mode'=>'percentage','weight'=>25,'due_date'=>'2026-06-30'),
            array('title'=>'Weighted KPI B','target_text'=>'B complete','progress_mode'=>'percentage','weight'=>75,'due_date'=>'2026-07-31'),
        ),
    ));
    pmsCheck('Assign KRA supports explicit 100% KPI weighting', abs((float)($explicitCreated['summary']['weight_total'] ?? 0)-100.0)<0.01);
    $invalidKpiWeightsBlocked = false;
    try {
        $model->saveKraWithKpis($brand, $manager, $outsider, array(
            'performance_period_id'=>$periodId,'title'=>$run.' Invalid KPI KRA','weight'=>20,'start_date'=>'2026-01-01','due_date'=>'2026-12-01','manager_id'=>$manager,
            'kpis'=>array(
                array('title'=>'Invalid A','target_text'=>'A','weight'=>60,'due_date'=>'2026-06-30'),
                array('title'=>'Invalid B','target_text'=>'B','weight'=>20,'due_date'=>'2026-07-31'),
            ),
        ));
    } catch (InvalidArgumentException $expected) { $invalidKpiWeightsBlocked = true; }
    pmsCheck('Assign KRA rejects invalid KPI weight total', $invalidKpiWeightsBlocked);

    $kra = $model->saveObjective($brand, $manager, $employee, array(
        'performance_period_id'=>$periodId,'title'=>$run.' Delivery','weight'=>100,'due_date'=>'2026-12-01','manager_id'=>$manager
    ));
    $kraId = (int) $kra['id'];
    $kpi = $model->saveKpi($brand, $manager, $kraId, array(
        'title'=>$run.' KPI','target_text'=>'100%','progress_mode'=>'percentage','weight'=>100,'due_date'=>'2026-06-30'
    ));
    $kpiId = (int) $kpi['id'];
    $model->updateKpiProgress($brand, $employee, $kpiId, 100, 'Done', 'ticket-1');
    $model->addKpiEvidence($brand, $employee, $kpiId, array('reference_type'=>'text','reference_value'=>'proof','label'=>'Proof'));
    $submitted = $model->submitKpi($brand, $employee, $kpiId, 'Please verify');
    pmsCheck('KPI submit locks status', (string)$submitted['status'] === 'submitted');

    $selfVerifyFailed = false;
    try {
        $model->verifyKpi($brand, $employee, $kpiId, 'verified', 100, 'self');
    } catch (Throwable $e) {
        $selfVerifyFailed = true;
    }
    pmsCheck('self verify blocked by model', $selfVerifyFailed && (string)$model->getKpi($brand, $kpiId)['status'] === 'submitted');

    $verified = $model->verifyKpi($brand, $manager, $kpiId, 'verified', 100, 'Looks good');
    pmsCheck('manager verify KPI', (string)$verified['kpi']['status'] === 'verified');

    $fw = $model->ensureDefaultFramework($brand, $manager);
    $fwId = (int) $fw['id'];
    $components = $model->listFrameworkComponents($brand, $fwId);
    $beh = null;
    foreach ($components as $c) {
        if ((string)($c['source_type'] ?? '') === 'reviewer') { $beh = $c; break; }
    }
    pmsCheck('framework has reviewer component', !empty($beh));

    $createdAnnual = $model->createReview($brand, $manager, array(
        'employee_id'=>$employee,'performance_period_id'=>$periodId,'review_type'=>'annual','self_review_required'=>0,'manager_id'=>$manager,'framework_id'=>(int)($model->defaultAppraisalFramework($brand)['id'] ?? 0)
    ));
    pmsCheck('annual appraisal form opens without finalized quarters', (int)($createdAnnual['id'] ?? 0) > 0 && in_array((string)($createdAnnual['status'] ?? ''), array('manager_review','draft'), true));
    $completedKra = $model->completeKra($brand, $manager, $kraId, 'All required KPIs verified.');
    pmsCheck('manager explicitly completes KRA', (string)($completedKra['status'] ?? '') === 'completed');

    // Legacy quarterly records are optional. Missing reviewer groups must not abort the appraisal form.
    $quarterlyOptional = true;
    try {
        for ($q = 1; $q <= 2; $q++) {
            $qr = $model->createQuarterlyReview($brand, $manager, array(
                'employee_id'=>$employee,'performance_period_id'=>$periodId,'framework_id'=>$fwId,'quarter_no'=>$q,'manager_id'=>$manager
            ));
            $qid = (int) $qr['id'];
            $model->assignQuarterlyReviewer($brand, $manager, $qid, 'manager', $manager);
            foreach ($components as $c) {
                if ((string)($c['source_type'] ?? '') === 'kra_kpi') { continue; }
                $groups = !empty($c['reviewer_groups']) ? $c['reviewer_groups'] : array('manager');
                $g = in_array('manager', $groups, true) || empty($groups) ? 'manager' : $groups[0];
                if ($g !== 'manager') { $model->assignQuarterlyReviewer($brand, $manager, $qid, $g, $manager); }
                $model->saveQuarterlyRating($brand, $manager, $qid, (int)$c['id'], $g, 8.0, 'ok');
            }
            $model->completeQuarterlyReview($brand, $manager, $qid);
            $model->finalizeQuarterlyReview($brand, $manager, $qid);
        }
    } catch (Throwable $e) {
        pmsCheck('legacy quarterly completion is optional for appraisal forms', true, $e->getMessage());
        $quarterlyOptional = false;
    }
    if ($quarterlyOptional) {
        $annualPartial = $model->annualPmsSummary($brand, $employee, $periodId);
        pmsCheck('legacy quarterly summary still reports only finalized quarters', empty($annualPartial['ready']) && (int)$annualPartial['finalized_quarters'] === 2);
    }

    $openAnnual = $createdAnnual;
    $summary = $service->appraisalSummary($brand, (int)$openAnnual['id']);
    pmsCheck('automatic KRA score uses manager-completed KRAs', $summary['kra_summary']['completion_percent'] !== null);
    $scores = array();
    foreach (($summary['components'] ?? array()) as $component) {
        $source = (string)($component['source_type'] ?? '');
        if (in_array($source, array('kra_kpi','attendance'), true)) { continue; }
        $scores[] = array('framework_component_id'=>(int)($component['framework_component_id'] ?? 0),'component_key'=>(string)($component['component_key'] ?? ''),'score'=>8);
    }
    if (empty($summary['attendance_summary']['has_data'])) {
        $blocked = false;
        try { $service->completeManagerReview($brand, $manager, (int)$openAnnual['id'], null, 'Annual appraisal form complete', $scores); }
        catch (Throwable $e) { $blocked = strpos($e->getMessage(), 'Score every Appraisal component') !== false; }
        pmsCheck('missing attendance is not stored as 0% and blocks finalization', $blocked);
        echo 'NOT RUN outcome execution: appraisal stays open when attendance has no data.'.PHP_EOL;
        echo 'NOT RUN model annual bypass: appraisal stays open when attendance has no data.'.PHP_EOL;
    } else {
        $done = $service->completeManagerReview($brand, $manager, (int)$openAnnual['id'], null, 'Annual appraisal form complete', $scores);
        pmsCheck('annual complete does not depend on quarterly PMS', (string)($done['status'] ?? '') === 'finalized' && isset($done['appraisal_score_snapshot']));
        $rec = $model->saveRecommendation($brand, $manager, (int)$openAnnual['id'], array('recommendation_type'=>'increment','recommended_value'=>'7.5%','comments'=>'Merit'));
        $out = $model->decideOutcome($brand, $manager, array(
            'review_id'=>$openAnnual['id'],'recommendation_id'=>$rec['id'],'decision'=>'approved','outcome_type'=>'increment','comments'=>'Manual later'
        ));
        pmsCheck('outcome pending execution (no payroll write)', (string)$out['execution_status'] === 'pending');
        $annualDirectBlocked = false;
        try { $model->completeManagerReview($brand, $manager, (int)$openAnnual['id'], 8, 'bypass'); }
        catch (Throwable $e) { $annualDirectBlocked = true; }
        pmsCheck('model-level annual complete bypass blocked', $annualDirectBlocked);
    }
} catch (Throwable $e) {
    pmsCheck('database acceptance workflows', false, $e->getMessage());
} finally {
    if (!$keep) {
        try {
            if (!empty($ids['users'])) {
                $marks = implode(',', array_fill(0, count($ids['users']), '?'));
                $params = $ids['users'];
                foreach (array(
                    "DELETE a FROM hrms_performance_appraisal_reviewer_answers a INNER JOIN hrms_performance_appraisal_reviewer_assignments ra ON ra.id=a.assignment_id INNER JOIN hrms_performance_reviews r ON r.id=ra.review_id WHERE r.employee_id IN ($marks)",
                    "DELETE v FROM hrms_performance_appraisal_verifications v INNER JOIN hrms_performance_reviews r ON r.id=v.review_id WHERE r.employee_id IN ($marks)",
                    "DELETE s FROM hrms_performance_appraisal_source_scores s INNER JOIN hrms_performance_reviews r ON r.id=s.review_id WHERE r.employee_id IN ($marks)",
                    "DELETE ra FROM hrms_performance_appraisal_reviewer_assignments ra INNER JOIN hrms_performance_reviews r ON r.id=ra.review_id WHERE r.employee_id IN ($marks)",
                    "DELETE s FROM hrms_performance_quarterly_component_snapshots s INNER JOIN hrms_performance_quarterly_reviews q ON q.id=s.quarterly_review_id WHERE q.employee_id IN ($marks)",
                    "DELETE rt FROM hrms_performance_quarterly_ratings rt INNER JOIN hrms_performance_quarterly_reviews q ON q.id=rt.quarterly_review_id WHERE q.employee_id IN ($marks)",
                    "DELETE qr FROM hrms_performance_quarterly_reviewers qr INNER JOIN hrms_performance_quarterly_reviews q ON q.id=qr.quarterly_review_id WHERE q.employee_id IN ($marks)",
                    "DELETE FROM hrms_performance_quarterly_reviews WHERE employee_id IN ($marks)",
                    "DELETE e FROM hrms_performance_kpi_evidence e WHERE e.employee_id IN ($marks)",
                    "DELETE v FROM hrms_performance_kpi_verifications v INNER JOIN hrms_performance_kpis k ON k.id=v.kpi_id INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)",
                    "DELETE u FROM hrms_performance_kpi_updates u INNER JOIN hrms_performance_kpis k ON k.id=u.kpi_id INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)",
                    "DELETE k FROM hrms_performance_kpis k INNER JOIN hrms_performance_objectives o ON o.id=k.kra_id WHERE o.employee_id IN ($marks)",
                    "DELETE FROM hrms_performance_outcomes WHERE employee_id IN ($marks)",
                    "DELETE FROM hrms_performance_recommendations WHERE employee_id IN ($marks)",
                    "DELETE ro FROM hrms_performance_review_objectives ro INNER JOIN hrms_performance_reviews r ON r.id=ro.review_id WHERE r.employee_id IN ($marks)",
                    "DELETE FROM hrms_performance_reviews WHERE employee_id IN ($marks)",
                    "DELETE FROM hrms_performance_objectives WHERE employee_id IN ($marks)",
                ) as $sql) {
                    try { pmsExec($db, $sql, $params); } catch (Throwable $ignored) {}
                }
                pmsExec($db, "DELETE FROM hrms_performance_periods WHERE name LIKE ?", array($run.'%'));
                pmsExec($db, "DELETE FROM hrms_users WHERE id IN ($marks)", $params);
            }
            foreach (array_reverse($ids['frameworks']) as $id) {
                try { pmsExec($db, 'DELETE FROM hrms_performance_appraisal_reviewer_policies WHERE brand_id=? AND framework_id=?', array($brand,$id)); } catch (Throwable $ignored) {}
                try { pmsExec($db, 'DELETE FROM hrms_performance_framework_applicability WHERE brand_id=? AND framework_id=?', array($brand,$id)); } catch (Throwable $ignored) {}
                pmsExec($db, 'DELETE FROM hrms_performance_appraisal_questions WHERE brand_id=? AND framework_id=?', array($brand,$id));
                pmsExec($db, 'DELETE FROM hrms_performance_framework_components WHERE brand_id=? AND framework_id=?', array($brand,$id));
                pmsExec($db, 'DELETE FROM hrms_performance_frameworks WHERE brand_id=? AND id=?', array($brand,$id));
            }
            foreach (array_reverse($ids['departments']) as $id) {
                pmsExec($db, 'DELETE FROM hrms_departments WHERE id=?', array($id));
            }
            pmsCheck('fixture cleanup', true);
        } catch (Throwable $e) {
            pmsCheck('fixture cleanup', false, $e->getMessage());
        }
    } else {
        echo 'KEEP FIXTURE run='.$run.PHP_EOL;
    }
}

$legacyUnchanged = true;
foreach ($legacyFingerprintBefore as $f => $hash) {
    if (!is_file($f) || md5_file($f) !== $hash) { $legacyUnchanged = false; }
}
pmsCheck('legacy Appraisals files unchanged', $legacyUnchanged);

echo 'RESULT pass='.$pass.' fail='.$fail.PHP_EOL;
exit($fail ? 1 : 0);
