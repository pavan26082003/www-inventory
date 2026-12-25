<?php
/** Test PO resolution for PRN 29 replacement inbound. */
require __DIR__ . '/../../system/Test/bootstrap.php';

$returnModel = new \App\Models\Procurement\ProcurementReturnModel();
$user = array('brand_id' => 1, 'id' => 177);

$ref = new ReflectionClass($returnModel);
$resolve = $ref->getMethod('resolvePoIdForReturn');
$resolve->setAccessible(true);

$p = \Config\Procurement_Native_Database::connect();
$row = $p->query('SELECT * FROM proc_pm_purchase_returns WHERE id = 29 LIMIT 1')->fetch_assoc();

$poId = $resolve->invoke($returnModel, 1, $row);
echo "resolvePoIdForReturn PRN 29 => po_id={$poId}\n";

if ($poId <= 0) {
    echo "FAIL: expected po_id > 0\n";
    exit(1);
}

$result = $returnModel->createReplacementInboundFromPrn($user, 29);
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
exit(!empty($result['success']) ? 0 : 1);
