<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class AutomationApiController extends AutomationController
{

    public function saveRule()
    {
        if (!$this->canCustomerSupport('automation.manage')) {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $conditionsRaw = (string) $this->request->getPost('conditions_json');
            $actionsRaw = (string) $this->request->getPost('actions_json');
            $conditions = json_decode($conditionsRaw, true);
            $actions = json_decode($actionsRaw, true);
            if (!is_array($conditions)) {
                $conditions = array();
            }
            if (!is_array($actions)) {
                $actions = array();
            }

            $ruleId = (new AutomationService())->saveRule(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'name' => $this->request->getPost('name'),
                    'event' => $this->request->getPost('event'),
                    'description' => $this->request->getPost('description'),
                    'priority' => (int) $this->request->getPost('priority'),
                    'enabled' => $this->request->getPost('enabled') ? 1 : 0
                ),
                $conditions,
                $actions,
                $this->actorId()
            );

            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_success', 'Automation rule #' . $ruleId . ' saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Automation Save Rule Error: ' . $e->getMessage());
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function toggleRule($ruleId)
    {
        if (!$this->canCustomerSupport('automation.manage') || strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $enabled = (string) $this->request->getPost('enabled') === '1';
            (new AutomationService())->setRuleEnabled((int) $ruleId, $enabled, $this->actorId());
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_success', $enabled ? 'Automation rule enabled.' : 'Automation rule disabled.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function duplicateRule($ruleId)
    {
        if (!$this->canCustomerSupport('automation.manage') || strtolower($this->request->getMethod()) !== 'post') {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $copyId = (new AutomationService())->duplicateRule((int) $ruleId, $this->actorId());
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_success', 'Disabled copy #' . $copyId . ' created. It will not run until you enable it.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function previewRule($ruleId)
    {
        if (!$this->canCustomerSupport('automation.view') || strtolower($this->request->getMethod()) !== 'post') {
            return $this->response->setStatusCode(403)->setJSON(array('success' => false, 'message' => 'Access denied.'));
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = (new AutomationService())->previewRule((int) $ruleId, (string) $this->request->getPost('ticket_number'));
            return $this->response->setJSON(array('success' => true) + $result);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function deleteRule($ruleId)
    {
        if (!$this->canCustomerSupport('automation.manage')) {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new AutomationService())->deleteRule((int) $ruleId, $this->actorId());
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_success', 'Automation rule deleted.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveMacro()
    {
        if (!$this->canCustomerSupport('macro.manage')) {
            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $actions = json_decode((string) $this->request->getPost('actions_json'), true);
            if (!is_array($actions)) {
                $actions = array();
            }

            $macroId = (new MacroService())->saveMacro(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'name' => $this->request->getPost('name'),
                    'description' => $this->request->getPost('description'),
                    'status' => $this->request->getPost('status'),
                    'visibility' => $this->request->getPost('visibility')
                ),
                $actions,
                $this->actorId()
            );

            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_success', 'Macro #' . $macroId . ' saved.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteMacro($macroId)
    {
        if (!$this->canCustomerSupport('macro.manage')) {
            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new MacroService())->deleteMacro((int) $macroId, $this->actorId());
            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_success', 'Macro deleted.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=macros'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function applyMacro($ticketId)
    {
        if (!$this->canCustomerSupport('macro.apply')
            || !$this->authorizationService->canAccessTicket($ticketId)
        ) {
            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketId)))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = (new MacroService())->applyMacro(
                (int) $this->request->getPost('macro_id'),
                (string) $ticketId,
                array(
                    'public_reply' => (string) $this->request->getPost('public_reply')
                ),
                $this->actorId()
            );

            $key = !empty($result['success']) ? 'customer_support_success' : 'customer_support_error';
            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketId)))
                ->with($key, isset($result['message']) ? $result['message'] : 'Macro finished.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketId)))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveView()
    {
        if (!$this->canCustomerSupport('saved_view.manage')) {
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $filters = json_decode((string) $this->request->getPost('filters_json'), true);
            if (!is_array($filters)) {
                $filters = array();
            }

            (new SavedViewService())->saveTicketView(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'view_name' => $this->request->getPost('view_name'),
                    'visibility' => $this->request->getPost('visibility'),
                    'is_default' => $this->request->getPost('is_default') ? 1 : 0,
                    'filters' => $filters
                ),
                $this->personId()
            );

            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_success', 'Saved view stored.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteView($viewId)
    {
        if (!$this->canCustomerSupport('saved_view.manage')) {
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new SavedViewService())->deleteView((int) $viewId);
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_success', 'Saved view deleted.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/tickets'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function runWorker()
    {
        if (!$this->canCustomerSupport('automation.run')) {
            return redirect()->to(site_url('customer-support/automation?tab=history'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            $result = (new AutomationService())->processTimeRules(50);
            if (!empty($result['overlap_skipped'])) {
                return redirect()->to(site_url('customer-support/automation?tab=history'))
                    ->with('customer_support_error', 'Another automation worker is already running.');
            }
            $message = 'Time automation processed: '
                . (int) $result['processed'] . ' candidates, '
                . (int) $result['matched'] . ' matched, '
                . (int) $result['failed'] . ' failed.';
            return redirect()->to(site_url('customer-support/automation?tab=history'))
                ->with('customer_support_success', $message);
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/automation?tab=history'))
                ->with('customer_support_error', $e->getMessage());
        }
    }
}
