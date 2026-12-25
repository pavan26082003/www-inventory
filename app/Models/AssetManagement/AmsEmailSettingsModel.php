<?php

namespace App\Models\AssetManagement;

/**
 * Per-brand AMS SMTP settings (RFQ / PO emails), editable in Settings.
 */
class AmsEmailSettingsModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_email_settings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = array();

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    protected function resolveFactorBrandId($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        try {
            $map = (new AssetManagementTenantFactorMapModel())->findByLocalCompany($brandId, $brandId, 0);
            return strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function findSettingsRow($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        if ($this->db->fieldExists('brand_id', $this->table)) {
            $factorBrand = $this->resolveFactorBrandId($brandId);
            if ($factorBrand !== '') {
                $row = $this->db->table($this->table)->where('brand_id', $factorBrand)->get(1)->getRowArray();
                if (is_array($row)) {
                    return $row;
                }
            }
            $row = $this->db->table($this->table)->where('brand_id', $brandId)->get(1)->getRowArray();
            return is_array($row) ? $row : null;
        }
        if ($this->db->fieldExists('factor_brand_id', $this->table)) {
            $factorBrand = $this->resolveFactorBrandId($brandId);
            if ($factorBrand === '') {
                return null;
            }
            $row = $this->db->table($this->table)->where('factor_brand_id', $factorBrand)->get(1)->getRowArray();
            return is_array($row) ? $row : null;
        }
        return null;
    }

    public function getForBrand($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }

        $row = $this->findSettingsRow($brandId);

        $defaults = $this->defaultsFromConfig();
        if (!$row) {
            return array(
                'brand_id' => $brandId,
                'from_name' => $defaults['from_name'],
                'from_email' => $defaults['from_email'],
                'smtp_host' => $defaults['smtp_host'],
                'smtp_port' => $defaults['smtp_port'],
                'smtp_crypto' => $defaults['smtp_crypto'],
                'smtp_user' => $defaults['smtp_user'],
                'smtp_pass_set' => $defaults['smtp_pass'] !== '',
                'public_base_url' => $defaults['public_base_url'],
                'has_saved_row' => false,
            );
        }

        return array(
            'brand_id' => $brandId,
            'from_name' => (string) ($row['from_name'] ?: $defaults['from_name']),
            'from_email' => (string) ($row['from_email'] ?: $defaults['from_email']),
            'smtp_host' => (string) ($row['smtp_host'] ?: $defaults['smtp_host']),
            'smtp_port' => (int) ($row['smtp_port'] ?: $defaults['smtp_port']),
            'smtp_crypto' => (string) (($row['smtp_crypto'] !== null && $row['smtp_crypto'] !== '') ? $row['smtp_crypto'] : $defaults['smtp_crypto']),
            'smtp_user' => (string) ($row['smtp_user'] ?: $defaults['smtp_user']),
            'smtp_pass_set' => trim((string) ($row['smtp_pass'] ?? '')) !== '' || $defaults['smtp_pass'] !== '',
            'public_base_url' => (string) (($row['public_base_url'] ?? '') !== '' ? $row['public_base_url'] : $defaults['public_base_url']),
            'has_saved_row' => true,
        );
    }

    /**
     * Resolved SMTP used for sending (DB overrides config file defaults).
     */
    public function resolveSmtp($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        $defaults = $this->defaultsFromConfig();
        $row = $this->findSettingsRow($brandId);

        $fromEmail = trim((string) (($row['from_email'] ?? '') !== '' ? $row['from_email'] : $defaults['from_email']));
        $smtpUser = trim((string) (($row['smtp_user'] ?? '') !== '' ? $row['smtp_user'] : $defaults['smtp_user']));
        if ($fromEmail === '' && $smtpUser !== '') {
            $fromEmail = $smtpUser;
        }
        if ($smtpUser === '' && $fromEmail !== '') {
            $smtpUser = $fromEmail;
        }
        // Keep sender aligned with SMTP username (Gmail requirement).
        if ($fromEmail !== '' && $smtpUser !== '' && strcasecmp($fromEmail, $smtpUser) !== 0) {
            $smtpUser = $fromEmail;
        }

        $pass = '';
        if ($row && trim((string) ($row['smtp_pass'] ?? '')) !== '') {
            $pass = preg_replace('/\s+/', '', trim((string) $row['smtp_pass']));
        } else {
            $pass = $defaults['smtp_pass'];
        }

        return array(
            'fromEmail' => $fromEmail,
            'fromName' => trim((string) (($row['from_name'] ?? '') !== '' ? $row['from_name'] : $defaults['from_name'])) ?: 'Asset Management',
            'SMTPHost' => trim((string) (($row['smtp_host'] ?? '') !== '' ? $row['smtp_host'] : $defaults['smtp_host'])),
            'SMTPUser' => $smtpUser,
            'SMTPPass' => $pass,
            'SMTPPort' => (int) (($row['smtp_port'] ?? 0) > 0 ? $row['smtp_port'] : $defaults['smtp_port']),
            'SMTPCrypto' => (string) (isset($row['smtp_crypto']) ? $row['smtp_crypto'] : $defaults['smtp_crypto']),
            'SMTPTimeout' => 20,
            'SMTPKeepAlive' => false,
            'SMTPOptions' => $defaults['SMTPOptions'],
        );
    }

    public function saveForBrand($brandId, array $admin, array $input)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Brand is required.');
        }

        $fromName = trim((string) ($input['from_name'] ?? ''));
        $fromEmail = trim((string) ($input['from_email'] ?? ''));
        $smtpHost = trim((string) ($input['smtp_host'] ?? ''));
        $smtpPort = (int) ($input['smtp_port'] ?? 587);
        $smtpCrypto = strtolower(trim((string) ($input['smtp_crypto'] ?? 'tls')));
        $smtpUser = trim((string) ($input['smtp_user'] ?? ''));
        $smtpPass = preg_replace('/\s+/', '', trim((string) ($input['smtp_pass'] ?? '')));
        $publicBaseUrl = $this->normalizePublicBaseUrl($input['public_base_url'] ?? '');

        if ($fromEmail === '' && $smtpUser !== '') {
            $fromEmail = $smtpUser;
        }
        if ($smtpUser === '' && $fromEmail !== '') {
            $smtpUser = $fromEmail;
        }
        if ($fromEmail !== '' && $smtpUser !== '' && strcasecmp($fromEmail, $smtpUser) !== 0) {
            $smtpUser = $fromEmail;
        }

        if ($fromEmail !== '' && !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Sender email is invalid.');
        }
        if ($smtpUser !== '' && !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('SMTP username must be a valid email.');
        }
        if ($smtpPort <= 0) {
            $smtpPort = 587;
        }
        if (!in_array($smtpCrypto, array('tls', 'ssl', ''), true)) {
            $smtpCrypto = 'tls';
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->findSettingsRow($brandId);
        $factorBrand = $this->resolveFactorBrandId($brandId);

        $data = array(
            'from_name' => $fromName !== '' ? $fromName : 'Asset Management',
            'from_email' => $fromEmail,
            'smtp_host' => $smtpHost !== '' ? $smtpHost : 'smtp.gmail.com',
            'smtp_port' => $smtpPort,
            'smtp_crypto' => $smtpCrypto,
            'smtp_user' => $smtpUser,
            'public_base_url' => $publicBaseUrl !== '' ? $publicBaseUrl : null,
            'updated_by_user_id' => $this->actorId($admin),
            'updated_at' => $now,
        );
        if ($this->db->fieldExists('factor_brand_id', $this->table) && $factorBrand !== '') {
            $data['factor_brand_id'] = $factorBrand;
        }

        if ($smtpPass !== '') {
            $data['smtp_pass'] = $smtpPass;
        } elseif (!$existing) {
            // First save with blank password: keep config default password if any.
            $defaults = $this->defaultsFromConfig();
            if ($defaults['smtp_pass'] !== '') {
                $data['smtp_pass'] = $defaults['smtp_pass'];
            }
        }

        if ($existing) {
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update($data);
        } else {
            if ($this->db->fieldExists('brand_id', $this->table)) {
                $data['brand_id'] = $brandId;
            }
            $data['created_at'] = $now;
            if (!isset($data['smtp_pass'])) {
                $data['smtp_pass'] = '';
            }
            $this->db->table($this->table)->insert($data);
        }

        return $this->getForBrand($brandId);
    }

    public function sendTest($brandId, array $admin, $toEmail, array $overrides = array())
    {
        $toEmail = trim((string) $toEmail);
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid test recipient email.');
        }

        // Persist overrides first (except blank password keeps existing).
        if (!empty($overrides)) {
            $this->saveForBrand($brandId, $admin, $overrides);
        }

        $mailer = new AmsMailService();
        $result = $mailer->send(
            $toEmail,
            'AMS SMTP test',
            '<p>If you received this message, Asset Management email settings are working.</p>',
            'If you received this message, Asset Management email settings are working.',
            (int) $brandId
        );
        if (empty($result['success'])) {
            throw new \RuntimeException((string) ($result['message'] ?? 'Test email failed.'));
        }
        return $result;
    }

    protected function defaultsFromConfig()
    {
        $fromName = 'Asset Management';
        $fromEmail = '';
        $host = 'smtp.gmail.com';
        $user = '';
        $pass = '';
        $port = 587;
        $crypto = 'tls';
        $opts = array(
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ),
        );

        $publicBaseUrl = '';
        try {
            $cfg = config('AssetManagementEmail');
            if ($cfg) {
                $fromName = trim((string) ($cfg->fromName ?? $fromName)) ?: $fromName;
                $fromEmail = trim((string) ($cfg->fromEmail ?? ''));
                $host = trim((string) ($cfg->SMTPHost ?? $host)) ?: $host;
                $user = trim((string) ($cfg->SMTPUser ?? ''));
                $pass = preg_replace('/\s+/', '', trim((string) ($cfg->SMTPPass ?? '')));
                $port = (int) ($cfg->SMTPPort ?? $port) ?: $port;
                $crypto = (string) ($cfg->SMTPCrypto ?? $crypto);
                $publicBaseUrl = trim((string) ($cfg->publicBaseUrl ?? ''));
                if (!empty($cfg->SMTPOptions) && is_array($cfg->SMTPOptions)) {
                    $opts = $cfg->SMTPOptions;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        if ($fromEmail === '') {
            $fromEmail = $user;
        }
        if ($user === '') {
            $user = $fromEmail;
        }

        return array(
            'from_name' => $fromName,
            'from_email' => $fromEmail,
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_crypto' => $crypto,
            'smtp_user' => $user,
            'smtp_pass' => $pass,
            'public_base_url' => $this->normalizePublicBaseUrl($publicBaseUrl),
            'SMTPOptions' => $opts,
        );
    }

    protected function normalizePublicBaseUrl($url)
    {
        $url = rtrim(trim((string) $url), '/');
        return $url;
    }
}
