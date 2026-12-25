<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * Records document lifecycle events for integrations.
 * Does not invent fake webhooks — writes dms_document_events + audit when available.
 * PHP 7.4 compatible.
 */
class DocumentEventService extends DmsBaseModel
{
    /**
     * @param string $event
     * @param array  $payload
     * @return bool
     */
    public function emit($event, array $payload = array())
    {
        $event = trim((string) $event);
        if ($event === '') {
            return false;
        }

        $now = $this->nowDateTime();
        $documentId = (int) ($payload['document_id'] ?? 0);
        $row = array(
            'event' => $event,
            'document_id' => $documentId > 0 ? $documentId : null,
            'document_no' => (string) ($payload['document_no'] ?? ''),
            'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
            'source_module' => (string) ($payload['source_module'] ?? ''),
            'source_record_type' => (string) ($payload['source_record_type'] ?? ''),
            'source_record_id' => (string) ($payload['source_record_id'] ?? ''),
            'document_type' => (string) ($payload['document_type'] ?? ''),
            'version_no' => (string) ($payload['version'] ?? $payload['version_no'] ?? ''),
            'actor_user_id' => isset($payload['actor_user_id']) ? (int) $payload['actor_user_id'] : $this->currentUserId(),
            'payload_json' => json_encode($payload),
            'created_at' => $now,
        );

        try {
            if ($this->tableExists('dms_document_events')) {
                $this->dmsDb()->table('dms_document_events')->insert($this->filterExistingColumns('dms_document_events', $row));
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DocumentEventService emit table write failed: ' . $e->getMessage());
        }

        // Mirror into audit for operators (never exposes file content).
        try {
            $this->writeAuditLog(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'action' => $event,
                'description' => 'Event ' . $event . ($row['document_no'] !== '' ? (' for ' . $row['document_no']) : ''),
                'module_name' => $row['source_module'] !== '' ? $row['source_module'] : 'DMS',
                'created_at' => $now,
            ));
        } catch (\Throwable $e) {
            // ignore
        }

        return true;
    }
}
