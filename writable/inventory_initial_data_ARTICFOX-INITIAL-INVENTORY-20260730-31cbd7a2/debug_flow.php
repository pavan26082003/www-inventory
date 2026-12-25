<?php
define("ENVIRONMENT","development");
$_SERVER["CI_ENVIRONMENT"]="development"; $_SERVER["HTTP_HOST"]="localhost"; $_SERVER["REQUEST_URI"]="/"; $_SERVER["SCRIPT_NAME"]="/index.php";
define("FCPATH","C:\\Program Files\\Ampps\\www".DIRECTORY_SEPARATOR); chdir(FCPATH);
require FCPATH."app/Config/Paths.php"; $paths=new Config\Paths(); require rtrim($paths->systemDirectory,"\\/ ").DIRECTORY_SEPARATOR."bootstrap.php";
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;
$ctx=["brand_id"=>1,"user_id"=>177,"branch_id"=>1];
$db=\Config\Inventory_Database::connect();
$item=$db->query("SELECT id,item_name,unit_id FROM inventory_items WHERE item_code='PKG-BX-ECO-0001'")->fetch_assoc();
$req=new InventoryRequestsModel(); $plan=new InventoryRequestSupplyPlanningModel();
$c=$req->createRequest($ctx,[
 "request_title"=>"Debug box dispatch","request_description"=>"AFDBG",
 "request_type"=>"stock_request","source_module"=>"inventory","target_module"=>"inventory",
 "items"=>[["item_reference_type"=>"inventory_item","item_reference_id"=>(int)$item["id"],"item_name"=>$item["item_name"],"unit_id"=>(int)$item["unit_id"],"requested_qty"=>5,"warehouse_id"=>1]]
]);
$rid=(int)($c["id"]??$c["request_id"]??0);
echo "created=".json_encode($c)."\nrid=$rid\n";
$req->updateRequestStatus($ctx,["request_id"=>$rid,"action"=>"approve"]);
$p=$plan->generatePlan($ctx,$rid); echo "plan=".json_encode($p)."\n";
$r=$plan->reserveFinishedStock($ctx,$rid); echo "reserve=".json_encode($r)."\n";
$res=$db->query("SELECT * FROM inventory_reservations WHERE brand_id=1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo "res_row=".json_encode($res)."\n";
$ri=$db->query("SELECT * FROM inventory_reservation_items WHERE brand_id=1 ORDER BY id DESC LIMIT 3")->fetch_assoc();
echo "res_item=".json_encode($ri)."\n";
try { $o=$plan->createOutboundFromRequest($ctx,$rid,["warehouse_id"=>1]); echo "ob=".json_encode($o)."\n"; }
catch(Throwable $e){ echo "ob_err=".$e->getMessage()."\n"; }
