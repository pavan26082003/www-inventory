<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class SlaApiController extends SlaManagementController
{
    /**
     * @return bool
     */
    public static function calendarReady()
    {
        return (new \App\Models\CustomerSupport\BusinessCalendarModel())->isReady();
    }

    /**
     * @return array
     */
    public static function calendarBoard()
    {
        $model = new \App\Models\CustomerSupport\BusinessCalendarModel();
        $calendars = $model->listCalendars(false);
        $details = array();
        foreach ($calendars as $calendar) {
            $calendarId = (int) $calendar['id'];
            $details[$calendarId] = array(
                'hours' => $model->getHours($calendarId),
                'holidays' => $model->getHolidays($calendarId),
                'closures' => $model->getClosures($calendarId, false)
            );
        }

        return array(
            'calendars' => $calendars,
            'details' => $details
        );
    }

    public function savePolicy()
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $targets = array();

            foreach (SlaPolicyModel::metrics() as $metric) {
                $field = strtolower($metric);
                $minutes = (int) $this->request->getPost($field . '_minutes');

                if ($minutes <= 0) {
                    continue;
                }

                $warning = $this->request->getPost($field . '_warning_minutes');

                $targets[$metric] = array(
                    'target_minutes' => $minutes,
                    'warning_minutes' => $warning !== null && trim((string) $warning) !== ''
                        ? (int) $warning
                        : null
                );
            }

            $scopes = array();

            foreach (SlaPolicyModel::scopeTypes() as $scopeType) {
                $values = $this->request->getPost('scope_' . strtolower($scopeType));

                if (!is_array($values)) {
                    $values = $values !== null && trim((string) $values) !== ''
                        ? array($values)
                        : array();
                }

                if (!empty($values)) {
                    $scopes[$scopeType] = $values;
                }
            }

            $policyId = (new SlaPolicyService())->savePolicy(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'name' => $this->request->getPost('name'),
                    'description' => $this->request->getPost('description'),
                    'status' => $this->request->getPost('status'),
                    'business_calendar_id' => (int) $this->request->getPost('business_calendar_id'),
                    'timing_mode' => $this->request->getPost('timing_mode'),
                    'priority_order' => (int) $this->request->getPost('priority_order'),
                    'warning_minutes' => (int) $this->request->getPost('warning_minutes'),
                    'escalation_minutes' => (int) $this->request->getPost('escalation_minutes')
                ),
                $targets,
                $scopes,
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_success', 'SLA policy #' . $policyId . ' saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA policy save error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deletePolicy($policyId)
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new SlaPolicyService())->deletePolicy((int) $policyId, $this->actorId());

            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_success', 'SLA policy deactivated.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('policies'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveCalendar()
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $hours = array();

            for ($day = 0; $day <= 6; $day++) {
                $hours[] = array(
                    'day_of_week' => $day,
                    'is_working' => $this->request->getPost('day_' . $day . '_working') ? 1 : 0,
                    'start_time' => $this->request->getPost('day_' . $day . '_start'),
                    'end_time' => $this->request->getPost('day_' . $day . '_end'),
                    'start_time_2' => $this->request->getPost('day_' . $day . '_start_2'),
                    'end_time_2' => $this->request->getPost('day_' . $day . '_end_2')
                );
            }

            $calendarId = (new BusinessCalendarModel())->saveCalendar(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'name' => $this->request->getPost('name'),
                    'description' => $this->request->getPost('description'),
                    'time_zone' => $this->request->getPost('time_zone'),
                    'status' => $this->request->getPost('status'),
                    'is_default' => $this->request->getPost('is_default') ? 1 : 0,
                    'hours' => $hours
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_success', 'Business calendar #' . $calendarId . ' saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA calendar save error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteCalendar($calendarId)
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new BusinessCalendarModel())->softDeleteCalendar(
                (int) $calendarId,
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_success', 'Business calendar removed.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('business-hours'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveHoliday()
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new BusinessCalendarModel())->saveHoliday(
                array(
                    'calendar_id' => (int) $this->request->getPost('calendar_id'),
                    'holiday_date' => $this->request->getPost('holiday_date'),
                    'name' => $this->request->getPost('name'),
                    'is_full_day' => $this->request->getPost('is_full_day') ? 1 : 0,
                    'start_time' => $this->request->getPost('start_time'),
                    'end_time' => $this->request->getPost('end_time')
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_success', 'Holiday saved.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteHoliday($holidayId)
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new BusinessCalendarModel())->deleteHoliday((int) $holidayId);

            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_success', 'Holiday removed.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveClosure()
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new BusinessCalendarModel())->saveClosure(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'calendar_id' => (int) $this->request->getPost('calendar_id'),
                    'name' => $this->request->getPost('name'),
                    'starts_at' => $this->request->getPost('starts_at'),
                    'ends_at' => $this->request->getPost('ends_at'),
                    'status' => $this->request->getPost('status')
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_success', 'Non-working period saved.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteClosure($closureId)
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new BusinessCalendarModel())->deleteClosure((int) $closureId);

            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_success', 'Non-working period removed.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('holidays'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function savePauseRule()
    {
        if (!$this->canCustomerSupport('sla.escalation_manage')) {
            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $status = trim((string) $this->request->getPost('ticket_status'));

            if (!in_array($status, $this->lifecycleStatuses(), true)) {
                throw new \InvalidArgumentException(
                    'Pause rules can only target an existing ticket lifecycle status.'
                );
            }

            (new SlaEscalationService())->savePauseRule(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'sla_policy_id' => (int) $this->request->getPost('sla_policy_id'),
                    'ticket_status' => $status,
                    'label' => $this->request->getPost('label'),
                    'pause_first_response' => $this->request->getPost('pause_first_response') ? 1 : 0,
                    'pause_next_response' => $this->request->getPost('pause_next_response') ? 1 : 0,
                    'pause_resolution' => $this->request->getPost('pause_resolution') ? 1 : 0,
                    'status' => $this->request->getPost('status')
                ),
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_success', 'Pause rule saved.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deletePauseRule($ruleId)
    {
        if (!$this->canCustomerSupport('sla.escalation_manage')) {
            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new SlaEscalationService())->deletePauseRule((int) $ruleId, $this->actorId());

            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_success', 'Pause rule removed.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('pause-rules'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveEscalation()
    {
        if (!$this->canCustomerSupport('sla.escalation_manage')) {
            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            $actions = json_decode((string) $this->request->getPost('actions_json'), true);

            if (!is_array($actions)) {
                $actions = array();
            }

            $ruleId = (new SlaEscalationService())->saveEscalationRule(
                array(
                    'id' => (int) $this->request->getPost('id'),
                    'sla_policy_id' => (int) $this->request->getPost('sla_policy_id'),
                    'name' => $this->request->getPost('name'),
                    'description' => $this->request->getPost('description'),
                    'metric' => $this->request->getPost('metric'),
                    'trigger_state' => $this->request->getPost('trigger_state'),
                    'priority_order' => (int) $this->request->getPost('priority_order'),
                    'status' => $this->request->getPost('status')
                ),
                $actions,
                $this->actorId()
            );

            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_success', 'Escalation rule #' . $ruleId . ' saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA escalation save error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteEscalation($ruleId)
    {
        if (!$this->canCustomerSupport('sla.escalation_manage')) {
            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();
            (new SlaEscalationService())->deleteEscalationRule((int) $ruleId, $this->actorId());

            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_success', 'Escalation rule removed.');
        } catch (\Throwable $e) {
            return redirect()->to($this->tabUrl('escalations'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function runWorker()
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to($this->tabUrl('overview'))
                ->with('customer_support_error', 'Access denied.');
        }

        $worker = new SlaWorkerService();

        try {
            $this->requireCustomerSupportBrandId();

            /*
             * Same service the CLI worker uses, so both entry points share one
             * implementation. Only the limits differ: a web request gets a
             * smaller pass so the button always returns quickly, while the
             * scheduled command processes the full backlog.
             */
            $result = $worker->run(
                array(
                    'max_adoptions' => 50,
                    'max_evaluations' => 100,
                    'batch_size' => 50
                )
            );

            $message = 'SLA worker finished: ' . (int) $result['adopted'] . ' adopted, '
                . (int) $result['evaluated'] . ' evaluated, '
                . (int) $result['transitions'] . ' transition(s).';

            if ((int) $result['error_count'] > 0) {
                return redirect()->to($this->tabUrl('overview'))
                    ->with(
                        'customer_support_error',
                        $message . ' ' . (int) $result['error_count']
                        . ' ticket(s) could not be processed and were logged.'
                    );
            }

            return redirect()->to($this->tabUrl('overview'))
                ->with('customer_support_success', $message);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support SLA worker UI error: ' . $e->getMessage());

            return redirect()->to($this->tabUrl('overview'))
                ->with(
                    'customer_support_error',
                    'The SLA worker could not run: '
                    . $worker->sanitizeMessage($e->getMessage())
                );
        }
    }

    public function recalculateTicket($ticketNumber)
    {
        if (!$this->canCustomerSupport('sla.manage')) {
            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketNumber)))
                ->with('customer_support_error', 'Access denied.');
        }

        try {
            $this->requireCustomerSupportBrandId();

            if (!$this->authorizationService->canAccessTicket($ticketNumber)) {
                throw new \RuntimeException('Access denied for this ticket.');
            }

            $done = (new TicketSlaService())->recalculateTicket((string) $ticketNumber);

            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketNumber)))
                ->with(
                    $done ? 'customer_support_success' : 'customer_support_error',
                    $done
                        ? 'Advanced SLA recalculated for this ticket.'
                        : 'No SLA policy matched this ticket, so nothing was recalculated.'
                );
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/tickets/' . rawurlencode($ticketNumber)))
                ->with('customer_support_error', $e->getMessage());
        }
    }
}
