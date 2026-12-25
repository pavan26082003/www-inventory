<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmBaseModel;
use App\Services\Sales\SalesAccessService;

class CrmMessageTemplateService
{
    /** @var CrmBaseModel */
    protected $model;

    /** @var SalesAccessService */
    protected $access;

    /** Allowed placeholders only — no arbitrary expression execution. */
    protected $allowedVars = array(
        'contact_name', 'company_name', 'owner_name', 'meeting_date', 'meeting_time', 'opportunity_name',
    );

    public function __construct()
    {
        $this->model = new class extends CrmBaseModel {
            protected $table = 'crm_message_templates';
        };
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        if (!$this->model->tableExists('crm_message_templates')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->model->db()->table('crm_message_templates');
        $this->model->applyTenant($b, $context);
        $b->where('deleted_at IS NULL', null, false);
        if (!empty($filters['channel'])) {
            $b->where('channel', $filters['channel']);
        }
        if (!empty($filters['category'])) {
            $b->where('category', $filters['category']);
        }
        if (!empty($filters['status'])) {
            $b->where('status', $filters['status']);
        }
        $b->orderBy('id', 'DESC')->limit(200);
        $rows = $b->get()->getResultArray();
        $items = array_map(array($this, 'dto'), $rows);
        return array('items' => $items, 'total' => count($items));
    }

    public function create(array $context, array $payload): array
    {
        $this->assertManage($context);
        if (!$this->model->tableExists('crm_message_templates')) {
            throw new \RuntimeException('Message templates table is not installed.');
        }
        $name = trim((string) ($payload['name'] ?? ''));
        $body = (string) ($payload['body'] ?? '');
        if ($name === '' || trim($body) === '') {
            throw new \InvalidArgumentException('name and body are required.');
        }
        $this->assertPlaceholders($body);
        $id = $this->model->insertRow($context, array(
            'template_no' => $this->nextNo($context),
            'name' => $name,
            'channel' => trim((string) ($payload['channel'] ?? 'manual')) ?: 'manual',
            'category' => trim((string) ($payload['category'] ?? 'General')) ?: 'General',
            'subject' => trim((string) ($payload['subject'] ?? '')) ?: null,
            'body' => $body,
            'variables_json' => json_encode($this->allowedVars),
            'status' => trim((string) ($payload['status'] ?? 'Active')) ?: 'Active',
            'created_by' => (int) ($context['user_id'] ?? 0) ?: null,
        ));
        return $this->get($context, $id);
    }

    public function update(array $context, int $id, array $payload): array
    {
        $this->assertManage($context);
        $row = $this->model->findById($context, $id);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('Template not found.');
        }
        $data = array();
        if (isset($payload['name'])) {
            $data['name'] = trim((string) $payload['name']);
        }
        if (isset($payload['body'])) {
            $this->assertPlaceholders((string) $payload['body']);
            $data['body'] = (string) $payload['body'];
        }
        if (isset($payload['subject'])) {
            $data['subject'] = trim((string) $payload['subject']);
        }
        if (isset($payload['channel'])) {
            $data['channel'] = trim((string) $payload['channel']);
        }
        if (isset($payload['category'])) {
            $data['category'] = trim((string) $payload['category']);
        }
        if (isset($payload['status'])) {
            $data['status'] = trim((string) $payload['status']);
        }
        if ($data) {
            $this->model->updateRow($context, $id, $data);
        }
        return $this->get($context, $id);
    }

    public function delete(array $context, int $id): array
    {
        $this->assertManage($context);
        $row = $this->model->findById($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Template not found.');
        }
        $this->model->updateRow($context, $id, array('deleted_at' => date('Y-m-d H:i:s'), 'status' => 'Inactive'));
        return array('deleted' => true, 'id' => $id);
    }

    public function get(array $context, int $id): array
    {
        $row = $this->model->findById($context, $id);
        if (!$row || !empty($row['deleted_at'])) {
            throw new \InvalidArgumentException('Template not found.');
        }
        return $this->dto($row);
    }

    /**
     * Render template with whitelist variables only.
     * Unknown placeholders are left as empty string (never execute code).
     */
    public function render(array $context, int $templateId, array $variables, array $conversation = array()): string
    {
        $tpl = $this->get($context, $templateId);
        $vars = array(
            'contact_name' => (string) ($variables['contact_name'] ?? $conversation['contact_name'] ?? ''),
            'company_name' => (string) ($variables['company_name'] ?? ''),
            'owner_name' => (string) ($variables['owner_name'] ?? $context['display_name'] ?? ''),
            'meeting_date' => (string) ($variables['meeting_date'] ?? ''),
            'meeting_time' => (string) ($variables['meeting_time'] ?? ''),
            'opportunity_name' => (string) ($variables['opportunity_name'] ?? ''),
        );
        $body = (string) $tpl['body'];
        foreach ($this->allowedVars as $key) {
            $body = str_replace('{{' . $key . '}}', $vars[$key], $body);
        }
        // Strip any remaining {{...}} that are not allowed
        $body = preg_replace('/\{\{[a-z0-9_\.]+\}\}/i', '', $body);
        return $body;
    }

    protected function assertPlaceholders(string $body): void
    {
        if (preg_match_all('/\{\{\s*([a-z0-9_\.]+)\s*\}\}/i', $body, $m)) {
            foreach ($m[1] as $name) {
                if (!in_array(strtolower($name), $this->allowedVars, true)) {
                    throw new \InvalidArgumentException('Unsupported template variable: {{' . $name . '}}');
                }
            }
        }
        if (preg_match('/\{\%|<%|<script/i', $body)) {
            throw new \InvalidArgumentException('Template body contains disallowed expressions.');
        }
    }

    protected function nextNo(array $context): string
    {
        $prefix = 'TPL-' . date('Y') . '-';
        $b = $this->model->db()->table('crm_message_templates');
        $this->model->applyTenant($b, $context);
        $b->like('template_no', $prefix, 'after')->orderBy('id', 'DESC')->limit(1);
        $last = $b->get()->getRowArray();
        $n = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last['template_no'], $m)) {
            $n = (int) $m[1] + 1;
        }
        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'template_no' => (string) ($row['template_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'channel' => (string) ($row['channel'] ?? 'manual'),
            'category' => (string) ($row['category'] ?? 'General'),
            'subject' => (string) ($row['subject'] ?? ''),
            'body' => (string) ($row['body'] ?? ''),
            'status' => (string) ($row['status'] ?? 'Active'),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function assertView(array $context): void
    {
        if (!$this->access->can($context, 'communications.view') && !$this->access->can($context, 'crm.view') && !$this->access->can($context, 'leads.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed', 403);
        }
    }

    protected function assertManage(array $context): void
    {
        if (!$this->access->can($context, 'communications.templates') && !$this->access->can($context, 'settings.manage') && empty($context['is_admin'])) {
            if (!$this->access->can($context, 'leads.view')) {
                throw new \RuntimeException('Not allowed: manage templates', 403);
            }
        }
    }
}
