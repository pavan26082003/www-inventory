<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerHelpLinkModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Issues and opens opaque customer help links.
 * Does not read Sales, Finance, or HRMS databases.
 * PHP 7.4.33 compatible.
 */
class CustomerHelpLinkService
{
    const PURPOSE = 'POST_SALE_HELP';
    const SESSION_KEY = 'cs_help_session';
    const SESSION_MINUTES = 45;

    /** @var CustomerHelpLinkModel */
    protected $model;

    public function __construct()
    {
        $this->model = new CustomerHelpLinkModel();
    }

    public function hashToken($token)
    {
        return hash('sha256', (string) $token);
    }

    public function newToken()
    {
        return bin2hex(random_bytes(32));
    }

    public function expiryDays()
    {
        $days = (int) (new SettingsService())->get('customer_help', 'link_expiry_days', 90);
        if ($days < 1) {
            $days = 1;
        }
        if ($days > 90) {
            $days = 90;
        }
        return $days;
    }

    /**
     * @param array $auth
     * @param array $input
     * @return array
     */
    public function issue(array $auth, array $input)
    {
        if (!$this->model->isReady()) {
            return $this->fail('HELP_UNAVAILABLE', 'Customer help links are not installed.', 503);
        }
        $module = CustomerSupportIntegrationModules::normalize(isset($input['source_module']) ? $input['source_module'] : '');
        $recordType = strtoupper(trim((string) (isset($input['record_type']) ? $input['record_type'] : '')));
        if ($module !== 'SALES' || $recordType !== 'SALESORDER') {
            return $this->fail('UNSUPPORTED_SOURCE', 'This help link source is not available.', 422);
        }
        $caller = CustomerSupportIntegrationModules::normalize(isset($auth['module_code']) ? $auth['module_code'] : '');
        if ($caller !== '' && $caller !== $module) {
            return $this->fail('FORBIDDEN', 'This credential cannot issue a help link for that module.', 403);
        }
        $recordId = trim((string) (isset($input['record_id']) ? $input['record_id'] : ''));
        $reference = trim((string) (isset($input['record_reference']) ? $input['record_reference'] : ''));
        if ($recordId === '' || $reference === '') {
            return $this->fail('VALIDATION_ERROR', 'The source record is incomplete.', 422);
        }
        $brandId = (int) BrandContext::current()->getBrandId();
        $mapped = (new IntegrationProductResolver())->resolve($brandId, $module, 'SalesOrder', 0);
        if (empty($mapped['ok'])) {
            return $this->fail('PRODUCT_MAPPING_REQUIRED', isset($mapped['message']) ? $mapped['message'] : 'This module is not mapped to a product.', 422);
        }
        $identity = $this->customerFromSnapshot($input);
        if (empty($identity['ok'])) {
            return $this->fail('CUSTOMER_UNAVAILABLE', 'This help link is unavailable or has expired.', 422);
        }
        $userId = (int) (isset($input['factor_user_id']) ? $input['factor_user_id'] : 0);
        $email = strtolower(trim((string) (isset($input['customer_email']) ? $input['customer_email'] : '')));
        $scope = array(
            'support_brand_id' => $brandId,
            'source_module' => $module,
            'record_type' => 'SalesOrder',
            'record_id' => $recordId,
            'purpose' => self::PURPOSE,
            'factor_user_id' => $userId,
            'customer_email' => $email
        );
        foreach ($this->model->findActiveForRecipient($scope) as $prior) {
            $this->model->markStatus((int) $prior['id'], 'REVOKED');
            $this->model->recordEvent((int) $prior['id'], 'REVOKED', '', '', array('reason' => 'replaced'));
        }
        $plain = $this->newToken();
        $hash = $this->hashToken($plain);
        $linkId = $this->model->insertLink(array(
            'support_brand_id' => $brandId,
            'token_hash' => $hash,
            'source_module' => $module,
            'record_type' => 'SalesOrder',
            'record_id' => $recordId,
            'record_reference' => $reference,
            'deep_link' => $this->safeDeepLink(isset($input['deep_link']) ? $input['deep_link'] : ''),
            'factor_brand_id' => (int) $input['factor_brand_id'],
            'factor_user_id' => $userId > 0 ? $userId : null,
            'customer_email' => $email !== '' ? $email : null,
            'purpose' => self::PURPOSE,
            'status' => 'ACTIVE',
            'expires_at' => date('Y-m-d H:i:s', time() + ($this->expiryDays() * 86400)),
            'created_by_type' => isset($auth['actor_type']) ? (string) $auth['actor_type'] : 'MODULE',
            'created_by_id' => isset($auth['client_id']) ? (string) $auth['client_id'] : '',
            'created_at' => date('Y-m-d H:i:s')
        ));
        $this->model->recordEvent($linkId, 'ISSUED', '', '', array('record_id' => $recordId));
        return array(
            'ok' => true,
            'http' => 201,
            'data' => array(
                'help_link_id' => $linkId,
                'token' => $plain,
                'expires_at' => date('Y-m-d H:i:s', time() + ($this->expiryDays() * 86400)),
                'path' => '/customer-support/help/' . $plain
            )
        );
    }

    /**
     * @param string $token
     * @param string $ip
     * @return array
     */
    public function open($token, $ip)
    {
        $hash = $this->hashToken($token);
        $ipHash = $this->ipHash($ip);
        if ($this->limited($ipHash, 'TOKEN_DENIED', 600, 8, 0)) {
            return $this->unavailable();
        }
        $link = $this->model->findByHash($hash);
        if (!$link || !hash_equals((string) $link['token_hash'], $hash) || !$this->linkUsable($link)) {
            $this->model->recordEvent(isset($link['id']) ? (int) $link['id'] : 0, 'TOKEN_DENIED', $hash, $ipHash, array());
            return $this->unavailable();
        }
        $customer = $this->customerFromSnapshot($link);
        if (empty($customer['ok']) || (int) $customer['customer_id'] <= 0) {
            $this->model->recordEvent((int) $link['id'], 'TOKEN_DENIED', $hash, $ipHash, array('reason' => 'identity'));
            return $this->unavailable();
        }
        $this->model->touch((int) $link['id']);
        $this->model->recordEvent((int) $link['id'], 'OPENED', '', $ipHash, array());
        $session = array(
            'help_link_id' => (int) $link['id'],
            'support_brand_id' => (int) $link['support_brand_id'],
            'source_module' => (string) $link['source_module'],
            'record_type' => (string) $link['record_type'],
            'record_id' => (string) $link['record_id'],
            'customer_id' => (int) $customer['customer_id'],
            'customer_company_id' => (int) $customer['customer_company_id'],
            'last_seen' => time()
        );
        session()->set(self::SESSION_KEY, $session);
        return array('ok' => true, 'redirect' => site_url('customer-support/help'));
    }

    /**
     * @return array
     */
    public function session()
    {
        $session = session()->get(self::SESSION_KEY);
        if (!is_array($session) || empty($session['help_link_id'])) {
            return array();
        }
        if ((time() - (int) $session['last_seen']) > (self::SESSION_MINUTES * 60)) {
            session()->remove(self::SESSION_KEY);
            return array();
        }
        $session['last_seen'] = time();
        session()->set(self::SESSION_KEY, $session);
        return $session;
    }

    /**
     * @param string $query
     * @return array
     */
    public function faq($query)
    {
        if (!$this->session()) {
            return array();
        }
        $result = (new KnowledgeSearchService())->search($query, array(
            'scope' => 'public',
            'per_page' => 8,
            'log' => false
        ));
        $rows = array();
        foreach ((isset($result['rows']) && is_array($result['rows']) ? $result['rows'] : array()) as $row) {
            $rows[] = array(
                'title' => (string) (isset($row['title']) ? $row['title'] : ''),
                'summary' => (string) (isset($row['summary']) ? $row['summary'] : '')
            );
        }
        return $rows;
    }

    /**
     * @param string $category
     * @param string $subject
     * @param string $description
     * @param string $priority
     * @param string $submissionId
     * @param bool $skipAcknowledgement
     * @return array
     */
    public function createHelpTicket($category, $subject, $description, $priority, $submissionId, $skipAcknowledgement = false)
    {
        $session = $this->session();
        if (!$session) {
            return $this->unavailable();
        }
        $category = trim((string) $category);
        if (!in_array($category, array('Question', 'Complaint', 'Feedback'), true)) {
            return $this->fail('VALIDATION_ERROR', 'Choose a help request type.', 422);
        }
        $description = trim((string) $description);
        if ($description === '') {
            return $this->fail('VALIDATION_ERROR', 'Describe the request.', 422);
        }
        $link = $this->model->findById((int) $session['help_link_id']);
        if (!$this->linkUsable($link)) {
            session()->remove(self::SESSION_KEY);
            return $this->unavailable();
        }
        if ($this->limited('', 'TICKET_CREATED', 3600, 5, (int) $link['id'])) {
            return $this->fail('RATE_LIMITED', 'Please wait before sending another request.', 429);
        }
        $submissionKey = $category . ':' . trim((string) $submissionId);
        if ($submissionId !== '') {
            $existing = $this->model->findTicketEvent((int) $link['id'], $submissionKey);
            if ($existing && !empty($existing['ticket_number'])) {
                return array(
                    'ok' => true,
                    'replayed' => true,
                    'ticket_number' => (string) $existing['ticket_number'],
                    'status' => isset($existing['status']) ? (string) $existing['status'] : ''
                );
            }
        }
        $customer = $this->customerFromSnapshot($link);
        if (empty($customer['ok']) || (int) $customer['customer_id'] !== (int) $session['customer_id']) {
            return $this->unavailable();
        }
        $brandId = (int) $link['support_brand_id'];
        $product = (new IntegrationProductResolver())->resolve($brandId, $link['source_module'], $link['record_type'], 0);
        if (empty($product['ok'])) {
            return $this->fail('PRODUCT_MAPPING_REQUIRED', isset($product['message']) ? $product['message'] : 'Support is not configured.', 422);
        }
        if (!in_array($priority, array('Low', 'Medium', 'High', 'Critical'), true)) {
            $priority = (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium');
        }
        $subject = trim((string) $subject);
        if ($subject === '') {
            $subject = $category . ' ' . (string) $link['record_reference'];
        }
        $created = (new TicketService())->createTicket(array(
            'customer_id' => (int) $customer['customer_id'],
            'product_id' => (int) $product['product_id'],
            'subject' => $subject,
            'description' => $description,
            'priority' => $priority,
            'category' => $category,
            'source' => 'Portal',
            'created_by_id' => 'MODULE:' . $link['source_module'],
            'skip_email_acknowledgement' => $skipAcknowledgement ? true : false,
            'integration_context' => array(
                'source_module' => (string) $link['source_module'],
                'record_type' => (string) $link['record_type'],
                'record_id' => (string) $link['record_id'],
                'record_reference' => (string) $link['record_reference'],
                'deep_link' => (string) $link['deep_link']
            )
        ));
        if (empty($created['success'])) {
            return $this->fail('TICKET_FAILED', isset($created['message']) ? (string) $created['message'] : 'The request could not be saved.', 422);
        }
        $number = (string) $created['ticket_number'];
        $this->model->recordEvent((int) $link['id'], 'TICKET_CREATED', '', '', array(
            'submission_key' => $submissionKey,
            'ticket_number' => $number,
            'category' => $category,
            'status' => 'New'
        ));
        return array('ok' => true, 'ticket_number' => $number, 'status' => 'New', 'category' => $category);
    }

    /**
     * @param array $auth
     * @param string $module
     * @param string $recordType
     * @param string $recordId
     * @return array
     */
    public function revokeBySource(array $auth, $module, $recordType, $recordId)
    {
        $module = CustomerSupportIntegrationModules::normalize($module);
        $caller = CustomerSupportIntegrationModules::normalize(isset($auth['module_code']) ? $auth['module_code'] : '');
        if ($caller === '' || $caller !== $module) {
            return $this->fail('FORBIDDEN', 'This credential cannot revoke that module.', 403);
        }
        $recordType = $recordType === 'SalesOrder' || strtoupper($recordType) === 'SALESORDER' ? 'SalesOrder' : trim((string) $recordType);
        $count = $this->model->revokeForSource(
            (int) BrandContext::current()->getBrandId(),
            $module,
            $recordType,
            trim((string) $recordId)
        );
        return array('ok' => true, 'revoked' => $count);
    }

    /**
     * @param array $input
     * @return array
     */
    public function customerFromSnapshot(array $input)
    {
        $payload = array(
            'factor_brand_id' => isset($input['factor_brand_id']) ? (int) $input['factor_brand_id'] : 0,
            'factor_user_id' => isset($input['factor_user_id']) ? $input['factor_user_id'] : '',
            'customer_email' => isset($input['customer_email']) ? $input['customer_email'] : ''
        );
        $resolved = (new IntegrationCustomerResolver())->resolve($payload);
        if (empty($resolved['ok'])) {
            return array('ok' => false);
        }
        return array(
            'ok' => true,
            'customer_id' => (int) $resolved['customer_id'],
            'customer_company_id' => (int) (isset($resolved['customer_company_id']) ? $resolved['customer_company_id'] : 0)
        );
    }

    /**
     * @param array $link
     * @return bool
     */
    public function linkUsable($link)
    {
        if (!is_array($link) || empty($link['id'])) {
            return false;
        }
        if ((string) $link['status'] === 'REVOKED') {
            return false;
        }
        if ((string) $link['status'] !== 'ACTIVE') {
            return false;
        }
        if (!empty($link['expires_at']) && strtotime((string) $link['expires_at']) < time()) {
            $this->model->markStatus((int) $link['id'], 'EXPIRED');
            $this->model->recordEvent((int) $link['id'], 'EXPIRED', '', '', array());
            return false;
        }
        return true;
    }

    public function unavailable()
    {
        return array(
            'ok' => false,
            'http' => 404,
            'message' => 'This help link is unavailable or has expired.'
        );
    }

    protected function fail($code, $message, $http)
    {
        return array('ok' => false, 'http' => $http, 'code' => $code, 'message' => $message);
    }

    protected function safeDeepLink($value)
    {
        $value = trim((string) $value);
        if ($value === '' || !isset($value[0]) || $value[0] !== '/' || strpos($value, '//') === 0) {
            return '/sales/admin/page/orders';
        }
        return substr($value, 0, 255);
    }

    protected function ipHash($ip)
    {
        return hash('sha256', (string) $ip);
    }

    protected function limited($ipHash, $type, $seconds, $max, $linkId)
    {
        $since = date('Y-m-d H:i:s', time() - (int) $seconds);
        return $this->model->countEvents($ipHash, $type, $since, $linkId) >= (int) $max;
    }
}
