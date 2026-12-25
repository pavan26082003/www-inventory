<?php

namespace App\Services\Crm\Providers;

/**
 * Provider-neutral communications adapter contract (Phase 6).
 * Controllers must not call provider APIs directly.
 */
interface CrmCommunicationProviderInterface
{
    public function key(): string;

    public function displayName(): string;

    /** @return array{connected:bool,status:string,account_label:?string,last_error:?string} */
    public function connectionStatus(array $context): array;

    /**
     * @return array{ok:bool,external_message_id:?string,provider_status:string,error:?string}
     */
    public function sendMessage(array $context, array $conversation, array $messagePayload): array;

    /**
     * @return array{ok:bool,messages:array,error:?string}
     */
    public function fetchMessages(array $context, array $conversation): array;

    /**
     * @return array{ok:bool,conversation:?array,message:?array,error:?string}
     */
    public function parseInboundWebhook(array $context, array $payload, array $headers = array()): array;

    public function verifyWebhook(array $context, array $payload, array $headers = array()): bool;

    /** @return array{ok:bool,status:?string,error:?string} */
    public function getDeliveryStatus(array $context, string $externalMessageId): array;

    /** @return array{ok:bool,message:string,details?:array} */
    public function testConnection(array $context): array;
}
