<?php

namespace App\Services\Crm\Providers;

use App\Services\Crm\Social\InstagramLoginService;
use App\Services\Crm\Social\SocialConnectionService;

/**
 * Instagram Login inbox adapter. Facebook Page tokens are not used here.
 */
class InstagramCommunicationProvider implements CrmCommunicationProviderInterface
{
    public function key(): string
    {
        return 'instagram';
    }

    public function displayName(): string
    {
        return 'Instagram';
    }

    public function connectionStatus(array $context): array
    {
        $row = $this->connection($context);
        $connected = $row && (string) ($row['connection_status'] ?? '') === 'Connected';
        $username = $row ? trim((string) ($row['account_username'] ?? '')) : '';
        return array(
            'connected' => $connected,
            'status' => $connected ? 'Connected' : 'Not Connected',
            'account_label' => $username !== '' ? '@' . $username : null,
            'last_error' => $connected ? null : 'Connect Instagram Business under CRM Integrations.',
        );
    }

    public function sendMessage(array $context, array $conversation, array $messagePayload): array
    {
        $row = $this->connection($context);
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'not_connected',
                'error' => 'Instagram is not connected. Connect it under CRM Integrations.',
            );
        }
        $body = trim((string) ($messagePayload['body'] ?? ''));
        if ($body === '') {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'failed',
                'error' => 'Message body is required.',
            );
        }
        $accountId = $this->scopedId($row['external_account_id'] ?? '');
        $recipient = $this->recipientId($conversation);
        if ($recipient === '' || ($accountId !== '' && $recipient === $accountId)) {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'unavailable',
                'error' => 'This conversation has no customer Instagram-scoped id, so a reply cannot be sent.',
            );
        }
        $svc = new SocialConnectionService();
        $token = $svc->tokenFor($context, 'instagram');
        if ($token === '') {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'not_connected',
                'error' => 'Instagram has no usable token. Reconnect the account.',
            );
        }
        $igUserId = (string) ($row['external_account_id'] ?? '');
        try {
            $sent = (new InstagramLoginService())->sendMessage($token, $igUserId, $recipient, $body);
        } catch (\Throwable $e) {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'failed',
                'error' => $e->getMessage(),
            );
        }
        $messageId = trim((string) ($sent['id'] ?? ''));
        if ($messageId === '') {
            return array(
                'ok' => false,
                'external_message_id' => null,
                'provider_status' => 'failed',
                'error' => 'Instagram did not return a message id, so the reply was not saved.',
            );
        }
        return array(
            'ok' => true,
            'external_message_id' => $messageId,
            'provider_status' => 'sent',
            'error' => null,
        );
    }

    public function fetchMessages(array $context, array $conversation): array
    {
        $st = $this->connectionStatus($context);
        if (empty($st['connected'])) {
            return array('ok' => false, 'messages' => array(), 'error' => 'Instagram is not connected.');
        }
        return array('ok' => true, 'messages' => array(), 'error' => null);
    }

    public function parseInboundWebhook(array $context, array $payload, array $headers = array()): array
    {
        return array('ok' => false, 'conversation' => null, 'message' => null, 'error' => 'Use the Instagram webhook path.');
    }

    public function verifyWebhook(array $context, array $payload, array $headers = array()): bool
    {
        return false;
    }

    public function getDeliveryStatus(array $context, string $externalMessageId): array
    {
        return array('ok' => true, 'status' => null, 'error' => null);
    }

    public function testConnection(array $context): array
    {
        $st = $this->connectionStatus($context);
        return array(
            'ok' => !empty($st['connected']),
            'message' => !empty($st['connected'])
                ? ('Instagram is connected' . ($st['account_label'] ? (' as ' . $st['account_label']) : '') . '.')
                : 'Instagram is not connected. Connect it under CRM Integrations.',
            'details' => $st,
        );
    }

    protected function connection(array $context): ?array
    {
        try {
            return (new SocialConnectionService())->find($context, 'instagram');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function recipientId(array $conversation): string
    {
        foreach (array('external_contact_id', 'contact_phone') as $key) {
            $value = $this->scopedId($conversation[$key] ?? '');
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }

    protected function scopedId($value): string
    {
        $value = preg_replace('/\D+/', '', (string) $value);
        if ($value !== '' && preg_match('/^[0-9]{15,20}$/', $value)) {
            return $value;
        }
        return '';
    }
}
