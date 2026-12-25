<?php

namespace Api\V1\Erp;

use CodeIgniter\Controller;

/**
 * CI4 alias for /api/v1/erp/integrations.
 * PHP 7.4.33 compatible.
 */
class ErpIntegrationsApiController extends Controller
{
    use ErpApiProxyTrait;

    public function index()
    {
        return $this->erpProxy('integrations.php', array());
    }
}
