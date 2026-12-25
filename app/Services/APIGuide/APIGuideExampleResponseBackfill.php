<?php

namespace App\Services\APIGuide;

/**
 * Existing-catalogue response backfill — DISABLED.
 *
 * Previous apply runs mutated ag_responses for imported ERP software.
 * That path is intentionally refused. New ZIP imports still persist
 * examples at initial endpoint creation via APIGuideResponseContractBuilder.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideExampleResponseBackfill
{
    /** @var APIGuideEndpointAwareExampleGenerator */
    protected $generator;

    /** @var APIGuideResponseContractBuilder */
    protected $builder;

    public function __construct(
        APIGuideEndpointAwareExampleGenerator $generator = null,
        APIGuideResponseContractBuilder $builder = null
    ) {
        $this->generator = $generator ?: new APIGuideEndpointAwareExampleGenerator();
        $this->builder = $builder ?: new APIGuideResponseContractBuilder(null, $this->generator);
    }

    /**
     * Always refuses writes. Plan/apply both return disabled metadata only.
     *
     * @param array<int, string>|null $moduleSlugs
     * @param bool $apply
     * @return array<string, mixed>
     */
    public function run($moduleSlugs = null, $apply = false)
    {
        return array(
            'apply' => false,
            'disabled' => true,
            'message' => 'Existing-catalogue response backfill is disabled. '
                . 'ag_responses / ag_parameters are not modified. '
                . 'Use Send in-memory illustrations or NEW ZIP import creation only.',
            'backup_dir' => '',
            'scanned_endpoints' => 0,
            'eligible' => 0,
            'preserved' => 0,
            'updated' => 0,
            'inserted' => 0,
            'skipped_unchanged' => 0,
            'failed' => 0,
            'samples' => array(),
            'by_module' => array(),
            'manual_review' => array(),
            'requested_modules' => is_array($moduleSlugs) ? array_values($moduleSlugs) : null,
            'requested_apply' => (bool) $apply,
        );
    }
}
