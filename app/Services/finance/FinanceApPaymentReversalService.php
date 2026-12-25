<?php

namespace App\Services\finance;

/**
 * Controlled reversal of Paid AP payment batches.
 * Delegates to FinanceApPaymentRunService::reverse.
 */
class FinanceApPaymentReversalService
{
    /** @var FinanceApPaymentRunService */
    private $run;

    public function __construct()
    {
        $this->run = new FinanceApPaymentRunService();
    }

    public function reverse($companyId, $batchId, $userId, $reason)
    {
        return $this->run->reverse((int) $companyId, (int) $batchId, (int) $userId, (string) $reason);
    }
}
