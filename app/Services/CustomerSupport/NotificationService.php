<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\NotificationModel;

/**
 * Central Build 17 notification layer.
 *
 * Other services call emit() after a successful primary operation.
 * Failures here never roll back the source action.
 *
 * PHP 7.4.33 compatible.
 */
class NotificationService
{
    /** @var NotificationModel */
    protected $model;

    /** @var NotificationRecipientService */
    protected $recipients;

    public function __construct()
    {
        $this->model = new NotificationModel();
        $this->recipients = new NotificationRecipientService();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    /**
     * @param string $since
     * @return int|null
     */
    public function countFailedSince($since)
    {
        return $this->model->countFailedSince($since);
    }

    /**
     * Best-effort entry point used by existing services.
     *
     * @param string $eventKey
     * @param string $ticketNumber
     * @param array $context
     * @return void
     */
    public static function emit($eventKey, $ticketNumber, array $context = array())
    {
        try {
            (new self())->notify($eventKey, $ticketNumber, $context);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support notification emit failed ['
                . $eventKey
                . ' / '
                . $ticketNumber
                . ']: '
                . $e->getMessage()
            );
        }
    }

    public function notify($eventKey, $ticketNumber, array $context = array())
    {
        if (!$this->isReady()) {
            return array('success' => false, 'skipped' => true);
        }

        if (!FeatureFlagService::enabled('notifications')) {
            return array('success' => false, 'skipped' => true);
        }

        $eventKey = trim((string) $eventKey);
        $ticketNumber = trim((string) $ticketNumber);

        if ($eventKey === '') {
            return array('success' => false, 'skipped' => true);
        }

        $ticket = array();
        if ($ticketNumber !== '') {
            try {
                $raw = (new \App\Models\CustomerSupport\TicketModel())
                    ->getTenantTicketByNumber($ticketNumber, null);
                if (is_array($raw) && !empty($raw)) {
                    $ticket = $raw;
                    if (empty($ticket['internal_id']) && !empty($ticket['id'])) {
                        $ticket['internal_id'] = (int) $ticket['id'];
                    }
                    if (empty($ticket['customer']) && !empty($ticket['customer_name'])) {
                        $ticket['customer'] = (string) $ticket['customer_name'];
                    }
                }
            } catch (\Throwable $e) {
                $ticket = array();
            }
        }

        if (empty($ticket) && !empty($context['ticket']) && is_array($context['ticket'])) {
            $ticket = $context['ticket'];
        }

        $people = $this->recipients->resolve($eventKey, $ticket, $context);
        $created = 0;

        foreach ($people as $person) {
            if ($this->createForPerson($eventKey, $ticketNumber, $ticket, $person, $context)) {
                $created++;
            }
        }

        return array('success' => true, 'created' => $created);
    }

    public function unreadCount($personId)
    {
        return $this->model->unreadCount($personId);
    }

    public function preview($personId, $limit = 6)
    {
        return $this->model->listForRecipient((int) $personId, array(), (int) $limit, 0);
    }

    public function listPage($personId, array $filters, $page = 1)
    {
        $page = max(1, (int) $page);
        $limit = 30;
        return $this->model->listForRecipient($personId, $filters, $limit, ($page - 1) * $limit);
    }

    public function markRead($id, $personId, $isRead = true)
    {
        $row = $this->model->getOwned($id, $personId);
        if (!$row) {
            return false;
        }

        $alreadyRead = !empty($row['is_read']);
        if ($isRead && $alreadyRead) {
            return true;
        }
        if (!$isRead && !$alreadyRead) {
            return true;
        }

        $this->model->markRead($id, $personId, $isRead);
        return true;
    }

    public function markAllRead($personId)
    {
        $this->model->markAllRead($personId);
    }

    public function eventCatalog()
    {
        return array(
            'ticket.created' => array('label' => 'Ticket created', 'category' => 'TICKET', 'email_default' => false, 'priority' => 'NORMAL'),
            'ticket.assigned' => array('label' => 'Ticket assigned', 'category' => 'ASSIGNMENT', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'ticket.reassigned' => array('label' => 'Ticket reassigned', 'category' => 'ASSIGNMENT', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'ticket.unassigned' => array('label' => 'Ticket unassigned', 'category' => 'ASSIGNMENT', 'email_default' => false, 'priority' => 'NORMAL'),
            'ticket.customer_replied' => array('label' => 'Customer replied', 'category' => 'MESSAGE', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'ticket.agent_replied' => array('label' => 'Agent replied', 'category' => 'MESSAGE', 'email_default' => false, 'priority' => 'NORMAL'),
            'ticket.status_changed' => array('label' => 'Ticket status changed', 'category' => 'TICKET', 'email_default' => false, 'priority' => 'NORMAL'),
            'ticket.mentioned' => array('label' => 'You were mentioned', 'category' => 'MENTION', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'ticket.followed' => array('label' => 'Ticket followed', 'category' => 'TICKET', 'email_default' => false, 'priority' => 'NORMAL'),
            'sla.at_risk' => array('label' => 'SLA at risk', 'category' => 'SLA', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'sla.breached' => array('label' => 'SLA breached', 'category' => 'SLA', 'email_default' => true, 'priority' => 'URGENT'),
            'escalation.triggered' => array('label' => 'SLA escalation', 'category' => 'SLA', 'email_default' => true, 'priority' => 'URGENT'),
            'csat.low_rating' => array('label' => 'Low CSAT rating', 'category' => 'CSAT', 'email_default' => false, 'priority' => 'IMPORTANT'),
            'kb.review_requested' => array('label' => 'KB review requested', 'category' => 'KNOWLEDGE', 'email_default' => true, 'priority' => 'NORMAL'),
            'kb.published' => array('label' => 'KB article published', 'category' => 'KNOWLEDGE', 'email_default' => false, 'priority' => 'NORMAL'),
            'automation.failed' => array('label' => 'Automation failed', 'category' => 'AUTOMATION', 'email_default' => true, 'priority' => 'IMPORTANT'),
            'automation.send_notification' => array('label' => 'Automation notification', 'category' => 'AUTOMATION', 'email_default' => true, 'priority' => 'NORMAL')
        );
    }

    public function defaultPreference($eventKey)
    {
        $catalog = $this->eventCatalog();
        $meta = isset($catalog[$eventKey]) ? $catalog[$eventKey] : array('email_default' => false);

        return array(
            'in_app_enabled' => 1,
            'email_enabled' => !empty($meta['email_default']) ? 1 : 0
        );
    }

    public function preferenceFor($personId, $eventKey)
    {
        $defaults = $this->defaultPreference($eventKey);
        $row = $this->model->getPreference($personId, $eventKey);
        if (!$row) {
            return $defaults;
        }

        return array(
            'in_app_enabled' => !empty($row['in_app_enabled']) ? 1 : 0,
            'email_enabled' => !empty($row['email_enabled']) ? 1 : 0
        );
    }

    public function savePreferences($personId, $factorUserId, array $posted)
    {
        $catalog = $this->eventCatalog();
        foreach ($catalog as $eventKey => $meta) {
            $inApp = !empty($posted['in_app'][$eventKey]) ? 1 : 0;
            $email = !empty($posted['email'][$eventKey]) ? 1 : 0;
            $this->model->upsertPreference(array(
                'support_brand_id' => $this->model->brandId() ?: null,
                'person_id' => (int) $personId,
                'factor_user_id' => $factorUserId !== null ? (string) $factorUserId : null,
                'event_key' => $eventKey,
                'in_app_enabled' => $inApp,
                'email_enabled' => $email
            ));
        }
    }

    public function listDeliveries($limit = 80, array $filters = array())
    {
        return $this->model->listDeliveries($limit, $filters);
    }

    protected function createForPerson($eventKey, $ticketNumber, array $ticket, array $person, array $context)
    {
        $personId = (int) $person['id'];
        $pref = $this->preferenceFor($personId, $eventKey);

        $catalog = $this->eventCatalog();
        $meta = isset($catalog[$eventKey]) ? $catalog[$eventKey] : array(
            'category' => 'SYSTEM',
            'priority' => 'NORMAL',
            'label' => $eventKey
        );

        $correlation = $this->correlationKey($eventKey, $ticketNumber, $personId, $context);
        if ($correlation !== '' && $this->model->findByCorrelation($correlation)) {
            return false;
        }

        $copy = $this->copy($eventKey, $ticketNumber, $ticket, $context);
        $targetUrl = $this->targetUrl($eventKey, $ticketNumber, $context);

        $notificationId = 0;
        if (!empty($pref['in_app_enabled'])) {
            try {
                $notificationId = $this->model->insertNotification(array(
                    'support_brand_id' => $this->model->brandId() ?: null,
                    'recipient_person_id' => $personId,
                    'recipient_factor_user_id' => isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : null,
                    'type' => $eventKey,
                    'category' => $meta['category'],
                    'title' => $copy['title'],
                    'message' => $copy['message'],
                    'entity_type' => isset($context['entity_type']) ? (string) $context['entity_type'] : 'ticket',
                    'entity_id' => $ticketNumber !== '' ? $ticketNumber : (isset($context['entity_id']) ? (string) $context['entity_id'] : null),
                    'ticket_id' => !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : null,
                    'ticket_number' => $ticketNumber !== '' ? $ticketNumber : null,
                    'target_url' => $targetUrl,
                    'priority' => $meta['priority'],
                    'is_read' => 0,
                    'actor_person_id' => !empty($context['actor_person_id']) ? (int) $context['actor_person_id'] : null,
                    'actor_factor_user_id' => !empty($context['actor_factor_user_id']) ? (string) $context['actor_factor_user_id'] : null,
                    'correlation_key' => $correlation !== '' ? $correlation : null,
                    'created_at' => date('Y-m-d H:i:s')
                ));
            } catch (\Throwable $e) {
                if (stripos($e->getMessage(), 'Duplicate') !== false) {
                    return false;
                }
                throw $e;
            }
        }

        if (!empty($pref['email_enabled'])) {
            $this->queueEmail(
                $notificationId,
                $person,
                $copy,
                $ticketNumber
            );
        } elseif ($notificationId > 0) {
            $this->model->insertDelivery(array(
                'notification_id' => $notificationId,
                'channel' => 'in_app',
                'status' => 'DELIVERED',
                'queued_at' => date('Y-m-d H:i:s'),
                'sent_at' => date('Y-m-d H:i:s'),
                'attempt_count' => 1,
                'created_at' => date('Y-m-d H:i:s')
            ));
        }

        return $notificationId > 0 || !empty($pref['email_enabled']);
    }

    protected function queueEmail($notificationId, array $person, array $copy, $ticketNumber)
    {
        $to = isset($person['work_email']) ? strtolower(trim((string) $person['work_email'])) : '';
        $deliveryId = $this->model->insertDelivery(array(
            'notification_id' => $notificationId > 0 ? $notificationId : 0,
            'channel' => 'email',
            'status' => 'PENDING',
            'queued_at' => date('Y-m-d H:i:s'),
            'attempt_count' => 1,
            'created_at' => date('Y-m-d H:i:s')
        ));

        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->model->updateDelivery($deliveryId, array(
                'status' => 'SKIPPED',
                'last_error' => 'Recipient has no work email.'
            ));
            return;
        }

        try {
            $email = new EmailChannelService();
            $result = $email->queueInternalNotificationEmail(
                $to,
                $copy['title'],
                $copy['message'],
                $ticketNumber
            );

            if (!empty($result['success'])) {
                $this->model->updateDelivery($deliveryId, array(
                    'status' => 'QUEUED',
                    'sent_at' => date('Y-m-d H:i:s')
                ));
                return;
            }

            $this->model->updateDelivery($deliveryId, array(
                'status' => 'FAILED',
                'failed_at' => date('Y-m-d H:i:s'),
                'last_error' => isset($result['message'])
                    ? substr((string) $result['message'], 0, 240)
                    : 'Email queue failed.'
            ));
        } catch (\Throwable $e) {
            $this->model->updateDelivery($deliveryId, array(
                'status' => 'FAILED',
                'failed_at' => date('Y-m-d H:i:s'),
                'last_error' => substr($e->getMessage(), 0, 240)
            ));
        }
    }

    protected function correlationKey($eventKey, $ticketNumber, $personId, array $context)
    {
        if (!empty($context['correlation_key'])) {
            return substr((string) $context['correlation_key'] . ':' . $personId, 0, 190);
        }

        $suffix = isset($context['transition_key'])
            ? (string) $context['transition_key']
            : (isset($context['message_id']) ? (string) $context['message_id'] : '');

        if ($suffix === '' && !empty($context['to_status'])) {
            $suffix = (isset($context['from_status']) ? (string) $context['from_status'] : '')
                . '>'
                . (string) $context['to_status'];
        }

        $base = $eventKey . ':' . $ticketNumber . ':' . $personId;
        if ($suffix !== '') {
            $base .= ':' . $suffix;
        }

        return substr($base, 0, 190);
    }

    protected function copy($eventKey, $ticketNumber, array $ticket, array $context)
    {
        $label = isset($ticket['id']) ? (string) $ticket['id'] : $ticketNumber;
        $customer = isset($ticket['customer']) ? (string) $ticket['customer'] : '';

        $titles = array(
            'ticket.created' => 'New ticket',
            'ticket.assigned' => 'Ticket assigned',
            'ticket.reassigned' => 'Ticket reassigned',
            'ticket.unassigned' => 'Ticket unassigned',
            'ticket.customer_replied' => 'Customer replied',
            'ticket.agent_replied' => 'Agent replied',
            'ticket.status_changed' => 'Status changed',
            'ticket.mentioned' => 'You were mentioned',
            'ticket.followed' => 'Ticket followed',
            'sla.at_risk' => 'SLA at risk',
            'sla.breached' => 'SLA breached',
            'escalation.triggered' => 'SLA escalation',
            'csat.low_rating' => 'Low CSAT rating',
            'kb.review_requested' => 'KB review requested',
            'kb.published' => 'KB article published',
            'automation.failed' => 'Automation failed',
            'automation.send_notification' => isset($context['title']) ? (string) $context['title'] : 'Automation notification'
        );

        $title = isset($titles[$eventKey]) ? $titles[$eventKey] : 'Notification';
        $message = isset($context['message']) && trim((string) $context['message']) !== ''
            ? substr(trim((string) $context['message']), 0, 480)
            : trim($customer . ' ' . $label);

        if ($message === '') {
            $message = $title;
        }

        return array(
            'title' => $title,
            'message' => $message
        );
    }

    public function destinationForRow(array $row)
    {
        $eventKey = isset($row['type']) ? (string) $row['type'] : '';
        $ticketNumber = isset($row['ticket_number']) ? (string) $row['ticket_number'] : '';
        $context = array(
            'entity_type' => isset($row['entity_type']) ? (string) $row['entity_type'] : '',
            'entity_id' => isset($row['entity_id']) ? (string) $row['entity_id'] : ''
        );

        if (strpos($eventKey, 'kb.') === 0 && $context['entity_id'] !== '') {
            $context['article_id'] = (int) $context['entity_id'];
        }

        $stored = isset($row['target_url']) ? $this->trustedInternalUrl((string) $row['target_url']) : '';
        if ($stored !== '' && !$this->storedTargetNeedsCorrection($eventKey, $stored)) {
            return $stored;
        }

        if ($stored === '' && !empty($row['target_url'])) {
            log_message('warning', 'Rejected unsafe notification target for notification ' . (isset($row['id']) ? (int) $row['id'] : 0));
        }

        return $this->targetUrl($eventKey, $ticketNumber, $context);
    }

    protected function storedTargetNeedsCorrection($eventKey, $stored)
    {
        if (strpos($eventKey, 'kb.') === 0 && strpos($stored, '/knowledge/articles/') !== false && strpos($stored, '/edit') === false && strpos($stored, '/preview') === false) {
            return true;
        }

        if (in_array($eventKey, array('sla.at_risk', 'sla.breached', 'escalation.triggered', 'ticket.customer_replied', 'ticket.agent_replied', 'ticket.mentioned'), true) && strpos($stored, '#') === false) {
            return true;
        }

        return false;
    }

    public function trustedInternalUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('#^(javascript|data|vbscript):#i', $url)) {
            return '';
        }

        $fragment = '';
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $fragment = substr($url, $hash + 1);
            $url = substr($url, 0, $hash);
            if (!preg_match('/^[A-Za-z0-9_-]+$/', $fragment)) {
                $fragment = '';
            }
        }

        $base = rtrim((string) site_url('/'), '/');
        if (preg_match('#^https?://#i', $url)) {
            if (stripos($url, $base) !== 0) {
                return '';
            }
            $url = substr($url, strlen($base));
        }

        if ($url === '' || $url[0] !== '/' || strpos($url, '//') === 0 || strpos($url, '\\') !== false) {
            return '';
        }

        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        if (!is_string($path) || strpos($path, '/customer-support/') !== 0) {
            return '';
        }

        if (preg_match('#/customer-support/notifications/?$#', $path)) {
            return '';
        }

        $safe = $path;
        if (is_string($query) && $query !== '' && strpos($query, '://') === false && strpos($query, '//') === false) {
            $safe .= '?' . $query;
        }
        if ($fragment !== '') {
            $safe .= '#' . $fragment;
        }

        return $safe;
    }

    protected function targetUrl($eventKey, $ticketNumber, array $context)
    {
        $explicit = !empty($context['target_url']) ? $this->trustedInternalUrl((string) $context['target_url']) : '';
        if ($explicit !== '') {
            return rtrim((string) site_url('/'), '/') . '/' . ltrim($explicit, '/');
        }

        $ticketNumber = trim((string) $ticketNumber);
        $ticketUrl = $ticketNumber !== ''
            ? site_url('customer-support/tickets/' . rawurlencode($ticketNumber))
            : '';

        if (strpos($eventKey, 'kb.') === 0) {
            $articleId = !empty($context['article_id']) ? (int) $context['article_id'] : 0;
            if ($articleId <= 0 && !empty($context['entity_id'])) {
                $articleId = (int) $context['entity_id'];
            }
            if ($articleId > 0) {
                return site_url('customer-support/knowledge/articles/' . $articleId . '/edit');
            }

            return site_url('customer-support/knowledge');
        }

        if (strpos($eventKey, 'csat.') === 0) {
            return $ticketUrl !== '' ? $ticketUrl : site_url('customer-support/happiness');
        }

        if ($eventKey === 'automation.failed') {
            return site_url('customer-support/automation?tab=history');
        }

        if ($eventKey === 'automation.send_notification') {
            return $ticketUrl !== '' ? $ticketUrl : site_url('customer-support/automation');
        }

        $anchor = '';
        if ($eventKey === 'sla.at_risk' || $eventKey === 'sla.breached' || $eventKey === 'escalation.triggered') {
            $anchor = '#cs-ticket-sla';
        } elseif ($eventKey === 'ticket.customer_replied' || $eventKey === 'ticket.agent_replied' || $eventKey === 'ticket.mentioned') {
            $anchor = '#cs-ticket-conversation';
        }

        if ($ticketUrl !== '') {
            return $ticketUrl . $anchor;
        }

        return site_url('customer-support/dashboard');
    }
}
