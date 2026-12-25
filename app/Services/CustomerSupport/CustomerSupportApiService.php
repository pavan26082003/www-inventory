<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\ApiIdempotencyModel;
use App\Models\CustomerSupport\TicketIntegrationModel;
use Config\CustomerSupportIntegrationModules;
use Config\CustomerSupportProviderPolicy;

/**
 * Build 18 API orchestrator.
 *
 * Calls existing TicketService / lifecycle / assignment / SLA / notification
 * paths. Does not write operational ticket tables itself.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportApiService
{
    /** @var TicketService */
    protected $ticketService;

    /** @var IntegrationContextService */
    protected $contextService;

    /** @var TicketIntegrationModel */
    protected $integrationModel;

    /** @var ApiIdempotencyModel */
    protected $idempotency;

    public function __construct()
    {
        $this->ticketService = new TicketService();
        $this->contextService = new IntegrationContextService();
        $this->integrationModel = new TicketIntegrationModel();
        $this->idempotency = new ApiIdempotencyModel();
    }

    /**
     * @param array $auth Optional authenticated actor (MODULE clients get allowlisted products).
     * @return array
     */
    public function metadata(array $auth = array())
    {
        $options = $this->ticketService->getCreateOptions();
        $products = array();
        foreach (isset($options['products']) ? $options['products'] : array() as $product) {
            $products[] = array(
                'id' => isset($product['id']) ? (int) $product['id'] : 0,
                'product_code' => isset($product['product_code']) ? (string) $product['product_code'] : '',
                'product_name' => isset($product['product_name']) ? (string) $product['product_name'] : '',
                'product_type' => isset($product['product_type']) ? (string) $product['product_type'] : '',
                'support_brand_id' => isset($product['workspace_id']) ? (int) $product['workspace_id'] : 0
            );
        }

        $clientId = !empty($auth['client_id']) ? (int) $auth['client_id'] : 0;
        $applications = array();
        if (
            isset($auth['actor_type'])
            && $auth['actor_type'] === 'MODULE'
            && $clientId > 0
        ) {
            $allowed = (new IntegrationAuthService())->allowedProductsForClient(
                $clientId,
                (int) BrandContext::current()->getBrandId()
            );
            if (!empty($allowed)) {
                $allowedIds = array();
                foreach ($allowed as $row) {
                    $allowedIds[(int) $row['product_id']] = true;
                }
                $filtered = array();
                foreach ($products as $product) {
                    if (isset($allowedIds[(int) $product['id']])) {
                        $filtered[] = $product;
                    }
                }
                $products = $filtered;
            }
            $applications[] = array(
                'source_code' => isset($auth['module_code']) ? (string) $auth['module_code'] : '',
                'source_kind' => isset($auth['source_kind']) ? (string) $auth['source_kind'] : '',
                'integration_type' => isset($auth['integration_type']) ? (string) $auth['integration_type'] : '',
                'client_id' => $clientId
            );
        }

        return array(
            'priorities' => isset($options['priorities']) ? $options['priorities'] : array('Critical', 'High', 'Medium', 'Low'),
            'sources' => array('Internal', 'Portal', 'Email', 'Phone', 'Chat', 'API'),
            'statuses' => array(
                TicketLifecycleService::STATUS_NEW,
                TicketLifecycleService::STATUS_OPEN,
                TicketLifecycleService::STATUS_IN_PROGRESS,
                TicketLifecycleService::STATUS_PENDING_CUSTOMER,
                TicketLifecycleService::STATUS_RESOLVED,
                TicketLifecycleService::STATUS_CLOSED
            ),
            'products' => $products,
            // Catalog modules remain for E-Factor compatibility.
            'modules' => CustomerSupportIntegrationModules::catalog(),
            // Registered applications for the authenticated credential (when MODULE).
            'applications' => $applications
        );
    }

    public function createTicket(array $payload, array $auth, $idempotencyKey = '')
    {
        $sourceModule = IntegrationSourceRegistry::normalizeCode(
            isset($payload['source_module']) ? $payload['source_module'] : (isset($auth['module_code']) ? $auth['module_code'] : '')
        );
        // MODULE credentials may only assert their own registered source/application.
        if (
            isset($auth['actor_type'])
            && $auth['actor_type'] === 'MODULE'
            && !empty($auth['module_code'])
        ) {
            $sourceModule = IntegrationSourceRegistry::normalizeCode($auth['module_code']);
        }

        if ($sourceModule === '') {
            return $this->validationError(array('source_module' => 'source_module is required.'));
        }

        if (!$this->contextService->canAccessModuleSafe($auth, $sourceModule)) {
            return array(
                'success' => false,
                'http' => 403,
                'error' => array(
                    'code' => 'FORBIDDEN',
                    'message' => 'This integration cannot create tickets for that module.'
                )
            );
        }

        $contextInput = isset($payload['context']) && is_array($payload['context'])
            ? $payload['context']
            : array();
        $contextInput['source_module'] = $sourceModule;

        try {
            $normalizedContext = $this->contextService->normalizeContext($contextInput);
        } catch (\InvalidArgumentException $e) {
            $message = $e->getMessage();
            if ($this->looksInternal($message)) {
                return $this->validationError(array('context' => 'The integration context is not valid.'));
            }
            return $this->validationError(array('context' => $message));
        }

        if ($normalizedContext['record_type'] === '' || $normalizedContext['record_id'] === '') {
            return $this->validationError(array(
                'context' => 'record_type and record_id are required for integrated ticket creation.'
            ));
        }

        $verifiedCompany = array();
        $intentCheck = $this->verifyHrmsOnboardingIntent(
            $payload,
            $auth,
            $sourceModule,
            $normalizedContext,
            $idempotencyKey
        );
        if (empty($intentCheck['ok'])) {
            return $intentCheck;
        }
        $payload = $intentCheck['payload'];
        if (!empty($intentCheck['verified_company']) && is_array($intentCheck['verified_company'])) {
            $verifiedCompany = $intentCheck['verified_company'];
        }

        $priority = trim((string) (isset($payload['priority']) ? $payload['priority'] : ''));
        if ($priority === '') {
            $priority = (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium');
        }
        if (!in_array($priority, array('Critical', 'High', 'Medium', 'Low'), true)) {
            return $this->validationError(array('priority' => 'priority is not valid.'));
        }

        $fields = array(
            'subject' => $this->clip(isset($payload['subject']) ? $payload['subject'] : '', 255),
            'description' => trim((string) (isset($payload['description']) ? $payload['description'] : '')),
            'priority' => $priority,
            'customer_id' => isset($payload['customer_id']) ? (int) $payload['customer_id'] : 0,
            'customer_company_id' => isset($payload['customer_company_id']) ? (int) $payload['customer_company_id'] : 0,
            'factor_user_id' => isset($payload['factor_user_id'])
                ? trim((string) $payload['factor_user_id'])
                : (isset($payload['customer_factor_user_id']) ? trim((string) $payload['customer_factor_user_id']) : ''),
            'factor_brand_id' => isset($payload['factor_brand_id']) ? (int) $payload['factor_brand_id'] : 0,
            'customer_branch_id' => isset($payload['customer_branch_id']) ? (int) $payload['customer_branch_id'] : 0,
            'requester_name' => isset($payload['requester_name']) ? trim((string) $payload['requester_name']) : '',
            'requester_email' => isset($payload['requester_email']) ? trim((string) $payload['requester_email']) : '',
            'customer_branch_name' => isset($payload['customer_branch_name']) ? trim((string) $payload['customer_branch_name']) : '',
            'product_id' => isset($payload['product_id']) ? (int) $payload['product_id'] : 0,
            'source_module' => $sourceModule,
            'record_type' => $normalizedContext['record_type'],
            'record_id' => $normalizedContext['record_id'],
            'record_reference' => isset($normalizedContext['record_reference']) ? $normalizedContext['record_reference'] : '',
            'deep_link' => isset($normalizedContext['deep_link']) ? $normalizedContext['deep_link'] : '',
            'context_json' => isset($normalizedContext['context_json']) ? $normalizedContext['context_json'] : ''
        );

        $idempotencyKey = trim((string) $idempotencyKey);
        if ($idempotencyKey === '' && isset($payload['idempotency_key'])) {
            $idempotencyKey = trim((string) $payload['idempotency_key']);
        }
        $reservation = null;
        if ($idempotencyKey !== '') {
            $reservation = $this->reserveIdempotency($auth, $idempotencyKey, $fields);
            if ($reservation !== null && empty($reservation['owner'])) {
                return $reservation;
            }
        }

        try {
            $actor = $this->actorMeta($auth);
            $requesterText = isset($payload['requester_factor_user_id'])
                ? trim((string) $payload['requester_factor_user_id'])
                : '';
            $internalRequest = $requesterText !== '' && $requesterText !== '0';
            if ($internalRequest) {
                $trusted = isset($auth['actor_type'])
                    && $auth['actor_type'] === 'MODULE'
                    && (new IntegrationAuthService())->hasScope($auth, 'tickets:internal_requester');
                if (!$trusted) {
                    return $this->finishIdempotency(
                        $reservation,
                        $idempotencyKey,
                        array(
                            'success' => false,
                            'http' => 403,
                            'error' => array(
                                'code' => 'FORBIDDEN',
                                'message' => 'This credential cannot create an internal requester ticket.'
                            )
                        ),
                        0
                    );
                }
                $hasCustomerContext = (isset($payload['customer_id']) && (int) $payload['customer_id'] > 0)
                    || (isset($payload['factor_brand_id']) && (int) $payload['factor_brand_id'] > 0)
                    || (isset($payload['factor_user_id']) && trim((string) $payload['factor_user_id']) !== '')
                    || (isset($payload['customer_factor_user_id']) && trim((string) $payload['customer_factor_user_id']) !== '');
                if ($hasCustomerContext) {
                    return $this->finishIdempotency(
                        $reservation,
                        $idempotencyKey,
                        $this->validationError(array(
                            'requester_factor_user_id' => 'The ticket requester is ambiguous.'
                        )),
                        0
                    );
                }

                $requesterCheck = $this->verifyInternalRequesterProfile($requesterText, $reservation, $idempotencyKey);
                if (empty($requesterCheck['ok'])) {
                    return $requesterCheck;
                }

                $mapped = $this->mappedProductOrError(
                    $payload,
                    $sourceModule,
                    $normalizedContext['record_type'],
                    $reservation,
                    $idempotencyKey,
                    $auth
                );
                if (empty($mapped['ok'])) {
                    return $mapped;
                }
                $productId = (int) $mapped['product_id'];

                $this->stampActor($actor);
                $ticketInput = array(
                    'customer_id' => null,
                    'requester_factor_user_id' => $requesterText,
                    'product_id' => $productId,
                    'subject' => $fields['subject'],
                    'description' => $fields['description'],
                    'priority' => $fields['priority'],
                    'source' => 'API',
                    'created_by_id' => $actor['created_by_id'],
                    'integration_context' => array_merge($normalizedContext, array(
                        'actor' => $actor
                    ))
                );
                $result = $this->ticketService->createTicket($ticketInput);
                if (empty($result['success'])) {
                    $message = isset($result['message']) ? (string) $result['message'] : 'The ticket could not be created.';
                    return $this->finishIdempotency(
                        $reservation,
                        $idempotencyKey,
                        array(
                            'success' => false,
                            'http' => 422,
                            'error' => array(
                                'code' => 'VALIDATION_ERROR',
                                'message' => $message
                            )
                        ),
                        0
                    );
                }
                $ticket = $this->ticketService->getTicketForApi(isset($result['ticket_number']) ? $result['ticket_number'] : '');
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    array(
                        'success' => true,
                        'http' => 201,
                        'data' => $this->safeTicket(is_array($ticket) ? $ticket : array(), false)
                    ),
                    isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0
                );
            }

            $mapped = null;
            if (!empty($verifiedCompany)) {
                $mapped = $this->mappedProductOrError(
                    $payload,
                    $sourceModule,
                    $normalizedContext['record_type'],
                    $reservation,
                    $idempotencyKey,
                    $auth
                );
                if (empty($mapped['ok'])) {
                    return $mapped;
                }
            }

            $authorized = $this->authorizeModuleCustomer(
                $payload,
                $auth,
                $sourceModule,
                $reservation,
                $idempotencyKey
            );
            if (empty($authorized['ok'])) {
                return $authorized;
            }
            $payload = $authorized['payload'];

            $resolved = $this->contextService->resolveCustomer($payload, $actor, $verifiedCompany);
            if (empty($resolved['ok'])) {
                $code = isset($resolved['code']) ? (string) $resolved['code'] : 'CUSTOMER_CONTEXT_UNRESOLVED';
                $message = isset($resolved['message']) ? (string) $resolved['message'] : 'The customer context could not be resolved.';
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    array(
                        'success' => false,
                        'http' => 422,
                        'error' => array(
                            'code' => $code,
                            'message' => $message
                        )
                    ),
                    0
                );
            }
            $customerId = (int) $resolved['customer_id'];
            $employeeContext = array();
            if (!empty($resolved['factor_user_id'])) {
                $employeeContext['requester_factor_user_id'] = (string) $resolved['factor_user_id'];
            }
            if (!empty($resolved['requester_name'])) {
                $employeeContext['requester_name'] = (string) $resolved['requester_name'];
            }
            if (!empty($resolved['requester_email'])) {
                $employeeContext['requester_email'] = (string) $resolved['requester_email'];
            }
            if (!empty($resolved['factor_brand_id'])) {
                $employeeContext['factor_brand_id'] = (int) $resolved['factor_brand_id'];
            }
            $moduleRequest = isset($auth['actor_type']) && $auth['actor_type'] === 'MODULE';
            $branch = $this->sourceBranch($payload, $moduleRequest);
            if (empty($branch['ok'])) {
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    $this->validationError(array(
                        'customer_branch_id' => $branch['message']
                    )),
                    0
                );
            }
            $customerBranchId = (int) $branch['customer_branch_id'];
            if ($customerBranchId > 0) {
                $employeeContext['customer_branch_id'] = $customerBranchId;
            }
            if ($branch['customer_branch_name'] !== '') {
                $employeeContext['customer_branch_name'] = $branch['customer_branch_name'];
            }
            if (!empty($employeeContext)) {
                $existingContext = $this->contextService->decodeContext(
                    isset($normalizedContext['context_json']) ? $normalizedContext['context_json'] : null
                );
                $normalizedContext['context_json'] = array_merge($existingContext, $employeeContext);
            }
            if (!$moduleRequest && $customerBranchId > 0) {
                $branchCheck = (new CustomerBranchResolver())->validateForNewTicket(
                    $customerBranchId,
                    (int) $resolved['factor_brand_id']
                );
                if (empty($branchCheck['ok'])) {
                    return $this->finishIdempotency(
                        $reservation,
                        $idempotencyKey,
                        $this->validationError(array(
                            'customer_branch_id' => 'The customer branch does not belong to the customer company.'
                        )),
                        0
                    );
                }
            }

            if ($mapped === null) {
                $mapped = $this->mappedProductOrError(
                    $payload,
                    $sourceModule,
                    $normalizedContext['record_type'],
                    $reservation,
                    $idempotencyKey,
                    $auth
                );
                if (empty($mapped['ok'])) {
                    return $mapped;
                }
            }
            $productId = (int) $mapped['product_id'];

            $this->stampActor($actor);

            $ticketInput = array(
                'customer_id' => $customerId,
                'product_id' => $productId,
                'subject' => $fields['subject'],
                'description' => $fields['description'],
                'priority' => $fields['priority'],
                'source' => 'API',
                'created_by_id' => $actor['created_by_id'],
            );
            if (!$moduleRequest && isset($payload['branch_id']) && (int) $payload['branch_id'] > 0) {
                $ticketInput['branch_id'] = (int) $payload['branch_id'];
            }
            if ($customerBranchId > 0) {
                $ticketInput['customer_branch_id'] = $customerBranchId;
            }
            // A verified company and contact are kept if ticket insertion fails.
            // The same intent and idempotency key reuse them and do not create a second company.
            $result = $this->ticketService->createTicket(array_merge($ticketInput, array(
                'integration_context' => array_merge($normalizedContext, array(
                    'actor' => $actor
                ))
            )));

            if (empty($result['success'])) {
                $message = isset($result['message']) ? (string) $result['message'] : 'The ticket could not be created.';
                if ($this->looksInternal($message)) {
                    log_message('error', 'Customer Support API ticket create failed.');
                    return $this->finishIdempotency(
                        $reservation,
                        $idempotencyKey,
                        $this->internalError('Unable to complete the request.'),
                        0
                    );
                }
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    array(
                        'success' => false,
                        'http' => 422,
                        'error' => array(
                            'code' => 'VALIDATION_ERROR',
                            'message' => $message
                        )
                    ),
                    0
                );
            }

            $ticket = $this->ticketService->getTicketForApi(isset($result['ticket_number']) ? $result['ticket_number'] : '');
            $ticketPk = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;

            if ($ticketPk > 0 && empty($result['integration_linked'])) {
                try {
                    $this->contextService->attachToTicket($ticketPk, $normalizedContext, $actor);
                } catch (\Throwable $e) {
                    log_message('error', 'Customer Support API integration context retry failed [' . (isset($result['ticket_number']) ? $result['ticket_number'] : '') . ']');
                }
            }

            $primary = $ticketPk > 0 ? $this->contextService->getPrimaryForTicket($ticketPk) : null;
            if (empty($primary) || empty($primary['source_module']) || (string) $primary['record_id'] !== (string) $normalizedContext['record_id']) {
                log_message('error', 'Customer Support API refused success without required integration context.');
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    $this->internalError('Unable to complete the request.'),
                    $ticketPk
                );
            }

            $safe = $this->safeTicket($ticket, false);
            $response = array(
                'success' => true,
                'http' => 201,
                'data' => $safe
            );

            return $this->finishIdempotency($reservation, $idempotencyKey, $response, $ticketPk);
        } catch (\InvalidArgumentException $e) {
            $message = $e->getMessage();
            if ($this->looksInternal($message)) {
                log_message('error', 'Customer Support API ticket create failed.');
                return $this->finishIdempotency(
                    $reservation,
                    $idempotencyKey,
                    $this->internalError('Unable to complete the request.'),
                    0
                );
            }
            return $this->finishIdempotency(
                $reservation,
                $idempotencyKey,
                $this->validationError(array('input' => $message)),
                0
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API ticket create failed.');
            return $this->finishIdempotency(
                $reservation,
                $idempotencyKey,
                $this->internalError('Unable to complete the request.'),
                0
            );
        }
    }

    public function getTicket($ticketRef, array $auth, $includeInternal = false)
    {
        $ticket = $this->ticketService->getTicketForApi($ticketRef);
        if (empty($ticket)) {
            return $this->notFound();
        }

        if (!$this->canSeeTicket($ticket, $auth)) {
            return $this->forbidden();
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $this->safeTicket($ticket, $includeInternal)
        );
    }

    public function getSummary($ticketRef, array $auth)
    {
        $result = $this->getTicket($ticketRef, $auth, false);
        if (empty($result['success'])) {
            return $result;
        }

        $ticket = $result['data'];
        $summary = array(
            'ticket_number' => isset($ticket['ticket_number']) ? $ticket['ticket_number'] : '',
            'subject' => isset($ticket['subject']) ? $ticket['subject'] : '',
            'status' => isset($ticket['status']) ? $ticket['status'] : '',
            'priority' => isset($ticket['priority']) ? $ticket['priority'] : '',
            'product' => isset($ticket['product']) ? $ticket['product'] : '',
            'source_module' => isset($ticket['source_module']) ? $ticket['source_module'] : '',
            'created_at' => isset($ticket['created_at']) ? $ticket['created_at'] : '',
            'updated_at' => isset($ticket['updated_at']) ? $ticket['updated_at'] : '',
            'resolved_at' => isset($ticket['resolved_at']) ? $ticket['resolved_at'] : ''
        );

        if (isset($auth['actor_type']) && $auth['actor_type'] === 'USER' && isset($auth['authorization']) && $auth['authorization']->can('sla.view')) {
            try {
                $sla = (new TicketSlaService())->getTicketSlaSummary(isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef);
                $summary['sla_status'] = isset($sla['status']) ? $sla['status'] : '';
            } catch (\Throwable $e) {
                $summary['sla_status'] = '';
            }
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $summary
        );
    }

    public function listForRecord($module, $recordType, $recordId, array $auth, $page = 1, $perPage = 25, $sort = 'updated_at')
    {
        $module = CustomerSupportIntegrationModules::normalize($module);
        if (!$this->contextService->canAccessModuleSafe($auth, $module)) {
            return $this->forbidden();
        }

        $page = max(1, (int) $page);
        $perPage = max(1, min(100, (int) $perPage));
        $offset = ($page - 1) * $perPage;
        $sort = strtolower(trim((string) $sort));
        if (!in_array($sort, array('created_at', 'updated_at', 'priority'), true)) {
            $sort = 'updated_at';
        }

        $total = $this->integrationModel->countTicketsForRecord($module, $recordType, $recordId);
        $rows = $this->integrationModel->listTicketsForRecord(
            $module,
            $recordType,
            $recordId,
            $perPage,
            $offset,
            $sort,
            'DESC'
        );
        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'ticket_number' => isset($row['ticket_number']) ? (string) $row['ticket_number'] : '',
                'subject' => isset($row['subject']) ? (string) $row['subject'] : '',
                'status' => isset($row['status']) ? (string) $row['status'] : '',
                'priority' => isset($row['priority']) ? (string) $row['priority'] : '',
                'source' => isset($row['source']) ? (string) $row['source'] : '',
                'source_module' => isset($row['source_module']) ? (string) $row['source_module'] : $module,
                'record_type' => isset($row['record_type']) ? (string) $row['record_type'] : (string) $recordType,
                'record_id' => isset($row['record_id']) ? (string) $row['record_id'] : (string) $recordId,
                'record_reference' => isset($row['record_reference']) ? (string) $row['record_reference'] : '',
                'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : '',
                'updated_at' => isset($row['updated_at']) ? (string) $row['updated_at'] : ''
            );
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $items,
            'meta' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total
            )
        );
    }

    /**
     * Paginated ticket list for integrations. Filters are whitelisted.
     *
     * @param array $auth
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function listTickets(array $auth, array $filters, $page = 1, $perPage = 25)
    {
        $page = max(1, (int) $page);
        $perPage = max(1, min(100, (int) $perPage));

        $allowedStatus = array(
            TicketLifecycleService::STATUS_NEW,
            TicketLifecycleService::STATUS_OPEN,
            TicketLifecycleService::STATUS_IN_PROGRESS,
            TicketLifecycleService::STATUS_PENDING_CUSTOMER,
            TicketLifecycleService::STATUS_RESOLVED,
            TicketLifecycleService::STATUS_CLOSED
        );
        $allowedPriority = array('Critical', 'High', 'Medium', 'Low');

        $clean = array();
        $requestedModule = CustomerSupportIntegrationModules::normalize(
            isset($filters['source_module']) ? $filters['source_module'] : ''
        );

        if (isset($auth['actor_type']) && $auth['actor_type'] === 'MODULE') {
            $module = isset($auth['module_code']) ? CustomerSupportIntegrationModules::normalize($auth['module_code']) : '';
            if ($module === '') {
                return $this->forbidden();
            }
            if ($requestedModule !== '' && $requestedModule !== $module) {
                return $this->forbidden();
            }
            $clean['source_module'] = $module;
        } elseif ($requestedModule !== '') {
            if (!$this->contextService->canAccessModuleSafe($auth, $requestedModule)) {
                return $this->forbidden();
            }
            $clean['source_module'] = $requestedModule;
        }

        if (!empty($filters['record_type'])) {
            $recordType = trim((string) $filters['record_type']);
            if (strlen($recordType) > 80 || !preg_match('/^[A-Za-z0-9 _\\-]+$/', $recordType)) {
                return $this->validationError(array('record_type' => 'record_type is not valid.'));
            }
            $clean['record_type'] = $recordType;
        }

        if (!empty($filters['status'])) {
            $status = trim((string) $filters['status']);
            if (!in_array($status, $allowedStatus, true)) {
                return $this->validationError(array('status' => 'status is not valid.'));
            }
            $clean['status'] = $status;
        }

        if (!empty($filters['priority'])) {
            $priority = trim((string) $filters['priority']);
            if (!in_array($priority, $allowedPriority, true)) {
                return $this->validationError(array('priority' => 'priority is not valid.'));
            }
            $clean['priority'] = $priority;
        }

        if (!empty($filters['product_id'])) {
            $productId = (int) $filters['product_id'];
            if ($productId <= 0) {
                return $this->validationError(array('product_id' => 'product_id is not valid.'));
            }
            $clean['product_id'] = $productId;
        }

        $total = $this->integrationModel->countApiTickets($clean);
        $rows = $this->integrationModel->listApiTickets(
            $clean,
            $perPage,
            ($page - 1) * $perPage
        );

        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'ticket_number' => isset($row['ticket_number']) ? (string) $row['ticket_number'] : '',
                'subject' => isset($row['subject']) ? (string) $row['subject'] : '',
                'status' => isset($row['status']) ? (string) $row['status'] : '',
                'priority' => isset($row['priority']) ? (string) $row['priority'] : '',
                'source' => isset($row['source']) ? (string) $row['source'] : '',
                'source_module' => isset($row['source_module']) ? (string) $row['source_module'] : '',
                'record_type' => isset($row['record_type']) ? (string) $row['record_type'] : '',
                'record_id' => isset($row['record_id']) ? (string) $row['record_id'] : '',
                'record_reference' => isset($row['record_reference']) ? (string) $row['record_reference'] : '',
                'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : '',
                'updated_at' => isset($row['updated_at']) ? (string) $row['updated_at'] : '',
                'resolved_at' => isset($row['resolved_at']) ? (string) $row['resolved_at'] : ''
            );
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $items,
            'meta' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total
            )
        );
    }

    public function addPublicReply($ticketRef, $message, $files, array $auth, $requireFiles = false)
    {
        $ticket = $this->ticketService->getTicketForApi($ticketRef);
        if (empty($ticket)) {
            return $this->notFound();
        }
        if (!$this->canSeeTicket($ticket, $auth)) {
            return $this->forbidden();
        }

        $files = is_array($files) ? $files : array();
        $validFiles = $this->validUploads($files);
        if ($requireFiles && empty($validFiles)) {
            return $this->validationError(array('attachments' => 'At least one file is required.'));
        }

        $this->stampActor($this->actorMeta($auth));

        try {
            $result = $this->ticketService->addReply(
                isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef,
                $message,
                $validFiles
            );
        } catch (\InvalidArgumentException $e) {
            return $this->validationError(array('message' => 'The reply could not be saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API public reply failed.');
            return $this->internalError('Unable to complete the request.');
        }

        if (is_array($result) && empty($result['success']) && !empty($result['message'])) {
            return $this->validationError(array('message' => 'The reply could not be saved.'));
        }

        return array(
            'success' => true,
            'http' => 201,
            'data' => array(
                'ticket_number' => isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef,
                'message_id' => isset($result['message_id']) ? $result['message_id'] : null
            )
        );
    }

    public function addInternalNote($ticketRef, $message, $files, array $auth)
    {
        $ticket = $this->ticketService->getTicketForApi($ticketRef);
        if (empty($ticket)) {
            return $this->notFound();
        }
        if (!$this->canSeeTicket($ticket, $auth)) {
            return $this->forbidden();
        }

        $this->stampActor($this->actorMeta($auth));

        try {
            $result = $this->ticketService->addInternalNote(
                isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef,
                $message,
                is_array($files) ? $files : array()
            );
        } catch (\InvalidArgumentException $e) {
            return $this->validationError(array('message' => 'The internal note could not be saved.'));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API internal note failed.');
            return $this->internalError('Unable to complete the request.');
        }

        return array(
            'success' => true,
            'http' => 201,
            'data' => array(
                'ticket_number' => isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef,
                'message_id' => isset($result['message_id']) ? $result['message_id'] : null
            )
        );
    }

    public function getConversation($ticketRef, array $auth)
    {
        $ticket = $this->ticketService->getTicketForApi($ticketRef);
        if (empty($ticket)) {
            return $this->notFound();
        }
        if (!$this->canSeeTicket($ticket, $auth)) {
            return $this->forbidden();
        }

        $rows = $this->ticketService->getPublicConversationForApi(
            isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef
        );

        $messages = array();
        foreach ($rows as $row) {
            $messages[] = array(
                'id' => isset($row['id']) ? $row['id'] : (isset($row['message_id']) ? $row['message_id'] : null),
                'sender_type' => isset($row['sender_type']) ? $row['sender_type'] : '',
                'message' => isset($row['message']) ? $row['message'] : (isset($row['body']) ? $row['body'] : ''),
                'created_at' => isset($row['created_at']) ? $row['created_at'] : (isset($row['time']) ? $row['time'] : ''),
                'attachments' => $this->publicAttachments(isset($row['attachments']) ? $row['attachments'] : array())
            );
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $messages
        );
    }

    public function getActivity($ticketRef, array $auth)
    {
        $ticket = $this->ticketService->getTicketForApi($ticketRef);
        if (empty($ticket)) {
            return $this->notFound();
        }
        if (!$this->canSeeTicket($ticket, $auth)) {
            return $this->forbidden();
        }

        $timeline = $this->ticketService->getTicketActivityTimeline(
            isset($ticket['ticket_number']) ? $ticket['ticket_number'] : $ticketRef,
            true
        );

        $safe = array();
        foreach ($timeline as $row) {
            $event = isset($row['event']) ? (string) $row['event'] : '';
            $description = isset($row['description']) ? (string) $row['description'] : '';
            if (!$this->isPublicActivityEvent($event, $description)) {
                continue;
            }
            $safe[] = array(
                'event' => $event,
                'description' => $this->publicActivityDescription($description),
                'time' => isset($row['time']) ? $row['time'] : ''
            );
        }

        return array(
            'success' => true,
            'http' => 200,
            'data' => $safe
        );
    }

    protected function canSeeTicket(array $ticket, array $auth)
    {
        if (isset($auth['actor_type']) && $auth['actor_type'] === 'USER') {
            if (!isset($auth['authorization'])) {
                return false;
            }
            return $auth['authorization']->canAccessTicket(
                isset($ticket['ticket_number']) ? $ticket['ticket_number'] : ''
            );
        }

        $module = isset($auth['module_code']) ? $auth['module_code'] : '';
        $ticketPk = !empty($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($ticketPk <= 0 || $module === '') {
            return false;
        }

        return $this->contextService->ticketHasModule($ticketPk, $module);
    }

    protected function safeTicket(array $ticket, $includeInternal)
    {
        $primary = array();
        if (!empty($ticket['internal_id'])) {
            $row = $this->contextService->getPrimaryForTicket((int) $ticket['internal_id']);
            if (is_array($row)) {
                $primary = $row;
            }
        }

        $data = array(
            'ticket_number' => isset($ticket['id']) ? (string) $ticket['id'] : (isset($ticket['ticket_number']) ? (string) $ticket['ticket_number'] : ''),
            'subject' => isset($ticket['subject']) ? (string) $ticket['subject'] : '',
            'status' => isset($ticket['status']) ? (string) $ticket['status'] : '',
            'priority' => isset($ticket['priority']) ? (string) $ticket['priority'] : '',
            'source' => isset($ticket['source']) ? (string) $ticket['source'] : '',
            'source_module' => isset($primary['source_module']) ? (string) $primary['source_module'] : '',
            'record_type' => isset($primary['record_type']) ? (string) $primary['record_type'] : '',
            'record_id' => isset($primary['record_id']) ? (string) $primary['record_id'] : '',
            'record_reference' => isset($primary['record_reference']) ? (string) $primary['record_reference'] : '',
            'product' => isset($ticket['product'])
                ? (string) $ticket['product']
                : (isset($ticket['product_name']) ? (string) $ticket['product_name'] : ''),
            'created_at' => isset($ticket['created_at']) ? (string) $ticket['created_at'] : '',
            'updated_at' => isset($ticket['updated_at']) ? (string) $ticket['updated_at'] : '',
            'resolved_at' => isset($ticket['resolved_at']) ? (string) $ticket['resolved_at'] : ''
        );

        if (!empty($ticket['requester_kind']) && $ticket['requester_kind'] === 'internal') {
            $data['requester'] = array(
                'factor_user_id' => isset($ticket['requester_factor_user_id'])
                    ? (int) $ticket['requester_factor_user_id']
                    : 0,
                'display_name' => isset($ticket['customer']) ? (string) $ticket['customer'] : '',
                'type' => 'Internal E-Factor User'
            );
        }

        if ($includeInternal) {
            $data['internal_id'] = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
            $data['assigned_team'] = isset($ticket['team']) ? (string) $ticket['team'] : '';
        }

        $ticket['source_module'] = $data['source_module'];
        return $data;
    }

    protected function publicAttachments(array $attachments)
    {
        $out = array();
        foreach ($attachments as $file) {
            if (!empty($file['is_internal'])) {
                continue;
            }
            $out[] = array(
                'id' => isset($file['id']) ? $file['id'] : null,
                'file_name' => isset($file['file_name']) ? $file['file_name'] : (isset($file['name']) ? $file['name'] : '')
            );
        }
        return $out;
    }

    /**
     * Consume an HRMS support intent before any company or ticket write.
     * The flag defaults off. Other modules never create a company here.
     *
     * @param array $payload
     * @param array $auth
     * @param string $sourceModule
     * @param array $context
     * @param string $idempotencyKey
     * @return array
     */
    protected function verifyHrmsOnboardingIntent(array $payload, array $auth, $sourceModule, array $context, $idempotencyKey)
    {
        unset($payload['hrms_verified_onboarding']);
        unset($payload['hrms_verified_company_name']);
        unset($payload['hrms_verified_factor_brand_id']);
        unset($payload['hrms_verified_source_module']);
        $intent = isset($payload['verification_intent']) ? trim((string) $payload['verification_intent']) : '';
        unset($payload['verification_intent']);

        $module = strtoupper(trim((string) $sourceModule));
        $authModule = isset($auth['module_code']) ? strtoupper(trim((string) $auth['module_code'])) : '';
        $provider = (new SupportVerificationRegistry())->providerFor($module);
        if ($intent !== '' && $provider === null) {
            return array(
                'success' => false,
                'ok' => false,
                'http' => 422,
                'error' => array(
                    'code' => 'VERIFICATION_PROVIDER_UNAVAILABLE',
                    'message' => 'This module cannot verify a customer company.'
                )
            );
        }
        if ($provider === null || $intent === '') {
            return array(
                'ok' => true,
                'payload' => $payload,
                'verified_company' => array()
            );
        }
        if (!isset($auth['actor_type']) || $auth['actor_type'] !== 'MODULE' || $authModule !== $provider->moduleCode()) {
            return array(
                'success' => false,
                'ok' => false,
                'http' => 403,
                'error' => array(
                    'code' => 'FORBIDDEN',
                    'message' => 'This integration cannot verify that customer company.'
                )
            );
        }

        $idempotencyKey = trim((string) $idempotencyKey);
        if ($idempotencyKey === '' && isset($payload['idempotency_key'])) {
            $idempotencyKey = trim((string) $payload['idempotency_key']);
        }
        $verified = $provider->consume(array(
            'verification_intent' => $intent,
            'factor_brand_id' => isset($payload['factor_brand_id']) ? (int) $payload['factor_brand_id'] : 0,
            'factor_user_id' => isset($payload['factor_user_id']) ? (int) $payload['factor_user_id'] : 0,
            'record_type' => isset($context['record_type']) ? (string) $context['record_type'] : '',
            'record_id' => isset($context['record_id']) ? (string) $context['record_id'] : '',
            'idempotency_key' => $idempotencyKey,
            'customer_branch_id' => isset($payload['customer_branch_id']) ? (int) $payload['customer_branch_id'] : 0
        ));
        if (empty($verified['ok'])) {
            $verified['ok'] = false;
            $verified['success'] = false;
            return $verified;
        }

        $data = $verified['data'];
        $payload['factor_brand_id'] = (int) $data['factor_brand_id'];
        $payload['factor_user_id'] = (string) $data['factor_user_id'];
        $payload['requester_name'] = (string) $data['requester_name'];
        $payload['requester_email'] = (string) $data['requester_email'];

        return array(
            'ok' => true,
            'payload' => $payload,
            'verified_company' => $data
        );
    }

    protected function actorMeta(array $auth)
    {
        $module = isset($auth['actor_type']) && $auth['actor_type'] === 'MODULE';
        $factorUserId = $module ? '' : (isset($auth['factor_user_id']) ? trim((string) $auth['factor_user_id']) : '');
        $createdBy = $factorUserId !== ''
            ? $factorUserId
            : ('MODULE:' . (isset($auth['module_code']) && $auth['module_code'] !== '' ? $auth['module_code'] : 'API'));

        return array(
            'actor_type' => isset($auth['actor_type']) ? $auth['actor_type'] : 'MODULE',
            'factor_user_id' => $factorUserId,
            'client_id' => isset($auth['client_id']) ? (int) $auth['client_id'] : 0,
            'module_code' => isset($auth['module_code']) ? $auth['module_code'] : '',
            'created_by_id' => $createdBy
        );
    }

    protected function stampActor(array $actor)
    {
        if (isset($actor['actor_type']) && $actor['actor_type'] === 'MODULE') {
            return;
        }
        try {
            $session = session();
            if (!empty($actor['factor_user_id'])) {
                $session->set('factor_user_id', (string) $actor['factor_user_id']);
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * Module callers supply the customer branch. Customer Support does not
     * look that branch up in factor_db2. Other callers still use the resolver.
     *
     * @param array $payload
     * @param bool $moduleRequest
     * @return array
     */
    protected function sourceBranch(array $payload, $moduleRequest)
    {
        $rawId = isset($payload['customer_branch_id']) ? $payload['customer_branch_id'] : null;
        $id = 0;
        if ($rawId !== null && $rawId !== '' && $rawId !== 0 && $rawId !== '0') {
            $text = trim((string) $rawId);
            if (!preg_match('/^[1-9][0-9]*$/', $text)) {
                return array(
                    'ok' => false,
                    'message' => 'customer_branch_id is not valid.',
                    'customer_branch_id' => 0,
                    'customer_branch_name' => ''
                );
            }
            $id = (int) $text;
        }

        $name = isset($payload['customer_branch_name']) ? trim((string) $payload['customer_branch_name']) : '';
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', $name);
        if (!is_string($name)) {
            $name = '';
        }
        if (function_exists('mb_substr')) {
            $name = trim(mb_substr($name, 0, 120));
        } else {
            $name = trim(substr($name, 0, 120));
        }

        if (!$moduleRequest) {
            $name = '';
        }

        return array(
            'ok' => true,
            'message' => '',
            'customer_branch_id' => $id,
            'customer_branch_name' => $name
        );
    }

    protected function reserveIdempotency(array $auth, $key, array $fields)
    {
        $owner = $this->idempotencyOwner($auth);
        $reserved = $this->idempotency->reserve(
            $owner['client_id'],
            $owner['module_code'],
            $key,
            $this->requestHash($fields),
            date('Y-m-d H:i:s', time() + (86400 * 30))
        );

        if (empty($reserved['ok'])) {
            return $this->internalError('Unable to complete the request.');
        }
        if (!empty($reserved['conflict'])) {
            return array(
                'success' => false,
                'http' => 409,
                'error' => array(
                    'code' => 'IDEMPOTENCY_CONFLICT',
                    'message' => 'This Idempotency-Key was already used with a different payload.'
                )
            );
        }
        if (!empty($reserved['owner'])) {
            return $reserved;
        }

        if (!empty($reserved['in_progress'])) {
            $waited = $this->waitForIdempotency($owner, $key, $fields);
            if ($waited !== null) {
                return $waited;
            }
            return array(
                'success' => false,
                'http' => 409,
                'error' => array(
                    'code' => 'IDEMPOTENCY_IN_PROGRESS',
                    'message' => 'A request with this Idempotency-Key is already in progress.'
                )
            );
        }

        return $this->replayIdempotencyRow(isset($reserved['row']) ? $reserved['row'] : array());
    }

    protected function waitForIdempotency(array $owner, $key, array $fields)
    {
        $attempts = 0;
        while ($attempts < 5) {
            usleep(150000);
            $row = $this->idempotency->findActive($owner['client_id'], $owner['module_code'], $key);
            if ($row && $this->hasCompletedIdempotency($row)) {
                if (!hash_equals((string) $row['request_hash'], $this->requestHash($fields))) {
                    return array(
                        'success' => false,
                        'http' => 409,
                        'error' => array(
                            'code' => 'IDEMPOTENCY_CONFLICT',
                            'message' => 'This Idempotency-Key was already used with a different payload.'
                        )
                    );
                }
                return $this->replayIdempotencyRow($row);
            }
            $attempts++;
        }
        return null;
    }

    protected function replayIdempotencyRow(array $row)
    {
        $decoded = json_decode(isset($row['response_json']) ? (string) $row['response_json'] : '', true);
        if (!is_array($decoded)) {
            return array(
                'success' => true,
                'http' => 200,
                'replayed' => true,
                'data' => array()
            );
        }
        $decoded['replayed'] = true;
        if (!isset($decoded['http'])) {
            $decoded['http'] = isset($row['response_status']) ? (int) $row['response_status'] : 200;
        }
        return $decoded;
    }

    protected function hasCompletedIdempotency(array $row)
    {
        return trim((string) (isset($row['response_json']) ? $row['response_json'] : '')) !== '';
    }

    protected function idempotencyOwner(array $auth)
    {
        if (isset($auth['actor_type']) && $auth['actor_type'] === 'USER') {
            $userId = isset($auth['factor_user_id']) ? trim((string) $auth['factor_user_id']) : '0';
            return array(
                'client_id' => 0,
                'module_code' => 'SESSION:' . $userId
            );
        }

        return array(
            'client_id' => isset($auth['client_id']) ? (int) $auth['client_id'] : 0,
            'module_code' => isset($auth['module_code']) ? (string) $auth['module_code'] : ''
        );
    }

    protected function checkIdempotency(array $auth, $key, array $fields)
    {
        $result = $this->reserveIdempotency($auth, $key, $fields);
        if (is_array($result) && !empty($result['owner'])) {
            return null;
        }
        return $result;
    }

    protected function storeIdempotency(array $auth, $key, array $fields, array $response, $ticketPk)
    {
        try {
            $owner = $this->idempotencyOwner($auth);
            $this->idempotency->store(array(
                'client_id' => $owner['client_id'],
                'module_code' => $owner['module_code'],
                'idempotency_key' => $key,
                'request_hash' => $this->requestHash($fields),
                'response_status' => isset($response['http']) ? (int) $response['http'] : 201,
                'response_json' => json_encode($response),
                'ticket_id' => $ticketPk > 0 ? $ticketPk : null,
                'created_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', time() + (86400 * 30))
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API idempotency store failed.');
        }
    }

    protected function requestHash(array $fields)
    {
        ksort($fields);
        return hash('sha256', json_encode($fields));
    }

    protected function clip($value, $max)
    {
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $max);
        }
        return substr($value, 0, (int) $max);
    }

    /**
     * @param array $payload
     * @param string $sourceModule
     * @param string $recordType
     * @param mixed $reservation
     * @param string $idempotencyKey
     * @return array
     */
    /**
     * Module customer requests must prove membership before any local write.
     * Session and help-link callers are unchanged.
     *
     * @param array $payload
     * @param array $auth
     * @param string $sourceModule
     * @param mixed $reservation
     * @param string $idempotencyKey
     * @return array
     */
    protected function authorizeModuleCustomer(array $payload, array $auth, $sourceModule, $reservation, $idempotencyKey)
    {
        if (!isset($auth['actor_type']) || $auth['actor_type'] !== 'MODULE') {
            return array('ok' => true, 'payload' => $payload);
        }

        $sourceKind = isset($auth['source_kind'])
            ? (string) $auth['source_kind']
            : IntegrationSourceRegistry::KIND_CATALOG;
        $customerId = isset($payload['customer_id']) ? (int) $payload['customer_id'] : 0;

        /*
         * Registered company applications (non-catalog) authenticate the backend
         * credential + workspace product allowlist. Customer ownership is proven
         * by a workspace-bound customer_id (or Factor membership when supplied).
         * Catalog E-Factor modules keep the Factor membership requirement.
         */
        if ($sourceKind === IntegrationSourceRegistry::KIND_REGISTERED) {
            $userId = isset($payload['factor_user_id']) ? (int) $payload['factor_user_id'] : 0;
            $brandId = isset($payload['factor_brand_id']) ? (int) $payload['factor_brand_id'] : 0;
            if ($userId > 0 && $brandId > 0) {
                // Fall through to Factor membership verification below.
            } elseif ($customerId > 0) {
                $customer = (new \App\Models\CustomerSupport\CustomerModel())
                    ->getTenantCustomerById($customerId);
                $supportBrand = (int) BrandContext::current()->getBrandId();
                if (
                    !$customer
                    || (int) (isset($customer['workspace_id']) ? $customer['workspace_id'] : 0) !== $supportBrand
                    || (
                        isset($customer['status'])
                        && strcasecmp((string) $customer['status'], 'Active') !== 0
                    )
                ) {
                    return $this->providerFailure(
                        $reservation,
                        $idempotencyKey,
                        422,
                        'CUSTOMER_CONTEXT_UNRESOLVED',
                        'customer_id must reference an active customer in this company workspace. Map the external user before creating tickets.'
                    );
                }
                if (trim((string) (isset($payload['requester_name']) ? $payload['requester_name'] : '')) === '') {
                    foreach (array('full_name', 'name', 'customer_name', 'display_name', 'email') as $nameKey) {
                        if (!empty($customer[$nameKey]) && trim((string) $customer[$nameKey]) !== '') {
                            $payload['requester_name'] = trim((string) $customer[$nameKey]);
                            break;
                        }
                    }
                    if (trim((string) (isset($payload['requester_name']) ? $payload['requester_name'] : '')) === '') {
                        $payload['requester_name'] = 'API Customer';
                    }
                }
                return array('ok' => true, 'payload' => $payload);
            } else {
                return $this->providerFailure(
                    $reservation,
                    $idempotencyKey,
                    422,
                    'CUSTOMER_CONTEXT_UNRESOLVED',
                    'Provide a workspace customer_id mapped for this company, or factor_user_id + factor_brand_id for membership verification.'
                );
            }
        }

        $userId = isset($payload['factor_user_id']) ? (int) $payload['factor_user_id'] : 0;
        $brandId = isset($payload['factor_brand_id']) ? (int) $payload['factor_brand_id'] : 0;
        if ($userId <= 0 || $brandId <= 0) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                422,
                'MEMBERSHIP_NOT_VERIFIED',
                'The requesting employee and customer brand must be verified.'
            );
        }

        try {
            $membership = (new EfactorMembershipVerificationClient())->verify($userId, $brandId);
        } catch (\Throwable $e) {
            $membership = array('outcome' => 'PROVIDER_UNAVAILABLE');
        }
        $outcome = isset($membership['outcome']) ? (string) $membership['outcome'] : '';
        $relationship = isset($membership['relationship']) ? (string) $membership['relationship'] : '';
        $returnedBrand = isset($membership['factor_brand_id']) ? (int) $membership['factor_brand_id'] : 0;
        $returnedUser = isset($membership['factor_user_id']) ? (int) $membership['factor_user_id'] : 0;
        if ($outcome === 'PROVIDER_UNAVAILABLE') {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                503,
                'MEMBERSHIP_PROVIDER_UNAVAILABLE',
                'Customer membership could not be verified.'
            );
        }
        if ($outcome !== 'VERIFIED'
            || ($relationship !== 'OWNER' && $relationship !== 'MEMBER')
            || $returnedBrand !== $brandId
            || $returnedUser !== $userId
        ) {
            $code = $outcome === 'NOT_MEMBER' ? 'NOT_MEMBER' : 'MEMBERSHIP_NOT_VERIFIED';
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                422,
                $code,
                'The requesting employee is not an active member of this customer company.'
            );
        }

        try {
            $employee = (new EfactorEmployeeDirectoryApiClient())->findEmployee($userId);
        } catch (\Throwable $e) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                503,
                'PROFILE_PROVIDER_UNAVAILABLE',
                'The requesting employee profile could not be verified.'
            );
        }
        $name = is_array($employee) && isset($employee['display_name']) ? trim((string) $employee['display_name']) : '';
        if (!is_array($employee) || $name === '' || !empty($employee['login_disabled'])) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                422,
                'PROFILE_NOT_VERIFIED',
                'The requesting employee profile could not be verified.'
            );
        }
        $payload['requester_name'] = $name;
        $payload['requester_email'] = isset($employee['work_email']) ? trim((string) $employee['work_email']) : '';

        $erp = $this->applyErpAuthorization($payload, $sourceModule, $reservation, $idempotencyKey);
        if (empty($erp['ok'])) {
            return $erp;
        }

        return array('ok' => true, 'payload' => $payload);
    }

    /**
     * Internal module requesters must be an eligible employee in the directory.
     * Customer-company membership is not applied to this path.
     *
     * @param string $requesterText
     * @param mixed $reservation
     * @param string $idempotencyKey
     * @return array
     */
    protected function verifyInternalRequesterProfile($requesterText, $reservation, $idempotencyKey)
    {
        $requesterId = (int) $requesterText;
        if ($requesterId <= 0) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                422,
                'REQUESTER_NOT_VERIFIED',
                'The internal requester could not be verified.'
            );
        }
        try {
            $employee = (new EfactorEmployeeDirectoryApiClient())->findEmployee($requesterId);
        } catch (\Throwable $e) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                503,
                'REQUESTER_PROVIDER_UNAVAILABLE',
                'The internal requester could not be verified.'
            );
        }
        if (!is_array($employee) || !empty($employee['login_disabled'])) {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                422,
                'REQUESTER_NOT_VERIFIED',
                'The internal requester could not be verified.'
            );
        }

        return array('ok' => true);
    }

    /**
     * ERP authorization is disabled unless CS_ERP_AUTHORIZATION_MODE is observe or enforce.
     *
     * @param array $payload
     * @param string $sourceModule
     * @param mixed $reservation
     * @param string $idempotencyKey
     * @return array
     */
    protected function applyErpAuthorization(array $payload, $sourceModule, $reservation, $idempotencyKey)
    {
        $mode = CustomerSupportProviderPolicy::erpAuthorizationMode();
        if ($mode === 'invalid') {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                500,
                'ERP_AUTHORIZATION_CONFIGURATION',
                'ERP authorization mode is not valid.'
            );
        }
        if ($mode === 'disabled') {
            return array('ok' => true);
        }

        $branch = null;
        if (isset($payload['customer_branch_id']) && (int) $payload['customer_branch_id'] > 0) {
            $branch = (int) $payload['customer_branch_id'];
        }
        try {
            $result = (new ErpAuthorizationClient())->check(array(
                'factor_user_id' => isset($payload['factor_user_id']) ? (int) $payload['factor_user_id'] : 0,
                'factor_brand_id' => isset($payload['factor_brand_id']) ? (int) $payload['factor_brand_id'] : 0,
                'source_module' => $sourceModule,
                'factor_branch_id' => $branch
            ));
        } catch (\Throwable $e) {
            $result = array('outcome' => 'PROVIDER_UNAVAILABLE');
        }
        $outcome = isset($result['outcome']) ? (string) $result['outcome'] : 'PROVIDER_UNAVAILABLE';
        if ($outcome !== 'AUTHORIZED' && $outcome !== 'UNAUTHORIZED' && $outcome !== 'INVALID_IDENTITY' && $outcome !== 'MISSING_MAPPING' && $outcome !== 'PROVIDER_UNAVAILABLE') {
            $outcome = 'PROVIDER_UNAVAILABLE';
        }
        if ($mode === 'observe') {
            log_message('info', 'Customer Support ERP authorization observe source_module=' . $sourceModule . ' outcome=' . $outcome);
            return array('ok' => true);
        }

        if ($outcome !== 'AUTHORIZED') {
            return $this->providerFailure(
                $reservation,
                $idempotencyKey,
                $outcome === 'PROVIDER_UNAVAILABLE' ? 503 : 422,
                'ERP_AUTHORIZATION_' . $outcome,
                'ERP authorization did not allow this request.'
            );
        }

        return array('ok' => true);
    }

    /**
     * @param mixed $reservation
     * @param string $idempotencyKey
     * @param int $http
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function providerFailure($reservation, $idempotencyKey, $http, $code, $message)
    {
        return $this->finishIdempotency(
            $reservation,
            $idempotencyKey,
            array(
                'success' => false,
                'http' => (int) $http,
                'error' => array(
                    'code' => $code,
                    'message' => $message
                )
            ),
            0
        );
    }

    protected function mappedProductOrError(array $payload, $sourceModule, $recordType, $reservation, $idempotencyKey, array $auth = array())
    {
        $clientId = !empty($auth['client_id']) ? (int) $auth['client_id'] : 0;
        $mapped = $this->contextService->resolveMappedProduct(
            isset($payload['product_id']) ? $payload['product_id'] : 0,
            $sourceModule,
            $recordType,
            $clientId
        );
        if (!empty($mapped['ok'])) {
            return $mapped;
        }

        $code = isset($mapped['code']) && $mapped['code'] !== ''
            ? (string) $mapped['code']
            : 'PRODUCT_MAPPING_REQUIRED';
        $message = isset($mapped['message']) && $mapped['message'] !== ''
            ? (string) $mapped['message']
            : 'This module is not mapped to a Customer Support product.';

        return $this->finishIdempotency(
            $reservation,
            $idempotencyKey,
            array(
                'success' => false,
                'http' => 422,
                'error' => array(
                    'code' => $code,
                    'message' => $message
                )
            ),
            0
        );
    }

    protected function validationError(array $fields)
    {
        return array(
            'success' => false,
            'http' => 422,
            'error' => array(
                'code' => 'VALIDATION_ERROR',
                'message' => 'Validation failed.',
                'fields' => $fields
            )
        );
    }

    protected function notFound()
    {
        return array(
            'success' => false,
            'http' => 404,
            'error' => array(
                'code' => 'NOT_FOUND',
                'message' => 'Ticket not found.'
            )
        );
    }

    protected function forbidden()
    {
        return array(
            'success' => false,
            'http' => 403,
            'error' => array(
                'code' => 'FORBIDDEN',
                'message' => 'You are not authorized for this ticket.'
            )
        );
    }

    protected function internalError($message)
    {
        return array(
            'success' => false,
            'http' => 500,
            'error' => array(
                'code' => 'INTERNAL_ERROR',
                'message' => $message
            )
        );
    }

    protected function validUploads(array $files)
    {
        $out = array();
        foreach ($files as $file) {
            if (is_object($file) && method_exists($file, 'isValid') && $file->isValid() && !$file->hasMoved()) {
                $out[] = $file;
            }
        }
        return $out;
    }

    protected function isPublicActivityEvent($event, $description)
    {
        $normalized = strtolower(trim((string) $event));
        if ($normalized === '') {
            return false;
        }

        $allowed = array(
            'ticket created' => true,
            'created via integration' => true,
            'ticket.created' => true,
            'ticket.created_via_integration' => true,
            'reply added' => true,
            'customer reply added' => true,
            'ticket.reply_added' => true,
            'ticket.customer_reply_added' => true,
            'ticket.agent_replied' => true,
            'ticket.customer_replied' => true,
            'agent replied' => true,
            'customer replied' => true,
            'status changed' => true,
            'ticket.status_changed' => true,
            'ticket resolved' => true,
            'ticket closed' => true,
            'ticket reopened' => true,
            'ticket.resolved' => true,
            'ticket.closed' => true,
            'ticket.reopened' => true
        );

        if (!isset($allowed[$normalized])) {
            return false;
        }

        $blocked = strtolower((string) $description);
        if ($blocked !== '' && (
            strpos($blocked, 'internal note') !== false
            || strpos($blocked, 'assigned to') !== false
            || strpos($blocked, 'unassigned') !== false
        )) {
            return false;
        }

        return true;
    }

    protected function publicActivityDescription($description)
    {
        $description = trim((string) $description);
        $stripped = preg_replace('/\sBy\s.+\.$/', '', $description);
        return is_string($stripped) ? trim($stripped) : $description;
    }

    protected function finishIdempotency($reservation, $idempotencyKey, array $response, $ticketPk = 0)
    {
        if ($idempotencyKey === '' || !is_array($reservation) || empty($reservation['row']['id'])) {
            return $response;
        }

        try {
            $this->idempotency->complete(
                (int) $reservation['row']['id'],
                isset($response['http']) ? (int) $response['http'] : 500,
                json_encode($response),
                $ticketPk
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support API idempotency complete failed.');
        }

        return $response;
    }

    protected function looksInternal($message)
    {
        $haystack = strtolower((string) $message);
        if ($haystack === '') {
            return false;
        }

        $needles = array(
            'sqlstate',
            'mysql',
            'mysqli',
            'you have an error in your sql',
            'syntax error',
            'stack trace',
            'pdoexception',
            'unknown column',
            'table \'',
            'c:\\',
            '/home/',
            '/var/',
            'smtp',
            'password',
            'authorization',
            'secret'
        );
        foreach ($needles as $needle) {
            if (strpos($haystack, $needle) !== false) {
                return true;
            }
        }

        return false;
    }
}
