<?php

namespace App\Services\Integration\Consumers;

use App\Services\finance\FinanceErpBridgeService;
use App\Services\finance\FinanceModuleErpBridgeService;
use App\Services\Integration\IntegrationMessageConsumerInterface;
use App\Services\Integration\IntegrationPermanentException;

/** Idempotent single-message adapter for Procurement/Inventory into Finance. */
class FinanceInboundMessageConsumer implements IntegrationMessageConsumerInterface
{
    public function inspect(array $message): array
    {
        $companyId = (int) ($message['brand_id'] ?? 0);
        if ($companyId <= 0) {
            throw new IntegrationPermanentException('Finance inbound event requires brand_id/company_id.');
        }
        $payload = json_decode((string) ($message['payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            throw new IntegrationPermanentException('Finance inbound payload_json is not valid JSON.');
        }

        $envelope = (new FinanceErpBridgeService())->buildEnvelopeFromIntegrationRow($message);
        if (!is_array($envelope) || empty($envelope['bridge']) || empty($envelope['payload'])) {
            throw new IntegrationPermanentException('Finance inbound event cannot be converted to a bridge envelope.');
        }

        return array(
            'company_id' => $companyId,
            'envelope' => $envelope,
            'target_reference_type' => 'finance_module_request',
            'target_reference_id' => (int) ($message['reference_id'] ?? 0),
        );
    }

    public function consume(array $message): array
    {
        $inspection = $this->inspect($message);
        $result = (new FinanceModuleErpBridgeService())->importEnvelope(
            $inspection['company_id'],
            (int) ($message['created_by_user_id'] ?? 0),
            $inspection['envelope']
        );
        if (!is_array($result)) {
            throw new \RuntimeException('Finance inbound consumer returned an invalid response.');
        }
        if (isset($result['success']) && !$result['success'] && empty($result['duplicate']) && empty($result['skipped'])) {
            throw new \RuntimeException((string) ($result['message'] ?? 'Finance inbound consumer failed.'));
        }

        return array(
            'success' => true,
            'duplicate' => !empty($result['duplicate']),
            'skipped' => !empty($result['skipped']),
            'target_reference_type' => 'finance_request',
            'target_reference_id' => (int) ($result['finance_request_id'] ?? $result['request_id'] ?? 0),
            'target_reference_no' => (string) ($result['finance_request_no'] ?? $result['request_no'] ?? ''),
            'result' => $result,
        );
    }
}
