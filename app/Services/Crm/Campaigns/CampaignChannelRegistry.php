<?php

namespace App\Services\Crm\Campaigns;

/**
 * Channel availability for the existing CRM campaign engine.
 * A channel is sendable only when its adapter has a real configuration.
 * PHP 7.4 compatible.
 */
class CampaignChannelRegistry
{
    public function list(array $context = array()): array
    {
        return array(
            $this->describe('email', $context),
            $this->describe('whatsapp', $context),
            $this->describe('sms', $context),
            $this->describe('instagram', $context),
        );
    }

    public function describe(string $channel, array $context = array()): array
    {
        $key = strtolower(trim($channel));
        if ($key === 'email') {
            $ok = $this->emailConfigured();
            return array(
                'key' => 'email',
                'label' => 'Email',
                'state' => $ok ? 'Connected' : 'Configuration Required',
                'can_send' => $ok,
                'note' => $ok
                    ? 'Uses the Sales mailbox already used for customer email.'
                    : 'Email mailbox is not configured.',
            );
        }
        if ($key === 'whatsapp') {
            return array(
                'key' => 'whatsapp',
                'label' => 'WhatsApp',
                'state' => 'Configuration Required',
                'can_send' => false,
                'note' => 'WhatsApp Connection Required. Approved templates can be prepared, but messages are not sent until a WhatsApp Business API account is connected.',
            );
        }
        if ($key === 'sms') {
            return array(
                'key' => 'sms',
                'label' => 'SMS',
                'state' => 'Not Connected',
                'can_send' => false,
                'note' => 'SMS is not connected.',
            );
        }
        if ($key === 'instagram') {
            return $this->instagramCard($context);
        }
        return array(
            'key' => $key,
            'label' => $channel !== '' ? $channel : 'Channel',
            'state' => 'Not Connected',
            'can_send' => false,
            'note' => 'This channel is not connected.',
        );
    }

    protected function instagramCard(array $context): array
    {
        $row = null;
        try {
            $row = (new \App\Services\Crm\Social\SocialConnectionService())->find($context, 'instagram');
        } catch (\Throwable $e) {
            $row = null;
        }
        $connected = $row && (string) ($row['connection_status'] ?? '') === 'Connected';
        $username = $row ? trim((string) ($row['account_username'] ?? '')) : '';
        $label = $username !== '' ? '@' . $username : 'Instagram';
        return array(
            'key' => 'instagram',
            'label' => 'Instagram',
            'state' => $connected ? 'Connected' : 'Not Connected',
            'can_send' => $connected,
            'note' => $connected
                ? ('Connected as ' . $label . '. Instagram does not message your CRM contact list. Send publishes one post if you add a public HTTPS image, and pulls commenters into Leads and Communications.')
                : 'Connect Instagram Business under CRM Integrations.',
        );
    }

    public function emailConfigured(): bool
    {
        try {
            $cfg = new \Config\ProcurementEmail();
            return trim((string) $cfg->SMTPHost) !== '' && trim((string) $cfg->SMTPUser) !== '';
        } catch (\Throwable $e) {
            return false;
        }
    }
}
