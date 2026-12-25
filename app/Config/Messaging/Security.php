<?php

namespace Config\Messaging;

/**
 * Central security invariants. These are intentionally conservative.
 *
 * PHP 7.4 compatible.
 */
final class Security
{
    public const REQUIRE_FACTOR_IDENTITY = true;
    public const REQUIRE_BRAND_CONTEXT = true;
    public const REQUIRE_CONVERSATION_MEMBERSHIP = true;
    public const ENFORCE_BRAND_ISOLATION = true;
    public const ALLOW_CLIENT_PROVIDED_SENDER_ID = false;
    public const SESSION_ACTOR_KEY = 'messaging_actor';
    public const SESSION_MAX_AGE_SECONDS = 43200; // 12 hours; refreshed by each host module view

    private function __construct()
    {
    }
}
