<?php

namespace Config;

/**
 * HRMS Messages Realtime — feature flag + WebSocket endpoint.
 *
 * Architecture:
 *   REST + hrms_db = durable persistence / history / reconnect reconciliation
 *   WebSocket (protocol v1) = live chat/message.new delivery → direct UI render
 *   Polling = safety fallback (deduped by message id)
 *
 * Registration: system/register with factor_user_id (dev/internal — not final WS auth).
 *
 * Env: MESSAGING_REALTIME_ENABLED, MESSAGING_REALTIME_DEBUG, MESSAGING_WEBSOCKET_URL
 *
 * PHP 7.4 compatible.
 */
class HRMS_MessagingRealtime
{
    /**
     * Master switch. Default OFF until two-client live acceptance passes in target env.
     * Enable with MESSAGING_REALTIME_ENABLED=1.
     */
    // The live socket accepts chat after grid id registration. REST polling
    // remains the saved-message path when the socket is down.
    public const ENABLED = true;

    public const ENV_ENABLED = 'MESSAGING_REALTIME_ENABLED';

    public const ENV_DEBUG = 'MESSAGING_REALTIME_DEBUG';

    public const ENV_WEBSOCKET_URL = 'MESSAGING_WEBSOCKET_URL';

    /** Live delivery for the HTTPS HRMS site. */
    public const DEFAULT_WEBSOCKET_URL = 'wss://efactor.tech:33060';

    /** Controlled diagnostic logging in the browser client. */
    public const DEBUG = false;

    public static function enabled(): bool
    {
        if (!self::ENABLED) {
            return false;
        }
        $env = getenv(self::ENV_ENABLED);
        if ($env !== false && $env !== '') {
            $normalized = strtolower(trim((string) $env));
            return !in_array($normalized, array('0', 'false', 'off', 'no'), true);
        }

        return true;
    }

    public static function debug(): bool
    {
        $env = getenv(self::ENV_DEBUG);
        if ($env !== false && $env !== '') {
            $normalized = strtolower(trim((string) $env));
            return in_array($normalized, array('1', 'true', 'on', 'yes'), true);
        }

        return self::DEBUG;
    }

    public static function websocketUrl(): string
    {
        $env = getenv(self::ENV_WEBSOCKET_URL);
        if ($env !== false && trim((string) $env) !== '') {
            return trim((string) $env);
        }

        return self::DEFAULT_WEBSOCKET_URL;
    }

    /**
     * Public config for the Messages page (no secrets / session cookies).
     *
     * @return array{realtimeEnabled:bool,realtimeDebug:bool,websocketUrl:string,factorUserId:int,authNote:string}
     */
    public static function clientConfig(int $factorUserId): array
    {
        $factorUserId = $factorUserId > 0 ? $factorUserId : 0;
        $enabled = self::enabled() && $factorUserId > 0;

        return array(
            'realtimeEnabled' => $enabled,
            'realtimeDebug' => self::debug(),
            'websocketUrl' => self::websocketUrl(),
            'factorUserId' => $factorUserId,
            'authNote' => 'development/internal factor_user_id registration — not final production WS authentication',
        );
    }
}
