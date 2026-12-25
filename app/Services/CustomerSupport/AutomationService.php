<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AutomationModel;
use App\Models\CustomerSupport\TicketModel;
use App\Models\CustomerSupport\ProcessingClaimModel;

/**
 * Build 12 Automation engine.
 *
 * Reuses TicketLifecycleService, AssignmentService, TicketService.
 * Failures are isolated and never roll back the original ticket action.
 * PHP 7.4.33 compatible.
 */
class AutomationService
{
    const MAX_DEPTH = 3;

    /** @var AutomationModel */
    protected $model;

    /** @var TicketModel */
    protected $ticketModel;

    /** @var int */
    protected static $depth = 0;

    /** @var array */
    protected static $executedKeys = array();

    public function __construct()
    {
        $this->model = new AutomationModel();
        $this->ticketModel = new TicketModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function getPageData()
    {
        return array(
            'ready' => $this->isReady(),
            'automationRules' => $this->model->listRules(false),
            'automationRuns' => $this->model->listRuns(75, 0),
            'automationEvents' => $this->supportedEvents(),
            'automationFields' => $this->supportedFields(),
            'automationOperators' => $this->supportedOperators(),
            'automationActionTypes' => $this->supportedActionTypes()
        );
    }

    public function supportedEvents()
    {
        return array(
            'ticket.created',
            'ticket.status_changed',
            'ticket.priority_changed',
            'ticket.assigned',
            'ticket.reassigned',
            'ticket.unassigned',
            'ticket.customer_replied',
            'ticket.agent_replied',
            'time.unresolved_hours',
            'time.pending_customer_hours',
            'time.no_agent_reply_hours',
            'time.sla_breached',

            /*
             * Build 13 Advanced SLA events. The Build 12 schema already stores
             * event as a generic key, so no schema change is required: these
             * are only added to the supported-event catalogue.
             */
            'sla.at_risk',
            'sla.breached',
            'sla.paused',
            'sla.resumed',
            'sla.completed',
            'sla.first_response_breached',
            'sla.next_response_breached',
            'sla.resolution_breached',

            /*
             * Build 15 CSAT events. Stored as generic event keys on the
             * existing Build 12 schema. CSAT never owns assignment, notes,
             * priority or lifecycle actions.
             */
            'csat.survey_created',
            'csat.survey_submitted',
            'csat.low_rating',
            'csat.positive_rating',
            'csat.expired'
        );
    }

    public function supportedFields()
    {
        return array(
            'status', 'priority', 'source', 'product_id', 'team_id',
            'assigned_person_id', 'customer_id', 'customer_company_id',
            'category', 'subcategory', 'created_age_hours', 'updated_age_hours',
            'sla_state', 'rating', 'csat_classification',
            'source_module', 'record_type'
        );
    }

    public function supportedOperators()
    {
        return array(
            'equals', 'not_equals', 'in', 'not_in', 'contains', 'not_contains',
            'is_empty', 'is_not_empty', 'greater_than', 'less_than'
        );
    }

    public function supportedActionTypes()
    {
        return array(
            'assign_team',
            'assign_agent',
            'auto_assign',
            'escalate_to_team',
            'change_status',
            'change_priority',
            'add_internal_note',
            'add_kb_suggestion_note',
            'send_notification'
        );
    }

    public function getRuleDetail($ruleId)
    {
        $rule = $this->model->getRule($ruleId);
        if (!$rule) {
            return null;
        }
        $rule['conditions'] = $this->model->getConditions($ruleId);
        $rule['actions'] = $this->model->getActions($ruleId);
        return $rule;
    }

    public function saveRule(array $rule, array $conditions, array $actions, $actorId = null)
    {
        $this->assertRulePayload($rule, $conditions, $actions);

        return $this->model->saveRule($rule, $conditions, $actions, $actorId);
    }

    public function setRuleEnabled($ruleId, $enabled, $actorId = null)
    {
        return $this->model->setEnabled($ruleId, $enabled, $actorId);
    }

    public function duplicateRule($ruleId, $actorId = null)
    {
        return $this->model->duplicateRule($ruleId, $actorId);
    }

    /**
     * Condition check only. Does not assign, notify, note, or write a run.
     *
     * @param int $ruleId
     * @param string $ticketNumber
     * @return array
     */
    public function previewRule($ruleId, $ticketNumber)
    {
        $rule = $this->model->getRule($ruleId);
        if (!$rule) {
            throw new \RuntimeException('Automation rule was not found.');
        }

        $ticketNumber = trim((string) $ticketNumber);
        $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
        if (!$ticket) {
            throw new \InvalidArgumentException('Ticket was not found in this brand.');
        }

        $conditions = $this->model->getConditions($ruleId);
        $actions = $this->model->getActions($ruleId);
        $matched = $this->conditionsMatch($conditions, $ticket, array());
        $planned = array();
        foreach ($actions as $action) {
            $planned[] = isset($action['action_type']) ? (string) $action['action_type'] : '';
        }

        return array(
            'matched' => $matched,
            'executed' => false,
            'enabled' => !empty($rule['enabled']),
            'ticket_number' => $ticketNumber,
            'planned_actions' => $planned
        );
    }

    public function deleteRule($ruleId, $actorId = null)
    {
        return $this->model->softDeleteRule($ruleId, $actorId);
    }

    public function listRuns($limit = 75)
    {
        return $this->model->listRuns($limit, 0);
    }

    /**
     * Central event entry point used by existing ticket services.
     *
     * @param string $eventKey
     * @param string $ticketNumber
     * @param array $context
     * @return array
     */
    public function handleEvent($eventKey, $ticketNumber, array $context = array())
    {
        $eventKey = trim((string) $eventKey);
        $ticketNumber = trim((string) $ticketNumber);

        if ($eventKey === '' || $ticketNumber === '' || !$this->isReady()) {
            return array('success' => false, 'skipped' => true);
        }

        if (self::$depth >= self::MAX_DEPTH) {
            log_message('info', 'Customer Support Automation depth limit for ' . $eventKey . ' / ' . $ticketNumber);
            return array('success' => false, 'skipped' => true, 'message' => 'Automation depth limit reached.');
        }

        self::$depth++;
        $correlationId = isset($context['correlation_id'])
            ? (string) $context['correlation_id']
            : bin2hex(random_bytes(8));

        $summary = array(
            'success' => true,
            'event' => $eventKey,
            'ticket_number' => $ticketNumber,
            'correlation_id' => $correlationId,
            'rules_matched' => 0,
            'rules_completed' => 0,
            'rules_failed' => 0
        );

        try {
            $ticket = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
            if (!$ticket) {
                return array('success' => false, 'message' => 'Ticket not found for automation.');
            }

            $rules = $this->model->listRulesForEvent($eventKey, true);
            foreach ($rules as $rule) {
                $dedupeKey = $correlationId . ':' . (int) $rule['id'] . ':' . $ticketNumber . ':' . $eventKey;
                if (isset(self::$executedKeys[$dedupeKey])) {
                    continue;
                }
                self::$executedKeys[$dedupeKey] = true;

                $result = $this->evaluateAndRunRule($rule, $ticket, $eventKey, $context, $correlationId, 'EVENT');
                if (!empty($result['matched'])) {
                    $summary['rules_matched']++;
                }
                if (!empty($result['completed'])) {
                    $summary['rules_completed']++;
                }
                if (!empty($result['failed'])) {
                    $summary['rules_failed']++;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Automation handleEvent Error: ' . $e->getMessage());
            $summary['success'] = false;
            $summary['message'] = 'Automation processing failed.';
        }

        self::$depth--;
        return $summary;
    }

    /**
     * Time-based worker entry.
     *
     * @param int $limit
     * @return array
     */
    public function processTimeRules($limit = 50)
    {
        $health = new WorkerHealthService();
        $runId = 0;
        $limit = max(1, min(200, (int) $limit));

        try {
            $runId = $health->start('automation');

            if (!$this->isReady()) {
                $health->finish($runId, 'WARNING', array(), 'Automation tables are not ready.');
                return array('success' => false, 'processed' => 0, 'matched' => 0, 'failed' => 0);
            }

            $processed = 0;
            $matched = 0;
            $failed = 0;
            $claimSkipped = 0;
            $rules = $this->model->listRules(true);

            foreach ($rules as $rule) {
                $event = isset($rule['event']) ? (string) $rule['event'] : '';
                if (strpos($event, 'time.') !== 0) {
                    continue;
                }

                try {
                    $afterId = 0;
                    $examined = 0;
                    $maxExamine = min(1000, $limit * 10);
                    $interval = $this->timeIntervalSeconds($rule);

                    while ($examined < $maxExamine && $processed < $limit) {
                        $candidates = $this->findTimeCandidates($event, $rule, $limit, $afterId);
                        if (empty($candidates)) {
                            break;
                        }

                        foreach ($candidates as $ticket) {
                            $ticketId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
                            if ($ticketId > $afterId) {
                                $afterId = $ticketId;
                            }
                            $examined++;

                            $ticketNumber = isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : '';
                            if ($ticketNumber === '' || $ticketId <= 0) {
                                continue;
                            }

                            if ($this->model->countRecentSuccessfulTimeRuns((int) $rule['id'], $ticketId, $interval) > 0) {
                                continue;
                            }

                            if ($processed >= $limit) {
                                break;
                            }

                            $processed++;

                            try {
                                $full = $this->ticketModel->getTenantTicketByNumber($ticketNumber, null);
                                if (!$full) {
                                    continue;
                                }

                                $result = $this->evaluateAndRunRule(
                                    $rule,
                                    $full,
                                    $event,
                                    array('trigger' => 'TIME_WORKER'),
                                    bin2hex(random_bytes(8)),
                                    'TIME'
                                );

                                if (!empty($result['claim_skipped'])) {
                                    $claimSkipped++;
                                    $processed--;
                                    continue;
                                }

                                if (!empty($result['matched'])) {
                                    $matched++;
                                }
                                if (!empty($result['failed'])) {
                                    $failed++;
                                }
                            } catch (\Throwable $e) {
                                $failed++;
                                log_message(
                                    'error',
                                    'Customer Support Automation worker ticket error [' . $ticketNumber . ']: ' . $e->getMessage()
                                );
                            }
                        }

                        if (count($candidates) < $limit) {
                            break;
                        }
                    }
                } catch (\Throwable $e) {
                    $failed++;
                    log_message(
                        'error',
                        'Customer Support Automation worker rule error ['
                        . (isset($rule['id']) ? (int) $rule['id'] : 0) . ']: ' . $e->getMessage()
                    );
                }
            }

            $summary = array(
                'success' => true,
                'processed' => $processed,
                'matched' => $matched,
                'failed' => $failed,
                'claim_skipped' => $claimSkipped,
                'overlap_skipped' => false
            );
            $health->finish(
                $runId,
                $failed > 0 ? 'WARNING' : 'SUCCESS',
                array(
                    'processed' => $processed,
                    'success' => $matched,
                    'failed' => $failed
                )
            );

            return $summary;
        } catch (\Throwable $e) {
            if ($runId > 0) {
                $health->finish($runId, 'FAILED', array(), $e->getMessage());
            }
            throw $e;
        }
    }

    protected function timeIntervalSeconds(array $rule)
    {
        $hours = 6;
        $conditions = $this->model->getConditions((int) $rule['id']);
        foreach ($conditions as $condition) {
            if (isset($condition['field_name'])
                && in_array($condition['field_name'], array('created_age_hours', 'updated_age_hours'), true)
                && isset($condition['comparison_value'])
                && is_numeric($condition['comparison_value'])
            ) {
                $hours = max(1, (int) $condition['comparison_value']);
            }
        }
        return $hours * 3600;
    }

    protected function findTimeCandidates($event, array $rule, $limit, $afterId = 0)
    {
        $brandId = (int) BrandContext::current()->getBrandId();
        $builder = $this->ticketModel->customerSupportDb()
            ->table('cs_tickets')
            ->select('id AS internal_id, ticket_number, status, priority, created_at, updated_at, first_response_at, resolution_due_at')
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->where('id >', max(0, (int) $afterId))
            ->limit($limit);

        if ($event === 'time.pending_customer_hours') {
            $builder->where('status', 'Pending Customer');
        } elseif ($event === 'time.no_agent_reply_hours') {
            $builder->where('first_response_at IS NULL', null, false)
                ->whereNotIn('status', array('Resolved', 'Closed'));
        } elseif ($event === 'time.sla_breached') {
            $builder->where('resolution_due_at <', date('Y-m-d H:i:s'))
                ->where('resolved_at IS NULL', null, false)
                ->whereNotIn('status', array('Resolved', 'Closed'));
        } else {
            $builder->whereNotIn('status', array('Resolved', 'Closed'));
        }

        return $builder->orderBy('id', 'ASC')->get()->getResultArray();
    }

    protected function evaluateAndRunRule(array $rule, array $ticket, $eventKey, array $context, $correlationId, $triggerType)
    {
        $ruleId = (int) $rule['id'];
        $internalId = !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        $ticketNumber = isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : '';
        $brandId = (int) BrandContext::current()->getBrandId();
        if ($brandId <= 0 && !empty($ticket['workspace_id'])) {
            $brandId = (int) $ticket['workspace_id'];
        }

        $claimModel = new ProcessingClaimModel();
        $workerToken = bin2hex(random_bytes(16));
        $occurrenceKey = $this->resolveAutomationOccurrenceKey($triggerType, $eventKey, $context, $correlationId, $rule);
        $resourceKey = ProcessingClaimModel::automationEventKey($internalId, $ruleId, $eventKey, $occurrenceKey);
        $claimed = null;

        if ($claimModel->isReady() && $internalId > 0 && $brandId > 0) {
            $claimed = $claimModel->tryClaim(
                $brandId,
                ProcessingClaimModel::TYPE_AUTOMATION_EVENT,
                $resourceKey,
                $workerToken,
                ProcessingClaimModel::DEFAULT_LEASE_SECONDS,
                $internalId
            );
            if ($claimed === null) {
                return array(
                    'matched' => false,
                    'completed' => false,
                    'failed' => false,
                    'claim_skipped' => true
                );
            }
        }

        try {
            $conditions = $this->model->getConditions($ruleId);
            $actions = $this->model->getActions($ruleId);
            $matched = $this->conditionsMatch($conditions, $ticket, $context);

            $runId = $this->model->createRun(array(
                'rule_id' => $ruleId,
                'ticket_id' => $internalId > 0 ? $internalId : null,
                'status' => $matched ? 'Matched' : 'Skipped',
                'started_at' => date('Y-m-d H:i:s'),
                'result_json' => json_encode(array(
                    'event_key' => $eventKey,
                    'trigger_type' => $triggerType,
                    'correlation_id' => $correlationId,
                    'occurrence_key' => $occurrenceKey,
                    'matched' => $matched,
                    'ticket_number' => $ticketNumber
                ))
            ));

            if (!$matched) {
                $this->model->updateRun($runId, array(
                    'status' => 'Skipped',
                    'completed_at' => date('Y-m-d H:i:s')
                ));
                if ($claimed !== null) {
                    $claimModel->completeClaim(
                        ProcessingClaimModel::TYPE_AUTOMATION_EVENT,
                        $resourceKey,
                        $workerToken,
                        $internalId
                    );
                }
                return array('matched' => false, 'completed' => false, 'failed' => false);
            }

            $attempted = 0;
            $completed = 0;
            $errors = array();

            foreach ($actions as $action) {
                $attempted++;
                try {
                    $this->executeAction($action, $ticketNumber, $ticket, $context);
                    $completed++;
                } catch (\Throwable $e) {
                    $errors[] = $e->getMessage();
                    log_message(
                        'error',
                        'Customer Support Automation Action Error [rule=' . $ruleId . ' ticket=' . $ticketNumber . ']: '
                        . $e->getMessage()
                    );
                }
            }

            $status = 'Completed';
            if ($attempted > 0 && $completed === 0) {
                $status = 'Failed';
            } elseif ($completed < $attempted) {
                $status = 'PartiallyCompleted';
            }

            $this->model->updateRun($runId, array(
                'status' => $status,
                'completed_at' => date('Y-m-d H:i:s'),
                'error_message' => !empty($errors) ? implode(' | ', $errors) : null,
                'result_json' => json_encode(array(
                    'event_key' => $eventKey,
                    'trigger_type' => $triggerType,
                    'correlation_id' => $correlationId,
                    'occurrence_key' => $occurrenceKey,
                    'matched' => true,
                    'ticket_number' => $ticketNumber,
                    'actions_attempted' => $attempted,
                    'actions_completed' => $completed,
                    'errors' => $errors
                ))
            ));

            if ($status === 'Failed') {
                NotificationService::emit(
                    'automation.failed',
                    $ticketNumber,
                    array(
                        'correlation_key' => 'auto-fail:' . $ticketNumber . ':' . $ruleId . ':' . $runId,
                        'message' => 'Automation rule failed on ' . $ticketNumber . '.'
                    )
                );
                if ($claimed !== null) {
                    $claimModel->failClaim(
                        ProcessingClaimModel::TYPE_AUTOMATION_EVENT,
                        $resourceKey,
                        $workerToken,
                        !empty($errors) ? implode(' | ', $errors) : 'Automation failed.'
                    );
                }
            } elseif ($claimed !== null) {
                $claimModel->completeClaim(
                    ProcessingClaimModel::TYPE_AUTOMATION_EVENT,
                    $resourceKey,
                    $workerToken,
                    $internalId
                );
            }

            return array(
                'matched' => true,
                'completed' => $status === 'Completed' || $status === 'PartiallyCompleted',
                'failed' => $status === 'Failed' || $status === 'PartiallyCompleted'
            );
        } catch (\Throwable $e) {
            if ($claimed !== null) {
                $claimModel->failClaim(
                    ProcessingClaimModel::TYPE_AUTOMATION_EVENT,
                    $resourceKey,
                    $workerToken,
                    $e->getMessage()
                );
            }
            throw $e;
        }
    }

    /**
     * Occurrence identity distinguishes this automation run from later valid events.
     *
     * @param string $triggerType
     * @param string $eventKey
     * @param array $context
     * @param string $correlationId
     * @param array $rule
     * @return string
     */
    protected function resolveAutomationOccurrenceKey($triggerType, $eventKey, array $context, $correlationId, array $rule)
    {
        if (!empty($context['occurrence_key'])) {
            return substr(trim((string) $context['occurrence_key']), 0, 120);
        }

        if ($triggerType === 'TIME') {
            $interval = $this->timeIntervalSeconds($rule);
            return 'time:' . (int) floor(time() / max(60, (int) $interval));
        }

        $parts = array('corr:' . $correlationId);
        if (isset($context['from_status']) || isset($context['to_status'])) {
            $parts[] = (isset($context['from_status']) ? (string) $context['from_status'] : '')
                . '>'
                . (isset($context['to_status']) ? (string) $context['to_status'] : '');
        }

        return substr(implode(':', $parts), 0, 120);
    }

    protected function conditionsMatch(array $conditions, array $ticket, array $context)
    {
        if (empty($conditions)) {
            return true;
        }

        $groups = array();
        foreach ($conditions as $condition) {
            $group = isset($condition['condition_group']) ? (int) $condition['condition_group'] : 1;
            if (!isset($groups[$group])) {
                $groups[$group] = array();
            }
            $groups[$group][] = $condition;
        }

        // Groups are OR'd; conditions inside a group are AND'd.
        foreach ($groups as $groupConditions) {
            $all = true;
            foreach ($groupConditions as $condition) {
                if (!$this->evaluateCondition($condition, $ticket, $context)) {
                    $all = false;
                    break;
                }
            }
            if ($all) {
                return true;
            }
        }

        return false;
    }

    protected function evaluateCondition(array $condition, array $ticket, array $context)
    {
        $field = isset($condition['field_name']) ? (string) $condition['field_name'] : '';
        $operator = isset($condition['operator']) ? (string) $condition['operator'] : '';
        $expected = isset($condition['comparison_value']) ? (string) $condition['comparison_value'] : '';

        $actual = $this->resolveFieldValue($field, $ticket, $context);

        switch ($operator) {
            case 'equals':
                return strcasecmp((string) $actual, $expected) === 0;
            case 'not_equals':
                return strcasecmp((string) $actual, $expected) !== 0;
            case 'in':
                $parts = array_map('trim', explode(',', $expected));
                foreach ($parts as $part) {
                    if (strcasecmp((string) $actual, $part) === 0) {
                        return true;
                    }
                }
                return false;
            case 'not_in':
                $parts = array_map('trim', explode(',', $expected));
                foreach ($parts as $part) {
                    if (strcasecmp((string) $actual, $part) === 0) {
                        return false;
                    }
                }
                return true;
            case 'contains':
                return stripos((string) $actual, $expected) !== false;
            case 'not_contains':
                return stripos((string) $actual, $expected) === false;
            case 'is_empty':
                return trim((string) $actual) === '' || $actual === null;
            case 'is_not_empty':
                return trim((string) $actual) !== '' && $actual !== null;
            case 'greater_than':
                return is_numeric($actual) && is_numeric($expected) && (float) $actual > (float) $expected;
            case 'less_than':
                return is_numeric($actual) && is_numeric($expected) && (float) $actual < (float) $expected;
            default:
                return false;
        }
    }

    protected function resolveFieldValue($field, array $ticket, array $context)
    {
        if (isset($context['fields'][$field])) {
            return $context['fields'][$field];
        }

        switch ($field) {
            case 'status':
                return isset($ticket['status']) ? $ticket['status'] : '';
            case 'priority':
                return isset($ticket['priority']) ? $ticket['priority'] : '';
            case 'source':
                return isset($ticket['source']) ? $ticket['source'] : '';
            case 'product_id':
                return isset($ticket['product_id']) ? $ticket['product_id'] : '';
            case 'team_id':
                return isset($ticket['team_id']) ? $ticket['team_id'] : '';
            case 'assigned_person_id':
                return isset($ticket['assigned_person_id']) ? $ticket['assigned_person_id'] : '';
            case 'customer_id':
                return isset($ticket['customer_id']) ? $ticket['customer_id'] : '';
            case 'customer_company_id':
                return isset($ticket['customer_company_id']) ? $ticket['customer_company_id'] : '';
            case 'category':
                return isset($ticket['category']) ? $ticket['category'] : '';
            case 'subcategory':
                return isset($ticket['subcategory']) ? $ticket['subcategory'] : '';
            case 'created_age_hours':
                return $this->ageHours(isset($ticket['created_at']) ? $ticket['created_at'] : null);
            case 'updated_age_hours':
                return $this->ageHours(isset($ticket['updated_at']) ? $ticket['updated_at'] : null);
            case 'sla_state':
                return isset($context['sla_state']) ? $context['sla_state'] : '';
            case 'source_module':
            case 'record_type':
                if (isset($context['fields'][$field]) && $context['fields'][$field] !== '') {
                    return $context['fields'][$field];
                }
                try {
                    $ticketPk = 0;
                    if (!empty($ticket['internal_id'])) {
                        $ticketPk = (int) $ticket['internal_id'];
                    } elseif (!empty($ticket['id']) && is_numeric($ticket['id'])) {
                        $ticketPk = (int) $ticket['id'];
                    }
                    if ($ticketPk > 0) {
                        $primary = (new IntegrationContextService())->getPrimaryForTicket($ticketPk);
                        if (is_array($primary) && isset($primary[$field])) {
                            return $primary[$field];
                        }
                    }
                } catch (\Throwable $e) {
                }
                return isset($ticket[$field]) ? $ticket[$field] : '';
            default:
                return isset($ticket[$field]) ? $ticket[$field] : '';
        }
    }

    protected function ageHours($datetime)
    {
        if (empty($datetime)) {
            return 0;
        }
        $ts = strtotime((string) $datetime);
        if (!$ts) {
            return 0;
        }
        return (int) floor(max(0, time() - $ts) / 3600);
    }

    protected function executeAction(array $action, $ticketNumber, array $ticket, array $context)
    {
        $type = isset($action['action_type']) ? trim((string) $action['action_type']) : '';
        $value = isset($action['action_value']) ? trim((string) $action['action_value']) : '';
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            $decoded = array('value' => $value);
        }

        switch ($type) {
            case 'change_status':
                /*
                 * TicketLifecycleService loads brand-bounded tickets without
                 * interactive employee RBAC scope.
                 */
                $status = isset($decoded['status']) ? (string) $decoded['status'] : (string) $value;
                $reason = isset($decoded['reason']) ? (string) $decoded['reason'] : 'Automation rule';
                (new TicketLifecycleService())->changeStatus($ticketNumber, $status, $reason);
                return;

            case 'change_priority':
                $priority = isset($decoded['priority']) ? (string) $decoded['priority'] : (string) $value;
                $priorityResult = (new TicketService())->updatePriorityForSystem(
                    $ticketNumber,
                    $priority,
                    'Automation'
                );
                if (empty($priorityResult['success'])) {
                    throw new \RuntimeException(
                        isset($priorityResult['message'])
                            ? $priorityResult['message']
                            : 'Priority update failed.'
                    );
                }
                return;

            case 'add_internal_note':
                $note = isset($decoded['message']) ? (string) $decoded['message'] : (string) $value;
                if (trim($note) === '') {
                    $note = 'Automation note.';
                }
                (new TicketService())->addInternalNoteForSystem($ticketNumber, $note, array());
                return;

            case 'assign_team':
                $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : (string) $value;
                $memberId = isset($decoded['member_id']) ? (string) $decoded['member_id'] : '';
                if ($memberId !== '') {
                    $result = (new AssignmentService())->manualAssignTicketForAutomation(
                        $ticketNumber,
                        $teamId,
                        $memberId
                    );
                    if (empty($result['success'])) {
                        throw new \RuntimeException(isset($result['message']) ? $result['message'] : 'Assign team/agent failed.');
                    }
                    return;
                }
                $result = (new AssignmentService())->autoAssignTicketForAutomation(
                    $ticketNumber,
                    $teamId,
                    'least_open'
                );
                if (!empty($result['success'])) {
                    return;
                }
                $message = isset($result['message']) ? (string) $result['message'] : 'Assign team failed.';
                $code = isset($result['code']) ? (string) $result['code'] : '';
                if ($code === 'NO_ELIGIBLE_AGENT' || $code === 'ASSIGNMENT_DISABLED') {
                    $queued = (new TicketService())->queueTicketForTeam($ticketNumber, (int) $teamId);
                    if ($queued) {
                        log_message(
                            'error',
                            'Customer Support Automation left ticket ' . $ticketNumber
                            . ' with team ' . (int) $teamId
                            . ' and no agent: ' . $message
                        );
                        return;
                    }
                }
                throw new \RuntimeException($message);

            case 'escalate_to_team':
                $teamId = isset($decoded['team_id']) ? (int) $decoded['team_id'] : (int) $value;
                if ($teamId <= 0 && !empty($ticket['team_id'])) {
                    $sourceTeam = (new TeamService())->getTeamById((int) $ticket['team_id']);
                    if (!empty($sourceTeam['escalate_to_team_id'])) {
                        $teamId = (int) $sourceTeam['escalate_to_team_id'];
                    }
                }
                if ($teamId <= 0) {
                    throw new \InvalidArgumentException(
                        'Escalate to Team requires a destination team_id or a configured default on the source team.'
                    );
                }
                $note = isset($decoded['reason'])
                    ? trim((string) $decoded['reason'])
                    : (isset($decoded['message']) ? trim((string) $decoded['message']) : '');
                if ($note === '') {
                    $note = 'Automation: escalate to team.';
                }
                $result = (new SupportEscalationService())->escalateForAutomation(
                    $ticketNumber,
                    $teamId,
                    $note
                );
                if (empty($result['success'])) {
                    throw new \RuntimeException(
                        isset($result['message']) ? $result['message'] : 'Escalate to team failed.'
                    );
                }
                return;

            case 'assign_agent':
                $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : '';
                $memberId = isset($decoded['member_id']) ? (string) $decoded['member_id'] : (string) $value;
                if ($teamId === '' || $memberId === '') {
                    throw new \InvalidArgumentException('assign_agent requires team_id and member_id.');
                }
                $result = (new AssignmentService())->manualAssignTicketForAutomation(
                    $ticketNumber,
                    $teamId,
                    $memberId
                );
                if (empty($result['success'])) {
                    throw new \RuntimeException(isset($result['message']) ? $result['message'] : 'Assign agent failed.');
                }
                return;

            case 'auto_assign':
                $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : (string) $value;
                $rule = isset($decoded['assignment_rule']) ? (string) $decoded['assignment_rule'] : 'least_open';
                if ($teamId === '' && !empty($ticket['team_id'])) {
                    $teamId = (string) $ticket['team_id'];
                }
                if ($teamId === '') {
                    throw new \InvalidArgumentException('auto_assign requires team_id.');
                }
                $result = (new AssignmentService())->autoAssignTicketForAutomation(
                    $ticketNumber,
                    $teamId,
                    $rule
                );
                if (empty($result['success'])) {
                    throw new \RuntimeException(isset($result['message']) ? $result['message'] : 'Auto assign failed.');
                }
                return;

            case 'add_kb_suggestion_note':
                $this->addKnowledgeSuggestionNote($decoded, $ticketNumber, $ticket);
                return;

            case 'send_notification':
                NotificationService::emit(
                    'automation.send_notification',
                    $ticketNumber,
                    array(
                        'recipient' => isset($decoded['recipient']) ? $decoded['recipient'] : 'assigned_agent',
                        'person_id' => isset($decoded['person_id']) ? $decoded['person_id'] : null,
                        'title' => isset($decoded['title']) ? $decoded['title'] : 'Automation notification',
                        'message' => isset($decoded['message']) ? $decoded['message'] : ('Automation notification for ' . $ticketNumber),
                        'correlation_key' => 'auto-send:' . $ticketNumber . ':' . (isset($action['id']) ? $action['id'] : '')
                    )
                );
                return;

            default:
                throw new \InvalidArgumentException('Unsupported automation action: ' . $type);
        }
    }

    /**
     * Internal-only article suggestion. This never sends a public reply.
     */
    protected function addKnowledgeSuggestionNote(array $decoded, $ticketNumber, array $ticket)
    {
        $knowledge = new KnowledgeBaseService();
        $articleId = $knowledge->articleIdFromDecoded($decoded);

        if ($articleId <= 0) {
            throw new \InvalidArgumentException('add_kb_suggestion_note requires article_id.');
        }

        $article = $knowledge->getArticle($articleId);

        if (!$article || (string) $article['status'] !== \App\Models\CustomerSupport\KnowledgeArticleModel::STATUS_PUBLISHED) {
            throw new \RuntimeException('Knowledge Base article is not available for suggestion.');
        }

        $shareable = $knowledge->getShareableArticle($articleId);
        $title = isset($article['title']) ? (string) $article['title'] : 'Knowledge Base article';
        $note = 'Suggested Knowledge Base article: ' . $title;

        if ($shareable) {
            $note .= "\n" . $knowledge->helpCenterUrl($shareable['slug']);
        } else {
            $note .= "\nInternal article (not visible to customers). "
                . $knowledge->internalArticleUrl((int) $article['id']);
        }

        (new TicketService())->addInternalNoteForSystem($ticketNumber, $note, array());

        (new KnowledgeAnalyticsService())->recordUsage(
            array(
                'article_id' => $articleId,
                'ticket_id' => isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : null,
                'ticket_number' => $ticketNumber,
                'usage_type' => \App\Models\CustomerSupport\KnowledgeAnalyticsModel::USAGE_LINK,
                'source' => \App\Models\CustomerSupport\KnowledgeAnalyticsModel::SOURCE_AUTOMATION
            )
        );
    }

    /**
     * Safe best-effort wrapper for service hooks.
     */
    /**
     * Reject unsupported events, fields, operators and action payloads.
     * Does not rewrite stored JSON.
     *
     * @param array $rule
     * @param array $conditions
     * @param array $actions
     */
    public function assertRulePayload(array $rule, array $conditions, array $actions)
    {
        $name = trim((string) (isset($rule['name']) ? $rule['name'] : ''));
        $event = trim((string) (isset($rule['event']) ? $rule['event'] : ''));
        $priority = isset($rule['priority']) ? (int) $rule['priority'] : 100;

        if ($name === '' || strlen($name) > 255) {
            throw new \InvalidArgumentException('Rule name is required and must be 255 characters or fewer.');
        }
        if (!in_array($event, $this->supportedEvents(), true)) {
            throw new \InvalidArgumentException('That event is not supported by the automation engine.');
        }
        if ($priority < 0 || $priority > 9999) {
            throw new \InvalidArgumentException('Priority must be a number from 0 to 9999. Lower numbers run first.');
        }
        if (empty($actions)) {
            throw new \InvalidArgumentException('Add at least one action.');
        }

        $fields = $this->supportedFields();
        $operators = $this->supportedOperators();
        $emptyOps = array('is_empty', 'is_not_empty');

        foreach ($conditions as $condition) {
            $field = isset($condition['field_name']) ? trim((string) $condition['field_name']) : '';
            $operator = isset($condition['operator']) ? trim((string) $condition['operator']) : '';
            if ($field === '' && $operator === '') {
                continue;
            }
            if (!in_array($field, $fields, true)) {
                throw new \InvalidArgumentException('Unsupported condition field.');
            }
            if (!in_array($operator, $operators, true)) {
                throw new \InvalidArgumentException('Unsupported condition operator.');
            }
            $group = isset($condition['condition_group']) ? (int) $condition['condition_group'] : 1;
            if ($group < 1) {
                throw new \InvalidArgumentException('Condition groups must be 1 or greater.');
            }
            if (!in_array($operator, $emptyOps, true)) {
                $value = isset($condition['comparison_value']) ? trim((string) $condition['comparison_value']) : '';
                if ($value === '') {
                    throw new \InvalidArgumentException('Each condition needs a value.');
                }
                $this->assertConditionValue($field, $operator, $value);
            }
        }

        $types = $this->supportedActionTypes();
        foreach ($actions as $action) {
            $type = isset($action['action_type']) ? trim((string) $action['action_type']) : '';
            if ($type === '') {
                continue;
            }
            if (!in_array($type, $types, true)) {
                throw new \InvalidArgumentException('Unsupported automation action.');
            }
            $raw = isset($action['action_value']) ? (string) $action['action_value'] : '';
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                $decoded = array('value' => $raw);
            }
            $this->assertActionPayload($type, $decoded);
        }
    }

    /**
     * @param string $field
     * @param string $operator
     * @param string $value
     */
    protected function assertConditionValue($field, $operator, $value)
    {
        $numeric = array('created_age_hours', 'updated_age_hours', 'rating');
        if (in_array($field, $numeric, true) || in_array($operator, array('greater_than', 'less_than'), true)) {
            if (!is_numeric($value)) {
                throw new \InvalidArgumentException('That condition needs a numeric value.');
            }
        }
        if ($field === 'product_id' && $operator === 'equals' && !$this->productExists($value)) {
            throw new \InvalidArgumentException('Select a product from this brand.');
        }
        if ($field === 'team_id' && $operator === 'equals' && !$this->teamExists($value)) {
            throw new \InvalidArgumentException('Select a team from this brand.');
        }
        if (in_array($field, array('status'), true) && $operator === 'equals' && !in_array($value, $this->statusChoices(), true)) {
            throw new \InvalidArgumentException('Select a supported ticket status.');
        }
        if (in_array($field, array('priority'), true) && $operator === 'equals' && !in_array($value, $this->priorityChoices(), true)) {
            throw new \InvalidArgumentException('Select a supported ticket priority.');
        }
    }

    /**
     * @param string $type
     * @param array $decoded
     */
    protected function assertActionPayload($type, array $decoded)
    {
        $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : '';
        if (in_array($type, array('assign_team', 'assign_agent', 'auto_assign', 'escalate_to_team'), true)) {
            if ($type === 'escalate_to_team') {
                if ($teamId !== '' && !$this->teamExists($teamId)) {
                    throw new \InvalidArgumentException('Select a team from this brand.');
                }
            } elseif ($type !== 'auto_assign' || $teamId !== '') {
                if ($type !== 'auto_assign' && $teamId === '') {
                    throw new \InvalidArgumentException('Select a team for this action.');
                }
                if ($teamId !== '' && !$this->teamExists($teamId)) {
                    throw new \InvalidArgumentException('Select a team from this brand.');
                }
            }
        }
        if ($type === 'assign_agent') {
            $memberId = isset($decoded['member_id']) ? (string) $decoded['member_id'] : '';
            if ($memberId === '' || !$this->memberOnTeam($teamId, $memberId)) {
                throw new \InvalidArgumentException('Select an agent who belongs to the chosen team.');
            }
        }
        if ($type === 'auto_assign') {
            if ($teamId === '') {
                throw new \InvalidArgumentException('Auto-assign needs a team.');
            }
            $rule = isset($decoded['assignment_rule']) ? (string) $decoded['assignment_rule'] : 'least_open';
            if (!in_array($rule, array('least_open', 'round_robin', 'expertise'), true)) {
                throw new \InvalidArgumentException('Select a supported assignment method.');
            }
        }
        if ($type === 'change_status') {
            $status = isset($decoded['status']) ? (string) $decoded['status'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
            if (!in_array($status, $this->statusChoices(), true)) {
                throw new \InvalidArgumentException('Select a supported ticket status.');
            }
        }
        if ($type === 'change_priority') {
            $priority = isset($decoded['priority']) ? (string) $decoded['priority'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
            if (!in_array($priority, $this->priorityChoices(), true)) {
                throw new \InvalidArgumentException('Select a supported ticket priority.');
            }
        }
        if ($type === 'add_internal_note') {
            $note = isset($decoded['message']) ? trim((string) $decoded['message']) : trim(isset($decoded['value']) ? (string) $decoded['value'] : '');
            if ($note === '') {
                throw new \InvalidArgumentException('Internal note text is required.');
            }
        }
        if ($type === 'add_kb_suggestion_note') {
            $articleId = (new KnowledgeBaseService())->articleIdFromDecoded($decoded);
            if ($articleId <= 0) {
                throw new \InvalidArgumentException('Select a Knowledge Base article.');
            }
        }
        if ($type === 'send_notification') {
            $recipient = isset($decoded['recipient']) ? (string) $decoded['recipient'] : 'assigned_agent';
            if (!in_array($recipient, array('assigned_agent', 'assigned_team', 'support_manager', 'followers', 'specific'), true)) {
                throw new \InvalidArgumentException('Select a supported notification recipient.');
            }
            if ($recipient === 'specific' && (int) (isset($decoded['person_id']) ? $decoded['person_id'] : 0) <= 0) {
                throw new \InvalidArgumentException('A specific notification needs a person.');
            }
        }
    }

    protected function statusChoices()
    {
        return array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');
    }

    protected function priorityChoices()
    {
        return array('Critical', 'High', 'Medium', 'Low');
    }

    protected function teamExists($teamId)
    {
        $teamId = (int) $teamId;
        if ($teamId <= 0) {
            return false;
        }
        foreach ($this->catalogTeams() as $team) {
            if ((int) $team['id'] === $teamId) {
                return true;
            }
        }
        return false;
    }

    protected function productExists($productId)
    {
        $productId = (int) $productId;
        if ($productId <= 0) {
            return false;
        }
        foreach ($this->catalogProducts() as $product) {
            if ((int) $product['id'] === $productId) {
                return true;
            }
        }
        return false;
    }

    protected function memberOnTeam($teamId, $memberId)
    {
        try {
            $members = (new TeamService())->getTeamMembers((int) $teamId);
        } catch (\Throwable $e) {
            return false;
        }
        foreach ($members as $member) {
            if (isset($member['id']) && (string) $member['id'] === (string) $memberId) {
                return true;
            }
        }
        return false;
    }

    protected function catalogTeams()
    {
        try {
            $rows = (new TeamService())->getManagedTeams();
        } catch (\Throwable $e) {
            return array();
        }
        $teams = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id <= 0) {
                continue;
            }
            $teams[] = array(
                'id' => $id,
                'name' => isset($row['name']) && $row['name'] !== '' ? (string) $row['name'] : ('Team ' . $id)
            );
        }
        return $teams;
    }

    protected function catalogProducts()
    {
        try {
            $brandId = (int) BrandContext::current()->getBrandId();
            $rows = (new \App\Models\CustomerSupport\ProductModel())->getProducts($brandId);
        } catch (\Throwable $e) {
            return array();
        }
        $products = array();
        foreach ($rows as $row) {
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id <= 0) {
                continue;
            }
            $products[] = array(
                'id' => $id,
                'name' => isset($row['product_name']) && $row['product_name'] !== ''
                    ? (string) $row['product_name']
                    : (isset($row['name']) ? (string) $row['name'] : ('Product ' . $id))
            );
        }
        return $products;
    }

    /**
     * Dropdown data for the visual builder. Does not execute rules.
     *
     * @return array
     */
    public function getBuilderCatalog()
    {
        $agents = array();
        $teams = $this->catalogTeams();
        foreach ($teams as $team) {
            try {
                $members = (new TeamService())->getTeamMembers((int) $team['id']);
            } catch (\Throwable $e) {
                $members = array();
            }
            foreach ($members as $member) {
                if (empty($member['id'])) {
                    continue;
                }
                $agents[] = array(
                    'id' => (string) $member['id'],
                    'team_id' => (int) $team['id'],
                    'name' => isset($member['name']) ? (string) $member['name'] : 'Agent'
                );
            }
        }

        $articles = array();
        try {
            $listed = (new KnowledgeBaseService())->listArticles(
                array('status' => \App\Models\CustomerSupport\KnowledgeArticleModel::STATUS_PUBLISHED),
                1,
                50
            );
            $rows = isset($listed['rows']) && is_array($listed['rows']) ? $listed['rows'] : array();
            foreach ($rows as $row) {
                $articles[] = array(
                    'id' => (int) $row['id'],
                    'title' => isset($row['title']) ? (string) $row['title'] : ('Article ' . (int) $row['id'])
                );
            }
        } catch (\Throwable $e) {
            $articles = array();
        }

        return array(
            'teams' => $teams,
            'agents' => $agents,
            'products' => $this->catalogProducts(),
            'articles' => $articles,
            'statuses' => $this->statusChoices(),
            'priorities' => $this->priorityChoices(),
            'sources' => array('Internal', 'Portal', 'Email', 'API'),
            'sla_states' => array('ON_TRACK', 'AT_RISK', 'BREACHED', 'PAUSED', 'COMPLETED'),
            'assignment_rules' => array(
                array('id' => 'least_open', 'label' => 'Least open tickets'),
                array('id' => 'round_robin', 'label' => 'Round robin'),
                array('id' => 'expertise', 'label' => 'Expertise')
            ),
            'recipients' => array(
                array('id' => 'assigned_agent', 'label' => 'Assigned agent'),
                array('id' => 'assigned_team', 'label' => 'Assigned team'),
                array('id' => 'support_manager', 'label' => 'Support manager'),
                array('id' => 'followers', 'label' => 'Followers'),
                array('id' => 'specific', 'label' => 'Specific person')
            )
        );
    }

    public static function dispatch($eventKey, $ticketNumber, array $context = array())
    {
        try {
            return (new self())->handleEvent($eventKey, $ticketNumber, $context);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Automation dispatch Error: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Automation dispatch failed.');
        }
    }
}
