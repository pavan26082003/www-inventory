<?php
$p = 'c:/Program Files/Ampps/www/Inventory/CLI/InitialData/run_validation_suite.php';
$t = file_get_contents($p);
$t = preg_replace(
    '/\$iotPartialItem = itemByCode\(\'[^\']+\'\);[^\r\n]*/',
    "\$iotPartialItem = itemByCode('IOT-RT-SENS-0001');\ninv()->query(\"UPDATE inventory_items SET serial_tracking_enabled=0, warranty_tracking_enabled=0 WHERE brand_id=1 AND item_code='IOT-RT-SENS-0001'\");\n\$iotPartialItem = itemByCode('IOT-RT-SENS-0001');",
    $t,
    1
);
$t = str_replace(
    "out('PASS S2');",
    "inv()->query(\"UPDATE inventory_items SET serial_tracking_enabled=1, warranty_tracking_enabled=1 WHERE brand_id=1 AND item_code='IOT-RT-SENS-0001'\");\nout('PASS S2');",
    $t
);
file_put_contents($p, $t);
echo "patched\n";
