<?php

namespace App\Models\ERP;

use CodeIgniter\Model;
use Config\Database;
use Config\Procurement_Database;

/**
 * Universal ERP tag registry.
 * Tags are shared across customers, employees, owners, vendors, and external parties.
 * Primary store: erp_db.erp_tags — falls back to asset_managment_db.ams_tags when present.
 */
class ErpTagRegistryModel extends Model
{
    protected $erpDb;
    protected $amsDb;
    protected $tableReady = null;

    public function __construct()
    {
        parent::__construct();
        $this->erpDb = $this->connectDb('erp_core', 'erp_db');
        $this->amsDb = $this->connectDb('asset_managment_db', 'asset_managment_db');
    }

    private function connectDb($groupKey, $databaseName)
    {
        try {
            $cfg = new Procurement_Database();
            $group = isset($cfg->{$groupKey}) ? $cfg->{$groupKey} : null;
            if ($group) {
                $db = Database::connect($group, false);
                $db->initialize();
                if ($db->connID) {
                    return $db;
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            return Database::connect($databaseName, false);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function cleanTag($tag)
    {
        $tag = strtoupper(trim((string) $tag));
        $tag = preg_replace('/[^A-Z0-9\-_]/', '', $tag);

        return $tag !== '' ? $tag : null;
    }

    public function ensureRegistryTable()
    {
        if (!$this->erpDb) {
            return false;
        }

        try {
            $this->erpDb->query("CREATE TABLE IF NOT EXISTS `erp_tags` (
                `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                `brand_id` bigint UNSIGNED NOT NULL DEFAULT 1,
                `branch_id` bigint UNSIGNED NOT NULL DEFAULT 0,
                `tag_uid` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
                `entity_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'external_user',
                `display_name` varchar(220) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
                `source_module` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT 'ERP',
                `meta_json` text COLLATE utf8mb4_unicode_ci,
                `created_by_tag_uid` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
                `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_erp_tags_brand_tag` (`brand_id`,`tag_uid`),
                KEY `idx_erp_tags_entity` (`entity_type`,`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $this->tableReady = true;
            return true;
        } catch (\Throwable $e) {
            $this->tableReady = false;
            return false;
        }
    }

    private function registryReady()
    {
        if ($this->tableReady !== null) {
            return (bool) $this->tableReady;
        }

        if (!$this->erpDb) {
            $this->tableReady = false;
            return false;
        }

        try {
            $this->erpDb->table('erp_tags')->limit(1)->get();
            $this->tableReady = true;
        } catch (\Throwable $e) {
            $this->tableReady = $this->ensureRegistryTable();
        }

        return (bool) $this->tableReady;
    }

    public function lookupTag($brandId, $tagUid)
    {
        $tagUid = $this->cleanTag($tagUid);
        $brandId = (int) $brandId;

        if ($tagUid === null) {
            return array();
        }

        if ($this->registryReady()) {
            try {
                $row = $this->erpDb->table('erp_tags')
                    ->where('brand_id', $brandId)
                    ->where('tag_uid', $tagUid)
                    ->get(1)
                    ->getRowArray();

                if (!empty($row)) {
                    $row['registry_source'] = 'erp_tags';
                    return $row;
                }
            } catch (\Throwable $e) {
            }
        }

        if ($this->amsDb) {
            try {
                $row = $this->amsDb->table('ams_tags')
                    ->where('brand_id', $brandId)
                    ->where('tag_uid', $tagUid)
                    ->get(1)
                    ->getRowArray();

                if (!empty($row)) {
                    $row['registry_source'] = 'ams_tags';
                    return $row;
                }
            } catch (\Throwable $e) {
            }
        }

        return array();
    }

    public function searchTags($brandId, $query, $limit = 20)
    {
        $brandId = (int) $brandId;
        $query = trim((string) $query);
        $limit = max(1, min(50, (int) $limit));
        $results = array();
        $seen = array();

        $push = function ($row, $source) use (&$results, &$seen, $limit) {
            if (count($results) >= $limit || empty($row['tag_uid'])) {
                return;
            }

            $tag = $this->cleanTag($row['tag_uid']);
            if ($tag === null || isset($seen[$tag])) {
                return;
            }

            $seen[$tag] = true;
            $results[] = array(
                'tag_uid' => $tag,
                'entity_type' => isset($row['entity_type']) ? (string) $row['entity_type'] : 'external_user',
                'display_name' => isset($row['display_name']) ? (string) $row['display_name'] : $tag,
                'status' => isset($row['status']) ? (string) $row['status'] : 'active',
                'registry_source' => $source,
            );
        };

        if ($this->registryReady()) {
            try {
                $builder = $this->erpDb->table('erp_tags')
                    ->where('brand_id', $brandId)
                    ->where('status !=', 'deleted')
                    ->limit($limit);

                if ($query !== '') {
                    $builder->groupStart()
                        ->like('tag_uid', $query)
                        ->orLike('display_name', $query)
                        ->groupEnd();
                }

                foreach ($builder->get()->getResultArray() as $row) {
                    $push($row, 'erp_tags');
                }
            } catch (\Throwable $e) {
            }
        }

        if ($this->amsDb && count($results) < $limit) {
            try {
                $builder = $this->amsDb->table('ams_tags')
                    ->where('brand_id', $brandId)
                    ->where('status !=', 'deleted')
                    ->limit($limit);

                if ($query !== '') {
                    $builder->groupStart()
                        ->like('tag_uid', $query)
                        ->orLike('display_name', $query)
                        ->groupEnd();
                }

                foreach ($builder->get()->getResultArray() as $row) {
                    $push($row, 'ams_tags');
                }
            } catch (\Throwable $e) {
            }
        }

        return $results;
    }

    public function ensureTag(array $ctx, $tagUid, $entityType = 'vendor', $displayName = '')
    {
        $tagUid = $this->cleanTag($tagUid);
        if ($tagUid === null || !$this->registryReady()) {
            return null;
        }

        $brandId = (int) ($ctx['brand_id'] ?? 1);
        $branchId = (int) ($ctx['branch_id'] ?? 0);
        $entityType = strtolower(trim((string) $entityType));
        if ($entityType === '') {
            $entityType = 'vendor';
        }

        $existing = $this->lookupTag($brandId, $tagUid);
        if (!empty($existing)) {
            return $tagUid;
        }

        try {
            $this->erpDb->table('erp_tags')->insert(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'tag_uid' => $tagUid,
                'entity_type' => $entityType,
                'display_name' => $displayName !== '' ? $displayName : $tagUid,
                'status' => 'active',
                'source_module' => 'PROCUREMENT',
                'created_by_tag_uid' => isset($ctx['actor_tag']) ? $this->cleanTag($ctx['actor_tag']) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            return $tagUid;
        }

        return $tagUid;
    }

    public function vendorEntityTypes()
    {
        return array('vendor', 'customer', 'external_user', 'owner', 'employee');
    }
}
