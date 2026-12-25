<?php
/** Existing approved/versioned Production BOM engine; relocated, not duplicated. */
echo view('Inventory/Pages/Production/boms', array(
    'inventory_context' => $inventory_context ?? array(),
    'inventory_permissions' => $inventory_permissions ?? array(),
    'embedded_in_bom_masters' => true,
));
