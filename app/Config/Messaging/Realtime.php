<?php

namespace Config\Messaging;

/**
 * Shared realtime transport configuration.
 *
 * REST + messaging_db remains authoritative for persistence/history.
 * WebSocket protocol v1 is an optional enhancement, only after server-side
 * chat domain support and authenticated delivery are verified.
 *
 * PHP 7.4 compatible.
 */
final class Realtime
{
    // Chat delivery on wss://efactor.tech:33060 was verified with grid id
    // registration. REST remains the source of saved messages.
    public const ENABLED = true;
    public const DEBUG = false;
    public const DEFAULT_WEBSOCKET_URL = 'wss://efactor.tech:33060';

    public const ENV_ENABLED = 'MESSAGING_REALTIME_ENABLED';
    public const ENV_DEBUG = 'MESSAGING_REALTIME_DEBUG';
    public const ENV_WEBSOCKET_URL = 'MESSAGING_WEBSOCKET_URL';

    private function __construct()
    {
    }

    public static function enabled(): bool
    {
        // A stale environment value cannot enable an unverified WS protocol.
        // Enable deliberately in this config after server acceptance tests.
        if (!self::ENABLED) {
            return false;
        }
        $value = getenv(self::ENV_ENABLED);
        if ($value !== false && trim((string) $value) !== '') {
            return !in_array(strtolower(trim((string) $value)), array('0', 'false', 'off', 'no'), true);
        }
        return true;
    }

    public static function debug(): bool
    {
        $value = getenv(self::ENV_DEBUG);
        if ($value !== false && trim((string) $value) !== '') {
            return in_array(strtolower(trim((string) $value)), array('1', 'true', 'on', 'yes'), true);
        }
        return self::DEBUG;
    }

    public static function websocketUrl(): string
    {
        $value = getenv(self::ENV_WEBSOCKET_URL);
        if ($value !== false && trim((string) $value) !== '') {
            return trim((string) $value);
        }
        return self::DEFAULT_WEBSOCKET_URL;
    }

    public static function clientConfig(int $factorUserId): array
    {
        $factorUserId = $factorUserId > 0 ? $factorUserId : 0;
        return array(
            'realtimeEnabled' => self::enabled() && $factorUserId > 0,
            'realtimeDebug' => self::debug(),
            'websocketUrl' => self::websocketUrl(),
            'factorUserId' => $factorUserId,
            'authNote' => 'development/internal factor_user_id registration; production WS authentication remains a separate hardening task',
        );
    }
}
