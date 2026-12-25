<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaEscalationModel;
use App\Models\CustomerSupport\SlaModel;

/**
 * Build 13 SLA escalation execution.
 *
 * This service does NOT contain a rules engine. It maps an SLA transition onto
 * the services that already own each operation:
 *
 *   ESCALATE_TEAM      -> AssignmentService (manual or automatic assignment)
 *   INCREASE_PRIORITY  -> TicketService::updatePriority
 *   ADD_INTERNAL_NOTE  -> TicketService::addInternalNote
 *   TRIGGER_AUTOMATION -> Build 12 AutomationService event
 *   NOTIFY_MANAGER     -> audited only; no notification service exists yet
 *
 * Every action is isolated. A failing escalation action is logged into the
 * existing SLA history and never rolls back a valid SLA state transition.
 *
 * PHP 7.4.33 compatible.
 */
class SlaEscalationService
{
    const EVENT_ESCALATION_RUN = 'SLA_ESCALATION_RUN';
    const EVENT_ESCALATION_FAILED = 'SLA_ESCALATION_FAILED';

    /** @var SlaEscalationModel */
    protected $model;

    /** @var SlaModel */
    protected $slaModel;

    public function __construct()
    {
        $this->model = new SlaEscalationModel();
        $this->slaModel = new SlaModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function listPauseRules($activeOnly = false)
    {
        return $this->model->listPauseRules($activeOnly);
    }

    public function savePauseRule(array $data, $actorId = null)
    {
        return $this->model->savePauseRule($data, $actorId);
    }

    public function deletePauseRule($ruleId, $actorId = null)
    {
        return $this->model->softDeletePauseRule($ruleId, $actorId);
    }

    public function listEscalationRules($activeOnly = false)
    {
        return $this->model->listEscalationRules($activeOnly);
    }

    public function saveEscalationRule(array $data, array $actions, $actorId = null)
    {
        return $this->model->saveEscalationRule($data, $actions, $actorId);
    }

    public function deleteEscalationRule($ruleId, $actorId = null)
    {
        return $this->model->softDeleteEscalationRule($ruleId, $actorId);
    }

    /**
     * Run every matching escalation rule for one SLA transition.
     *
     * @param array $ticket
     * @param array $metrics cs_ticket_sla_metrics row
     * @param string $triggerState AT_RISK | BREACHED
     * @param string $metric FIRST_RESPONSE | NEXT_RESPONSE | RESOLUTION
     * @param array $context
     * @return array summary
     */
    public function runEscalation(
        array $ticket,
        array $metrics,
        $triggerState,
        $metric,
        array $context = array()
    ) {
        $summary = array(
            'rules' => 0,
            'actions_completed' => 0,
            'actions_failed' => 0
        );

        if (!$this->isReady()) {
            return $summary;
        }

        $ticketNumber = isset($ticket['ticket_number'])
            ? (string) $ticket['ticket_number']
            : '';

        if ($ticketNumber === '') {
            return $summary;
        }

        $rules = $this->model->findEscalationRules(
            $triggerState,
            $metric,
            isset($metrics['sla_policy_id']) ? (int) $metrics['sla_policy_id'] : null
        );

        foreach ($rules as $rule) {
            $summary['rules']++;

            foreach ($rule['actions'] as $action) {
                try {
                    $outcome = $this->executeAction(
                        $action,
                        $ticket,
                        $metrics,
                        $triggerState,
                        $metric,
                        $context
                    );

                    $summary['actions_completed']++;

                    $this->audit(
                        $ticket,
                        $metrics,
                        self::EVENT_ESCALATION_RUN,
                        'SLA escalation "' . $rule['name'] . '" ran '
                        . $action['action_type'] . '.',
                        array(
                            'rule_id' => (int) $rule['id'],
                            'rule_name' => $rule['name'],
                            'trigger_state' => $triggerState,
                            'metric' => $metric,
                            'action_type' => $action['action_type'],
                            'outcome' => $outcome
                        )
                    );
                } catch (\Throwable $e) {
                    $summary['actions_failed']++;

                    log_message(
                        'error',
                        'Customer Support SLA escalation action failed ['
                        . $ticketNumber . ' / ' . $action['action_type'] . ']: '
                        . $e->getMessage()
                    );

                    $this->audit(
                        $ticket,
                        $metrics,
                        self::EVENT_ESCALATION_FAILED,
                        'SLA escalation "' . $rule['name'] . '" could not run '
                        . $action['action_type'] . '. The SLA state is unchanged.',
                        array(
                            'rule_id' => (int) $rule['id'],
                            'rule_name' => $rule['name'],
                            'trigger_state' => $triggerState,
                            'metric' => $metric,
                            'action_type' => $action['action_type'],
                            'error' => $e->getMessage()
                        )
                    );
                }
            }
        }

        return $summary;
    }

    /**
     * Delegate to the service that already owns the operation.
     */
    protected function executeAction(
        array $action,
        array $ticket,
        array $metrics,
        $triggerState,
        $metric,
        array $context
    ) {
        $type = strtoupper(trim((string) $action['action_type']));
        $ticketNumber = (string) $ticket['ticket_number'];
        $value = isset($action['action_value']) ? (string) $action['action_value'] : '';
        $decoded = json_decode($value, true);

        if (!is_array($decoded)) {
            $decoded = array('value' => $value);
        }

        switch ($type) {
            case SlaEscalationModel::ACTION_ESCALATE_TEAM:
                return $this->escalateTeam($ticketNumber, $decoded);

            case SlaEscalationModel::ACTION_INCREASE_PRIORITY:
                return $this->increasePriority($ticketNumber, $ticket, $decoded);

            case SlaEscalationModel::ACTION_ADD_INTERNAL_NOTE:
                $note = isset($decoded['message']) && trim((string) $decoded['message']) !== ''
                    ? (string) $decoded['message']
                    : 'SLA escalation: ' . $metric . ' is ' . $triggerState . '.';

                (new TicketService())->addInternalNote($ticketNumber, $note, array());

                return 'Internal note added.';

            case SlaEscalationModel::ACTION_TRIGGER_AUTOMATION:
                $eventKey = isset($decoded['event']) && trim((string) $decoded['event']) !== ''
                    ? (string) $decoded['event']
                    : ($triggerState === SlaEscalationModel::TRIGGER_BREACHED
                        ? 'sla.breached'
                        : 'sla.at_risk');

                AutomationService::dispatch(
                    $eventKey,
                    $ticketNumber,
                    array_merge(
                        array(
                            'sla_state' => isset($metrics['sla_state'])
                                ? (string) $metrics['sla_state']
                                : '',
                            'metric' => $metric
                        ),
                        $context
                    )
                );

                return 'Build 12 automation event ' . $eventKey . ' dispatched.';

            case SlaEscalationModel::ACTION_NOTIFY_MANAGER:
                NotificationService::emit(
                    'escalation.triggered',
                    $ticketNumber,
                    array(
                        'transition_key' => 'NOTIFY_MANAGER:' . $metric,
                        'message' => 'SLA escalation requires manager attention on ' . $ticketNumber . '.'
                    )
                );
                return 'Manager notification requested through NotificationService.';

            default:
                throw new \InvalidArgumentException(
                    'Unsupported SLA escalation action: ' . $type
                );
        }
    }

    /**
     * AssignmentService owns team and agent assignment. The SLA engine never
     * writes assignment columns directly.
     */
    protected function escalateTeam($ticketNumber, array $decoded)
    {
        $teamId = isset($decoded['team_id']) ? trim((string) $decoded['team_id']) : '';
        $memberId = isset($decoded['member_id']) ? trim((string) $decoded['member_id']) : '';

        if ($teamId === '') {
            throw new \InvalidArgumentException('ESCALATE_TEAM requires team_id.');
        }

        $assignment = new AssignmentService();

        if ($memberId !== '') {
            $result = $assignment->manualAssignTicket($ticketNumber, $teamId, $memberId);
        } else {
            $rule = isset($decoded['assignment_rule']) && trim((string) $decoded['assignment_rule']) !== ''
                ? (string) $decoded['assignment_rule']
                : 'least_open';

            $result = $assignment->autoAssignTicket($ticketNumber, $teamId, $rule);
        }

        if (empty($result['success'])) {
            throw new \RuntimeException(
                isset($result['message']) ? $result['message'] : 'Escalation assignment failed.'
            );
        }

        return isset($result['message']) ? $result['message'] : 'Ticket escalated.';
    }

    /**
     * TicketService owns priority changes, including its own audit trail and
     * Build 12 ticket.priority_changed event.
     */
    protected function increasePriority($ticketNumber, array $ticket, array $decoded)
    {
        $ladder = array('Low', 'Medium', 'High', 'Critical');

        $target = isset($decoded['priority']) ? trim((string) $decoded['priority']) : '';

        if ($target === '' || !in_array($target, $ladder, true)) {
            $current = isset($ticket['priority']) ? trim((string) $ticket['priority']) : '';
            $index = array_search($current, $ladder, true);

            if ($index === false) {
                $target = 'High';
            } elseif ($index >= count($ladder) - 1) {
                return 'Priority already at Critical.';
            } else {
                $target = $ladder[$index + 1];
            }
        }

        $result = (new TicketService())->updatePriority(
            $ticketNumber,
            $target,
            'SLA Escalation'
        );

        if (is_array($result) && isset($result['success']) && empty($result['success'])) {
            throw new \RuntimeException(
                isset($result['message']) ? $result['message'] : 'Priority escalation failed.'
            );
        }

        return 'Priority set to ' . $target . '.';
    }

    protected function audit(
        array $ticket,
        array $metrics,
        $eventType,
        $description,
        array $metadata = array()
    ) {
        $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;

        if ($ticketId <= 0) {
            return;
        }

        try {
            $this->slaModel->insertSlaEvent(
                $ticketId,
                isset($metrics['ticket_sla_id']) && $metrics['ticket_sla_id'] !== null
                    ? (int) $metrics['ticket_sla_id']
                    : null,
                $eventType,
                array_merge(array('build' => 13), $metadata)
            );

            $this->slaModel->insertTicketActivity(
                $ticketId,
                'ticket.sla_' . strtolower($eventType),
                $description,
                array_merge(array('sla_event_type' => $eventType), $metadata)
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA escalation audit error: ' . $e->getMessage()
            );
        }
    }
}
