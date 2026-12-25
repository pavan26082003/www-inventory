<?php

namespace APIs\V1\finance;

/**
 * InventoryRequestApiController
 * POST api/v1/finance/inventory/request
 * GET  api/v1/finance/inventory/request/status
 */
class InventoryRequestApiController extends ModuleInboundRequestApiController
{
    protected function moduleKey()
    {
        return 'inventory';
    }
}
