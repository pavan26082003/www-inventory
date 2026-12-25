<?php

namespace APIs\V1\finance;

/**
 * AssetsRequestApiController
 * POST api/v1/finance/assets/request
 * GET  api/v1/finance/assets/request/status
 */
class AssetsRequestApiController extends ModuleInboundRequestApiController
{
    protected function moduleKey()
    {
        return 'assets';
    }
}
