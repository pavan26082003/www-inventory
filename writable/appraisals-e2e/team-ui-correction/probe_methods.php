<?php
$root = 'c:/Program Files/Ampps/www';
chdir($root);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
spl_autoload_register(function ($class) use ($root) {
    foreach (['Config\\' => "$root/app/Config/", 'App\\' => "$root/app/"] as $prefix => $base) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, $len)) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
require_once "$root/app/Models/HRMS/Appraisals/AppraisalBaseModel.php";
require_once "$root/app/Models/HRMS/Appraisals/AppraisalManagerReviewModel.php";

$model = new App\Models\HRMS\Appraisals\AppraisalManagerReviewModel();
// Find method
$ref = new ReflectionClass($model);
foreach ($ref->getMethods() as $m) {
    if (stripos($m->name, 'Team') !== false || stripos($m->name, 'Detail') !== false || stripos($m->name, 'Review') !== false) {
        echo $m->name, "\n";
    }
}
