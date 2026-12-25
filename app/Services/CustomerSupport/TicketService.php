<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerModel;
use App\Models\CustomerSupport\ProductModel;
use App\Models\CustomerSupport\TicketModel;

/**
 * Customer Support Ticket Service
 *
 * PHP 7.4.33 compatible.
 *
 * Tickets: database backed
 * Assignment: database backed; session only keeps temporary assignment metadata
 * Assignment history: cs_activity_logs through TicketModel
 * Conversation: cs_ticket_messages
 * Ticket activity: cs_ticket_activity
 */
class TicketService
{
    const ASSIGNMENT_SESSION_KEY = 'customer_support_ticket_assignments';
    const HISTORY_SESSION_KEY = 'customer_support_assignment_history';

    /** @var TicketModel */
    protected $ticketModel;

    /** @var CustomerModel */
    protected $customerModel;

    /** @var ProductModel */
    protected $productModel;

    /** @var TicketAttachmentService */
    protected $attachmentService;

    /** @var TicketLifecycleService */
    protected $lifecycleService;

    /** @var TicketSlaService */
    protected $slaService;

    /** @var AuthorizationService */
    protected $authorizationService;

    public function __construct()
    {
        $this->ticketModel = new TicketModel();
        $this->customerModel = new CustomerModel();
        $this->productModel = new ProductModel();
        $this->attachmentService = new TicketAttachmentService();
        $this->lifecycleService = new TicketLifecycleService();
        $this->slaService = new TicketSlaService();
        $this->authorizationService = new AuthorizationService();
    }

    /**
     * Check ticket table.
     */
    public function isReady()
    {
        return $this->ticketModel->isTableReady();
    }

    /**
     * Tickets and activity shown on one customer profile.
     *
     * @param array $scope
     * @param int $customerId
     * @param string $query
     * @param string $status
     * @return array
     */
    public function customerProfile($scope, $customerId, $query, $status)
    {
        $customerId = (int) $customerId;

        return array(
            'counts' => $this->ticketModel->countScopedStatuses(
                $scope,
                array('customer_id' => $customerId)
            ),
            'tickets' => $this->ticketModel->listScopedTickets(
                $scope,
                array(
                    'customer_id' => $customerId,
                    'q' => $query,
                    'status' => $status
                ),
                50,
                0
            ),
            'activities' => $this->ticketModel->listCustomerProfileActivity(
                $customerId,
                $scope,
                40
            )
        );
    }

    /**
     * Get ticket queue.
     */
    public function getTickets()
    {
        if (!$this->isReady()) {
            return array();
        }

        $rows = $this->ticketModel->getTenantTickets(
            null,
            0,
            $this->authorizationService->getTicketScopeContext()
        );
        $tickets = array();

        $scopeBranchId = null;
        try {
            $scopeBranchId = BranchScopeContext::current()->getBranchId();
        } catch (\Throwable $e) {
            $scopeBranchId = null;
        }

        foreach ($rows as $row) {
            $scopeBh = OrganizationId::normalizeBranch($scopeBranchId);
            if ($scopeBh !== '' && $scopeBh !== 'all') {
                $rowBranch = isset($row['branch_id'])
                    ? OrganizationId::normalizeBranch($row['branch_id'])
                    : '';
                if ($rowBranch !== $scopeBh) {
                    continue;
                }
            }

            $ticket = $this->mapTicketRow($row);

            $assignment = $this->getTicketAssignment(
                $ticket['id']
            );

            if (!empty($assignment)) {
                if (
                    isset($assignment['agent'])
                    && trim(
                        (string) $assignment['agent']
                    ) !== ''
                ) {
                    $ticket['agent'] =
                        $assignment['agent'];
                }

                if (
                    isset($assignment['team'])
                    && trim(
                        (string) $assignment['team']
                    ) !== ''
                ) {
                    $ticket['team'] =
                        $assignment['team'];
                }
            }

            try {
                if ($this->authorizationService->can('sla.view')) {
                    $ticket['sla'] =
                        $this->slaService
                            ->getTicketSlaSummary(
                                $ticket['id']
                            );
                } else {
                    $ticket['sla'] = array(
                        'configured' => false,
                        'status' => 'Hidden',
                        'remaining' => 'SLA visibility is not permitted for this role.'
                    );
                }
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support SLA Queue Error ['
                    . $ticket['id']
                    . ']: '
                    . $e->getMessage()
                );

                $ticket['sla'] = array(
                    'configured' => false,
                    'status' => 'Unavailable',
                    'remaining' => 'SLA status could not be loaded.'
                );
            }

            $tickets[] = $ticket;
        }

        return $tickets;
    }

    /**
     * One authorized, filtered page of the ticket queue.
     * Assignment names come from the ticket query joins.
     * SLA labels are read from persisted rows and are not refreshed here.
     *
     * @param array $filters
     * @return array
     */
    public function getTicketPage(array $filters)
    {
        if (!$this->isReady()) {
            return array(
                'tickets' => array(),
                'total' => 0,
                'page' => 1,
                'per_page' => 25,
                'pages' => 1,
                'status_counts' => array()
            );
        }

        $scope = $this->authorizationService->getTicketScopeContext();
        $filters = $this->applyActorBranchListFilters($filters);

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : 25;
        if (!in_array($perPage, array(10, 25, 50, 100), true)) {
            $perPage = 25;
        }

        $page = isset($filters['page']) ? (int) $filters['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }

        $total = $this->ticketModel->countScopedTickets($scope, $filters);
        $pages = $perPage > 0 ? (int) ceil($total / $perPage) : 1;
        if ($pages < 1) {
            $pages = 1;
        }
        if ($page > $pages) {
            $page = $pages;
        }

        $rows = $this->ticketModel->listScopedTickets(
            $scope,
            $filters,
            $perPage,
            ($page - 1) * $perPage
        );

        $tickets = array();
        foreach ($rows as $row) {
            $tickets[] = $this->mapTicketRow($row);
        }

        $canSla = $this->authorizationService->can('sla.view');
        $slaMap = array();
        if ($canSla) {
            try {
                $slaMap = $this->slaService->summarizeQueue($tickets);
            } catch (\Throwable $e) {
                log_message(
                    'error',
                    'Customer Support SLA queue summary: ' . $e->getMessage()
                );
            }
        }

        foreach ($tickets as $index => $ticket) {
            $id = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
            if (!$canSla) {
                $tickets[$index]['sla'] = array(
                    'configured' => false,
                    'status' => 'Hidden',
                    'remaining' => 'SLA visibility is not permitted for this role.'
                );
            } elseif (isset($slaMap[$id])) {
                $tickets[$index]['sla'] = $slaMap[$id];
            } else {
                $tickets[$index]['sla'] = array(
                    'configured' => false,
                    'status' => 'Unavailable',
                    'remaining' => 'SLA status could not be loaded.'
                );
            }
        }

        return array(
            'tickets' => $tickets,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'status_counts' => $this->ticketModel->countScopedStatuses($scope, $filters)
        );
    }


    /**
     * Ticket queue filter options.
     */
    public function getFilterOptions()
    {
        $scope = $this->authorizationService->getTicketScopeContext();
        $branchId = $this->currentListBranchId();
        $branchFilter = $branchId !== '' ? $branchId : null;

        $products = $this->ticketModel->distinctScopedValues($scope, 'product', $branchFilter);
        $teams = $this->ticketModel->distinctScopedValues($scope, 'team', $branchFilter);
        $agents = $this->ticketModel->distinctScopedValues($scope, 'agent', $branchFilter);
        array_unshift($agents, 'Unassigned');

        $createOptions =
            $this->getCreateOptions();

        if (
            isset($createOptions['products'])
            && is_array(
                $createOptions['products']
            )
        ) {
            foreach (
                $createOptions['products']
                as $product
            ) {
                $this->appendUniqueValue(
                    $products,
                    isset($product['product_name'])
                        ? $product['product_name']
                        : ''
                );
            }
        }

        sort($products);
        sort($teams);
        sort($agents);

        $branches = $this->factorAuthorizedBranchOptions();

        $products = array_values(array_unique($products));
        $teams = array_values(array_unique($teams));
        $agents = array_values(array_unique($agents));
        sort($products);
        sort($teams);
        sort($agents);

        return array(
            'products' => $products,
            'teams' => $teams,
            'agents' => $agents,
            'branches' => $branches,

            'priorities' => array(
                'Critical',
                'High',
                'Medium',
                'Low'
            )
        );
    }

    /**
     * New Ticket dropdown data.
     */
    public function getCreateOptions()
    {
        $customers =
            $this->customerModel
                ->getTenantCustomers();

        $activeCustomers =
            array();

        foreach (
            $customers
            as $customer
        ) {
            if (
                isset($customer['status'])
                && strtolower(
                    trim(
                        (string) $customer['status']
                    )
                ) !== 'active'
            ) {
                continue;
            }

            $activeCustomers[] =
                $customer;
        }

        $brandId =
            BrandContext::current()->getBrandId();

        $products =
            $this->productModel
                ->getActiveProducts(
                    $brandId
                        ? (int) $brandId
                        : null
                );

        $branches = $this->factorAuthorizedBranchOptions();

        return array(
            'customers' =>
                $activeCustomers,

            'products' =>
                $products,

            'branches' =>
                $branches,

            'priorities' =>
                array(
                    'Critical',
                    'High',
                    'Medium',
                    'Low'
                ),

            'default_priority' =>
                (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium'),

            'sources' =>
                array(
                    'Internal',
                    'Portal',
                    'Email',
                    'Phone',
                    'Chat',
                    'API'
                )
        );
    }

    /**
     * Only known, Factor-verified BH values with an active customer_support
     * module grant may be offered in staff ticket selectors. This does not
     * claim to enumerate all Factor branch masters.
     *
     * @return array
     */
    protected function factorAuthorizedBranchOptions()
    {
        $branches = array();
        try {
            $br = BrandContext::current()->getFactorBrandCode();
            $client = new FactorModuleAuthHttpClient();
            $actor = $client->currentFactorUserId();
            if ($br === '' || $actor <= 0) {
                return array();
            }
            foreach ((new BranchResolver())->findByBrandId($br, true) as $branch) {
                $bh = OrganizationId::normalizeBranch(isset($branch['id']) ? $branch['id'] : '');
                if ($bh === '' || $bh === 'all') {
                    continue;
                }
                $check = $client->checkModuleAccess($actor, $br, $bh, 'customer_support');
                if (empty($check['ok']) || empty($check['allowed'])) {
                    continue;
                }
                $branches[] = array(
                    'id' => $bh,
                    'name' => isset($branch['name']) ? (string) $branch['name'] : $bh,
                    'branch_code' => isset($branch['branch_code']) ? (string) $branch['branch_code'] : $bh,
                    'is_head_office' => !empty($branch['is_head_office'])
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Factor branch option lookup failed: ' . $e->getMessage());
        }
        return $branches;
    }

    /**
     * Create Ticket.
     */
    public function createTicket(
        array $data
    ) {
        if (!$this->isReady()) {
            return array(
                'success' =>
                    false,

                'message' =>
                    'Ticket persistence is not installed yet. Create the cs_tickets table first.'
            );
        }

        $customerId =
            isset($data['customer_id'])
                ? (int) $data['customer_id']
                : 0;

        $productId =
            isset($data['product_id'])
                ? (int) $data['product_id']
                : 0;

        $subject =
            isset($data['subject'])
                ? trim(
                    (string) $data['subject']
                )
                : '';

        $description =
            isset($data['description'])
                ? trim(
                    (string) $data['description']
                )
                : '';

        $settings = new SettingsService();
        $priority =
            isset($data['priority']) && trim((string) $data['priority']) !== ''
                ? trim((string) $data['priority'])
                : (string) $settings->get('tickets', 'default_priority', 'Medium');

        $source =
            isset($data['source']) && trim((string) $data['source']) !== ''
                ? trim((string) $data['source'])
                : 'Internal';

        $requesterId = 0;
        if (isset($data['requester_factor_user_id']) && trim((string) $data['requester_factor_user_id']) !== '') {
            $requesterText = trim((string) $data['requester_factor_user_id']);
            if (!preg_match('/^[1-9][0-9]*$/', $requesterText)) {
                return array(
                    'success' => false,
                    'message' => 'The internal requester is not valid.'
                );
            }
            $requesterId = (int) $requesterText;
        }

        if ($customerId > 0 && $requesterId > 0) {
            return array(
                'success' => false,
                'message' => 'The ticket requester is ambiguous.'
            );
        }

        if ($customerId <= 0 && $requesterId <= 0) {
            return array(
                'success' => false,
                'message' =>
                    'Please select a customer.'
            );
        }

        $internalRequester = null;
        if ($requesterId > 0) {
            $internalRequester = (new InternalRequesterResolver())->resolve($requesterId);
            if (empty($internalRequester['ok'])) {
                return array(
                    'success' => false,
                    'message' => isset($internalRequester['message'])
                        ? (string) $internalRequester['message']
                        : 'The internal requester was not found or cannot sign in.'
                );
            }
        }

        if ($productId <= 0) {
            return array(
                'success' => false,
                'message' =>
                    'Please select a product.'
            );
        }

        if ($subject === '') {
            return array(
                'success' => false,
                'message' =>
                    'Ticket subject is required.'
            );
        }

        if (
            strlen($subject) > 255
        ) {
            return array(
                'success' => false,
                'message' =>
                    'Ticket subject cannot exceed 255 characters.'
            );
        }

        if ($description === '') {
            return array(
                'success' => false,
                'message' =>
                    'Please enter the customer issue or request.'
            );
        }

        $allowedPriorities =
            array(
                'Critical',
                'High',
                'Medium',
                'Low'
            );

        if (
            !in_array(
                $priority,
                $allowedPriorities,
                true
            )
        ) {
            return array(
                'success' => false,
                'message' =>
                    'Invalid ticket priority.'
            );
        }

        $allowedSources =
            array(
                'Internal',
                'Portal',
                'Email',
                'Phone',
                'Chat',
                'API'
            );

        if (
            !in_array(
                $source,
                $allowedSources,
                true
            )
        ) {
            return array(
                'success' => false,
                'message' =>
                    'Invalid ticket source.'
            );
        }

        $customer = null;
        if ($requesterId <= 0) {
            $customer =
                $this->customerModel
                    ->getTenantCustomerById(
                        $customerId
                    );

            if (!$customer) {
                return array(
                    'success' => false,

                    'message' =>
                        'The selected customer does not belong to the current Customer Support tenant.'
                );
            }

            if (
                isset($customer['status'])
                && strtolower(
                    trim(
                        (string) $customer['status']
                    )
                ) !== 'active'
            ) {
                return array(
                    'success' => false,

                    'message' =>
                        'Tickets cannot be created for an inactive customer.'
                );
            }
        }

        $product =
            $this->productModel
                ->getProductById(
                    $productId
                );

        if (!$product) {
            return array(
                'success' => false,

                'message' =>
                    'The selected product could not be found.'
            );
        }

        $brandId =
            BrandContext::current()->getBrandId();

        /*
         * Allow:
         *
         * current brand product
         * OR
         * global product where brand_id is NULL
         */
        if (
            $brandId
            && array_key_exists(
                'support_brand_id',
                $product
            )
            && $product['workspace_id'] !== null
            && $product['workspace_id'] !== ''
            && (int) $product['workspace_id']
                !== (int) $brandId
        ) {
            return array(
                'success' => false,

                'message' =>
                    'The selected product does not belong to the current brand.'
            );
        }

        if (
            isset($product['status'])
            && strtolower(
                trim(
                    (string) $product['status']
                )
            ) !== 'active'
        ) {
            return array(
                'success' => false,

                'message' =>
                    'The selected product is inactive.'
            );
        }

        $requestedBranchId = array_key_exists('branch_id', $data)
            ? $data['branch_id']
            : null;
        $branchValidation = (new BranchValidationService())->validateWritableBranch(
            (int) $brandId,
            $requestedBranchId,
            $this->getCurrentUserId()
        );
        if (empty($branchValidation['ok'])) {
            return array(
                'success' => false,
                'message' => isset($branchValidation['message'])
                    ? (string) $branchValidation['message']
                    : 'Invalid or unauthorized branch for this ticket.'
            );
        }
        $validatedBranchId = isset($branchValidation['branch_id'])
            ? $branchValidation['branch_id']
            : null;

        try {
            /*
             * Integration MODULE credentials authenticate the workspace, not a
             * staff session. They do not carry branch-admin actorScope. Treat
             * API + integration_context creates as workspace-wide writes so
             * company-registered products can open tickets without inventing
             * a staff identity.
             */
            $integrationApiCreate = strcasecmp((string) $source, 'API') === 0
                && !empty($data['integration_context'])
                && is_array($data['integration_context']);

            $branchAdmin = new BranchAdministrationService($this->authorizationService);
            $actorScope = $branchAdmin->actorScope();
            if ($integrationApiCreate) {
                // Workspace already resolved by BrandContext from the credential.
            } elseif (empty($actorScope['company_wide'])) {
                $validatedBh = OrganizationId::normalizeBranch($validatedBranchId);
                if ($validatedBh === '' || $validatedBh === 'all') {
                    if (count($actorScope['branch_ids']) === 1) {
                        $validatedBranchId = (string) $actorScope['branch_ids'][0];
                    } else {
                        return array(
                            'success' => false,
                            'message' => 'Select an authorized branch for this ticket.'
                        );
                    }
                } else {
                    $validatedBranchId = $validatedBh;
                }
                $branchAdmin->requireManageBranch($validatedBranchId);
            } elseif ($validatedBranchId !== null) {
                $validatedBh = OrganizationId::normalizeBranch($validatedBranchId);
                if ($validatedBh !== '' && $validatedBh !== 'all') {
                    $validatedBranchId = $validatedBh;
                    $branchAdmin->requireManageBranch($validatedBranchId);
                }
            }
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }

        try {
            $created =
                $this->ticketModel
                    ->createTenantTicket(
                        array(
                            'customer_id' =>
                                $requesterId > 0 ? null : $customerId,

                            'requester_factor_user_id' =>
                                $requesterId > 0 ? $requesterId : null,

                            'customer_company_id' =>
                                (
                                    $requesterId <= 0
                                    && isset(
                                        $customer[
                                            'customer_company_id'
                                        ]
                                    )
                                    && (int) $customer[
                                        'customer_company_id'
                                    ] > 0
                                )
                                    ? (int) $customer[
                                        'customer_company_id'
                                    ]
                                    : null,

                            'product_id' =>
                                $productId,

                            'branch_id' =>
                                $validatedBranchId,

                            'customer_branch_id' =>
                                $requesterId > 0
                                    ? null
                                    : (
                                        array_key_exists('customer_branch_id', $data)
                                            ? $data['customer_branch_id']
                                            : null
                                    ),

                            'subject' =>
                                $subject,

                            'description' =>
                                $description,

                            'category' =>
                                isset($data['category'])
                                    ? trim((string) $data['category'])
                                    : '',

                            'priority' =>
                                $priority,

                            'status' =>
                                'New',

                            'source' =>
                                $source,

                            'created_by_id' =>
                                (
                                    isset($data['created_by_id'])
                                    && trim((string) $data['created_by_id']) !== ''
                                )
                                    ? (string) $data['created_by_id']
                                    : $this->getCurrentUserId()
                        )
                    );

            try {
                $this->slaService
                    ->initializeTicket(
                        $created['ticket_number']
                    );
            } catch (\Throwable $slaError) {
                log_message(
                    'error',
                    'Customer Support SLA Initialization Error ['
                    . $created['ticket_number']
                    . ']: '
                    . $slaError->getMessage()
                );
            }

            /*
             * Company acknowledgement: send to the customer when any ticket is
             * raised (Portal, Email, Phone, Chat, Internal). Mail failure must
             * never roll back ticket creation.
             */
            $ackResult = null;
            if ($requesterId <= 0 && empty($data['skip_email_acknowledgement'])) {
                try {
                    $ackResult = (new EmailChannelService())
                        ->sendNewTicketAcknowledgement(
                            (string) $created['ticket_number'],
                            array(
                                'customer' => $customer,
                                'subject' => $subject,
                                'description' => $description
                            )
                        );
                } catch (\Throwable $ackError) {
                    log_message(
                        'error',
                        'Customer Support Ticket Acknowledgement Error ['
                        . $created['ticket_number']
                        . ']: '
                        . $ackError->getMessage()
                    );
                }
            }

            $response = array(
                'success' =>
                    true,

                'message' =>
                    'Ticket created successfully.',

                'ticket_id' =>
                    $created['id'],

                'ticket_number' =>
                    $created['ticket_number']
            );

            if (is_array($ackResult)) {
                $response['acknowledgement'] = $ackResult;
                if (empty($ackResult['success']) && !empty($ackResult['message'])) {
                    $response['acknowledgement_warning'] = $ackResult['message'];
                }
            }

            $sourceModule = '';
            $recordType = '';
            if (!empty($data['integration_context']) && is_array($data['integration_context'])) {
                try {
                    $contextInput = $data['integration_context'];
                    $actor = isset($contextInput['actor']) && is_array($contextInput['actor'])
                        ? $contextInput['actor']
                        : array();
                    unset($contextInput['actor']);
                    $attached = (new IntegrationContextService())->attachToTicket(
                        (int) $created['id'],
                        $contextInput,
                        $actor
                    );
                    $sourceModule = isset($attached['source_module']) ? (string) $attached['source_module'] : '';
                    $recordType = isset($attached['record_type']) ? (string) $attached['record_type'] : '';
                    $recordId = isset($attached['record_id']) ? (string) $attached['record_id'] : '';
                    $response['integration_linked'] = $sourceModule !== ''
                        && (
                            empty($contextInput['record_id'])
                            || $recordId !== ''
                        );
                    try {
                        $this->ticketModel->recordTicketActivity(
                            (string) $created['ticket_number'],
                            'ticket.created_via_integration',
                            'Ticket created via ' . $sourceModule . ' integration.',
                            array(
                                'source_module' => $sourceModule,
                                'record_type' => $recordType
                            ),
                            isset($actor['created_by_id']) ? $actor['created_by_id'] : null
                        );
                    } catch (\Throwable $activityError) {
                    }
                } catch (\Throwable $contextError) {
                    $response['integration_linked'] = false;
                    log_message(
                        'error',
                        'Customer Support integration context attach failed ['
                        . $created['ticket_number']
                        . ']'
                    );
                }
            }

            AutomationService::dispatch(
                'ticket.created',
                (string) $created['ticket_number'],
                array(
                    'fields' => array(
                        'priority' => $priority,
                        'source' => $source,
                        'product_id' => $productId,
                        'customer_id' => $requesterId > 0 ? null : $customerId,
                        'requester_factor_user_id' => $requesterId > 0 ? $requesterId : null,
                        'source_module' => $sourceModule,
                        'record_type' => $recordType
                    )
                )
            );

            NotificationService::emit(
                'ticket.created',
                (string) $created['ticket_number'],
                array(
                    'message' => 'New ticket ' . $created['ticket_number'] . ' was created.'
                )
            );

            return $response;

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Ticket Create Error: '
                . $e->getMessage()
            );

            return array(
                'success' =>
                    false,

                'message' =>
                    $e->getMessage()
            );
        }
    }

    /**
     * Unscoped ticket load for the Build 18 API.
     * Callers must enforce module/user authorization afterwards.
     */
    public function getTicketForApi($ticketId)
    {
        if (!$this->isReady()) {
            return array();
        }

        $row = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
        if (!$row) {
            return array();
        }

        $ticket = $this->mapTicketRow($row);
        $assignment = $this->getTicketAssignment(
            isset($ticket['id']) ? $ticket['id'] : $ticketId
        );
        if (!empty($assignment)) {
            if (!empty($assignment['team'])) {
                $ticket['team'] = $assignment['team'];
            }
            if (!empty($assignment['agent'])) {
                $ticket['agent'] = $assignment['agent'];
            }
        }

        $ticket['ticket_number'] = isset($ticket['id']) ? (string) $ticket['id'] : (string) $ticketId;
        $ticket['created_at'] = isset($row['created_at']) ? (string) $row['created_at'] : '';
        $ticket['updated_at'] = isset($row['updated_at']) ? (string) $row['updated_at'] : '';
        $ticket['resolved_at'] = isset($row['resolved_at']) ? (string) $row['resolved_at'] : '';

        return $ticket;
    }

    /**
     * Public conversation only. Internal notes stay hidden.
     */
    public function getPublicConversationForApi($ticketId)
    {
        $row = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
        if (!$row) {
            return array();
        }

        return $this->buildConversation($ticketId, false, false);
    }

    /**
     * Ticket detail for interactive Support UI.
     * Applies AuthorizationService ticket data scope.
     */
    public function getTicketById(
        $ticketId
    ) {
        return $this->buildTicketDetail($ticketId, false);
    }

    /**
     * Trusted system/automation ticket detail.
     *
     * Brand-bounded via TicketModel BrandContext.
     * Does NOT apply interactive employee RBAC ticket scope.
     * Not for browser/controller bypass — AutomationService only.
     *
     * @param string $ticketId ticket_number
     * @return array
     */
    public function getTicketByIdForSystem(
        $ticketId
    ) {
        return $this->buildTicketDetail($ticketId, true);
    }

    /**
     * Shared ticket detail builder.
     *
     * @param string $ticketId
     * @param bool $forSystem true = brand-only; false = interactive RBAC scope
     * @return array
     */
    protected function buildTicketDetail(
        $ticketId,
        $forSystem
    ) {
        if (!$this->isReady()) {
            return array();
        }

        $scopeContext = $forSystem
            ? null
            : $this->authorizationService->getTicketScopeContext();

        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    $scopeContext
                );

        if (!$row) {
            return array();
        }

        if (!$forSystem) {
            $this->assertActorCanViewTicketBranch($row);
        }

        $ticket =
            $this->mapTicketRow(
                $row
            );

        $assignment =
            $this->getTicketAssignment(
                $ticketId
            );

        if (!empty($assignment)) {
            if (
                isset($assignment['team'])
                && trim(
                    (string) $assignment['team']
                ) !== ''
            ) {
                $ticket['team'] =
                    $assignment['team'];
            }

            if (
                isset($assignment['agent'])
                && trim(
                    (string) $assignment['agent']
                ) !== ''
            ) {
                $ticket['agent'] =
                    $assignment['agent'];
            }
        }

        $ticket['company'] =
            (
                isset($row['company_name'])
                && trim(
                    (string) $row['company_name']
                ) !== ''
            )
                ? (string) $row['company_name']
                : $ticket['customer'];

        if ($forSystem) {
            /*
             * System/automation callers need domain fields for routing and
             * mutations. Skip interactive conversation/activity hydration
             * (those re-enter AuthorizationService for UI).
             */
            $ticket['conversation'] = array();
            $ticket['activity'] = array();
            $ticket['sla'] = array(
                'configured' => false,
                'status' => 'System',
                'remaining' => ''
            );

            return $ticket;
        }

        try {
            if ($this->authorizationService->can('sla.view')) {
                $ticket['sla'] =
                    $this->slaService
                        ->getTicketSlaSummary(
                            $ticketId
                        );
            } else {
                $ticket['sla'] = array(
                    'configured' => false,
                    'status' => 'Hidden',
                    'remaining' => 'SLA visibility is not permitted for this role.'
                );
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA Detail Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            $ticket['sla'] = array(
                'configured' => false,
                'status' => 'Unavailable',
                'remaining' => 'SLA status could not be loaded.'
            );
        }

        $ticket['conversation'] =
            $this->getConversation(
                $ticketId
            );

        $ticket['activity'] =
            $this->getTicketActivityTimeline(
                $ticketId
            );

        return $ticket;
    }

    /**
     * Persistent assignment plus temporary
     * assignment metadata.
     */
    public function getTicketAssignment(
        $ticketId
    ) {
        $persistent = $this->ticketModel
            ->getPersistentAssignment(
                $ticketId
            );

        $assignments = session()->get(
            self::ASSIGNMENT_SESSION_KEY
        );

        $sessionAssignment = array();

        if (
            is_array($assignments) &&
            isset($assignments[$ticketId]) &&
            is_array($assignments[$ticketId])
        ) {
            $sessionAssignment = $assignments[$ticketId];
        }

        if (empty($persistent)) {
            return $sessionAssignment;
        }

        /*
         * Build 10D: assignment type and assignment rule are restored from the
         * permanent activity log first. Session metadata is only a backwards-
         * compatibility fallback for assignments made before this hardening.
         */
        $metadata = array();

        try {
            $metadata = $this->ticketModel
                ->getLatestTicketAssignmentMetadata(
                    $ticketId
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Assignment Metadata Read Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );
        }

        if (
            isset($metadata['assignment_type']) &&
            trim((string) $metadata['assignment_type']) !== ''
        ) {
            $persistent['assignment_type'] =
                (string) $metadata['assignment_type'];
        }

        if (
            isset($metadata['assignment_rule']) &&
            trim((string) $metadata['assignment_rule']) !== ''
        ) {
            $persistent['assignment_rule'] =
                (string) $metadata['assignment_rule'];
        }

        if (!empty($metadata['activity_created_at'])) {
            $persistent['assigned_at'] =
                $metadata['activity_created_at'];
        }

        foreach (
            array(
                'assignment_type',
                'assignment_rule',
                'assigned_at'
            ) as $key
        ) {
            if (
                !isset($persistent[$key]) &&
                isset($sessionAssignment[$key])
            ) {
                $persistent[$key] =
                    $sessionAssignment[$key];
            }
        }

        if (!isset($persistent['assignment_type'])) {
            $persistent['assignment_type'] = 'Persistent';
        }

        if (!isset($persistent['assignment_rule'])) {
            $persistent['assignment_rule'] = 'database';
        }

        return $persistent;
    }

    /**
     * Assign / Reassign Ticket.
     *
     * $agentId is cs_team_members.id.
     *
     * TicketModel resolves that member row to
     * cs_people.id before writing:
     *
     * cs_tickets.assigned_person_id
     */
    public function assignTicket(
        $ticketId,
        $agentId,
        $agentName,
        $teamName,
        $assignmentType = 'Manual',
        $assignmentRule = 'manual'
    ) {
        return $this->persistTicketAssignment(
            $ticketId,
            $agentId,
            $agentName,
            $teamName,
            $assignmentType,
            $assignmentRule,
            false
        );
    }

    /**
     * Trusted automation/system assignment persistence.
     * Same business rules as assignTicket(); brand-bounded ticket load
     * without interactive employee RBAC scope.
     *
     * @param string $ticketId
     * @param string|int $agentId
     * @param string $agentName
     * @param string $teamName
     * @param string $assignmentType
     * @param string $assignmentRule
     * @return bool
     */
    /**
     * Keep a ticket on a support team when no eligible agent can be selected.
     *
     * @param string $ticketNumber
     * @param int $teamId
     * @return bool
     */
    public function queueTicketForTeam($ticketNumber, $teamId)
    {
        return (bool) $this->ticketModel->persistTeamOnly(
            $ticketNumber,
            (int) $teamId,
            null,
            'Automation'
        );
    }

    public function assignTicketForSystem(
        $ticketId,
        $agentId,
        $agentName,
        $teamName,
        $assignmentType = 'Automatic',
        $assignmentRule = 'least_open'
    ) {
        return $this->persistTicketAssignment(
            $ticketId,
            $agentId,
            $agentName,
            $teamName,
            $assignmentType,
            $assignmentRule,
            true
        );
    }

    /**
     * Shared assignment persistence for interactive and automation paths.
     *
     * @param string $ticketId
     * @param string|int $agentId
     * @param string $agentName
     * @param string $teamName
     * @param string $assignmentType
     * @param string $assignmentRule
     * @param bool $forSystem
     * @return bool
     */
    protected function persistTicketAssignment(
        $ticketId,
        $agentId,
        $agentName,
        $teamName,
        $assignmentType,
        $assignmentRule,
        $forSystem
    ) {
        try {
            $this->lifecycleService
                ->assertTicketMutable(
                    $ticketId,
                    'change its assignment'
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Assignment Lifecycle Guard ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return false;
        }

        $ticket = $forSystem
            ? $this->getTicketByIdForSystem($ticketId)
            : $this->getTicketById($ticketId);

        if (empty($ticket)) {
            return false;
        }

        $previousPersonId = 0;
        try {
            $beforeAssign = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
            if ($beforeAssign && !empty($beforeAssign['assigned_person_id'])) {
                $previousPersonId = (int) $beforeAssign['assigned_person_id'];
            }
        } catch (\Throwable $e) {
            $previousPersonId = 0;
        }

        $oldAssignment =
            $this->getTicketAssignment(
                $ticketId
            );

        $oldAgent =
            (
                !empty($oldAssignment)
                && isset(
                    $oldAssignment['agent']
                )
            )
                ? (string) $oldAssignment[
                    'agent'
                ]
                : (
                    isset($ticket['agent'])
                        ? (string) $ticket[
                            'agent'
                        ]
                        : 'Unassigned'
                );

        $oldTeam =
            (
                !empty($oldAssignment)
                && isset(
                    $oldAssignment['team']
                )
            )
                ? (string) $oldAssignment[
                    'team'
                ]
                : (
                    isset($ticket['team'])
                        ? (string) $ticket[
                            'team'
                        ]
                        : 'Unassigned'
                );

        $agentId =
            trim(
                (string) $agentId
            );

        $agentName =
            trim(
                (string) $agentName
            );

        $teamName =
            trim(
                (string) $teamName
            );

        if (
            $agentId === ''
            || $agentName === ''
            || $teamName === ''
        ) {
            return false;
        }

        /*
         * Automation must not impersonate the portal customer as the
         * assigning actor. Null actor uses the project's system convention.
         */
        $actorUserId = $forSystem
            ? null
            : $this->getCurrentUserId();

        /*
         * Persist actual current assignment.
         */
        $persisted =
            $this->ticketModel
                ->persistAssignmentFromMember(
                    $ticketId,
                    $teamName,
                    $agentId,
                    $actorUserId
                );

        if (!$persisted) {
            return false;
        }

        $isReassignment =
            (
                $oldAgent !== ''
                && strcasecmp(
                    $oldAgent,
                    'Unassigned'
                ) !== 0
                && (
                    $oldAgent !== $agentName
                    || $oldTeam !== $teamName
                )
            );

        /*
         * Session now stores metadata only.
         */
        $assignments =
            session()->get(
                self::ASSIGNMENT_SESSION_KEY
            );

        if (!is_array($assignments)) {
            $assignments =
                array();
        }

        $persistentAssignment =
            $this->ticketModel
                ->getPersistentAssignment(
                    $ticketId
                );

        $assignments[$ticketId] =
            array(
                'ticket_id' =>
                    $ticketId,

                'team_id' =>
                    isset(
                        $persistentAssignment[
                            'team_id'
                        ]
                    )
                        ? $persistentAssignment[
                            'team_id'
                        ]
                        : null,

                /*
                 * cs_team_members.id
                 */
                'agent_id' =>
                    $agentId,

                /*
                 * cs_people.id
                 */
                'person_id' =>
                    isset(
                        $persistentAssignment[
                            'person_id'
                        ]
                    )
                        ? $persistentAssignment[
                            'person_id'
                        ]
                        : null,

                'agent' =>
                    $agentName,

                'team' =>
                    $teamName,

                'assignment_type' =>
                    $assignmentType,

                'assignment_rule' =>
                    $assignmentRule,

                'assigned_at' =>
                    date(
                        'Y-m-d H:i:s'
                    )
            );

        session()->set(
            self::ASSIGNMENT_SESSION_KEY,
            $assignments
        );

        /*
         * Persistent history.
         *
         * recordAssignmentHistory() handles its
         * own exceptions so a history failure
         * will not destroy a successful assignment.
         */
        if ($isReassignment) {
            $description =
                $oldAgent
                . ' → '
                . $agentName;

            if (
                $oldTeam !== ''
                && $oldTeam !== $teamName
            ) {
                $description =
                    $oldTeam
                    . ' / '
                    . $oldAgent
                    . ' → '
                    . $teamName
                    . ' / '
                    . $agentName;
            }

            $this->recordAssignmentHistory(
                $ticketId,
                'Ticket reassigned',
                $description,
                $assignmentType,
                $assignmentRule,
                $actorUserId,
                $forSystem ? 'Automation' : null
            );

            AutomationService::dispatch(
                'ticket.reassigned',
                (string) $ticketId,
                array()
            );

            NotificationService::emit(
                'ticket.reassigned',
                (string) $ticketId,
                array(
                    'previous_person_id' => $previousPersonId,
                    'message' => 'Ticket ' . $ticketId . ' was reassigned.'
                )
            );

        } else {
            $this->recordAssignmentHistory(
                $ticketId,
                'Ticket assigned',
                'Assigned to '
                . $agentName
                . ' in '
                . $teamName
                . '.',
                $assignmentType,
                $assignmentRule,
                $actorUserId,
                $forSystem ? 'Automation' : null
            );

            AutomationService::dispatch(
                'ticket.assigned',
                (string) $ticketId,
                array()
            );

            NotificationService::emit(
                'ticket.assigned',
                (string) $ticketId,
                array(
                    'message' => 'Ticket ' . $ticketId . ' was assigned to you.'
                )
            );
        }

        return true;
    }

    /**
     * Unassign Ticket.
     */
    public function unassignTicket(
        $ticketId
    ) {
        try {
            $this->lifecycleService
                ->assertTicketMutable(
                    $ticketId,
                    'change its assignment'
                );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Assignment Lifecycle Guard ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return false;
        }

        $ticket =
            $this->getTicketById(
                $ticketId
            );

        if (empty($ticket)) {
            return false;
        }

        $previousUnassignPersonId = 0;
        try {
            $beforeUnassign = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
            if ($beforeUnassign && !empty($beforeUnassign['assigned_person_id'])) {
                $previousUnassignPersonId = (int) $beforeUnassign['assigned_person_id'];
            }
        } catch (\Throwable $e) {
            $previousUnassignPersonId = 0;
        }

        $currentAssignment =
            $this->getTicketAssignment(
                $ticketId
            );

        $previousAgent =
            (
                !empty($currentAssignment)
                && isset(
                    $currentAssignment['agent']
                )
            )
                ? (string) $currentAssignment[
                    'agent'
                ]
                : (
                    isset($ticket['agent'])
                        ? (string) $ticket[
                            'agent'
                        ]
                        : 'Unassigned'
                );

        $previousTeam =
            (
                !empty($currentAssignment)
                && isset(
                    $currentAssignment['team']
                )
            )
                ? (string) $currentAssignment[
                    'team'
                ]
                : (
                    isset($ticket['team'])
                        ? (string) $ticket[
                            'team'
                        ]
                        : ''
                );

        if (
            $previousAgent === ''
            || strcasecmp(
                $previousAgent,
                'Unassigned'
            ) === 0
        ) {
            return false;
        }

        $cleared =
            $this->ticketModel
                ->clearPersistentAssignment(
                    $ticketId,
                    $this->getCurrentUserId()
                );

        if (!$cleared) {
            return false;
        }

        /*
         * Clear temporary session metadata.
         */
        $assignments =
            session()->get(
                self::ASSIGNMENT_SESSION_KEY
            );

        if (!is_array($assignments)) {
            $assignments =
                array();
        }

        if (
            isset(
                $assignments[$ticketId]
            )
        ) {
            unset(
                $assignments[$ticketId]
            );
        }

        session()->set(
            self::ASSIGNMENT_SESSION_KEY,
            $assignments
        );

        $description =
            $previousAgent
            . ' was removed from the ticket.';

        if (
            $previousTeam !== ''
            && strcasecmp(
                $previousTeam,
                'Unassigned'
            ) !== 0
        ) {
            $description .=
                ' Team queue: '
                . $previousTeam
                . '.';
        }

        $this->recordAssignmentHistory(
            $ticketId,
            'Ticket unassigned',
            $description,
            'Manual',
            'manual'
        );

        AutomationService::dispatch(
            'ticket.unassigned',
            (string) $ticketId,
            array()
        );

        NotificationService::emit(
            'ticket.unassigned',
            (string) $ticketId,
            array(
                'previous_person_id' => $previousUnassignPersonId,
                'message' => 'Ticket ' . $ticketId . ' was unassigned.'
            )
        );

        return true;
    }

    /**
     * Build 12: update ticket priority through the ticket domain service.
     *
     * @param string $ticketId ticket_number
     * @param string $priority
     * @param string $sourceLabel Automation|Macro|Manual
     * @return array
     */
    public function updatePriority(
        $ticketId,
        $priority,
        $sourceLabel = 'Manual'
    ) {
        return $this->updatePriorityInternal(
            $ticketId,
            $priority,
            $sourceLabel,
            false
        );
    }

    /**
     * Trusted automation priority update (brand-bounded, no interactive RBAC).
     *
     * @param string $ticketId
     * @param string $priority
     * @param string $sourceLabel
     * @return array
     */
    public function updatePriorityForSystem(
        $ticketId,
        $priority,
        $sourceLabel = 'Automation'
    ) {
        return $this->updatePriorityInternal(
            $ticketId,
            $priority,
            $sourceLabel,
            true
        );
    }

    /**
     * @param string $ticketId
     * @param string $priority
     * @param string $sourceLabel
     * @param bool $forSystem
     * @return array
     */
    protected function updatePriorityInternal(
        $ticketId,
        $priority,
        $sourceLabel,
        $forSystem
    ) {
        $ticketId = trim((string) $ticketId);
        $priority = trim((string) $priority);

        $allowed = array('Critical', 'High', 'Medium', 'Low');
        if (!in_array($priority, $allowed, true)) {
            return array(
                'success' => false,
                'message' => 'Invalid ticket priority.'
            );
        }

        try {
            $this->lifecycleService->assertTicketMutable(
                $ticketId,
                'change its priority'
            );
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage()
            );
        }

        $ticket = $forSystem
            ? $this->getTicketByIdForSystem($ticketId)
            : $this->getTicketById($ticketId);
        if (empty($ticket)) {
            return array(
                'success' => false,
                'message' => 'Ticket not found.'
            );
        }

        $fromPriority = isset($ticket['priority'])
            ? (string) $ticket['priority']
            : '';

        if (strcasecmp($fromPriority, $priority) === 0) {
            return array(
                'success' => true,
                'message' => 'Priority unchanged.',
                'from_priority' => $fromPriority,
                'to_priority' => $priority
            );
        }

        $internalId = isset($ticket['internal_id'])
            ? (int) $ticket['internal_id']
            : 0;

        if ($internalId <= 0) {
            return array(
                'success' => false,
                'message' => 'Ticket internal id is missing.'
            );
        }

        $brandId = (int) BrandContext::current()->getBrandId();
        $updated = $this->ticketModel->customerSupportDb()
            ->table('cs_tickets')
            ->where('id', $internalId)
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->update(array(
                'priority' => $priority,
                'updated_by_id' => $forSystem ? null : $this->getCurrentUserId(),
                'updated_at' => date('Y-m-d H:i:s')
            ));

        if (!$updated) {
            return array(
                'success' => false,
                'message' => 'Priority could not be updated.'
            );
        }

        try {
            $this->ticketModel->recordTicketActivity(
                $ticketId,
                'ticket.priority_changed',
                'Priority changed from '
                . $fromPriority
                . ' to '
                . $priority
                . ' ('
                . $sourceLabel
                . ').',
                array(
                    'from_priority' => $fromPriority,
                    'to_priority' => $priority,
                    'source' => $sourceLabel
                ),
                $forSystem ? null : $this->getCurrentUserId()
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Priority Activity Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );
        }

        AutomationService::dispatch(
            'ticket.priority_changed',
            $ticketId,
            array(
                'fields' => array('priority' => $priority),
                'from_priority' => $fromPriority,
                'to_priority' => $priority
            )
        );

        return array(
            'success' => true,
            'message' => 'Priority updated.',
            'from_priority' => $fromPriority,
            'to_priority' => $priority
        );
    }

    /**
     * Persist Assignment History.
     *
     * Uses TicketModel::recordTicketActivity()
     * and cs_activity_logs.
     *
     * IMPORTANT:
     * This method is deliberately non-blocking.
     *
     * Successful assignment must not fail just
     * because audit logging failed.
     */
    public function recordAssignmentHistory(
        $ticketId,
        $event,
        $description,
        $assignmentType = 'Manual',
        $assignmentRule = 'manual',
        $actorFactorUserId = false,
        $sourceLabel = null
    ) {
        $event =
            trim(
                (string) $event
            );

        $actionKey =
            'ticket.assigned';

        if (
            strcasecmp(
                $event,
                'Ticket reassigned'
            ) === 0
        ) {
            $actionKey =
                'ticket.reassigned';

        } elseif (
            strcasecmp(
                $event,
                'Ticket unassigned'
            ) === 0
        ) {
            $actionKey =
                'ticket.unassigned';
        }

        /*
         * false = interactive default (current session user).
         * null = system/automation (no impersonation).
         * string = explicit actor.
         */
        if ($actorFactorUserId === false) {
            $actorFactorUserId = $this->getCurrentUserId();
        }

        $metadata = array(
            'event' =>
                $event,

            'assignment_type' =>
                (string)
                $assignmentType,

            'assignment_rule' =>
                (string)
                $assignmentRule
        );

        if ($sourceLabel !== null && trim((string) $sourceLabel) !== '') {
            $metadata['source'] = (string) $sourceLabel;
        }

        try {
            return (bool)
                $this->ticketModel
                    ->recordTicketActivity(
                        $ticketId,
                        $actionKey,
                        $description,
                        $metadata,
                        $actorFactorUserId
                    );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Assignment History Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
                . ' | File: '
                . $e->getFile()
                . ' | Line: '
                . $e->getLine()
            );

            return false;
        }
    }

    /**
     * Get persistent Assignment History.
     */
    public function getAssignmentHistory(
        $ticketId
    ) {
        try {
            $rows =
                $this->ticketModel
                    ->getTicketAssignmentActivity(
                        $ticketId
                    );

        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Assignment History Read Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );

            return array();
        }

        if (
            !is_array($rows)
            || empty($rows)
        ) {
            return array();
        }

        $history =
            array();

        foreach ($rows as $row) {
            $metadata =
                array();

            if (
                !empty(
                    $row['metadata_json']
                )
            ) {
                $decoded =
                    json_decode(
                        $row['metadata_json'],
                        true
                    );

                if (
                    is_array($decoded)
                ) {
                    $metadata =
                        $decoded;
                }
            }

            $actionKey =
                isset($row['action_key'])
                    ? (string) $row[
                        'action_key'
                    ]
                    : '';

            if (
                isset($metadata['event'])
                && trim(
                    (string) $metadata['event']
                ) !== ''
            ) {
                $event =
                    (string) $metadata['event'];

            } elseif (
                $actionKey ===
                'ticket.reassigned'
            ) {
                $event =
                    'Ticket reassigned';

            } elseif (
                $actionKey ===
                'ticket.unassigned'
            ) {
                $event =
                    'Ticket unassigned';

            } else {
                $event =
                    'Ticket assigned';
            }

            $history[] =
                array(
                    'event' =>
                        $event,

                    'description' =>
                        isset($row['message'])
                            ? (string) $row[
                                'message'
                            ]
                            : '',

                    'assignment_type' =>
                        isset(
                            $metadata[
                                'assignment_type'
                            ]
                        )
                            ? (string) $metadata[
                                'assignment_type'
                            ]
                            : 'Manual',

                    'assignment_rule' =>
                        isset(
                            $metadata[
                                'assignment_rule'
                            ]
                        )
                            ? (string) $metadata[
                                'assignment_rule'
                            ]
                            : 'manual',

                    'actor' =>
                        !empty(
                            $row['actor_name']
                        )
                            ? (string) $row[
                                'actor_name'
                            ]
                            : null,

                    'time' =>
                        isset($row['created_at'])
                            ? $row['created_at']
                            : null
                );
        }

        return $history;
    }

    /**
     * Compatibility helper.
     *
     * Persistent audit history is deliberately
     * NOT deleted here.
     *
     * This only clears any old session history
     * left from the previous build.
     */
    public function clearAssignmentHistory(
        $ticketId
    ) {
        $history =
            session()->get(
                self::HISTORY_SESSION_KEY
            );

        if (!is_array($history)) {
            return true;
        }

        if (
            isset(
                $history[$ticketId]
            )
        ) {
            unset(
                $history[$ticketId]
            );
        }

        session()->set(
            self::HISTORY_SESSION_KEY,
            $history
        );

        return true;
    }

    /**
     * Clear temporary assignment metadata only.
     *
     * This does NOT clear cs_tickets assignment.
     * unassignTicket() handles the real DB update.
     */
    public function clearTicketAssignment(
        $ticketId
    ) {
        $assignments =
            session()->get(
                self::ASSIGNMENT_SESSION_KEY
            );

        if (!is_array($assignments)) {
            return true;
        }

        if (
            isset(
                $assignments[$ticketId]
            )
        ) {
            unset(
                $assignments[$ticketId]
            );
        }

        session()->set(
            self::ASSIGNMENT_SESSION_KEY,
            $assignments
        );

        return true;
    }

    /**
     * Current eFactor user for
     * Reply/Internal Note persistence.
     */
    protected function getConversationCurrentUserId()
    {
        return $this->getCurrentUserId();
    }

    /**
     * Conversation / Activity formatter.
     */
    protected function formatConversationTime(
        $value
    ) {
        return $this->formatDateTime(
            $value
        );
    }

    /**
     * Return permanent ticket conversation for support users.
     *
     * Includes Internal Notes and their attachments.
     */
    public function getConversation(
        $ticketId
    ) {
        return $this->buildConversation(
            $ticketId,
            $this->authorizationService
                ->can('ticket.view_internal_note'),
            true
        );
    }

    /**
     * Verify that a customer owns the ticket in the current tenant/brand.
     */
    public function customerOwnsTicket(
        $ticketId,
        $customerId
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    null
                );

        return (
            $row
            &&
            !empty($row['customer_id'])
            &&
            (int) $row['customer_id']
                === (int) $customerId
        );
    }


    /**
     * Return customer-visible conversation.
     *
     * Internal Notes and Internal Note attachments are always excluded.
     *
     * This method is ready for the customer portal build; a customer-facing
     * controller must still authenticate the customer before calling it.
     */
    public function getCustomerVisibleConversation(
        $ticketId,
        $customerId
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    null
                );

        if (
            !$row
            ||
            empty($row['customer_id'])
            ||
            (int) $row['customer_id']
                !== (int) $customerId
        ) {
            return array();
        }

        return $this->buildConversation(
            $ticketId,
            false,
            false
        );
    }

    /**
     * Build support/customer conversation.
     */
    protected function buildConversation(
        $ticketId,
        $includeInternal,
        $applyAuthorizationScope = true
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    $applyAuthorizationScope
                        ? $this->authorizationService->getTicketScopeContext()
                        : null
                );

        if (!$row) {
            return array();
        }

        $conversation =
            array();

        $description =
            isset($row['description'])
                ? trim(
                    (string) $row['description']
                )
                : '';

        /*
         * Initial customer issue.
         */
        if ($description !== '') {
            $openingRequesterId = isset($row['requester_factor_user_id'])
                ? (int) $row['requester_factor_user_id']
                : 0;
            if ($openingRequesterId > 0 && (empty($row['customer_id']) || (int) $row['customer_id'] <= 0)) {
                $openingRequester = (new InternalRequesterResolver())->resolve($openingRequesterId);
                $customerName = !empty($openingRequester['display_name'])
                    ? (string) $openingRequester['display_name']
                    : 'Internal E-Factor User';
            } else {
            $customerName =
                (
                    isset($row['customer_name'])
                    && trim(
                        (string) $row[
                            'customer_name'
                        ]
                    ) !== ''
                )
                    ? trim(
                        (string) $row[
                            'customer_name'
                        ]
                    )
                    : (
                        isset($row['company_name'])
                        && trim(
                            (string) $row[
                                'company_name'
                            ]
                        ) !== ''
                            ? trim(
                                (string) $row[
                                    'company_name'
                                ]
                            )
                            : 'Customer'
                    );
            }

            $conversation[] =
                array(
                    'id' =>
                        null,

                    'type' =>
                        'customer',

                    'name' =>
                        $customerName,

                    'time' =>
                        $this->formatConversationTime(
                            isset(
                                $row['created_at']
                            )
                                ? $row['created_at']
                                : null
                        ),

                    'message' =>
                        $description,

                    'attachments' =>
                        array()
                );
        }

        $attachmentsByMessage =
            $this->attachmentService
                ->getGroupedForTicket(
                    $ticketId,
                    $includeInternal,
                    $includeInternal
                        ? 'support'
                        : 'customer'
                );

        /*
         * Permanent replies and notes.
         */
        $messages =
            $this->ticketModel
                ->getTicketMessages(
                    $ticketId
                );

        foreach ($messages as $message) {
            $isInternal =
                !empty(
                    $message['is_internal']
                );

            if (
                !$includeInternal
                &&
                $isInternal
            ) {
                continue;
            }

            $senderType =
                isset(
                    $message['sender_type']
                )
                    ? strtolower(
                        trim(
                            (string)
                            $message[
                                'sender_type'
                            ]
                        )
                    )
                    : 'agent';

            if ($isInternal) {
                $type =
                    'internal';

            } elseif (
                $senderType === 'customer'
            ) {
                $type =
                    'customer';

            } else {
                $type =
                    'agent';
            }

            if (
                $type === 'customer'
                &&
                isset($row['customer_name'])
                &&
                trim(
                    (string) $row[
                        'customer_name'
                    ]
                ) !== ''
            ) {
                $senderName =
                    trim(
                        (string) $row[
                            'customer_name'
                        ]
                    );

            } else {
                $senderName =
                    !empty(
                        $message['sender_name']
                    )
                        ? (string) $message[
                            'sender_name'
                        ]
                        : (
                            $isInternal
                                ? 'Support Team'
                                : (
                                    $type === 'customer'
                                        ? 'Customer'
                                        : 'Support Agent'
                                )
                        );
            }

            $messageId =
                isset($message['id'])
                    ? (int) $message['id']
                    : 0;

            $conversation[] =
                array(
                    'id' =>
                        $messageId,

                    'type' =>
                        $type,

                    'name' =>
                        $senderName,

                    'time' =>
                        $this->formatConversationTime(
                            isset(
                                $message['created_at']
                            )
                                ? $message['created_at']
                                : null
                        ),

                    'message' =>
                        isset(
                            $message['body']
                        )
                            ? (string) $message[
                                'body'
                            ]
                            : '',

                    'attachments' =>
                        (
                            $messageId > 0
                            &&
                            isset(
                                $attachmentsByMessage[
                                    $messageId
                                ]
                            )
                        )
                            ? $attachmentsByMessage[
                                $messageId
                            ]
                            : array()
                );
        }

        return $conversation;
    }

    /**
     * Return permanent ticket Activity timeline.
     */
    public function getTicketActivityTimeline(
        $ticketId,
        $unscoped = false
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    $unscoped ? null : $this->authorizationService->getTicketScopeContext()
                );

        if (!$row) {
            return array();
        }

        $source =
            (
                isset($row['source'])
                && trim(
                    (string) $row['source']
                ) !== ''
            )
                ? (string) $row['source']
                : 'Portal';

        $activity =
            array(
                array(
                    'event' =>
                        'Ticket created',

                    'description' =>
                        $this->createdFromDescription($row, $source),

                    'time' =>
                        $this->formatConversationTime(
                            isset(
                                $row['created_at']
                            )
                                ? $row['created_at']
                                : null
                        )
                )
            );

        $rows =
            $this->ticketModel
                ->getTicketActivityRows(
                    $ticketId
                );

        foreach ($rows as $activityRow) {
            $activityType =
                isset(
                    $activityRow[
                        'activity_type'
                    ]
                )
                    ? (string) $activityRow[
                        'activity_type'
                    ]
                    : 'activity';

            if (
                $activityType ===
                'ticket.reply_added'
            ) {
                $event =
                    'Reply added';

            } elseif (
                $activityType ===
                'ticket.customer_reply_added'
            ) {
                $event =
                    'Customer reply added';

            } elseif (
                $activityType ===
                'ticket.internal_note_added'
            ) {
                $event =
                    'Internal note added';

            } elseif (
                $activityType ===
                'ticket.status_changed'
            ) {
                $event =
                    'Status changed';

            } elseif (
                $activityType ===
                'ticket.resolved'
            ) {
                $event =
                    'Ticket resolved';

            } elseif (
                $activityType ===
                'ticket.closed'
            ) {
                $event =
                    'Ticket closed';

            } elseif (
                $activityType ===
                'ticket.escalated'
            ) {
                $event =
                    'Ticket escalated';

            } elseif (
                $activityType ===
                'ticket.reopened'
            ) {
                $event =
                    'Ticket reopened';

            } else {
                $event =
                    str_replace(
                        array(
                            'ticket.',
                            '_'
                        ),
                        array(
                            '',
                            ' '
                        ),
                        $activityType
                    );

                $event =
                    ucwords(
                        $event
                    );
            }

            $description =
                isset(
                    $activityRow['description']
                )
                    ? (string) $activityRow[
                        'description'
                    ]
                    : '';

            $metadata = array();
            if (
                !empty($activityRow['metadata_json'])
                && is_string($activityRow['metadata_json'])
            ) {
                $decoded = json_decode($activityRow['metadata_json'], true);
                if (is_array($decoded)) {
                    $metadata = $decoded;
                }
            }

            if ($activityType === 'ticket.escalated') {
                $fromTeam = isset($metadata['from_team_name'])
                    ? trim((string) $metadata['from_team_name'])
                    : '';
                $toTeam = isset($metadata['to_team_name'])
                    ? trim((string) $metadata['to_team_name'])
                    : '';
                $origin = isset($metadata['origin'])
                    ? strtolower(trim((string) $metadata['origin']))
                    : '';
                $reason = isset($metadata['reason'])
                    ? trim((string) $metadata['reason'])
                    : '';
                $originLabel = $origin === 'automatic'
                    ? 'Automatic'
                    : ($origin === 'manual' ? 'Manual' : '');

                $parts = array();
                if ($fromTeam !== '' || $toTeam !== '') {
                    $parts[] = ($fromTeam !== '' ? $fromTeam : 'Previous team')
                        . ' → '
                        . ($toTeam !== '' ? $toTeam : 'Destination team');
                }
                if ($originLabel !== '') {
                    $parts[] = $originLabel . ' escalation';
                }
                if ($reason !== '') {
                    $parts[] = 'Reason: ' . $reason;
                }
                if (!empty($parts)) {
                    $description = implode('. ', $parts) . '.';
                }

                if ($originLabel !== '') {
                    $event = 'Ticket escalated (' . $originLabel . ')';
                }
            }

            $actorName = !empty($activityRow['actor_name'])
                ? (string) $activityRow['actor_name']
                : '';
            if ($actorName !== '') {
                $description .=
                    (
                        $description !== ''
                            ? ' '
                            : ''
                    )
                    . 'By '
                    . $actorName
                    . '.';
            } elseif (
                $activityType === 'ticket.escalated'
                && isset($metadata['origin'])
                && strtolower((string) $metadata['origin']) === 'automatic'
            ) {
                $description .=
                    (
                        $description !== ''
                            ? ' '
                            : ''
                    )
                    . 'By Automation.';
            }

            $activity[] =
                array(
                    'event' =>
                        $event,

                    'description' =>
                        $description,

                    'time' =>
                        $this->formatConversationTime(
                            isset(
                                $activityRow[
                                    'created_at'
                                ]
                            )
                                ? $activityRow[
                                    'created_at'
                                ]
                                : null
                        ),
                    'activity_type' => $activityType,
                    'origin' => isset($metadata['origin'])
                        ? (string) $metadata['origin']
                        : '',
                    'from_team' => isset($metadata['from_team_name'])
                        ? (string) $metadata['from_team_name']
                        : '',
                    'to_team' => isset($metadata['to_team_name'])
                        ? (string) $metadata['to_team_name']
                        : '',
                    'reason' => isset($metadata['reason'])
                        ? (string) $metadata['reason']
                        : '',
                    'actor' => $actorName
                );
        }

        return $activity;
    }

    /**
     * Save public Agent Reply with optional attachments.
     *
     * $files may be a CodeIgniter UploadedFile or an array of UploadedFile
     * objects. An attachment-only reply is allowed.
     */
    public function addReply(
        $ticketId,
        $message,
        $files = array()
    ) {
        $result =
            $this->createMessageWithAttachments(
                $ticketId,
                $message,
                false,
                'Agent',
                $files,
                $this->getConversationCurrentUserId()
            );

        /*
         * Build 13: a public Agent reply satisfies First Response and closes a
         * running Next Response cycle. Internal notes never reach this path.
         */
        try {
            $this->slaService
                ->markAgentPublicReply(
                    $ticketId
                );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA First Response Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );
        }

        /*
         * Build 11 Email Channel:
         * public agent replies are queued for email delivery when an active
         * outbound support mailbox exists. A mail problem must never roll back
         * the already-saved support conversation.
         */
        try {
            if (!empty($result['message_id'])) {
                (new \App\Services\CustomerSupport\EmailChannelService())
                    ->queueAgentReply(
                        $ticketId,
                        (int) $result['message_id'],
                        $message
                    );
            }
        } catch (\Throwable $emailError) {
            log_message(
                'error',
                'Customer Support Email Queue Error ['
                . $ticketId
                . ']: '
                . $emailError->getMessage()
            );
        }

        AutomationService::dispatch(
            'ticket.agent_replied',
            (string) $ticketId,
            array()
        );

        NotificationService::emit(
            'ticket.agent_replied',
            (string) $ticketId,
            array(
                'message_id' => isset($result['message_id']) ? $result['message_id'] : null,
                'message' => 'An agent replied on ' . $ticketId . '.'
            )
        );

        return $result;
    }

    /**
     * Save Internal Note with optional attachments.
     *
     * Internal Note attachments remain support-only because customer-visible
     * conversation/attachment methods explicitly exclude is_internal = 1.
     */
    public function addInternalNote(
        $ticketId,
        $message,
        $files = array()
    ) {
        return $this->addInternalNoteInternal(
            $ticketId,
            $message,
            $files,
            false
        );
    }

    /**
     * Trusted automation internal note (brand-bounded).
     * Does not attribute the note to the portal customer session.
     *
     * @param string $ticketId
     * @param string $message
     * @param array $files
     * @return array
     */
    public function addInternalNoteForSystem(
        $ticketId,
        $message,
        $files = array()
    ) {
        return $this->addInternalNoteInternal(
            $ticketId,
            $message,
            $files,
            true
        );
    }

    /**
     * @param string $ticketId
     * @param string $message
     * @param array $files
     * @param bool $forSystem
     * @return array
     */
    protected function addInternalNoteInternal(
        $ticketId,
        $message,
        $files,
        $forSystem
    ) {
        $result = $this->createMessageWithAttachments(
            $ticketId,
            $message,
            true,
            'Agent',
            $files,
            $forSystem ? null : $this->getConversationCurrentUserId(),
            null,
            $forSystem
        );

        if ($forSystem) {
            return $result;
        }

        try {
            $mentionIds = (new MentionService())->extractPersonIds($message);
            if (!empty($mentionIds)) {
                $raw = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
                $ticketPk = $raw && !empty($raw['internal_id'])
                    ? (int) $raw['internal_id']
                    : ($raw && !empty($raw['id']) ? (int) $raw['id'] : 0);
                $actor = $this->authorizationService->getCurrentContext();
                $actorPerson = isset($actor['person']['id']) ? (int) $actor['person']['id'] : 0;
                (new MentionService())->recordAndNotify(
                    (string) $ticketId,
                    $ticketPk,
                    isset($result['message_id']) ? $result['message_id'] : null,
                    $mentionIds,
                    $actorPerson,
                    $this->getConversationCurrentUserId()
                );
            }
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support mention hook failed: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Customer Reply backend with optional screenshot/file attachments.
     *
     * IMPORTANT:
     * This service method enforces ticket/customer ownership but should only
     * be called by a future authenticated customer-portal controller.
     */
    public function addCustomerReply(
        $ticketId,
        $customerId,
        $message,
        $files = array()
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    null
                );

        if (
            !$row
            ||
            empty($row['customer_id'])
            ||
            (int) $row['customer_id']
                !== (int) $customerId
        ) {
            throw new \RuntimeException(
                'Customer is not authorized for this ticket.'
            );
        }

        return $this->dispatchCustomerReplied(
            $ticketId,
            $this->createMessageWithAttachments(
                $ticketId,
                $message,
                false,
                'Customer',
                $files,
                'CUSTOMER:'
                . (int) $customerId
            )
        );
    }

    /**
     * Build 11 inbound email customer reply.
     *
     * Uses the same ownership/lifecycle protections as portal replies but
     * records the message source as Email.
     */
    public function addEmailCustomerReply(
        $ticketId,
        $customerId,
        $message
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    null
                );

        if (
            !$row
            ||
            empty($row['customer_id'])
            ||
            (int) $row['customer_id'] !== (int) $customerId
        ) {
            throw new \RuntimeException(
                'Customer is not authorized for this ticket.'
            );
        }

        return $this->dispatchCustomerReplied(
            $ticketId,
            $this->createMessageWithAttachments(
                $ticketId,
                $message,
                false,
                'Customer',
                array(),
                'EMAIL:' . (int) $customerId,
                'Email'
            )
        );
    }

    /**
     * Return one customer-visible attachment after verifying ticket ownership.
     */
    public function getCustomerAuthorizedAttachment(
        $ticketId,
        $attachmentId,
        $customerId
    ) {
        $row =
            $this->ticketModel
                ->getTenantTicketByNumber(
                    $ticketId,
                    null
                );

        if (
            !$row
            ||
            empty($row['customer_id'])
            ||
            (int) $row['customer_id']
                !== (int) $customerId
        ) {
            return null;
        }

        return $this->attachmentService
            ->getAuthorizedAttachment(
                $ticketId,
                $attachmentId,
                false
            );
    }



    /**
     * Build Customer Portal create-ticket options.
     *
     * Build 10B uses the active Customer Support product catalogue. The
     * product list is intentionally centralized here so a future subscription
     * entitlement adapter can filter it without changing portal controllers or
     * views.
     */
    public function getPortalCreateOptions(array $portalContext)
    {
        $brandId = BrandContext::current()->getBrandId();

        $products = $this->productModel->getActiveProducts(
            $brandId ? (int) $brandId : null
        );

        $attachmentPolicy = (new TicketAttachmentService())->policy();

        return array(
            'products' => $products,
            'priorities' => array('Critical', 'High', 'Medium', 'Low'),
            'default_priority' => (string) (new SettingsService())->get('tickets', 'default_priority', 'Medium'),
            'attachment_max_mb' => (int) $attachmentPolicy['http_mb'],
            'attachment_max_count' => (int) $attachmentPolicy['max_files'],
            'attachment_total_mb' => (int) $attachmentPolicy['total_mb'],
            'entitlement_filter_applied' => false,
            'factor_brand_id' => isset($portalContext['factor_brand_id'])
                ? (int) $portalContext['factor_brand_id']
                : null
        );
    }

    /**
     * Effective portal visibility.
     *
     * Without a requested view, dashboard and direct access use the effective
     * shared scope. The ticket list stays on own tickets unless view=company
     * or view=branch matches that effective scope. Disabling shared tickets
     * forces those views to OWN and does not rewrite the stored identity.
     *
     * @param array $portalContext
     * @param string|null $requestedView
     * @return array
     */
    protected function resolvePortalVisibility(array $portalContext, $requestedView = null)
    {
        $access = new CustomerPortalAccessService();
        $storedScope = isset($portalContext['access_scope'])
            ? $portalContext['access_scope']
            : 'OWN';
        $sharedEnabled = (bool) (new SettingsService())->get('portal', 'company_tickets', 1);
        $role = isset($portalContext['effective_role']) ? (string) $portalContext['effective_role'] : '';
        if ($role === 'COMPANY_OWNER') {
            $effective = 'COMPANY';
        } elseif (isset($portalContext['effective_access_scope'])) {
            $effective = (new CustomerPortalAccessService())->normalizeScope($portalContext['effective_access_scope']);
        } else {
            $effective = (new CustomerPortalAccessService())->getEffectiveVisibilityScope($storedScope, $sharedEnabled);
        }

        $supportBrandId = isset($portalContext['support_brand_id'])
            ? (int) $portalContext['support_brand_id']
            : 0;
        if ($supportBrandId <= 0) {
            try {
                $supportBrandId = (int) BrandContext::current()->getBrandId();
            } catch (\Throwable $e) {
                $supportBrandId = 0;
            }
        }

        $identityId = isset($portalContext['identity_mapping_id'])
            ? (int) $portalContext['identity_mapping_id']
            : 0;

        $branchIds = array();
        if ($effective === 'BRANCH' && $supportBrandId > 0 && $identityId > 0) {
            $branchIds = $access->getAllowedCustomerBranchIds($supportBrandId, $identityId);
        }

        $scope = $effective;
        $view = 'mine';

        if ($requestedView !== null) {
            $requestedView = strtolower(trim((string) $requestedView));
            if ($requestedView === 'company' && $effective === 'COMPANY') {
                $scope = 'COMPANY';
                $view = 'company';
            } elseif ($requestedView === 'branch' && $effective === 'BRANCH') {
                $scope = 'BRANCH';
                $view = 'branch';
            } else {
                $scope = 'OWN';
                $view = 'mine';
            }
        } elseif ($effective === 'COMPANY') {
            $view = 'company';
        } elseif ($effective === 'BRANCH') {
            $view = 'branch';
        }

        if ($scope !== 'BRANCH') {
            $branchIds = array();
        } elseif (empty($branchIds)) {
            $scope = 'OWN';
            $view = 'mine';
        }

        return array(
            'scope' => $scope,
            'view' => $view,
            'customer_branch_ids' => $branchIds,
            'can_view_company' => $effective === 'COMPANY',
            'can_view_branch' => $effective === 'BRANCH' && !empty($branchIds)
        );
    }

    /**
     * @param array $portalContext
     * @param string $requestedView
     * @return array
     */
    protected function resolvePortalListScope(array $portalContext, $requestedView)
    {
        return $this->resolvePortalVisibility($portalContext, $requestedView);
    }

    /**
     * Return a paginated Customer Portal ticket queue.
     */
    public function getPortalTickets(
        array $portalContext,
        array $filters = array(),
        $page = 1,
        $perPage = 25,
        $requestedView = 'mine'
    ) {
        $page = max(1, (int) $page);
        $perPage = max(10, min(100, (int) $perPage));

        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalListScope($portalContext, $requestedView);

        $total = $this->ticketModel->countPortalTickets(
            $customerId,
            $companyId,
            $visibility['scope'],
            $filters,
            $visibility['customer_branch_ids']
        );

        $offset = ($page - 1) * $perPage;
        $rows = $this->ticketModel->getPortalTickets(
            $customerId,
            $companyId,
            $visibility['scope'],
            $filters,
            $perPage,
            $offset,
            $visibility['customer_branch_ids']
        );

        $tickets = array();
        foreach ($rows as $row) {
            $tickets[] = $this->mapPortalTicketRow($row, $customerId);
        }
        $tickets = $this->decoratePortalCustomerBranches($tickets, $portalContext);

        return array(
            'tickets' => $tickets,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $total > 0
                ? (int) ceil($total / $perPage)
                : 1,
            'view' => $visibility['view'],
            'can_view_company' => !empty($visibility['can_view_company']),
            'can_view_branch' => !empty($visibility['can_view_branch'])
        );
    }

    /**
     * Dashboard data for an outside-company Customer Support user.
     */
    public function getPortalDashboard(array $portalContext)
    {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalVisibility($portalContext);

        $stats = $this->ticketModel->getPortalTicketStats(
            $customerId,
            $companyId,
            $visibility['scope'],
            $visibility['customer_branch_ids']
        );

        $rows = $this->ticketModel->getPortalTickets(
            $customerId,
            $companyId,
            $visibility['scope'],
            array(),
            6,
            0,
            $visibility['customer_branch_ids']
        );

        $recent = array();
        foreach ($rows as $row) {
            $recent[] = $this->mapPortalTicketRow($row, $customerId);
        }

        return array(
            'stats' => $stats,
            'recent_tickets' => $recent,
            'scope' => $visibility['scope'],
            'can_view_company' => !empty($visibility['can_view_company'])
        );
    }

    /**
     * Resolve one Customer Portal ticket and its public-safe data.
     */
    public function getPortalTicketDetail($ticketId, array $portalContext)
    {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalVisibility($portalContext);

        $row = $this->ticketModel->getPortalTicketByNumber(
            $ticketId,
            $customerId,
            $companyId,
            $visibility['scope'],
            $visibility['customer_branch_ids']
        );

        if (!$row) {
            return null;
        }

        $ticket = $this->mapPortalTicketRow($row, $customerId);
        $decorated = $this->decoratePortalCustomerBranches(array($ticket), $portalContext);
        $ticket = $decorated[0];
        $ticket['description'] = isset($row['description'])
            ? (string) $row['description']
            : '';
        $ticket['customer_name'] = isset($row['customer_name'])
            ? (string) $row['customer_name']
            : '';
        $ticket['company_name'] = isset($row['company_name'])
            ? (string) $row['company_name']
            : '';
        $ticket['can_reply'] = isset($row['customer_id'])
            && (int) $row['customer_id'] === $customerId
            && strtolower((string) $row['status']) !== 'closed';
        $isOwn = isset($row['customer_id'])
            && (int) $row['customer_id'] === $customerId;
        $rawStatus = $this->lifecycleService->normalizeStatus(
            isset($row['status']) ? $row['status'] : ''
        );
        $ticket['can_portal_close'] = $isOwn
            && $rawStatus === \App\Services\CustomerSupport\TicketLifecycleService::STATUS_RESOLVED;
        $ticket['can_portal_reopen'] = $isOwn
            && (
                $rawStatus === \App\Services\CustomerSupport\TicketLifecycleService::STATUS_RESOLVED
                || $rawStatus === \App\Services\CustomerSupport\TicketLifecycleService::STATUS_CLOSED
            );
        $ticket['conversation'] = $this->buildConversation(
            $ticketId,
            false,
            false
        );
        $ticket['timeline'] = $this->getPortalStatusTimeline(
            $ticketId,
            $row
        );

        return $ticket;
    }

    /**
     * Create one ticket from Customer Portal.
     */
    public function createPortalTicket(
        array $portalContext,
        array $data,
        $files = array()
    ) {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;

        if ($customerId <= 0 || $companyId <= 0) {
            return array(
                'success' => false,
                'message' => 'Customer portal identity is incomplete.'
            );
        }

        $customer = $this->customerModel->getTenantCustomerById($customerId);
        if (
            !$customer
            || (int) (isset($customer['customer_company_id']) ? $customer['customer_company_id'] : 0) !== $companyId
        ) {
            return array(
                'success' => false,
                'message' => 'The portal customer does not belong to this customer company.'
            );
        }

        $submittedBranch = array_key_exists('customer_branch_id', $data)
            ? $data['customer_branch_id']
            : null;
        if ($submittedBranch === null || $submittedBranch === '' || (int) $submittedBranch <= 0) {
            $submittedBranch = null;
        } else {
            $submittedBranch = (int) $submittedBranch;
        }

        if ($submittedBranch !== null) {
            $identityId = isset($portalContext['identity_mapping_id'])
                ? (int) $portalContext['identity_mapping_id']
                : 0;
            $identityFactorBrandId = isset($portalContext['factor_brand_id'])
                ? (int) $portalContext['factor_brand_id']
                : 0;
            $supportBrandId = isset($portalContext['support_brand_id'])
                ? (int) $portalContext['support_brand_id']
                : 0;
            if ($supportBrandId <= 0) {
                try {
                    $supportBrandId = (int) BrandContext::current()->getBrandId();
                } catch (\Throwable $e) {
                    $supportBrandId = 0;
                }
            }

            $company = (new \App\Models\CustomerSupport\CustomerCompanyModel())
                ->getTenantCompanyById($companyId);
            $companyFactorBrandId = ($company && isset($company['factor_brand_id']))
                ? (int) $company['factor_brand_id']
                : 0;

            if (
                $identityId <= 0
                || $identityFactorBrandId <= 0
                || $companyFactorBrandId <= 0
                || $identityFactorBrandId !== $companyFactorBrandId
            ) {
                return array(
                    'success' => false,
                    'message' => 'The customer company brand does not match this portal account.'
                );
            }

            $branchCheck = (new CustomerPortalAccessService())->validateCustomerBranchForPortal(
                isset($portalContext['access_scope']) ? $portalContext['access_scope'] : 'OWN',
                $supportBrandId,
                $identityId,
                $companyFactorBrandId,
                $submittedBranch
            );

            if (empty($branchCheck['ok'])) {
                return array(
                    'success' => false,
                    'message' => isset($branchCheck['message'])
                        ? (string) $branchCheck['message']
                        : 'The selected customer branch is not valid.'
                );
            }

            $data['customer_branch_id'] = $branchCheck['customer_branch_id'];
        } else {
            $data['customer_branch_id'] = null;
        }

        unset($data['branch_id'], $data['support_brand_id'], $data['factor_brand_id'], $data['portal_identity_id']);
        $data['customer_id'] = $customerId;
        $data['customer_company_id'] = $companyId;
        $data['source'] = 'Portal';
        $data['created_by_id'] = isset($portalContext['factor_user_id'])
            ? (string) $portalContext['factor_user_id']
            : null;

        if (!(new SettingsService())->get('portal', 'attachments', 1)) {
            $files = array();
        }

        $result = $this->createTicket($data);

        if (empty($result['success']) || empty($result['ticket_number'])) {
            return $result;
        }

        $attachmentWarning = null;

        try {
            $validated = $this->attachmentService->validateFiles($files);

            if (!empty($validated)) {
                $this->addPortalCustomerReply(
                    $result['ticket_number'],
                    $portalContext,
                    '',
                    $files
                );
            }
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Portal Initial Attachment Error ['
                . $result['ticket_number']
                . ']: '
                . $e->getMessage()
            );

            $attachmentWarning =
                'The ticket was created, but one or more attachments could not be saved.';
        }

        if ($attachmentWarning !== null) {
            $result['warning'] = $attachmentWarning;
        }

        return $result;
    }

    /**
     * Verify whether the current portal context may view a ticket.
     */
    public function portalCustomerCanViewTicket(
        $ticketId,
        array $portalContext
    ) {
        return $this->getPortalTicketDetail(
            $ticketId,
            $portalContext
        ) !== null;
    }

    /**
     * Customer-visible conversation for OWN or COMPANY visibility.
     */
    public function getPortalVisibleConversation(
        $ticketId,
        array $portalContext
    ) {
        $detail = $this->getPortalTicketDetail(
            $ticketId,
            $portalContext
        );

        return $detail && isset($detail['conversation'])
            ? $detail['conversation']
            : array();
    }

    /**
     * Customer reply. COMPANY-scope users can view company tickets but may only
     * reply when the ticket belongs to their own mapped customer contact.
     */
    public function addPortalCustomerReply(
        $ticketId,
        array $portalContext,
        $message,
        $files = array()
    ) {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalVisibility($portalContext);

        if (!(new SettingsService())->get('portal', 'attachments', 1)) {
            $files = array();
        }

        $row = $this->ticketModel->getPortalTicketByNumber(
            $ticketId,
            $customerId,
            $companyId,
            $visibility['scope'],
            $visibility['customer_branch_ids']
        );

        if (!$row) {
            throw new \RuntimeException(
                'Customer is not authorized for this ticket.'
            );
        }

        if (
            empty($row['customer_id'])
            || (int) $row['customer_id'] !== $customerId
        ) {
            throw new \RuntimeException(
                'Company-level access is read-only for tickets raised by another contact.'
            );
        }

        return $this->dispatchCustomerReplied(
            $ticketId,
            $this->createMessageWithAttachments(
                $ticketId,
                $message,
                false,
                'Customer',
                $files,
                'CUSTOMER:' . $customerId
            )
        );
    }

    /**
     * Raiser-only close. Resolved to Closed through TicketLifecycleService.
     *
     * @param string $ticketId
     * @param array $portalContext
     * @return array
     */
    public function closePortalCustomerTicket($ticketId, array $portalContext)
    {
        $this->assertPortalRaiserTicket($ticketId, $portalContext);

        return $this->lifecycleService->closeTicket(
            $ticketId,
            'Closed by customer from portal'
        );
    }

    /**
     * Raiser-only reopen. Resolved or Closed to Open through TicketLifecycleService.
     *
     * @param string $ticketId
     * @param array $portalContext
     * @param string $reason
     * @return array
     */
    public function reopenPortalCustomerTicket($ticketId, array $portalContext, $reason)
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new \InvalidArgumentException(
                'A reason is required when reopening the ticket.'
            );
        }

        $this->assertPortalRaiserTicket($ticketId, $portalContext);

        return $this->lifecycleService->reopenTicket(
            $ticketId,
            $reason
        );
    }

    /**
     * @param string $ticketId
     * @param array $portalContext
     * @return array
     */
    protected function assertPortalRaiserTicket($ticketId, array $portalContext)
    {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalVisibility($portalContext);
        $row = $this->ticketModel->getPortalTicketByNumber(
            $ticketId,
            $customerId,
            $companyId,
            $visibility['scope'],
            $visibility['customer_branch_ids']
        );

        if (!$row) {
            throw new \RuntimeException(
                'Customer is not authorized for this ticket.'
            );
        }

        if (
            empty($row['customer_id'])
            || (int) $row['customer_id'] !== $customerId
        ) {
            throw new \RuntimeException(
                'Company-level access is read-only for tickets raised by another contact.'
            );
        }

        return $row;
    }

    /**
     * Customer-visible attachment with OWN / COMPANY view authorization.
     */
    public function getPortalAuthorizedAttachment(
        $ticketId,
        $attachmentId,
        array $portalContext
    ) {
        $customerId = isset($portalContext['customer_id'])
            ? (int) $portalContext['customer_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $visibility = $this->resolvePortalVisibility($portalContext);

        $row = $this->ticketModel->getPortalTicketByNumber(
            $ticketId,
            $customerId,
            $companyId,
            $visibility['scope'],
            $visibility['customer_branch_ids']
        );

        if (!$row) {
            return null;
        }

        return $this->attachmentService->getAuthorizedAttachment(
            $ticketId,
            $attachmentId,
            false
        );
    }

    /**
     * Public-safe lifecycle timeline. Reasons, actors and internal metadata are
     * intentionally not exposed to customers.
     */
    protected function getPortalStatusTimeline($ticketId, array $ticketRow)
    {
        $timeline = array(
            array(
                'status' => 'Submitted',
                'raw_status' => 'New',
                'time' => $this->formatDateTime(
                    isset($ticketRow['created_at'])
                        ? $ticketRow['created_at']
                        : null
                )
            )
        );

        $history = $this->ticketModel->getTicketStatusHistory($ticketId);
        $history = array_reverse($history);

        foreach ($history as $row) {
            $raw = isset($row['to_status'])
                ? (string) $row['to_status']
                : '';

            if ($raw === '') {
                continue;
            }

            $timeline[] = array(
                'status' => $this->portalStatusLabel($raw),
                'raw_status' => $raw,
                'time' => $this->formatDateTime(
                    isset($row['created_at'])
                        ? $row['created_at']
                        : null
                )
            );
        }

        return $timeline;
    }

    protected function portalStatusLabel($status)
    {
        $status = trim((string) $status);

        if ($status === 'New') {
            return 'Submitted';
        }

        if ($status === 'Pending Customer') {
            return 'Waiting for You';
        }

        return $status !== '' ? $status : 'Open';
    }

    /**
     * Attach a customer-facing branch/site label. Names come from one
     * customer-brand lookup, never from the support branch.
     *
     * @param array $tickets
     * @param array $portalContext
     * @return array
     */
    protected function decoratePortalCustomerBranches(array $tickets, array $portalContext)
    {
        $identityFactorBrandId = isset($portalContext['factor_brand_id'])
            ? (int) $portalContext['factor_brand_id']
            : 0;
        $companyId = isset($portalContext['customer_company_id'])
            ? (int) $portalContext['customer_company_id']
            : 0;
        $companyFactorBrandId = 0;

        if ($companyId > 0) {
            $company = (new \App\Models\CustomerSupport\CustomerCompanyModel())
                ->getTenantCompanyById($companyId);
            $companyFactorBrandId = ($company && isset($company['factor_brand_id']))
                ? (int) $company['factor_brand_id']
                : 0;
        }

        $factorBrandId = (
            $identityFactorBrandId > 0
            && $identityFactorBrandId === $companyFactorBrandId
        ) ? $identityFactorBrandId : 0;

        $labels = array();
        $resolver = new CustomerBranchResolver();
        if ($factorBrandId > 0) {
            foreach ($resolver->findByCustomerBrandId($factorBrandId) as $branch) {
                $labels[(int) $branch['id']] = $this->portalCustomerBranchLabel($branch);
            }
        }

        foreach ($tickets as $index => $ticket) {
            $branchId = isset($ticket['customer_branch_id'])
                ? (int) $ticket['customer_branch_id']
                : 0;
            if ($branchId <= 0) {
                $tickets[$index]['customer_branch_label'] = 'Not specified';
                continue;
            }
            if (!isset($labels[$branchId]) && $factorBrandId > 0 && $resolver->belongsToCustomerBrand($branchId, $factorBrandId)) {
                $branch = $resolver->findById($branchId);
                if ($branch) {
                    $labels[$branchId] = $this->portalCustomerBranchLabel($branch);
                }
            }
            $tickets[$index]['customer_branch_label'] = isset($labels[$branchId])
                ? $labels[$branchId]
                : 'Not specified';
            unset($tickets[$index]['customer_branch_id']);
        }

        return $tickets;
    }

    /**
     * @param array $branch
     * @return string
     */
    protected function portalCustomerBranchLabel(array $branch)
    {
        $name = isset($branch['name']) ? trim((string) $branch['name']) : '';
        $code = isset($branch['branch_code']) ? trim((string) $branch['branch_code']) : '';
        if ($name === '') {
            return 'Not specified';
        }

        return $code !== '' ? $name . ' (' . $code . ')' : $name;
    }

    /**
     * Public-safe portal row mapping.
     */
    protected function mapPortalTicketRow(array $row, $currentCustomerId)
    {
        $rawStatus = isset($row['status'])
            ? (string) $row['status']
            : 'New';

        return array(
            'id' => isset($row['ticket_number'])
                ? (string) $row['ticket_number']
                : '',
            'internal_id' => isset($row['internal_id'])
                ? (int) $row['internal_id']
                : 0,
            'subject' => isset($row['subject'])
                ? (string) $row['subject']
                : '',
            'product' => !empty($row['product_name'])
                ? (string) $row['product_name']
                : 'Unmapped',
            'product_code' => isset($row['product_code'])
                ? (string) $row['product_code']
                : '',
            'priority' => !empty($row['priority'])
                ? (string) $row['priority']
                : 'Medium',
            'status' => $rawStatus,
            'status_label' => $this->portalStatusLabel($rawStatus),
            'customer_name' => isset($row['customer_name'])
                ? (string) $row['customer_name']
                : '',
            'company_name' => isset($row['company_name'])
                ? (string) $row['company_name']
                : '',
            'is_own_ticket' => isset($row['customer_id'])
                && (int) $row['customer_id'] === (int) $currentCustomerId,
            'customer_branch_id' => (
                isset($row['customer_branch_id'])
                && $row['customer_branch_id'] !== null
                && $row['customer_branch_id'] !== ''
                && (int) $row['customer_branch_id'] > 0
            ) ? (int) $row['customer_branch_id'] : null,
            'customer_branch_label' => 'Not specified',
            'created' => $this->formatDateTime(
                isset($row['created_at']) ? $row['created_at'] : null
            ),
            'updated' => $this->formatDateTime(
                isset($row['updated_at']) ? $row['updated_at'] : null
            ),
            'updated_relative' => $this->relativeTime(
                isset($row['updated_at']) ? $row['updated_at'] : null
            )
        );
    }

    /**
     * Shared message + attachment workflow.
     */
    protected function createMessageWithAttachments(
        $ticketId,
        $message,
        $isInternal,
        $senderType,
        $files,
        $uploadedById,
        $sourceOverride = null,
        $forSystem = false
    ) {
        $message =
            trim(
                (string) $message
            );

        /*
         * Central lifecycle guard. Closed tickets are read-only until
         * explicitly reopened. This rule applies equally to Agent replies,
         * Internal Notes and future Customer replies.
         */
        $this->lifecycleService
            ->assertConversationWritable(
                $ticketId
            );

        if (!$forSystem) {
            $row = $this->ticketModel->getTenantTicketByNumber((string) $ticketId, null);
            if (!$row) {
                throw new \RuntimeException('Ticket was not found.');
            }
            $this->assertActorCanViewTicketBranch($row);
        }

        /*
         * Validate files before creating the message.
         */
        $validatedFiles =
            $this->attachmentService
                ->validateFiles(
                    $files
                );

        if (
            $message === ''
            &&
            empty($validatedFiles)
        ) {
            throw new \InvalidArgumentException(
                $isInternal
                    ? 'Internal note or attachment is required.'
                    : 'Reply or attachment is required.'
            );
        }

        $agentFactorUserId = null;
        if ($senderType === 'Agent') {
            $agentFactorUserId = $forSystem
                ? null
                : $this->getConversationCurrentUserId();
        }

        $messageId =
            $this->ticketModel
                ->createTicketMessage(
                    $ticketId,
                    $message,
                    $isInternal,
                    $agentFactorUserId,
                    $senderType,
                    true,
                    $sourceOverride
                );

        try {
            $attachments =
                $this->attachmentService
                    ->storeForMessage(
                        $ticketId,
                        $messageId,
                        $files,
                        $uploadedById
                    );

        } catch (\Throwable $e) {
            /*
             * Keep the operation atomic from the user's perspective.
             * If attachment storage fails, remove the newly-created message
             * and its activity row.
             */
            $this->ticketModel
                ->rollbackCreatedTicketMessage(
                    $ticketId,
                    $messageId
                );

            throw $e;
        }

        return array(
            'message_id' =>
                $messageId,

            'attachments' =>
                $attachments
        );
    }

    /**
     * Convert database row into structure
     * expected by current Ticket views.
     */
    protected function mapTicketRow(
        array $row
    ) {
        $requesterFactorUserId = isset($row['requester_factor_user_id'])
            ? (int) $row['requester_factor_user_id']
            : 0;
        $isInternalRequester = $requesterFactorUserId > 0
            && (empty($row['customer_id']) || (int) $row['customer_id'] <= 0);
        $requesterProfile = $isInternalRequester
            ? (new InternalRequesterResolver())->resolve($requesterFactorUserId)
            : array();

        $customerName =
            $isInternalRequester
                ? (
                    !empty($requesterProfile['display_name'])
                        ? (string) $requesterProfile['display_name']
                        : 'Internal E-Factor User'
                )
                : (
            (
                isset($row['customer_name'])
                && trim(
                    (string) $row[
                        'customer_name'
                    ]
                ) !== ''
            )
                ? trim(
                    (string) $row[
                        'customer_name'
                    ]
                )
                : (
                    isset($row['company_name'])
                    && trim(
                        (string) $row[
                            'company_name'
                        ]
                    ) !== ''
                        ? trim(
                            (string) $row[
                                'company_name'
                            ]
                        )
                        : 'Unknown Customer'
                )
                );

        $productName =
            (
                isset($row['product_name'])
                && trim(
                    (string) $row[
                        'product_name'
                    ]
                ) !== ''
            )
                ? trim(
                    (string) $row[
                        'product_name'
                    ]
                )
                : 'Unmapped';

        $teamName =
            (
                isset($row['team_name'])
                && trim(
                    (string) $row[
                        'team_name'
                    ]
                ) !== ''
            )
                ? trim(
                    (string) $row[
                        'team_name'
                    ]
                )
                : 'Unassigned';

        $agentName =
            (
                isset($row['agent_name'])
                && trim(
                    (string) $row[
                        'agent_name'
                    ]
                ) !== ''
            )
                ? trim(
                    (string) $row[
                        'agent_name'
                    ]
                )
                : 'Unassigned';

        return array(
            'id' =>
                isset($row['ticket_number'])
                    ? (string) $row[
                        'ticket_number'
                    ]
                    : '',

            'internal_id' =>
                isset($row['internal_id'])
                    ? (int) $row[
                        'internal_id'
                    ]
                    : 0,

            'support_brand_id' =>
                isset($row['workspace_id'])
                    ? (int) $row['workspace_id']
                    : 0,

            'branch_id' =>
                (
                    isset($row['branch_id'])
                    && ($bh = OrganizationId::normalizeBranch($row['branch_id'])) !== ''
                    && $bh !== 'all'
                )
                    ? $bh
                    : null,

            'subject' =>
                isset($row['subject'])
                    ? (string) $row[
                        'subject'
                    ]
                    : '',

            'customer' =>
                $customerName,

            'customer_email' =>
                isset($row['customer_email'])
                    ? trim((string) $row['customer_email'])
                    : '',

            'company' =>
                isset($row['company_name'])
                    ? trim((string) $row['company_name'])
                    : '',

            'factor_brand_id' =>
                isset($row['company_factor_brand_id']) && (int) $row['company_factor_brand_id'] > 0
                    ? (int) $row['company_factor_brand_id']
                    : 0,

            'customer_branch_id' =>
                isset($row['customer_branch_id']) && (int) $row['customer_branch_id'] > 0
                    ? (int) $row['customer_branch_id']
                    : 0,

            'requester_kind' =>
                $isInternalRequester ? 'internal' : 'external',

            'requester_factor_user_id' =>
                $isInternalRequester ? $requesterFactorUserId : null,

            'requester_label' =>
                $isInternalRequester ? 'Internal E-Factor User' : '',

            'product' =>
                $productName,

            'product_id' =>
                isset($row['product_id'])
                    ? (int) $row['product_id']
                    : 0,

            'product_code' =>
                isset($row['product_code'])
                    ? (string) $row['product_code']
                    : '',

            'category' =>
                isset($row['category'])
                    ? (string) $row['category']
                    : '',

            'subcategory' =>
                isset($row['subcategory'])
                    ? (string) $row['subcategory']
                    : '',

            'team' =>
                $teamName,

            'agent' =>
                $agentName,

            'priority' =>
                (
                    isset($row['priority'])
                    && trim(
                        (string) $row[
                            'priority'
                        ]
                    ) !== ''
                )
                    ? (string) $row[
                        'priority'
                    ]
                    : 'Medium',

            'status' =>
                (
                    isset($row['status'])
                    && trim(
                        (string) $row[
                            'status'
                        ]
                    ) !== ''
                )
                    ? (string) $row[
                        'status'
                    ]
                    : 'New',

            'source' =>
                (
                    isset($row['source'])
                    && trim(
                        (string) $row[
                            'source'
                        ]
                    ) !== ''
                )
                    ? (string) $row[
                        'source'
                    ]
                    : 'Internal',

            'resolved_at' =>
                isset($row['resolved_at'])
                    ? $row['resolved_at']
                    : null,

            'closed_at' =>
                isset($row['closed_at'])
                    ? $row['closed_at']
                    : null,

            'resolved' =>
                $this->formatDateTime(
                    isset($row['resolved_at'])
                        ? $row['resolved_at']
                        : null
                ),

            'closed' =>
                $this->formatDateTime(
                    isset($row['closed_at'])
                        ? $row['closed_at']
                        : null
                ),

            'updated' =>
                $this->relativeTime(
                    isset(
                        $row['updated_at']
                    )
                        ? $row['updated_at']
                        : null
                ),

            'created' =>
                $this->formatDateTime(
                    isset(
                        $row['created_at']
                    )
                        ? $row['created_at']
                        : null
                )
        );
    }

    /**
     * Ticket created activity text, including Build 18 source module when present.
     */
    protected function createdFromDescription(array $row, $source)
    {
        $description = 'Ticket was created from ' . $source . '.';
        try {
            $ticketPk = !empty($row['internal_id']) ? (int) $row['internal_id'] : 0;
            if ($ticketPk > 0) {
                $primary = (new IntegrationContextService())->getPrimaryForTicket($ticketPk);
                if (is_array($primary) && !empty($primary['source_module'])) {
                    $description = 'Ticket was created from '
                        . $source
                        . ' via '
                        . $primary['source_module']
                        . ' integration.';
                }
            }
        } catch (\Throwable $e) {
        }

        return $description;
    }

    /**
     * Add unique dropdown/filter value.
     */
    protected function appendUniqueValue(
        array &$values,
        $value
    ) {
        $value =
            trim(
                (string) $value
            );

        if (
            $value === ''
            || in_array(
                $value,
                $values,
                true
            )
        ) {
            return;
        }

        $values[] =
            $value;
    }

    /**
     * Date formatting.
     */
    protected function formatDateTime(
        $value
    ) {
        if (
            $value === null
            || $value === ''
        ) {
            return '';
        }

        $timestamp =
            strtotime(
                (string) $value
            );

        if (!$timestamp) {
            return (string) $value;
        }

        return date(
            'M d, Y h:i A',
            $timestamp
        );
    }

    /**
     * Relative update time.
     */
    protected function relativeTime(
        $value
    ) {
        if (
            $value === null
            || $value === ''
        ) {
            return '';
        }

        $timestamp =
            strtotime(
                (string) $value
            );

        if (!$timestamp) {
            return (string) $value;
        }

        $difference =
            time()
            - $timestamp;

        if ($difference < 0) {
            return $this->formatDateTime(
                $value
            );
        }

        if ($difference < 60) {
            return 'Just now';
        }

        if ($difference < 3600) {
            $minutes =
                (int) floor(
                    $difference / 60
                );

            return $minutes
                . ' min'
                . (
                    $minutes === 1
                        ? ''
                        : 's'
                )
                . ' ago';
        }

        if ($difference < 86400) {
            $hours =
                (int) floor(
                    $difference / 3600
                );

            return $hours
                . ' hr'
                . (
                    $hours === 1
                        ? ''
                        : 's'
                )
                . ' ago';
        }

        if ($difference < 604800) {
            $days =
                (int) floor(
                    $difference / 86400
                );

            return $days
                . ' day'
                . (
                    $days === 1
                        ? ''
                        : 's'
                )
                . ' ago';
        }

        return date(
            'M d, Y',
            $timestamp
        );
    }

    /**
     * Current eFactor user.
     */
    /**
     * Update optional support-branch ownership on an existing ticket.
     *
     * @param string|int $ticketId ticket_number or internal id
     * @param mixed $branchId
     * @return array
     */
    public function updateTicketBranch($ticketId, $branchId)
    {
        if (!$this->isReady()) {
            return array(
                'success' => false,
                'message' => 'Ticket persistence is not installed yet.'
            );
        }

        $ticket = $this->getTicketById($ticketId);
        if (empty($ticket)) {
            return array(
                'success' => false,
                'message' => 'Ticket not found.'
            );
        }

        $brandId = BrandContext::current()->getBrandId();
        $validation = (new BranchValidationService())->validateWritableBranch(
            (int) $brandId,
            $branchId,
            $this->getCurrentUserId()
        );

        if (empty($validation['ok'])) {
            return array(
                'success' => false,
                'message' => isset($validation['message'])
                    ? (string) $validation['message']
                    : 'Invalid or unauthorized branch.'
            );
        }

        $internalId = isset($ticket['internal_id']) ? (int) $ticket['internal_id'] : 0;
        if ($internalId <= 0) {
            return array(
                'success' => false,
                'message' => 'Ticket internal id is missing.'
            );
        }

        $ok = $this->ticketModel->builder()
            ->where('id', $internalId)
            ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
            ->update(array(
                'branch_id' => $validation['branch_id'],
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by_id' => $this->getCurrentUserId()
            ));

        if (!$ok) {
            return array(
                'success' => false,
                'message' => 'Ticket branch could not be updated.'
            );
        }

        return array(
            'success' => true,
            'message' => 'Ticket branch updated.',
            'branch_id' => $validation['branch_id']
        );
    }

    /**
     * Authorized ticket scope for the current request.
     *
     * @return array
     */
    public function authorizationScope()
    {
        return $this->authorizationService->getTicketScopeContext();
    }


    /**
     * Branch selected for the current request, if any (Factor BH…).
     *
     * @return string
     */
    protected function currentListBranchId()
    {
        try {
            $branchId = BranchScopeContext::current()->getBranchId();
            $bh = OrganizationId::normalizeBranch($branchId);
            return ($bh !== '' && $bh !== 'all') ? $bh : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Enforce Branch Admin list scope. Owners keep company-wide visibility.
     *
     * @param array $filters
     * @return array
     */
    protected function applyActorBranchListFilters(array $filters)
    {
        $branchAdmin = new BranchAdministrationService($this->authorizationService);
        $actorScope = $branchAdmin->actorScope();
        $requested = OrganizationId::normalizeBranch(isset($filters['branch_id']) ? $filters['branch_id'] : '');
        if ($requested === '' || $requested === 'all') {
            $requested = $this->currentListBranchId();
        }

        if ($requested !== '' && $requested !== 'all') {
            $branchAdmin->requireManageBranch($requested);
            $filters['branch_id'] = $requested;
            unset($filters['branch_ids']);
            return $filters;
        }

        if (!empty($actorScope['company_wide'])) {
            return $filters;
        }

        $authorized = isset($actorScope['branch_ids']) && is_array($actorScope['branch_ids'])
            ? $actorScope['branch_ids']
            : array();
        if (empty($authorized)) {
            $filters['branch_ids'] = array('__none__');
            unset($filters['branch_id']);
            return $filters;
        }

        $filters['branch_ids'] = array_values(array_filter(array_map(function ($id) {
            $bh = OrganizationId::normalizeBranch($id);
            return ($bh !== '' && $bh !== 'all') ? $bh : null;
        }, $authorized)));
        unset($filters['branch_id']);
        return $filters;
    }

    /**
     * @param array $row
     * @return void
     */
    protected function assertActorCanViewTicketBranch(array $row)
    {
        $branchAdmin = new BranchAdministrationService($this->authorizationService);
        $scope = $branchAdmin->actorScope();
        if (!empty($scope['company_wide'])) {
            return;
        }
        $ticketBranch = OrganizationId::normalizeBranch(isset($row['branch_id']) ? $row['branch_id'] : '');
        if ($ticketBranch === '' || $ticketBranch === 'all' || !$branchAdmin->canManageBranch($ticketBranch)) {
            throw new \RuntimeException('Access denied. That ticket is outside your Customer Support branch authority.');
        }
    }


    protected function getCurrentUserId()
    {
        $session =
            session();

        $userId =
            $session->get(
                'user_id'
            );

        if (
            $userId === null
            || $userId === ''
        ) {
            $userId =
                $session->get(
                    'factor_user_id'
                );
        }

        if (
            $userId === null
            || $userId === ''
        ) {
            $userId =
                $session->get(
                    'login_user_id'
                );
        }

        if (
            $userId === null
            || $userId === ''
        ) {
            return null;
        }

        return (string) $userId;
    }

    /**
     * Build 12 helper: fire customer-reply automation after a successful message.
     *
     * @param string $ticketId
     * @param mixed $result
     * @return mixed
     */
    protected function dispatchCustomerReplied($ticketId, $result)
    {
        /*
         * Build 13: a public Customer reply starts a new Next Response SLA
         * cycle on the same ticket. Never creates a second ticket.
         */
        try {
            $this->slaService->markCustomerPublicReply((string) $ticketId);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA Next Response Error ['
                . $ticketId
                . ']: '
                . $e->getMessage()
            );
        }

        AutomationService::dispatch(
            'ticket.customer_replied',
            (string) $ticketId,
            array()
        );

        NotificationService::emit(
            'ticket.customer_replied',
            (string) $ticketId,
            array(
                'message_id' => (is_array($result) && isset($result['message_id'])) ? $result['message_id'] : null,
                'message' => 'A customer replied on ' . $ticketId . '.'
            )
        );

        return $result;
    }
}