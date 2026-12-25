<?php

namespace App\Models\APIGuide;

use Config\APIGuide_Database;

class APIGuideBaseModel
{
    protected $db;

    public function __construct()
    {
        $this->db = APIGuide_Database::ci();
    }
}
