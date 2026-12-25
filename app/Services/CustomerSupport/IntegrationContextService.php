<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\TicketIntegrationModel;
use App\Models\CustomerSupport\TicketModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Validates and stores module context on existing tickets.
 * Does not copy source-module master data.
 * PHP 7.4.33 compatible.
 */
class IntegrationContextService
{
    const CONTEXT_MAX_BYTES = 8192;

    /** @var TicketIntegrationModel */
    protected $model;

    /** @var TicketModel */
    protected $ticketModel;

    public function __construct()
    {
        $this->model = new TicketIntegrationModel();
        $this->ticketModel = new TicketModel();
    }

    public function isReady()
    {
        return $this->model->isReady();
    }

    /**
     * @param array $input
     * @return array
     */
    public function normalizeContext(array $input)
    {
        $module = IntegrationSourceRegistry::normalizeCode(
            isset($input['source_module']) ? $input['source_module'] : ''
        );

        $brandId = (int) BrandContext::current()->getBrandId();
        if (!IntegrationSourceRegistry::isValidSource($module, $brandId)) {
            throw new \InvalidArgumentException(
                'source_module is not a supported integration source for this workspace.'
            );
        }

        $recordType = $this->clip(isset($input['record_type']) ? $input['record_type'] : '', 80);
        $recordId = $this->clip(isset($input['record_id']) ? $input['record_id'] : '', 80);
        $recordReference = $this->clip(isset($input['record_reference']) ? $input['record_reference'] : '', 120);
        $deepLink = $this->sanitizeDeepLink(isset($input['deep_link']) ? $input['deep_link'] : '');
        $contextJson = $this->sanitizeContextJson(isset($input['context_json']) ? $input['context_json'] : (isset($input['context']) ? $input['context'] : null));

        return array(
            'source_module' => $module,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'record_reference' => $recordReference,
            'deep_link' => $deepLink,
            'context_json' => $contextJson
        );
    }

    /**
     * @param int $ticketPk
     * @param array $input
     * @param array $actor
     * @return array
     */
    public function attachToTicket($ticketPk, array $input, array $actor = array())
    {
        if (!$this->isReady()) {
            throw new \RuntimeException('Ticket integration tables are not installed.');
        }

        $ticketPk = (int) $ticketPk;
        if ($ticketPk <= 0) {
            throw new \InvalidArgumentException('A valid ticket is required for integration context.');
        }

        $normalized = $this->normalizeContext($input);
        $existing = $this->model->listForTicket($ticketPk);
        foreach ($existing as $row) {
            $sameModule = CustomerSupportIntegrationModules::normalize(isset($row['source_module']) ? $row['source_module'] : '') === $normalized['source_module'];
            $sameType = (string) (isset($row['record_type']) ? $row['record_type'] : '') === $normalized['record_type'];
            $sameId = (string) (isset($row['record_id']) ? $row['record_id'] : '') === $normalized['record_id'];
            if ($sameModule && $sameType && $sameId) {
                $normalized['id'] = isset($row['id']) ? (int) $row['id'] : 0;
                $normalized['is_primary'] = !empty($row['is_primary']) ? 1 : 0;
                return $normalized;
            }
        }
        $isPrimary = empty($existing) ? 1 : 0;

        $id = $this->model->insertContext(array(
            'support_brand_id' => BrandContext::current()->getBrandId(),
            'ticket_id' => $ticketPk,
            'source_module' => $normalized['source_module'],
            'record_type' => $normalized['record_type'] !== '' ? $normalized['record_type'] : null,
            'record_id' => $normalized['record_id'] !== '' ? $normalized['record_id'] : null,
            'record_reference' => $normalized['record_reference'] !== '' ? $normalized['record_reference'] : null,
            'deep_link' => $normalized['deep_link'] !== '' ? $normalized['deep_link'] : null,
            'context_json' => $normalized['context_json'],
            'is_primary' => $isPrimary,
            'created_by_factor_user_id' => isset($actor['factor_user_id']) ? (string) $actor['factor_user_id'] : null,
            'created_by_client_id' => !empty($actor['client_id']) ? (int) $actor['client_id'] : null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ));

        $normalized['id'] = $id;
        $normalized['is_primary'] = $isPrimary;
        return $normalized;
    }

    public function listForTicket($ticketPk)
    {
        return $this->model->listForTicket($ticketPk);
    }

    public function getPrimaryForTicket($ticketPk)
    {
        return $this->model->getPrimaryForTicket($ticketPk);
    }

    public function mapForTickets(array $tickets)
    {
        $ids = array();
        foreach ($tickets as $ticket) {
            if (!empty($ticket['internal_id'])) {
                $ids[] = (int) $ticket['internal_id'];
            } elseif (!empty($ticket['ticket_pk'])) {
                $ids[] = (int) $ticket['ticket_pk'];
            }
        }

        $rows = $this->model->listForTickets($ids);
        $map = array();
        foreach ($rows as $row) {
            $ticketId = (int) $row['ticket_id'];
            if (!isset($map[$ticketId]) || !empty($row['is_primary'])) {
                $map[$ticketId] = $row;
            }
        }

        return $map;
    }

    public function ticketHasModule($ticketPk, $moduleCode)
    {
        $moduleCode = CustomerSupportIntegrationModules::normalize($moduleCode);
        foreach ($this->model->listForTicket($ticketPk) as $row) {
            if (CustomerSupportIntegrationModules::normalize(isset($row['source_module']) ? $row['source_module'] : '') === $moduleCode) {
                return true;
            }
        }

        return false;
    }

    /**
     * Central admin mapping. A posted product id cannot replace it.
     *
     * @param int|string $requestedProductId
     * @param string $sourceModule
     * @param string $recordType
     * @return array
     */
    public function resolveMappedProduct($requestedProductId, $sourceModule, $recordType = '', $clientId = 0)
    {
        return (new IntegrationProductResolver())->resolve(
            (int) BrandContext::current()->getBrandId(),
            $sourceModule,
            $recordType,
            $requestedProductId,
            (int) $clientId
        );
    }

    /**
     * @param int|string $requestedProductId
     * @param string $sourceModule
     * @param string $recordType
     * @return int
     */
    public function resolveProductId($requestedProductId, $sourceModule, $recordType = '')
    {
        $mapped = $this->resolveMappedProduct($requestedProductId, $sourceModule, $recordType);
        if (empty($mapped['ok'])) {
            return 0;
        }

        return (int) $mapped['product_id'];
    }

    /**
     * Canonical cross-module customer resolution.
     * External field is factor_user_id. customer_factor_user_id is a legacy alias.
     *
     * @param array $input
     * @param array $actor
     * @return array
     */
    public function resolveCustomer(array $input, array $actor = array(), array $verifiedCompany = array())
    {
        unset($input['module_asserted_identity']);
        unset($input['hrms_verified_onboarding']);
        unset($input['hrms_verified_company_name']);
        unset($input['hrms_verified_factor_brand_id']);
        unset($input['hrms_verified_source_module']);
        if (isset($actor['actor_type']) && $actor['actor_type'] === 'MODULE') {
            $input['module_asserted_identity'] = 1;
        }
        return (new IntegrationCustomerResolver())->resolve($input, $verifiedCompany);
    }

    /**
     * @param array $input
     * @param array $actor
     * @return int
     */
    public function resolveCustomerId(array $input, array $actor = array())
    {
        $resolved = $this->resolveCustomer($input, $actor);
        return !empty($resolved['ok']) ? (int) $resolved['customer_id'] : 0;
    }

    public function sanitizeDeepLink($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $lower = strtolower($value);
        if (strpos($lower, 'javascript:') === 0
            || strpos($lower, 'data:') === 0
            || strpos($lower, 'vbscript:') === 0
        ) {
            throw new \InvalidArgumentException('deep_link is not allowed.');
        }

        if (isset($value[0]) && $value[0] === '/') {
            if (strpos($value, '//') === 0) {
                throw new \InvalidArgumentException('deep_link is not allowed.');
            }
            return $this->clip($value, 255);
        }

        $parts = parse_url($value);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            throw new \InvalidArgumentException('deep_link is not allowed.');
        }

        $scheme = strtolower((string) $parts['scheme']);
        if ($scheme !== 'http' && $scheme !== 'https') {
            throw new \InvalidArgumentException('deep_link is not allowed.');
        }

        $allowedHosts = array();
        if (isset($_SERVER['HTTP_HOST'])) {
            $allowedHosts[] = strtolower((string) $_SERVER['HTTP_HOST']);
        }
        $appHost = parse_url((string) site_url('/'), PHP_URL_HOST);
        if (is_string($appHost) && $appHost !== '') {
            $allowedHosts[] = strtolower($appHost);
        }

        $host = strtolower((string) $parts['host']);
        if (!in_array($host, $allowedHosts, true)) {
            throw new \InvalidArgumentException('deep_link origin is not allowlisted.');
        }

        return $this->clip($value, 255);
    }

    public function sanitizeContextJson($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return null;
            }
            $decoded = json_decode($trimmed, true);
            if (!is_array($decoded)) {
                throw new \InvalidArgumentException('context_json must be valid JSON.');
            }
        } elseif (is_array($value)) {
            $decoded = $value;
        } else {
            throw new \InvalidArgumentException('context_json must be valid JSON.');
        }

        $decoded = $this->stripSensitiveKeys($decoded);
        $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new \InvalidArgumentException('context_json could not be encoded.');
        }

        if (strlen($encoded) > self::CONTEXT_MAX_BYTES) {
            throw new \InvalidArgumentException('context_json exceeds the 8KB limit.');
        }

        return $encoded;
    }

    public function decodeContext($json)
    {
        if ($json === null || $json === '') {
            return array();
        }

        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : array();
    }

    public function canAccessModuleSafe(array $auth, $moduleCode)
    {
        return (new IntegrationAuthService())->canAccessModule($auth, $moduleCode);
    }

    protected function stripSensitiveKeys($value)
    {
        $blocked = array(
            'password', 'passwd', 'secret', 'token', 'verification_intent', 'access_token', 'refresh_token',
            'api_key', 'apikey', 'authorization', 'smtp', 'session', 'session_id',
            'credit_card', 'card_number', 'cvv', 'bank_account', 'iban'
        );

        if (!is_array($value)) {
            return $value;
        }

        $clean = array();
        foreach ($value as $key => $item) {
            $keyName = strtolower(trim((string) $key));
            $blockedKey = false;
            foreach ($blocked as $needle) {
                if ($keyName === $needle || strpos($keyName, $needle) !== false) {
                    $blockedKey = true;
                    break;
                }
            }

            if ($blockedKey) {
                continue;
            }

            $clean[$key] = is_array($item) ? $this->stripSensitiveKeys($item) : $item;
        }

        return $clean;
    }

    protected function clip($value, $max)
    {
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $max);
        }

        return substr($value, 0, (int) $max);
    }
}
