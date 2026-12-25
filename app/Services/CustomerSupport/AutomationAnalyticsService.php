<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AnalyticsReportModel;

/**
 * Automation and macro usage analytics from Build 12 audit tables.
 *
 * PHP 7.4.33 compatible.
 */
class AutomationAnalyticsService
{
    /** @var AnalyticsReportModel */
    protected $reportModel;

    /** @var AutomationService */
    protected $automationService;

    public function __construct()
    {
        $this->reportModel = new AnalyticsReportModel();
        $this->automationService = new AutomationService();
    }

    public function isReady()
    {
        return $this->automationService->isReady();
    }

    public function getReports(array $filters)
    {
        $summary = $this->reportModel->automationSummary($filters);
        $macros = $this->reportModel->macroUsageSummary($filters);

        return array(
            'ready' => $this->isReady(),
            'summary' => $summary,
            'macros' => $macros,
            'macro_note' => 'Macro usage is recorded from Build 16 onward in cs_macro_usage. Earlier applications are not reconstructed.'
        );
    }
}
