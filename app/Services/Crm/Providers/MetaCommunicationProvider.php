<?php

namespace App\Services\Crm\Providers;

class MetaCommunicationProvider extends AbstractDisconnectedProvider
{
    public function key(): string
    {
        return 'meta';
    }

    public function displayName(): string
    {
        return 'Facebook Page';
    }

    public function connectionStatus(array $context): array
    {
        $row = (new \App\Services\Crm\Social\SocialConnectionService())->find($context, 'facebook');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            return array(
                'connected' => false,
                'status' => $row ? (string) ($row['connection_status'] ?? 'Setup Pending') : 'Setup Pending',
                'account_label' => $row ? (string) ($row['account_name'] ?? '') : null,
                'last_error' => trim((string) ($row['last_error'] ?? '')) !== '' ? (string) $row['last_error'] : 'No Facebook Page is connected for this brand.',
            );
        }
        return array(
            'connected' => true,
            'status' => 'Connected',
            'account_label' => (string) ($row['account_name'] ?? ''),
            'last_error' => null,
        );
    }

    public function sendMessage(array $context, array $conversation, array $messagePayload): array
    {
        $row = (new \App\Services\Crm\Social\SocialConnectionService())->find($context, 'facebook');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'not_connected', 'error' => 'No Facebook Page is connected for this brand.');
        }
        $token = (new \App\Services\Crm\Social\SocialTokenVault())->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        $recipient = trim((string) ($conversation['external_contact_id'] ?? ''));
        $text = trim((string) ($messagePayload['body'] ?? ''));
        if ($token === '' || $recipient === '' || $text === '') {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'not_connected', 'error' => 'Facebook needs a connected Page and the customer id from the conversation.');
        }
        $res = (new \App\Services\Crm\Social\SocialConnectionService())->graphPost(
            'https://graph.facebook.com/v21.0/me/messages',
            array(
                'access_token' => $token,
                'recipient' => array('id' => $recipient),
                'message' => array('text' => $text),
                'messaging_type' => 'RESPONSE',
            )
        );
        if (empty($res['ok'])) {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'failed', 'error' => (string) ($res['error'] ?? 'Facebook did not accept the reply.'));
        }
        return array(
            'ok' => true,
            'external_message_id' => (string) ($res['body']['message_id'] ?? ''),
            'provider_status' => 'sent',
            'error' => null,
        );
    }
}
