<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Additive calendar, quick text, and FAQ links.
 * Nothing in this service reads or writes ticket status, SLA, or assignment.
 * PHP 7.4 compatible.
 */
class SalesCalendarService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct(?SalesBaseModel $model = null)
    {
        $this->model = $model ?: new SalesBaseModel();
    }

    public function listEvents(array $context, string $from, string $to): array
    {
        $this->ensure();
        $companyId = $this->companyId($context);
        $start = $this->stamp($from, '00:00:00');
        $end = $this->stamp($to, '23:59:59');
        $rows = $this->model->db()->table('sales_calendar_events')
            ->where('company_id', $companyId)
            ->where('starts_at <', $end)
            ->where('ends_at >', $start)
            ->orderBy('starts_at', 'ASC')
            ->limit(400)
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if ($this->canSee($context, $row)) {
                $out[] = $this->dto($row);
            }
        }
        return $out;
    }

    public function forTicket(array $context, string $ticketRef): array
    {
        $ticketRef = trim($ticketRef);
        if ($ticketRef === '') {
            return array();
        }
        $this->ensure();
        $rows = $this->model->db()->table('sales_calendar_events')
            ->where('company_id', $this->companyId($context))
            ->where('ticket_ref', $ticketRef)
            ->orderBy('starts_at', 'ASC')
            ->limit(50)
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if ($this->canSee($context, $row)) {
                $out[] = $this->dto($row);
            }
        }
        return $out;
    }

    public function save(array $context, array $input, int $id = 0): array
    {
        $this->ensure();
        $companyId = $this->companyId($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $existing = array();
        if ($id > 0) {
            $existing = $this->requireRow($context, $id);
        }
        $subject = trim((string) ($input['subject'] ?? ''));
        if ($subject === '') {
            throw new \InvalidArgumentException('Subject is required.');
        }
        $allDay = !empty($input['all_day']) ? 1 : 0;
        $start = $this->combine((string) ($input['start_date'] ?? ''), (string) ($input['start_time'] ?? ''), $allDay === 1, false);
        $end = $this->combine((string) ($input['end_date'] ?? ''), (string) ($input['end_time'] ?? ''), $allDay === 1, true);
        if ($end <= $start) {
            throw new \InvalidArgumentException('The end must be after the start.');
        }
        $showAs = (string) ($input['show_as'] ?? 'busy');
        if (!in_array($showAs, array('busy', 'free'), true)) {
            $showAs = 'busy';
        }
        $type = trim((string) ($input['event_type'] ?? 'Meeting'));
        $allowed = array('Meeting', 'Call', 'Customer Callback', 'Service Visit', 'Follow-up', 'Other');
        if (!in_array($type, $allowed, true)) {
            $type = 'Other';
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'subject' => substr($subject, 0, 180),
            'description' => substr(trim((string) ($input['description'] ?? '')), 0, 4000),
            'event_type' => $type,
            'starts_at' => $start,
            'ends_at' => $end,
            'all_day' => $allDay,
            'location' => substr(trim((string) ($input['location'] ?? '')), 0, 180),
            'show_as' => $showAs,
            'is_private' => !empty($input['is_private']) ? 1 : 0,
            'assigned_user_id' => (int) ($input['assigned_user_id'] ?? $userId),
            'team_id' => (int) ($input['team_id'] ?? 0),
            'ticket_ref' => substr(trim((string) ($input['ticket_ref'] ?? '')), 0, 40),
            'account_id' => (int) ($input['account_id'] ?? 0),
            'contact_name' => substr(trim((string) ($input['contact_name'] ?? '')), 0, 150),
            'product_name' => substr(trim((string) ($input['product_name'] ?? '')), 0, 200),
            'order_no' => substr(trim((string) ($input['order_no'] ?? '')), 0, 40),
            'updated_at' => $now,
        );
        if ($existing) {
            $this->model->db()->table('sales_calendar_events')->where('id', $id)->update($row);
        } else {
            $row['company_id'] = $companyId;
            $row['status'] = 'scheduled';
            $row['created_by'] = $userId;
            $row['created_at'] = $now;
            $this->model->db()->table('sales_calendar_events')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        $saved = $this->model->db()->table('sales_calendar_events')->where('id', $id)->get()->getRowArray();
        return $this->dto($saved ?: $row);
    }

    public function setStatus(array $context, int $id, string $status): array
    {
        $this->ensure();
        $status = strtolower(trim($status));
        if (!in_array($status, array('scheduled', 'completed', 'cancelled'), true)) {
            throw new \InvalidArgumentException('Choose scheduled, completed, or cancelled.');
        }
        $this->requireRow($context, $id);
        $this->model->db()->table('sales_calendar_events')->where('id', $id)->update(array(
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $saved = $this->model->db()->table('sales_calendar_events')->where('id', $id)->get()->getRowArray();
        return $this->dto($saved);
    }

    public function quickTexts(array $context): array
    {
        $this->ensure();
        $rows = $this->model->db()->table('sales_support_quick_texts')
            ->where('company_id', $this->companyId($context))
            ->orderBy('title', 'ASC')
            ->limit(100)
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'body' => (string) $row['body'],
            );
        }
        return $out;
    }

    public function saveQuickText(array $context, array $input): array
    {
        $this->ensure();
        $title = trim((string) ($input['title'] ?? ''));
        $body = trim((string) ($input['body'] ?? ''));
        if ($title === '' || $body === '') {
            throw new \InvalidArgumentException('A title and the reply text are required.');
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_support_quick_texts')->insert(array(
            'company_id' => $this->companyId($context),
            'title' => substr($title, 0, 120),
            'body' => substr($body, 0, 4000),
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => $now,
        ));
        return array('id' => (int) $this->model->db()->insertID(), 'title' => $title, 'body' => $body);
    }

    public function knowledgeForTicket(array $context, int $ticketId): array
    {
        if ($ticketId <= 0 || !$this->model->tableExists('sales_support_faqs')) {
            return array();
        }
        $this->ensure();
        $links = $this->model->db()->table('sales_support_ticket_knowledge')
            ->where('company_id', $this->companyId($context))
            ->where('ticket_id', $ticketId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $out = array();
        foreach ($links as $link) {
            $faq = $this->model->db()->table('sales_support_faqs')->where('id', (int) $link['faq_id'])->get()->getRowArray();
            if (!$faq) {
                continue;
            }
            $out[] = array(
                'id' => (int) $link['id'],
                'faq_id' => (int) $faq['id'],
                'category' => (string) ($faq['category'] ?? ''),
                'question' => (string) ($faq['question'] ?? ''),
                'answer' => (string) ($faq['answer'] ?? ''),
                'published' => !empty($faq['published']),
            );
        }
        return $out;
    }

    public function linkKnowledge(array $context, int $ticketId, int $faqId): array
    {
        if ($ticketId <= 0 || $faqId <= 0) {
            throw new \InvalidArgumentException('Choose a ticket and an existing FAQ.');
        }
        $this->ensure();
        $companyId = $this->companyId($context);
        $faq = $this->model->db()->table('sales_support_faqs')->where('id', $faqId)->where('company_id', $companyId)->get()->getRowArray();
        if (!$faq) {
            throw new \InvalidArgumentException('That FAQ is not available.');
        }
        $exists = $this->model->db()->table('sales_support_ticket_knowledge')
            ->where('ticket_id', $ticketId)->where('faq_id', $faqId)->get()->getRowArray();
        if (!$exists) {
            $this->model->db()->table('sales_support_ticket_knowledge')->insert(array(
                'company_id' => $companyId,
                'ticket_id' => $ticketId,
                'faq_id' => $faqId,
                'created_by' => (int) ($context['user_id'] ?? 0),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        return $this->knowledgeForTicket($context, $ticketId);
    }

    public function unlinkKnowledge(array $context, int $linkId): void
    {
        $this->ensure();
        $this->model->db()->table('sales_support_ticket_knowledge')
            ->where('id', $linkId)
            ->where('company_id', $this->companyId($context))
            ->delete();
    }

    protected function requireRow(array $context, int $id): array
    {
        $row = $this->model->db()->table('sales_calendar_events')
            ->where('id', $id)
            ->where('company_id', $this->companyId($context))
            ->get()->getRowArray();
        if (!$row || !$this->canSee($context, $row)) {
            throw new \InvalidArgumentException('Event not found.');
        }
        return $row;
    }

    protected function canSee(array $context, array $row): bool
    {
        if (empty($row['is_private'])) {
            return true;
        }
        if (!empty($context['is_admin'])) {
            return true;
        }
        $userId = (int) ($context['user_id'] ?? 0);
        return $userId > 0 && ($userId === (int) $row['created_by'] || $userId === (int) $row['assigned_user_id']);
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'subject' => (string) ($row['subject'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'event_type' => (string) ($row['event_type'] ?? 'Meeting'),
            'starts_at' => (string) ($row['starts_at'] ?? ''),
            'ends_at' => (string) ($row['ends_at'] ?? ''),
            'all_day' => !empty($row['all_day']),
            'location' => (string) ($row['location'] ?? ''),
            'show_as' => (string) ($row['show_as'] ?? 'busy'),
            'is_private' => !empty($row['is_private']),
            'status' => (string) ($row['status'] ?? 'scheduled'),
            'assigned_user_id' => (int) ($row['assigned_user_id'] ?? 0),
            'team_id' => (int) ($row['team_id'] ?? 0),
            'ticket_ref' => (string) ($row['ticket_ref'] ?? ''),
            'account_id' => (int) ($row['account_id'] ?? 0),
            'contact_name' => (string) ($row['contact_name'] ?? ''),
            'product_name' => (string) ($row['product_name'] ?? ''),
            'order_no' => (string) ($row['order_no'] ?? ''),
        );
    }

    protected function companyId(array $context): int
    {
        return max(1, $this->model->companyId($context));
    }

    protected function stamp(string $value, string $clock): string
    {
        $value = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr($value, 0, 10) . ' ' . $clock;
        }
        return date('Y-m-d') . ' ' . $clock;
    }

    protected function combine(string $date, string $time, bool $allDay, bool $end): string
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($date))) {
            throw new \InvalidArgumentException('Choose a start and end date.');
        }
        if ($allDay) {
            return trim($date) . ($end ? ' 23:59:59' : ' 00:00:00');
        }
        if (!preg_match('/^\d{2}:\d{2}/', trim($time))) {
            throw new \InvalidArgumentException('Choose a start and end time.');
        }
        return trim($date) . ' ' . substr(trim($time), 0, 5) . ':00';
    }

    protected function ensure(): void
    {
        $db = $this->model->db();
        if (!$db->tableExists('sales_calendar_events')) {
            $db->query("CREATE TABLE sales_calendar_events (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                subject VARCHAR(180) NOT NULL,
                description TEXT NULL,
                event_type VARCHAR(40) NOT NULL DEFAULT 'Meeting',
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                all_day TINYINT(1) NOT NULL DEFAULT 0,
                location VARCHAR(180) NULL,
                show_as VARCHAR(10) NOT NULL DEFAULT 'busy',
                is_private TINYINT(1) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'scheduled',
                assigned_user_id INT UNSIGNED NOT NULL DEFAULT 0,
                team_id INT UNSIGNED NOT NULL DEFAULT 0,
                ticket_ref VARCHAR(40) NULL,
                account_id INT UNSIGNED NOT NULL DEFAULT 0,
                contact_name VARCHAR(150) NULL,
                product_name VARCHAR(200) NULL,
                order_no VARCHAR(40) NULL,
                created_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_cal_company_start (company_id, starts_at),
                KEY idx_cal_ticket (ticket_ref)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$db->tableExists('sales_support_quick_texts')) {
            $db->query("CREATE TABLE sales_support_quick_texts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                title VARCHAR(120) NOT NULL,
                body TEXT NOT NULL,
                created_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                PRIMARY KEY (id),
                KEY idx_qt_company (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$db->tableExists('sales_support_ticket_knowledge')) {
            $db->query("CREATE TABLE sales_support_ticket_knowledge (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                company_id INT UNSIGNED NOT NULL DEFAULT 1,
                ticket_id INT UNSIGNED NOT NULL,
                faq_id INT UNSIGNED NOT NULL,
                created_by INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_ticket_faq (ticket_id, faq_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }
}
