<?php
/**
 * Read-only Recruitment residue/orphan audit. Optionally writes the requested
 * TEST_RECORD_AUDIT.csv; it never deletes database rows or files.
 * PHP 7.4 compatible.
 */

$root=dirname(__DIR__,3);if(!defined('FCPATH')){define('FCPATH',$root.DIRECTORY_SEPARATOR);}chdir(FCPATH);
require_once FCPATH.'app/Config/Paths.php';$paths=new Config\Paths();require rtrim($paths->systemDirectory,'\\/ ').DIRECTORY_SEPARATOR.'bootstrap.php';

use Config\HRMS_Database;

function rra_query(mysqli $db,string $sql,array $params=array()): array{
    $stmt=$db->prepare($sql);if(!$stmt){throw new RuntimeException($db->error);}
    if($params){$values=array_values($params);$types='';foreach($values as $v){$types.=is_int($v)?'i':'s';}$bind=array($types);foreach($values as $i=>$v){$bind[]=&$values[$i];}call_user_func_array(array($stmt,'bind_param'),$bind);}
    if(!$stmt->execute()){$message=$stmt->error;$stmt->close();throw new RuntimeException($message);}
    $result=$stmt->get_result();$rows=$result?$result->fetch_all(MYSQLI_ASSOC):array();$stmt->close();return $rows;
}
function rra_ident(string $value): string{if(!preg_match('/^[A-Za-z0-9_]+$/',$value)){throw new InvalidArgumentException('Unsafe identifier.');}return '`'.$value.'`';}
function rra_option(array $argv,string $prefix): string{foreach($argv as $arg){if(strpos($arg,$prefix.'=')===0){return substr($arg,strlen($prefix)+1);}}return '';}
function rra_exported_ids(string $sql): array{
    $ids=array();$offset=0;
    while(($valuesAt=stripos($sql,' VALUES ',$offset))!==false){$i=$valuesAt+8;$length=strlen($sql);$inString=false;$escaped=false;$depth=0;$token='';$capturing=false;
        for(;$i<$length;$i++){$ch=$sql[$i];
            if($inString){if($escaped){$escaped=false;continue;}if($ch==='\\'){$escaped=true;continue;}if($ch==="'"){$inString=false;}continue;}
            if($ch==="'"){$inString=true;continue;}
            if($ch==='('&&$depth===0){$depth=1;$token='';$capturing=true;continue;}
            if($capturing&&$depth===1&&$ch===','){$value=trim($token," \t\r\n'`");if($value!==''&&strtoupper($value)!=='NULL'){$ids[]=$value;}$capturing=false;continue;}
            if($capturing){$token.=$ch;}
            if($ch==='('){$depth++;}elseif($ch===')'){$depth--;}
            if($depth===0&&$ch===';'){$offset=$i+1;break;}
        }
        if($i>=$length){break;}
    }
    return array_values(array_unique($ids));
}
function rra_add(array &$audit,string $database,string $table,string $pk,string $brand,string $identifier,string $parent,string $dependencies,string $evidence,string $action,string $approved): void{
    $audit[]=array('database'=>$database,'table'=>$table,'primary_key'=>$pk,'brand_id'=>$brand,'identifier'=>$identifier,'parent_record'=>$parent,'dependency_count'=>$dependencies,'fixture_evidence'=>$evidence,'recommended_action'=>$action,'approved_for_delete'=>$approved);
}

$db=HRMS_Database::connect();$audit=array();$summary=array('exact_indicator_matches'=>0,'demo_indicator_matches'=>0,'orphans'=>0,'removed_export_rows'=>0);
$backupSpec=rra_option($argv,'--removed-backups');if($backupSpec===''){$backupSpec=rra_option($argv,'--removed-backup');}
foreach(array_filter(array_map('trim',explode(';',$backupSpec))) as $backup){
    if(!is_dir($backup)){continue;}
    foreach(glob(rtrim($backup,'\\/').'/*.sql')?:array() as $file){$base=basename($file,'.sql');$parts=explode('__',$base,2);if(count($parts)!==2){continue;}$sql=(string)file_get_contents($file);$runEvidence=strpos($backup,'orphan-cleanup')!==false?'confirmed orphan E2E export':'confirmed fixture run';foreach(rra_exported_ids($sql) as $id){rra_add($audit,$parts[0],$parts[1],$id,$parts[0]==='hrms_db'?'1':'','RECRUIT-E2E-',$runEvidence,'0','Exact row exported before guarded cleanup; SHA-256 is in the adjacent manifest.','DELETE (completed)','yes');$summary['removed_export_rows']++;}}
}

$tables=array_map(function($row){return(string)$row['TABLE_NAME'];},rra_query($db,"SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='hrms_db' AND (TABLE_NAME LIKE 'hrms_recruitment_%' OR TABLE_NAME LIKE 'hrms_talent_%' OR TABLE_NAME LIKE 'hrms_onboarding_%' OR TABLE_NAME='hrms_hiring_requests' OR TABLE_NAME IN ('hrms_users','hrms_user_roles','hrms_audit_logs')) ORDER BY TABLE_NAME"));
$exact=array('RECRUIT-E2E-','onboarding-e2e-','offer-e2e-','interview-e2e-');
$demo=array('TM Demo','talentdemo.test','talent-demo','demo.local','PROBE','FoundVal');
foreach($tables as $table){
    $columns=rra_query($db,"SELECT COLUMN_NAME,DATA_TYPE,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME=? ORDER BY ORDINAL_POSITION",array($table));
    $pk='';$hasBrand=false;$text=array();$parents=array();
    foreach($columns as $column){$name=(string)$column['COLUMN_NAME'];if($pk===''&&(string)$column['COLUMN_KEY']==='PRI'){$pk=$name;}if($name==='brand_id'){$hasBrand=true;}if(in_array((string)$column['DATA_TYPE'],array('char','varchar','text','tinytext','mediumtext','longtext','json','enum','set'),true)){$text[]=$name;}if(in_array($name,array('candidate_id','application_id','job_id','interview_id','offer_id','onboarding_id','user_id','entity_id'),true)){$parents[]=$name;}}
    if($pk===''||empty($text)){continue;}
    foreach(array(array($exact,'exact'),array($demo,'demo')) as $group){foreach($group[0] as $indicator){$where=array();$params=array();foreach($text as $column){$where[]=rra_ident($column).' LIKE ?';$params[]='%'.$indicator.'%';}$select=array(rra_ident($pk).' AS audit_pk',$hasBrand?'brand_id AS audit_brand':'NULL AS audit_brand');foreach($parents as $parent){$select[]=rra_ident($parent).' AS '.rra_ident('parent_'.$parent);}$rows=rra_query($db,'SELECT '.implode(',',$select).' FROM '.rra_ident($table).' WHERE '.implode(' OR ',$where).' LIMIT 500',$params);foreach($rows as $row){$parentBits=array();foreach($parents as $parent){if(isset($row['parent_'.$parent])&&$row['parent_'.$parent]!==null){$parentBits[]=$parent.':'.$row['parent_'.$parent];}}$isExact=$group[1]==='exact';rra_add($audit,'hrms_db',$table,(string)$row['audit_pk'],(string)($row['audit_brand']??''),$indicator,implode('|',$parentBits),'not deleted',($isExact?'Exact disposable-run indicator':'Generic demo indicator').' matched active text columns.',$isExact?'DELETE after dependency review':'MANUAL REVIEW',$isExact?'pending':'no');$summary[$isExact?'exact_indicator_matches':'demo_indicator_matches']++;}}}
}

$orphanChecks=array(
    array('hrms_recruitment_interviews','i','i.id','i.brand_id','application_id','LEFT JOIN hrms_recruitment_applications p ON p.id=i.application_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_recruitment_interview_panelists','i','i.id','i.brand_id','interview_id','LEFT JOIN hrms_recruitment_interviews p ON p.id=i.interview_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_recruitment_interview_scorecards','i','i.id','i.brand_id','interview_id','LEFT JOIN hrms_recruitment_interviews p ON p.id=i.interview_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_recruitment_offers','i','i.id','i.brand_id','application_id','LEFT JOIN hrms_recruitment_applications p ON p.id=i.application_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_recruitment_handoffs','i','i.id','i.brand_id','application_id','LEFT JOIN hrms_recruitment_applications p ON p.id=i.application_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_onboarding_records','i','i.id','i.brand_id','application_id','LEFT JOIN hrms_recruitment_applications p ON p.id=i.application_id AND p.brand_id=i.brand_id','p.id IS NULL'),
    array('hrms_recruitment_communication_attempts','i','i.id','i.brand_id','outbox_id','LEFT JOIN hrms_recruitment_communication_outbox p ON p.id=i.outbox_id AND p.brand_id=i.brand_id','p.id IS NULL')
);
foreach($orphanChecks as $check){$rows=rra_query($db,'SELECT '.$check[2].' audit_pk,'.$check[3].' audit_brand,i.'.$check[4].' parent_id FROM '.$check[0].' '.$check[1].' '.$check[5].' WHERE '.$check[6]);foreach($rows as $row){rra_add($audit,'hrms_db',$check[0],(string)$row['audit_pk'],(string)$row['audit_brand'],'orphan',$check[4].':'.$row['parent_id'],'0','Parent row is absent.','MANUAL REVIEW','no');$summary['orphans']++;}}
$timelineParents=array('candidate'=>'hrms_recruitment_candidates','application'=>'hrms_recruitment_applications','job'=>'hrms_recruitment_jobs','onboarding'=>'hrms_onboarding_records','hiring_request'=>'hrms_hiring_requests');
foreach($timelineParents as $entityType=>$parentTable){$rows=rra_query($db,"SELECT t.id audit_pk,t.brand_id audit_brand,t.entity_id parent_id FROM hrms_talent_activity_timeline t LEFT JOIN ".rra_ident($parentTable)." p ON p.id=t.entity_id AND p.brand_id=t.brand_id WHERE t.entity_type=? AND p.id IS NULL",array($entityType));foreach($rows as $row){rra_add($audit,'hrms_db','hrms_talent_activity_timeline',(string)$row['audit_pk'],(string)$row['audit_brand'],'orphan',$entityType.':'.$row['parent_id'],'0','Timeline parent row is absent; retained unless independently proven disposable.','MANUAL REVIEW','no');$summary['orphans']++;}}

$csv=rra_option($argv,'--csv');if($csv!==''){$dir=dirname($csv);if(!is_dir($dir)){throw new RuntimeException('CSV directory does not exist: '.$dir);}$handle=fopen($csv,'wb');if(!$handle){throw new RuntimeException('Cannot open CSV.');}$headers=array('database','table','primary_key','brand_id','identifier','parent_record','dependency_count','fixture_evidence','recommended_action','approved_for_delete');fputcsv($handle,$headers);foreach($audit as $row){fputcsv($handle,array_values($row));}fclose($handle);}
echo json_encode(array('summary'=>$summary,'csv'=>$csv,'rows'=>count($audit)),JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
