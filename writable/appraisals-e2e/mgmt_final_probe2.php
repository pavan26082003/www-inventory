<?php
$root='c:/Program Files/Ampps/www'; chdir($root); $_SERVER['HTTP_HOST']='localhost';
spl_autoload_register(function($class)use($root){foreach(['Config\\'=>"$root/app/Config/",'App\\'=>"$root/app/"] as $p=>$b){$l=strlen($p);if(strncmp($p,$class,$l)!==0)continue;$f=$b.str_replace('\\','/',substr($class,$l)).'.php';if(is_file($f)){require_once $f;return;}}});
$model=new App\Models\HRMS\Appraisals\AppraisalWorkflowModel();
$admin=['permissions'=>['*'],'role_keys'=>['admin'],'role_key'=>'admin','user_type'=>'brand_admin'];
$d=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
echo "keys=".implode(',',array_keys($d)).PHP_EOL;
$s=$d['selected_assignment']??null;
echo "selected_type=".gettype($s)." empty=".json_encode(empty($s)).PHP_EOL;
if (is_array($s)) echo "sel_keys=".implode(',',array_keys($s)).PHP_EOL;
echo "row_count=".count($d['rows']??[]).PHP_EOL;
if (!empty($d['rows'][0])) {
  $r=$d['rows'][0];
  echo json_encode(['next'=>$r['next_step_key']??null,'status'=>$r['next_status']??null,'mgmt'=>$r['management_approval_status']??null,'assign'=>$r['assignment_status']??null], JSON_PRETTY_PRINT), PHP_EOL;
}
$m=new mysqli('127.0.0.1','root','mysql','hrms_db');
$st=$m->query("SELECT id,step_key,status FROM hrms_appraisal_approval_steps WHERE assignment_id=146 AND step_key='management' ORDER BY id DESC LIMIT 1")->fetch_assoc();
$as=$m->query("SELECT id,status FROM hrms_appraisal_assignments WHERE id=146")->fetch_assoc();
echo "db_assign=".json_encode($as)." db_mgmt=".json_encode($st).PHP_EOL;
