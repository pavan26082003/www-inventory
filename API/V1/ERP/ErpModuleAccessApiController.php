<?php

namespace Api\V1\Erp;

use CodeIgniter\Controller;

/**
 * CI4 alias for /api/v1/erp/module-access*.
 * PHP 7.4.33 compatible.
 */
class ErpModuleAccessApiController extends Controller
{
    use ErpApiProxyTrait;

    public function index()
    {
        return $this->erpProxy('module-access.php', array());
    }

    public function check()
    {
        return $this->erpProxy('module-access.php', array('action' => 'check'));
    }

    public function userAccess($id = 0)
    {
        return $this->erpProxy('module-access.php', array('action' => 'get', 'user_id' => (int) $id));
    }

    public function patchUserAccess($id = 0)
    {
        return $this->erpProxy('module-access.php', array('action' => 'patch', 'user_id' => (int) $id));
    }
}
