<?php

namespace App\Services\Integration;

use Config\ErpIntegration;
use RuntimeException;

/**
 * HTTP client for Inventory public module APIs (items, GRNs, PO receipts).
 * Used by Procurement/Finance when ERP_INTEGRATION_API_ONLY is on.
 * PHP 7.4.33 compatible.
 */
class InventoryModuleApiClient
{
    /** @var string */
    protected $baseUrl;

    /** @var string */
    protected $apiKey;

    /** @var int */
    protected $timeoutSeconds = 20;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null)
    {
        $this->baseUrl = rtrim($baseUrl !== null ? $baseUrl : ErpIntegration::inventoryApiBase(), '/');
        $this->apiKey = $apiKey !== null ? $apiKey : ErpIntegration::moduleApiKey();
    }

    public function listItems(array $params = array()): array
    {
        return $this->get('items', $params);
    }

    public function getItem(int $itemId, array $params = array()): array
    {
        return $this->get('items/' . (int) $itemId, $params);
    }

    public function lookupItems(array $params = array()): array
    {
        return $this->get('items/lookup', $params);
    }

    public function listItemChanges(array $params = array()): array
    {
        return $this->get('items/changes', $params);
    }

    public function getGrn(int $grnId, array $params = array()): array
    {
        return $this->get('grns/' . (int) $grnId, $params);
    }

    public function listPoReceipts(int $poId, array $params = array()): array
    {
        return $this->get('purchase-orders/' . (int) $poId . '/receipts', $params);
    }

    /**
     * Sum accepted/received qty for a PO line item from receipt DTOs.
     *
     * @return array{po_id:int,lines:array<int,array>,total_received:float,receipts:array}
     */
    public function summarizePoReceipts(int $poId, array $params = array()): array
    {
        $response = $this->listPoReceipts($poId, $params);
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : $response;
        $receipts = isset($data['receipts']) && is_array($data['receipts']) ? $data['receipts'] : array();

        $byItem = array();
        $totalReceived = 0.0;
        foreach ($receipts as $receipt) {
            if (!is_array($receipt) || empty($receipt['lines']) || !is_array($receipt['lines'])) {
                continue;
            }
            foreach ($receipt['lines'] as $line) {
                if (!is_array($line)) {
                    continue;
                }
                $itemId = (int) ($line['source_item_id'] ?? 0);
                $qty = (float) ($line['accepted_quantity'] ?? $line['received_quantity'] ?? 0);
                $key = $itemId > 0 ? (string) $itemId : ('code:' . (string) ($line['item_code'] ?? ''));
                if (!isset($byItem[$key])) {
                    $byItem[$key] = array(
                        'source_item_id' => $itemId,
                        'item_code' => (string) ($line['item_code'] ?? ''),
                        'item_name' => (string) ($line['item_name'] ?? ''),
                        'received_quantity' => 0.0,
                    );
                }
                $byItem[$key]['received_quantity'] += $qty;
                $totalReceived += $qty;
            }
        }

        return array(
            'po_id' => $poId,
            'lines' => array_values($byItem),
            'total_received' => $totalReceived,
            'receipts' => $receipts,
        );
    }

    protected function get(string $path, array $query = array()): array
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (!empty($query)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
        }

        $headers = array(
            'Accept: application/json',
            'X-Module-API-Key: ' . $this->apiKey,
            'X-ERP-API-Key: ' . $this->apiKey,
        );

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutSeconds);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($errno) {
                throw new RuntimeException('Inventory API request failed: ' . $error);
            }
            if ($status >= 400) {
                $msg = 'Inventory API HTTP ' . $status;
                $decoded = json_decode((string) $body, true);
                if (is_array($decoded) && !empty($decoded['message'])) {
                    $msg .= ': ' . $decoded['message'];
                }
                throw new RuntimeException($msg);
            }

            $decoded = json_decode((string) $body, true);
            if (!is_array($decoded)) {
                throw new RuntimeException('Inventory API returned invalid JSON.');
            }
            return $decoded;
        }

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ),
        ));
        $body = @file_get_contents($url, false, $context);
        if ($body === false) {
            throw new RuntimeException('Inventory API request failed (stream).');
        }
        $decoded = json_decode((string) $body, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Inventory API returned invalid JSON.');
        }
        return $decoded;
    }
}
