<?php

namespace App\Models\Inventory;

use RuntimeException;
use Throwable;

/**
 * Brand-scoped packaging recipe definitions, independent of production BOMs.
 * Never posts stock or creates a reservation.
 * Requires the companion one-time Inventory SQL migration.
 */
class InventoryPackagingBomModel extends InventoryBaseModel
{
    protected function brand(array $context): string
    {
        $value = trim((string) ($context['brand_id'] ?? ''));
        if ($value === '' || $value === '0') {
            throw new RuntimeException('A valid Inventory brand context is required.');
        }
        return $value;
    }

    protected function user(array $context): int
    {
        return (int) ($context['user_id'] ?? 0);
    }

    protected function tableExists(string $table): bool
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) return false;
        $escaped = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$escaped}'");
        if (!$result) return false;
        $exists = $result->num_rows > 0;
        $result->free();
        return $exists;
    }

    protected function requireTables(): void
    {
        foreach (array('inventory_packaging_boms', 'inventory_packaging_bom_versions', 'inventory_packaging_bom_lines') as $table) {
            if (!$this->tableExists($table)) {
                throw new RuntimeException('Packaging BOM tables are missing. Run BOM_MASTERS_ONE_TIME.sql once in inventory_db.');
            }
        }
    }

    private function items(string $brand): array
    {
        return $this->fetchAll(
            "SELECT i.id,i.item_code,i.sku,i.item_name,i.item_type,i.unit_id, u.unit_short_name
               FROM inventory_items i
               LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id
              WHERE CAST(i.brand_id AS CHAR)=? AND i.status='active' AND i.is_stockable=1
              ORDER BY i.item_name ASC", array($brand)
        );
    }

    public function workspace(array $context): array
    {
        $this->requireTables();
        $brand = $this->brand($context);
        $boms = $this->fetchAll(
            "SELECT b.id,b.bom_code,b.pack_name,b.product_item_id,b.status,b.active_version_id,b.created_at,
                    i.item_name AS product_name,i.item_code AS product_code,
                    (SELECT MAX(v.version_no) FROM inventory_packaging_bom_versions v WHERE v.bom_id=b.id AND v.brand_id=b.brand_id) AS latest_version,
                    (SELECT COUNT(*) FROM inventory_packaging_bom_lines l WHERE l.version_id=COALESCE(
                        (SELECT MAX(v2.id) FROM inventory_packaging_bom_versions v2 WHERE v2.bom_id=b.id AND v2.brand_id=b.brand_id AND v2.status='draft'),b.active_version_id)) AS material_count
               FROM inventory_packaging_boms b
               INNER JOIN inventory_items i ON i.id=b.product_item_id AND CAST(i.brand_id AS CHAR)=b.brand_id
              WHERE b.brand_id=? ORDER BY b.id DESC", array($brand)
        );
        $summary = array('total'=>count($boms),'active'=>0,'draft'=>0);
        foreach ($boms as $bom) {
            if ($bom['status'] === 'active') $summary['active']++;
            if ($bom['status'] === 'draft') $summary['draft']++;
        }
        return array('boms'=>$boms,'items'=>$this->items($brand),'summary'=>$summary,'stock_posting_enabled'=>false);
    }

    public function details(array $context, int $bomId): array
    {
        $this->requireTables();
        $brand = $this->brand($context);
        $bom = $this->fetchOne('SELECT * FROM inventory_packaging_boms WHERE id=? AND brand_id=?', array($bomId,$brand));
        if (!$bom) throw new RuntimeException('Packaging BOM not found in this company.');
        $versions = $this->fetchAll('SELECT * FROM inventory_packaging_bom_versions WHERE bom_id=? AND brand_id=? ORDER BY version_no DESC', array($bomId,$brand));
        $selected = array();
        foreach ($versions as $v) {
            if ($v['status'] === 'draft') { $selected=$v; break; }
        }
        if (!$selected && $versions) $selected=$versions[0];
        $lines = $selected ? $this->fetchAll(
            'SELECT l.* FROM inventory_packaging_bom_lines l WHERE l.version_id=? AND l.brand_id=? ORDER BY l.sequence_no,l.id',
            array((int)$selected['id'],$brand)
        ) : array();
        return array('bom'=>$bom,'versions'=>$versions,'version'=>$selected,'lines'=>$lines);
    }

    private function checkInputs(array $payload, string $brand): array
    {
        $productId = (int) ($payload['product_item_id'] ?? 0);
        $packName = trim((string) ($payload['pack_name'] ?? ''));
        $outputQty = (float) ($payload['output_quantity'] ?? 0);
        $lines = $payload['lines'] ?? array();
        if ($productId <= 0 || !$packName || strlen($packName) > 120 || !is_finite($outputQty) || round($outputQty, 4) <= 0 || $outputQty > 100000000) {
            throw new RuntimeException('Select a product, enter a pack name (max 120 characters), and enter a positive finished quantity.');
        }
        if (!is_array($lines) || count($lines) < 1 || count($lines) > 100) {
            throw new RuntimeException('Packaging BOM requires 1–100 packaging material lines.');
        }
        $items = $this->items($brand);
        $lookup = array();
        foreach ($items as $i) $lookup[(int) $i['id']] = $i;
        if (!isset($lookup[$productId])) throw new RuntimeException('Finished product is not active and stockable for this company.');
        $seen=array();$checked=array();
        foreach ($lines as $line) {
            if (!is_array($line)) throw new RuntimeException('Invalid packaging line.');
            $itemId=(int)($line['component_item_id']??0);
            $quantity=(float)($line['quantity']??0);
            if ($itemId === $productId || !isset($lookup[$itemId]) || isset($seen[$itemId]) || !is_finite($quantity) || round($quantity,4)<=0 || $quantity>100000000) {
                throw new RuntimeException('Each packaging material must be a different valid stockable Item Masters item with positive quantity.');
            }
            $seen[$itemId]=true;
            $checked[]=array('component_item_id'=>$itemId,'quantity'=>round($quantity,4),'component_uom_id'=>(int)$lookup[$itemId]['unit_id']);
        }
        return array($productId,$packName,round($outputQty,4),$checked);
    }

    public function save(array $context, array $payload): array
    {
        $this->requireTables();
        $brand = $this->brand($context);
        list($productId,$packName,$outputQty,$lines) = $this->checkInputs($payload,$brand);
        $user = $this->user($context);
        $id = (int) ($payload['bom_id'] ?? 0);
        $this->db->begin_transaction();
        try {
            $bom=array();
            if ($id) {
                $bom=$this->fetchOne('SELECT * FROM inventory_packaging_boms WHERE id=? AND brand_id=? FOR UPDATE',array($id,$brand));
                if (!$bom) throw new RuntimeException('Packaging BOM not found.');
                if ((int)$bom['product_item_id']!==$productId) throw new RuntimeException('Finished product cannot be changed. Create a new Packaging BOM.');
                $duplicate=$this->fetchOne('SELECT id FROM inventory_packaging_boms WHERE brand_id=? AND product_item_id=? AND pack_name=? AND id<>?',array($brand,$productId,$packName,$id));
                if ($duplicate) throw new RuntimeException('This product already has a packaging BOM with that pack name.');
                if (!$this->executeStatement('UPDATE inventory_packaging_boms SET pack_name=?,updated_by_user_id=?,updated_at=NOW() WHERE id=? AND brand_id=?',array($packName,$user,$id,$brand))) throw new RuntimeException('Unable to update BOM.');
            } else {
                $duplicate=$this->fetchOne('SELECT id FROM inventory_packaging_boms WHERE brand_id=? AND product_item_id=? AND pack_name=?',array($brand,$productId,$packName));
                if ($duplicate) throw new RuntimeException('This product already has a packaging BOM with that pack name.');
                $code='PBOM-'.strtoupper(substr(bin2hex(random_bytes(6)),0,12));
                $id=$this->insertRow('`inventory_packaging_boms`',array('brand_id'=>$brand,'bom_code'=>$code,'pack_name'=>$packName,'product_item_id'=>$productId,'status'=>'draft','created_by_user_id'=>$user,'updated_by_user_id'=>$user));
                if (!$id) throw new RuntimeException('Unable to create Packaging BOM.');
            }
            $draft=$this->fetchOne("SELECT * FROM inventory_packaging_bom_versions WHERE brand_id=? AND bom_id=? AND status='draft' ORDER BY version_no DESC LIMIT 1 FOR UPDATE",array($brand,$id));
            if ($draft) {
                $versionId=(int)$draft['id'];
                if (!$this->executeStatement('UPDATE inventory_packaging_bom_versions SET output_quantity=?,updated_by_user_id=?,updated_at=NOW() WHERE id=? AND brand_id=?',array($outputQty,$user,$versionId,$brand))) throw new RuntimeException('Cannot update packaging draft.');
            } else {
                $row=$this->fetchOne('SELECT MAX(version_no) AS version_number FROM inventory_packaging_bom_versions WHERE bom_id=? AND brand_id=?',array($id,$brand));
                $next=(int)($row['version_number']??0)+1;
                $versionId=$this->insertRow('`inventory_packaging_bom_versions`',array('brand_id'=>$brand,'bom_id'=>$id,'version_no'=>$next,'output_quantity'=>$outputQty,'status'=>'draft','created_by_user_id'=>$user,'updated_by_user_id'=>$user));
                if (!$versionId) throw new RuntimeException('Cannot create packaging draft version.');
            }
            if (!$this->executeStatement('DELETE FROM inventory_packaging_bom_lines WHERE version_id=? AND brand_id=?',array($versionId,$brand))) throw new RuntimeException('Unable to update packaging materials.');
            foreach ($lines as $index=>$line) {
                $lineId=$this->insertRow('`inventory_packaging_bom_lines`',array('brand_id'=>$brand,'version_id'=>$versionId,'component_item_id'=>$line['component_item_id'],'component_uom_id'=>$line['component_uom_id'],'quantity'=>$line['quantity'],'sequence_no'=>($index+1)*10));
                if (!$lineId) throw new RuntimeException('Unable to save packaging material.');
            }
            $this->db->commit();
            return array('bom_id'=>$id,'version_id'=>$versionId,'status'=>'draft');
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    public function publish(array $context, int $bomId): array
    {
        $this->requireTables();
        $brand=$this->brand($context);
        $this->db->begin_transaction();
        try {
            $bom=$this->fetchOne('SELECT * FROM inventory_packaging_boms WHERE id=? AND brand_id=? FOR UPDATE',array($bomId,$brand));
            if (!$bom) throw new RuntimeException('Packaging BOM not found.');
            $draft=$this->fetchOne("SELECT * FROM inventory_packaging_bom_versions WHERE bom_id=? AND brand_id=? AND status='draft' ORDER BY version_no DESC LIMIT 1 FOR UPDATE",array($bomId,$brand));
            if (!$draft) throw new RuntimeException('No draft version to publish.');
            $count=$this->fetchOne('SELECT COUNT(*) AS n FROM inventory_packaging_bom_lines WHERE version_id=? AND brand_id=?',array((int)$draft['id'],$brand));
            if ((int)($count['n']??0)<1) throw new RuntimeException('Add packaging materials before publishing.');
            if (!$this->executeStatement("UPDATE inventory_packaging_bom_versions SET status='superseded',updated_at=NOW() WHERE brand_id=? AND bom_id=? AND status='approved'",array($brand,$bomId))) throw new RuntimeException('Unable to update previous version.');
            if (!$this->executeStatement("UPDATE inventory_packaging_bom_versions SET status='approved',approved_by_user_id=?,approved_at=NOW(),updated_at=NOW() WHERE id=? AND brand_id=? AND status='draft'",array($this->user($context),(int)$draft['id'],$brand))) throw new RuntimeException('Unable to publish draft.');
            if (!$this->executeStatement("UPDATE inventory_packaging_boms SET active_version_id=?,status='active',updated_at=NOW() WHERE id=? AND brand_id=?",array((int)$draft['id'],$bomId,$brand))) throw new RuntimeException('Unable to activate Packaging BOM.');
            $this->db->commit();
            return array('bom_id'=>$bomId,'active_version_id'=>(int)$draft['id'],'status'=>'active');
        } catch (Throwable $e) { $this->db->rollback(); throw $e; }
    }

    public function toggle(array $context, int $bomId): array
    {
        $this->requireTables();
        $brand=$this->brand($context);
        $bom=$this->fetchOne('SELECT id,status,active_version_id FROM inventory_packaging_boms WHERE id=? AND brand_id=?',array($bomId,$brand));
        if (!$bom) throw new RuntimeException('Packaging BOM not found.');
        if (!$bom['active_version_id']) throw new RuntimeException('Publish a version before activating or deactivating.');
        $status=$bom['status']==='active'?'inactive':'active';
        if (!$this->executeStatement('UPDATE inventory_packaging_boms SET status=?,updated_at=NOW(),updated_by_user_id=? WHERE id=? AND brand_id=?',array($status,$this->user($context),$bomId,$brand))) throw new RuntimeException('Unable to change Packaging BOM status.');
        return array('bom_id'=>$bomId,'status'=>$status);
    }
}
