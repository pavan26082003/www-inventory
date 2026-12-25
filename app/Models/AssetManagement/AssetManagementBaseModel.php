<?php

namespace App\Models\AssetManagement;

use CodeIgniter\Model;
use Config\AssetManagement_Database;
use Config\Database;

class AssetManagementBaseModel extends Model
{
    public function __construct($connection = null)
    {
        if ($connection !== null) {
            parent::__construct($connection);
            return;
        }
        $cfg = new AssetManagement_Database();
        parent::__construct(Database::connect($cfg->asset_management, false));
    }

    protected function brandId($user = null)
    {
        if (is_array($user) && !empty($user['brand_id'])) return (int) $user['brand_id'];
        try { return (int) session()->get('asset_management_brand_id'); } catch (\Throwable $e) { return 0; }
    }

    protected function actorId($user = null)
    {
        return is_array($user) ? (int) ($user['id'] ?? 0) : 0;
    }

    protected function actorName($user = null)
    {
        if (!is_array($user)) return 'System User';
        return trim((string) ($user['full_name'] ?? $user['display_name'] ?? $user['email'] ?? 'System User'));
    }

    /** Atomic reference-number allocation through a dedicated counter row. */
    protected function nextNumber($table, $column, $prefix, $brandId)
    {
        $brandId = (int) $brandId;
        $prefix = (string) $prefix;
        if ($brandId <= 0
            || !preg_match('/^[a-zA-Z0-9_]+$/', (string) $table)
            || !preg_match('/^[a-zA-Z0-9_]+$/', (string) $column)
        ) {
            throw new \InvalidArgumentException('Invalid reference counter context.');
        }

        $counterKey = sha1((string) $table . ':' . (string) $column . ':' . $prefix);
        $last = $this->db->table($table)->select($column)
            ->where('brand_id', $brandId)
            ->like($column, $prefix, 'after')
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        $seed = 1;
        if ($last && preg_match('/(\d+)$/', (string) ($last[$column] ?? ''), $m)) {
            $seed = ((int) $m[1]) + 1;
        }

        try {
            $this->db->query(
                'INSERT INTO `amserp_reference_counters` '
                . '(`brand_id`,`counter_key`,`reference_prefix`,`next_value`,`created_at`,`updated_at`) '
                . 'VALUES (?, ?, ?, LAST_INSERT_ID(?), NOW(), NOW()) '
                . 'ON DUPLICATE KEY UPDATE '
                . '`next_value` = LAST_INSERT_ID(`next_value` + 1), '
                . '`reference_prefix` = VALUES(`reference_prefix`), `updated_at` = NOW()',
                array($brandId, $counterKey, $prefix, $seed)
            );
            $allocated = $this->db->query('SELECT LAST_INSERT_ID() AS allocated')->getRowArray();
            $number = (int) ($allocated['allocated'] ?? 0);
            if ($number <= 0) {
                throw new \RuntimeException('Reference counter did not return an allocated number.');
            }
            return $prefix . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Could not allocate an atomic reference number. Run the AMS schema upgrade and retry.', 0, $e);
        }
    }

    protected function event($brandId, $assetId, $entityType, $entityId, $eventType, $status, $user, $payload = array())
    {
        $this->db->table('amserp_asset_events')->insert(array(
            'brand_id' => (int) $brandId, 'asset_id' => (string) $assetId,
            'entity_type' => (string) $entityType, 'entity_id' => (int) $entityId,
            'event_type' => (string) $eventType, 'status' => (string) $status,
            'actor_user_id' => $this->actorId($user), 'actor_name' => $this->actorName($user),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    protected function transactionResult(callable $callback)
    {
        $this->db->transBegin();
        try {
            $result = $callback();
            if ($this->db->transStatus() === false) {
                $error = $this->db->error();
                $detail = is_array($error) ? trim((string) ($error['message'] ?? '')) : '';
                throw new \RuntimeException($detail !== '' ? ('Database transaction failed: ' . $detail) : 'Database transaction failed.');
            }
            $this->db->transCommit();
            return $result;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Runtime schema check only — does not CREATE/ALTER during ordinary requests.
     * Controlled migrations live in SchemaInstaller / install upgrade paths.
     */
    public function ensureSchema()
    {
        return (new SchemaInstaller())->assertCompatible();
    }

    public function ensureRequestSchema()
    {
        return (new SchemaInstaller())->assertCompatible();
    }

    /** Shared ERP request/event bus connection. */
    protected function erpDb()
    {
        return AmsErpConnection::connect();
    }

    /**
     * Whether this brand has a connected Finance module (available state only).
     *
     * @param array|int|null $userOrBrandId
     * @return bool
     */
    protected function brandHasFinance($userOrBrandId = null)
    {
        $cap = $this->financeCapability($userOrBrandId);
        return !empty($cap['available']);
    }

    /**
     * Authoritative Finance capability (available|unavailable|unknown).
     *
     * @param array|int|null $userOrBrandId
     * @return array
     */
    protected function financeCapability($userOrBrandId = null)
    {
        if (is_array($userOrBrandId)) {
            return AmsModuleCapabilities::userFinanceCapability($userOrBrandId);
        }
        $brandId = (int) ($userOrBrandId ?: $this->brandId());
        $branchId = 0;
        return AmsModuleCapabilities::financeCapability($brandId, $branchId);
    }

    /** Mutation guard: UNKNOWN is never treated as module unavailability. */
    protected function knownFinanceCapability($userOrBrandId = null)
    {
        $cap = $this->financeCapability($userOrBrandId);
        if (!empty($cap['unknown'])) {
            throw new \RuntimeException('Finance integration status could not be verified. Retry.');
        }
        return $cap;
    }

    /**
     * Guard before AMS fallback mutation of a Finance erp_requests decision.
     *
     * @param array|int|null $userOrBrandId
     * @return array
     */
    protected function assertAmsMayDecideFinance($userOrBrandId = null)
    {
        if (is_array($userOrBrandId)) {
            return AmsModuleCapabilities::assertAmsMayDecideFinance($userOrBrandId);
        }
        $brandId = (int) ($userOrBrandId ?: $this->brandId());
        return AmsModuleCapabilities::assertAmsMayDecideFinance($brandId, 0);
    }
}
