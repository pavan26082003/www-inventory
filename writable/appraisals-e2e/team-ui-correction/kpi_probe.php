<?php
$root = dirname(__DIR__, 3);
chdir($root);
$_SERVER["HTTP_HOST"] = "localhost";
spl_autoload_register(function ($class) use ($root) {
    foreach (["Config\\" => "$root/app/Config/", "App\\" => "$root/app/"] as $prefix => $base) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $file = $base . str_replace("\\", "/", substr($class, $len)) . ".php";
        if (is_file($file)) { require_once $file; return; }
    }
});
$model = new App\Models\HRMS\Appraisals\AppraisalTeamResultModel();
$ref = new ReflectionClass($model);
$m = $ref->getMethod("teamResultSummary");
$m->setAccessible(true);
$s = $m->invoke($model, [["status"=>"locked","acknowledged"=>0,"published_at"=>"2026-07-20","locked_at"=>"2026-07-21","final_score"=>80]]);
echo "locked_unacked=" . json_encode($s) . PHP_EOL;
$s2 = $m->invoke($model, [["status"=>"locked","acknowledged"=>1,"published_at"=>"2026-07-20","locked_at"=>"2026-07-21","final_score"=>80]]);
echo "locked_acked=" . json_encode($s2) . PHP_EOL;
