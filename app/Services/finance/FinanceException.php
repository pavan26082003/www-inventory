<?php

namespace App\Services\Finance;

class FinanceException extends \RuntimeException
{
    /** @var int */
    protected $status;

    public function __construct($message, $status = 422)
    {
        parent::__construct((string) $message);
        $this->status = (int) $status;
    }

    public function status()
    {
        return $this->status;
    }
}
