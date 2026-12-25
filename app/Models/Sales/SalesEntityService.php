<?php

namespace App\Models\Sales;

class SalesEntityService
{
    public function catalogMeta(): array
    {
        return array(
            array('key' => 'leads', 'label' => 'Leads'),
            array('key' => 'contacts', 'label' => 'Contacts'),
            array('key' => 'accounts', 'label' => 'Accounts'),
            array('key' => 'deals', 'label' => 'Deals'),
            array('key' => 'quotes', 'label' => 'Quotes'),
            array('key' => 'orders', 'label' => 'Sales Orders'),
            array('key' => 'invoices', 'label' => 'Invoices'),
        );
    }

    public function list($resource, array $query = array()): array
    {
        $items = $this->itemsFor($resource);
        $q = strtolower(trim((string) ($query['q'] ?? '')));
        $status = strtolower(trim((string) ($query['status'] ?? '')));
        if ($q !== '') {
            $items = array_values(array_filter($items, function ($row) use ($q) {
                $hay = strtolower(json_encode($row));
                return strpos($hay, $q) !== false;
            }));
        }
        if ($status !== '') {
            $items = array_values(array_filter($items, function ($row) use ($status) {
                return strtolower((string) ($row['stage'] ?? '')) === $status;
            }));
        }
        return array('items' => $items, 'total' => count($items), 'resource' => $resource);
    }

    public function get($resource, $id): array
    {
        foreach ($this->itemsFor($resource) as $row) {
            if ((string) ($row['id'] ?? '') === (string) $id) {
                return $row;
            }
        }
        throw new \InvalidArgumentException('Record not found.');
    }

    public function create($resource, array $payload): array
    {
        return array_merge(array('id' => strtoupper(substr($resource, 0, 2)) . '-NEW', 'resource' => $resource), $payload);
    }

    public function update($resource, $id, array $payload): array
    {
        return array_merge(array('id' => (int) $id, 'resource' => $resource), $payload);
    }

    public function delete($resource, $id): array
    {
        return array('deleted' => true, 'id' => (int) $id, 'resource' => $resource);
    }

    public function getSettings($key = 'general'): array
    {
        return array('key' => $key, 'values' => array('theme' => 'light', 'currency' => 'INR'));
    }

    public function saveSettings($key, array $values): array
    {
        return array('key' => $key, 'values' => $values);
    }

    public function listNotifications(): array
    {
        return array('items' => SalesDemoCatalog::notifications());
    }

    public function markNotificationRead($id = null, $all = false): array
    {
        return array('id' => $id, 'all' => (bool) $all, 'unread' => $all ? 0 : 2);
    }

    private function itemsFor($resource): array
    {
        switch ($resource) {
            case 'leads':
                return SalesDemoCatalog::leads();
            case 'contacts':
                return SalesDemoCatalog::contacts();
            case 'accounts':
                return SalesDemoCatalog::accounts();
            case 'deals':
            case 'opportunities':
                return SalesDemoCatalog::deals();
            case 'quotes':
            case 'quotations':
                return SalesDemoCatalog::quotes();
            case 'orders':
                return SalesDemoCatalog::orders();
            case 'invoices':
                return SalesDemoCatalog::invoices();
            case 'campaigns':
                return SalesDemoCatalog::campaigns();
            case 'products':
                return SalesDemoCatalog::products();
            case 'activities':
                return SalesDemoCatalog::activities();
            case 'follow-ups':
                return SalesDemoCatalog::followUps();
            default:
                return array();
        }
    }
}
