<?php

namespace App\Models\Home;

use App\Models\Sales\SalesBaseModel;

class HomeBaseModel extends SalesBaseModel
{
    protected $table = '';

    public function applyHomeTenant($builder, array $context)
    {
        return $this->applyTenant($builder, $context);
    }
}
