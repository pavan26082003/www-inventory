<?php

namespace App\Services\Crm\Social;

use App\Models\Sales\SalesBaseModel;

/**
 * Matches a verified webhook to one active connection.
 * Never uses the first saved connection when the account id does not match.
 */
class SocialWebhookRouter
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    /**
     * @param array<int,string> $ids
     * @return array{status:string,connection:?array<string,mixed>}
     */
    public function match(string $provider, array $ids): array
    {
        $ids = $this->cleanIds($ids);
        $empty = array('status' => 'unmatched', 'connection' => null);
        if (!$ids || !$this->model->tableExists('crm_social_connections')) {
            return $empty;
        }
        $keys = $provider === 'instagram'
            ? array('instagram')
            : ($provider === 'whatsapp' ? array('whatsapp') : array('facebook', 'messenger'));
        $b = $this->model->db()->table('crm_social_connections');
        $b->whereIn('provider_key', $keys);
        $b->groupStart();
        $b->whereIn('external_account_id', $ids);
        $b->orWhereIn('external_page_id', $ids);
        $b->orWhereIn('external_business_id', $ids);
        if ($this->model->db()->fieldExists('phone_number_id', 'crm_social_connections')) {
            $b->orWhereIn('phone_number_id', $ids);
        }
        $b->groupEnd();
        $rows = $b->orderBy('id', 'DESC')->get()->getResultArray();
        $active = array();
        foreach ($rows as $row) {
            if (!$this->isActive($row)) {
                continue;
            }
            $active[] = $row;
        }
        if (!$active) {
            return $empty;
        }
        $brands = array();
        foreach ($active as $row) {
            $brands[$this->brandKey($row)] = true;
        }
        if (count($brands) !== 1) {
            return array('status' => 'ambiguous', 'connection' => null);
        }
        return array('status' => 'matched', 'connection' => $active[0]);
    }

    /**
     * @param array<string,mixed>|null $json
     * @return array<int,string>
     */
    public function accountIds($json): array
    {
        if (!is_array($json)) {
            return array();
        }
        $ids = array();
        $entries = isset($json['entry']) && is_array($json['entry']) ? $json['entry'] : array();
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $ids[] = (string) ($entry['id'] ?? '');
            $changes = isset($entry['changes']) && is_array($entry['changes']) ? $entry['changes'] : array();
            foreach ($changes as $change) {
                $value = isset($change['value']) && is_array($change['value']) ? $change['value'] : array();
                $meta = isset($value['metadata']) && is_array($value['metadata']) ? $value['metadata'] : array();
                $ids[] = (string) ($meta['phone_number_id'] ?? '');
                $ids[] = (string) ($meta['display_phone_number'] ?? '');
            }
        }
        return $this->cleanIds($ids);
    }

    /**
     * @param array<string,mixed>|null $json
     * @return array<int,array<string,string>>
     */
    public function messages($json, string $provider): array
    {
        if (!is_array($json)) {
            return array();
        }
        $out = array();
        $entries = isset($json['entry']) && is_array($json['entry']) ? $json['entry'] : array();
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            if ($provider === 'whatsapp') {
                $changes = isset($entry['changes']) && is_array($entry['changes']) ? $entry['changes'] : array();
                foreach ($changes as $change) {
                    $value = isset($change['value']) && is_array($change['value']) ? $change['value'] : array();
                    $messages = isset($value['messages']) && is_array($value['messages']) ? $value['messages'] : array();
                    foreach ($messages as $message) {
                        if (!is_array($message)) {
                            continue;
                        }
                        $text = '';
                        if (isset($message['text']['body'])) {
                            $text = (string) $message['text']['body'];
                        } elseif (!empty($message['type'])) {
                            $text = ucfirst((string) $message['type']);
                        }
                        $out[] = array(
                            'id' => (string) ($message['id'] ?? ''),
                            'from' => (string) ($message['from'] ?? ''),
                            'text' => trim($text),
                        );
                    }
                }
                continue;
            }
            $messaging = isset($entry['messaging']) && is_array($entry['messaging']) ? $entry['messaging'] : array();
            foreach ($messaging as $message) {
                if (!is_array($message) || empty($message['message']) || !is_array($message['message'])) {
                    continue;
                }
                $out[] = array(
                    'id' => (string) ($message['message']['mid'] ?? ''),
                    'from' => (string) ($message['sender']['id'] ?? ''),
                    'text' => trim((string) ($message['message']['text'] ?? '')),
                );
            }
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function isActive(array $row): bool
    {
        $status = (string) ($row['connection_status'] ?? '');
        if ($status === 'Not Connected' || $status === 'Disconnected') {
            return false;
        }
        return trim((string) ($row['encrypted_access_token'] ?? '')) !== '';
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function brandKey(array $row): string
    {
        $factor = trim((string) ($row['factor_brand_id'] ?? ''));
        if ($factor !== '') {
            return 'f:' . $factor;
        }
        return 'b:' . (int) ($row['company_id'] ?? 0) . ':' . (int) ($row['brand_id'] ?? 0);
    }

    /**
     * @param array<int,mixed> $ids
     * @return array<int,string>
     */
    protected function cleanIds(array $ids): array
    {
        $out = array();
        foreach ($ids as $id) {
            $id = trim((string) $id);
            if ($id === '' || strlen($id) > 80) {
                continue;
            }
            $out[$id] = $id;
        }
        return array_values($out);
    }
}
