<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AssetRegistryModel;
use App\Models\AssetManagement\AssetRequestModel;

class AssetRegistrationController extends AssetManagementBaseController
{
    public function procurementSources()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            return $this->ok((new AssetRegistryModel())->listProcurementRegistrationSources(
                (int) $this->moduleUser['brand_id'],
                $nature
            ));
        });
    }

    public function procurementSource($id = 0)
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            $nature = strtolower(trim((string) ($this->request->getGet('nature') ?? '')));
            return $this->ok((new AssetRegistryModel())->getProcurementRegistrationSource(
                (int) $this->moduleUser['brand_id'],
                (int) $id,
                $nature
            ));
        });
    }

    public function lookupPhysical()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $identity = trim((string) ($this->request->getGet('identity') ?? $this->request->getGet('asset_id') ?? ''));
            if ($identity === '') {
                $payload = $this->payload();
                $identity = trim((string) ($payload['identity'] ?? $payload['asset_id'] ?? ''));
            }
            $data = (new AssetRegistryModel())->lookupPhysical((int) $this->moduleUser['brand_id'], $identity);
            return $this->ok($data);
        });
    }

    public function registerPhysical()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $payload = $this->payload();
            $payload = $this->applyProcurementSource($payload, 'physical');
            $identity = trim((string) ($payload['identity'] ?? $payload['asset_id'] ?? $payload['tag_id'] ?? ''));
            $links = array(
                'procurement_id' => (int) ($payload['procurement_id'] ?? 0),
                'source_module' => trim((string) ($payload['source_module'] ?? 'AssetsTag')),
                'source_reference' => trim((string) ($payload['source_reference'] ?? '')),
                'erp_request_id' => (int) ($payload['erp_request_id'] ?? $payload['request_id'] ?? 0),
                'erp_request_no' => trim((string) ($payload['erp_request_no'] ?? $payload['request_no'] ?? '')),
                'inventory_reference' => trim((string) ($payload['inventory_reference'] ?? '')),
                'received_event_at' => trim((string) ($payload['received_event_at'] ?? '')),
                'intended_user_id' => (int) ($payload['intended_user_id'] ?? 0),
                'intended_user_code' => trim((string) ($payload['intended_user_code'] ?? $payload['intended_grid_id'] ?? '')),
                'intended_user_name' => trim((string) ($payload['intended_user_name'] ?? '')),
                'branch_name' => trim((string) ($payload['branch_name'] ?? '')),
                'notes' => trim((string) ($payload['notes'] ?? '')),
                'warranty_provider' => trim((string) ($payload['warranty_provider'] ?? '')),
                'warranty_start' => trim((string) ($payload['warranty_start'] ?? '')),
                'warranty_end' => trim((string) ($payload['warranty_end'] ?? '')),
                'warranty_status' => trim((string) ($payload['warranty_status'] ?? '')),
                'maintenance_required' => $payload['maintenance_required'] ?? 0,
                'maintenance_frequency' => trim((string) ($payload['maintenance_frequency'] ?? 'quarterly')),
                'maintenance_interval_days' => (int) ($payload['maintenance_interval_days'] ?? 0),
                'maintenance_start' => trim((string) ($payload['maintenance_start'] ?? '')),
                'last_maintenance' => trim((string) ($payload['last_maintenance'] ?? '')),
                'next_maintenance' => trim((string) ($payload['next_maintenance'] ?? '')),
                'maintenance_reminder_days' => (int) ($payload['maintenance_reminder_days'] ?? 7),
                'maintenance_provider' => trim((string) ($payload['maintenance_provider'] ?? '')),
                'maintenance_estimated_cost' => (float) ($payload['maintenance_estimated_cost'] ?? 0),
                'maintenance_instructions' => trim((string) ($payload['maintenance_instructions'] ?? '')),
                'open_repair' => trim((string) ($payload['open_repair'] ?? '')),
                'repair_cost' => $payload['repair_cost'] ?? 0,
            );

            if ($links['erp_request_id'] > 0 && ($links['intended_user_name'] === '' || $links['erp_request_no'] === '')) {
                try {
                    $req = (new AssetRequestModel())->findForAdmin($links['erp_request_id'], $this->moduleUser);
                    if ($req) {
                        $links['erp_request_no'] = $links['erp_request_no'] !== '' ? $links['erp_request_no'] : (string) ($req['request_no'] ?? '');
                        $payloadReq = is_array($req['request_payload'] ?? null) ? $req['request_payload'] : array();
                        if ($links['intended_user_name'] === '' && !empty($payloadReq['intended_assignees'])) {
                            $first = is_array($payloadReq['intended_assignees'][0] ?? null)
                                ? $payloadReq['intended_assignees'][0]
                                : array('name' => (string) ($payloadReq['intended_assignees'][0] ?? ''));
                            $links['intended_user_name'] = (string) ($first['name'] ?? $first['grid_id'] ?? '');
                            $links['intended_user_code'] = (string) ($first['grid_id'] ?? $first['employee_code'] ?? $links['intended_user_code']);
                            $links['intended_user_id'] = (int) ($first['user_id'] ?? $links['intended_user_id']);
                        }
                        $meta = is_array($req['meta'] ?? null) ? $req['meta'] : array();
                        if ($links['received_event_at'] === '' && !empty($meta['asset_management_received_at'])) {
                            $links['received_event_at'] = (string) $meta['asset_management_received_at'];
                        }
                    }
                } catch (\Throwable $e) {
                    // non-fatal
                }
            }

            try {
                $detail = (new AssetRegistryModel())->registerPhysical($this->moduleUser, $identity, $links);
                return $this->ok($detail, 'Physical asset registered in AMS.', 201);
            } catch (\RuntimeException $e) {
                if (!empty($e->amsPayload) && ($e->amsPayload['code'] ?? '') === 'already_registered') {
                    return $this->response->setStatusCode(409)->setJSON(array(
                        'success' => false,
                        'message' => 'Asset already registered',
                        'data' => $e->amsPayload,
                        'meta' => $this->csrfMeta(),
                    ));
                }
                throw $e;
            }
        });
    }

    public function registerDigital()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $payload = $this->applyProcurementSource($this->payload(), 'digital');
            $detail = (new AssetRegistryModel())->registerDigital($this->moduleUser, $payload);
            return $this->ok($detail, 'Digital asset registered in AMS.', 201);
        });
    }

    public function registerPhysicalManual()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            $payload = $this->applyProcurementSource($this->payload(), 'physical');
            $detail = (new AssetRegistryModel())->registerPhysicalManual($this->moduleUser, $payload);
            return $this->ok($detail, 'Untagged physical asset registered with AMS ID.', 201);
        });
    }

    public function recent()
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () {
            return $this->ok((new AssetRegistryModel())->listRegistered((int) $this->moduleUser['brand_id'], array(
                'limit' => min(100, max(1, (int) ($this->request->getGet('limit') ?? 50))),
                'search' => $this->request->getGet('search'),
            )));
        });
    }

    public function show($id = '')
    {
        if (!$this->requireRoles(array('owner', 'admin', 'manager'))) {
            return $this->deniedJson();
        }
        return $this->safe(function () use ($id) {
            return $this->ok((new AssetRegistryModel())->getDetail(
                (int) $this->moduleUser['brand_id'],
                rawurldecode((string) $id)
            ));
        });
    }

    /**
     * Procurement values are resolved again on the server. The browser may
     * prefill the form, but it cannot register an ineligible or different case.
     */
    protected function applyProcurementSource(array $payload, $nature)
    {
        $procurementId = (int) ($payload['procurement_id'] ?? 0);
        if ($procurementId < 1) {
            return $payload;
        }

        $source = (new AssetRegistryModel())->getProcurementRegistrationSource(
            (int) $this->moduleUser['brand_id'],
            $procurementId,
            $nature
        );
        // Keep independent concepts: nature, type/category, manufacturer, model, serial, tag.
        // Never copy a model name (e.g. "Latitude 7450") into asset_type.
        $category = trim((string) ($source['category'] ?? ''));
        $assetType = trim((string) ($source['asset_type'] ?? $source['product_type'] ?? $category));
        if ($assetType === '' || strcasecmp($assetType, (string) ($source['model'] ?? '')) === 0) {
            $assetType = $category !== '' ? $category : ($nature === 'digital' ? 'Software / Subscription' : 'Physical Asset');
        }

        $authoritative = array(
            'procurement_id' => (int) $source['procurement_id'],
            'source_module' => 'ams_procurement',
            'source' => 'ams_procurement',
            'source_reference' => (string) $source['source_reference'],
            'procurement_reference' => (string) ($source['procurement_reference'] ?? $source['source_reference'] ?? ''),
            'po_reference' => (string) ($source['po_reference'] ?? ''),
            'grn_reference' => (string) ($source['grn_reference'] ?? ''),
            'erp_request_id' => (int) $source['request_id'],
            'erp_request_no' => (string) $source['request_no'],
            'asset_name' => (string) $source['asset_name'],
            'asset_nature' => $nature === 'digital' ? 'digital' : 'physical',
            'category' => $category,
            'asset_type' => $assetType,
            'manufacturer' => (string) $source['manufacturer'],
            'model' => (string) $source['model'],
            'serial_number' => (string) ($source['serial_number'] ?? $payload['serial_number'] ?? ''),
            'department_id' => (int) $source['department_id'],
            'department_name' => (string) $source['department_name'],
            'purchase_date' => (string) $source['received_date'],
            'finance_reference' => (string) $source['finance_reference'],
            'purchase_amount' => (float) $source['approved_amount'],
            'currency' => (string) $source['currency'],
            'notes' => trim((string) ($payload['notes'] ?? $source['specifications'])),
        );

        if ($nature === 'physical') {
            // Legacy column inventory_reference stores procurement/PO reference (not Inventory module).
            $poRef = (string) ($source['po_reference'] ?? '');
            $authoritative['inventory_reference'] = $poRef;
            $authoritative['procurement_reference'] = $poRef !== '' ? $poRef : (string) $authoritative['procurement_reference'];
            $authoritative['received_event_at'] = (string) $source['received_date'];
            $authoritative['warranty_provider'] = (string) $source['warranty']['provider'];
            $authoritative['warranty_start'] = (string) $source['warranty']['start'];
            $authoritative['warranty_end'] = (string) $source['warranty']['end'];
            $authoritative['warranty_status'] = (string) $source['warranty']['status'];
        } else {
            $digital = $source['digital'];
            $manufacturer = (string) ($source['manufacturer'] ?? '');
            $authoritative['product_service'] = (string) $source['asset_name'];
            $authoritative['brand'] = $manufacturer;
            $authoritative['provider_vendor'] = $manufacturer;
            $authoritative['plan_edition'] = (string) $digital['plan_name'];
            $authoritative['license_reference'] = (string) $digital['subscription_reference'];
            $authoritative['account_reference'] = (string) $digital['admin_email'];
            $authoritative['assigned_email'] = (string) $digital['admin_email'];
            $authoritative['number_of_seats'] = (int) $digital['seat_count'];
            $authoritative['activation_date'] = (string) $digital['start_date'];
            $authoritative['expiry_date'] = (string) $digital['plan_end_date'];
            $authoritative['renewal_date'] = (string) $digital['plan_end_date'];
            $authoritative['billing_frequency'] = (string) $digital['billing_cycle'];
            $authoritative['auto_renewal'] = (int) $digital['auto_renewal'];
        }

        return array_merge($payload, $authoritative);
    }
}
