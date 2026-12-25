<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

class SalesEmailChannelService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesMailboxCredentialService */
    protected $secrets;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->secrets = new SalesMailboxCredentialService();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureEmailTemplatesSchema();
        } catch (\Throwable $e) {
        }
    }

    public function presets(): array
    {
        return array(
            'gmail' => array('smtp_host' => 'smtp.gmail.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'imap_host' => 'imap.gmail.com', 'imap_port' => 993, 'imap_encryption' => 'ssl'),
            'microsoft365' => array('smtp_host' => 'smtp.office365.com', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'imap_host' => 'outlook.office365.com', 'imap_port' => 993, 'imap_encryption' => 'ssl'),
            'custom' => array(),
        );
    }

    public function page(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        $mailboxes = $this->listMailboxes($context);
        $logs = new SalesEmailLogService();
        return array(
            'ready' => $this->model->tableExists('sales_email_mailboxes'),
            'credential_encryption_ready' => $this->secrets->isAvailable(),
            'imap_available' => function_exists('imap_open'),
            'presets' => $this->presets(),
            'mailboxes' => $mailboxes,
            'stats' => $logs->stats7d($context),
            'activity' => $logs->listRecent($context, $filters),
            'templates' => (new SalesEmailTemplateService())->list($context),
        );
    }

    public function listMailboxes(array $context): array
    {
        if (!$this->model->tableExists('sales_email_mailboxes')) {
            return array();
        }
        $b = $this->model->db()->table('sales_email_mailboxes');
        $this->model->applyTenant($b, $context);
        $b->orderBy('is_default', 'DESC')->orderBy('id', 'ASC');
        $out = array();
        foreach ($b->get()->getResultArray() as $row) {
            $out[] = $this->dto($row);
        }
        return $out;
    }

    public function defaultMailbox(array $context): ?array
    {
        foreach ($this->listMailboxes($context) as $row) {
            if (!empty($row['is_default']) && ($row['status'] ?? '') === 'Active') {
                return $row;
            }
        }
        $list = $this->listMailboxes($context);
        return $list ? $list[0] : null;
    }

    public function mailboxByBrand($brandId): ?array
    {
        if (!$this->model->tableExists('sales_email_mailboxes')) {
            return null;
        }
        $row = $this->model->db()->table('sales_email_mailboxes')
            ->where('brand_id', max(1, (int) $brandId))
            ->where('status', 'Active')
            ->where('outbound_enabled', 1)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();
        return $row ? $this->dto($row, true) : null;
    }

    public function saveMailbox(array $context, array $payload): array
    {
        $this->assertManage($context);
        if (!$this->model->tableExists('sales_email_mailboxes')) {
            throw new \RuntimeException('Email mailbox table is not installed.');
        }
        if (!$this->secrets->isAvailable()) {
            throw new \RuntimeException('Credential encryption unavailable. OpenSSL AES-256-GCM is required.');
        }
        $email = strtolower(trim((string) ($payload['email_address'] ?? '')));
        $display = trim((string) ($payload['display_name'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Support / sender email is required.');
        }
        if ($display === '') {
            throw new \InvalidArgumentException('Display name is required.');
        }
        $provider = strtolower(trim((string) ($payload['provider'] ?? 'gmail')));
        if (!in_array($provider, array('gmail', 'microsoft365', 'custom'), true)) {
            $provider = 'custom';
        }
        $preset = $this->presets()[$provider] ?? array();
        $id = (int) ($payload['id'] ?? 0);
        $existing = $id > 0 ? $this->row($context, $id) : null;
        $password = trim((string) ($payload['mail_password'] ?? ($payload['smtp_password'] ?? '')));
        $blob = $existing ? (string) ($existing['credential_blob'] ?? '') : '';
        if ($password !== '') {
            $blob = $this->secrets->encrypt($password);
        } elseif ($id <= 0) {
            throw new \InvalidArgumentException('App Password / mail password is required.');
        }
        $smtpHost = trim((string) ($payload['smtp_host'] ?? '')) ?: (string) ($preset['smtp_host'] ?? '');
        $row = array(
            'name' => trim((string) ($payload['name'] ?? '')) ?: $display,
            'display_name' => $display,
            'email_address' => $email,
            'provider' => $provider,
            'inbound_enabled' => empty($payload['inbound_enabled']) ? 0 : 1,
            'outbound_enabled' => array_key_exists('outbound_enabled', $payload) && empty($payload['outbound_enabled']) ? 0 : 1,
            'send_acknowledgement' => empty($payload['send_acknowledgement']) ? 0 : 1,
            'status' => 'Active',
            'smtp_host' => $smtpHost,
            'smtp_port' => (int) ($payload['smtp_port'] ?? ($preset['smtp_port'] ?? 587)) ?: 587,
            'smtp_encryption' => strtolower(trim((string) ($payload['smtp_encryption'] ?? ($preset['smtp_encryption'] ?? 'tls')))) ?: 'tls',
            'smtp_username' => trim((string) ($payload['smtp_username'] ?? '')) ?: $email,
            'imap_host' => trim((string) ($payload['imap_host'] ?? '')) ?: (string) ($preset['imap_host'] ?? ''),
            'imap_port' => (int) ($payload['imap_port'] ?? ($preset['imap_port'] ?? 993)) ?: 993,
            'imap_encryption' => strtolower(trim((string) ($payload['imap_encryption'] ?? ($preset['imap_encryption'] ?? 'ssl')))) ?: 'ssl',
            'imap_username' => trim((string) ($payload['imap_username'] ?? '')) ?: $email,
            'imap_folder' => trim((string) ($payload['imap_folder'] ?? '')) ?: 'INBOX',
            'credential_blob' => $blob,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $makeDefault = !empty($payload['is_default']) || $id <= 0;
        if ($makeDefault) {
            $clr = $this->model->db()->table('sales_email_mailboxes');
            $this->model->applyTenant($clr, $context);
            $clr->update(array('is_default' => 0));
            $row['is_default'] = 1;
        } elseif ($existing) {
            $row['is_default'] = (int) ($existing['is_default'] ?? 0);
        }
        if ($id > 0) {
            $b = $this->model->db()->table('sales_email_mailboxes');
            $this->model->applyTenant($b, $context);
            $b->where('id', $id)->update($row);
        } else {
            $row['company_id'] = $this->model->companyId($context);
            $row['brand_id'] = $this->model->brandId($context);
            $row['created_by'] = $this->model->userId($context);
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->model->db()->table('sales_email_mailboxes')->insert($row);
            $id = (int) $this->model->db()->insertID();
        }
        return $this->dto($this->row($context, $id) ?: $row);
    }

    public function setDefault(array $context, int $id): array
    {
        $this->assertManage($context);
        $row = $this->row($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Mailbox not found.');
        }
        $clr = $this->model->db()->table('sales_email_mailboxes');
        $this->model->applyTenant($clr, $context);
        $clr->update(array('is_default' => 0));
        $this->model->db()->table('sales_email_mailboxes')->where('id', $id)->update(array('is_default' => 1, 'status' => 'Active'));
        return $this->dto($this->row($context, $id));
    }

    public function setStatus(array $context, int $id, $active): array
    {
        $this->assertManage($context);
        $row = $this->row($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Mailbox not found.');
        }
        $this->model->db()->table('sales_email_mailboxes')->where('id', $id)->update(array(
            'status' => $active ? 'Active' : 'Paused',
        ));
        return $this->dto($this->row($context, $id));
    }

    public function testSmtp(array $context, int $id, $toEmail = ''): array
    {
        $this->assertManage($context);
        $row = $this->row($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Mailbox not found.');
        }
        $to = SalesEmailNormalizer::normalize($toEmail !== '' ? $toEmail : (string) ($context['email'] ?? $row['email_address']));
        if ($to === '') {
            $to = (string) $row['email_address'];
        }
        $mail = new SalesMailService();
        $html = '<p>This is a Sales SMTP test from ' . htmlspecialchars((string) $row['display_name'], ENT_QUOTES, 'UTF-8') . '.</p>';
        $result = $mail->sendViaMailbox($this->dto($row, true), $to, 'Sales SMTP test', $html, 'Sales SMTP test');
        $ok = !empty($result['success']);
        $this->model->db()->table('sales_email_mailboxes')->where('id', $id)->update(array(
            'last_tested_at' => date('Y-m-d H:i:s'),
            'last_test_status' => $ok ? 'Passed' : 'Failed',
            'last_test_message' => substr((string) ($result['message'] ?? ''), 0, 255),
        ));
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => 'mailbox',
            'entity_id' => $id,
            'kind' => 'smtp_test',
            'to_email' => $to,
            'subject' => 'Sales SMTP test',
            'body_html' => $html,
            'delivery_status' => $ok ? 'Sent' : 'Failed',
            'provider_message' => (string) ($result['message'] ?? ''),
            'from_email' => (string) $row['email_address'],
            'from_name' => (string) $row['display_name'],
        ));
        return array(
            'success' => $ok,
            'message' => $ok ? 'SMTP accepted the test message.' : (string) ($result['message'] ?? 'SMTP test failed.'),
            'mailbox' => $this->dto($this->row($context, $id)),
        );
    }

    public function smtpConfig(array $mailbox): array
    {
        $pass = $this->secrets->decrypt((string) ($mailbox['credential_blob'] ?? ''));
        $port = (int) ($mailbox['smtp_port'] ?? 587);
        $crypto = strtolower(trim((string) ($mailbox['smtp_encryption'] ?? 'tls')));
        return array(
            'protocol' => 'smtp',
            'SMTPHost' => (string) ($mailbox['smtp_host'] ?? ''),
            'SMTPUser' => (string) ($mailbox['smtp_username'] ?: $mailbox['email_address']),
            'SMTPPass' => preg_replace('/\s+/', '', $pass),
            'SMTPPort' => $port > 0 ? $port : 587,
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPCrypto' => $crypto === 'none' ? '' : $crypto,
            'SMTPAuth' => true,
            'mailType' => 'html',
            'charset' => 'UTF-8',
            'wordWrap' => true,
            'newline' => "\r\n",
            'CRLF' => "\r\n",
            'SMTPOptions' => array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ),
            ),
        );
    }

    public function identity(array $mailbox, array $fromOverride = array()): array
    {
        $from = (string) ($mailbox['email_address'] ?? '');
        $name = (string) (!empty($fromOverride['from_name']) ? $fromOverride['from_name'] : ($mailbox['display_name'] ?? 'Sales'));
        return array(
            'from_email' => $from,
            'from_name' => $name,
            'reply_to_email' => $from,
            'reply_to_name' => $name,
        );
    }

    protected function row(array $context, int $id): ?array
    {
        $b = $this->model->db()->table('sales_email_mailboxes')->where('id', $id);
        $this->model->applyTenant($b, $context);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    protected function dto(array $row, $withSecret = false): array
    {
        $out = array(
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'email_address' => (string) ($row['email_address'] ?? ''),
            'provider' => (string) ($row['provider'] ?? 'gmail'),
            'inbound_enabled' => !empty($row['inbound_enabled']),
            'outbound_enabled' => !empty($row['outbound_enabled']),
            'send_acknowledgement' => !empty($row['send_acknowledgement']),
            'is_default' => !empty($row['is_default']),
            'status' => (string) ($row['status'] ?? 'Active'),
            'smtp_host' => (string) ($row['smtp_host'] ?? ''),
            'smtp_port' => (int) ($row['smtp_port'] ?? 587),
            'smtp_encryption' => (string) ($row['smtp_encryption'] ?? 'tls'),
            'smtp_username' => (string) ($row['smtp_username'] ?? ''),
            'imap_host' => (string) ($row['imap_host'] ?? ''),
            'imap_port' => (int) ($row['imap_port'] ?? 993),
            'imap_encryption' => (string) ($row['imap_encryption'] ?? 'ssl'),
            'imap_username' => (string) ($row['imap_username'] ?? ''),
            'imap_folder' => (string) ($row['imap_folder'] ?? 'INBOX'),
            'credential_configured' => trim((string) ($row['credential_blob'] ?? '')) !== '',
            'last_tested_at' => (string) ($row['last_tested_at'] ?? ''),
            'last_test_status' => (string) ($row['last_test_status'] ?? ''),
            'last_test_message' => (string) ($row['last_test_message'] ?? ''),
        );
        if ($withSecret) {
            $out['credential_blob'] = (string) ($row['credential_blob'] ?? '');
        }
        return $out;
    }

    protected function assertView(array $context): void
    {
        if ($this->access->can($context, 'settings.manage') || $this->access->can($context, 'sales.*') || $this->access->can($context, 'quotations.view') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'settings.manage');
    }

    protected function assertManage(array $context): void
    {
        if ($this->access->can($context, 'settings.manage') || $this->access->can($context, 'sales.*') || !empty($context['is_admin'])) {
            return;
        }
        $this->access->assertCan($context, 'settings.manage');
    }
}
