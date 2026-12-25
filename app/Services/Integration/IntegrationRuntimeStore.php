<?php

namespace App\Services\Integration;

use Config\ERP_Database;
use Config\ErpIntegration;
use RuntimeException;

/** Queue-state sidecar for erp_module_integration_requests. */
class IntegrationRuntimeStore
{
    private const MESSAGE_TABLE = 'erp_module_integration_requests';
    private const STATE_TABLE = 'erp_integration_runtime_states';
    private const HISTORY_TABLE = 'erp_integration_attempt_history';

    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    public function __construct()
    {
        $this->db = ERP_Database::ci();
    }

    public function assertSchema(): void
    {
        foreach (array(self::MESSAGE_TABLE, self::STATE_TABLE, self::HISTORY_TABLE) as $table) {
            if (!$this->db->tableExists($table)) {
                throw new RuntimeException('Integration runtime table is missing: ' . $table);
            }
        }
    }

    public function listMessages(array $filters, bool $writeSelection = false): array
    {
        $this->assertSchema();
        $limit = max(1, min(500, (int) ($filters['limit'] ?? 50)));
        $builder = $this->db->table(self::MESSAGE_TABLE . ' m')
            ->select('m.*, s.status AS runtime_status, s.attempt_count AS runtime_attempt_count, s.next_attempt_at, s.lock_owner, s.locked_at, s.last_error_type, s.last_error_message')
            ->join(self::STATE_TABLE . ' s', 's.message_id = m.id', 'left');

        if (!empty($filters['message_id'])) {
            $builder->where('m.id', (int) $filters['message_id']);
        }
        if (!empty($filters['target_module'])) {
            $builder->where('LOWER(m.target_module)', strtolower((string) $filters['target_module']));
        }
        if (!empty($filters['event_key'])) {
            $builder->where('m.request_key', (string) $filters['event_key']);
        }

        if ($writeSelection) {
            $builder->whereIn('m.request_status', array('pending', 'failed', 'processing'));
            if (empty($filters['allow_historical'])) {
                $minId = ErpIntegration::consumerMinMessageId();
                $notBefore = ErpIntegration::consumerNotBefore();
                if ($minId > 0 && $notBefore !== '') {
                    $builder->groupStart()->where('m.id >', $minId)->orWhere('m.created_at >=', $notBefore)->groupEnd();
                } elseif ($minId > 0) {
                    $builder->where('m.id >', $minId);
                } elseif ($notBefore !== '') {
                    $builder->where('m.created_at >=', $notBefore);
                } else {
                    $builder->where('m.id', -1);
                }
            }
        } else {
            $builder->whereIn('m.request_status', array('pending', 'approved', 'processing', 'failed'));
        }

        return $builder->orderBy('m.id', 'ASC')->get($limit)->getResultArray();
    }

    public function acquire(array $message, string $owner): bool
    {
        $this->assertSchema();
        $id = (int) ($message['id'] ?? 0);
        if ($id <= 0 || $owner === '') {
            return false;
        }

        $correlation = trim((string) ($message['correlation_id'] ?? ''));
        if ($correlation === '') {
            $correlation = 'mir-' . $id;
        }
        $idempotency = trim((string) ($message['idempotency_key'] ?? ''));
        if ($idempotency === '') {
            $idempotency = 'mir:' . $id;
        }

        $this->db->query(
            'INSERT IGNORE INTO ' . self::STATE_TABLE . ' '
            . '(message_id,status,attempt_count,correlation_id,idempotency_key,created_at,updated_at) '
            . "VALUES (?,'pending',0,?,?,NOW(),NOW())",
            array($id, $correlation, $idempotency)
        );

        $staleBefore = date('Y-m-d H:i:s', time() - ErpIntegration::staleLockSeconds());
        $this->db->query(
            'UPDATE ' . self::STATE_TABLE . ' SET status = ?, attempt_count = attempt_count + 1, '
            . 'lock_owner = ?, locked_at = NOW(), processing_started_at = NOW(), updated_at = NOW() '
            . 'WHERE message_id = ? AND ('
            . "(status IN ('pending','retry') AND (next_attempt_at IS NULL OR next_attempt_at <= NOW())) "
            . "OR (status = 'processing' AND locked_at < ?))",
            array('processing', $owner, $id, $staleBefore)
        );
        if ($this->db->affectedRows() !== 1) {
            return false;
        }

        $this->db->table(self::MESSAGE_TABLE)->where('id', $id)->update(array(
            'request_status' => 'processing',
            'error_message' => null,
        ));
        return true;
    }

    public function complete(array $message, array $response): void
    {
        $id = (int) ($message['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $targetType = (string) ($response['target_reference_type'] ?? '');
        $targetId = (int) ($response['target_reference_id'] ?? 0);
        $targetNo = (string) ($response['target_reference_no'] ?? '');

        $this->db->table(self::MESSAGE_TABLE)->where('id', $id)->update(array(
            'request_status' => 'completed',
            'response_json' => json_encode($response),
            'error_message' => null,
            'processed_at' => $now,
            'completed_at' => $now,
            'target_reference_type' => $targetType !== '' ? $targetType : null,
            'target_reference_id' => $targetId > 0 ? $targetId : null,
            'target_reference_no' => $targetNo !== '' ? $targetNo : null,
        ));

        $this->db->table(self::STATE_TABLE)->where('message_id', $id)->update(array(
            'status' => 'completed',
            'next_attempt_at' => null,
            'lock_owner' => null,
            'locked_at' => null,
            'last_error_type' => null,
            'last_error_message' => null,
            'completed_at' => $now,
            'target_reference_type' => $targetType !== '' ? $targetType : null,
            'target_reference_id' => $targetId > 0 ? $targetId : null,
            'target_reference_no' => $targetNo !== '' ? $targetNo : null,
            'target_response_json' => json_encode($response),
            'updated_at' => $now,
        ));
        $this->recordAttempt($id, 'completed', false, null, null, $response);
    }

    public function fail(array $message, \Throwable $error, bool $transient): array
    {
        $id = (int) ($message['id'] ?? 0);
        $state = $this->db->table(self::STATE_TABLE)->where('message_id', $id)->get(1)->getRowArray();
        $attempt = (int) ($state['attempt_count'] ?? 1);
        $dead = !$transient || $attempt >= ErpIntegration::maxAttempts();
        $status = $dead ? 'dead_letter' : 'retry';
        $nextAttempt = null;
        if (!$dead) {
            $delay = min(86400, ErpIntegration::retryBaseSeconds() * (int) pow(2, max(0, $attempt - 1)));
            $nextAttempt = date('Y-m-d H:i:s', time() + $delay);
        }

        $now = date('Y-m-d H:i:s');
        $type = get_class($error);
        $messageText = substr($error->getMessage(), 0, 4000);
        $this->db->table(self::STATE_TABLE)->where('message_id', $id)->update(array(
            'status' => $status,
            'next_attempt_at' => $nextAttempt,
            'lock_owner' => null,
            'locked_at' => null,
            'last_error_type' => $type,
            'last_error_message' => $messageText,
            'dead_lettered_at' => $dead ? $now : null,
            'updated_at' => $now,
        ));
        $messageUpdate = array(
            'request_status' => $dead ? 'failed' : 'pending',
            'error_message' => $messageText,
            'failed_at' => $dead ? $now : null,
            'retry_count' => $attempt,
        );
        $this->db->table(self::MESSAGE_TABLE)->where('id', $id)->update($messageUpdate);
        $this->recordAttempt($id, $status, $transient, $type, $messageText, array());

        return array('status' => $status, 'attempt_count' => $attempt, 'next_attempt_at' => $nextAttempt);
    }

    private function recordAttempt(int $messageId, string $outcome, bool $transient, ?string $type, ?string $message, array $response): void
    {
        $state = $this->db->table(self::STATE_TABLE)->where('message_id', $messageId)->get(1)->getRowArray();
        $this->db->table(self::HISTORY_TABLE)->insert(array(
            'message_id' => $messageId,
            'attempt_no' => (int) ($state['attempt_count'] ?? 0),
            'outcome' => $outcome,
            'is_transient' => $transient ? 1 : 0,
            'error_type' => $type,
            'error_message' => $message,
            'response_json' => !empty($response) ? json_encode($response) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
