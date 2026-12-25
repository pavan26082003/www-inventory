<?php
/** Local disposable-fixture regression. No external transport or identity writes. */
$root=dirname(__DIR__,3);define('FCPATH',$root.DIRECTORY_SEPARATOR);chdir($root);
require $root.'/app/Config/Paths.php';$paths=new Config\Paths();require rtrim($paths->systemDirectory,'\\/ ').'/bootstrap.php';
use App\Models\HRMS\RecruitmentV2\RecruitmentV2Model;
if(!in_array('--fixtures',$argv,true)){fwrite(STDERR,"Use --fixtures to authorize disposable local fixture writes.\n");exit(2);}
$db=Config\HRMS_Database::connect();
if($db->query('SELECT DATABASE()')->fetch_row()[0]!=='hrms_db'){throw new RuntimeException('Only the configured local hrms_db is allowed.');}
$prefix='REC-COMP-'.date('YmdHis').'-'.bin2hex(random_bytes(3));$now=date('Y-m-d H:i:s');$brands=array();$results=array();$model=new RecruitmentV2Model();
$tables=array_keys(json_decode(file_get_contents($root.'/writable/recruitment-completion/baseline.json'),true)['tables']);
$workforceTables=array('hrms_employee_position_assignments','hrms_position_seats','hrms_positions','hrms_org_units');
$tables=array_merge($tables,$workforceTables,array('hrms_users','hrms_brands'));$before=array();foreach($tables as $t){$before[$t]=(int)$db->query('SELECT COUNT(*) FROM `'.$t.'`')->fetch_row()[0];}
function recInsert($db,$table,$values){$keys=array_keys($values);$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$keys).'`) VALUES ('.implode(',',array_fill(0,count($keys),'?')).')';$s=$db->prepare($sql);if(!$s){throw new RuntimeException($db->error);} $data=array_values($values);$bind=array(str_repeat('s',count($data)));foreach($data as $k=>$v){$bind[]=&$data[$k];}call_user_func_array(array($s,'bind_param'),$bind);if(!$s->execute()){throw new RuntimeException($s->error);}$id=(int)$s->insert_id;$s->close();return $id;}
function recTest($name,$fn,$denied=false){global $results;try{$value=$fn();if($denied){throw new LogicException('Invalid operation was accepted.');}if($value===false){throw new LogicException('Assertion failed.');}$results[$name]='PASS';}catch(InvalidArgumentException $e){$results[$name]=$denied?'PASS':'FAIL: '.$e->getMessage();}catch(Throwable $e){$results[$name]='FAIL: '.$e->getMessage();}echo $name.': '.$results[$name].PHP_EOL;}
try{
    foreach(array('A','B') as $suffix){$brands[]=recInsert($db,'hrms_brands',array('brand_name'=>$prefix.' '.$suffix,'brand_code'=>$prefix.$suffix));}
    $brand=$brands[0];$other=$brands[1];
    $actor=recInsert($db,'hrms_users',array('brand_id'=>$brand,'first_name'=>'Fixture','display_name'=>$prefix.' Recruiter','work_email'=>strtolower($prefix).'@example.test','can_login'=>0));
    $outsider=recInsert($db,'hrms_users',array('brand_id'=>$other,'first_name'=>'Decoy','display_name'=>$prefix.' Decoy','work_email'=>strtolower($prefix).'-decoy@example.test','can_login'=>0));
    $org=recInsert($db,'hrms_org_units',array('brand_id'=>$brand,'code'=>$prefix,'name'=>$prefix));
    $position=recInsert($db,'hrms_positions',array('brand_id'=>$brand,'org_unit_id'=>$org,'position_code'=>$prefix,'position_name'=>'Fixture analyst','approved_headcount'=>2));
    $seat=recInsert($db,'hrms_position_seats',array('brand_id'=>$brand,'position_id'=>$position,'seat_code'=>$prefix.'-A'));
    $frozen=recInsert($db,'hrms_position_seats',array('brand_id'=>$brand,'position_id'=>$position,'seat_code'=>$prefix.'-B','control_status'=>'frozen'));
    recTest('Cross-brand position rejected',function()use($model,$other,$outsider,$position){$model->createHiringRequest($other,$outsider,array('title'=>'Decoy','position_id'=>$position));},true);
    recTest('Direct job without hiring approval rejected',function()use($model,$brand,$actor){$model->createJob($brand,$actor,array('title'=>'Bypass'));},true);
    $draft=$model->createHiringRequest($brand,$actor,array('title'=>'Fixture need'));
    $requestId=(int)$draft['id'];
    recTest('Incomplete hiring request cannot submit',function()use($model,$brand,$actor,$requestId){$model->updateHiringStatus($brand,$requestId,'submit',$actor);},true);
    $need=array('position_id'=>$position,'vacancies'=>2,'reason'=>'Synthetic fixture hiring','required_by'=>'2030-01-01','hiring_manager_user_id'=>$actor);
    $model->updateHiringRequest($brand,$requestId,$actor,$need);
    $model->updateHiringStatus($brand,$requestId,'submit',$actor);
    recTest('Frozen seats do not create hiring capacity',function()use($model,$brand,$actor,$requestId){$model->updateHiringStatus($brand,$requestId,'approve',$actor);},true);
    recTest('Return requires a reason',function()use($model,$brand,$actor,$requestId){$model->updateHiringStatus($brand,$requestId,'return',$actor);},true);
    $model->updateHiringStatus($brand,$requestId,'return',$actor,'Reduce to one existing vacant seat.');
    $model->updateHiringRequest($brand,$requestId,$actor,array('vacancies'=>1));
    $model->updateHiringStatus($brand,$requestId,'submit',$actor);
    $approved=$model->updateHiringStatus($brand,$requestId,'approve',$actor);
    recTest('Hiring draft return edit submit approve',function()use($approved){return $approved['status']==='approved'&&$approved['workforce']['authority']==='positions';});
    $second=$model->createHiringRequest($brand,$actor,array_merge($need,array('title'=>'Competing fixture need','vacancies'=>1)));
    $model->updateHiringStatus($brand,(int)$second['id'],'submit',$actor);
    recTest('Approved hiring consumes available capacity',function()use($model,$brand,$actor,$second){$model->updateHiringStatus($brand,(int)$second['id'],'approve',$actor);},true);
    recTest('Job cannot increase approved openings',function()use($model,$brand,$actor,$requestId){$model->createJob($brand,$actor,array('hiring_request_id'=>$requestId,'vacancies'=>99));},true);
    $prepared=$model->createJob($brand,$actor,array('hiring_request_id'=>$requestId));$job=(int)$prepared['id'];
    recTest('Preparing a job does not publish it',function()use($prepared,$model,$brand){return $prepared['status']==='draft'&&$model->publicJobs($brand)===array();});
    recTest('Duplicate request conversion denied',function()use($model,$brand,$actor,$requestId){$model->createJob($brand,$actor,array('hiring_request_id'=>$requestId));},true);
    recTest('Incomplete job cannot publish',function()use($model,$brand,$actor,$job){$model->updateJobStatus($brand,$job,'publish',$actor);},true);
    $model->updateJobDraft($brand,$job,$actor,array('recruiter_user_id'=>$actor,'hiring_manager_user_id'=>$actor,'summary'=>'Synthetic role','responsibilities'=>'Synthetic duties','requirements'=>'Synthetic skills','location_text'=>'Fixture location','target_hire_date'=>'2030-01-02','publish_internal'=>1,'publish_public'=>0,'publish_referrals'=>0));
    $model->updateJobStatus($brand,$job,'publish',$actor);
    recTest('Internal-only job excluded from public channel',function()use($model,$brand){return $model->publicJobs($brand)===array()&&count($model->publicJobs($brand,true))===1;});
    $model->updateJobStatus($brand,$job,'pause',$actor);
    $model->updateJobDraft($brand,$job,$actor,array('publish_public'=>1,'publish_referrals'=>1));
    $model->updateJobStatus($brand,$job,'reopen',$actor);
    recTest('Prepared role can be published and reopened',function()use($model,$brand,$job){return (int)$model->publicJobs($brand)[0]['id']===$job;});
    $kit=$model->saveAssessment($brand,array('name'=>$prefix,'questions'=>array(array('label'=>'Role skills'))));
    $app=$model->createApplication($brand,$actor,array('job_id'=>$job,'full_name'=>'Fixture Candidate','email'=>strtolower($prefix).'-candidate@example.test','mobile'=>'919876543210'));
    $id=(int)$app['id'];
    recTest('Candidate identity separated from application',function()use($app){return (int)$app['candidate_id']>0&&$app['stage_key']==='new';});
    recTest('Employee Master work_email lookup',function()use($model,$brand,$actor){$rows=$model->lookups($brand)['users'];return count($rows)===1&&(int)$rows[0]['id']===$actor;});
    recTest('Cross-brand application hidden',function()use($model,$other,$id){return $model->applicationDetail($other,$id)===array();});
    recTest('Duplicate application rejected',function()use($model,$brand,$actor,$job,$prefix){$model->createApplication($brand,$actor,array('job_id'=>$job,'full_name'=>'Fixture','email'=>strtolower($prefix).'-candidate@example.test'));},true);
    recTest('Invalid email rejected',function()use($model,$brand,$actor,$job){$model->createApplication($brand,$actor,array('job_id'=>$job,'full_name'=>'Invalid Fixture','email'=>'not-an-email'));},true);
    recTest('No manual offer bypass',function()use($model,$brand,$actor,$id){$model->moveApplication($brand,$id,'offer',$actor);},true);
    $model->saveApplicationReview($brand,$id,$actor,array('score'=>4,'recommendation'=>'yes','summary'=>'Synthetic screening'));
    recTest('Cross-brand panel rejected',function()use($model,$brand,$id,$actor,$outsider){$model->scheduleInterview($brand,$id,$actor,array('round_name'=>'Decoy','scheduled_start'=>'2030-01-01 10:00:00','panel_user_ids'=>array($outsider)));},true);
    $detail=$model->scheduleInterview($brand,$id,$actor,array('round_name'=>'Fixture interview','scheduled_start'=>'2030-01-02 10:00:00','scheduled_end'=>'2030-01-02 11:00:00','timezone'=>'Asia/Kolkata','mode'=>'online','meeting_link'=>'https://example.test/interview','panel_user_ids'=>array($actor),'assessment_id'=>$kit['id']));
    $interview=(int)$detail['interviews'][0]['id'];
    recTest('Pending scorecards block decision',function()use($model,$brand,$id,$actor){$model->advanceToDecision($brand,$id,$actor);},true);
    recTest('Unassigned interviewer denied',function()use($model,$brand,$interview,$outsider){$model->submitScorecard($brand,$interview,$outsider,array('score'=>4));},true);
    recTest('Required kit criteria enforced',function()use($model,$brand,$interview,$actor){$model->submitScorecard($brand,$interview,$actor,array('score'=>4,'recommendation'=>'hire'));},true);
    $model->submitScorecard($brand,$interview,$actor,array('score'=>4,'recommendation'=>'hire','criteria'=>array('Role skills'=>4)));
    recTest('Submitted scorecard immutable',function()use($model,$brand,$interview,$actor){$model->submitScorecard($brand,$interview,$actor,array('score'=>1,'recommendation'=>'no_hire','criteria'=>array('Role skills'=>1)));},true);
    // Discard any deliberately inserted decoy panel before checking the happy path.
    $db->query('DELETE p FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id WHERE p.brand_id='.(int)$brand.' AND p.user_id='.(int)$outsider);
    $db->query("UPDATE hrms_rec_v2_interviews SET status='cancelled' WHERE brand_id=".(int)$brand." AND round_name='Decoy'");
    $model->advanceToDecision($brand,$id,$actor);$model->recordDecision($brand,$id,$actor,array('decision'=>'selected','note'=>'Synthetic decision'));
    recTest('Selection unlocks offer',function()use($model,$brand,$id){return $model->applicationDetail($brand,$id)['stage_key']==='offer';});
    $off=$model->saveOffer($brand,$id,$actor,array('designation_text'=>'Analyst','annual_ctc'=>100000,'currency'=>'INR','joining_date'=>'2030-02-01'))['offer'];
    $model->offerAction($brand,(int)$off['id'],'request_approval',$actor);
    $model->saveOffer($brand,$id,$actor,array('annual_ctc'=>120000,'joining_date'=>'2030-02-01'));
    recTest('Material terms reset approval',function()use($model,$brand,$id){return $model->applicationDetail($brand,$id)['offer']['status']==='draft';});
    $case=recInsert($db,'hrms_rec_v2_onboarding_cases',array('brand_id'=>$brand,'application_id'=>$id,'candidate_id'=>$app['candidate_id'],'job_id'=>$job,'offer_id'=>$off['id'],'joining_date'=>'2030-02-01','status'=>'joining','created_at'=>$now,'updated_at'=>$now));
    recTest('Typed ID cannot mark identity verified',function()use($model,$brand,$case,$actor){$model->verifyOnboardingIdentity($brand,$case,$actor,'FAKE-ID');},true);
    recTest('Handoff requires accepted offer and identity',function()use($model,$brand,$case){return !$model->employeeHandoffReadiness($brand,$case)['ready'];});
    recTest('Disabled referral program enforced',function()use($model,$brand,$actor,$job){$model->createReferralLink($brand,$actor,$job);},true);
}catch(Throwable $e){$results['fixture_execution']='FAIL: '.$e->getMessage();echo $results['fixture_execution'].PHP_EOL;}
finally{
    foreach($brands as $brand){
        $check=$db->query('SELECT brand_code FROM hrms_brands WHERE id='.(int)$brand)->fetch_assoc();
        if(!$check||strpos($check['brand_code'],$prefix)!==0){throw new RuntimeException('Cleanup refused: fixture brand ownership mismatch.');}
        foreach(array_reverse($tables) as $table){if(in_array($table,array_merge($workforceTables,array('hrms_brands','hrms_users')),true)){continue;}$db->query('DELETE FROM `'.$table.'` WHERE brand_id='.(int)$brand);}
        foreach($workforceTables as $table){$db->query('DELETE FROM `'.$table.'` WHERE brand_id='.(int)$brand);}
        $db->query('DELETE FROM hrms_users WHERE brand_id='.(int)$brand);
        $db->query('DELETE FROM hrms_brands WHERE id='.(int)$brand);
    }
    foreach($before as $table=>$count){$after=(int)$db->query('SELECT COUNT(*) FROM `'.$table.'`')->fetch_row()[0];if($after!==$count){$results['cleanup_'.$table]='FAIL: count mismatch';}}
    $results['cleanup']=count(array_filter(array_keys($results),function($key){return strpos($key,'cleanup_')===0;}))===0?'PASS':'FAIL';
    file_put_contents($root.'/writable/recruitment-completion/regression-results.json',json_encode(array('run'=>$prefix,'brands'=>$brands,'results'=>$results),JSON_PRETTY_PRINT));
}
exit(count(array_filter($results,function($s){return strpos($s,'FAIL')===0;}))?1:0);
