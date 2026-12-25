<?php

namespace App\Services\Crm\Providers;

class EmailCommunicationProvider extends AbstractDisconnectedProvider
{
    public function key(): string
    {
        return 'email';
    }

    public function displayName(): string
    {
        return 'Email';
    }
}
