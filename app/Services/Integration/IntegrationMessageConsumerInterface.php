<?php

namespace App\Services\Integration;

/** Per-message contract used by the integration runtime worker. */
interface IntegrationMessageConsumerInterface
{
    /** Validate without changing source, target, or queue state. */
    public function inspect(array $message): array;

    /** Apply one idempotent target-side operation. */
    public function consume(array $message): array;
}
