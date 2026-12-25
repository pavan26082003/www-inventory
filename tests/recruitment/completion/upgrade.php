<?php
/** Explicit local-only runner for the reviewed additive SQL. No production transport. */
$root=dirname(__DIR__,3);define('FCPATH',$root.DIRECTORY_SEPARATOR);chdir($root);
require $root.'/app/Config/Paths.php';$paths=new Config\Paths();require rtrim($paths->systemDirectory,'\\/ ').'/bootstrap.php';
if(!in_array('--apply-local',$argv,true)){fwrite(STDERR,"Review app/Databases/hrms_recruitment_v2_upgrade.sql; use --apply-local to apply locally.\n");exit(2);}
$db=Config\HRMS_Database::connect();
$identity=$db->query('SELECT DATABASE() db')->fetch_assoc();
if($identity['db']!=='hrms_db'||!preg_match('/localhost|127\.0\.0\.1|Localhost/i',$db->host_info)){throw new RuntimeException('This runner is restricted to local hrms_db.');}
$tables=array('hrms_rec_v2_hiring_requests','hrms_rec_v2_jobs','hrms_rec_v2_applications');$before=array();
foreach($tables as $table){$before[$table]=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0];}
$path=$root.'/app/Databases/hrms_recruitment_v2_upgrade.sql';$sql=preg_replace('/^\s*--.*$/m','',file_get_contents($path));
foreach(preg_split('/;\s*(?:\r?\n|$)/',$sql) as $statement){if(trim($statement)===''){continue;}$result=$db->query($statement);if(!$result){throw new RuntimeException($db->error);}if($result instanceof mysqli_result){$result->free();}}
$after=array();foreach($tables as $table){$after[$table]=(int)$db->query('SELECT COUNT(*) FROM '.$table)->fetch_row()[0];}
if($before!==$after){throw new RuntimeException('Upgrade row-count invariant failed.');}
$report=array('at'=>date('c'),'sql_sha256'=>hash_file('sha256',$path),'before_counts'=>$before,'after_counts'=>$after,'status'=>(new App\Models\HRMS\RecruitmentV2\RecruitmentV2Model())->schemaStatus());
file_put_contents($root.'/writable/recruitment-completion/upgrade-result.json',json_encode($report,JSON_PRETTY_PRINT));
echo json_encode($report,JSON_PRETTY_PRINT).PHP_EOL;
