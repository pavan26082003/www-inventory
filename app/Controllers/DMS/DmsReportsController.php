<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsReportsModel;

/**
 * Dedicated Reports controller.
 * Step 12: Reports & Export Center.
 * PHP 7.4.33 compatible.
 */
class DmsReportsController extends DmsBaseController
{
    /** @var DmsReportsModel */
    protected $reportsModel;

    protected function reportsModel()
    {
        if (!$this->reportsModel) {
            $this->reportsModel = new DmsReportsModel();
        }
        return $this->reportsModel;
    }

    public function index()
    {
        $denied = $this->requireDmsPermission('dms.reports.view', 'reports_view');
        if ($denied !== null) { return $denied; }
        $catalog = $this->reportsModel()->getReportCatalog();
        $initialKey = !empty($catalog) ? (string) ($catalog[0]['id'] ?? $catalog[0]['key'] ?? 'document_register') : 'document_register';

        $reportPageData = $this->reportsModel()->getPageData($this->collectFilters());
        $viewData = array(
            'page_slug' => 'reports',
            'page_title' => 'Reports & Export Center',
            'module_group' => 'Reports',
            'reportCatalog' => $catalog,
            'initialReport' => $this->reportsModel()->runReport($initialKey, $this->collectFilters()),
            'reportPageData' => $reportPageData,
        );
        $viewData['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            $this->contextualDemoData(),
            $viewData,
            $this->userContext()
        );
        return $this->renderPagePartial('dms/pages/reports', $viewData);
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_data');
            if ($denied !== null) { return $denied; }
            $data = $this->reportsModel()->getPageData($this->collectFilters());
            return $this->jsonSuccess($data, 200, 'Reports data loaded.');
        });
    }

    public function stats()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_stats');
            if ($denied !== null) { return $denied; }
            $data = $this->reportsModel()->getStatsOnly($this->collectFilters());
            return $this->jsonSuccess($data, 200, 'Reports stats loaded.');
        });
    }

    public function catalog()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_catalog');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('reports' => $this->reportsModel()->getReportCatalog()), 200, 'Report catalog loaded.');
        });
    }

    public function history()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_history');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('runs' => $this->reportsModel()->getRecentReportRuns(25, $this->collectFilters())), 200, 'Report run history loaded.');
        });
    }

    public function exports()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_export_history');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('exports' => $this->reportsModel()->getExportHistory(25, $this->collectFilters())), 200, 'Report export history loaded.');
        });
    }

    public function schedules()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_schedules');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('schedules' => $this->reportsModel()->getScheduledReports(25, $this->collectFilters())), 200, 'Scheduled reports loaded.');
        });
    }

    public function run($reportId = null)
    {
        return $this->safeJson(function () use ($reportId) {
            $denied = $this->requireDmsPermission('dms.reports.view', 'reports_run');
            if ($denied !== null) { return $denied; }
            $report = $this->reportsModel()->runReport((string) $reportId, $this->collectFilters());
            if ($report === null) {
                return $this->jsonError('Report not found.', 404);
            }

            return $this->jsonSuccess($report, 200, 'Report generated.');
        });
    }

    public function export($reportId = null)
    {
        $denied = $this->requireDmsPermission('dms.reports.view', 'reports_export');
        if ($denied !== null) { return $denied; }
        $reportId = trim((string) $reportId);
        $filters = $this->collectFilters();
        $format = strtolower(trim((string) ($this->request->getGet('format') ?: 'csv')));
        if (!in_array($format, array('csv', 'json', 'html', 'pdf'), true)) {
            $format = 'csv';
        }
        if ($format === 'pdf') {
            $format = 'html';
        }

        $report = $this->reportsModel()->runReport($reportId, $filters);
        if ($report === null) {
            return $this->response->setStatusCode(404)->setBody('Report not found.');
        }

        $fileName = $this->reportFileName($report, $format);
        if ($format === 'json') {
            $body = $this->reportsModel()->exportReportJson($reportId, $filters);
            return $this->response
                ->setHeader('Content-Type', 'application/json; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->setBody($body);
        }

        if ($format === 'html') {
            $body = $this->reportsModel()->exportReportHtml($reportId, $filters);
            return $this->response
                ->setHeader('Content-Type', 'text/html; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->setBody($body);
        }

        $csv = $this->reportsModel()->exportReportCsv($reportId, $filters);
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
            ->setBody($csv);
    }

    public function schedule()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.reports.schedule', 'reports_schedule');
            if ($denied !== null) { return $denied; }
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            if (!is_array($payload) || empty($payload)) {
                $raw = (string) $this->request->getBody();
                if ($raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $payload = $decoded;
                    }
                }
            }
            if (!is_array($payload)) {
                $payload = array();
            }

            $reportId = trim((string) ($payload['report_id'] ?? $payload['report_key'] ?? $this->request->getGet('report_id')));
            if ($reportId === '') {
                return $this->jsonError('Report is required.', 422);
            }

            $payload['report_id'] = $reportId;
            if (!isset($payload['filters']) || !is_array($payload['filters'])) {
                $payload['filters'] = $this->collectFilters();
            }
            $schedule = $this->reportsModel()->scheduleReport($payload);
            if (isset($schedule['success']) && $schedule['success'] === false) {
                return $this->jsonError((string) ($schedule['message'] ?? 'Unable to schedule report.'), (int) ($schedule['status'] ?? 400));
            }

            return $this->jsonSuccess($schedule, 200, 'Report scheduled successfully.');
        });
    }

    protected function collectFilters()
    {
        $context = $this->userContext();

        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'module' => trim((string) $this->request->getGet('module')),
            'document_type' => trim((string) $this->request->getGet('document_type')),
            'status' => trim((string) $this->request->getGet('status')),
            'document_scope' => trim((string) $this->request->getGet('document_scope')),
            'lifecycle_status' => trim((string) $this->request->getGet('lifecycle_status')),
            'workflow_status' => trim((string) $this->request->getGet('workflow_status')),
            'approval_status' => trim((string) $this->request->getGet('approval_status')),
            'security_level' => trim((string) $this->request->getGet('security_level')),
            'retention_status' => trim((string) $this->request->getGet('retention_status')),
            'compliance_area' => trim((string) $this->request->getGet('compliance_area')),
            'from_date' => trim((string) $this->request->getGet('from_date')),
            'to_date' => trim((string) $this->request->getGet('to_date')),
            // Security scope is always server-derived. Query-string values cannot expand access.
            'user_id' => (int) ($context['user_id'] ?? 0),
            'user_email' => (string) ($context['email'] ?? ''),
            'brand_id' => (int) ($context['brand_id'] ?? 0),
            'branch_id' => (int) ($context['branch_id'] ?? 0),
            'department_id' => (int) ($context['department_id'] ?? 0),
            'department_name' => (string) ($context['department_name'] ?? ''),
            'actor_role' => (string) ($context['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($context['is_admin']),
            'role_keys' => (array) ($context['role_keys'] ?? array()),
            'module_codes' => (array) ($context['module_codes'] ?? $context['allowed_modules'] ?? array()),
            'team_ids' => (array) ($context['team_ids'] ?? array()),
            'team_names' => (array) ($context['team_names'] ?? array()),
            'strict_actor_scope' => true,
        );
    }

    protected function reportFileName(array $report, $format)
    {
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) ($report['name'] ?? 'dms-report')));
        $slug = trim((string) $slug, '-');
        if ($slug === '') {
            $slug = 'dms-report';
        }
        return $slug . '-' . date('Ymd-His') . '.' . $format;
    }
}
