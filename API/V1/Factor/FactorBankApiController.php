<?php

namespace Api\V1\Factor;

use App\Services\Factor\FactorBankService;
use CodeIgniter\Controller;

/** PHP 7.4.33 compatible. */
class FactorBankApiController extends Controller
{
    use FactorApiAuthTrait;

    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Factor Bank API is reachable.',
            'data' => array('api' => 'factor_bank', 'time' => date('c')),
            'source' => 'factor_api',
        ));
    }

    public function listAccounts()
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $bound = $this->bindGridFirstServiceCall($payload, (string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if (empty($bound['ok'])) {
            return $this->identityFailure($bound);
        }
        $service = new FactorBankService();
        $result = $service->listForUser(
            (int) ($bound['user_id'] ?? 0),
            (int) ($bound['actor_user_id'] ?? 0),
            (string) ($payload['brand_id'] ?? $payload['brand_code'] ?? '')
        );
        if (is_array($result)) {
            $result['grid_id'] = $bound['grid_id'];
            $result['actor_grid_id'] = $bound['actor_grid_id'];
        }
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unauthorized bank read.'),
                'data' => $result,
                'source' => 'factor_api',
            ));
        }
        return $this->finish($result, 'Bank accounts loaded (masked).');
    }

    public function getAccount()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->getAccount(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['bank_account_id'] ?? $payload['id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? '')
            );
        }, 'Bank account loaded.');
    }

    public function saveAccount()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->saveAccount(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                $payload
            );
        }, 'Bank account saved.');
    }

    public function archiveAccount()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->archiveAccount(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['bank_account_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? '')
            );
        }, 'Bank account archived.');
    }

    public function verifyAccount()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->setVerification(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['bank_account_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (string) ($payload['verification_status'] ?? ''),
                (string) ($payload['rejection_reason'] ?? '')
            );
        }, 'Bank verification updated.');
    }

    public function selectDestination()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->selectDestination(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (int) ($payload['bank_account_id'] ?? 0),
                (string) ($payload['effective_from'] ?? '')
            );
        }, 'Payroll destination saved.');
    }

    public function currentDestination()
    {
        return $this->guarded(function (array $payload, FactorBankService $service) {
            return $service->currentDestination(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (int) ($payload['actor_user_id'] ?? 0),
                (string) ($payload['brand_id'] ?? ''),
                (string) ($payload['on_date'] ?? '')
            );
        }, 'Payroll destination loaded.');
    }

    private function guarded(callable $callback, $okMessage)
    {
        if (!$this->hasApiKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $bound = $this->bindGridFirstServiceCall($payload, (string) $this->request->getHeaderLine('X-Factor-Actor-Proof'));
        if (empty($bound['ok'])) {
            return $this->identityFailure($bound);
        }
        if ((int) ($bound['user_id'] ?? 0) > 0) {
            $payload['user_id'] = (int) $bound['user_id'];
            $payload['factor_user_id'] = (int) $bound['user_id'];
            $payload['grid_id'] = $bound['grid_id'];
        }
        if ((int) ($bound['actor_user_id'] ?? 0) > 0) {
            $payload['actor_user_id'] = (int) $bound['actor_user_id'];
            $payload['actor_grid_id'] = $bound['actor_grid_id'];
        }
        $this->openSensitiveFrame($payload, $bound);
        try {
            $result = $callback($payload, new FactorBankService());
        } finally {
            $this->closeSensitiveFrame();
        }
        if (is_array($result)) {
            $result['grid_id'] = $bound['grid_id'];
            $result['actor_grid_id'] = $bound['actor_grid_id'];
        }
        return $this->finish($result, $okMessage);
    }

    private function finish(array $result, $okMessage)
    {
        if (empty($result['ok'])) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => (string) ($result['message'] ?? 'Unauthorized bank request.'),
                'data' => $result,
                'source' => 'factor_api',
            ));
        }
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $okMessage,
            'data' => $result,
            'source' => 'factor_api',
            'timestamp' => date('c'),
        ));
    }
}
