<?php

namespace App\Services\finance;

/**
 * FinanceBankApiClientService
 *
 * Sends outgoing payment instructions to a bank API using JSON and normalizes
 * accepted/success/rejected responses for the Finance payment lifecycle.
 * PHP 7.4.33 compatible.
 */
class FinanceBankApiClientService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: \Config\Finance_Database::ci();
    }

    public function initiatePayment(array $paymentRow, array $options = array())
    {
        $payload = $this->buildPaymentPayload($paymentRow, $options);
        $endpoint = $this->resolveEndpoint($options, 'FINANCE_BANK_API_ENDPOINT', 'finance.bankApiEndpoint');
        $idempotencyKey = $this->idempotencyKey($paymentRow, $payload);

        if ($endpoint === '' || $this->isMockEnabled()) {
            $response = array(
                'status' => 'ACCEPTED',
                'bank_reference_no' => $this->mockBankReference($paymentRow),
                'message' => $endpoint === '' ? 'Mock bank API accepted the payment because no bank endpoint is configured.' : 'Mock bank API accepted the payment.',
                'payment_request_no' => (string)($paymentRow['payment_request_no'] ?? ''),
                'mock' => true,
            );
            $result = array(
                'success' => true,
                'http_status' => 200,
                'raw_response' => $response,
                'normalized_status' => 'processing',
                'bank_reference_no' => $response['bank_reference_no'],
                'utr_no' => '',
                'failure_reason' => '',
                'message' => $response['message'],
                'request_payload' => $payload,
                'idempotency_key' => $idempotencyKey,
            );
            $this->logApiCall('initiate', $paymentRow, $endpoint !== '' ? $endpoint : 'mock://bank/initiate', $payload, $response, 200, null, $result['normalized_status']);
            return $result;
        }

        $http = $this->postJson($endpoint, $payload, $idempotencyKey, $options);
        $normalized = $this->normalizeBankResponse($http['response']);
        $success = $http['error'] === '' && $http['http_status'] >= 200 && $http['http_status'] < 300 && $normalized['normalized_status'] !== 'failed';

        $result = array(
            'success' => $success,
            'http_status' => (int)$http['http_status'],
            'raw_response' => $http['response'],
            'normalized_status' => $normalized['normalized_status'],
            'bank_reference_no' => $normalized['bank_reference_no'],
            'utr_no' => $normalized['utr_no'],
            'failure_reason' => $normalized['failure_reason'] !== '' ? $normalized['failure_reason'] : $http['error'],
            'message' => $normalized['message'] !== '' ? $normalized['message'] : ($success ? 'Bank API accepted the payment.' : 'Bank API request failed.'),
            'request_payload' => $payload,
            'idempotency_key' => $idempotencyKey,
        );
        $this->logApiCall('initiate', $paymentRow, $endpoint, $payload, $http['response'], (int)$http['http_status'], $http['error'], $normalized['normalized_status']);
        return $result;
    }

    public function checkPaymentStatus(array $paymentRow, array $options = array())
    {
        $endpoint = $this->resolveEndpoint($options, 'FINANCE_BANK_STATUS_API_ENDPOINT', 'finance.bankStatusApiEndpoint');
        $payload = array(
            'payment_request_no' => (string)($paymentRow['payment_request_no'] ?? ''),
            'bank_reference_no' => (string)($paymentRow['bank_reference_no'] ?? ''),
            'amount' => round((float)($paymentRow['amount'] ?? 0), 2),
        );

        if ($endpoint === '' || $this->isMockEnabled()) {
            $response = array(
                'status' => strtoupper((string)($paymentRow['status'] ?? 'PROCESSING')),
                'bank_reference_no' => (string)($paymentRow['bank_reference_no'] ?? ''),
                'message' => 'Mock status check returned current Finance status.',
                'mock' => true,
            );
            $normalized = $this->normalizeBankResponse($response);
            $this->logApiCall('status_check', $paymentRow, $endpoint !== '' ? $endpoint : 'mock://bank/status', $payload, $response, 200, null, $normalized['normalized_status']);
            return array(
                'success' => true,
                'http_status' => 200,
                'raw_response' => $response,
                'normalized_status' => $normalized['normalized_status'],
                'bank_reference_no' => $normalized['bank_reference_no'],
                'utr_no' => $normalized['utr_no'],
                'failure_reason' => $normalized['failure_reason'],
                'message' => $response['message'],
                'request_payload' => $payload,
            );
        }

        $http = $this->postJson($endpoint, $payload, $this->idempotencyKey($paymentRow, $payload), $options);
        $normalized = $this->normalizeBankResponse($http['response']);
        $success = $http['error'] === '' && $http['http_status'] >= 200 && $http['http_status'] < 300;
        $this->logApiCall('status_check', $paymentRow, $endpoint, $payload, $http['response'], (int)$http['http_status'], $http['error'], $normalized['normalized_status']);
        return array(
            'success' => $success,
            'http_status' => (int)$http['http_status'],
            'raw_response' => $http['response'],
            'normalized_status' => $normalized['normalized_status'],
            'bank_reference_no' => $normalized['bank_reference_no'],
            'utr_no' => $normalized['utr_no'],
            'failure_reason' => $normalized['failure_reason'] !== '' ? $normalized['failure_reason'] : $http['error'],
            'message' => $normalized['message'] !== '' ? $normalized['message'] : ($success ? 'Bank status loaded.' : 'Bank status check failed.'),
            'request_payload' => $payload,
        );
    }

    public function normalizeCallbackPayload(array $payload)
    {
        return $this->normalizeBankResponse($payload);
    }

    protected function buildPaymentPayload(array $row, array $options)
    {
        $callbackUrl = trim((string)($options['callback_url'] ?? ''));
        if ($callbackUrl === '') {
            try {
                if (function_exists('site_url')) {
                    $callbackUrl = site_url('finance/api/bank-payments/callback');
                }
            } catch (\Throwable $e) {
                $callbackUrl = '';
            }
        }

        $payload = array(
            'payment_request_no' => (string)($row['payment_request_no'] ?? ''),
            'source_module' => (string)($row['source_module'] ?? 'finance'),
            'source_ref_no' => (string)($row['source_ref_no'] ?? ''),
            'voucher_no' => (string)($row['voucher_no'] ?? ''),
            'amount' => round((float)($row['amount'] ?? 0), 2),
            'currency' => (string)($options['currency'] ?? 'INR'),
            'beneficiary_name' => (string)($row['payee_name'] ?? ''),
            'beneficiary_account_no' => (string)($row['beneficiary_account_no'] ?? ''),
            'beneficiary_ifsc' => (string)($row['beneficiary_ifsc'] ?? ''),
            'beneficiary_upi' => (string)($row['beneficiary_upi'] ?? ''),
            'payment_mode' => (string)($row['payment_mode'] ?? 'NEFT'),
            'pay_from_account' => (string)($row['pay_from_account'] ?? 'Main Bank Account'),
            'narration' => trim('Payment for ' . (string)($row['source_ref_no'] ?? $row['voucher_no'] ?? $row['payment_request_no'] ?? 'Finance payment')),
            'callback_url' => $callbackUrl,
            'metadata' => array(
                'finance_payment_id' => (int)($row['id'] ?? 0),
                'posting_request_id' => isset($row['posting_request_id']) ? (int)$row['posting_request_id'] : null,
                'finance_request_id' => isset($row['finance_request_id']) ? (int)$row['finance_request_id'] : null,
                'event_type' => (string)($row['event_type'] ?? ''),
            ),
        );

        return $payload;
    }

    protected function postJson($endpoint, array $payload, $idempotencyKey, array $options)
    {
        if (!function_exists('curl_init')) {
            return array('http_status' => 0, 'error' => 'PHP cURL extension is not enabled.', 'response' => array());
        }

        $headers = array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Idempotency-Key: ' . (string)$idempotencyKey,
        );
        $token = trim((string)($options['bank_api_token'] ?? getenv('FINANCE_BANK_API_TOKEN') ?: getenv('finance.bankApiToken') ?: ''));
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init((string)$endpoint);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
        ));
        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            $decoded = array('raw' => (string)$raw);
        }

        return array('http_status' => $status, 'error' => (string)$error, 'response' => $decoded);
    }

    protected function normalizeBankResponse(array $response)
    {
        $statusRaw = strtolower(trim((string)($response['status'] ?? $response['payment_status'] ?? $response['bank_status'] ?? '')));
        $normalized = 'processing';
        if (in_array($statusRaw, array('success', 'successful', 'paid', 'completed', 'complete', 'settled'), true)) {
            $normalized = 'paid';
        } elseif (in_array($statusRaw, array('rejected', 'reject', 'declined'), true)) {
            $normalized = 'rejected';
        } elseif (in_array($statusRaw, array('failed', 'failure', 'error'), true)) {
            $normalized = 'failed';
        } elseif (in_array($statusRaw, array('accepted', 'processing', 'pending', 'queued', 'sent_to_bank', 'initiated', 'in_process'), true)) {
            $normalized = 'processing';
        }

        return array(
            'normalized_status' => $normalized,
            'bank_reference_no' => (string)($response['bank_reference_no'] ?? $response['bank_ref_no'] ?? $response['reference_no'] ?? $response['transaction_id'] ?? ''),
            'utr_no' => (string)($response['utr_no'] ?? $response['utr'] ?? $response['rrn'] ?? ''),
            'failure_reason' => (string)($response['failure_reason'] ?? $response['reject_reason'] ?? $response['reason'] ?? $response['error_message'] ?? ''),
            'message' => (string)($response['message'] ?? $response['status_message'] ?? ''),
        );
    }

    protected function resolveEndpoint(array $options, $envKey, $configKey)
    {
        $value = trim((string)($options['endpoint'] ?? ''));
        if ($value !== '') {
            return $value;
        }
        return trim((string)(getenv($envKey) ?: getenv($configKey) ?: ''));
    }

    protected function isMockEnabled()
    {
        $flag = strtolower(trim((string)(getenv('FINANCE_BANK_API_MOCK') ?: getenv('finance.bankApiMock') ?: '')));
        return in_array($flag, array('1', 'true', 'yes', 'on', 'mock'), true);
    }

    protected function idempotencyKey(array $row, array $payload)
    {
        $existing = trim((string)($row['idempotency_key'] ?? ''));
        if ($existing !== '') {
            return $existing;
        }
        return hash('sha256', implode('|', array(
            (string)($row['company_id'] ?? ''),
            (string)($row['id'] ?? ''),
            (string)($payload['payment_request_no'] ?? ''),
            number_format((float)($payload['amount'] ?? 0), 2, '.', ''),
        )));
    }

    protected function mockBankReference(array $row)
    {
        $base = preg_replace('/[^A-Z0-9]+/i', '', (string)($row['payment_request_no'] ?? 'PAY'));
        if ($base === '') {
            $base = 'PAY' . (int)($row['id'] ?? 0);
        }
        return 'BNK-' . date('YmdHis') . '-' . substr(strtoupper($base), -8);
    }

    protected function logApiCall($action, array $row, $endpoint, array $requestPayload, array $responsePayload, $httpStatus, $error, $normalizedStatus)
    {
        try {
            if (!$this->db->tableExists('finance_bank_api_logs')) {
                return;
            }
            $this->db->table('finance_bank_api_logs')->insert(array(
                'company_id' => (int)($row['company_id'] ?? 0),
                'payment_request_id' => (int)($row['id'] ?? 0),
                'payment_request_no' => (string)($row['payment_request_no'] ?? ''),
                'action' => (string)$action,
                'endpoint_url' => (string)$endpoint,
                'http_status' => (int)$httpStatus,
                'normalized_status' => (string)$normalizedStatus,
                'request_json' => json_encode($requestPayload),
                'response_json' => json_encode($responsePayload),
                'error_message' => (string)$error,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Do not fail payment lifecycle because logging failed.
        }
    }
}
