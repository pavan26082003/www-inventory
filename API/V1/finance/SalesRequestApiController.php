<?php

namespace APIs\V1\finance;

/**
 * SalesRequestApiController
 * POST api/v1/finance/sales/request
 * GET  api/v1/finance/sales/request/status
 */
class SalesRequestApiController extends ModuleInboundRequestApiController
{
    protected function moduleKey()
    {
        return 'sales';
    }
}
