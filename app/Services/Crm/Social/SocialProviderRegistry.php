<?php

namespace App\Services\Crm\Social;

/**
 * Provider capabilities live here so pages do not hardcode each network.
 * PHP 7.4 compatible.
 */
class SocialProviderRegistry
{
    public function all(): array
    {
        return array(
            $this->meta('facebook', 'Facebook Pages', 'Social Media', true, true, 'Facebook'),
            $this->meta('instagram', 'Instagram Business', 'Social Media', true, true, 'Instagram'),
            $this->meta('messenger', 'Facebook Messenger', 'Messaging', false, true, 'Messenger'),
            $this->meta('whatsapp', 'WhatsApp Business', 'Messaging', false, true, 'WhatsApp'),
            $this->meta('threads', 'Threads', 'Social Media', false, false, 'Threads'),
            $this->one('linkedin', 'LinkedIn', 'Social Media', false, false, 'LinkedIn'),
            $this->one('tiktok', 'TikTok', 'Social Media', false, false, 'TikTok'),
            $this->one('youtube', 'YouTube', 'Social Media', false, false, 'YouTube'),
            $this->one('x', 'X / Twitter', 'Social Media', false, false, 'X'),
            $this->one('pinterest', 'Pinterest', 'Social Media', false, false, 'Pinterest'),
            $this->one('telegram', 'Telegram', 'Messaging', false, true, 'Telegram'),
            $this->one('google_business', 'Google Business Profile', 'Social Media', false, false, 'Google Business'),
        );
    }

    public function get(string $key): array
    {
        $key = strtolower(trim($key));
        foreach ($this->all() as $row) {
            if ($row['key'] === $key) {
                return $row;
            }
        }
        throw new \InvalidArgumentException('Unknown social provider.');
    }

    public function keys(): array
    {
        $out = array();
        foreach ($this->all() as $row) {
            $out[] = $row['key'];
        }
        return $out;
    }

    public function guide(string $key): array
    {
        $row = $this->get($key);
        $callback = 'crm/social/' . $row['key'] . '/callback';
        $hook = 'crm/webhooks/' . ($row['family'] === 'meta' ? 'meta' : $row['key']);
        $steps = array(
            'Open the provider developer portal for ' . $row['label'] . '.',
            'Create or select an app for this business.',
            'Add the CRM callback URL: ' . $callback,
            'Add the webhook URL when the provider uses webhooks: ' . $hook,
            'Request only the permissions this CRM lists for the features you turn on.',
            'Complete any business review the provider requires. Approval is not automatic.',
            'Return here and choose Connect. Use Advanced Setup only if the provider has no OAuth redirect yet.',
        );
        if ($row['key'] === 'instagram') {
            $steps = array(
                'Open the Artix Fox app in Meta for Developers and open Instagram API → API setup with Instagram login.',
                'Copy the Instagram App ID and Instagram App Secret into app/Config/SalesInstagramConfig.php on this server. Do not use META_APP_ID or a Facebook Page token on this card.',
                'Before generating a token, open Instagram API setup with Instagram login → Permissions and enable instagram_business_manage_comments (and instagram_business_manage_messages if you need DMs). A new token copied without that permission still cannot read comments.',
                'Meta’s Instagram business-login dialog cannot save http://localhost URLs. Skip that Save step on this PC. Generate an Instagram access token in the same API setup screen, then paste it here and click Save token.',
                'Set the Instagram webhook callback URL to the webhook URL on this card and paste this card’s verify token. Meta cannot reach http://localhost; use HTTPS on a public host or a tunnel for live events.',
                'Add Instagram testers for this app until App Review approves those permissions.',
                'Return here and click Connect. Instagram authorization opens. Advanced Setup stores an Instagram user token and does not ask for a Facebook Page id.',
            );
        } elseif ($row['family'] === 'meta') {
            $steps = array(
                'Open Meta for Developers and create a Business app.',
                'Add the products you need: Facebook Login, Instagram, Messenger, or WhatsApp. Do not add products you will not use.',
                'Set the OAuth redirect to the callback URL shown on this card.',
                'Set the webhook callback to crm/webhooks/meta and paste the verify token from this connection.',
                'Request the permissions Meta shows for the products you enabled. This CRM does not invent a permission list.',
                'Finish Meta business verification or app review if Meta asks for it.',
                'Come back and click Connect Meta. One Meta app can cover the Facebook Page and a linked Instagram business account.',
            );
        }
        return array(
            'provider' => $row['key'],
            'title' => $row['label'] . ' setup',
            'notice' => 'External platform charges, account requirements, review, rate limits, and policies depend on the provider. This CRM does not sell API packages.',
            'steps' => $steps,
            'publishing' => !empty($row['publishing']),
            'feed_post' => $row['key'] !== 'whatsapp',
        );
    }

    protected function meta(string $key, string $label, string $category, bool $publishing, bool $messaging, string $sourceName): array
    {
        $row = $this->one($key, $label, $category, $publishing, $messaging, $sourceName);
        $row['family'] = 'meta';
        return $row;
    }

    protected function one(string $key, string $label, string $category, bool $publishing, bool $messaging, string $sourceName): array
    {
        return array(
            'key' => $key,
            'label' => $label,
            'source_name' => $sourceName,
            'category' => $category,
            'family' => 'other',
            'publishing' => $publishing,
            'messaging' => $messaging,
            'lead_capture' => true,
            'comments' => $key === 'instagram',
            'analytics' => false,
            'webhooks' => $key === 'facebook' || $key === 'instagram' || $key === 'whatsapp',
        );
    }
}
