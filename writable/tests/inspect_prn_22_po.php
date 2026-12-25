<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/ERP_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$p = Config\Procurement_Native_Database::connect();
$inv = Config\Inventory_Database::connect();

echo "=== proc_pm_purchase_returns (id 22 or REQ-00022) ===\n";
$r = $p->query("SELECT * FROM proc_pm_purchase_returns WHERE id = 22 OR return_no LIKE '%REQ-00022%' OR return_no LIKE '%00022%' ORDER BY id DESC LIMIT 3");
if (!$r) {
    echo "query error: " . $p->error . "\n";
    exit(1);
}
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
    $inbId = (int) ($row['inbound_delivery_id'] ?? 0);
    if ($inbId > 0) {
        $q = $inv->query("SELECT id, delivery_no, reference_type, reference_id, source_module, vendor_id FROM inventory_inbound_deliveries WHERE id = {$inbId} LIMIT 1");
        if ($q && ($inb = $q->fetch_assoc())) {
            echo "  inbound: " . json_encode($inb) . "\n";
        } else {
            echo "  inbound: NOT FOUND in inventory_db id={$inbId}\n";
        }
    } else {
        echo "  inbound_delivery_id is empty\n";
    }
}

echo "\n=== PRN chain 21, 29 ===\n";
$r2 = $p->query("SELECT id, return_no, po_id, inbound_delivery_id FROM proc_pm_purchase_returns WHERE id IN (21, 29)");
while ($row = $r2->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

$po = $p->query("SELECT id, po_no FROM proc_pm_purchase_orders WHERE po_no = 'PO-20260625-025331-990' LIMIT 1");
if ($po && ($row = $po->fetch_assoc())) {
    echo "PO lookup: " . json_encode($row) . "\n";
}

$q = $inv->query("SELECT id, delivery_no, reference_type, reference_id, source_module FROM inventory_inbound_deliveries WHERE delivery_no LIKE '%033822-D045%' LIMIT 1");
if ($q && ($inb = $q->fetch_assoc())) {
    echo json_encode($inb) . "\n";
}
