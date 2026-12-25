<?php
define("ENVIRONMENT","development");
$_SERVER["CI_ENVIRONMENT"]="development"; $_SERVER["HTTP_HOST"]="localhost"; $_SERVER["REQUEST_URI"]="/"; $_SERVER["SCRIPT_NAME"]="/index.php";
define("FCPATH","C:\\Program Files\\Ampps\\www".DIRECTORY_SEPARATOR); chdir(FCPATH);
require FCPATH."app/Config/Paths.php"; $paths=new Config\Paths(); require rtrim($paths->systemDirectory,"\\/ ").DIRECTORY_SEPARATOR."bootstrap.php";
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;
$ctx=["brand_id"=>1,"user_id"=>177,"branch_id"=>1];
$db=\Config\Inventory_Database::connect();
$item=$db->query("SELECT id,item_name,unit_id FROM inventory_items WHERE item_code='PKG-BX-ECO-0002'")->fetch_assoc();
$bal=$db->query("SELECT warehouse_id,quantity_on_hand,available_quantity FROM inventory_stock_balances WHERE item_id=".(int)$item["id"])->fetch_assoc();
echo "bal=".json_encode($bal)."\n";
$req=new InventoryRequestsModel(); $plan=new InventoryRequestSupplyPlanningModel();
$c=$req->createRequest($ctx,[
 "request_title"=>"Debug box 2","request_description"=>"AFDBG2",
 "request_type"=>"stock_request","source_module"=>"inventory","target_module"=>"inventory",
 "items"=>[["item_reference_type"=>"inventory_item","item_reference_id"=>(int)$item["id"],"item_name"=>$item["item_name"],"unit_id"=>(int)$item["unit_id"],"requested_qty"=>5,"warehouse_id"=>5]]
]);
$rid=(int)$c["id"]; $req->updateRequestStatus($ctx,["request_id"=>$rid,"action"=>"approve"]);
$p=$plan->generatePlan($ctx,$rid);
$line=$p["lines"][0]??[];
echo "route=".$line["fulfillment_route"]." stock_alloc=".$line["stock_allocation_qty"]." avail=".$line["available_finished_qty"]." wh=".$line["allocation_warehouse_id"]."\n";
$r=$plan->reserveFinishedStock($ctx,$rid); echo "reserve_keys=".implode(",",array_keys($r))."\n";
echo "reserve_status=".json_encode($r["status"]??$r["message"]??$r)."\n";
try { $o=$plan->createOutboundFromRequest($ctx,$rid,["warehouse_id"=>5]); echo "ob=".json_encode($o)."\n"; }
catch(Throwable $e){ echo "ob_err=".$e->getMessage()."\n"; }
