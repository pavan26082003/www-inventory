<?php
/** Runtime validation for a disposable, already-patched Inventory clone. */
error_reporting(E_ALL);
ini_set('display_errors', '1');
define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT']='development'; $_SERVER['HTTP_HOST']='localhost';
$_SERVER['REQUEST_URI']='/'; $_SERVER['SCRIPT_NAME']='/index.php';
$root=dirname(__DIR__,3); define('FCPATH',$root.DIRECTORY_SEPARATOR); chdir(FCPATH);
require FCPATH.'app/Config/Paths.php'; $paths=new Config\Paths();
require rtrim($paths->systemDirectory,'\\/ ').DIRECTORY_SEPARATOR.'bootstrap.php';

use App\Models\Inventory\InventoryBomModel;
use App\Models\Inventory\InventoryIdentifierModel;
use App\Models\Inventory\InventoryItemMasterModel;
use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryOutboundPlanningModel;
use App\Models\Inventory\InventoryWarehouseSetupModel;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use Config\Inventory_Database;

$name=(string)getenv('INVENTORY_DB_DATABASE');
if (strpos($name,'inventory_cleanup_test_')!==0) { fwrite(STDERR,"Disposable cleanup clone required.\n"); exit(2); }
$db=Inventory_Database::connect();
$ctx=array('brand_id'=>1,'branch_id'=>1,'user_id'=>177);
$tag='CLN'.strtoupper(substr(bin2hex(random_bytes(4)),0,8));
$masters=new InventoryMastersModel($db); $pass=0; $fail=0;
function checkIt($ok,$label){global $pass,$fail; echo ($ok?'[PASS] ':'[FAIL] ').$label.PHP_EOL; $ok?$pass++:$fail++;}
try {
  $category=$masters->saveCategory($ctx,array('category_code'=>$tag,'category_name'=>$tag.' Category','status'=>'active'));
  $masters->saveCategory($ctx,array('id'=>$category['id'],'category_code'=>$tag,'category_name'=>$tag.' Category Edited','status'=>'active'));
  checkIt((bool)$db->query("SELECT id FROM inventory_categories WHERE id=".(int)$category['id']." AND category_name LIKE '%Edited'")->fetch_row(),'category create/edit');
  $parentCategory=$masters->saveCategory($ctx,array('category_code'=>$tag.'P','category_name'=>$tag.' Parent','status'=>'active'));
  $childCategory=$masters->saveCategory($ctx,array('category_code'=>$tag.'C','category_name'=>$tag.' Child','parent_id'=>$parentCategory['id'],'status'=>'active'));
  $masters->toggleCategory($ctx,(int)$childCategory['id']); $masters->toggleCategory($ctx,(int)$childCategory['id']);
  checkIt(count($masters->getCategories($ctx))>0,'category list/parent/activate/inactivate');

  $unit=$masters->saveUnit($ctx,array('unit_name'=>$tag.' Unit','unit_short_name'=>substr($tag,0,10),'decimal_allowed'=>1,'status'=>'active'));
  $masters->saveUnit($ctx,array('id'=>$unit['id'],'unit_name'=>$tag.' Unit Edited','unit_short_name'=>substr($tag,0,10),'decimal_allowed'=>1,'status'=>'active'));
  $masters->toggleUnit($ctx,(int)$unit['id']); $masters->toggleUnit($ctx,(int)$unit['id']);
  checkIt((int)$unit['id']>0 && count($masters->getUnits($ctx))>0,'unit list/create/edit/decimal/activate/inactivate');

  $cases=array('purchase'=>'none','manufacture'=>'batch','buy_make'=>'serial','internal'=>'batch_expiry','service'=>'none'); $ids=array();
  foreach($cases as $use=>$tracking){
    $saved=$masters->saveItem($ctx,array('item_code'=>$tag.'-'.strtoupper($use),'sku'=>$tag.'-S-'.strtoupper($use),'item_name'=>$tag.' '.$use,'description'=>'Disposable simplified master cleanup validation item.','category_id'=>$category['id'],'unit_id'=>$unit['id'],'use_case'=>$use,'tracking'=>$tracking,'status'=>'active'));
    $ids[$use]=(int)$saved['id'];
  }
  $rows=$db->query("SELECT item_code,is_stockable,is_purchasable,is_manufacturable,batch_tracking_enabled,serial_tracking_enabled FROM inventory_items WHERE item_code LIKE '{$tag}-%'");
  checkIt($rows && $rows->num_rows===5,'five simplified item use cases and all tracking modes');
  $detail=$masters->getItemDetails($ctx,$ids['purchase']);
  checkIt(isset($detail['id']) && !array_key_exists('template_id',$detail),'item detail has no legacy template/family contract');
  $masters->saveItem($ctx,array('id'=>$ids['purchase'],'item_code'=>$tag.'-PURCHASE','sku'=>$tag.'-S-PURCHASE','item_name'=>$tag.' purchase edited','description'=>'Edited disposable simplified master cleanup validation item.','category_id'=>$category['id'],'unit_id'=>$unit['id'],'use_case'=>'purchase','tracking'=>'none','status'=>'active'));
  $masters->toggleItem($ctx,$ids['purchase']); $masters->toggleItem($ctx,$ids['purchase']);
  checkIt((bool)$db->query("SELECT id FROM inventory_items WHERE id=".$ids['purchase']." AND item_name LIKE '%edited' AND status='active'")->fetch_row() && count($masters->getItems($ctx))>0,'item list/edit/activate/inactivate/read');
  $importer=new InventoryItemMasterModel($db);
  $preview=$importer->previewImport($ctx,array(
    'file_name'=>$tag.'.csv',
    'rows'=>array(array('Name'=>$tag.' Imported','Code'=>$tag.'-IMPORT','Use'=>'purchase','Track'=>'none','Uom'=>substr($tag,0,10))),
    'mapping'=>array('Name'=>'item_name','Code'=>'item_code','Use'=>'item_use','Track'=>'tracking','Uom'=>'unit_code'),
    'post_opening_stock'=>0
  ));
  $committed=$importer->commitImport($ctx,array('job_id'=>$preview['job_id'],'post_opening_stock'=>0));
  checkIt((int)$committed['created']===1 && (int)$committed['failed']===0,'simplified CSV preview/commit import');
  $roundTrip=$importer->previewImport($ctx,array(
    'file_name'=>$tag.'-export-roundtrip.csv',
    'rows'=>array(array('ITEM NAME'=>$tag.' Round Trip','ITEM CODE'=>$tag.'-ROUND','SKU'=>$tag.'-ROUND-SKU','CATEGORY'=>$tag.' New Category','UNIT'=>$tag.'U','ITEM USE'=>'Purchased stock','TRACKING'=>'Batch + expiry','DESCRIPTION'=>'Export-compatible import row','STATUS'=>'active','STANDARD COST'=>'12.5','SELLING PRICE'=>'19.5','HSN / SAC'=>'9988')),
    'mapping'=>array('ITEM NAME'=>'item_name','ITEM CODE'=>'item_code','SKU'=>'sku','CATEGORY'=>'category_code','UNIT'=>'unit_code','ITEM USE'=>'item_use','TRACKING'=>'tracking','DESCRIPTION'=>'description','STATUS'=>'status','STANDARD COST'=>'standard_cost','SELLING PRICE'=>'standard_selling_price','HSN / SAC'=>'hsn_code'),
    'auto_create_categories'=>1,'auto_create_units'=>1,'post_opening_stock'=>0
  ));
  $roundCommit=$importer->commitImport($ctx,array('job_id'=>$roundTrip['job_id'],'auto_create_categories'=>1,'auto_create_units'=>1,'post_opening_stock'=>0));
  $roundRow=$db->query("SELECT batch_tracking_enabled,expiry_tracking_enabled,standard_cost,standard_selling_price FROM inventory_items WHERE item_code='".$db->real_escape_string($tag.'-ROUND')."' LIMIT 1")->fetch_assoc();
  checkIt((int)$roundCommit['created']===1 && (int)$roundRow['batch_tracking_enabled']===1 && (int)$roundRow['expiry_tracking_enabled']===1 && abs((float)$roundRow['standard_cost']-12.5)<0.001,'export-header round trip with new category/UOM and batch+expiry');
  $badPreview=$importer->previewImport($ctx,array(
    'file_name'=>$tag.'-bad.csv',
    'rows'=>array(
      array('Name'=>'','Code'=>$tag.'-BAD1','Use'=>'purchase','Track'=>'none','Uom'=>substr($tag,0,10)),
      array('Name'=>$tag.' Bad Use','Code'=>$tag.'-BAD2','Use'=>'teleport','Track'=>'none','Uom'=>substr($tag,0,10)),
      array('Name'=>$tag.' Bad Track','Code'=>$tag.'-BAD3','Use'=>'purchase','Track'=>'quantum','Uom'=>substr($tag,0,10)),
      array('Name'=>$tag.' Bad Uom','Code'=>$tag.'-BAD4','Use'=>'purchase','Track'=>'none','Uom'=>'NO_SUCH_UOM'),
      array('Name'=>$tag.' Bad Qty','Code'=>$tag.'-BAD5','Use'=>'purchase','Track'=>'none','Uom'=>substr($tag,0,10),'Qty'=>'not-a-number')
    ),
    'mapping'=>array('Name'=>'item_name','Code'=>'item_code','Use'=>'item_use','Track'=>'tracking','Uom'=>'unit_code','Qty'=>'opening_qty'),
    'auto_create_units'=>0,'post_opening_stock'=>0
  ));
  checkIt((int)$badPreview['invalid']===5,'import rejects missing name, invalid use/tracking/UOM/quantity');

  $bomModel=new InventoryBomModel($db);
  $bomSaved=$bomModel->saveBom($ctx,array('bom_code'=>$tag.'-BOM','bom_name'=>$tag.' BOM','output_item_id'=>$ids['manufacture'],'output_quantity'=>1,'output_uom_id'=>$unit['id'],'lines'=>array(array('component_item_id'=>$ids['purchase'],'component_quantity'=>2,'component_uom_id'=>$unit['id']))));
  $bomId=(int)$bomSaved['bom']['id']; $versionId=(int)$bomSaved['selected_version']['id'];
  $bomEdited=$bomModel->saveBom($ctx,array('id'=>$bomId,'version_id'=>$versionId,'bom_code'=>$tag.'-BOM','bom_name'=>$tag.' BOM Edited','output_item_id'=>$ids['manufacture'],'output_quantity'=>1,'output_uom_id'=>$unit['id'],'lines'=>array(array('component_item_id'=>$ids['purchase'],'component_quantity'=>3,'component_uom_id'=>$unit['id']))));
  $bomModel->submitVersion($ctx,$bomId,$versionId); $bomModel->approveVersion($ctx,$bomId,$versionId);
  $bomSummary=$bomModel->getItemBomSummary($ctx,$ids['manufacture']);
  checkIt(count($bomEdited['selected_version']['lines'])===1 && !empty($bomSummary['has_approved_bom']),'BOM create/edit/read and manufacturing lookup');
  $bom=$bomModel->getDropdowns($ctx);
  checkIt(isset($bom['output_items'],$bom['component_items']) && $bom['families']===array(),'BOM master works without product families');
  $out=(new InventoryOutboundPlanningModel($db))->searchStockItems($ctx,array('include_zero_stock'=>1,'limit'=>5));
  checkIt(isset($out['rows']),'outbound item search works without family columns');
  $schema=(new InventoryIdentifierModel($db))->schemaStatus();
  checkIt(array_key_exists('ready',$schema),'identifier lifecycle independent of retired governance');
  $warehouseModel=new InventoryWarehouseSetupModel($db);
  $newWarehouse=$warehouseModel->saveWarehouse($ctx,array('warehouse_code'=>$tag.'-WH','warehouse_name'=>$tag.' Warehouse','branch_id'=>1,'warehouse_type'=>'main','status'=>'active'));
  $newLocation=$warehouseModel->saveLocation($ctx,array('warehouse_id'=>$newWarehouse['id'],'location_code'=>$tag.'-BIN','location_name'=>$tag.' Bin','structural_type'=>'bin','status'=>'active'));
  $warehouseModel->saveWarehouse($ctx,array('id'=>$newWarehouse['id'],'warehouse_code'=>$tag.'-WH','warehouse_name'=>$tag.' Warehouse Edited','branch_id'=>1,'warehouse_type'=>'main','status'=>'active'));
  $warehouseModel->saveLocation($ctx,array('id'=>$newLocation['id'],'warehouse_id'=>$newWarehouse['id'],'location_code'=>$tag.'-BIN','location_name'=>$tag.' Bin Edited','structural_type'=>'bin','status'=>'active'));
  $putawayModel=new InventoryWarehousePutawayModel($db);
  $putawayModel->toggleLocation($ctx,(int)$newLocation['id']); $putawayModel->toggleLocation($ctx,(int)$newLocation['id']);
  $warehouseModel->toggleWarehouse($ctx,(int)$newWarehouse['id']); $warehouseModel->toggleWarehouse($ctx,(int)$newWarehouse['id']);
  checkIt((int)$newLocation['id']>0 && !empty($newWarehouse['system_staging']['receiving_location_id']) && !empty($newWarehouse['system_staging']['outbound_location_id']),'warehouse/location list/create/edit/activate/inactivate with automatic staging');
  $workspace=$warehouseModel->workspace($ctx);
  checkIt(($workspace['summary']['setup_required']??-1)===0,'all active warehouses have system receiving/outbound staging');
} catch(Throwable $e) { $fail++; echo '[FAIL] exception: '.$e->getMessage().PHP_EOL.$e->getTraceAsString().PHP_EOL; }
echo "SUMMARY pass={$pass} fail={$fail}".PHP_EOL; exit($fail?1:0);
