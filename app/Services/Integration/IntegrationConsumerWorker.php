<?php

namespace App\Services\Integration;

use Config\ErpIntegration;

/** Safe single-message worker; defaults to no-write inspection. */
class IntegrationConsumerWorker
{
    /** @var IntegrationRuntimeStore */
    private $store;
    /** @var IntegrationConsumerRegistry */
    private $registry;

    public function __construct()
    {
        $this->store = new IntegrationRuntimeStore();
        $this->registry = new IntegrationConsumerRegistry();
    }

    public function run(array $options): array
    {
        $write = !empty($options['write']);
        $allowHistorical = !empty($options['allow_historical']);
        if ($write) {
            ErpIntegration::assertConsumerWritesAllowed($allowHistorical);
        }

        $filters = array(
            'limit' => max(1, min(500, (int) ($options['limit'] ?? 50))),
            'target_module' => (string) ($options['target_module'] ?? ''),
            'event_key' => (string) ($options['event_key'] ?? ''),
            'message_id' => (int) ($options['message_id'] ?? 0),
            'allow_historical' => $allowHistorical,
        );
        $rows = $this->store->listMessages($filters, $write);
        $result = array(
            'mode' => $write ? 'write' : 'no-write',
            'historical_replay' => $allowHistorical,
            'selected' => count($rows),
            'completed' => 0,
            'retry' => 0,
            'dead_letter' => 0,
            'locked' => 0,
            'messages' => array(),
        );
        $owner = gethostname() . ':' . getmypid() . ':' . bin2hex(random_bytes(4));

        foreach ($rows as $row) {
            $inspection = $this->inspectMessage($row, $allowHistorical);
            if (!$write) {
                $result['messages'][] = $inspection;
                continue;
            }

            if (!$this->store->acquire($row, $owner)) {
                $inspection['outcome'] = 'locked_or_not_due';
                $result['locked']++;
                $result['messages'][] = $inspection;
                continue;
            }

            try {
                $consumer = $this->registry->resolve($row);
                if (!$consumer) {
                    throw new IntegrationPermanentException('No explicit consumer is registered for this event contract.');
                }
                $response = $consumer->consume($row);
                if (empty($response['success'])) {
                    throw new \RuntimeException((string) ($response['message'] ?? 'Consumer did not report success.'));
                }
                $this->store->complete($row, $response);
                $inspection['outcome'] = 'completed';
                $inspection['response'] = $response;
                $result['completed']++;
            } catch (\Throwable $e) {
                $transient = !($e instanceof IntegrationPermanentException);
                $failure = $this->store->fail($row, $e, $transient);
                $inspection['outcome'] = $failure['status'];
                $inspection['error'] = $e->getMessage();
                $result[$failure['status']]++;
            }
            $result['messages'][] = $inspection;
        }

        return $result;
    }

    private function inspectMessage(array $row, bool $allowHistorical): array
    {
        $id = (int) ($row['id'] ?? 0);
        $source = strtolower(trim((string) ($row['source_module'] ?? '')));
        $target = strtolower(trim((string) ($row['target_module'] ?? '')));
        $key = trim((string) ($row['request_key'] ?? ''));
        $issues = array();
        if ($id <= 0) {
            $issues[] = 'invalid_message_id';
        }
        foreach (array('source_module' => $source, 'target_module' => $target) as $field => $module) {
            if ($module === '' || !preg_match('/^[a-z0-9_\-]+$/', $module)) {
                $issues[] = 'invalid_' . $field;
            }
        }
        if ($key === '') {
            $issues[] = 'missing_event_key';
        }
        $payload = json_decode((string) ($row['payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            $issues[] = 'invalid_payload_json';
        }

        $registry = $this->registry->describe($row);
        if (empty($registry['registered'])) {
            $issues[] = (string) ($registry['reason'] ?? 'unregistered_consumer');
        }

        $writeEligible = $allowHistorical || $this->withinNewMessageBoundary($row);
        if (!$writeEligible) {
            $issues[] = 'historical_replay_blocked';
        }

        $consumerInspection = null;
        if (empty($issues) || (count($issues) === 1 && $issues[0] === 'historical_replay_blocked')) {
            try {
                $consumer = $this->registry->resolve($row);
                if ($consumer) {
                    $consumerInspection = $consumer->inspect($row);
                }
            } catch (\Throwable $e) {
                $issues[] = 'consumer_validation: ' . $e->getMessage();
            }
        }

        return array(
            'id' => $id,
            'source_module' => $source,
            'target_module' => $target,
            'event_key' => $key,
            'message_status' => (string) ($row['request_status'] ?? ''),
            'runtime_status' => (string) ($row['runtime_status'] ?? 'untracked'),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'correlation_id' => (string) ($row['correlation_id'] ?? ('mir-' . $id)),
            'idempotency_key' => (string) ($row['idempotency_key'] ?? ('mir:' . $id)),
            'write_eligible' => $writeEligible && empty($issues),
            'registry' => $registry,
            'consumer_inspection' => $consumerInspection,
            'issues' => $issues,
        );
    }

    private function withinNewMessageBoundary(array $row): bool
    {
        $minId = ErpIntegration::consumerMinMessageId();
        $notBefore = ErpIntegration::consumerNotBefore();
        if ($minId <= 0 && $notBefore === '') {
            return false;
        }
        if ($minId > 0 && (int) ($row['id'] ?? 0) > $minId) {
            return true;
        }
        return $notBefore !== '' && (string) ($row['created_at'] ?? '') >= $notBefore;
    }
}
