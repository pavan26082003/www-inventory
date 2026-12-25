<?php

namespace Config\Messaging;

/**
 * Feature switches for the shared Messaging backend.
 *
 * PHP 7.4 compatible.
 */
final class Features
{
    public const DIRECT_MESSAGES = true;
    public const GROUP_MESSAGES = true;
    public const REPLIES = true;
    public const EDITING = true;
    public const DELETION = true;
    public const REACTIONS = true;
    public const ATTACHMENTS = true;
    public const SEARCH = true;
    public const PINNING = true;
    public const MUTING = true;
    public const ARCHIVING = true;

    public const TYPING = false;
    public const PRESENCE = false;
    public const VOICE = false;
    public const VIDEO = false;

    private function __construct()
    {
    }
}
