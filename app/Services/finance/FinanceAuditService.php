<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;

/**
 * Append-only immutable audit trail for finance entities.
 * PHP 7.4.33 compatible.
 */
class FinanceAuditService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->ensureTable();
    }

    public function log(
        int $companyId,
        string $entityType,
        $entityId,
        string $action,
        array $before = array(),
        array $after = array(),
        $userId = null,
        string $notes = ''
    ): int {
        $this->ensureTable();

        $payload = array(
            'company_id' => $companyId,
            'entity_type' => strtolower(trim($entityType)),
            'entity_id' => (string) $entityId,
            'action' => strtolower(trim($action)),
            'before_json' => $before ? json_encode($before) : null,
            'after_json' => $after ? json_encode($after) : null,
            'notes' => $notes !== '' ? $notes : null,
            'user_id' => $userId !== null && (int) $userId > 0 ? (int) $userId : null,
            'ip_address' => $this->resolveClientIp(),
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
            'created_at' => date('Y-m-d H:i:s'),
        );

        $this->db->table('finance_audit_events')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function listEvents(int $companyId, array $filters = array(), int $limit = 50): array
    {
        $this->ensureTable();

        $builder = $this->db->table('finance_audit_events')
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(200, $limit)));

        if (!empty($filters['entity_type'])) {
            $builder->where('entity_type', strtolower((string) $filters['entity_type']));
        }
        if (!empty($filters['entity_id'])) {
            $builder->where('entity_id', (string) $filters['entity_id']);
        }
        if (!empty($filters['action'])) {
            $builder->where('action', strtolower((string) $filters['action']));
        }

        $rows = $builder->get()->getResultArray();
        foreach ($rows as $i => $row) {
            $rows[$i]['before'] = !empty($row['before_json']) ? json_decode((string) $row['before_json'], true) : array();
            $rows[$i]['after'] = !empty($row['after_json']) ? json_decode((string) $row['after_json'], true) : array();
        }

        return $rows;
    }

    protected function ensureTable(): void
    {
        if ($this->db->tableExists('finance_audit_events')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS finance_audit_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 0,
            entity_type VARCHAR(64) NOT NULL,
            entity_id VARCHAR(64) NOT NULL DEFAULT '',
            action VARCHAR(64) NOT NULL,
            before_json LONGTEXT NULL,
            after_json LONGTEXT NULL,
            notes TEXT NULL,
            user_id INT UNSIGNED NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_fae_company (company_id),
            KEY idx_fae_entity (entity_type, entity_id),
            KEY idx_fae_action (action),
            KEY idx_fae_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    protected function resolveClientIp(): ?string
    {
        foreach (array('HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR') as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', (string) $_SERVER[$key])[0]);
                return substr($ip, 0, 45);
            }
        }

        return null;
    }
}
