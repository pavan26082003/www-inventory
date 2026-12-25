<?php

namespace APIs\V1\finance;

/**
 * ProcurementRequestApiController
 * POST api/v1/finance/procurement/request
 * GET  api/v1/finance/procurement/request/status
 */
class ProcurementRequestApiController extends ModuleInboundRequestApiController
{
    protected function moduleKey()
    {
        return 'procurement';
    }
}
