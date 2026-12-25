<?php

namespace App\Commands;

use App\Services\Integration\IntegrationConsumerWorker;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class IntegrationsConsume extends BaseCommand
{
    protected $group = 'ERP Integration';
    protected $name = 'integrations:consume';
    protected $description = 'Inspect or consume explicitly registered ERP integration messages. Defaults to no-write.';
    protected $usage = 'integrations:consume [--dry-run] [--write] [--target module] [--event-key key] [--message-id id] [--limit n]';
    protected $options = array(
        '--dry-run' => 'Inspect only (default).',
        '--no-write' => 'Inspect only; alias of --dry-run.',
        '--write' => 'Enable writes; also requires environment guards and a new-message boundary.',
        '--target' => 'Target module filter.',
        '--event-key' => 'Exact event-key filter.',
        '--message-id' => 'Exact MIR message ID filter.',
        '--limit' => 'Maximum messages, 1-500; default 50.',
        '--allow-historical' => 'Requires separate environment opt-in; never enabled by default.',
    );

    public function run(array $params)
    {
        $options = array(
            'write' => CLI::getOption('write') !== null,
            'allow_historical' => CLI::getOption('allow-historical') !== null,
            'target_module' => (string) (CLI::getOption('target') ?? ''),
            'event_key' => (string) (CLI::getOption('event-key') ?? ''),
            'message_id' => (int) (CLI::getOption('message-id') ?? 0),
            'limit' => (int) (CLI::getOption('limit') ?? 50),
        );

        try {
            $result = (new IntegrationConsumerWorker())->run($options);
            CLI::write(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
        }
    }
}
