<?php

namespace App\Services\finance;

/**
 * Backward-compatible procurement bridge wrapper.
 * All logic is handled by FinanceModuleErpBridgeService + erp_db.
 */
class FinanceProcurementBridgeService extends FinanceModuleErpBridgeService
{
    public function receiveHandoff($financeCompanyId, $userId, array $body)
    {
        if ($this->isBridgeEnvelope($body)) {
            $payload = $body['payload'];
            $bridge = $body['bridge'];
            if (empty($payload['handoff_id']) && !empty($bridge['reference_id'])) {
                $payload['handoff_id'] = (int) $bridge['reference_id'];
                $body['payload'] = $payload;
            }
            if (empty($bridge['request_id']) && !empty($payload['original_erp_request_id'])) {
                $bridge['request_id'] = (int) $payload['original_erp_request_id'];
                $body['bridge'] = $bridge;
            }
        }

        if (!$this->isBridgeEnvelope($body)) {
            throw new \RuntimeException('bridge and payload objects are required.');
        }

        $erpBridge = new FinanceErpBridgeService();
        if ($erpBridge->isAvailable() && empty($body['bridge']['request_id'])) {
            $body = $erpBridge->createInboundIntegration((int) $financeCompanyId, $body);
        }

        return $this->importEnvelope($financeCompanyId, $userId, $body);
    }

    public function notifyFinanceDecision($companyId, array $financeRequest, $status, $userId = 0, $note = '')
    {
        return $this->notifyModuleDecision($companyId, $financeRequest, $status, $userId, $note);
    }

    public function getHandoffStatus($companyId, array $query)
    {
        return $this->getBridgeStatus($companyId, 'procurement', $query);
    }
}
