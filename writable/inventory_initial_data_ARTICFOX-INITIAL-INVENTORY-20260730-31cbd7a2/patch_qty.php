<?php
$p = 'c:/Program Files/Ampps/www/Inventory/CLI/InitialData/run_validation_suite.php';
$t = file_get_contents($p);
$from = "quantity' => 1, 'unit_cost' => (float)\$iotPartialItem['standard_cost']";
$to = "quantity' => \$lineQty, 'unit_cost' => (float)\$iotPartialItem['standard_cost']";
// literal search without escaping issues
$from = "quantity' => 1, 'unit_cost' => (float)\$iotPartialItem['standard_cost']";
$count = 0;
$t2 = str_replace(
    "quantity' => 1, 'unit_cost' => (float)\$iotPartialItem['standard_cost']",
    "quantity' => \$lineQty, 'unit_cost' => (float)\$iotPartialItem['standard_cost']",
    $t,
    $count
);
// The above won't work because of \$ in double quotes. Use single-quoted patterns:
$t2 = str_replace(
    'quantity\' => 1, \'unit_cost\' => (float)$iotPartialItem[\'standard_cost\']',
    'quantity\' => $lineQty, \'unit_cost\' => (float)$iotPartialItem[\'standard_cost\']',
    $t,
    $count
);
file_put_contents($p, $t2);
echo "count=$count\n";
