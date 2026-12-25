<?php

namespace App\Services\Crm\Providers;

/**
 * Operational Manual / CRM Log provider — persists without external transmission.
 */
class ManualCommunicationProvider implements CrmCommunicationProviderInterface
{
    public function key(): string
    {
        return 'manual';
    }

    public function displayName(): string
    {
        return 'Manual / CRM Log';
    }

    public function connectionStatus(array $context): array
    {
        return array(
            'connected' => true,
            'status' => 'Connected',
            'account_label' => 'CRM Log (no external send)',
            'last_error' => null,
        );
    }

    public function sendMessage(array $context, array $conversation, array $messagePayload): array
    {
        return array(
            'ok' => true,
            'external_message_id' => 'manual-' . uniqid('', true),
            'provider_status' => 'logged',
            'error' => null,
        );
    }

    public function fetchMessages(array $context, array $conversation): array
    {
        return array('ok' => true, 'messages' => array(), 'error' => null);
    }

    public function parseInboundWebhook(array $context, array $payload, array $headers = array()): array
    {
        return array('ok' => false, 'conversation' => null, 'message' => null, 'error' => 'Manual provider has no webhooks.');
    }

    public function verifyWebhook(array $context, array $payload, array $headers = array()): bool
    {
        return false;
    }

    public function getDeliveryStatus(array $context, string $externalMessageId): array
    {
        return array('ok' => true, 'status' => 'logged', 'error' => null);
    }

    public function testConnection(array $context): array
    {
        return array('ok' => true, 'message' => 'Manual / CRM Log is always available.');
    }
}
