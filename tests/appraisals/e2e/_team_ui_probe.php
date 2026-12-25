<?php
$root = dirname(__DIR__, 3);
chdir($root);
$_SERVER["HTTP_HOST"]="localhost";
$_SERVER["REQUEST_METHOD"]="GET";
spl_autoload_register(function ($class) use ($root) {
    $map = ["Config\\"=>$root."/app/Config/","App\\"=>$root."/app/","Api\\"=>$root."/API/"];
    foreach ($map as $prefix=>$base) {
        $len=strlen($prefix);
        if (strncmp($prefix,$class,$len)!==0) continue;
        $file=$base.str_replace("\\","/",substr($class,$len)).".php";
        if (is_file($file)) { require_once $file; return; }
    }
});
$model = new App\Models\HRMS\Appraisals\AppraisalManagerReviewModel();
$detail = $model->getTeamReviewDetail(1, 1, 146, ["permissions"=>["*"],"role_keys"=>["admin"]]);
$out = [
  "assignment_id"=>146,
  "status"=>$detail["status"]??null,
  "template_id"=>$detail["template_id"]??null,
  "self_section_count"=>count($detail["self_sections"]??[]),
  "manager_section_count"=>count($detail["manager_sections"]??[]),
  "self_answered"=>$detail["self_answered_count"]??null,
  "self_questions"=>$detail["self_question_count"]??null,
  "manager_answered"=>$detail["manager_answered_count"]??null,
  "manager_questions"=>$detail["manager_question_count"]??null,
  "rating_scale"=>$detail["rating_scale"]??null,
];
$selfQs=[]; $mgrQs=[];
foreach (($detail["self_sections"]??[]) as $sec) {
  foreach (($sec["questions"]??[]) as $q) {
    $selfQs[]=[
      "section_name"=>$sec["section_name"]??$sec["name"]??"",
      "section_id"=>$sec["section_id"]??$sec["id"]??null,
      "question_id"=>$q["question_id"]??$q["id"]??null,
      "question_text"=>mb_substr((string)($q["question_text"]??""),0,80),
      "question_type"=>$q["question_type"]??null,
      "audience"=>$q["audience"]??null,
      "is_required"=>$q["is_required"]??null,
      "has_answer"=>!empty($q["answer"]),
      "rating"=>$q["answer"]["rating_value"]??null,
      "text"=>mb_substr((string)($q["answer"]["answer_text"]??""),0,60),
      "evidence"=>isset($q["evidence_files"])?count($q["evidence_files"]):0,
    ];
  }
}
foreach (($detail["manager_sections"]??[]) as $sec) {
  foreach (($sec["questions"]??[]) as $q) {
    $mgrQs[]=[
      "section_name"=>$sec["section_name"]??$sec["name"]??"",
      "section_id"=>$sec["section_id"]??$sec["id"]??null,
      "question_id"=>$q["question_id"]??$q["id"]??null,
      "question_text"=>mb_substr((string)($q["question_text"]??""),0,80),
      "question_type"=>$q["question_type"]??null,
      "audience"=>$q["audience"]??null,
      "is_required"=>$q["is_required"]??null,
      "has_answer"=>!empty($q["answer"]),
    ];
  }
}
$out["self_questions_detail"]=$selfQs;
$out["manager_questions_detail"]=$mgrQs;
$out["self_section_names"]=array_map(function($s){return $s["section_name"]??$s["name"]??"";}, $detail["self_sections"]??[]);
$out["manager_section_names"]=array_map(function($s){return $s["section_name"]??$s["name"]??"";}, $detail["manager_sections"]??[]);
$dir="c:/Program Files/Ampps/www/writable/appraisals-e2e/team-ui-correction";
if(!is_dir($dir)) mkdir($dir,0777,true);
file_put_contents($dir."/assignment-146-fixture.json", json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "saved self=".count($selfQs)." mgr=".count($mgrQs)."\n";

$tm = new App\Models\HRMS\Appraisals\AppraisalTeamResultModel();
$tr = $tm->getTeamResultsPageData(1, 1, ["status"=>"all"], ["permissions"=>["*","appraisals.results.view_team"],"role_keys"=>["admin"]]);
file_put_contents($dir."/team-results-summary-before.json", json_encode([
  "summary"=>$tr["summary"]??[],
  "row_count"=>count($tr["rows"]??[]),
  "rows"=>array_map(function($r){return ["id"=>$r["id"]??null,"status"=>$r["status"]??null,"employee"=>$r["employee_name"]??null,"acknowledged"=>$r["acknowledged"]??null,"locked_at"=>$r["locked_at"]??null];}, $tr["rows"]??[]),
], JSON_PRETTY_PRINT));
echo "team_results summary=".json_encode($tr["summary"]??[])."\n";