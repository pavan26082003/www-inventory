<?php
$root='c:/Program Files/Ampps/www'; chdir($root); $_SERVER['HTTP_HOST']='localhost';
spl_autoload_register(function($class)use($root){foreach(['Config\\'=>"$root/app/Config/",'App\\'=>"$root/app/"] as $p=>$b){$l=strlen($p);if(strncmp($p,$class,$l)!==0)continue;$f=$b.str_replace('\\','/',substr($class,$l)).'.php';if(is_file($f)){require_once $f;return;}}});
$model=new App\Models\HRMS\Appraisals\AppraisalWorkflowModel();
$admin=['permissions'=>['*'],'role_keys'=>['admin'],'role_key'=>'admin','user_type'=>'brand_admin'];
$d=$model->getApprovalDeskPageData(1,1,['assignment_id'=>146],$admin);
$s=$d['selected_assignment'];
echo json_encode([
  'can_manage_management'=>$d['can_manage_management'],
  'next_step_key'=>$s['next_step_key']??null,
  'next_status'=>$s['next_status']??null,
  'management_approval_status'=>$s['management_approval_status']??null,
  'assignment_status'=>$s['assignment_status']??null,
], JSON_PRETTY_PRINT), PHP_EOL;
