<?php
$root = dirname(__DIR__, 3);
chdir($root);
$_SERVER["HTTP_HOST"]="localhost";
spl_autoload_register(function ($class) use ($root) {
    foreach (["Config\\"=>"$root/app/Config/","App\\"=>"$root/app/"] as $prefix=>$base) {
        $len=strlen($prefix);
        if (strncmp($prefix,$class,$len)!==0) continue;
        $file=$base.str_replace("\\","/",substr($class,$len)).".php";
        if (is_file($file)) { require_once $file; return; }
    }
});
require_once "$root/app/Config/HRMS_Database.php";
$cfg = new Config\HRMS_Database();
$db = new mysqli($cfg->hostname, $cfg->username, $cfg->password, $cfg->database);
$rows = [];
$res = $db->query("SELECT id, status, acknowledged, published_at, locked_at, final_score FROM appraisal_results WHERE id=2 LIMIT 1");
if ($res) while ($r=$res->fetch_assoc()) $rows[]=$r;
$model = new App\Models\HRMS\Appraisals\AppraisalTeamResultModel();
$ref = new ReflectionClass($model);
$m = $ref->getMethod("teamResultSummary");
$m->setAccessible(true);
echo "db_row=".json_encode($rows)."\n";
echo "summary=".json_encode($m->invoke($model,$rows))."\n";
