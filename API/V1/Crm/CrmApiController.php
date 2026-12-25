<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

/**
 * CRM API health. List and save endpoints live in the other classes in this folder.
 * PHP 7.4 compatible.
 */
class CrmApiController extends CrmBaseController
{
    public function health()
    {
        $ctx = $this->getSalesContext();
        $ctx['module'] = 'crm';
        $ctx['api'] = 'Api\\V1\\Crm';
        return $this->crmJsonSuccess($ctx, 'CRM API loaded.');
    }
}
