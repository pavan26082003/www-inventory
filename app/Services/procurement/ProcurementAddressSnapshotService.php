<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Immutable delivery-address snapshots.
 * Corrections create a new version; address fields are never updated in place.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementAddressSnapshotService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    public function isEnabled($brandId)
    {
        return $this->caps->isWorkflowEnabled((int) $brandId, 'wf_rfq_address_enabled');
    }

    /**
     * Create snapshot version 1 (or next version if group provided).
     *
     * @param int $brandId
     * @param array $address
     * @param array $meta source, created_by, snapshot_group_id (optional for correction)
     * @return array{success:bool,message?:string,data?:array}
     */
    public function createSnapshot($brandId, array $address, array $meta = array())
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand required.');
        }

        $groupId = trim((string) ($meta['snapshot_group_id'] ?? ''));
        $version = 1;
        if ($groupId === '') {
            $groupId = 'ADDR-' . $brandId . '-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        } else {
            $latest = $this->db->table('proc_pm_delivery_address_snapshots')
                ->select('version_no')
                ->where('brand_id', $brandId)
                ->where('snapshot_group_id', $groupId)
                ->orderBy('version_no', 'DESC')
                ->get(1)
                ->getRowArray();
            $version = !empty($latest['version_no']) ? ((int) $latest['version_no'] + 1) : 1;
        }

        $fields = $this->normalizeAddress($address);
        $fullText = $this->buildFullText($fields);

        $now = date('Y-m-d H:i:s');
        $row = array(
            'brand_id' => $brandId,
            'snapshot_group_id' => $groupId,
            'version_no' => $version,
            'source' => (string) ($meta['source'] ?? 'procurement'),
            'location_name' => $fields['location_name'],
            'company_or_branch_name' => $fields['company_or_branch_name'],
            'contact_person' => $fields['contact_person'],
            'contact_phone' => $fields['contact_phone'],
            'address_line1' => $fields['address_line1'],
            'address_line2' => $fields['address_line2'],
            'area_locality' => $fields['area_locality'],
            'city' => $fields['city'],
            'district' => $fields['district'],
            'state' => $fields['state'],
            'postal_code' => $fields['postal_code'],
            'country' => $fields['country'],
            'landmark' => $fields['landmark'],
            'delivery_instructions' => $fields['delivery_instructions'],
            'receiving_hours' => $fields['receiving_hours'],
            'loading_instructions' => $fields['loading_instructions'],
            'location_reference_id' => $fields['location_reference_id'],
            'branch_id' => $fields['branch_id'],
            'full_address_text' => $fullText,
            'created_by' => !empty($meta['created_by']) ? (int) $meta['created_by'] : null,
            'created_at' => $now,
        );

        $this->db->table('proc_pm_delivery_address_snapshots')->insert($row);
        $id = (int) $this->db->insertID();
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Unable to store address snapshot.');
        }

        $row['id'] = $id;
        return array('success' => true, 'data' => $row);
    }

    /**
     * Correction = new version in same group; returns new snapshot id.
     */
    public function correctSnapshot($brandId, $currentSnapshotId, array $address, array $meta = array())
    {
        $brandId = (int) $brandId;
        $currentSnapshotId = (int) $currentSnapshotId;
        $current = $this->getById($brandId, $currentSnapshotId);
        if (empty($current)) {
            return array('success' => false, 'message' => 'Current address snapshot not found.');
        }
        $meta['snapshot_group_id'] = $current['snapshot_group_id'];
        $meta['source'] = isset($meta['source']) ? $meta['source'] : 'procurement_correction';
        return $this->createSnapshot($brandId, $address, $meta);
    }

    public function getById($brandId, $snapshotId)
    {
        $brandId = (int) $brandId;
        $snapshotId = (int) $snapshotId;
        if ($brandId <= 0 || $snapshotId <= 0) {
            return null;
        }
        try {
            $row = $this->db->table('proc_pm_delivery_address_snapshots')
                ->where('brand_id', $brandId)
                ->where('id', $snapshotId)
                ->get(1)
                ->getRowArray();
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Build address array from sourcing request / inventory payload.
     */
    public function fromSourcingOrPayload(array $sourcing, array $payload = array())
    {
        $src = array_merge($sourcing, $payload);
        $delivery = isset($payload['delivery_address']) && is_array($payload['delivery_address'])
            ? $payload['delivery_address']
            : array();

        $textAddress = '';
        if (!empty($delivery) && isset($delivery['address_line1'])) {
            $base = $delivery;
        } else {
            $textAddress = trim((string) ($src['delivery_address'] ?? ($src['warehouse_address'] ?? '')));
            $base = array(
                'location_name' => (string) ($src['delivery_warehouse_name'] ?? ($src['location_name'] ?? ($delivery['location_name'] ?? ''))),
                'address_line1' => $textAddress,
                'city' => (string) ($src['city'] ?? ($delivery['city'] ?? '')),
                'state' => (string) ($src['state'] ?? ($delivery['state'] ?? '')),
                'postal_code' => (string) ($src['postal_code'] ?? ($delivery['postal_code'] ?? '')),
                'country' => (string) ($src['country'] ?? ($delivery['country'] ?? '')),
                'contact_person' => (string) ($src['contact_person'] ?? ($delivery['contact_person'] ?? '')),
                'contact_phone' => (string) ($src['contact_phone'] ?? ($delivery['contact_phone'] ?? '')),
                'branch_id' => (int) ($src['branch_id'] ?? ($delivery['branch_id'] ?? 0)),
                'location_reference_id' => (string) ($src['delivery_warehouse_id'] ?? ($src['location_reference_id'] ?? ($delivery['location_reference_id'] ?? ''))),
                'company_or_branch_name' => (string) ($src['company_or_branch_name'] ?? ($delivery['company_or_branch_name'] ?? '')),
                'delivery_instructions' => (string) ($src['delivery_instructions'] ?? ($delivery['delivery_instructions'] ?? '')),
            );
            if (!empty($delivery)) {
                $base = array_merge($base, $delivery);
            }
        }

        return $this->normalizeAddress($base);
    }

    public function vendorSafeView(array $snapshot)
    {
        return array(
            'location_name' => (string) ($snapshot['location_name'] ?? ''),
            'company_or_branch_name' => (string) ($snapshot['company_or_branch_name'] ?? ''),
            'contact_person' => (string) ($snapshot['contact_person'] ?? ''),
            'contact_phone' => (string) ($snapshot['contact_phone'] ?? ''),
            'address_line1' => (string) ($snapshot['address_line1'] ?? ''),
            'address_line2' => (string) ($snapshot['address_line2'] ?? ''),
            'area_locality' => (string) ($snapshot['area_locality'] ?? ''),
            'city' => (string) ($snapshot['city'] ?? ''),
            'district' => (string) ($snapshot['district'] ?? ''),
            'state' => (string) ($snapshot['state'] ?? ''),
            'postal_code' => (string) ($snapshot['postal_code'] ?? ''),
            'country' => (string) ($snapshot['country'] ?? ''),
            'landmark' => (string) ($snapshot['landmark'] ?? ''),
            'delivery_instructions' => (string) ($snapshot['delivery_instructions'] ?? ''),
            'receiving_hours' => (string) ($snapshot['receiving_hours'] ?? ''),
            'loading_instructions' => (string) ($snapshot['loading_instructions'] ?? ''),
            'full_address_text' => (string) ($snapshot['full_address_text'] ?? ''),
            // Internal IDs intentionally omitted for vendor-facing surfaces.
        );
    }

    public function attachToEntity($brandId, $entityTable, $entityId, $snapshotId)
    {
        $brandId = (int) $brandId;
        $entityId = (int) $entityId;
        $snapshotId = (int) $snapshotId;
        $allowed = array('proc_pm_sourcing_requests', 'proc_pm_rfqs', 'proc_pm_purchase_orders');
        if (!in_array($entityTable, $allowed, true) || $brandId <= 0 || $entityId <= 0 || $snapshotId <= 0) {
            return false;
        }
        try {
            $this->db->table($entityTable)
                ->where('id', $entityId)
                ->where('brand_id', $brandId)
                ->set('delivery_address_snapshot_id', $snapshotId)
                ->update();
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function normalizeAddress(array $a)
    {
        $get = function ($keys) use ($a) {
            foreach ((array) $keys as $k) {
                if (isset($a[$k]) && trim((string) $a[$k]) !== '') {
                    return trim((string) $a[$k]);
                }
            }
            return '';
        };

        return array(
            'location_name' => $get(array('location_name', 'delivery_location_name', 'delivery_warehouse_name')),
            'company_or_branch_name' => $get(array('company_or_branch_name', 'branch_name', 'company_name')),
            'contact_person' => $get(array('contact_person', 'delivery_contact_person')),
            'contact_phone' => $get(array('contact_phone', 'delivery_contact_phone', 'phone')),
            'address_line1' => $get(array('address_line1', 'address1', 'delivery_address')),
            'address_line2' => $get(array('address_line2', 'address2')),
            'area_locality' => $get(array('area_locality', 'area', 'locality')),
            'city' => $get(array('city')),
            'district' => $get(array('district')),
            'state' => $get(array('state')),
            'postal_code' => $get(array('postal_code', 'pincode', 'zip')),
            'country' => $get(array('country')),
            'landmark' => $get(array('landmark')),
            'delivery_instructions' => $get(array('delivery_instructions', 'instructions')),
            'receiving_hours' => $get(array('receiving_hours')),
            'loading_instructions' => $get(array('loading_instructions', 'loading_or_unloading_instructions')),
            'location_reference_id' => $get(array('location_reference_id', 'delivery_warehouse_id', 'warehouse_id')),
            'branch_id' => (int) ($a['branch_id'] ?? 0) > 0 ? (int) $a['branch_id'] : null,
        );
    }

    private function buildFullText(array $fields)
    {
        $parts = array();
        foreach (array(
            'location_name', 'company_or_branch_name', 'address_line1', 'address_line2', 'area_locality',
            'city', 'district', 'state', 'postal_code', 'country', 'landmark',
        ) as $k) {
            if (!empty($fields[$k])) {
                $parts[] = $fields[$k];
            }
        }
        return implode(', ', $parts);
    }
}
