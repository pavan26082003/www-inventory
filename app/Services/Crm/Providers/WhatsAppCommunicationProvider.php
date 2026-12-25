<?php

namespace App\Services\Crm\Providers;

class WhatsAppCommunicationProvider extends AbstractDisconnectedProvider
{
    public function key(): string
    {
        return 'whatsapp';
    }

    public function displayName(): string
    {
        return 'WhatsApp Business';
    }

    public function connectionStatus(array $context): array
    {
        return $this->liveStatus($context, 'whatsapp', 'WhatsApp is not connected for this brand.');
    }

    public function sendMessage(array $context, array $conversation, array $messagePayload): array
    {
        $row = (new \App\Services\Crm\Social\SocialConnectionService())->find($context, 'whatsapp');
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'not_connected', 'error' => 'WhatsApp is not connected for this brand.');
        }
        $token = (new \App\Services\Crm\Social\SocialTokenVault())->decrypt((string) ($row['encrypted_access_token'] ?? ''));
        $phoneId = trim((string) ($row['phone_number_id'] ?? ($row['external_account_id'] ?? '')));
        $to = preg_replace('/\D+/', '', (string) ($conversation['external_contact_id'] ?? ($conversation['contact_phone'] ?? '')));
        $text = trim((string) ($messagePayload['body'] ?? ''));
        if ($token === '' || $phoneId === '' || $to === '' || $text === '') {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'not_connected', 'error' => 'WhatsApp needs a connected number and the customer phone number.');
        }
        $payload = array(
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => array('body' => $text),
        );
        if (!empty($messagePayload['template_name'])) {
            $payload = array(
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => array('name' => (string) $messagePayload['template_name'], 'language' => array('code' => (string) ($messagePayload['template_language'] ?? 'en'))),
            );
        }
        $url = 'https://graph.facebook.com/v21.0/' . rawurlencode($phoneId) . '/messages';
        $res = $this->postJson($url, $payload, $token);
        if (empty($res['ok'])) {
            return array('ok' => false, 'external_message_id' => null, 'provider_status' => 'failed', 'error' => (string) ($res['error'] ?? 'WhatsApp did not accept the message.'));
        }
        $id = (string) ($res['body']['messages'][0]['id'] ?? '');
        return array('ok' => true, 'external_message_id' => $id, 'provider_status' => 'sent', 'error' => null);
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    protected function liveStatus(array $context, string $provider, string $missing): array
    {
        $row = (new \App\Services\Crm\Social\SocialConnectionService())->find($context, $provider);
        if (!$row || (string) ($row['connection_status'] ?? '') !== 'Connected') {
            return array(
                'connected' => false,
                'status' => $row ? (string) ($row['connection_status'] ?? 'Setup Pending') : 'Setup Pending',
                'account_label' => $row ? (string) ($row['account_name'] ?? '') : null,
                'last_error' => trim((string) ($row['last_error'] ?? '')) !== '' ? (string) $row['last_error'] : $missing,
            );
        }
        return array(
            'connected' => true,
            'status' => 'Connected',
            'account_label' => (string) ($row['account_name'] ?? ''),
            'last_error' => null,
        );
    }

    /**
     * @param array<string,mixed> $payload
     * @return array{ok:bool,error:string,body:array<string,mixed>}
     */
    protected function postJson(string $url, array $payload, string $token): array
    {
        $ctx = stream_context_create(array('http' => array(
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAuthorization: Bearer " . $token . "\r\n",
            'content' => json_encode($payload),
            'timeout' => 12,
            'ignore_errors' => true,
        )));
        $raw = @file_get_contents($url, false, $ctx);
        $json = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($json)) {
            return array('ok' => false, 'error' => 'WhatsApp did not return a readable response.', 'body' => array());
        }
        if (!empty($json['error'])) {
            $message = is_array($json['error']) ? (string) ($json['error']['message'] ?? 'WhatsApp error') : (string) $json['error'];
            return array('ok' => false, 'error' => $message, 'body' => $json);
        }
        return array('ok' => true, 'error' => '', 'body' => $json);
    }
}
