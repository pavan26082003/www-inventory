<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class AnalyticsApiController extends AnalyticsController
{

    public function export()
    {
        if (!$this->canCustomerSupport('analytics.export')) {
            return redirect()->to(site_url('customer-support/analytics'))
                ->with('customer_support_error', 'Access denied.');
        }

        $this->requireCustomerSupportBrandId();

        $analytics = new AnalyticsService();
        $input = $this->overlaySavedReportInput($this->request->getGet() ?: array());
        $filters = $analytics->normalize($input);
        $modules = $analytics->modules();
        $tabs = $this->visibleTabs($modules);
        $tab = trim((string) (isset($input['tab']) ? $input['tab'] : ''));
        if (!in_array($tab, $tabs, true)) {
            $tab = 'overview';
        }

        try {
            $payload = $this->tabPayload($tab, $filters, $modules, $analytics);
            $csv = $this->buildCsv($tab, $payload, $filters);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Analytics export error: ' . $e->getMessage());
            return redirect()->to($this->tabUrl($tab, $filters))
                ->with('customer_support_error', $this->publicAnalyticsError($e, 'Unable to load report.'));
        }

        $filename = 'cs-analytics-' . $tab . '-' . date('Ymd-His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    public function saveReport()
    {
        if (!$this->canCustomerSupport('analytics.custom_report')) {
            return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $service = new CustomReportService();
            $post = $this->request->getPost() ?: array();
            $id = !empty($post['id']) ? (int) $post['id'] : 0;

            if ($id > 0) {
                $existing = $service->getReport($id);
                if (!$existing || !$service->canAccess(
                    $existing,
                    $this->actorId(),
                    $this->canCustomerSupport('analytics.admin')
                )) {
                    return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                        ->with('customer_support_error', 'You do not have access to this report.');
                }
                if ((string) $existing['owner_user_id'] !== (string) $this->actorId()
                    && !$this->canCustomerSupport('analytics.admin')
                ) {
                    return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                        ->with('customer_support_error', 'You do not have access to this report.');
                }
            }

            $savedId = $service->save($post, $this->actorId());
            return redirect()->to(site_url('customer-support/analytics?tab=custom&report_id=' . (int) $savedId))
                ->with('customer_support_success', 'Custom report saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Analytics save report error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                ->with('customer_support_error', $this->publicAnalyticsError($e, 'Unable to load report.'));
        }
    }

    public function deleteReport($id)
    {
        if (!$this->canCustomerSupport('analytics.custom_report')) {
            return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $service = new CustomReportService();
            $report = $service->getReport($id);
            if (!$report) {
                return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                    ->with('customer_support_error', 'You do not have access to this report.');
            }

            $isOwner = (string) $report['owner_user_id'] === (string) $this->actorId();
            if (!$isOwner && !$this->canCustomerSupport('analytics.admin')) {
                return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                    ->with('customer_support_error', 'You do not have access to this report.');
            }

            $service->delete($id, $this->actorId());
            return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                ->with('customer_support_success', 'Custom report deleted.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Analytics delete report error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/analytics?tab=custom'))
                ->with('customer_support_error', 'Unable to load report.');
        }
    }
}
