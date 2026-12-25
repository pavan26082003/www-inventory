<?php

namespace Config\Messaging;

/**
 * Central Messaging module configuration.
 *
 * The Messaging backend is intentionally module-neutral. HRMS/PMS/CRM/etc.
 * must reach it through the Messaging API instead of reading messaging_db
 * directly.
 *
 * PHP 7.4 compatible.
 */
final class Config
{
    public const API_PREFIX = 'api/v1/messaging';
    public const DEFAULT_PAGE_SIZE = 50;
    public const MAX_PAGE_SIZE = 100;
    public const MAX_MESSAGE_LENGTH = 12000;
    public const DIRECTORY_LIMIT = 80;

    private function __construct()
    {
    }
}
