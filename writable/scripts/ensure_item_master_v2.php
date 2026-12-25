<?php
/**
 * One-shot Item Master v2 schema ensure (CLI).
 * Usage: php writable/scripts/ensure_item_master_v2.php
 */
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv('INVENTORY_DB_HOST') ?: 'localhost';
$port = (int) (getenv('INVENTORY_DB_PORT') ?: 3306);
$user = getenv('INVENTORY_DB_USERNAME') ?: 'root';
$pass = getenv('INVENTORY_DB_PASSWORD') !== false ? getenv('INVENTORY_DB_PASSWORD') : 'mysql';
$name = getenv('INVENTORY_DB_DATABASE') ?: 'inventory_db';

$db = @new mysqli($host, $user, $pass, $name, $port);
if ($db->connect_errno) {
    fwrite(STDERR, 'Connect failed: ' . $db->connect_error . PHP_EOL);
    exit(1);
}
$db->set_charset('utf8mb4');

function colExists(mysqli $db, string $table, string $column): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int) ($res['c'] ?? 0) > 0;
}

function ensureCol(mysqli $db, string $table, string $column, string $def): void
{
    if (colExists($db, $table, $column)) {
        echo "OK column {$table}.{$column}\n";
        return;
    }
    $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$def}";
    if (!$db->query($sql)) {
        fwrite(STDERR, "FAIL {$table}.{$column}: {$db->error}\n");
        return;
    }
    echo "ADD {$table}.{$column}\n";
}

$itemCols = array(
    'template_id' => 'BIGINT UNSIGNED NULL',
    'product_family_id' => 'BIGINT UNSIGNED NULL',
    'parent_item_id' => 'BIGINT UNSIGNED NULL',
    'supply_policy' => "VARCHAR(40) NOT NULL DEFAULT 'buy'",
    'is_stockable' => 'TINYINT(1) NOT NULL DEFAULT 1',
    'is_purchasable' => 'TINYINT(1) NOT NULL DEFAULT 1',
    'is_saleable' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_manufacturable' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_returnable' => 'TINYINT(1) NOT NULL DEFAULT 1',
    'is_qc_required' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'safety_stock' => 'DECIMAL(18,4) NOT NULL DEFAULT 0.0000',
    'order_multiple' => 'DECIMAL(18,4) NOT NULL DEFAULT 0.0000',
    'tax_category' => 'VARCHAR(80) NULL',
    'weight_kg' => 'DECIMAL(18,4) NULL',
    'length_cm' => 'DECIMAL(18,4) NULL',
    'width_cm' => 'DECIMAL(18,4) NULL',
    'height_cm' => 'DECIMAL(18,4) NULL',
);
foreach ($itemCols as $c => $d) {
    ensureCol($db, 'inventory_items', $c, $d);
}

$catCols = array(
    'default_item_type' => 'VARCHAR(60) NULL',
    'default_template_id' => 'BIGINT UNSIGNED NULL',
    'default_unit_id' => 'BIGINT UNSIGNED NULL',
    'default_supply_policy' => 'VARCHAR(40) NULL',
    'default_is_stockable' => 'TINYINT(1) NULL',
    'default_is_purchasable' => 'TINYINT(1) NULL',
    'default_is_saleable' => 'TINYINT(1) NULL',
    'default_is_manufacturable' => 'TINYINT(1) NULL',
    'default_is_returnable' => 'TINYINT(1) NULL',
    'default_is_qc_required' => 'TINYINT(1) NULL',
    'default_hsn_code' => 'VARCHAR(80) NULL',
    'default_valuation_method' => 'VARCHAR(40) NULL',
    'numbering_prefix' => 'VARCHAR(40) NULL',
    'defaults_json' => 'LONGTEXT NULL',
);
foreach ($catCols as $c => $d) {
    ensureCol($db, 'inventory_categories', $c, $d);
}

$attrCols = array(
    'is_searchable' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_filterable' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_variant_dimension' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_quality_spec' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'is_unique_per_item' => 'TINYINT(1) NOT NULL DEFAULT 0',
    'unit_label' => 'VARCHAR(60) NULL',
    'min_value' => 'DECIMAL(18,6) NULL',
    'max_value' => 'DECIMAL(18,6) NULL',
    'validation_regex' => 'VARCHAR(255) NULL',
    'sort_order' => 'INT NOT NULL DEFAULT 0',
    'default_value' => 'TEXT NULL',
);
foreach ($attrCols as $c => $d) {
    ensureCol($db, 'inventory_item_attributes', $c, $d);
}

ensureCol($db, 'inventory_stock_voucher_items', 'transaction_qty', 'DECIMAL(18,4) NULL');
ensureCol($db, 'inventory_stock_voucher_items', 'transaction_uom_id', 'BIGINT UNSIGNED NULL');
ensureCol($db, 'inventory_stock_voucher_items', 'conversion_factor_applied', 'DECIMAL(18,8) NULL');
ensureCol($db, 'inventory_stock_vouchers', 'idempotency_key', 'VARCHAR(180) NULL');

$tables = array(
    "CREATE TABLE IF NOT EXISTS inventory_item_templates (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      template_code VARCHAR(100) NOT NULL,
      template_name VARCHAR(180) NOT NULL,
      description TEXT NULL,
      default_item_type VARCHAR(60) NULL,
      default_supply_policy VARCHAR(40) NULL,
      default_is_stockable TINYINT(1) NULL,
      default_is_purchasable TINYINT(1) NULL,
      default_is_saleable TINYINT(1) NULL,
      default_is_manufacturable TINYINT(1) NULL,
      default_is_returnable TINYINT(1) NULL,
      default_is_qc_required TINYINT(1) NULL,
      status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
      created_by_user_id BIGINT UNSIGNED NULL,
      updated_by_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uk_inv_tpl_brand_code (brand_id, template_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_item_template_attributes (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      template_id BIGINT UNSIGNED NOT NULL,
      attribute_id BIGINT UNSIGNED NOT NULL,
      is_required TINYINT(1) NOT NULL DEFAULT 0,
      sort_order INT NOT NULL DEFAULT 0,
      default_value TEXT NULL,
      status ENUM('active','inactive') NOT NULL DEFAULT 'active',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uk_inv_tpl_attr (template_id, attribute_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_item_template_categories (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      template_id BIGINT UNSIGNED NOT NULL,
      category_id BIGINT UNSIGNED NOT NULL,
      status ENUM('active','inactive') NOT NULL DEFAULT 'active',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uk_inv_tpl_cat (template_id, category_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_product_families (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      family_code VARCHAR(100) NOT NULL,
      family_name VARCHAR(180) NOT NULL,
      description TEXT NULL,
      default_template_id BIGINT UNSIGNED NULL,
      status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
      created_by_user_id BIGINT UNSIGNED NULL,
      updated_by_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY uk_inv_family_brand_code (brand_id, family_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_item_uoms (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      item_id BIGINT UNSIGNED NOT NULL,
      uom_id BIGINT UNSIGNED NOT NULL,
      usage_role VARCHAR(40) NOT NULL,
      conversion_to_stock DECIMAL(18,8) NOT NULL DEFAULT 1.00000000,
      is_default_for_role TINYINT(1) NOT NULL DEFAULT 0,
      precision_scale TINYINT UNSIGNED NOT NULL DEFAULT 4,
      rounding_rule VARCHAR(30) NOT NULL DEFAULT 'round_half_up',
      barcode VARCHAR(180) NULL,
      pack_description VARCHAR(255) NULL,
      effective_from DATE NULL,
      effective_to DATE NULL,
      status ENUM('active','inactive','archived') NOT NULL DEFAULT 'active',
      created_by_user_id BIGINT UNSIGNED NULL,
      updated_by_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY idx_inv_item_uoms_item (item_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_item_import_maps (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      map_name VARCHAR(120) NOT NULL,
      map_json LONGTEXT NOT NULL,
      status ENUM('active','inactive') NOT NULL DEFAULT 'active',
      created_by_user_id BIGINT UNSIGNED NULL,
      updated_by_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    "CREATE TABLE IF NOT EXISTS inventory_item_import_jobs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      brand_id BIGINT UNSIGNED NOT NULL,
      map_id BIGINT UNSIGNED NULL,
      file_name VARCHAR(255) NULL,
      job_status VARCHAR(40) NOT NULL DEFAULT 'draft',
      preview_json LONGTEXT NULL,
      result_json LONGTEXT NULL,
      created_by_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      completed_at DATETIME NULL,
      PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
);

foreach ($tables as $sql) {
    if (!$db->query($sql)) {
        fwrite(STDERR, 'TABLE FAIL: ' . $db->error . PHP_EOL);
    } else {
        echo "OK table\n";
    }
}

// Backfill roles
$defaults = array(
    'raw_material' => array(1,1,0,0,1,0,0,'buy'),
    'packaging_material' => array(1,1,0,0,1,0,0,'buy'),
    'semi_finished' => array(1,0,0,1,0,0,0,'make'),
    'finished_goods' => array(1,0,1,0,1,0,0,'make_or_buy'),
    'spare_part' => array(1,1,0,0,1,0,0,'buy'),
    'consumable' => array(1,1,0,0,0,0,0,'buy'),
    'asset_item' => array(1,1,0,0,0,0,1,'buy'),
    'service_item' => array(0,1,1,0,0,0,0,'not_applicable'),
);

$res = $db->query('SELECT id, item_type, is_asset_item FROM inventory_items');
while ($row = $res->fetch_assoc()) {
    $type = $row['item_type'] ?? 'raw_material';
    if (!isset($defaults[$type])) {
        $type = 'raw_material';
    }
    $d = $defaults[$type];
    if ((int) $row['is_asset_item'] === 1) {
        $d[6] = 1;
    }
    $stmt = $db->prepare('UPDATE inventory_items SET is_stockable=?, is_purchasable=?, is_saleable=?, is_manufacturable=?, is_returnable=?, is_qc_required=?, is_asset_item=?, supply_policy=? WHERE id=?');
    $stmt->bind_param('iiiiiissi', $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7], $row['id']);
    $stmt->execute();
    $stmt->close();
}
echo "Backfill done\n";

// Stock UOM rows for items with unit_id
$res = $db->query('SELECT id, brand_id, unit_id FROM inventory_items WHERE unit_id IS NOT NULL');
while ($row = $res->fetch_assoc()) {
    $itemId = (int) $row['id'];
    $brandId = (int) $row['brand_id'];
    $unitId = (int) $row['unit_id'];
    $check = $db->query("SELECT id FROM inventory_item_uoms WHERE item_id={$itemId} AND usage_role='stock' AND status='active' LIMIT 1");
    if ($check && $check->num_rows > 0) {
        continue;
    }
    $db->query("INSERT INTO inventory_item_uoms (brand_id, item_id, uom_id, usage_role, conversion_to_stock, is_default_for_role, status, created_at)
        VALUES ({$brandId}, {$itemId}, {$unitId}, 'stock', 1, 1, 'active', NOW())");
}
echo "UOM stock rows done\n";
echo "COMPLETE\n";
