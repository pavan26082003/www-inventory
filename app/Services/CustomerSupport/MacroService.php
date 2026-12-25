<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\KnowledgeAnalyticsModel;
use App\Models\CustomerSupport\MacroModel;

/**
 * Build 12 Macro service — executes through existing ticket services.
 * PHP 7.4.33 compatible.
 */
class MacroService
{
    /** @var MacroModel */
    protected $model;

    public function __construct()
    {
        $this->model = new MacroModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    public function listMacros($activeOnly = false)
    {
        return $this->model->listMacros($activeOnly);
    }

    public function getMacroDetail($macroId)
    {
        $macro = $this->model->getMacro($macroId);
        if (!$macro) {
            return null;
        }
        $macro['actions'] = $this->model->getActions($macroId);
        return $macro;
    }

    public function saveMacro(array $macro, array $actions, $actorId = null)
    {
        return $this->model->saveMacro($macro, $actions, $actorId);
    }

    public function deleteMacro($macroId, $actorId = null)
    {
        return $this->model->softDeleteMacro($macroId, $actorId);
    }

    /**
     * Apply a macro to a ticket through existing domain services.
     *
     * @param int $macroId
     * @param string $ticketNumber
     * @param array $overrides Optional public_reply text override
     * @param string|null $actorId Factor user id applying the macro
     * @return array
     */
    public function applyMacro($macroId, $ticketNumber, array $overrides = array(), $actorId = null)
    {
        $macro = $this->getMacroDetail($macroId);
        if (!$macro || (isset($macro['status']) && $macro['status'] !== 'Active')) {
            return array('success' => false, 'message' => 'Macro is not available.');
        }

        $ticketNumber = trim((string) $ticketNumber);
        if ($ticketNumber === '') {
            return array('success' => false, 'message' => 'Ticket number is required.');
        }

        $actions = isset($macro['actions']) && is_array($macro['actions']) ? $macro['actions'] : array();
        $attempted = 0;
        $completed = 0;
        $results = array();
        $errors = array();

        foreach ($actions as $action) {
            $attempted++;
            $type = isset($action['action_type']) ? (string) $action['action_type'] : '';
            $value = isset($action['action_value']) ? (string) $action['action_value'] : '';
            $decoded = json_decode($value, true);
            if (!is_array($decoded)) {
                $decoded = array('value' => $value);
            }

            try {
                $this->executeMacroAction($type, $decoded, $ticketNumber, $overrides);
                $completed++;
                $results[] = array('action' => $type, 'success' => true);
            } catch (\Throwable $e) {
                $errors[] = $type . ': ' . $e->getMessage();
                $results[] = array('action' => $type, 'success' => false, 'message' => $e->getMessage());
                log_message(
                    'error',
                    'Customer Support Macro Action Error [macro=' . (int) $macroId . ' ticket=' . $ticketNumber . ']: '
                    . $e->getMessage()
                );
            }
        }

        $success = $attempted > 0 && $completed === $attempted;
        if ($completed > 0) {
            $this->recordMacroUsage((int) $macroId, $ticketNumber, $actorId);
        }
        return array(
            'success' => $success || ($completed > 0 && $completed < $attempted),
            'partial' => $completed > 0 && $completed < $attempted,
            'message' => $success
                ? 'Macro applied successfully.'
                : ($completed > 0
                    ? 'Macro partially applied.'
                    : (!empty($errors) ? implode(' | ', $errors) : 'Macro could not be applied.')),
            'actions_attempted' => $attempted,
            'actions_completed' => $completed,
            'results' => $results,
            'errors' => $errors
        );
    }

    protected function executeMacroAction($type, array $decoded, $ticketNumber, array $overrides)
    {
        switch ($type) {
            case 'change_status':
                $status = isset($decoded['status']) ? (string) $decoded['status'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
                $reason = isset($decoded['reason']) ? (string) $decoded['reason'] : 'Macro applied';
                (new TicketLifecycleService())->changeStatus($ticketNumber, $status, $reason);
                return;

            case 'change_priority':
                $priority = isset($decoded['priority']) ? (string) $decoded['priority'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
                (new TicketService())->updatePriority($ticketNumber, $priority, 'Macro');
                return;

            case 'add_internal_note':
                $note = isset($decoded['message']) ? (string) $decoded['message'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
                (new TicketService())->addInternalNote($ticketNumber, $note !== '' ? $note : 'Macro internal note.', array());
                return;

            case 'public_reply':
                $message = isset($overrides['public_reply'])
                    ? (string) $overrides['public_reply']
                    : (isset($decoded['message']) ? (string) $decoded['message'] : (isset($decoded['value']) ? (string) $decoded['value'] : ''));
                if (trim($message) === '') {
                    throw new \InvalidArgumentException('Public reply text is required for this macro.');
                }
                (new TicketService())->addReply($ticketNumber, $message, array());
                return;

            case 'assign_team':
            case 'assign_agent':
                $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : '';
                $memberId = isset($decoded['member_id']) ? (string) $decoded['member_id'] : '';
                if ($teamId === '' || $memberId === '') {
                    throw new \InvalidArgumentException('Assignment macro actions require team_id and member_id.');
                }
                $result = (new AssignmentService())->manualAssignTicket($ticketNumber, $teamId, $memberId);
                if (empty($result['success'])) {
                    throw new \RuntimeException(isset($result['message']) ? $result['message'] : 'Assignment failed.');
                }
                return;

            case 'auto_assign':
                $teamId = isset($decoded['team_id']) ? (string) $decoded['team_id'] : (isset($decoded['value']) ? (string) $decoded['value'] : '');
                $rule = isset($decoded['assignment_rule']) ? (string) $decoded['assignment_rule'] : 'least_open';
                $result = (new AssignmentService())->autoAssignTicket($ticketNumber, $teamId, $rule);
                if (empty($result['success'])) {
                    throw new \RuntimeException(isset($result['message']) ? $result['message'] : 'Auto assign failed.');
                }
                return;

            case 'insert_kb_article':
                $this->insertKnowledgeArticle($decoded, $ticketNumber, 'MACRO');
                return;

            default:
                throw new \InvalidArgumentException('Unsupported macro action: ' . $type);
        }
    }

    /**
     * Insert a published public article as a public reply. Internal articles
     * are refused here so a macro cannot leak them to customers.
     */
    protected function insertKnowledgeArticle(array $decoded, $ticketNumber, $source)
    {
        $knowledge = new KnowledgeBaseService();
        $articleId = $knowledge->articleIdFromDecoded($decoded);

        if ($articleId <= 0) {
            throw new \InvalidArgumentException('insert_kb_article requires article_id.');
        }

        $shareable = $knowledge->getShareableArticle($articleId);

        if (!$shareable) {
            throw new \RuntimeException(
                'Only published public Knowledge Base articles can be inserted into a public reply.'
            );
        }

        $mode = isset($decoded['mode']) ? strtolower((string) $decoded['mode']) : 'link';
        $text = $mode === 'content'
            ? $knowledge->buildReplyContentText($shareable)
            : $knowledge->buildReplyLinkText($shareable);

        (new TicketService())->addReply($ticketNumber, $text, array());

        $ticket = (new \App\Models\CustomerSupport\TicketModel())->getTenantTicketByNumber($ticketNumber, null);

        (new KnowledgeAnalyticsService())->recordUsage(
            array(
                'article_id' => $articleId,
                'ticket_id' => $ticket && !empty($ticket['internal_id'])
                    ? (int) $ticket['internal_id']
                    : null,
                'ticket_number' => $ticketNumber,
                'usage_type' => $mode === 'content'
                    ? KnowledgeAnalyticsModel::USAGE_CONTENT
                    : KnowledgeAnalyticsModel::USAGE_LINK,
                'source' => $source === 'AUTOMATION'
                    ? KnowledgeAnalyticsModel::SOURCE_AUTOMATION
                    : KnowledgeAnalyticsModel::SOURCE_MACRO
            )
        );
    }

    /**
     * Additive Build 16 audit. Historical macro applications before this
     * hook are not reconstructed.
     */
    protected function recordMacroUsage($macroId, $ticketNumber, $actorId = null)
    {
        try {
            $ticket = (new \App\Models\CustomerSupport\TicketModel())
                ->getTenantTicketByNumber($ticketNumber, null);
            $ticketId = $ticket && !empty($ticket['internal_id'])
                ? (int) $ticket['internal_id']
                : (isset($ticket['id']) ? (int) $ticket['id'] : null);

            (new \App\Models\CustomerSupport\AnalyticsReportModel())->recordMacroUsage(
                $macroId,
                $ticketId,
                $ticketNumber,
                $actorId
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support macro usage log failed: ' . $e->getMessage()
            );
        }
    }
}
