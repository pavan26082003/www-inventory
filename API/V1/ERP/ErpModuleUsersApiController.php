<?php

namespace Api\V1\Erp;

use CodeIgniter\Controller;

/**
 * CI4 alias for /api/v1/erp/module-users.
 * PHP 7.4.33 compatible.
 */
class ErpModuleUsersApiController extends Controller
{
    use ErpApiProxyTrait;

    public function health()
    {
        return $this->erpProxy('module-users.php', array('action' => 'health'));
    }

    public function index()
    {
        return $this->erpProxy('module-users.php', array());
    }

    public function provision()
    {
        return $this->erpProxy('module-users.php', array('action' => 'provision'));
    }
}
