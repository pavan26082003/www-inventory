<?php

namespace App\Services\CustomerSupport;

use Config\ErpOrganizationClient;

/**
 * Customer Support boundary for ERP branch-access HTTP APIs.
 * Does not invent endpoints and does not open erp_db.
 * PHP 7.4.33 compatible.
 */
class ErpBranchAccessApiClient
{
    /**
     * @return array
     */
    public function contract()
    {
        $url = ErpOrganizationClient::branchAccessUrl();
        $available = $url !== '' && ErpOrganizationClient::readCredential() !== '';

        return array(
            'available' => $available,
            'blocked' => !$available,
            'read' => array(
                'method' => 'POST',
                'endpoint' => $available ? $url : null,
                'purpose' => 'Prove a Factor user may act on a Factor brand branch for Customer Support.',
                'request' => array(
                    'factor_user_id' => 'integer',
                    'factor_brand_id' => 'integer',
                    'factor_branch_id' => 'integer or null for brand-wide',
                    'source_module' => 'customer_support'
                ),
                'response' => array(
                    'authorized' => 'boolean',
                    'branch_id' => 'integer or null',
                    'scope' => 'branch|brand_wide|denied',
                    'branch_ids' => 'optional array for list operations'
                ),
                'scope' => 'authorization:read'
            ),
            'current_reader' => $available ? null : 'App\\Services\\CustomerSupport\\ErpBranchAccessService',
            'missing_capability' => $available
                ? ''
                : 'Configure ERP_BRANCH_ACCESS_URL for an approved ERP branch-access read without Customer Support opening erp_db.'
        );
    }

    /**
     * @param int $factorUserId
     * @param int $factorBrandId
     * @param int $factorBranchId
     * @return array
     */
    public function authorizeBranchForUser($factorUserId, $factorBrandId, $factorBranchId)
    {
        $contract = $this->contract();
        if (empty($contract['available'])) {
            return array(
                'ok' => false,
                'available' => false,
                'authorized' => false,
                'factor_user_id' => (int) $factorUserId,
                'factor_brand_id' => (int) $factorBrandId,
                'factor_branch_id' => (int) $factorBranchId,
                'message' => $contract['missing_capability']
            );
        }

        $response = $this->post(array(
            'factor_user_id' => (int) $factorUserId,
            'factor_brand_id' => (int) $factorBrandId,
            'factor_branch_id' => (int) $factorBranchId,
            'source_module' => 'customer_support'
        ));
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'authorized' => false,
                'message' => isset($response['message']) ? (string) $response['message'] : 'ERP branch authorization failed.'
            );
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        return array(
            'ok' => true,
            'available' => true,
            'authorized' => !empty($data['authorized']),
            'branch_id' => array_key_exists('branch_id', $data) ? $data['branch_id'] : (int) $factorBranchId,
            'scope' => isset($data['scope']) ? (string) $data['scope'] : 'denied',
            'data' => $data
        );
    }

    /**
     * @param int $factorUserId
     * @param int $factorBrandId
     * @return array
     */
    public function listAuthorizedBranchIds($factorUserId, $factorBrandId)
    {
        $contract = $this->contract();
        if (empty($contract['available'])) {
            return array(
                'ok' => false,
                'available' => false,
                'branch_ids' => array(),
                'factor_user_id' => (int) $factorUserId,
                'factor_brand_id' => (int) $factorBrandId,
                'message' => $contract['missing_capability']
            );
        }

        $response = $this->post(array(
            'factor_user_id' => (int) $factorUserId,
            'factor_brand_id' => (int) $factorBrandId,
            'factor_branch_id' => null,
            'source_module' => 'customer_support',
            'list' => true
        ));
        if (empty($response['ok'])) {
            return array(
                'ok' => false,
                'available' => true,
                'branch_ids' => array(),
                'message' => isset($response['message']) ? (string) $response['message'] : 'ERP branch list failed.'
            );
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $ids = array();
        if (!empty($data['branch_ids']) && is_array($data['branch_ids'])) {
            foreach ($data['branch_ids'] as $id) {
                $ids[] = (int) $id;
            }
        }

        return array(
            'ok' => true,
            'available' => true,
            'branch_ids' => $ids,
            'scope' => isset($data['scope']) ? (string) $data['scope'] : '',
            'factor_user_id' => (int) $factorUserId,
            'factor_brand_id' => (int) $factorBrandId
        );
    }

    /**
     * @param array $body
     * @return array
     */
    protected function post(array $body)
    {
        $url = ErpOrganizationClient::branchAccessUrl();
        $credential = ErpOrganizationClient::readCredential();
        if ($url === '' || $credential === '' || !function_exists('curl_init')) {
            return array('ok' => false, 'message' => 'ERP branch-access endpoint is not configured.');
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return array('ok' => false, 'message' => 'ERP branch-access URL is invalid.');
        }
        $encoded = json_encode($body);
        if ($encoded === false) {
            return array('ok' => false, 'message' => 'ERP branch-access request encoding failed.');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            return array('ok' => false, 'message' => 'ERP branch-access connection could not be opened.');
        }
        curl_setopt($handle, CURLOPT_POST, true);
        curl_setopt($handle, CURLOPT_POSTFIELDS, $encoded);
        curl_setopt($handle, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Accept: application/json',
            'X-ERP-Authorization-Key: ' . $credential,
            'X-ERP-Scope: authorization:read'
        ));
        curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($handle, CURLOPT_TIMEOUT, 8);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_errno($handle);
        curl_close($handle);
        if ($error !== 0 || !is_string($raw)) {
            return array('ok' => false, 'message' => 'ERP branch-access provider was unreachable.');
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || $status >= 400) {
            return array(
                'ok' => false,
                'message' => is_array($decoded) && isset($decoded['message'])
                    ? (string) $decoded['message']
                    : ('ERP branch-access HTTP ' . $status),
                'http' => $status
            );
        }

        return array(
            'ok' => true,
            'http' => $status,
            'data' => isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $decoded
        );
    }
}
