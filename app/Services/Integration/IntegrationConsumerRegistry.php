<?php

namespace App\Services\Integration;

/**
 * Explicit event-to-consumer registry. Unknown events fail closed and are never
 * routed by naming convention alone.
 */
class IntegrationConsumerRegistry
{
    private $rules = array(
        array(
            'source' => 'finance',
            'target' => 'procurement',
            'prefix' => 'finance.vendor_payment.',
            'class' => 'App\\Services\\Integration\\Consumers\\ProcurementPaymentMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
        array(
            'source' => 'finance',
            'target' => 'procurement',
            'prefix' => 'finance.vendor_invoice.',
            'class' => 'App\\Services\\Integration\\Consumers\\ProcurementPaymentMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
        array(
            'source' => 'inventory',
            'target' => 'procurement',
            'prefix' => 'inventory.item.',
            'class' => 'App\\Services\\Integration\\Consumers\\ProcurementItemMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
        array(
            'source' => 'procurement',
            'target' => 'finance',
            'prefix' => 'procurement.finance_approval.',
            'class' => 'App\\Services\\Integration\\Consumers\\FinanceInboundMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
        array(
            'source' => 'procurement',
            'target' => 'finance',
            'prefix' => 'procurement.vendor_invoice.',
            'class' => 'App\\Services\\Integration\\Consumers\\FinanceInboundMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
        array(
            'source' => 'inventory',
            'target' => 'finance',
            'prefix' => 'inventory.finance.',
            'class' => 'App\\Services\\Integration\\Consumers\\FinanceInboundMessageConsumer',
            'schema_versions' => array('', '1.0'),
        ),
    );

    public function resolve(array $message): ?IntegrationMessageConsumerInterface
    {
        $rule = $this->describe($message);
        if (empty($rule['registered'])) {
            return null;
        }

        $class = (string) $rule['consumer_class'];
        $consumer = new $class();
        if (!($consumer instanceof IntegrationMessageConsumerInterface)) {
            throw new \RuntimeException('Registered consumer does not implement IntegrationMessageConsumerInterface: ' . $class);
        }
        return $consumer;
    }

    public function describe(array $message): array
    {
        $source = $this->module((string) ($message['source_module'] ?? ''));
        $target = $this->module((string) ($message['target_module'] ?? ''));
        $key = strtolower(trim((string) ($message['request_key'] ?? '')));
        $version = trim((string) ($message['schema_version'] ?? ''));

        foreach ($this->rules as $rule) {
            if ($source !== $rule['source'] || $target !== $rule['target']) {
                continue;
            }
            if (strpos($key, $rule['prefix']) !== 0) {
                continue;
            }
            if (!in_array($version, $rule['schema_versions'], true)) {
                return array(
                    'registered' => false,
                    'reason' => 'unsupported_schema_version',
                    'expected_versions' => $rule['schema_versions'],
                    'consumer_class' => $rule['class'],
                );
            }
            return array(
                'registered' => class_exists($rule['class']),
                'reason' => class_exists($rule['class']) ? 'registered' : 'consumer_class_missing',
                'consumer_class' => $rule['class'],
                'event_prefix' => $rule['prefix'],
                'schema_versions' => $rule['schema_versions'],
            );
        }

        return array('registered' => false, 'reason' => 'no_explicit_consumer');
    }

    public function targetAvailability(string $targetModule): array
    {
        $target = $this->module($targetModule);
        $classes = array();
        foreach ($this->rules as $rule) {
            if ($rule['target'] === $target) {
                $classes[$rule['class']] = class_exists($rule['class']);
            }
        }
        return array(
            'target_module' => $target,
            'registered_consumers' => $classes,
            'available' => !empty($classes) && !in_array(false, $classes, true),
        );
    }

    private function module(string $module): string
    {
        return strtolower(str_replace('-', '_', trim($module)));
    }
}
