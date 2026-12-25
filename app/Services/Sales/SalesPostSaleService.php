<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Post-sale thank-you email and the customer help / query / complaint / feedback flow.
 * Complaints become Customer Support tickets. Sales does not keep a second ticket lifecycle.
 */
class SalesPostSaleService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function onCommercialEvent(array $context, int $orderId, string $event): array
    {
        $this->ensure();
        $event = $this->normalizeEvent($event);
        $settings = $this->settings((int) ($context['company_id'] ?? 1));
        if (($settings['enabled'] ?? '1') !== '1') {
            return array('sent' => false, 'reason' => 'Thank-you email is turned off.');
        }
        if (($settings['trigger'] ?? 'delivered') !== $event) {
            return array('sent' => false, 'reason' => 'This event is not the configured trigger.');
        }
        return $this->sendForOrder($context, $orderId, $event, false, '');
    }

    public function resend(array $context, string $orderNo, string $reason): array
    {
        if (empty($context['is_admin']) && !(new SalesAccessService())->can($context, 'settings.manage')) {
            throw new \RuntimeException('Only an administrator can resend the thank-you email.', 403);
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('A reason is required to resend.');
        }
        $order = $this->orderByNo($orderNo);
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $result = $this->sendForOrder($context, (int) $order['id'], 'resend', true, $reason);
        $this->event((int) $order['company_id'], (int) ($order['account_id'] ?? 0), (string) $order['order_no'], 'Thank you resent', 'By user ' . (int) ($context['user_id'] ?? 0) . '. ' . $reason);
        return $result;
    }

    public function desk(array $context): array
    {
        (new SalesAccessService())->assertCan($context, 'activities.view');
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $queries = $this->visibleQueries($context, $companyId);
        $feedback = $this->model->db()->table('sales_post_sale_feedback')->where('company_id', $companyId)->orderBy('id', 'DESC')->limit(40)->get()->getResultArray();
        return array(
            'settings' => $this->settings($companyId),
            'emails' => $this->emails($companyId),
            'queries' => $queries,
            'feedback' => array_map(array($this, 'feedbackDto'), $feedback),
            'analytics' => $this->analytics($companyId),
            'can_manage' => !empty($context['is_admin']) || (new SalesAccessService())->can($context, 'settings.manage'),
        );
    }

    public function pendingItems(array $context): array
    {
        $this->ensure();
        $items = array();
        foreach ($this->visibleQueries($context, max(1, $this->model->companyId($context))) as $query) {
            if (in_array($query['status'], array('Closed', 'Answered', 'Converted to Ticket'), true)) {
                continue;
            }
            $items[] = array(
                'type' => 'Post-sale query',
                'entity_type' => 'post_sale_query',
                'id' => $query['id'],
                'numeric_id' => $query['numeric_id'],
                'record' => $query['id'],
                'customer' => $query['customer'],
                'owner' => $query['assigned_to'],
                'team' => 'Sales',
                'status' => $query['status'],
                'priority' => 'Medium',
                'age' => $query['created'],
                'action' => 'Reply or create a follow-up. This is not the support ticket.',
                'mode' => 'view',
                'task_id' => 0,
            );
        }
        return array('key' => 'post_sale_queries', 'title' => 'Post-sale queries', 'items' => $items);
    }

    public function publicPayload(string $token): array
    {
        $this->ensure();
        $email = $this->emailByToken($token);
        if (!$email) {
            throw new \InvalidArgumentException('This help link is not valid.');
        }
        $companyId = (int) $email['company_id'];
        $order = array();
        if ($this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->where('id', (int) $email['order_id'])->get()->getRowArray();
            if ($order) {
                $this->registerEntitlements($order, array(
                    'product' => (string) ($email['product_name'] ?? ''),
                    'invoice' => (string) ($email['invoice_no'] ?? ''),
                ));
            }
        }
        $faqs = array();
        if ($this->model->tableExists('sales_support_faqs')) {
            $faqs = $this->model->db()->table('sales_support_faqs')->where('company_id', $companyId)->where('published', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        }
        $purchased = '';
        if (!empty($order)) {
            foreach (array('order_date', 'ordered_at', 'created_at') as $column) {
                if (!empty($order[$column])) {
                    $purchased = (string) $order[$column];
                    break;
                }
            }
        }
        return array(
            'customer' => $this->accountName((int) $email['account_id']),
            'contact' => (string) $email['contact_name'],
            'order' => (string) $email['order_no'],
            'product' => (string) $email['product_name'],
            'invoice' => (string) ($email['invoice_no'] ?? ''),
            'purchased' => $purchased,
            'salesperson' => (string) $email['salesperson_name'],
            'faqs' => $faqs,
            'token' => (string) $email['token'],
        );
    }

    public function askQuestion(string $token, array $input): array
    {
        $email = $this->requireEmail($token);
        $category = trim((string) ($input['category'] ?? 'Other'));
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Please write your question.');
        }
        $query = $this->openQuery($email, $category, $body, 'question');
        $this->appendMessage($email, 'in', 'customer', $body, (string) $email['message_id']);
        $this->notifyOwners($email, 'Post-sale question', $query['id'] . ' · ' . $category);
        $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Query created', $query['id'] . ' · ' . $category);
        return $query;
    }

    public function raiseComplaint(string $token, array $input): array
    {
        $email = $this->requireEmail($token);
        $category = trim((string) ($input['category'] ?? 'Other Complaint'));
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Please describe the issue.');
        }
        $query = $this->openQuery($email, $category, $body, 'complaint');
        $type = $this->complaintType($category);
        $ticket = (new SalesSupportBridgeService())->createTicket($this->systemContext($email), array(
            'subject' => $category . ' · ' . $email['order_no'],
            'description' => $body,
            'email' => (string) $email['contact_email'],
            'contact' => (string) $email['contact_name'],
            'account_id' => (int) $email['account_id'],
            'order_no' => (string) $email['order_no'],
            'product' => (string) $email['product_name'],
            'issue_type' => $type,
            'priority' => 'High',
        ));
        $this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['numeric_id'])->update(array(
            'status' => 'Converted to Ticket',
            'ticket_ref' => (string) ($ticket['id'] ?? ''),
            'ticket_id' => (int) ($ticket['ticket_id'] ?? 0),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->appendMessage($email, 'in', 'customer', $body, (string) $email['message_id']);
        $this->notifyOwners($email, 'Complaint raised', (string) ($ticket['id'] ?? '') . ' · ' . $category);
        $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Ticket created', (string) ($ticket['id'] ?? '') . ' · ' . $category);
        $query['status'] = 'Converted to Ticket';
        $query['ticket'] = (string) ($ticket['id'] ?? '');
        return $query;
    }

    public function saveFeedback(string $token, array $input): array
    {
        $email = $this->requireEmail($token);
        $kind = (string) ($input['kind'] ?? 'sales');
        if (!in_array($kind, array('sales', 'support', 'product'), true)) {
            $kind = 'sales';
        }
        $scores = array();
        foreach ($this->feedbackFields($kind) as $key) {
            $value = (int) ($input[$key] ?? 0);
            if ($value < 1 || $value > 5) {
                throw new \InvalidArgumentException('Each score must be from 1 to 5.');
            }
            $scores[$key] = $value;
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_post_sale_feedback')->insert(array(
            'company_id' => (int) $email['company_id'],
            'email_id' => (int) $email['id'],
            'order_id' => (int) $email['order_id'],
            'account_id' => (int) $email['account_id'],
            'salesperson_user_id' => (int) $email['salesperson_user_id'],
            'kind' => $kind,
            'ticket_ref' => trim((string) ($input['ticket'] ?? '')) ?: null,
            'scores_json' => json_encode($scores),
            'comment' => trim((string) ($input['comment'] ?? '')),
            'created_at' => $now,
        ));
        $overall = (int) ($scores['overall'] ?? 0);
        if ($overall > 0 && $overall <= 2) {
            $this->negativeFollowUp($email, $kind, $overall);
        }
        $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Feedback submitted', ucfirst($kind) . ' experience');
        return array('kind' => $kind, 'scores' => $scores);
    }

    public function ingestReply(array $context, array $payload): array
    {
        (new SalesAccessService())->assertCan($context, 'activities.view');
        $this->ensure();
        $email = $this->matchThread($payload);
        if (!$email) {
            throw new \InvalidArgumentException('The reply does not match a thank-you email.');
        }
        $body = trim((string) ($payload['body'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Reply text is required.');
        }
        $this->appendMessage($email, 'in', 'customer', $body, (string) ($payload['message_id'] ?? ''), (string) ($payload['in_reply_to'] ?? $email['message_id']));
        $this->model->db()->table('sales_post_sale_emails')->where('id', (int) $email['id'])->update(array('status' => 'Replied'));
        $settings = $this->settings((int) $email['company_id']);
        $query = null;
        if (($settings['auto_query'] ?? '1') === '1') {
            $open = $this->model->db()->table('sales_post_sale_queries')->where('email_id', (int) $email['id'])->whereNotIn('status', array('Closed', 'Converted to Ticket'))->orderBy('id', 'DESC')->get()->getRowArray();
            if ($open) {
                $this->model->db()->table('sales_post_sale_queries')->where('id', (int) $open['id'])->update(array(
                    'status' => 'Waiting for Customer' === $open['status'] ? 'In Progress' : $open['status'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $query = $this->queryDto($this->model->db()->table('sales_post_sale_queries')->where('id', (int) $open['id'])->get()->getRowArray());
            } else {
                $query = $this->openQuery($email, 'Other', $body, 'email');
                $this->notifyOwners($email, 'Customer replied after the sale', $query['id']);
                $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Customer replied', $query['id']);
                $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Query created', $query['id']);
            }
        }
        return array(
            'email' => $this->emailDto($email),
            'query' => $query,
            'customer' => $this->accountName((int) $email['account_id']),
            'order' => (string) $email['order_no'],
            'product' => (string) $email['product_name'],
            'salesperson' => (string) $email['salesperson_name'],
        );
    }

    public function replyToQuery(array $context, string $ref, string $body): array
    {
        (new SalesAccessService())->assertCan($context, 'activities.view');
        $query = $this->requireQuery($ref);
        $body = trim($body);
        if ($body === '') {
            throw new \InvalidArgumentException('Reply text is required.');
        }
        $email = $this->model->db()->table('sales_post_sale_emails')->where('id', (int) $query['email_id'])->get()->getRowArray();
        $this->appendMessage($email, 'out', 'staff', $body, (string) $email['message_id']);
        $sent = $this->deliver($context, (string) $email['contact_email'], 'Re: ' . $email['subject'], $this->plainWrap($body), $body);
        $this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['id'])->update(array(
            'status' => 'Answered',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Salesperson replied', (string) $query['query_no']);
        $dto = $this->queryDto($this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['id'])->get()->getRowArray());
        $dto['mail'] = $sent;
        return $dto;
    }

    public function noteQuery(array $context, string $ref, string $note): array
    {
        (new SalesAccessService())->assertCan($context, 'activities.view');
        $query = $this->requireQuery($ref);
        $note = trim($note);
        if ($note === '') {
            throw new \InvalidArgumentException('Note is required.');
        }
        $this->model->db()->table('sales_post_sale_notes')->insert(array(
            'query_id' => (int) $query['id'],
            'body' => $note,
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return $this->queryDto($query);
    }

    public function assignQuery(array $context, string $ref, int $userId): array
    {
        if (empty($context['is_admin']) && !(new SalesAccessService())->can($context, 'leads.assign')) {
            throw new \RuntimeException('Only a manager can reassign a post-sale query.', 403);
        }
        $query = $this->requireQuery($ref);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Choose a person.');
        }
        $this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['id'])->update(array(
            'assigned_user_id' => $userId,
            'status' => 'Assigned',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->queryDto($this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['id'])->get()->getRowArray());
    }

    public function resolveTicket(array $context, string $ticketRef, string $resolution): array
    {
        if (empty($context['is_admin'])) {
            throw new \RuntimeException('Ticket resolution is recorded by Customer Support, not by a salesperson.', 403);
        }
        $resolution = trim($resolution);
        if ($resolution === '') {
            throw new \InvalidArgumentException('Resolution text is required.');
        }
        $bridge = new SalesSupportBridgeService();
        $ticket = $bridge->showTicket($context, $ticketRef);
        $now = date('Y-m-d H:i:s');
        $factor = \Config\Database::connect('default');
        $factor->table('tickets')->where('id', (int) $ticket['ticket_id'])->update(array(
            'status' => 'closed',
            'last_activity_at' => $now,
            'closed_at' => $now,
        ));
        $factor->table('ticket_comments')->insert(array(
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => $now,
            'description' => $resolution,
            'ticket_id' => (int) $ticket['ticket_id'],
            'files' => '',
            'deleted' => 0,
        ));
        $query = $this->model->db()->table('sales_post_sale_queries')->where('ticket_ref', $ticket['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        if ($query) {
            $this->model->db()->table('sales_post_sale_queries')->where('id', (int) $query['id'])->update(array(
                'resolved_at' => $now,
                'resolution' => $resolution,
                'updated_at' => $now,
            ));
            $email = $this->model->db()->table('sales_post_sale_emails')->where('id', (int) $query['email_id'])->get()->getRowArray();
            if ($email) {
                $link = $this->link((string) $email['token'], 'feedback') . '&kind=support&ticket=' . rawurlencode($ticket['id']);
                $html = '<p>Your issue has been resolved.</p><p>Ticket ' . htmlspecialchars($ticket['id']) . '<br>Issue: ' . htmlspecialchars((string) $ticket['subject']) . '<br>Resolution: ' . htmlspecialchars($resolution) . '<br>Resolved: ' . htmlspecialchars($now) . '</p>'
                    . '<p><a href="' . htmlspecialchars($link) . '">Give Feedback</a></p>';
                $this->deliver($context, (string) $email['contact_email'], 'Your issue has been resolved – ' . $ticket['id'], $resolution, $html);
                $this->appendMessage($email, 'out', 'resolution', $resolution, (string) $email['message_id']);
                $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Ticket resolved', $ticket['id']);
            }
        }
        return $bridge->showTicket($context, $ticketRef);
    }

    public function saveSettings(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !(new SalesAccessService())->can($context, 'settings.manage')) {
            throw new \RuntimeException('Only an administrator can change after-sales settings.', 403);
        }
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $allowed = array(
            'enabled', 'trigger', 'sender', 'reply_to', 'template', 'auto_query', 'auto_ticket',
            'weight_revenue', 'weight_conversion', 'weight_tasks', 'weight_feedback', 'weight_relationship',
            'rel_sales_feedback', 'rel_support_feedback', 'rel_repeat_complaints', 'rel_open_issues', 'rel_follow_up', 'rel_repeat_purchase',
        );
        foreach ($allowed as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $this->putSetting($companyId, $key, trim((string) $payload[$key]));
        }
        return $this->settings($companyId);
    }

    public function timelineForAccount(int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_post_sale_events')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_post_sale_events')->where('account_id', $accountId)->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'when' => (string) $row['created_at'],
                'event' => (string) $row['event'],
                'detail' => (string) $row['detail'],
                'actor' => 'After sales',
            );
        }
        return $out;
    }

    public function feedbackAverage(int $ownerId, string $kind): ?float
    {
        if ($ownerId <= 0 || !$this->model->tableExists('sales_post_sale_feedback')) {
            return null;
        }
        $rows = $this->model->db()->table('sales_post_sale_feedback')->where('salesperson_user_id', $ownerId)->where('kind', $kind)->get()->getResultArray();
        $sum = 0;
        $n = 0;
        foreach ($rows as $row) {
            $scores = json_decode((string) $row['scores_json'], true) ?: array();
            if (!empty($scores['overall'])) {
                $sum += (int) $scores['overall'];
                $n++;
            }
        }
        return $n > 0 ? round($sum / $n, 2) : null;
    }

    public function relationshipScore(int $accountId): array
    {
        $this->ensure();
        $companyId = 1;
        $account = $this->model->db()->table('sales_accounts')->select('company_id')->where('id', $accountId)->get()->getRowArray();
        if ($account) {
            $companyId = (int) $account['company_id'];
        }
        $weights = $this->settings($companyId);
        $sales = $this->averageForAccount($accountId, 'sales');
        $support = $this->averageForAccount($accountId, 'support');
        $complaints = (int) $this->model->db()->table('sales_post_sale_queries')->where('account_id', $accountId)->where('origin', 'complaint')->countAllResults();
        $open = (int) $this->model->db()->table('sales_post_sale_queries')->where('account_id', $accountId)->whereNotIn('status', array('Closed', 'Answered', 'Converted to Ticket'))->countAllResults();
        $orders = 0;
        if ($this->model->tableExists('sales_orders')) {
            $orders = (int) $this->model->db()->table('sales_orders')->where('account_id', $accountId)->countAllResults();
        }
        $parts = array(
            'sales_feedback' => $sales === null ? 0 : ($sales / 5) * (float) $weights['rel_sales_feedback'],
            'support_feedback' => $support === null ? 0 : ($support / 5) * (float) $weights['rel_support_feedback'],
            'repeat_complaints' => max(0, (float) $weights['rel_repeat_complaints'] - ($complaints * 5)),
            'open_issues' => max(0, (float) $weights['rel_open_issues'] - ($open * 5)),
            'follow_up' => (float) $weights['rel_follow_up'],
            'repeat_purchase' => $orders > 1 ? (float) $weights['rel_repeat_purchase'] : 0,
        );
        return array('score' => round(array_sum($parts), 1), 'parts' => $parts, 'weights' => array(
            'rel_sales_feedback' => $weights['rel_sales_feedback'],
            'rel_support_feedback' => $weights['rel_support_feedback'],
            'rel_repeat_complaints' => $weights['rel_repeat_complaints'],
            'rel_open_issues' => $weights['rel_open_issues'],
            'rel_follow_up' => $weights['rel_follow_up'],
            'rel_repeat_purchase' => $weights['rel_repeat_purchase'],
        ));
    }

    protected function sendForOrder(array $context, int $orderId, string $event, bool $force, string $reason): array
    {
        $this->ensure();
        $order = $this->model->db()->table('sales_orders')->where('id', $orderId)->get()->getRowArray();
        if (!$order) {
            throw new \InvalidArgumentException('Sales order not found.');
        }
        $existing = $this->model->db()->table('sales_post_sale_emails')->where('order_id', $orderId)->get()->getRowArray();
        if ($existing && !$force) {
            return array('sent' => false, 'reason' => 'A thank-you email was already created for this order.', 'email' => $this->emailDto($existing));
        }
        $pack = $this->orderPack($order);
        $token = $existing ? (string) $existing['token'] : bin2hex(random_bytes(16));
        $messageId = $existing ? (string) $existing['message_id'] : ('<ps.' . $token . '@efactor.local>');
        $settings = $this->settings((int) $order['company_id']);
        $subject = 'Thank you for buying with us – ' . $pack['customer'] . ' [PS ' . $token . ']';
        $html = $this->renderHtml($settings, $pack, $token);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => (int) $order['company_id'],
            'order_id' => $orderId,
            'order_no' => (string) $order['order_no'],
            'account_id' => (int) ($order['account_id'] ?? 0),
            'contact_name' => $pack['contact'],
            'contact_email' => $pack['email'],
            'token' => $token,
            'message_id' => $messageId,
            'thread_id' => $messageId,
            'subject' => $subject,
            'body_html' => $html,
            'product_name' => $pack['product'],
            'invoice_no' => $pack['invoice'],
            'salesperson_user_id' => (int) $pack['salesperson_id'],
            'salesperson_name' => $pack['salesperson'],
            'trigger_event' => $event,
            'status' => 'Queued',
            'provider_detail' => '',
            'sent_at' => null,
            'created_at' => $existing['created_at'] ?? $now,
        );
        if ($existing) {
            unset($row['created_at'], $row['token'], $row['message_id'], $row['thread_id']);
            $this->model->db()->table('sales_post_sale_emails')->where('id', (int) $existing['id'])->update($row);
            $emailId = (int) $existing['id'];
            $this->model->db()->table('sales_post_sale_resends')->insert(array(
                'email_id' => $emailId,
                'resent_by' => (int) ($context['user_id'] ?? 0),
                'reason' => $reason,
                'created_at' => $now,
            ));
        } else {
            $this->model->db()->table('sales_post_sale_emails')->insert($row);
            $emailId = (int) $this->model->db()->insertID();
            $this->event((int) $order['company_id'], (int) ($order['account_id'] ?? 0), (string) $order['order_no'], 'Thank you email queued', $subject);
            $this->registerEntitlements($order, $pack);
        }
        $mail = $this->deliver($context, $pack['email'], $subject, strip_tags($html), $html);
        $status = !empty($mail['success']) ? 'Sent' : 'Failed';
        $this->model->db()->table('sales_post_sale_emails')->where('id', $emailId)->update(array(
            'status' => $status,
            'provider_detail' => substr((string) ($mail['message'] ?? ''), 0, 250),
            'sent_at' => $status === 'Sent' ? $now : null,
        ));
        $saved = $this->model->db()->table('sales_post_sale_emails')->where('id', $emailId)->get()->getRowArray();
        if (!$existing) {
            $this->appendMessage($saved, 'out', 'thank_you', 'Thank you for choosing E-Factor.', '');
        }
        if ($status === 'Sent') {
            $this->event((int) $order['company_id'], (int) ($order['account_id'] ?? 0), (string) $order['order_no'], 'Thank you email sent', $pack['email']);
        }
        return array('sent' => $status === 'Sent', 'status' => $status, 'mail' => $mail, 'email' => $this->emailDto($saved));
    }

    protected function orderPack(array $order): array
    {
        $account = $this->model->db()->table('sales_accounts')->where('id', (int) ($order['account_id'] ?? 0))->get()->getRowArray() ?: array();
        $contact = $this->model->db()->table('sales_contacts')->where('account_id', (int) ($order['account_id'] ?? 0))->orderBy('id', 'ASC')->get()->getRowArray() ?: array();
        $item = $this->model->db()->table('sales_order_items')->where('order_id', (int) $order['id'])->orderBy('id', 'ASC')->get()->getRowArray() ?: array();
        $invoiceNo = '';
        if ($this->model->tableExists('sales_invoices') && $this->model->db()->fieldExists('order_id', 'sales_invoices')) {
            $invoice = $this->model->db()->table('sales_invoices')->select('invoice_no')->where('order_id', (int) $order['id'])->orderBy('id', 'DESC')->get()->getRowArray();
            $invoiceNo = (string) ($invoice['invoice_no'] ?? '');
        }
        $ownerId = (int) ($order['owner_user_id'] ?? 0);
        $email = trim((string) ($contact['email'] ?? ''));
        if ($email === '') {
            $email = trim((string) ($account['email'] ?? ''));
        }
        $first = trim((string) ($contact['name'] ?? 'Customer'));
        $first = preg_split('/\s+/', $first)[0];
        return array(
            'customer' => (string) ($account['name'] ?? 'Customer'),
            'contact' => (string) ($contact['name'] ?? 'Customer'),
            'first' => $first,
            'email' => $email,
            'order' => (string) $order['order_no'],
            'product' => (string) ($item['product_name'] ?? ''),
            'invoice' => $invoiceNo,
            'salesperson_id' => $ownerId,
            'salesperson' => $this->model->personLabel($ownerId),
            'delivery' => (string) ($order['fulfilment_status'] ?? ''),
        );
    }

    protected function renderHtml(array $settings, array $pack, string $token): string
    {
        $template = trim((string) ($settings['template'] ?? ''));
        $links = array(
            'faq' => $this->link($token, 'faq'),
            'support' => $this->link($token, 'support'),
            'ticket' => $this->link($token, 'ticket'),
            'tickets' => $this->link($token, 'tickets'),
            'question' => $this->link($token, 'question'),
            'complaint' => $this->link($token, 'complaint'),
            'feedback' => $this->link($token, 'feedback') . '&kind=sales',
        );
        if ($template === '') {
            $template = '<p>Dear {{contact_first}},</p>'
                . '<p>Thank you for choosing E-Factor.</p>'
                . '<p>We appreciate your business and hope the product/service meets your expectations.</p>'
                . '<p>Order: {{order}}<br>Product: {{product}}<br>Salesperson: {{salesperson}}</p>'
                . '<p>Your purchase is complete. After-sales support is now available for the product you bought.</p>'
                . '<p><a href="{{support_link}}">Get Support</a><br>'
                . '<a href="{{ticket_link}}">Raise a Ticket</a><br>'
                . '<a href="{{tickets_link}}">View My Tickets</a></p>'
                . '<p>You can also reply directly to this email.</p><p>Regards,<br>E-Factor Team</p>';
        }
        $map = array(
            '{{customer}}' => $pack['customer'],
            '{{contact}}' => $pack['contact'],
            '{{contact_first}}' => $pack['first'],
            '{{order}}' => $pack['order'],
            '{{invoice}}' => $pack['invoice'] !== '' ? $pack['invoice'] : 'Not issued',
            '{{product}}' => $pack['product'],
            '{{salesperson}}' => $pack['salesperson'],
            '{{delivery}}' => $pack['delivery'],
            '{{faq_link}}' => $links['faq'],
            '{{support_link}}' => $links['support'],
            '{{ticket_link}}' => $links['ticket'],
            '{{tickets_link}}' => $links['tickets'],
            '{{question_link}}' => $links['question'],
            '{{complaint_link}}' => $links['complaint'],
            '{{feedback_link}}' => $links['feedback'],
        );
        return strtr($template, $map);
    }

    protected function link(string $token, string $view): string
    {
        return rtrim(site_url('sales/customer-after-sales/' . $token), '/') . '?view=' . rawurlencode($view);
    }

    protected function deliver(array $context, string $to, string $subject, string $text, string $html): array
    {
        if (trim($to) === '') {
            return array('success' => false, 'message' => 'Customer email is missing.');
        }
        try {
            $brandId = (int) ($context['brand_id'] ?? 0);
            return (new SalesMailService())->sendHtml($brandId, $to, $subject, $html, $text);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    protected function openQuery(array $email, string $category, string $body, string $origin): array
    {
        $now = date('Y-m-d H:i:s');
        $no = 'PSQ-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
        $this->model->db()->table('sales_post_sale_queries')->insert(array(
            'company_id' => (int) $email['company_id'],
            'email_id' => (int) $email['id'],
            'query_no' => $no,
            'origin' => $origin,
            'category' => $category,
            'subject' => $category,
            'body' => $body,
            'status' => 'Assigned',
            'assigned_user_id' => (int) $email['salesperson_user_id'],
            'account_id' => (int) $email['account_id'],
            'order_no' => (string) $email['order_no'],
            'product_name' => (string) $email['product_name'],
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        return $this->queryDto($this->model->db()->table('sales_post_sale_queries')->where('id', $id)->get()->getRowArray());
    }

    protected function appendMessage(array $email, string $direction, string $kind, string $body, string $inReplyTo, string $messageId = ''): void
    {
        $this->model->db()->table('sales_post_sale_messages')->insert(array(
            'email_id' => (int) $email['id'],
            'direction' => $direction,
            'kind' => $kind,
            'message_id' => $messageId !== '' ? $messageId : ('<psm.' . bin2hex(random_bytes(6)) . '@efactor.local>'),
            'in_reply_to' => $inReplyTo,
            'references_header' => (string) ($email['thread_id'] ?? ''),
            'body' => $body,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function matchThread(array $payload): ?array
    {
        $blob = (string) ($payload['subject'] ?? '') . "\n" . (string) ($payload['body'] ?? '') . "\n" . (string) ($payload['in_reply_to'] ?? '') . "\n" . (string) ($payload['references'] ?? '');
        if (preg_match('/\[PS ([a-f0-9]{32})\]/i', $blob, $m)) {
            return $this->emailByToken($m[1]);
        }
        $replyTo = trim((string) ($payload['in_reply_to'] ?? ''));
        if ($replyTo !== '') {
            $row = $this->model->db()->table('sales_post_sale_emails')->where('message_id', $replyTo)->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return null;
    }

    protected function notifyOwners(array $email, string $title, string $message): void
    {
        $ids = array((int) $email['salesperson_user_id']);
        if ($this->model->tableExists('sales_user_roles') && $this->model->tableExists('sales_roles')) {
            $ownQ = $this->model->db()->table('sales_user_roles')->select('sales_user_roles.user_id')
                ->join('sales_roles', 'sales_roles.code = sales_user_roles.role_key')
                ->whereIn('sales_roles.code', array('sales_administrator', 'sales_manager', 'sales_head'));
            if ($this->model->salesUserRolesHasColumn('company_id')) {
                $ownQ->where('sales_user_roles.company_id', (int) $email['company_id']);
            } elseif ($this->model->salesUserRolesHasColumn('brand_id')) {
                $factorBrand = $this->model->factorBrandId(array(
                    'company_id' => (int) $email['company_id'],
                    'brand_id' => (int) ($email['brand_id'] ?? $email['company_id']),
                ));
                if ($factorBrand !== '') {
                    $ownQ->where('sales_user_roles.brand_id', $factorBrand);
                }
            }
            $rows = $ownQ->get()->getResultArray();
            foreach ($rows as $row) {
                $ids[] = (int) $row['user_id'];
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$this->model->tableExists('sales_notifications')) {
            return;
        }
        foreach ($ids as $userId) {
            $this->model->db()->table('sales_notifications')->insert(array(
                'company_id' => (int) $email['company_id'],
                'brand_id' => 1,
                'user_id' => $userId,
                'type' => 'post_sale',
                'title' => $title,
                'message' => $message,
                'entity_type' => 'post_sale',
                'entity_id' => (int) $email['id'],
                'action_url' => '#sales/support?tab=postsale',
                'created_by' => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function negativeFollowUp(array $email, string $kind, int $score): void
    {
        try {
            (new SalesOperationsService())->createTask($this->systemContext($email), array(
                'title' => 'Follow up negative ' . $kind . ' feedback for ' . $email['order_no'],
                'assigned_to' => (int) $email['salesperson_user_id'],
                'related_entity_type' => 'post_sale',
                'related_label' => (string) $email['order_no'],
                'description' => 'Score ' . $score . '/5. This follow-up is not a support ticket.',
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function visibleQueries(array $context, int $companyId): array
    {
        $rows = $this->model->db()->table('sales_post_sale_queries')->where('company_id', $companyId)->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $admin = !empty($context['is_admin']) || in_array((string) ($context['access_scope'] ?? ''), array('organisation', 'company', 'all', 'team'), true);
        $uid = (int) ($context['user_id'] ?? 0);
        $out = array();
        foreach ($rows as $row) {
            if (!$admin && (int) ($row['assigned_user_id'] ?? 0) !== $uid) {
                continue;
            }
            $out[] = $this->queryDto($row);
        }
        return $out;
    }

    protected function queryDto(array $row): array
    {
        return array(
            'id' => (string) ($row['query_no'] ?? ''),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'email_id' => (int) ($row['email_id'] ?? 0),
            'customer' => $this->accountName((int) ($row['account_id'] ?? 0)),
            'account_id' => (int) ($row['account_id'] ?? 0),
            'order' => (string) ($row['order_no'] ?? ''),
            'product' => (string) ($row['product_name'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'body' => (string) ($row['body'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'origin' => (string) ($row['origin'] ?? ''),
            'assigned_to' => $this->model->personLabel((int) ($row['assigned_user_id'] ?? 0)),
            'assigned_user_id' => (int) ($row['assigned_user_id'] ?? 0),
            'ticket' => (string) ($row['ticket_ref'] ?? ''),
            'created' => (string) ($row['created_at'] ?? ''),
            'resolved_at' => (string) ($row['resolved_at'] ?? ''),
        );
    }

    protected function emails(int $companyId): array
    {
        $rows = $this->model->db()->table('sales_post_sale_emails')->where('company_id', $companyId)->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        return array_map(array($this, 'emailDto'), $rows);
    }

    protected function emailDto(array $row): array
    {
        return array(
            'order' => (string) ($row['order_no'] ?? ''),
            'customer' => $this->accountName((int) ($row['account_id'] ?? 0)),
            'contact' => (string) ($row['contact_name'] ?? ''),
            'email' => (string) ($row['contact_email'] ?? ''),
            'product' => (string) ($row['product_name'] ?? ''),
            'salesperson' => (string) ($row['salesperson_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'trigger' => (string) ($row['trigger_event'] ?? ''),
            'sent_at' => (string) ($row['sent_at'] ?? ''),
            'provider' => (string) ($row['provider_detail'] ?? ''),
            'token' => (string) ($row['token'] ?? ''),
            'opened' => 'Not confirmed',
            'delivered' => 'Not confirmed',
            'clicked' => 'Not confirmed',
        );
    }

    protected function feedbackDto(array $row): array
    {
        return array(
            'kind' => (string) $row['kind'],
            'customer' => $this->accountName((int) $row['account_id']),
            'salesperson' => $this->model->personLabel((int) $row['salesperson_user_id']),
            'scores' => json_decode((string) $row['scores_json'], true) ?: array(),
            'comment' => (string) ($row['comment'] ?? ''),
            'ticket' => (string) ($row['ticket_ref'] ?? ''),
            'at' => (string) $row['created_at'],
        );
    }

    protected function analytics(int $companyId): array
    {
        $queries = $this->model->db()->table('sales_post_sale_queries')->where('company_id', $companyId)->get()->getResultArray();
        $raised = 0;
        $open = 0;
        $resolved = 0;
        $hours = array();
        $byCustomer = array();
        $byProduct = array();
        $bySales = array();
        foreach ($queries as $row) {
            if (($row['origin'] ?? '') !== 'complaint' && ($row['ticket_ref'] ?? '') === '') {
                continue;
            }
            if (($row['ticket_ref'] ?? '') === '') {
                continue;
            }
            $raised++;
            if (!empty($row['resolved_at'])) {
                $resolved++;
                $start = strtotime((string) $row['created_at']);
                $end = strtotime((string) $row['resolved_at']);
                if ($start && $end && $end >= $start) {
                    $hours[] = ($end - $start) / 3600;
                }
            } else {
                $open++;
            }
            $customer = $this->accountName((int) $row['account_id']);
            $byCustomer[$customer] = ($byCustomer[$customer] ?? 0) + 1;
            $product = (string) ($row['product_name'] ?? 'Unknown');
            $byProduct[$product] = ($byProduct[$product] ?? 0) + 1;
            $who = $this->model->personLabel((int) ($row['assigned_user_id'] ?? 0));
            $bySales[$who] = ($bySales[$who] ?? 0) + 1;
        }
        $salesScores = array();
        $supportScores = array();
        $negative = 0;
        if ($this->model->tableExists('sales_post_sale_feedback')) {
            foreach ($this->model->db()->table('sales_post_sale_feedback')->where('company_id', $companyId)->get()->getResultArray() as $row) {
                $scores = json_decode((string) $row['scores_json'], true) ?: array();
                $overall = (int) ($scores['overall'] ?? 0);
                if ($overall > 0 && $overall <= 2) {
                    $negative++;
                }
                if ($row['kind'] === 'sales' && $overall > 0) {
                    $salesScores[] = $overall;
                }
                if ($row['kind'] === 'support' && $overall > 0) {
                    $supportScores[] = $overall;
                }
            }
        }
        $repeat = 0;
        foreach ($byCustomer as $count) {
            if ($count > 1) {
                $repeat++;
            }
        }
        return array(
            'tickets_raised' => $raised,
            'tickets_resolved' => $resolved,
            'open_tickets' => $open,
            'avg_first_response_hours' => null,
            'avg_resolution_hours' => $hours ? round(array_sum($hours) / count($hours), 2) : null,
            'by_customer' => $byCustomer,
            'by_product' => $byProduct,
            'by_salesperson' => $bySales,
            'repeat_complaint_customers' => $repeat,
            'sales_feedback' => $salesScores ? round(array_sum($salesScores) / count($salesScores), 2) : null,
            'support_feedback' => $supportScores ? round(array_sum($supportScores) / count($supportScores), 2) : null,
            'negative_feedback' => $negative,
            'first_response_note' => 'First response time is not stored on the Customer Support ticket, so it is not calculated.',
        );
    }

    protected function settings(int $companyId): array
    {
        $defaults = array(
            'enabled' => '1',
            'trigger' => 'delivered',
            'sender' => '',
            'reply_to' => '',
            'template' => '',
            'auto_query' => '1',
            'auto_ticket' => '1',
            'weight_revenue' => '40',
            'weight_conversion' => '20',
            'weight_tasks' => '15',
            'weight_feedback' => '15',
            'weight_relationship' => '10',
            'rel_sales_feedback' => '25',
            'rel_support_feedback' => '15',
            'rel_repeat_complaints' => '15',
            'rel_open_issues' => '15',
            'rel_follow_up' => '15',
            'rel_repeat_purchase' => '15',
        );
        if (!$this->model->tableExists('sales_post_sale_settings')) {
            return $defaults;
        }
        foreach ($this->model->db()->table('sales_post_sale_settings')->where('company_id', $companyId)->get()->getResultArray() as $row) {
            $defaults[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $defaults;
    }

    protected function putSetting(int $companyId, string $key, string $value): void
    {
        $existing = $this->model->db()->table('sales_post_sale_settings')->where('company_id', $companyId)->where('setting_key', $key)->get()->getRowArray();
        if ($existing) {
            $this->model->db()->table('sales_post_sale_settings')->where('id', (int) $existing['id'])->update(array('setting_value' => $value));
        } else {
            $this->model->db()->table('sales_post_sale_settings')->insert(array(
                'company_id' => $companyId,
                'setting_key' => $key,
                'setting_value' => $value,
            ));
        }
    }

    protected function event(int $companyId, int $accountId, string $orderNo, string $event, string $detail): void
    {
        $this->model->db()->table('sales_post_sale_events')->insert(array(
            'company_id' => $companyId,
            'account_id' => $accountId,
            'order_no' => $orderNo,
            'event' => $event,
            'detail' => $detail,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function requireEmail(string $token): array
    {
        $this->ensure();
        $email = $this->emailByToken($token);
        if (!$email) {
            throw new \InvalidArgumentException('This help link is not valid.');
        }
        return $email;
    }

    protected function emailByToken(string $token): ?array
    {
        $token = strtolower(trim($token));
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $row = $this->model->db()->table('sales_post_sale_emails')->where('token', $token)->get()->getRowArray();
        return $row ?: null;
    }

    protected function requireQuery(string $ref): array
    {
        $this->ensure();
        $row = $this->model->db()->table('sales_post_sale_queries')->where('query_no', $ref)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Post-sale query not found.');
        }
        return $row;
    }

    protected function orderByNo(string $orderNo): ?array
    {
        $row = $this->model->db()->table('sales_orders')->where('order_no', trim($orderNo))->get()->getRowArray();
        return $row ?: null;
    }

    protected function accountName(int $id): string
    {
        if ($id <= 0) {
            return '';
        }
        $row = $this->model->db()->table('sales_accounts')->select('name')->where('id', $id)->get()->getRowArray();
        return (string) ($row['name'] ?? '');
    }

    protected function averageForAccount(int $accountId, string $kind): ?float
    {
        $rows = $this->model->db()->table('sales_post_sale_feedback')->where('account_id', $accountId)->where('kind', $kind)->get()->getResultArray();
        $sum = 0;
        $n = 0;
        foreach ($rows as $row) {
            $scores = json_decode((string) $row['scores_json'], true) ?: array();
            if (!empty($scores['overall'])) {
                $sum += (int) $scores['overall'];
                $n++;
            }
        }
        return $n ? $sum / $n : null;
    }

    protected function systemContext(array $email): array
    {
        return array(
            'user_id' => (int) ($email['salesperson_user_id'] ?? 0),
            'company_id' => (int) $email['company_id'],
            'brand_id' => 1,
            'is_admin' => true,
            'can_access' => true,
            'permissions' => array('sales.*'),
            'access_scope' => 'organisation',
        );
    }

    protected function complaintType(string $category): string
    {
        $map = array(
            'Product Not Working' => 'Product Issue',
            'Installation Issue' => 'Installation Issue',
            'Configuration Issue' => 'Configuration Issue',
            'Damaged Product' => 'Product Issue',
            'Warranty Claim' => 'Warranty Claim',
            'Replacement' => 'Replacement Request',
            'Repair' => 'Repair Request',
            'Service Request' => 'Service Request',
            'Software Issue' => 'Software Issue',
            'Delivery Issue' => 'Delivery Issue',
        );
        return $map[$category] ?? 'Other';
    }

    protected function feedbackFields(string $kind): array
    {
        if ($kind === 'support') {
            return array('response_time', 'communication', 'resolution_quality', 'resolution_time', 'overall');
        }
        if ($kind === 'product') {
            return array('quality', 'ease', 'reliability', 'value', 'overall');
        }
        return array('communication', 'response_time', 'product_knowledge', 'professionalism', 'follow_up', 'overall');
    }

    protected function normalizeEvent(string $event): string
    {
        $event = strtolower(trim($event));
        $map = array(
            'order_confirmed' => 'order_confirmed',
            'confirmed' => 'order_confirmed',
            'delivered' => 'delivered',
            'delivery' => 'delivered',
            'invoice_paid' => 'invoice_paid',
            'paid' => 'invoice_paid',
            'order_completed' => 'order_completed',
            'completed' => 'order_completed',
        );
        return $map[$event] ?? $event;
    }

    protected function plainWrap(string $body): string
    {
        return $body;
    }

    public function ensure(): void
    {
        $db = $this->model->db();
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_emails (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            order_id INT UNSIGNED NOT NULL,
            order_no VARCHAR(40) NOT NULL,
            account_id INT UNSIGNED NOT NULL DEFAULT 0,
            contact_name VARCHAR(150) NULL,
            contact_email VARCHAR(190) NULL,
            token CHAR(32) NOT NULL,
            message_id VARCHAR(190) NOT NULL,
            thread_id VARCHAR(190) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body_html MEDIUMTEXT NULL,
            product_name VARCHAR(200) NULL,
            invoice_no VARCHAR(40) NULL,
            salesperson_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            salesperson_name VARCHAR(150) NULL,
            trigger_event VARCHAR(40) NOT NULL,
            status VARCHAR(20) NOT NULL,
            provider_detail VARCHAR(255) NULL,
            sent_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY order_id (order_id),
            UNIQUE KEY token (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email_id INT UNSIGNED NOT NULL,
            direction VARCHAR(10) NOT NULL,
            kind VARCHAR(20) NOT NULL,
            message_id VARCHAR(190) NULL,
            in_reply_to VARCHAR(190) NULL,
            references_header VARCHAR(255) NULL,
            body MEDIUMTEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY email_id (email_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_queries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            email_id INT UNSIGNED NOT NULL,
            query_no VARCHAR(40) NOT NULL,
            origin VARCHAR(20) NOT NULL,
            category VARCHAR(80) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body MEDIUMTEXT NULL,
            status VARCHAR(40) NOT NULL,
            assigned_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            account_id INT UNSIGNED NOT NULL DEFAULT 0,
            order_no VARCHAR(40) NULL,
            product_name VARCHAR(200) NULL,
            ticket_id INT UNSIGNED NULL,
            ticket_ref VARCHAR(40) NULL,
            resolution MEDIUMTEXT NULL,
            resolved_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY query_no (query_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_feedback (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            email_id INT UNSIGNED NOT NULL,
            order_id INT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL DEFAULT 0,
            salesperson_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            kind VARCHAR(20) NOT NULL,
            ticket_ref VARCHAR(40) NULL,
            scores_json TEXT NOT NULL,
            comment TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL DEFAULT 0,
            order_no VARCHAR(40) NULL,
            event VARCHAR(80) NOT NULL,
            detail VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY account_id (account_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_resends (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            email_id INT UNSIGNED NOT NULL,
            resent_by INT UNSIGNED NOT NULL DEFAULT 0,
            reason VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_notes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            query_id INT UNSIGNED NOT NULL,
            body TEXT NOT NULL,
            created_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_settings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            setting_key VARCHAR(80) NOT NULL,
            setting_value VARCHAR(255) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY company_key (company_id, setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_entitlements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL DEFAULT 0,
            order_id INT UNSIGNED NOT NULL,
            order_no VARCHAR(40) NOT NULL,
            product_name VARCHAR(200) NOT NULL,
            invoice_no VARCHAR(40) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY order_product (order_id, product_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_post_sale_submissions (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            token CHAR(32) NOT NULL,
            submission_key VARCHAR(80) NOT NULL,
            ticket_ref VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY token_key (token, submission_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->seedFaqs();
    }

    public function productsForToken(string $token): array
    {
        return $this->purchasedProducts($this->requireEmail($token));
    }

    public function purchasedProducts(array $email): array
    {
        $names = array();
        if ($this->model->tableExists('sales_order_items')) {
            $rows = $this->model->db()->table('sales_order_items')->select('product_name')->where('order_id', (int) $email['order_id'])->get()->getResultArray();
            foreach ($rows as $row) {
                $name = trim((string) ($row['product_name'] ?? ''));
                if ($name !== '') {
                    $names[$name] = $name;
                }
            }
        }
        $fallback = trim((string) ($email['product_name'] ?? ''));
        if (!$names && $fallback !== '') {
            $names[$fallback] = $fallback;
        }
        return array_values($names);
    }

    public function registerEntitlements(array $order, array $pack): void
    {
        $this->ensure();
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0) {
            return;
        }
        $products = $this->purchasedProducts(array(
            'order_id' => $orderId,
            'product_name' => (string) ($pack['product'] ?? ''),
        ));
        $now = date('Y-m-d H:i:s');
        foreach ($products as $product) {
            $exists = $this->model->db()->table('sales_support_entitlements')
                ->where('order_id', $orderId)
                ->where('product_name', $product)
                ->countAllResults();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_support_entitlements')->insert(array(
                'company_id' => (int) ($order['company_id'] ?? 1),
                'account_id' => (int) ($order['account_id'] ?? 0),
                'order_id' => $orderId,
                'order_no' => (string) ($order['order_no'] ?? ''),
                'product_name' => $product,
                'invoice_no' => (string) ($pack['invoice'] ?? ''),
                'status' => 'active',
                'created_at' => $now,
            ));
        }
    }

    public function ticketsForToken(string $token): array
    {
        $email = $this->requireEmail($token);
        if (!$this->model->tableExists('sales_support_links')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_support_links')
            ->where('company_id', (int) $email['company_id'])
            ->where('account_id', (int) $email['account_id'])
            ->orderBy('id', 'DESC')
            ->limit(30)
            ->get()->getResultArray();
        $bridge = new SalesSupportBridgeService();
        $out = array();
        foreach ($rows as $row) {
            $ticket = array();
            if ($this->model->tableExists('sales_support_tickets')) {
                $ticket = $this->model->db()->table('sales_support_tickets')
                    ->where('ticket_ref', (string) $row['ticket_ref'])
                    ->where('account_id', (int) $email['account_id'])
                    ->get()->getRowArray() ?: array();
            }
            $statusKey = (string) ($ticket['status'] ?? '');
            $out[] = array(
                'ref' => (string) $row['ticket_ref'],
                'subject' => (string) ($ticket['subject'] ?? ''),
                'product' => (string) ($ticket['product_name'] ?? $row['product_name'] ?? ''),
                'priority' => (string) ($ticket['priority'] ?? $row['priority'] ?? ''),
                'order' => (string) ($row['order_no'] ?? ''),
                'status' => $statusKey !== '' ? $bridge->statusLabel($statusKey) : 'Open',
                'status_key' => $statusKey !== '' ? $statusKey : 'open',
                'created' => (string) ($ticket['created_at'] ?? $row['created_at'] ?? ''),
                'updated' => (string) ($ticket['updated_at'] ?? $ticket['created_at'] ?? $row['created_at'] ?? ''),
            );
        }
        return $out;
    }

    public function ticketThread(string $token, string $ref): array
    {
        $email = $this->requireEmail($token);
        $thread = (new SalesSupportBridgeService())->publicThread($ref, (int) $email['account_id']);
        $comments = array();
        foreach ($thread['comments'] as $row) {
            $comments[] = array(
                'at' => (string) ($row['at'] ?? ''),
                'by' => (string) ($row['by'] ?? '') === 'Support' ? 'Support' : 'You',
                'body' => (string) ($row['body'] ?? ''),
            );
        }
        return array(
            'ref' => (string) $thread['ref'],
            'subject' => (string) ($thread['subject'] ?? ''),
            'product' => (string) ($thread['product'] ?? ''),
            'priority' => (string) ($thread['priority'] ?? ''),
            'category' => (string) ($thread['category'] ?? ''),
            'status' => (string) ($thread['status'] ?? ''),
            'status_key' => (string) ($thread['status_key'] ?? ''),
            'created' => (string) ($thread['created'] ?? ''),
            'updated' => (string) ($thread['updated'] ?? ''),
            'resolution' => (string) ($thread['resolution'] ?? ''),
            'comments' => $comments,
            'attachments' => $thread['attachments'] ?? array(),
        );
    }

    public function createPortalTicket(string $token, array $input): array
    {
        $email = $this->requireEmail($token);
        $products = $this->purchasedProducts($email);
        $product = trim((string) ($input['product'] ?? ''));
        if ($product === '' || !in_array($product, $products, true)) {
            throw new \InvalidArgumentException('Choose a product from this purchase.');
        }
        $subject = trim((string) ($input['subject'] ?? ''));
        $body = trim((string) ($input['description'] ?? $input['body'] ?? ''));
        if ($subject === '' || $body === '') {
            throw new \InvalidArgumentException('Subject and description are required.');
        }
        if (strlen($subject) > 180) {
            throw new \InvalidArgumentException('Subject must be 180 characters or less.');
        }
        if (strlen($body) > 4000) {
            throw new \InvalidArgumentException('Description must be 4000 characters or less.');
        }
        $submission = trim((string) ($input['submission_id'] ?? ''));
        if ($submission !== '') {
            $prior = $this->model->db()->table('sales_post_sale_submissions')
                ->where('token', (string) $email['token'])
                ->where('submission_key', substr($submission, 0, 80))
                ->get()->getRowArray();
            if ($prior) {
                return array('ref' => (string) $prior['ticket_ref'], 'replayed' => true);
            }
        }
        $priority = (string) ($input['priority'] ?? 'Medium');
        if (!in_array($priority, array('Low', 'Medium', 'High', 'Critical'), true)) {
            $priority = 'Medium';
        }
        $category = trim((string) ($input['category'] ?? 'Product Issue'));
        $ticket = (new SalesSupportBridgeService())->createTicket($this->systemContext($email), array(
            'subject' => $subject,
            'description' => $body,
            'email' => (string) $email['contact_email'],
            'contact' => (string) $email['contact_name'],
            'account_id' => (int) $email['account_id'],
            'order_id' => (int) $email['order_id'],
            'order_no' => (string) $email['order_no'],
            'product' => $product,
            'issue_type' => $category,
            'priority' => $priority,
            'files' => $input['files'] ?? array(),
        ));
        $ref = (string) ($ticket['id'] ?? '');
        if ($submission !== '' && $ref !== '') {
            $this->model->db()->table('sales_post_sale_submissions')->insert(array(
                'token' => (string) $email['token'],
                'submission_key' => substr($submission, 0, 80),
                'ticket_ref' => $ref,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $this->event((int) $email['company_id'], (int) $email['account_id'], (string) $email['order_no'], 'Ticket created', $ref . ' · ' . $product);
        return array('ref' => $ref, 'replayed' => false);
    }

    public function customerAttachment(string $token, string $ref, int $attachmentId): array
    {
        $email = $this->requireEmail($token);
        return (new SalesSupportBridgeService())->customerAttachment($ref, (int) $email['account_id'], $attachmentId);
    }

    public function replyOnTicket(string $token, string $ref, string $body, $files = array()): void
    {
        $email = $this->requireEmail($token);
        (new SalesSupportBridgeService())->customerReply($ref, (int) $email['account_id'], $body, $files);
    }

    public function acknowledgeTicket(array $ticket): void
    {
        $this->ensure();
        $to = trim((string) ($ticket['contact_email'] ?? ''));
        $token = '';
        if ($this->model->tableExists('sales_post_sale_emails')) {
            $mail = null;
            if (!empty($ticket['order_id'])) {
                $mail = $this->model->db()->table('sales_post_sale_emails')->where('order_id', (int) $ticket['order_id'])->get()->getRowArray();
            }
            if (!$mail && !empty($ticket['account_id'])) {
                $mail = $this->model->db()->table('sales_post_sale_emails')->where('account_id', (int) $ticket['account_id'])->orderBy('id', 'DESC')->get()->getRowArray();
            }
            if ($mail) {
                $token = (string) ($mail['token'] ?? '');
                if ($to === '') {
                    $to = trim((string) ($mail['contact_email'] ?? ''));
                }
            }
        }
        if ($to === '') {
            return;
        }
        $ref = (string) ($ticket['ticket_ref'] ?? '');
        $subject = (string) ($ticket['subject'] ?? '');
        $product = (string) ($ticket['product_name'] ?? '');
        $status = (new SalesSupportBridgeService())->statusLabel((string) ($ticket['status'] ?? 'new'));
        $created = (string) ($ticket['created_at'] ?? '');
        $view = $token !== '' ? $this->link($token, 'thread') . '&ref=' . rawurlencode($ref) : '';
        $text = "Ticket " . $ref . "\nSubject: " . $subject . "\nProduct: " . $product . "\nStatus: " . $status . "\nCreated: " . $created;
        if ($view !== '') {
            $text .= "\nView ticket: " . $view;
        }
        $html = '<p>Your support ticket has been created.</p>'
            . '<p>Ticket number: <strong>' . htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') . '</strong><br>'
            . 'Subject: ' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '<br>'
            . 'Product: ' . htmlspecialchars($product, ENT_QUOTES, 'UTF-8') . '<br>'
            . 'Status: ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '<br>'
            . 'Created: ' . htmlspecialchars($created, ENT_QUOTES, 'UTF-8') . '</p>';
        if ($view !== '') {
            $html .= '<p><a href="' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8') . '">View ticket</a></p>';
        }
        $this->deliver(array(
            'user_id' => 0,
            'company_id' => (int) ($ticket['company_id'] ?? 1),
            'is_admin' => true,
            'permissions' => array('sales.*'),
        ), $to, 'Support ticket ' . $ref, $text, $html);
    }

    protected function ownedLink(array $email, string $ref): array
    {
        $ref = trim($ref);
        if ($ref === '' || !$this->model->tableExists('sales_support_links')) {
            return array();
        }
        return $this->model->db()->table('sales_support_links')
            ->where('company_id', (int) $email['company_id'])
            ->where('account_id', (int) $email['account_id'])
            ->where('ticket_ref', $ref)
            ->get()->getRowArray() ?: array();
    }

    protected function seedFaqs(): void
    {
        if (!$this->model->tableExists('sales_support_faqs')) {
            return;
        }
        if ($this->model->db()->table('sales_support_faqs')->where('category', 'Product Setup')->countAllResults()) {
            return;
        }
        $rows = array(
            array('Product Setup', 'Where do I start after delivery?', 'Use the getting-started guide supplied with the product, then contact your salesperson if a step is unclear.'),
            array('Installation', 'Who installs the product?', 'Installation can be arranged with your salesperson. A support ticket is used when the installed product is not working.'),
            array('Delivery', 'How do I check delivery status?', 'Your salesperson can confirm delivery. This help page is sent after delivery is confirmed.'),
            array('Invoice', 'Where is my invoice?', 'Open the invoice number shown on this page, or ask a question under Invoice.'),
            array('Payment', 'How do I confirm a payment?', 'Ask a question and choose Payment. Your salesperson can see the query.'),
            array('Warranty', 'How do I check warranty?', 'Warranty dates stay Not recorded until a warranty or contract is stored. Raise a complaint for a warranty claim.'),
            array('Returns', 'How do I return a product?', 'Raise a complaint and choose Replacement or Delivery Issue. Customer Support reviews it.'),
            array('Service / AMC', 'How do I request a service visit?', 'Raise a complaint and choose Service Request.'),
            array('Troubleshooting', 'What should I include?', 'Product name, what you expected, what happened, and the steps already tried.'),
        );
        $n = 20;
        foreach ($rows as $row) {
            $this->model->db()->table('sales_support_faqs')->insert(array(
                'company_id' => 1,
                'category' => $row[0],
                'question' => $row[1],
                'answer' => $row[2],
                'sort_order' => $n,
                'published' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            $n++;
        }
    }
}
