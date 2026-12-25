<?php

namespace Config;

/**
 * Instagram application settings for Sales and CRM.
 * Edit this file on the server. Do not put these values in .env, JavaScript, or HTML.
 * Account access tokens stay in the CRM database. This file is the Meta app only.
 * PHP 7.4 compatible.
 *
 * OAuth redirect is the existing root file instagram-oauth.php.
 * Meta rejects redirect URIs that contain index.php. That file forwards to
 * index.php/instagram/oauth/callback.
 */
class SalesInstagramConfig
{
    /**
     * Instagram product credentials (Instagram API with Instagram Login).
     * OAuth uses APP_ID and APP_SECRET. Webhook HMAC uses APP_SECRET only.
     * Do not put the main Meta app secret here unless it is the same value
     * shown under the Instagram product settings.
     */
    public const APP_ID = '1453908836835079';

    public const APP_SECRET = '6cdc360b0c92afb13fc5f1bd00b8d3a9';

    /**
     * Main Meta app credentials when they differ from the Instagram product.
     * The owner diagnostic compares META_APP_SECRET and reports only true/false.
     * Webhook validation never accepts this secret.
     */
    public const META_APP_ID = '1825505321808229';

    public const META_APP_SECRET = 'a67a0d34101c03ffaf9bf84acfca060a';

    public const WEBHOOK_VERIFY_TOKEN = 'e3cd6466db86807d35da9fbda634f508ede2d073fce02442401d1921db972336';

    public const WEBHOOK_CALLBACK_URL = 'https://efactor.tech/index.php/crm/webhooks/instagram';

    public const WEBHOOK_PUBLIC_BASE = 'https://efactor.tech';

    public const OAUTH_REDIRECT_URI = 'https://efactor.tech/instagram-oauth.php';

    public const GRAPH_VERSION = 'v21.0';

    /**
     * WhatsApp Embedded Signup configuration id from the Meta app dashboard.
     * One value for the whole E-Factor app. Leave empty until Meta shows that id.
     * This is not a customer password and not an access token.
     */
    public const WHATSAPP_CONFIG_ID = '';

    public const SCOPES = 'instagram_business_basic,instagram_business_content_publish,instagram_business_manage_comments,instagram_business_manage_messages';

    /**
     * Temporary Instagram diagnostics for an authorized brand owner.
     * Set true on the server while testing a real DM, then set it back to false.
     * This does not print the App Secret, access token, verify token, or message text.
     * Leave the production credential values in this file. Do not move them to .env.
     */
    public const DIAGNOSTICS_ENABLED = true;

    /**
     * Empty values and PASTE_*_HERE markers are not configuration.
     *
     * @param mixed $value
     */
    public static function usable($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^PASTE_.+_HERE$/', $value)) {
            return '';
        }
        return $value;
    }
}
