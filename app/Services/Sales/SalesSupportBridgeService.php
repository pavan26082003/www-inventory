<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Native after-sales tickets stored in sales_db.
 * The separate Customer Support application is not used by this desk.
 */
class SalesSupportBridgeService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var array<int,string> */
    protected $latestPublic = array();
    /** @var array<int,string> */
    protected $teamNames = array();
    /** @var array<int,array<string,mixed>> */
    protected $memberTeam = array();
    /** @var array<int,string> */
    protected $escalatedTickets = array();

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function desk(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'activities.view');
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $tickets = $this->scopeRows($context, $this->tickets($companyId, $filters));
        $queries = $this->scopeRows($context, $this->queries($companyId, $filters));
        $kpis = $this->kpis($tickets, $queries);
        $allTickets = $tickets;
        $filter = strtolower(trim((string) ($filters['kpi'] ?? ($filters['bucket'] ?? ''))));
        if ($filter !== '') {
            $tickets = array_values(array_filter($tickets, function ($row) use ($filter) {
                return $this->ticketMatches($row, $filter);
            }));
            if (in_array($filter, array('queries', 'new_queries'), true)) {
                $queries = array_values(array_filter($queries, function ($row) {
                    return in_array($row['status'], array('New', 'Under Review'), true);
                }));
            }
        }
        return array(
            'items' => $tickets,
            'kpis' => $kpis,
            'queries' => $queries,
            'tickets' => $tickets,
            'warranty' => $this->scopeRows($context, $this->warranty($context, $companyId)),
            'faqs' => $this->faqs($companyId, false),
            'articles' => $this->articles(),
            'activity' => $this->activity($companyId),
            'types' => $this->types(),
            'settings' => $this->settings($companyId),
            'can_create' => $this->access->can($context, 'activities.create') || !empty($context['is_admin']),
            'can_manage' => !empty($context['is_admin']) || $this->access->can($context, 'settings.manage'),
            'can_sla' => !empty($context['is_admin']) || $this->access->can($context, 'support.sla.manage'),
            'sla_policies' => (!empty($context['is_admin']) || $this->access->can($context, 'support.sla.manage')) ? $this->slaPolicies($companyId) : array(),
            'support_home' => '#sales/support',
            'sla_note' => 'First response and resolution times are calculated on the Sales ticket from its priority.',
            'operations' => $this->operationsBoard($context, $companyId, $allTickets),
            'viewer' => $this->viewerDesk($context),
        );
    }

    public function showTicket(array $context, $ref): array
    {
        $this->access->assertCan($context, 'activities.view');
        $this->ensure();
        $ticket = $this->findTicket($ref);
        if (!$ticket) {
            throw new \InvalidArgumentException('Support ticket not found.');
        }
        $comments = $this->comments((int) $ticket['id'], false);
        $this->loadDeskIndex(max(1, (int) ($ticket['company_id'] ?? 1)), array($ticket));
        $dto = $this->ticketDto($ticket, $ticket);
        $dto['comments'] = $comments;
        $dto['attachments'] = (new SalesSupportAttachmentService())->forTicket((int) $ticket['id'], false);
        $dto['timeline'] = $this->ticketTimeline($ticket, $comments);
        $dto['open_url'] = '#sales/support/' . rawurlencode((string) $ticket['ticket_ref']);
        $dto['sla'] = $this->slaDetail($ticket);
        return $dto;
    }

    public function createTicket(array $context, array $payload): array
    {
        if (!$this->access->can($context, 'activities.create') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed to create a support ticket.', 403);
        }
        $this->ensure();
        $subject = trim((string) ($payload['subject'] ?? $payload['issue'] ?? ''));
        if ($subject === '') {
            throw new \InvalidArgumentException('Subject is required.');
        }
        $companyId = max(1, $this->model->companyId($context));
        $account = $this->resolveAccount($context, $payload);
        $category = trim((string) ($payload['issue_type'] ?? $payload['type'] ?? 'Product Issue'));
        $ref = $this->nextRef('CS');
        $now = date('Y-m-d H:i:s');
        $email = trim((string) ($payload['email'] ?? ($account['email'] ?? '')));
        $name = trim((string) ($payload['contact'] ?? ($account['name'] ?? 'Customer')));
        $priority = trim((string) ($payload['priority'] ?? 'Medium')) ?: 'Medium';
        $due = $this->slaDue($priority, $now);
        $this->model->db()->table('sales_support_tickets')->insert($this->nativeTicketRow(array(
            'company_id' => $companyId,
            'ticket_ref' => $ref,
            'account_id' => $account ? (int) $account['id'] : 0,
            'contact_name' => $name,
            'contact_email' => $email,
            'order_id' => (int) ($payload['order_id'] ?? 0) ?: null,
            'order_no' => trim((string) ($payload['order_no'] ?? $payload['order'] ?? '')) ?: null,
            'product_name' => trim((string) ($payload['product'] ?? $payload['product_name'] ?? '')) ?: null,
            'category' => $category,
            'priority' => $priority,
            'subject' => $subject,
            'status' => 'new',
            'source' => trim((string) ($payload['source'] ?? 'portal')) ?: 'portal',
            'assigned_user_id' => 0,
            'first_response_due' => $due['first'],
            'resolution_due' => $due['resolution'],
            'created_at' => $now,
            'updated_at' => $now,
        )));
        $ticketId = (int) $this->model->db()->insertID();
        $this->recordSlaEvent($ticketId, 'first_response', 'started', (string) ($due['first'] ?? ''));
        $this->recordSlaEvent($ticketId, 'resolution', 'started', (string) ($due['resolution'] ?? ''));
        $body = trim((string) ($payload['description'] ?? $payload['body'] ?? $subject));
        $messageId = 0;
        if ($body !== '') {
            $messageId = $this->addMessage($ticketId, 'public', 'customer', 0, $body, $now);
        }
        if (!empty($payload['files'])) {
            (new SalesSupportAttachmentService())->store($ticketId, $messageId ?: null, 'public', 'customer', 0, $payload['files']);
        }
        $created = $this->model->db()->table('sales_support_tickets')->where('id', $ticketId)->get()->getRowArray() ?: array();
        $this->notifyTicket($context, $created, 'created', $this->createdRecipients($created, $context), 'support_ticket_created', 'New support ticket ' . $ref, $ref . ' · ' . $subject);
        try {
            (new SalesPostSaleService())->acknowledgeTicket($created);
        } catch (\Throwable $e) {
        }
        $this->model->db()->table('sales_support_links')->insert(array(
            'company_id' => $companyId,
            'ticket_id' => 1000000 + $ticketId,
            'ticket_ref' => $ref,
            'account_id' => $account ? (int) $account['id'] : null,
            'contact_name' => $name,
            'contact_email' => $email,
            'order_id' => (int) ($payload['order_id'] ?? 0) ?: null,
            'order_no' => trim((string) ($payload['order_no'] ?? $payload['order'] ?? '')) ?: null,
            'product_name' => trim((string) ($payload['product'] ?? $payload['product_name'] ?? '')) ?: null,
            'serial_no' => trim((string) ($payload['serial'] ?? '')) ?: null,
            'contract_no' => trim((string) ($payload['contract_no'] ?? '')) ?: null,
            'priority' => trim((string) ($payload['priority'] ?? 'Medium')) ?: 'Medium',
            'created_at' => $now,
        ));
        if (!empty($payload['query_id']) || !empty($payload['query_no'])) {
            $this->markQueryConverted($companyId, $payload, $ticketId, $ref);
        }
        return $this->showTicket($context, $ref);
    }

    public function createQuery(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'activities.view');
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $subject = trim((string) ($payload['subject'] ?? ''));
        if ($subject === '') {
            throw new \InvalidArgumentException('Subject is required.');
        }
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['sender_email'] ?? '')));
        $match = $this->matchSender($context, $email, $payload);
        $threaded = $this->threadTarget($companyId, $subject . "\n" . (string) ($payload['body'] ?? ''));
        $now = date('Y-m-d H:i:s');
        $ref = $this->nextRef('QRY');
        $status = 'New';
        $ticketId = null;
        $ticketRef = null;
        if ($threaded) {
            $status = 'Linked to Existing Ticket';
            $ticketRef = (string) $threaded['ticket_ref'];
            $native = $this->findTicket($ticketRef);
            $ticketId = $native ? (int) $native['id'] : 0;
            if ($ticketId > 0) {
                $this->addComment($ticketId, (string) ($payload['body'] ?? $subject), $email);
            }
        }
        $row = array(
            'company_id' => $companyId,
            'query_no' => $ref,
            'source' => trim((string) ($payload['source'] ?? 'Manual')) ?: 'Manual',
            'subject' => $subject,
            'body' => (string) ($payload['body'] ?? ''),
            'sender_name' => trim((string) ($payload['contact'] ?? $payload['sender_name'] ?? '')),
            'sender_email' => $email,
            'sender_phone' => trim((string) ($payload['phone'] ?? '')),
            'account_id' => $match['account_id'] ?: null,
            'match_status' => $match['status'],
            'order_no' => trim((string) ($payload['order_no'] ?? '')) ?: null,
            'product_name' => trim((string) ($payload['product'] ?? '')) ?: null,
            'status' => $status,
            'ticket_id' => $ticketId,
            'ticket_ref' => $ticketRef,
            'assigned_user_id' => (int) ($payload['assigned_user_id'] ?? 0) ?: null,
            'received_at' => $now,
            'message_id' => trim((string) ($payload['message_id'] ?? '')) ?: null,
            'created_at' => $now,
        );
        $this->model->db()->table('sales_support_queries')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $settings = $this->settings($companyId);
        if (!$threaded && !empty($settings['auto_create_ticket']) && $settings['auto_create_ticket'] === '1') {
            $ticket = $this->createTicket($context, array(
                'subject' => $subject,
                'description' => (string) ($payload['body'] ?? ''),
                'email' => $email,
                'contact' => $row['sender_name'],
                'account_id' => $match['account_id'],
                'order_no' => $row['order_no'],
                'product' => $row['product_name'],
                'issue_type' => $payload['issue_type'] ?? 'Product Issue',
                'query_id' => $id,
            ));
            return $this->queryDto($this->queryRow($id), $ticket);
        }
        return $this->queryDto($this->queryRow($id));
    }

    public function convertQuery(array $context, $ref): array
    {
        $query = $this->requireQuery($context, $ref);
        if (!empty($query['ticket_id'])) {
            return $this->queryDto($query, $this->showTicket($context, $query['ticket_ref'] ?: $query['ticket_id']));
        }
        $ticket = $this->createTicket($context, array(
            'subject' => $query['subject'],
            'description' => $query['body'],
            'email' => $query['sender_email'],
            'contact' => $query['sender_name'],
            'account_id' => (int) ($query['account_id'] ?? 0),
            'order_no' => $query['order_no'],
            'product' => $query['product_name'],
            'issue_type' => 'Product Issue',
            'query_id' => (int) $query['id'],
        ));
        return array('query' => $this->queryDto($this->queryRow((int) $query['id'])), 'ticket' => $ticket);
    }

    public function linkQuery(array $context, $ref, array $payload): array
    {
        $query = $this->requireQuery($context, $ref);
        $ticket = $this->findTicket($payload['ticket'] ?? $payload['ticket_ref'] ?? '');
        if (!$ticket) {
            throw new \InvalidArgumentException('Ticket was not found in Customer Support.');
        }
        $link = $this->linkForTicket((int) $ticket['id']);
        $this->model->db()->table('sales_support_queries')->where('id', (int) $query['id'])->update(array(
            'status' => 'Linked to Existing Ticket',
            'ticket_id' => (int) $ticket['id'],
            'ticket_ref' => $link['ticket_ref'] ?? ('CS-' . (int) $ticket['id']),
        ));
        $this->addComment((int) $ticket['id'], (string) $query['body'], (string) $query['sender_email']);
        return $this->queryDto($this->queryRow((int) $query['id']));
    }

    public function spamQuery(array $context, $ref): array
    {
        $query = $this->requireQuery($context, $ref);
        $this->model->db()->table('sales_support_queries')->where('id', (int) $query['id'])->update(array('status' => 'Spam / Ignored'));
        return $this->queryDto($this->queryRow((int) $query['id']));
    }

    public function noteQuery(array $context, $ref, array $payload): array
    {
        $query = $this->requireQuery($context, $ref);
        $note = trim((string) ($payload['note'] ?? $payload['body'] ?? ''));
        if ($note === '') {
            throw new \InvalidArgumentException('Note is required.');
        }
        $this->model->db()->table('sales_support_notes')->insert(array(
            'company_id' => (int) $query['company_id'],
            'query_id' => (int) $query['id'],
            'ticket_id' => (int) ($query['ticket_id'] ?? 0) ?: null,
            'body' => $note,
            'kind' => 'internal',
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return $this->queryDto($this->queryRow((int) $query['id']));
    }

    public function saveFaq(array $context, array $payload, int $id = 0): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'settings.manage')) {
            throw new \RuntimeException('Only an administrator can edit FAQs.', 403);
        }
        $this->ensure();
        $question = trim((string) ($payload['question'] ?? ''));
        $answer = trim((string) ($payload['answer'] ?? ''));
        if ($question === '' || $answer === '') {
            throw new \InvalidArgumentException('Question and answer are required.');
        }
        $row = array(
            'category' => trim((string) ($payload['category'] ?? 'Getting Started')) ?: 'Getting Started',
            'question' => $question,
            'answer' => $answer,
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'published' => !empty($payload['published']) || (isset($payload['published']) && (string) $payload['published'] === '1') ? 1 : 0,
        );
        if (array_key_exists('published', $payload) && ($payload['published'] === '0' || $payload['published'] === 0 || $payload['published'] === false)) {
            $row['published'] = 0;
        }
        if ($id > 0) {
            $this->model->db()->table('sales_support_faqs')->where('id', $id)->update($row);
        } else {
            $row['company_id'] = max(1, $this->model->companyId($context));
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_support_faqs')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->model->db()->table('sales_support_faqs')->where('id', $id)->get()->getRowArray();
        return $this->faqDto($saved ?: $row);
    }

    public function saveSettings(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'settings.manage')) {
            throw new \RuntimeException('Only an administrator can change support settings.', 403);
        }
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $pairs = array(
            'auto_create_ticket' => !empty($payload['auto_create_ticket']) ? '1' : '0',
            'support_email' => trim((string) ($payload['support_email'] ?? '')),
        );
        foreach ($pairs as $key => $value) {
            $existing = $this->model->db()->table('sales_support_settings')->where('company_id', $companyId)->where('setting_key', $key)->get()->getRowArray();
            if ($existing) {
                $this->model->db()->table('sales_support_settings')->where('id', (int) $existing['id'])->update(array('setting_value' => $value));
            } else {
                $this->model->db()->table('sales_support_settings')->insert(array(
                    'company_id' => $companyId,
                    'setting_key' => $key,
                    'setting_value' => $value,
                ));
            }
        }
        return $this->settings($companyId);
    }

    public function forAccount(array $context, int $accountId): array
    {
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $tickets = array_values(array_filter($this->tickets($companyId, array()), function ($row) use ($accountId) {
            return (int) ($row['account_id'] ?? 0) === $accountId;
        }));
        $open = 0;
        $resolved = 0;
        $warranty = 0;
        foreach ($tickets as $row) {
            if (in_array($row['status_key'], array('closed', 'resolved'), true)) {
                $resolved++;
            } else {
                $open++;
            }
            if (stripos((string) $row['type'], 'warranty') !== false) {
                $warranty++;
            }
        }
        $last = $tickets[0] ?? null;
        return array(
            'summary' => array(
                'open' => $open,
                'resolved' => $resolved,
                'overdue' => 0,
                'warranty' => $warranty,
                'last_ticket' => $last ? $last['id'] : '',
                'last_interaction' => $last ? $last['updated'] : '',
                'sla' => 'Not configured',
            ),
            'items' => $tickets,
        );
    }

    public function forOrder(array $context, string $orderNo): array
    {
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $orderNo = trim($orderNo);
        $tickets = array_values(array_filter($this->tickets($companyId, array()), function ($row) use ($orderNo) {
            return strcasecmp((string) ($row['order'] ?? ''), $orderNo) === 0;
        }));
        $warranty = array_values(array_filter($this->warranty($context, $companyId), function ($row) use ($orderNo) {
            return strcasecmp((string) ($row['order'] ?? ''), $orderNo) === 0;
        }));
        return array('tickets' => $tickets, 'warranty' => $warranty);
    }

    public function ensure(): void
    {
        $db = $this->model->db();
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            ticket_id INT UNSIGNED NOT NULL,
            ticket_ref VARCHAR(40) NOT NULL,
            account_id INT UNSIGNED NULL,
            contact_name VARCHAR(150) NULL,
            contact_email VARCHAR(190) NULL,
            order_id INT UNSIGNED NULL,
            order_no VARCHAR(40) NULL,
            product_name VARCHAR(200) NULL,
            serial_no VARCHAR(80) NULL,
            contract_no VARCHAR(40) NULL,
            priority VARCHAR(20) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY ticket_id (ticket_id),
            UNIQUE KEY ticket_ref (ticket_ref)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_queries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            query_no VARCHAR(40) NOT NULL,
            source VARCHAR(30) NOT NULL,
            subject VARCHAR(255) NOT NULL,
            body MEDIUMTEXT NULL,
            sender_name VARCHAR(150) NULL,
            sender_email VARCHAR(190) NULL,
            sender_phone VARCHAR(40) NULL,
            account_id INT UNSIGNED NULL,
            match_status VARCHAR(30) NOT NULL DEFAULT 'unmatched',
            order_no VARCHAR(40) NULL,
            product_name VARCHAR(200) NULL,
            status VARCHAR(40) NOT NULL DEFAULT 'New',
            ticket_id INT UNSIGNED NULL,
            ticket_ref VARCHAR(40) NULL,
            assigned_user_id INT UNSIGNED NULL,
            received_at DATETIME NOT NULL,
            message_id VARCHAR(190) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY query_no (query_no)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_faqs (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            category VARCHAR(80) NOT NULL,
            question VARCHAR(255) NOT NULL,
            answer MEDIUMTEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            published TINYINT NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_settings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            setting_key VARCHAR(80) NOT NULL,
            setting_value VARCHAR(255) NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY company_key (company_id, setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_notes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            query_id INT UNSIGNED NULL,
            ticket_id INT UNSIGNED NULL,
            body MEDIUMTEXT NOT NULL,
            kind VARCHAR(20) NOT NULL DEFAULT 'internal',
            created_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureNativeTickets();
        $this->seed();
        $this->importLegacyLinks();
    }

    protected function seed(): void
    {
        $companyId = 1;
        if (!$this->model->db()->table('sales_support_settings')->where('company_id', $companyId)->where('setting_key', 'auto_create_ticket')->countAllResults()) {
            $this->model->db()->table('sales_support_settings')->insert(array(
                'company_id' => $companyId,
                'setting_key' => 'auto_create_ticket',
                'setting_value' => '0',
            ));
        }
        if (!$this->model->db()->table('sales_support_faqs')->where('company_id', $companyId)->countAllResults()) {
            $faqs = array(
                array('Getting Started', 'How do I register a support request?', 'Use the after-sales portal on your purchase email, or ask your account manager. The ticket is created inside Sales.'),
                array('Warranty', 'How do I check warranty status?', 'Open the purchased product on the order or the Warranty / Service tab. If no warranty dates are stored, the status stays Not recorded.'),
                array('Troubleshooting', 'What should I include in a technical issue?', 'Product name, serial number, error message, photos or screenshots, and the steps already tried.'),
                array('Returns', 'How do I request a replacement?', 'Raise a support ticket in After-Sales Support. The team reviews warranty, the issue, and return eligibility.'),
                array('Getting Started', 'How can I check ticket status?', 'Open View My Tickets from the purchase email, or ask Sales for the ticket reference. Status stays on the same ticket inside Sales.'),
                array('Troubleshooting', 'How do I send logs or screenshots?', 'Reply on the same ticket from the purchase email. Internal notes written by the team are not shown to you.'),
            );
            $n = 1;
            foreach ($faqs as $faq) {
                $this->model->db()->table('sales_support_faqs')->insert(array(
                    'company_id' => $companyId,
                    'category' => $faq[0],
                    'question' => $faq[1],
                    'answer' => $faq[2],
                    'sort_order' => $n,
                    'published' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                $n++;
            }
        }
        $faqFixes = array(
            'How do I register a support request?' => 'Use the after-sales portal on your purchase email, or ask your account manager. The ticket is created inside Sales.',
            'How do I request a replacement?' => 'Raise a support ticket in After-Sales Support. The team reviews warranty, the issue, and return eligibility.',
            'How can I check ticket status?' => 'Open View My Tickets from the purchase email, or ask Sales for the ticket reference. Status stays on the same ticket inside Sales.',
            'How do I send logs or screenshots?' => 'Reply on the same ticket from the purchase email. Internal notes written by the team are not shown to you.',
        );
        foreach ($faqFixes as $question => $answer) {
            $this->model->db()->table('sales_support_faqs')->where('company_id', $companyId)->where('question', $question)->update(array('answer' => $answer));
        }
        $account = $this->model->db()->table('sales_accounts')->where('external_ref', 'OPS2026-ABC')->get()->getRowArray();
        if (!$account) {
            $account = $this->model->db()->table('sales_accounts')->like('name', 'ABC Automation')->orderBy('id', 'ASC')->get()->getRowArray();
        }
        if (!$account) {
            return;
        }
        $order = $this->model->db()->table('sales_orders')->where('order_no', 'SO-OPS-ABC')->get()->getRowArray();
        if (!$this->model->db()->table('sales_support_tickets')->where('ticket_ref', 'CS-OPS-001')->countAllResults()) {
            $now = date('Y-m-d H:i:s');
            $due = $this->slaDue('High', $now);
            $this->model->db()->table('sales_support_tickets')->insert($this->nativeTicketRow(array(
                'company_id' => $companyId,
                'ticket_ref' => 'CS-OPS-001',
                'account_id' => (int) $account['id'],
                'contact_name' => 'Meera Iyer',
                'contact_email' => (string) ($account['email'] ?? ''),
                'order_id' => $order ? (int) $order['id'] : null,
                'order_no' => 'SO-OPS-ABC',
                'product_name' => 'Industrial Gateway',
                'category' => 'Product Issue',
                'priority' => 'High',
                'subject' => 'Industrial Gateway communication issue',
                'status' => 'new',
                'source' => 'portal',
                'assigned_user_id' => 0,
                'first_response_due' => $due['first'],
                'resolution_due' => $due['resolution'],
                'created_at' => $now,
                'updated_at' => $now,
            )));
            $ticketId = (int) $this->model->db()->insertID();
            $this->addMessage($ticketId, 'public', 'customer', 0, 'The gateway was installed today. Power is available but communication with the PLC is not working.', $now);
            if (!$this->model->db()->table('sales_support_links')->where('ticket_ref', 'CS-OPS-001')->countAllResults()) {
            $this->model->db()->table('sales_support_links')->insert(array(
                'company_id' => $companyId,
                'ticket_id' => 1000000 + $ticketId,
                'ticket_ref' => 'CS-OPS-001',
                'account_id' => (int) $account['id'],
                'contact_name' => 'Meera Iyer',
                'contact_email' => (string) ($account['email'] ?? ''),
                'order_id' => $order ? (int) $order['id'] : null,
                'order_no' => 'SO-OPS-ABC',
                'product_name' => 'Industrial Gateway',
                'priority' => 'High',
                'created_at' => $now,
            ));
            }
        }
        if (!$this->model->db()->table('sales_support_queries')->where('query_no', 'QRY-OPS-001')->countAllResults()) {
            $this->model->db()->table('sales_support_queries')->insert(array(
                'company_id' => $companyId,
                'query_no' => 'QRY-OPS-001',
                'source' => 'Email',
                'subject' => 'Industrial Gateway not connecting after installation',
                'body' => 'The gateway was installed today. Power is available but communication with the PLC is not working. Please assist.',
                'sender_name' => 'Meera Iyer',
                'sender_email' => (string) ($account['email'] ?? 'meera.iyer@abc-automation.example'),
                'sender_phone' => (string) ($account['phone'] ?? ''),
                'account_id' => (int) $account['id'],
                'match_status' => 'matched',
                'order_no' => 'SO-OPS-ABC',
                'product_name' => 'Industrial Gateway',
                'status' => 'New',
                'received_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function ensureTypes(): void
    {
        $titles = array(
            'Product Issue', 'Installation Issue', 'Configuration Issue', 'Warranty Claim', 'Repair Request',
            'Replacement Request', 'Service Request', 'Software Issue', 'Training Request', 'Billing Query',
            'Delivery Issue', 'Other',
        );
        $factor = $this->factor();
        foreach ($titles as $title) {
            $row = $factor->table('ticket_types')->where('title', $title)->where('deleted', 0)->get()->getRowArray();
            if (!$row) {
                $factor->table('ticket_types')->insert(array('title' => $title, 'deleted' => 0));
            }
        }
    }

    protected function tickets(int $companyId, array $filters): array
    {
        if (!$this->model->db()->tableExists('sales_support_tickets')) {
            return array();
        }
        $b = $this->model->db()->table('sales_support_tickets')->where('company_id', $companyId);
        if ($this->model->db()->fieldExists('deleted_at', 'sales_support_tickets')) {
            $b->where('deleted_at', null);
        }
        $rows = $b->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        $this->loadDeskIndex($companyId, $rows);
        $q = strtolower(trim((string) ($filters['q'] ?? '')));
        $out = array();
        foreach ($rows as $row) {
            $dto = $this->ticketDto($row, $row);
            if ($q !== '') {
                $blob = strtolower($dto['id'] . ' ' . $dto['subject'] . ' ' . $dto['customer'] . ' ' . $dto['email'] . ' ' . $dto['order'] . ' ' . $dto['product']);
                if (strpos($blob, $q) === false) {
                    continue;
                }
            }
            $out[] = $dto;
        }
        return $out;
    }

    protected function ticketDto(array $row, ?array $link, array $types = array()): array
    {
        $link = is_array($link) ? $link : array();
        $status = (string) ($row['status'] ?? 'new');
        $ref = (string) ($row['ticket_ref'] ?? ('CS-' . (int) $row['id']));
        $accountName = '';
        $accountNo = '';
        $accountId = (int) ($row['account_id'] ?? ($link['account_id'] ?? 0));
        if ($accountId > 0 && $this->model->db()->tableExists('sales_accounts')) {
            $account = $this->model->db()->table('sales_accounts')->select('name, account_no')->where('id', $accountId)->get()->getRowArray();
            $accountName = (string) ($account['name'] ?? '');
            $accountNo = (string) ($account['account_no'] ?? '');
        }
        $agentId = (int) ($row['assigned_user_id'] ?? 0);
        $agent = $agentId > 0 ? $this->personName($agentId) : 'Unassigned';
        $teamId = (int) ($row['team_id'] ?? 0);
        if ($teamId <= 0 && $agentId > 0 && !empty($this->memberTeam[$agentId]['id'])) {
            $teamId = (int) $this->memberTeam[$agentId]['id'];
        }
        $teamName = $teamId > 0 ? (string) ($this->teamNames[$teamId] ?? 'Team') : 'No team';
        $sla = $this->slaState($row);
        $open = !in_array($status, array('resolved', 'closed'), true);
        $latest = (string) ($this->latestPublic[(int) ($row['id'] ?? 0)] ?? '');
        $customerReplied = $open && $latest === 'customer';
        $escalated = !empty($this->escalatedTickets[(int) ($row['id'] ?? 0)]);
        $overdue = $open && $sla === 'Breached';
        $createdTs = strtotime((string) ($row['created_at'] ?? '')) ?: time();
        return array(
            'id' => $ref,
            'numeric_id' => (int) $row['id'],
            'ticket_id' => (int) $row['id'],
            'subject' => (string) ($row['subject'] ?? $row['title'] ?? ''),
            'issue' => (string) ($row['subject'] ?? ''),
            'customer' => $accountName !== '' ? $accountName : ((string) ($row['contact_name'] ?? 'Not linked')),
            'account_id' => $accountId,
            'account_no' => $accountNo,
            'contact' => (string) ($row['contact_name'] ?? ''),
            'email' => (string) ($row['contact_email'] ?? ''),
            'product' => (string) ($row['product_name'] ?? ''),
            'order' => (string) ($row['order_no'] ?? ''),
            'priority' => (string) ($row['priority'] ?? 'Medium'),
            'status' => $this->statusLabel($status),
            'status_key' => $status,
            'type' => (string) ($row['category'] ?? ''),
            'team' => $teamName,
            'team_id' => $teamId,
            'assigned_user_id' => $agentId,
            'agent' => $agent,
            'customer_replied' => $customerReplied,
            'escalated' => $escalated,
            'age' => $this->ageLabel(time() - $createdTs),
            'age_seconds' => max(0, time() - $createdTs),
            'first_response_at' => (string) ($row['first_response_at'] ?? ''),
            'resolved_at' => (string) ($row['resolved_at'] ?? ''),
            'action' => $this->requiredAction($status, $agentId, $sla, $customerReplied, $escalated),
            'created' => (string) ($row['created_at'] ?? ''),
            'opened' => (string) ($row['created_at'] ?? ''),
            'updated' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'sla' => array('status' => $sla, 'due' => (string) ($row['resolution_due'] ?? '')),
            'sla_due' => (string) ($row['resolution_due'] ?? ''),
            'sla_overdue' => $overdue,
            'open_url' => '#sales/support/' . rawurlencode($ref),
            'contract' => (string) ($link['contract_no'] ?? ''),
        );
    }

    protected function queries(int $companyId, array $filters): array
    {
        $rows = $this->model->db()->table('sales_support_queries')->where('company_id', $companyId)->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->queryDto($row);
        }
        return $out;
    }

    protected function queryDto(array $row, array $ticket = null): array
    {
        $accountName = '';
        if (!empty($row['account_id'])) {
            $account = $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $row['account_id'])->get()->getRowArray();
            $accountName = (string) ($account['name'] ?? '');
        }
        $match = (string) ($row['match_status'] ?? 'unmatched');
        if ($accountName === '') {
            $accountName = $match === 'needs_review' ? 'Needs Review' : 'Unmatched Customer';
        }
        $notes = $this->model->db()->table('sales_support_notes')->where('query_id', (int) ($row['id'] ?? 0))->orderBy('id', 'ASC')->get()->getResultArray();
        return array(
            'id' => (string) ($row['query_no'] ?? $row['id']),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'subject' => (string) ($row['subject'] ?? ''),
            'body' => (string) ($row['body'] ?? ''),
            'customer' => $accountName,
            'account_id' => (int) ($row['account_id'] ?? 0),
            'contact' => (string) ($row['sender_name'] ?? ''),
            'email' => (string) ($row['sender_email'] ?? ''),
            'phone' => (string) ($row['sender_phone'] ?? ''),
            'source' => (string) ($row['source'] ?? ''),
            'received' => (string) ($row['received_at'] ?? ''),
            'order' => (string) ($row['order_no'] ?? ''),
            'product' => (string) ($row['product_name'] ?? ''),
            'status' => (string) ($row['status'] ?? 'New'),
            'match_status' => $match,
            'ticket' => (string) ($row['ticket_ref'] ?? ''),
            'ticket_id' => (int) ($row['ticket_id'] ?? 0),
            'assigned_to' => (int) ($row['assigned_user_id'] ?? 0) > 0 ? $this->personName((int) $row['assigned_user_id']) : 'Unassigned',
            'notes' => array_map(function ($note) {
                return array('body' => (string) $note['body'], 'at' => (string) $note['created_at'], 'kind' => (string) $note['kind']);
            }, $notes),
            'ticket_detail' => $ticket,
        );
    }

    protected function kpis(array $tickets, array $queries): array
    {
        $open = 0;
        $waitCustomer = 0;
        $waitSupport = 0;
        $resolved = 0;
        $warranty = 0;
        $month = date('Y-m');
        foreach ($tickets as $row) {
            if (!in_array($row['status_key'], array('closed', 'resolved'), true)) {
                $open++;
            }
            if ($row['status_key'] === 'pending_customer') {
                $waitCustomer++;
            }
            if (in_array($row['status_key'], array('new', 'open', 'in_progress', 'client_replied'), true)) {
                $waitSupport++;
            }
            if (in_array($row['status_key'], array('closed', 'resolved'), true) && strpos((string) $row['updated'], $month) === 0) {
                $resolved++;
            }
            if (stripos((string) $row['type'], 'warranty') !== false) {
                $warranty++;
            }
        }
        $newQueries = 0;
        foreach ($queries as $row) {
            if (in_array($row['status'], array('New', 'Under Review'), true)) {
                $newQueries++;
            }
        }
        return array(
            array('key' => 'open', 'label' => 'Open Tickets', 'value' => $open),
            array('key' => 'waiting_customer', 'label' => 'Waiting for Customer', 'value' => $waitCustomer),
            array('key' => 'waiting_support', 'label' => 'Waiting for Support', 'value' => $waitSupport),
            array('key' => 'sla', 'label' => 'Overdue SLA', 'value' => $this->countOverdue($tickets)),
            array('key' => 'resolved', 'label' => 'Resolved This Month', 'value' => $resolved),
            array('key' => 'warranty', 'label' => 'Warranty Cases', 'value' => $warranty),
            array('key' => 'queries', 'label' => 'New Queries', 'value' => $newQueries),
        );
    }

    protected function ticketMatches(array $row, string $filter): bool
    {
        if ($filter === 'open') {
            return !in_array($row['status_key'], array('closed', 'resolved'), true);
        }
        if ($filter === 'waiting_customer') {
            return $row['status_key'] === 'pending_customer';
        }
        if ($filter === 'waiting_support') {
            return in_array($row['status_key'], array('new', 'open', 'in_progress', 'client_replied'), true);
        }
        if ($filter === 'resolved') {
            return in_array($row['status_key'], array('closed', 'resolved'), true) && strpos((string) $row['updated'], date('Y-m')) === 0;
        }
        if ($filter === 'warranty') {
            return stripos((string) $row['type'], 'warranty') !== false;
        }
        if ($filter === 'sla') {
            return !empty($row['sla_overdue']);
        }
        return true;
    }

    protected function warranty(array $context, int $companyId): array
    {
        if (!$this->model->tableExists('sales_orders') || !$this->model->tableExists('sales_order_items')) {
            return array();
        }
        $orders = $this->model->db()->table('sales_orders')->where('company_id', $companyId)->notLike('order_no', 'SO-CAT-', 'after')->orderBy('id', 'DESC')->limit(40)->get()->getResultArray();
        $out = array();
        foreach ($orders as $order) {
            $items = $this->model->db()->table('sales_order_items')->where('order_id', (int) $order['id'])->limit(8)->get()->getResultArray();
            $seen = array();
            $account = $this->model->db()->table('sales_accounts')->select('name, account_no')->where('id', (int) ($order['account_id'] ?? 0))->get()->getRowArray();
            foreach ($items as $item) {
                $name = trim((string) ($item['product_name'] ?? $item['description'] ?? ''));
                if ($name === '' || isset($seen[$name])) {
                    continue;
                }
                $seen[$name] = true;
                $out[] = array(
                    'customer' => (string) ($account['name'] ?? ''),
                    'account_id' => (int) ($order['account_id'] ?? 0),
                    'account_no' => (string) ($account['account_no'] ?? ''),
                    'product' => $name,
                    'qty' => (float) ($item['quantity'] ?? $item['qty'] ?? 0),
                    'order' => (string) ($order['order_no'] ?? ''),
                    'purchased' => substr((string) ($order['order_date'] ?? $order['created_at'] ?? ''), 0, 10),
                    'warranty_start' => 'Not recorded',
                    'warranty_end' => 'Not recorded',
                    'warranty_status' => 'Not recorded',
                    'delivery' => (string) ($order['fulfilment_status'] ?? $order['status'] ?? ''),
                    'contract' => '',
                );
                if (count($out) >= 24) {
                    return $out;
                }
            }
        }
        return $out;
    }

    protected function faqs(int $companyId, bool $includeHidden): array
    {
        $b = $this->model->db()->table('sales_support_faqs')->where('company_id', $companyId)->orderBy('sort_order', 'ASC');
        if (!$includeHidden) {
            $b->where('published', 1);
        }
        $rows = $b->get()->getResultArray();
        return array_map(array($this, 'faqDto'), $rows);
    }

    protected function faqDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'category' => (string) ($row['category'] ?? ''),
            'question' => (string) ($row['question'] ?? ''),
            'answer' => (string) ($row['answer'] ?? ''),
            'published' => !empty($row['published']),
            'sort_order' => (int) ($row['sort_order'] ?? 0),
        );
    }

    protected function articles(): array
    {
        return array();
    }

    protected function activity(int $companyId): array
    {
        $out = array();
        foreach ($this->queries($companyId, array()) as $query) {
            $out[] = array(
                'date' => $query['received'],
                'customer' => $query['customer'],
                'ticket' => $query['ticket'] ?: $query['id'],
                'activity' => 'Email query received',
                'by' => $query['contact'] ?: 'Customer',
                'status' => $query['status'],
            );
        }
        foreach ($this->tickets($companyId, array()) as $ticket) {
            if (strpos($ticket['id'], 'CS-OPS-') === 0 || $ticket['account_id'] > 0) {
                $out[] = array(
                    'date' => $ticket['created'],
                    'customer' => $ticket['customer'],
                    'ticket' => $ticket['id'],
                    'activity' => 'Ticket created',
                    'by' => 'Customer Support',
                    'status' => $ticket['status'],
                );
            }
        }
        usort($out, function ($a, $b) {
            return strcmp((string) $b['date'], (string) $a['date']);
        });
        return array_slice($out, 0, 30);
    }

    protected function settings(int $companyId): array
    {
        $out = array('auto_create_ticket' => '0', 'support_email' => '');
        $rows = $this->model->db()->table('sales_support_settings')->where('company_id', $companyId)->get()->getResultArray();
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
        return $out;
    }

    protected function types(): array
    {
        $titles = array(
            'Product Issue', 'Installation Issue', 'Configuration Issue', 'Warranty Claim', 'Repair Request',
            'Replacement Request', 'Training Request', 'AMC / Service Request', 'Billing Question', 'Other',
        );
        $out = array();
        foreach ($titles as $i => $title) {
            $out[] = array('id' => $i + 1, 'title' => $title);
        }
        return $out;
    }

    protected function typeId(string $title): int
    {
        $title = trim($title) !== '' ? trim($title) : 'Other';
        $row = $this->factor()->table('ticket_types')->where('title', $title)->where('deleted', 0)->get()->getRowArray();
        if ($row) {
            return (int) $row['id'];
        }
        $this->factor()->table('ticket_types')->insert(array('title' => $title, 'deleted' => 0));
        return (int) $this->factor()->insertID();
    }

    protected function typeTitle(int $id): string
    {
        if ($id <= 0) {
            return '';
        }
        $row = $this->factor()->table('ticket_types')->where('id', $id)->get()->getRowArray();
        return (string) ($row['title'] ?? '');
    }

    protected function findTicket($ref): ?array
    {
        $raw = trim((string) $ref);
        if ($raw === '') {
            return null;
        }
        $link = null;
        if (!is_numeric($raw)) {
            $link = $this->model->db()->table('sales_support_links')->where('ticket_ref', $raw)->get()->getRowArray();
        }
        if ($link && !empty($link['ticket_ref'])) {
            $raw = (string) $link['ticket_ref'];
        }
        if (!$this->model->db()->tableExists('sales_support_tickets')) {
            return null;
        }
        $row = $this->model->db()->table('sales_support_tickets')->where('ticket_ref', $raw)->get()->getRowArray();
        if (!$row && ctype_digit($raw)) {
            $row = $this->model->db()->table('sales_support_tickets')->where('id', (int) $raw)->get()->getRowArray();
        }
        return $row ?: null;
    }

    protected function linkForTicket(int $ticketId): ?array
    {
        $row = $this->model->db()->table('sales_support_links')->where('ticket_id', $ticketId)->get()->getRowArray();
        return $row ?: null;
    }

    protected function comments(int $ticketId, bool $customerOnly = false): array
    {
        if (!$this->model->db()->tableExists('sales_support_messages')) {
            return array();
        }
        $b = $this->model->db()->table('sales_support_messages')->where('ticket_id', $ticketId)->orderBy('id', 'ASC');
        if ($customerOnly) {
            $b->where('kind', 'public');
        }
        $out = array();
        foreach ($b->get()->getResultArray() as $row) {
            $who = (string) ($row['author_type'] ?? '') === 'agent' ? 'Support' : 'Customer';
            if ((string) $row['kind'] === 'internal') {
                $who = 'Internal note';
            }
            $out[] = array(
                'id' => (int) $row['id'],
                'body' => (string) $row['body'],
                'at' => (string) $row['created_at'],
                'files' => '',
                'by' => $who,
                'kind' => (string) $row['kind'],
            );
        }
        return $out;
    }

    public function publicThread(string $ref, int $accountId): array
    {
        $this->ensure();
        $row = $this->model->db()->table('sales_support_tickets')->where('ticket_ref', $ref)->where('account_id', $accountId)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('That ticket is not available on this link.');
        }
        $comments = $this->comments((int) $row['id'], true);
        $resolution = '';
        $statusKey = (string) $row['status'];
        if (in_array($statusKey, array('resolved', 'closed'), true)) {
            foreach (array_reverse($comments) as $comment) {
                if (($comment['by'] ?? '') === 'Support' && trim((string) ($comment['body'] ?? '')) !== '') {
                    $resolution = (string) $comment['body'];
                    break;
                }
            }
        }
        return array(
            'ref' => (string) $row['ticket_ref'],
            'subject' => (string) ($row['subject'] ?? ''),
            'product' => (string) ($row['product_name'] ?? ''),
            'priority' => (string) ($row['priority'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'status' => $this->statusLabel($statusKey),
            'status_key' => $statusKey,
            'created' => (string) ($row['created_at'] ?? ''),
            'updated' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'resolution' => $resolution,
            'comments' => $comments,
            'attachments' => (new SalesSupportAttachmentService())->forTicket((int) $row['id'], true),
        );
    }

    public function customerReply(string $ref, int $accountId, string $body, $files = array()): void
    {
        $this->ensure();
        $row = $this->model->db()->table('sales_support_tickets')->where('ticket_ref', $ref)->where('account_id', $accountId)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('That ticket is not available on this link.');
        }
        $body = trim($body);
        if ($body === '' && !$this->hasUpload($files)) {
            throw new \InvalidArgumentException('Write a reply.');
        }
        $this->recordCustomerMessage($row, $body, $files);
    }

    public function customerAttachment(string $ref, int $accountId, int $attachmentId): array
    {
        $this->ensure();
        $row = $this->model->db()->table('sales_support_tickets')->where('ticket_ref', $ref)->where('account_id', $accountId)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('That ticket is not available on this link.');
        }
        return (new SalesSupportAttachmentService())->customerFile($row, $attachmentId);
    }

    public function staffAttachment(array $context, int $attachmentId): array
    {
        $this->access->assertCan($context, 'activities.view');
        $this->ensure();
        $file = $this->model->db()->table('sales_support_attachments')->where('id', $attachmentId)->get()->getRowArray();
        if (!$file) {
            throw new \InvalidArgumentException('Attachment not found.');
        }
        $ticket = $this->model->db()->table('sales_support_tickets')->where('id', (int) $file['ticket_id'])->get()->getRowArray();
        if (!$ticket || (int) $ticket['company_id'] !== max(1, $this->model->companyId($context))) {
            throw new \InvalidArgumentException('Attachment not found.');
        }
        return (new SalesSupportAttachmentService())->staffFile($ticket, $attachmentId);
    }

    protected function attachmentsFromComments(array $comments): array
    {
        $out = array();
        foreach ($comments as $comment) {
            $files = trim((string) ($comment['files'] ?? ''));
            if ($files === '' || $files === 'a:0:{}') {
                continue;
            }
            $out[] = array('name' => 'Attachment on reply', 'at' => $comment['at'], 'visibility' => 'Customer Support');
        }
        return $out;
    }

    protected function ticketTimeline(array $ticket, array $comments): array
    {
        $events = array(array('at' => (string) ($ticket['created_at'] ?? ''), 'event' => 'Ticket created', 'detail' => (string) ($ticket['subject'] ?? $ticket['title'] ?? '')));
        foreach ($comments as $comment) {
            $events[] = array('at' => $comment['at'], 'event' => $comment['by'] . ' message', 'detail' => mb_substr(trim(strip_tags($comment['body'])), 0, 180));
        }
        if ($this->model->db()->table('sales_support_escalations')) {
            $rows = $this->model->db()->table('sales_support_escalations')->where('ticket_id', (int) ($ticket['id'] ?? 0))->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $events[] = array('at' => (string) $row['created_at'], 'event' => 'Escalated', 'detail' => (string) $row['reason']);
            }
        }
        try {
            $assignments = $this->model->db()->table('sales_support_assignment_history')->where('ticket_id', (int) ($ticket['id'] ?? 0))->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($assignments as $row) {
                $events[] = array(
                    'at' => (string) $row['created_at'],
                    'event' => 'Assignment changed',
                    'detail' => $this->personName((int) $row['from_user_id']) . ' to ' . $this->personName((int) $row['to_user_id']),
                );
            }
        } catch (\Throwable $e) {
        }
        return $events;
    }

    protected function addComment(int $ticketId, string $body, string $email): void
    {
        $body = trim($body);
        if ($ticketId <= 0 || $body === '') {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $row = $this->model->db()->table('sales_support_tickets')->where('id', $ticketId)->get()->getRowArray();
        if (!$row) {
            return;
        }
        if ($email !== '') {
            $row['contact_email'] = $email;
        }
        $this->recordCustomerMessage($row, $body, array());
    }

    protected function threadTarget(int $companyId, string $text): ?array
    {
        if (preg_match('/CS-[A-Z0-9-]+/i', $text, $m)) {
            $ref = strtoupper($m[0]);
            $link = $this->model->db()->table('sales_support_links')->where('company_id', $companyId)->where('ticket_ref', $ref)->get()->getRowArray();
            if ($link) {
                return $link;
            }
        }
        if (preg_match('/ticket\s*#\s*(\d+)/i', $text, $m)) {
            $link = $this->linkForTicket((int) $m[1]);
            if ($link) {
                return $link;
            }
        }
        return null;
    }

    protected function matchSender(array $context, string $email, array $payload): array
    {
        if (!empty($payload['account_id'])) {
            return array('account_id' => (int) $payload['account_id'], 'status' => 'matched');
        }
        if ($email === '') {
            return array('account_id' => 0, 'status' => 'unmatched');
        }
        $ids = array();
        if ($this->model->tableExists('sales_contacts')) {
            $rows = $this->model->db()->table('sales_contacts')->select('account_id')->where('email', $email)->limit(5)->get()->getResultArray();
            foreach ($rows as $row) {
                $ids[] = (int) $row['account_id'];
            }
        }
        if (!$ids && $this->model->tableExists('sales_accounts')) {
            $rows = $this->model->db()->table('sales_accounts')->select('id')->where('email', $email)->limit(5)->get()->getResultArray();
            foreach ($rows as $row) {
                $ids[] = (int) $row['id'];
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (count($ids) === 1) {
            return array('account_id' => $ids[0], 'status' => 'matched');
        }
        if (count($ids) > 1) {
            return array('account_id' => 0, 'status' => 'needs_review');
        }
        return array('account_id' => 0, 'status' => 'unmatched');
    }

    protected function accountEmail(int $accountId): string
    {
        if ($accountId <= 0 || !$this->model->tableExists('sales_accounts')) {
            return '';
        }
        $row = $this->model->db()->table('sales_accounts')->select('email')->where('id', $accountId)->get()->getRowArray();
        return trim((string) ($row['email'] ?? ''));
    }

    protected function emailSupportReply(array $context, $to, $subject, $body, $ref): string
    {
        $to = trim((string) $to);
        if ($to === '' || strpos($to, '@') === false) {
            return 'Saved on the conversation. There is no customer email on this record, so nothing was sent.';
        }
        $safe = nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8'));
        $refSafe = htmlspecialchars((string) $ref, ENT_QUOTES, 'UTF-8');
        $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a"><p>' . $safe . '</p>'
            . '<p style="color:#64748b;font-size:12px">Reply to this email and keep ' . $refSafe . ' in the subject so it stays on the same conversation.</p></div>';
        $brandId = (int) ($context['brand_id'] ?? 0);
        $sent = (new SalesMailService())->sendHtml($brandId, $to, $subject, $html, strip_tags($body), array(), array(
            'from_name' => (string) ($context['display_name'] ?? 'Support'),
        ));
        try {
            (new SalesEmailLogService())->log($context, array(
                'entity_type' => 'support',
                'entity_ref' => (string) $ref,
                'kind' => 'support_reply',
                'to_email' => $to,
                'subject' => $subject,
                'body_html' => $html,
                'body_text' => $body,
                'delivery_status' => !empty($sent['success']) ? 'Sent' : 'Failed',
                'provider_message' => (string) ($sent['message'] ?? ''),
                'sent_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
        if (empty($sent['success'])) {
            return 'Saved on the conversation, but the email to ' . $to . ' was not delivered. ' . (string) ($sent['message'] ?? '');
        }
        return 'Emailed to ' . $to . '.';
    }

    protected function resolveAccount(array $context, array $payload): ?array
    {
        $id = (int) ($payload['account_id'] ?? 0);
        if ($id <= 0 && !empty($payload['customer'])) {
            $row = $this->model->db()->table('sales_accounts')->like('name', (string) $payload['customer'])->get()->getRowArray();
            return $row ?: null;
        }
        if ($id <= 0 && !empty($payload['order_no'])) {
            $order = $this->model->db()->table('sales_orders')->where('order_no', (string) $payload['order_no'])->get()->getRowArray();
            $id = $order ? (int) ($order['account_id'] ?? 0) : 0;
        }
        if ($id <= 0) {
            return null;
        }
        $row = $this->model->db()->table('sales_accounts')->where('id', $id)->get()->getRowArray();
        return $row ?: null;
    }

    protected function markQueryConverted(int $companyId, array $payload, int $ticketId, string $ref): void
    {
        $b = $this->model->db()->table('sales_support_queries')->where('company_id', $companyId);
        if (!empty($payload['query_id'])) {
            $b->where('id', (int) $payload['query_id']);
        } else {
            $b->where('query_no', (string) $payload['query_no']);
        }
        $b->update(array(
            'status' => 'Converted to Ticket',
            'ticket_id' => $ticketId,
            'ticket_ref' => $ref,
        ));
    }

    public function replyQuery(array $context, $ref, array $payload): array
    {
        $query = $this->requireQuery($context, $ref);
        $body = trim((string) ($payload['body'] ?? $payload['note'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Reply text is required.');
        }
        $this->model->db()->table('sales_support_notes')->insert(array(
            'company_id' => (int) $query['company_id'],
            'query_id' => (int) $query['id'],
            'ticket_id' => (int) ($query['ticket_id'] ?? 0) ?: null,
            'body' => $body,
            'kind' => 'reply',
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if (!empty($query['ticket_id'])) {
            $this->addComment((int) $query['ticket_id'], $body, (string) ($query['sender_email'] ?? ''));
        }
        $dto = $this->queryDto($this->queryRow((int) $query['id']));
        $to = trim((string) ($query['sender_email'] ?? ''));
        if ($to === '' && !empty($query['account_id'])) {
            $to = $this->accountEmail((int) $query['account_id']);
        }
        $ref = (string) ($query['query_no'] ?? $dto['id']);
        $dto['reply_notice'] = $this->emailSupportReply($context, $to, 'Re: ' . (string) ($query['subject'] ?? 'Your query') . ' [' . $ref . ']', $body, $ref);
        return $dto;
    }

    public function assignQuery(array $context, $ref, array $payload): array
    {
        $query = $this->requireQuery($context, $ref);
        $userId = (int) ($payload['assigned_user_id'] ?? $payload['assigned_to'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Choose who should triage this query.');
        }
        $this->model->db()->table('sales_support_queries')->where('id', (int) $query['id'])->update(array(
            'assigned_user_id' => $userId,
            'status' => (string) $query['status'] === 'New' ? 'Under Review' : $query['status'],
        ));
        return $this->queryDto($this->queryRow((int) $query['id']));
    }

    protected function scopeRows(array $context, array $rows): array
    {
        if (!empty($context['is_admin'])) {
            return $rows;
        }
        $scope = (string) ($context['access_scope'] ?? 'own');
        if (in_array($scope, array('organisation', 'company', 'all'), true)) {
            return $rows;
        }
        $owners = array((int) ($context['user_id'] ?? 0));
        if ($scope === 'team' && !empty($context['team_ids']) && is_array($context['team_user_ids'])) {
            $owners = array_map('intval', $context['team_user_ids']);
        }
        $allowed = array();
        if ($this->model->tableExists('sales_accounts') && $owners) {
            foreach ($this->model->db()->table('sales_accounts')->select('id')->whereIn('owner_user_id', $owners)->get()->getResultArray() as $account) {
                $allowed[(int) $account['id']] = true;
            }
        }
        return array_values(array_filter($rows, function ($row) use ($allowed) {
            $id = (int) ($row['account_id'] ?? 0);
            return $id > 0 && isset($allowed[$id]);
        }));
    }

    protected function requireQuery(array $context, $ref): array
    {
        $this->access->assertCan($context, 'activities.view');
        $this->ensure();
        $raw = trim((string) $ref);
        $b = $this->model->db()->table('sales_support_queries');
        if (is_numeric($raw)) {
            $b->where('id', (int) $raw);
        } else {
            $b->where('query_no', $raw);
        }
        $row = $b->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Query not found.');
        }
        return $row;
    }

    protected function queryRow(int $id): array
    {
        return $this->model->db()->table('sales_support_queries')->where('id', $id)->get()->getRowArray() ?: array();
    }

    protected function nextRef(string $prefix): string
    {
        return $prefix . '-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));
    }

    public function statusLabel(string $status): string
    {
        $map = array(
            'new' => 'New',
            'open' => 'Open',
            'in_progress' => 'In Progress',
            'pending_customer' => 'Pending Customer',
            'resolved' => 'Resolved',
            'client_replied' => 'Client replied',
            'closed' => 'Closed',
        );
        return $map[$status] ?? $status;
    }

    protected function factor()
    {
        return \Config\Database::connect('default');
    }

    protected function ensureNativeTickets(): void
    {
        $db = $this->model->db();
        if (!$db->tableExists('sales_support_tickets')) {
            $db->query("CREATE TABLE sales_support_tickets (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                ticket_no VARCHAR(40) NOT NULL,
                ticket_ref VARCHAR(40) NOT NULL,
                account_id INT UNSIGNED NOT NULL DEFAULT 0,
                order_id INT UNSIGNED NULL,
                order_no VARCHAR(40) NULL,
                contact_name VARCHAR(150) NULL,
                contact_email VARCHAR(190) NULL,
                product_name VARCHAR(200) NULL,
                category VARCHAR(80) NULL,
                priority VARCHAR(20) NOT NULL DEFAULT 'Medium',
                subject VARCHAR(255) NOT NULL,
                status VARCHAR(40) NOT NULL DEFAULT 'new',
                source VARCHAR(30) NOT NULL DEFAULT 'portal',
                assigned_user_id INT UNSIGNED NOT NULL DEFAULT 0,
                owner_user_id INT UNSIGNED NULL,
                first_response_due DATETIME NULL,
                resolution_due DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NULL,
                deleted_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY ticket_ref (ticket_ref)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        $adds = array(
            'ticket_ref' => "ALTER TABLE sales_support_tickets ADD ticket_ref VARCHAR(40) NULL",
            'order_no' => "ALTER TABLE sales_support_tickets ADD order_no VARCHAR(40) NULL",
            'contact_name' => "ALTER TABLE sales_support_tickets ADD contact_name VARCHAR(150) NULL",
            'contact_email' => "ALTER TABLE sales_support_tickets ADD contact_email VARCHAR(190) NULL",
            'product_name' => "ALTER TABLE sales_support_tickets ADD product_name VARCHAR(200) NULL",
            'category' => "ALTER TABLE sales_support_tickets ADD category VARCHAR(80) NULL",
            'source' => "ALTER TABLE sales_support_tickets ADD source VARCHAR(30) NULL",
            'assigned_user_id' => "ALTER TABLE sales_support_tickets ADD assigned_user_id INT UNSIGNED NOT NULL DEFAULT 0",
            'team_id' => "ALTER TABLE sales_support_tickets ADD team_id INT UNSIGNED NULL",
            'first_response_due' => "ALTER TABLE sales_support_tickets ADD first_response_due DATETIME NULL",
            'resolution_due' => "ALTER TABLE sales_support_tickets ADD resolution_due DATETIME NULL",
            'first_response_at' => "ALTER TABLE sales_support_tickets ADD first_response_at DATETIME NULL",
            'resolved_at' => "ALTER TABLE sales_support_tickets ADD resolved_at DATETIME NULL",
            'closed_at' => "ALTER TABLE sales_support_tickets ADD closed_at DATETIME NULL",
            'sla_paused_at' => "ALTER TABLE sales_support_tickets ADD sla_paused_at DATETIME NULL",
        );
        $missing = array();
        foreach ($adds as $column => $sql) {
            if (!$db->fieldExists($column, 'sales_support_tickets')) {
                $missing[] = $sql;
            }
        }
        foreach ($missing as $sql) {
            $db->query($sql);
        }
        try {
            $db->query('CREATE UNIQUE INDEX sales_support_ticket_ref ON sales_support_tickets (ticket_ref)');
        } catch (\Throwable $e) {
        }
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_messages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            kind VARCHAR(20) NOT NULL DEFAULT 'public',
            author_type VARCHAR(20) NOT NULL DEFAULT 'customer',
            author_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            body MEDIUMTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_status_history (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            from_status VARCHAR(40) NOT NULL,
            to_status VARCHAR(40) NOT NULL,
            changed_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_sla_policies (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            priority VARCHAR(20) NOT NULL,
            first_response_minutes INT UNSIGNED NOT NULL,
            resolution_minutes INT UNSIGNED NOT NULL,
            at_risk_minutes INT UNSIGNED NOT NULL DEFAULT 60,
            PRIMARY KEY (id),
            UNIQUE KEY company_priority (company_id, priority)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$db->fieldExists('enabled', 'sales_support_sla_policies')) {
            try {
                $db->query('ALTER TABLE sales_support_sla_policies ADD enabled TINYINT(1) NOT NULL DEFAULT 1');
            } catch (\Throwable $e) {
            }
        }
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_notice_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            event_key VARCHAR(80) NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY once_each (ticket_id, event_key, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_escalations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            event_key VARCHAR(80) NOT NULL,
            reason VARCHAR(255) NOT NULL,
            notified_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY ticket_event (ticket_id, event_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_sla_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            sla_type VARCHAR(30) NOT NULL,
            event_type VARCHAR(30) NOT NULL,
            due_at DATETIME NOT NULL,
            occurred_at DATETIME NOT NULL,
            metadata VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY once_event (ticket_id, sla_type, event_type, due_at),
            KEY ticket_id (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->query("CREATE TABLE IF NOT EXISTS sales_support_assignment_history (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            from_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            to_user_id INT UNSIGNED NOT NULL DEFAULT 0,
            from_team_id INT UNSIGNED NOT NULL DEFAULT 0,
            to_team_id INT UNSIGNED NOT NULL DEFAULT 0,
            changed_by INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        (new SalesSupportAttachmentService())->ensure();
        $this->seedSlaPolicies(1);
        $this->grantSlaPermission();
        $this->backfillTicketTeams();
    }

    protected function importLegacyLinks(): void
    {
        if (!$this->model->db()->tableExists('sales_support_links') || !$this->model->db()->tableExists('sales_support_tickets')) {
            return;
        }
        foreach ($this->model->db()->table('sales_support_links')->get()->getResultArray() as $link) {
            $ref = (string) ($link['ticket_ref'] ?? '');
            if ($ref === '' || $this->model->db()->table('sales_support_tickets')->where('ticket_ref', $ref)->countAllResults()) {
                continue;
            }
            $now = (string) ($link['created_at'] ?? date('Y-m-d H:i:s'));
            $priority = (string) ($link['priority'] ?? 'Medium');
            $due = $this->slaDue($priority, $now);
            $this->model->db()->table('sales_support_tickets')->insert($this->nativeTicketRow(array(
                'company_id' => (int) ($link['company_id'] ?? 1),
                'ticket_ref' => $ref,
                'account_id' => (int) ($link['account_id'] ?? 0),
                'contact_name' => (string) ($link['contact_name'] ?? ''),
                'contact_email' => (string) ($link['contact_email'] ?? ''),
                'order_id' => $link['order_id'] ?? null,
                'order_no' => (string) ($link['order_no'] ?? ''),
                'product_name' => (string) ($link['product_name'] ?? ''),
                'category' => 'Product Issue',
                'priority' => $priority !== '' ? $priority : 'Medium',
                'subject' => trim((string) ($link['product_name'] ?? 'Support request')) . ' support request',
                'status' => 'new',
                'source' => 'portal',
                'assigned_user_id' => 0,
                'first_response_due' => $due['first'],
                'resolution_due' => $due['resolution'],
                'created_at' => $now,
                'updated_at' => $now,
            )));
        }
    }

    protected function nativeTicketRow(array $row): array
    {
        $ref = (string) ($row['ticket_ref'] ?? '');
        $row['ticket_no'] = $ref;
        if (isset($row['subject'])) {
            $row['subject'] = substr((string) $row['subject'], 0, 200);
        }
        $row['owner_user_id'] = (int) ($row['assigned_user_id'] ?? 0) ?: null;
        return $row;
    }

    protected function addMessage(int $ticketId, string $kind, string $author, int $userId, string $body, string $now): int
    {
        if ($ticketId <= 0 || trim($body) === '') {
            return 0;
        }
        $this->model->db()->table('sales_support_messages')->insert(array(
            'ticket_id' => $ticketId,
            'kind' => $kind,
            'author_type' => $author,
            'author_user_id' => $userId,
            'body' => $body,
            'created_at' => $now,
        ));
        return (int) $this->model->db()->insertID();
    }

    protected function slaDue(string $priority, string $from): array
    {
        $policy = $this->slaPolicy($priority);
        if (empty($policy['enabled'])) {
            return array('first' => null, 'resolution' => null);
        }
        $start = strtotime($from) ?: time();
        return array(
            'first' => date('Y-m-d H:i:s', $start + ((int) $policy['first_response_minutes'] * 60)),
            'resolution' => date('Y-m-d H:i:s', $start + ((int) $policy['resolution_minutes'] * 60)),
        );
    }

    protected function slaState(array $ticket): string
    {
        $status = (string) ($ticket['status'] ?? '');
        if ($status === 'pending_customer' || !empty($ticket['sla_paused_at'])) {
            return 'Paused';
        }
        $now = time();
        $firstDue = strtotime((string) ($ticket['first_response_due'] ?? '')) ?: 0;
        $resDue = strtotime((string) ($ticket['resolution_due'] ?? '')) ?: 0;
        $firstAt = strtotime((string) ($ticket['first_response_at'] ?? '')) ?: 0;
        $resolvedAt = strtotime((string) ($ticket['resolved_at'] ?? '')) ?: 0;
        if (in_array($status, array('resolved', 'closed'), true)) {
            $done = $resolvedAt ?: (strtotime((string) ($ticket['updated_at'] ?? '')) ?: $now);
            $late = ($resDue && $done > $resDue) || ($firstDue && (($firstAt && $firstAt > $firstDue) || (!$firstAt && $done > $firstDue)));
            return $late ? 'Breached' : 'Met';
        }
        $firstOpen = (!$firstAt && $firstDue) ? $firstDue : 0;
        if (($firstOpen && $firstOpen < $now) || ($resDue && $resDue < $now)) {
            return 'Breached';
        }
        $nextDue = $firstOpen && (!$resDue || $firstOpen < $resDue) ? $firstOpen : $resDue;
        $risk = (int) $this->slaPolicy((string) ($ticket['priority'] ?? 'Medium'))['at_risk_minutes'] * 60;
        if ($nextDue && $nextDue <= $now + $risk) {
            return 'At risk';
        }
        return 'On track';
    }

    protected function countOverdue(array $tickets): int
    {
        $n = 0;
        foreach ($tickets as $row) {
            if (!empty($row['sla_overdue'])) {
                $n++;
            }
        }
        return $n;
    }

    public function replyTicket(array $context, $ref, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        return $this->staffMessage($context, $ref, (string) ($payload['body'] ?? ''), 'public', 'agent', $payload['files'] ?? array());
    }

    public function noteTicket(array $context, $ref, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        return $this->staffMessage($context, $ref, (string) ($payload['body'] ?? ''), 'internal', 'agent', $payload['files'] ?? array());
    }

    protected function staffMessage(array $context, $ref, string $body, string $kind, string $author, $files = array()): array
    {
        $this->ensure();
        $ticket = $this->findTicket($ref);
        if (!$ticket) {
            throw new \InvalidArgumentException('Support ticket not found.');
        }
        $body = trim($body);
        $files = is_array($files) ? $files : array();
        if ($body === '' && !$this->hasUpload($files)) {
            throw new \InvalidArgumentException('Write a message.');
        }
        if ($body === '') {
            $body = 'Attachment added.';
        }
        $now = date('Y-m-d H:i:s');
        $messageId = $this->addMessage((int) $ticket['id'], $kind, $author, (int) ($context['user_id'] ?? 0), $body, $now);
        $visibility = $kind === 'internal' ? 'internal' : 'public';
        (new SalesSupportAttachmentService())->store((int) $ticket['id'], $messageId, $visibility, 'agent', (int) ($context['user_id'] ?? 0), $files);
        $update = array('updated_at' => $now);
        if ($kind === 'public' && empty($ticket['first_response_at'])) {
            $update['first_response_at'] = $now;
            $this->recordSlaEvent((int) $ticket['id'], 'first_response', 'met', (string) ($ticket['first_response_due'] ?? ''));
        }
        if ($kind === 'public' && (string) $ticket['status'] === 'new') {
            $update['status'] = 'open';
        }
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $ticket['id'])->update($update);
        $dto = $this->showTicket($context, (string) $ticket['ticket_ref']);
        if ($kind === 'public') {
            $to = trim((string) ($ticket['contact_email'] ?? ''));
            if ($to === '' && !empty($ticket['account_id'])) {
                $to = $this->accountEmail((int) $ticket['account_id']);
            }
            $ref = (string) $ticket['ticket_ref'];
            $dto['reply_notice'] = $this->emailSupportReply(
                $context,
                $to,
                'Re: ' . (string) ($ticket['subject'] ?? 'Support') . ' [' . $ref . ']',
                $body,
                $ref
            );
        }
        return $dto;
    }

    public function assignTicket(array $context, $ref, array $payload): array
    {
        $this->access->assertCan($context, 'activities.create');
        $this->ensure();
        $ticket = $this->findTicket($ref);
        if (!$ticket) {
            throw new \InvalidArgumentException('Support ticket not found.');
        }
        $to = array_key_exists('assigned_user_id', $payload) || array_key_exists('user_id', $payload)
            ? (int) ($payload['assigned_user_id'] ?? $payload['user_id'] ?? 0)
            : (int) ($ticket['assigned_user_id'] ?? 0);
        $teamId = array_key_exists('team_id', $payload) ? (int) $payload['team_id'] : (int) ($ticket['team_id'] ?? 0);
        if ($teamId <= 0 && $to > 0) {
            $teamId = $this->teamIdForUser($to);
        }
        $now = date('Y-m-d H:i:s');
        $fromUser = (int) ($ticket['assigned_user_id'] ?? 0);
        $fromTeam = (int) ($ticket['team_id'] ?? 0);
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $ticket['id'])->update(array(
            'assigned_user_id' => $to,
            'owner_user_id' => $to > 0 ? $to : null,
            'team_id' => $teamId > 0 ? $teamId : null,
            'updated_at' => $now,
        ));
        if ($fromUser !== $to || $fromTeam !== $teamId) {
            $this->model->db()->table('sales_support_assignment_history')->insert(array(
                'ticket_id' => (int) $ticket['id'],
                'from_user_id' => $fromUser,
                'to_user_id' => $to,
                'from_team_id' => $fromTeam,
                'to_team_id' => $teamId,
                'changed_by' => (int) ($context['user_id'] ?? 0),
                'created_at' => $now,
            ));
        }
        if ($to > 0 && $to !== $fromUser) {
            $fresh = $ticket;
            $fresh['assigned_user_id'] = $to;
            $ref = (string) $ticket['ticket_ref'];
            $this->notifyTicket($context, $fresh, 'assigned:' . $to, array($to), 'support_ticket_assigned', 'Support ticket assigned ' . $ref, $ref . ' was assigned to you.');
        }
        return $this->showTicket($context, (string) $ticket['ticket_ref']);
    }

    public function changeStatus(array $context, $ref, string $status): array
    {
        $this->access->assertCan($context, 'activities.create');
        $this->ensure();
        $ticket = $this->findTicket($ref);
        if (!$ticket) {
            throw new \InvalidArgumentException('Support ticket not found.');
        }
        $to = $this->normalizeStatus($status);
        $from = (string) $ticket['status'];
        if ($to === '' || !$this->canMoveStatus($from, $to)) {
            throw new \InvalidArgumentException('Cannot move this ticket from ' . $this->statusLabel($from) . ' to ' . ($to !== '' ? $this->statusLabel($to) : 'that status') . '.');
        }
        $now = date('Y-m-d H:i:s');
        if ($to === 'pending_customer') {
            $this->pauseSla($ticket, $now);
        }
        if ($from === 'pending_customer' && $to !== 'pending_customer') {
            $this->resumeSla($ticket, $now);
        }
        $update = array('status' => $to, 'updated_at' => $now);
        if ($to === 'resolved' && empty($ticket['resolved_at'])) {
            $update['resolved_at'] = $now;
            $this->recordSlaEvent((int) $ticket['id'], 'resolution', 'met', (string) ($ticket['resolution_due'] ?? ''));
        }
        if ($to === 'closed') {
            $update['closed_at'] = $now;
            if (empty($ticket['resolved_at'])) {
                $update['resolved_at'] = $now;
            }
        }
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $ticket['id'])->update($update);
        $this->model->db()->table('sales_support_status_history')->insert(array(
            'ticket_id' => (int) $ticket['id'],
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => $now,
        ));
        if ($to === 'open' && in_array($from, array('resolved', 'closed'), true)) {
            $ref = (string) $ticket['ticket_ref'];
            $this->notifyTicket($context, $ticket, 'reopened:' . (int) $this->model->db()->insertID(), $this->watchers($ticket), 'support_ticket_reopened', 'Support ticket reopened ' . $ref, $ref . ' was reopened.');
        }
        return $this->showTicket($context, (string) $ticket['ticket_ref']);
    }

    protected function normalizeStatus(string $status): string
    {
        $status = strtolower(trim(str_replace(' ', '_', $status)));
        $map = array(
            'new' => 'new',
            'open' => 'open',
            'in_progress' => 'in_progress',
            'pending_customer' => 'pending_customer',
            'pending' => 'pending_customer',
            'resolved' => 'resolved',
            'closed' => 'closed',
            'reopen' => 'open',
        );
        return $map[$status] ?? '';
    }

    protected function canMoveStatus(string $from, string $to): bool
    {
        if ($from === $to) {
            return false;
        }
        $allowed = array(
            'new' => array('open', 'in_progress', 'pending_customer', 'resolved'),
            'open' => array('in_progress', 'pending_customer', 'resolved'),
            'in_progress' => array('open', 'pending_customer', 'resolved'),
            'pending_customer' => array('open', 'in_progress', 'resolved'),
            'resolved' => array('closed', 'open'),
            'closed' => array('open'),
        );
        return in_array($to, $allowed[$from] ?? array(), true);
    }

    protected function seedSlaPolicies(int $companyId): void
    {
        if ($this->model->db()->table('sales_support_sla_policies')->where('company_id', $companyId)->countAllResults()) {
            return;
        }
        $rows = array(
            array('Critical', 30, 240, 15),
            array('High', 60, 480, 60),
            array('Medium', 240, 1440, 60),
            array('Low', 480, 2880, 120),
        );
        foreach ($rows as $row) {
            $this->model->db()->table('sales_support_sla_policies')->insert(array(
                'company_id' => $companyId,
                'priority' => $row[0],
                'first_response_minutes' => $row[1],
                'resolution_minutes' => $row[2],
                'at_risk_minutes' => $row[3],
                'enabled' => 1,
            ));
        }
    }

    protected function slaPolicy(string $priority): array
    {
        $priority = trim($priority) !== '' ? trim($priority) : 'Medium';
        $fallback = array('first_response_minutes' => 240, 'resolution_minutes' => 1440, 'at_risk_minutes' => 60, 'enabled' => 1);
        try {
            $row = $this->model->db()->table('sales_support_sla_policies')->where('priority', $priority)->orderBy('id', 'ASC')->get()->getRowArray();
        } catch (\Throwable $e) {
            return $fallback;
        }
        if (!$row && $priority !== 'Medium') {
            $row = $this->model->db()->table('sales_support_sla_policies')->where('priority', 'Medium')->orderBy('id', 'ASC')->get()->getRowArray();
        }
        if (!$row) {
            return $fallback;
        }
        return array(
            'first_response_minutes' => max(1, (int) $row['first_response_minutes']),
            'resolution_minutes' => max(1, (int) $row['resolution_minutes']),
            'at_risk_minutes' => max(1, (int) $row['at_risk_minutes']),
            'enabled' => !isset($row['enabled']) || (int) $row['enabled'] === 1 ? 1 : 0,
        );
    }

    protected function slaDetail(array $ticket): array
    {
        $state = $this->slaState($ticket);
        $anchor = !empty($ticket['sla_paused_at']) ? (strtotime((string) $ticket['sla_paused_at']) ?: time()) : time();
        $firstDue = strtotime((string) ($ticket['first_response_due'] ?? '')) ?: 0;
        $resDue = strtotime((string) ($ticket['resolution_due'] ?? '')) ?: 0;
        $firstAt = strtotime((string) ($ticket['first_response_at'] ?? '')) ?: 0;
        $target = (!$firstAt && $firstDue) ? $firstDue : $resDue;
        $remaining = $state;
        if ($target && !in_array($state, array('Met'), true)) {
            $diff = $target - $anchor;
            $remaining = $diff >= 0 ? $this->formatRemain($diff) . ' remaining' : $this->formatRemain(-$diff) . ' overdue';
            if ($state === 'Paused') {
                $remaining = 'Paused · ' . $remaining;
            }
        }
        return array(
            'first_response_due' => (string) ($ticket['first_response_due'] ?? ''),
            'first_response_at' => (string) ($ticket['first_response_at'] ?? ''),
            'resolution_due' => (string) ($ticket['resolution_due'] ?? ''),
            'resolved_at' => (string) ($ticket['resolved_at'] ?? ''),
            'status' => $state,
            'remaining' => $remaining,
        );
    }

    protected function formatRemain(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        if ($hours >= 48) {
            return intdiv($hours, 24) . 'd ' . ($hours % 24) . 'h';
        }
        if ($hours > 0) {
            return $hours . 'h ' . $minutes . 'm';
        }
        return $minutes . 'm';
    }

    protected function pauseSla(array $ticket, string $now): void
    {
        if (!empty($ticket['sla_paused_at']) || !$this->model->db()->fieldExists('sla_paused_at', 'sales_support_tickets')) {
            return;
        }
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $ticket['id'])->update(array('sla_paused_at' => $now));
        $this->recordSlaEvent((int) $ticket['id'], 'first_response', 'paused', (string) ($ticket['first_response_due'] ?? ''));
        $this->recordSlaEvent((int) $ticket['id'], 'resolution', 'paused', (string) ($ticket['resolution_due'] ?? ''));
    }

    protected function resumeSla(array $ticket, string $now): void
    {
        $paused = strtotime((string) ($ticket['sla_paused_at'] ?? ''));
        if (!$paused) {
            return;
        }
        $add = max(0, (strtotime($now) ?: time()) - $paused);
        $update = array('sla_paused_at' => null);
        if (empty($ticket['first_response_at']) && !empty($ticket['first_response_due'])) {
            $update['first_response_due'] = date('Y-m-d H:i:s', strtotime((string) $ticket['first_response_due']) + $add);
        }
        if (!empty($ticket['resolution_due'])) {
            $update['resolution_due'] = date('Y-m-d H:i:s', strtotime((string) $ticket['resolution_due']) + $add);
        }
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $ticket['id'])->update($update);
        $this->recordSlaEvent((int) $ticket['id'], 'first_response', 'resumed', (string) ($update['first_response_due'] ?? ($ticket['first_response_due'] ?? '')));
        $this->recordSlaEvent((int) $ticket['id'], 'resolution', 'resumed', (string) ($update['resolution_due'] ?? ($ticket['resolution_due'] ?? '')));
    }

    protected function recordCustomerMessage(array $row, string $body, $files): void
    {
        $body = trim($body);
        if ($body === '') {
            $body = 'Attachment added.';
        }
        $now = date('Y-m-d H:i:s');
        $from = (string) ($row['status'] ?? 'open');
        if ($from === 'pending_customer') {
            $this->resumeSla($row, $now);
        }
        $messageId = $this->addMessage((int) $row['id'], 'public', 'customer', 0, $body, $now);
        (new SalesSupportAttachmentService())->store((int) $row['id'], $messageId, 'public', 'customer', 0, $files);
        $update = array('updated_at' => $now);
        if (!empty($row['contact_email'])) {
            $update['contact_email'] = (string) $row['contact_email'];
        }
        if ($from === 'pending_customer' || in_array($from, array('new', 'resolved', 'closed'), true)) {
            $update['status'] = 'open';
        }
        $this->model->db()->table('sales_support_tickets')->where('id', (int) $row['id'])->update($update);
        if (($update['status'] ?? '') === 'open' && $from !== 'open' && $from !== 'new') {
            $this->model->db()->table('sales_support_status_history')->insert(array(
                'ticket_id' => (int) $row['id'],
                'from_status' => $from,
                'to_status' => 'open',
                'changed_by' => 0,
                'created_at' => $now,
            ));
        }
        if (in_array($from, array('resolved', 'closed'), true)) {
            $ref = (string) ($row['ticket_ref'] ?? '');
            $this->notifyTicket(array('user_id' => 0, 'company_id' => (int) ($row['company_id'] ?? 1)), $row, 'reopened:customer:' . $messageId, $this->watchers($row), 'support_ticket_reopened', 'Support ticket reopened ' . $ref, 'The customer replied on ' . $ref . '.');
        }
        $fresh = $this->model->db()->table('sales_support_tickets')->where('id', (int) $row['id'])->get()->getRowArray() ?: $row;
        $this->notifyTicket(array('user_id' => 0, 'company_id' => (int) ($fresh['company_id'] ?? 1)), $fresh, 'customer_replied:' . $messageId, $this->watchers($fresh), 'support_customer_replied', 'Customer replied ' . (string) ($fresh['ticket_ref'] ?? ''), 'A customer reply was added to ' . (string) ($fresh['ticket_ref'] ?? '') . '.');
        $this->evaluateSla($fresh, array('user_id' => 0, 'company_id' => (int) ($fresh['company_id'] ?? 1)));
    }

    protected function hasUpload($files): bool
    {
        if (!is_array($files)) {
            $files = $files ? array($files) : array();
        }
        foreach ($files as $file) {
            if (is_object($file) && method_exists($file, 'getError') && (int) $file->getError() !== UPLOAD_ERR_NO_FILE) {
                return true;
            }
        }
        return false;
    }

    public function runScheduled(array $context): array
    {
        $this->ensure();
        $summary = array(
            'skipped' => false,
            'checked' => 0,
            'at_risk' => 0,
            'breached' => 0,
            'escalated' => 0,
            'paused' => 0,
            'errors' => 0,
            'message' => '',
        );
        $db = $this->model->db();
        $lock = $db->query("SELECT GET_LOCK('sales_support_sla', 0) AS locked")->getRowArray();
        if (empty($lock['locked'])) {
            $summary['skipped'] = true;
            $summary['message'] = 'Another SLA worker is already running.';
            log_message('info', 'Sales support SLA worker skipped because a lock is held.');
            return $summary;
        }
        try {
            $rows = $db->table('sales_support_tickets')
                ->whereIn('status', array('new', 'open', 'in_progress', 'pending_customer'))
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $summary['checked']++;
                try {
                    $result = $this->evaluateSla($row, $context);
                    if (($result['state'] ?? '') === 'Paused') {
                        $summary['paused']++;
                    }
                    $summary['at_risk'] += (int) ($result['at_risk'] ?? 0);
                    $summary['breached'] += (int) ($result['breached'] ?? 0);
                    $summary['escalated'] += (int) ($result['escalated'] ?? 0);
                } catch (\Throwable $e) {
                    $summary['errors']++;
                    log_message('error', 'Sales support SLA worker failed for ticket ' . (int) ($row['id'] ?? 0) . ': ' . $e->getMessage());
                }
            }
        } finally {
            $db->query("SELECT RELEASE_LOCK('sales_support_sla')");
        }
        $summary['message'] = 'Tickets checked: ' . $summary['checked']
            . ' At risk: ' . $summary['at_risk']
            . ' Breached: ' . $summary['breached']
            . ' Escalated: ' . $summary['escalated']
            . ' Paused: ' . $summary['paused']
            . ' Errors: ' . $summary['errors'];
        log_message('info', 'Sales support SLA worker ' . $summary['message']);
        return $summary;
    }

    protected function evaluateSla(array $ticket, array $context): array
    {
        $result = array('state' => '', 'at_risk' => 0, 'breached' => 0, 'escalated' => 0);
        $state = $this->slaState($ticket);
        $result['state'] = $state;
        $ref = (string) ($ticket['ticket_ref'] ?? '');
        $ticketId = (int) ($ticket['id'] ?? 0);
        if ($ref === '' || $ticketId <= 0) {
            return $result;
        }
        $now = time();
        $firstDue = (string) ($ticket['first_response_due'] ?? '');
        $resDue = (string) ($ticket['resolution_due'] ?? '');
        $firstAt = strtotime((string) ($ticket['first_response_at'] ?? '')) ?: 0;
        $firstTs = strtotime($firstDue) ?: 0;
        $resTs = strtotime($resDue) ?: 0;
        if ($state === 'Paused') {
            $this->recordSlaEvent($ticketId, 'first_response', 'paused', $firstDue);
            $this->recordSlaEvent($ticketId, 'resolution', 'paused', $resDue);
            return $result;
        }
        $risk = (int) $this->slaPolicy((string) ($ticket['priority'] ?? 'Medium'))['at_risk_minutes'] * 60;
        if (!$firstAt && $firstTs && $firstTs >= $now && $firstTs <= $now + $risk) {
            if ($this->recordSlaEvent($ticketId, 'first_response', 'at_risk', $firstDue)) {
                $result['at_risk']++;
                $this->notifyTicket($context, $ticket, 'sla_risk:first:' . $firstDue, $this->watchers($ticket), 'support_sla_risk', 'SLA at risk ' . $ref, $ref . ' is approaching its first-response SLA.');
            }
        }
        if ($resTs && $resTs >= $now && $resTs <= $now + $risk) {
            if ($this->recordSlaEvent($ticketId, 'resolution', 'at_risk', $resDue)) {
                $result['at_risk']++;
                $this->notifyTicket($context, $ticket, 'sla_risk:resolution:' . $resDue, $this->watchers($ticket), 'support_sla_risk', 'SLA at risk ' . $ref, $ref . ' is approaching its resolution SLA.');
            }
        }
        $breached = false;
        if (!$firstAt && $firstTs && $firstTs < $now) {
            if ($this->recordSlaEvent($ticketId, 'first_response', 'breached', $firstDue)) {
                $result['breached']++;
                $breached = true;
                $this->notifyTicket($context, $ticket, 'sla_breach:first:' . $firstDue, $this->watchers($ticket), 'support_sla_breach', 'SLA breached ' . $ref, $ref . ' missed its first-response SLA.');
            }
        }
        if ($resTs && $resTs < $now) {
            if ($this->recordSlaEvent($ticketId, 'resolution', 'breached', $resDue)) {
                $result['breached']++;
                $breached = true;
                $this->notifyTicket($context, $ticket, 'sla_breach:resolution:' . $resDue, $this->watchers($ticket), 'support_sla_breach', 'SLA breached ' . $ref, $ref . ' missed its resolution SLA.');
            }
        }
        if (!$breached) {
            return $result;
        }
        $managers = $this->managerIds((int) ($ticket['company_id'] ?? 1));
        $assignee = (int) ($ticket['assigned_user_id'] ?? 0);
        $managers = array_values(array_filter($managers, function ($id) use ($assignee) {
            return (int) $id > 0 && (int) $id !== $assignee;
        }));
        if (!$managers) {
            return $result;
        }
        $before = $this->model->db()->table('sales_support_escalations')->where('ticket_id', $ticketId)->where('event_key', 'breach')->countAllResults();
        $this->rememberEscalation($ticket, 'breach', 'SLA breached. The assigned agent and a sales manager were notified.');
        $after = $this->model->db()->table('sales_support_escalations')->where('ticket_id', $ticketId)->where('event_key', 'breach')->countAllResults();
        if ($after > $before) {
            $result['escalated']++;
            $this->recordSlaEvent($ticketId, 'resolution', 'escalated', $resDue !== '' ? $resDue : $firstDue);
            $this->notifyTicket($context, $ticket, 'escalated', $managers, 'support_ticket_escalated', 'Support ticket escalated ' . $ref, $ref . ' breached its SLA and needs a manager.');
        }
        return $result;
    }

    public function slaPolicies(int $companyId): array
    {
        $this->ensure();
        $order = array('Critical' => 1, 'High' => 2, 'Medium' => 3, 'Low' => 4);
        $rows = $this->model->db()->table('sales_support_sla_policies')->where('company_id', $companyId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if (!isset($order[(string) $row['priority']])) {
                continue;
            }
            $out[] = array(
                'priority' => (string) $row['priority'],
                'first_response' => $this->friendlyDuration((int) $row['first_response_minutes']),
                'resolution' => $this->friendlyDuration((int) $row['resolution_minutes']),
                'at_risk' => $this->friendlyDuration((int) $row['at_risk_minutes']),
                'enabled' => !isset($row['enabled']) || (int) $row['enabled'] === 1 ? 1 : 0,
            );
        }
        usort($out, function ($a, $b) use ($order) {
            return ($order[$a['priority']] ?? 9) <=> ($order[$b['priority']] ?? 9);
        });
        return $out;
    }

    public function saveSlaPolicies(array $context, array $payload): array
    {
        if (empty($context['is_admin']) && !$this->access->can($context, 'support.sla.manage')) {
            throw new \RuntimeException('Not allowed to change SLA policies.', 403);
        }
        $this->ensure();
        $companyId = max(1, $this->model->companyId($context));
        $rows = $payload['policies'] ?? null;
        if (!is_array($rows) || !$rows) {
            throw new \InvalidArgumentException('Add at least one SLA policy.');
        }
        $allowed = array('Critical', 'High', 'Medium', 'Low');
        $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new \InvalidArgumentException('Each SLA policy must be a row.');
            }
            $priority = trim((string) ($row['priority'] ?? ''));
            if (!in_array($priority, $allowed, true)) {
                throw new \InvalidArgumentException('Unknown priority.');
            }
            if (isset($seen[$priority])) {
                throw new \InvalidArgumentException('Duplicate policy for ' . $priority . '.');
            }
            $seen[$priority] = true;
            $first = $this->toMinutes($row['first_value'] ?? null, (string) ($row['first_unit'] ?? ''));
            $resolution = $this->toMinutes($row['resolution_value'] ?? null, (string) ($row['resolution_unit'] ?? ''));
            $risk = $this->toMinutes($row['risk_value'] ?? null, (string) ($row['risk_unit'] ?? ''));
            if ($first < 1) {
                throw new \InvalidArgumentException($priority . ' first response must be at least 1 minute.');
            }
            if ($resolution < 1) {
                throw new \InvalidArgumentException($priority . ' resolution time must be at least 1 minute.');
            }
            if ($risk < 1) {
                throw new \InvalidArgumentException($priority . ' at-risk threshold must be at least 1 minute.');
            }
            if ($risk >= $first || $risk >= $resolution) {
                throw new \InvalidArgumentException($priority . ' at-risk threshold must be shorter than both SLA durations.');
            }
            $enabled = !empty($row['enabled']) ? 1 : 0;
            $existing = $this->model->db()->table('sales_support_sla_policies')->where('company_id', $companyId)->where('priority', $priority)->get()->getRowArray();
            $data = array(
                'first_response_minutes' => $first,
                'resolution_minutes' => $resolution,
                'at_risk_minutes' => $risk,
                'enabled' => $enabled,
            );
            if ($existing) {
                $this->model->db()->table('sales_support_sla_policies')->where('id', (int) $existing['id'])->update($data);
            } else {
                $data['company_id'] = $companyId;
                $data['priority'] = $priority;
                $this->model->db()->table('sales_support_sla_policies')->insert($data);
            }
        }
        return $this->slaPolicies($companyId);
    }

    protected function toMinutes($value, string $unit): int
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            throw new \InvalidArgumentException('Enter a whole number and a unit of minutes or hours.');
        }
        $number = (float) $value;
        if ($number < 0 || floor($number) != $number) {
            throw new \InvalidArgumentException('Time must be a whole number of minutes or hours.');
        }
        $unit = strtolower(trim($unit));
        if ($unit === 'minute' || $unit === 'minutes') {
            return (int) $number;
        }
        if ($unit === 'hour' || $unit === 'hours') {
            return (int) $number * 60;
        }
        throw new \InvalidArgumentException('Use minutes or hours.');
    }

    protected function friendlyDuration(int $minutes): array
    {
        if ($minutes >= 60 && $minutes % 60 === 0) {
            return array('value' => (int) ($minutes / 60), 'unit' => 'hours');
        }
        return array('value' => $minutes, 'unit' => 'minutes');
    }

    protected function recordSlaEvent(int $ticketId, string $slaType, string $eventType, string $dueAt): bool
    {
        $dueAt = trim($dueAt);
        if ($ticketId <= 0 || $dueAt === '') {
            return false;
        }
        try {
            $this->model->db()->table('sales_support_sla_events')->insert(array(
                'ticket_id' => $ticketId,
                'sla_type' => $slaType,
                'event_type' => $eventType,
                'due_at' => $dueAt,
                'occurred_at' => date('Y-m-d H:i:s'),
                'metadata' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            return (int) $this->model->db()->insertID() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function rememberEscalation(array $ticket, string $eventKey, string $reason): void
    {
        if (!$this->model->db()->tableExists('sales_support_escalations')) {
            return;
        }
        $exists = $this->model->db()->table('sales_support_escalations')->where('ticket_id', (int) $ticket['id'])->where('event_key', $eventKey)->countAllResults();
        if ($exists) {
            return;
        }
        $this->model->db()->table('sales_support_escalations')->insert(array(
            'ticket_id' => (int) $ticket['id'],
            'event_key' => $eventKey,
            'reason' => $reason,
            'notified_user_id' => (int) ($ticket['assigned_user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function watchers(array $ticket): array
    {
        $ids = array((int) ($ticket['assigned_user_id'] ?? 0));
        if ($ids[0] <= 0 && (int) ($ticket['account_id'] ?? 0) > 0 && $this->model->db()->tableExists('sales_accounts')) {
            $account = $this->model->db()->table('sales_accounts')->select('owner_user_id')->where('id', (int) $ticket['account_id'])->get()->getRowArray();
            $ids[] = (int) ($account['owner_user_id'] ?? 0);
        }
        if (!array_filter($ids)) {
            $ids = array_merge($ids, $this->managerIds((int) ($ticket['company_id'] ?? 1)));
        }
        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    protected function createdRecipients(array $ticket, array $context): array
    {
        $ids = $this->watchers($ticket);
        if ((string) ($ticket['source'] ?? '') === 'desk') {
            $actor = (int) ($context['user_id'] ?? 0);
            $ids = array_values(array_filter($ids, function ($id) use ($actor) {
                return (int) $id !== $actor;
            }));
        }
        return $ids;
    }

    protected function managerIds(int $companyId): array
    {
        if (!$this->model->tableExists('sales_user_roles') || !$this->model->tableExists('sales_roles')) {
            return array();
        }
        $mgrQ = $this->model->db()->table('sales_user_roles')->select('sales_user_roles.user_id')
            ->join('sales_roles', 'sales_roles.code = sales_user_roles.role_key')
            ->whereIn('sales_roles.code', array('sales_head', 'sales_manager'));
        if ($this->model->salesUserRolesHasColumn('company_id')) {
            $mgrQ->where('sales_user_roles.company_id', $companyId);
        } elseif ($this->model->salesUserRolesHasColumn('brand_id')) {
            $factorBrand = $this->model->factorBrandId(array('company_id' => $companyId, 'brand_id' => $companyId));
            if ($factorBrand !== '') {
                $mgrQ->where('sales_user_roles.brand_id', $factorBrand);
            }
        }
        $rows = $mgrQ->get()->getResultArray();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['user_id'];
        }
        return array_values(array_unique(array_filter($ids)));
    }

    protected function notifyTicket(array $context, array $ticket, string $eventKey, array $userIds, string $type, string $title, string $message): void
    {
        if (!$this->model->tableExists('sales_notifications')) {
            return;
        }
        $ticketId = (int) ($ticket['id'] ?? 0);
        $ref = (string) ($ticket['ticket_ref'] ?? '');
        if ($ticketId <= 0 || $ref === '') {
            return;
        }
        foreach (array_values(array_unique(array_filter(array_map('intval', $userIds)))) as $userId) {
            if ($userId <= 0) {
                continue;
            }
            try {
                $this->model->db()->table('sales_support_notice_log')->insert(array(
                    'ticket_id' => $ticketId,
                    'event_key' => substr($eventKey, 0, 80),
                    'user_id' => $userId,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                if ((int) $this->model->db()->insertID() <= 0) {
                    continue;
                }
            } catch (\Throwable $e) {
                continue;
            }
            $this->model->db()->table('sales_notifications')->insert(array(
                'company_id' => max(1, (int) ($ticket['company_id'] ?? ($context['company_id'] ?? 1))),
                'brand_id' => 1,
                'user_id' => $userId,
                'type' => substr($type, 0, 60),
                'title' => substr($title, 0, 200),
                'message' => $message,
                'entity_type' => 'support_ticket',
                'entity_id' => $ticketId,
                'action_url' => '#sales/support/' . rawurlencode($ref),
                'channel' => 'in_app',
                'priority' => 'Medium',
                'is_read' => 0,
                'created_by' => (int) ($context['user_id'] ?? 0) ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function loadDeskIndex(int $companyId, array $rows): void
    {
        $this->latestPublic = array();
        $this->teamNames = array();
        $this->memberTeam = array();
        $this->escalatedTickets = array();
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if ($ids) {
            try {
                $messages = $this->model->db()->table('sales_support_messages')
                    ->select('ticket_id, author_type')
                    ->where('kind', 'public')
                    ->whereIn('ticket_id', $ids)
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray();
                foreach ($messages as $message) {
                    $this->latestPublic[(int) $message['ticket_id']] = (string) $message['author_type'];
                }
            } catch (\Throwable $e) {
            }
            try {
                $escalations = $this->model->db()->table('sales_support_escalations')->whereIn('ticket_id', $ids)->orderBy('id', 'ASC')->get()->getResultArray();
                foreach ($escalations as $escalation) {
                    $this->escalatedTickets[(int) $escalation['ticket_id']] = (string) ($escalation['reason'] ?? 'Escalated');
                }
            } catch (\Throwable $e) {
            }
        }
        if ($this->model->tableExists('sales_teams')) {
            $teams = $this->model->db()->table('sales_teams')->where('company_id', $companyId)->where('status', 'active')->get()->getResultArray();
            foreach ($teams as $team) {
                $this->teamNames[(int) $team['id']] = (string) $team['name'];
            }
        }
        if ($this->model->tableExists('sales_team_members') && $this->model->tableExists('sales_teams')) {
            $members = $this->model->db()->table('sales_team_members m')
                ->select('m.user_id, m.team_id, t.name')
                ->join('sales_teams t', 't.id = m.team_id', 'inner')
                ->where('m.company_id', $companyId)
                ->where('m.status', 'active')
                ->get()->getResultArray();
            foreach ($members as $member) {
                $uid = (int) $member['user_id'];
                if (!isset($this->memberTeam[$uid])) {
                    $this->memberTeam[$uid] = array('id' => (int) $member['team_id'], 'name' => (string) $member['name']);
                }
            }
        }
    }

    protected function viewerDesk(array $context): array
    {
        $userId = (int) ($context['user_id'] ?? 0);
        $teamIds = array();
        if ($userId > 0 && $this->model->tableExists('sales_team_members')) {
            $rows = $this->model->db()->table('sales_team_members')->select('team_id')->where('user_id', $userId)->where('status', 'active')->get()->getResultArray();
            foreach ($rows as $row) {
                $teamIds[] = (int) $row['team_id'];
            }
        }
        if ($userId > 0 && $this->model->tableExists('sales_teams')) {
            $managed = $this->model->db()->table('sales_teams')->select('id')->where('manager_user_id', $userId)->where('status', 'active')->get()->getResultArray();
            foreach ($managed as $row) {
                $teamIds[] = (int) $row['id'];
            }
        }
        $teamIds = array_values(array_unique(array_filter($teamIds)));
        return array(
            'user_id' => $userId,
            'team_ids' => $teamIds,
            'see_all_queues' => !empty($context['is_admin']) || $this->access->can($context, 'support.sla.manage'),
        );
    }

    protected function operationsBoard(array $context, int $companyId, array $tickets): array
    {
        if (!$this->teamNames && !$this->memberTeam) {
            $this->loadDeskIndex($companyId, array());
        }
        $open = array();
        $unassigned = 0;
        $customerReplied = 0;
        $atRisk = 0;
        $breached = 0;
        $pending = 0;
        $oldest = null;
        foreach ($tickets as $ticket) {
            $isOpen = !in_array((string) ($ticket['status_key'] ?? ''), array('resolved', 'closed'), true);
            if (!$isOpen) {
                continue;
            }
            $open[] = $ticket;
            if ((int) ($ticket['assigned_user_id'] ?? 0) <= 0) {
                $unassigned++;
            }
            if (!empty($ticket['customer_replied'])) {
                $customerReplied++;
            }
            $sla = (string) ($ticket['sla']['status'] ?? '');
            if ($sla === 'At risk') {
                $atRisk++;
            }
            if ($sla === 'Breached') {
                $breached++;
            }
            if ((string) ($ticket['status_key'] ?? '') === 'pending_customer') {
                $pending++;
            }
            if ($oldest === null || (int) ($ticket['age_seconds'] ?? 0) > (int) ($oldest['age_seconds'] ?? 0)) {
                $oldest = $ticket;
            }
        }
        return array(
            'counts' => array(
                'unassigned' => $unassigned,
                'customer_replied' => $customerReplied,
                'at_risk' => $atRisk,
                'breached' => $breached,
                'pending_customer' => $pending,
                'open' => count($open),
            ),
            'oldest' => $oldest ? array(
                'id' => (string) $oldest['id'],
                'subject' => (string) $oldest['subject'],
                'customer' => (string) $oldest['customer'],
                'agent' => (string) $oldest['agent'],
                'age' => (string) $oldest['age'],
                'status' => (string) $oldest['status'],
                'action' => (string) $oldest['action'],
            ) : null,
            'recent_escalations' => $this->recentEscalations($companyId),
            'workload' => $this->agentWorkload($tickets),
            'teams' => $this->supportTeams($companyId, $tickets),
            'analytics' => $this->supportAnalytics($companyId, $tickets),
        );
    }

    protected function recentEscalations(int $companyId): array
    {
        try {
            $rows = $this->model->db()->table('sales_support_escalations e')
                ->select('e.reason, e.created_at, e.ticket_id, t.ticket_ref, t.subject, t.assigned_user_id, t.created_at AS opened, t.status, t.contact_name, a.name AS account_name')
                ->join('sales_support_tickets t', 't.id = e.ticket_id', 'inner')
                ->join('sales_accounts a', 'a.id = t.account_id', 'left')
                ->where('t.company_id', $companyId)
                ->where('t.deleted_at', null)
                ->orderBy('e.id', 'DESC')
                ->limit(8)
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        foreach ($rows as $row) {
            $opened = strtotime((string) ($row['opened'] ?? '')) ?: time();
            $out[] = array(
                'id' => (string) ($row['ticket_ref'] ?? ''),
                'subject' => (string) ($row['subject'] ?? ''),
                'customer' => trim((string) ($row['account_name'] ?? '')) !== '' ? (string) $row['account_name'] : (string) ($row['contact_name'] ?? ''),
                'owner' => $this->personName((int) ($row['assigned_user_id'] ?? 0)),
                'age' => $this->ageLabel(time() - $opened),
                'status' => $this->statusLabel((string) ($row['status'] ?? '')),
                'reason' => (string) ($row['reason'] ?? ''),
                'at' => (string) ($row['created_at'] ?? ''),
            );
        }
        return $out;
    }

    protected function agentWorkload(array $tickets): array
    {
        $stats = array();
        foreach ($this->memberTeam as $userId => $team) {
            $stats[(int) $userId] = array(
                'user_id' => (int) $userId,
                'name' => $this->personName((int) $userId),
                'team' => (string) ($team['name'] ?? ''),
                'team_id' => (int) ($team['id'] ?? 0),
                'open' => 0,
                'at_risk' => 0,
                'breached' => 0,
                'resolved' => 0,
            );
        }
        foreach ($tickets as $ticket) {
            $userId = (int) ($ticket['assigned_user_id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }
            if (!isset($stats[$userId])) {
                $stats[$userId] = array(
                    'user_id' => $userId,
                    'name' => (string) ($ticket['agent'] ?? $this->personName($userId)),
                    'team' => (string) ($ticket['team'] ?? ''),
                    'team_id' => (int) ($ticket['team_id'] ?? 0),
                    'open' => 0,
                    'at_risk' => 0,
                    'breached' => 0,
                    'resolved' => 0,
                );
            }
            $open = !in_array((string) ($ticket['status_key'] ?? ''), array('resolved', 'closed'), true);
            if ($open) {
                $stats[$userId]['open']++;
                $sla = (string) ($ticket['sla']['status'] ?? '');
                if ($sla === 'At risk') {
                    $stats[$userId]['at_risk']++;
                }
                if ($sla === 'Breached') {
                    $stats[$userId]['breached']++;
                }
            } else {
                $stats[$userId]['resolved']++;
            }
        }
        $out = array_values($stats);
        usort($out, function ($a, $b) {
            if ((int) $a['open'] === (int) $b['open']) {
                return strcmp((string) $a['name'], (string) $b['name']);
            }
            return (int) $b['open'] <=> (int) $a['open'];
        });
        return $out;
    }

    protected function supportTeams(int $companyId, array $tickets): array
    {
        if (!$this->model->tableExists('sales_teams')) {
            return array();
        }
        $teams = $this->model->db()->table('sales_teams')->where('company_id', $companyId)->where('status', 'active')->orderBy('name', 'ASC')->get()->getResultArray();
        $membersByTeam = array();
        if ($this->model->tableExists('sales_team_members')) {
            $members = $this->model->db()->table('sales_team_members')->where('company_id', $companyId)->where('status', 'active')->get()->getResultArray();
            foreach ($members as $member) {
                $membersByTeam[(int) $member['team_id']][] = (int) $member['user_id'];
            }
        }
        $openByUser = array();
        foreach ($tickets as $ticket) {
            if (in_array((string) ($ticket['status_key'] ?? ''), array('resolved', 'closed'), true)) {
                continue;
            }
            $userId = (int) ($ticket['assigned_user_id'] ?? 0);
            if ($userId > 0) {
                $openByUser[$userId] = (int) ($openByUser[$userId] ?? 0) + 1;
            }
        }
        $out = array();
        foreach ($teams as $team) {
            $teamId = (int) $team['id'];
            $people = array();
            foreach (array_values(array_unique($membersByTeam[$teamId] ?? array())) as $userId) {
                $people[] = array(
                    'user_id' => $userId,
                    'name' => $this->personName($userId),
                    'open' => (int) ($openByUser[$userId] ?? 0),
                );
            }
            usort($people, function ($a, $b) {
                return strcmp((string) $a['name'], (string) $b['name']);
            });
            $out[] = array(
                'id' => $teamId,
                'name' => (string) $team['name'],
                'manager' => $this->personName((int) ($team['manager_user_id'] ?? 0)),
                'members' => $people,
            );
        }
        return $out;
    }

    protected function supportAnalytics(int $companyId, array $tickets): array
    {
        $open = 0;
        $resolved = 0;
        $months = array();
        $products = array();
        $categories = array();
        $priorities = array();
        $response = array();
        $resolution = array();
        $met = 0;
        $missed = 0;
        $byAgent = array();
        foreach ($tickets as $ticket) {
            $status = (string) ($ticket['status_key'] ?? '');
            $isClosed = in_array($status, array('resolved', 'closed'), true);
            if ($isClosed) {
                $resolved++;
            } else {
                $open++;
            }
            $month = substr((string) ($ticket['created'] ?? ''), 0, 7);
            if ($month !== '') {
                $months[$month] = (int) ($months[$month] ?? 0) + 1;
            }
            $product = trim((string) ($ticket['product'] ?? '')) ?: 'Not recorded';
            $category = trim((string) ($ticket['type'] ?? '')) ?: 'Not recorded';
            $priority = trim((string) ($ticket['priority'] ?? '')) ?: 'Not recorded';
            $products[$product] = (int) ($products[$product] ?? 0) + 1;
            $categories[$category] = (int) ($categories[$category] ?? 0) + 1;
            $priorities[$priority] = (int) ($priorities[$priority] ?? 0) + 1;
            $created = strtotime((string) ($ticket['created'] ?? ''));
            $firstAt = strtotime((string) ($ticket['first_response_at'] ?? ''));
            $resolvedAt = strtotime((string) ($ticket['resolved_at'] ?? ''));
            $userId = (int) ($ticket['assigned_user_id'] ?? 0);
            if ($userId > 0 && !isset($byAgent[$userId])) {
                $byAgent[$userId] = array(
                    'user_id' => $userId,
                    'name' => (string) ($ticket['agent'] ?? $this->personName($userId)),
                    'team' => (string) ($ticket['team'] ?? ''),
                    'open' => 0,
                    'resolved' => 0,
                    'response' => array(),
                    'csat' => array(),
                );
            }
            if ($userId > 0) {
                if ($isClosed) {
                    $byAgent[$userId]['resolved']++;
                } else {
                    $byAgent[$userId]['open']++;
                }
            }
            if ($created && $firstAt && $firstAt >= $created) {
                $mins = ($firstAt - $created) / 60;
                $response[] = $mins;
                if ($userId > 0) {
                    $byAgent[$userId]['response'][] = $mins;
                }
            }
            if ($created && $resolvedAt && $resolvedAt >= $created) {
                $resolution[] = ($resolvedAt - $created) / 60;
            }
            if ($isClosed) {
                $sla = (string) ($ticket['sla']['status'] ?? '');
                if ($sla === 'Met') {
                    $met++;
                } elseif ($sla === 'Breached') {
                    $missed++;
                }
            }
        }
        foreach ($this->memberTeam as $userId => $team) {
            if (isset($byAgent[$userId])) {
                continue;
            }
            $byAgent[$userId] = array(
                'user_id' => (int) $userId,
                'name' => $this->personName((int) $userId),
                'team' => (string) ($team['name'] ?? ''),
                'open' => 0,
                'resolved' => 0,
                'response' => array(),
                'csat' => array(),
            );
        }
        $csat = $this->supportCsat($companyId, $tickets, $byAgent);
        ksort($months);
        $monthRows = array();
        foreach ($months as $month => $count) {
            $monthRows[] = array('month' => $month, 'count' => $count);
        }
        $agents = array();
        foreach ($byAgent as $agent) {
            $agents[] = array(
                'user_id' => (int) $agent['user_id'],
                'name' => (string) $agent['name'],
                'team' => (string) $agent['team'],
                'open' => (int) $agent['open'],
                'resolved' => (int) $agent['resolved'],
                'avg_first_response' => $this->durationLabel($this->average($agent['response'])),
                'csat' => $agent['csat'] ? round($this->average($agent['csat']), 2) : null,
                'csat_count' => count($agent['csat']),
            );
        }
        usort($agents, function ($a, $b) {
            return strcmp((string) $a['name'], (string) $b['name']);
        });
        $rated = $met + $missed;
        return array(
            'volume' => count($tickets),
            'open' => $open,
            'resolved' => $resolved,
            'by_month' => $monthRows,
            'avg_first_response' => $this->durationLabel($this->average($response)),
            'first_response_samples' => count($response),
            'avg_resolution' => $this->durationLabel($this->average($resolution)),
            'resolution_samples' => count($resolution),
            'sla_met' => $met,
            'sla_breached' => $missed,
            'sla_compliance' => $rated > 0 ? round(($met / $rated) * 100, 1) : null,
            'by_product' => $this->countRows($products),
            'by_category' => $this->countRows($categories),
            'by_priority' => $this->countRows($priorities),
            'agents' => $agents,
            'csat' => $csat,
        );
    }

    protected function supportCsat(int $companyId, array $tickets, array &$byAgent): array
    {
        $empty = array('average' => null, 'count' => 0, 'note' => 'No support ratings recorded.');
        if (!$this->model->tableExists('sales_post_sale_feedback')) {
            return $empty;
        }
        $owners = array();
        foreach ($tickets as $ticket) {
            $owners[(string) $ticket['id']] = (int) ($ticket['assigned_user_id'] ?? 0);
        }
        try {
            $rows = $this->model->db()->table('sales_post_sale_feedback')->where('company_id', $companyId)->where('kind', 'support')->get()->getResultArray();
        } catch (\Throwable $e) {
            return $empty;
        }
        $scores = array();
        foreach ($rows as $row) {
            $parsed = json_decode((string) ($row['scores_json'] ?? ''), true);
            $overall = is_array($parsed) ? (int) ($parsed['overall'] ?? 0) : 0;
            if ($overall <= 0) {
                continue;
            }
            $scores[] = $overall;
            $ref = (string) ($row['ticket_ref'] ?? '');
            $owner = (int) ($owners[$ref] ?? 0);
            if ($owner > 0 && isset($byAgent[$owner])) {
                $byAgent[$owner]['csat'][] = $overall;
            }
        }
        if (!$scores) {
            return $empty;
        }
        return array(
            'average' => round($this->average($scores), 2),
            'count' => count($scores),
            'note' => 'Average overall score from support feedback already stored on the ticket.',
        );
    }

    protected function countRows(array $counts): array
    {
        $out = array();
        foreach ($counts as $name => $count) {
            $out[] = array('name' => (string) $name, 'count' => (int) $count);
        }
        usort($out, function ($a, $b) {
            return (int) $b['count'] <=> (int) $a['count'];
        });
        return $out;
    }

    protected function average(array $values): ?float
    {
        if (!$values) {
            return null;
        }
        return array_sum($values) / count($values);
    }

    protected function durationLabel(?float $minutes): ?string
    {
        if ($minutes === null) {
            return null;
        }
        $minutes = (int) round($minutes);
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        return intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'm';
    }

    protected function personName(int $userId): string
    {
        if ($userId <= 0) {
            return 'Unassigned';
        }
        $name = trim((string) $this->model->personLabel($userId));
        if ($name === '' || strcasecmp($name, 'Unmapped owner') === 0 || strcasecmp($name, 'Employee') === 0) {
            return 'Unmapped user (ID ' . $userId . ')';
        }
        return $name;
    }

    protected function ageLabel(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, 86400);
        $hours = intdiv($seconds % 86400, 3600);
        $mins = intdiv($seconds % 3600, 60);
        if ($days > 0) {
            return $days . 'd ' . $hours . 'h';
        }
        if ($hours > 0) {
            return $hours . 'h ' . $mins . 'm';
        }
        return $mins . 'm';
    }

    protected function requiredAction(string $status, int $agentId, string $sla, bool $customerReplied, bool $escalated): string
    {
        if (in_array($status, array('resolved', 'closed'), true)) {
            return 'None';
        }
        if ($agentId <= 0) {
            return 'Assign an owner';
        }
        if ($sla === 'Breached' || $escalated) {
            return 'Manager review';
        }
        if ($customerReplied) {
            return 'Reply to the customer';
        }
        if ($sla === 'At risk') {
            return 'Reply before the due time';
        }
        if ($status === 'pending_customer') {
            return 'Waiting on the customer';
        }
        return 'Work the ticket';
    }

    protected function teamIdForUser(int $userId): int
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_team_members')) {
            return 0;
        }
        $row = $this->model->db()->table('sales_team_members')->select('team_id')->where('user_id', $userId)->where('status', 'active')->orderBy('id', 'ASC')->get()->getRowArray();
        return (int) ($row['team_id'] ?? 0);
    }

    protected function backfillTicketTeams(): void
    {
        try {
            $rows = $this->model->db()->table('sales_support_tickets')
                ->select('id, assigned_user_id')
                ->where('assigned_user_id >', 0)
                ->where('team_id', null)
                ->where('deleted_at', null)
                ->limit(500)
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            return;
        }
        foreach ($rows as $row) {
            $teamId = $this->teamIdForUser((int) $row['assigned_user_id']);
            if ($teamId > 0) {
                $this->model->db()->table('sales_support_tickets')->where('id', (int) $row['id'])->update(array('team_id' => $teamId));
            }
        }
    }

    protected function grantSlaPermission(): void
    {
        if (!$this->model->db()->tableExists('sales_role_permissions')) {
            return;
        }
        foreach (array('sales_administrator', 'sales_head', 'sales_manager') as $role) {
            $exists = $this->model->db()->table('sales_role_permissions')
                ->where('company_id', 1)
                ->where('role_code', $role)
                ->where('permission_code', 'support.sla.manage')
                ->countAllResults();
            if ($exists) {
                continue;
            }
            $this->model->db()->table('sales_role_permissions')->insert(array(
                'company_id' => 1,
                'brand_id' => 1,
                'sales_type_id' => 0,
                'role_code' => $role,
                'permission_code' => 'support.sla.manage',
                'scope' => 'organisation',
                'is_allowed' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }
}
