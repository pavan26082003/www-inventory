<?php

namespace App\Services\Crm\Providers;

class WebsiteChatCommunicationProvider extends AbstractDisconnectedProvider
{
    public function key(): string
    {
        return 'website';
    }

    public function displayName(): string
    {
        return 'Website Chat';
    }
}
