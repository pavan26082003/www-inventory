<?php

namespace App\Models\AssetManagement;

/**
 * AMS Asset Registration gate.
 * Physical assets keep external Asset ID as canonical link to AssetsTag API.
 * Employee assignment lives only in AMS — never inferred from company ownership.
 */
class AssetRegistryModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_asset_registrations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = array();

    public function ensureReady()
    {
        $ok = $this->ensureSchema();
        $this->syncPhysicalDisplayIdsToTag();
        return $ok;
    }

    /**
     * Lookup physical asset from AssetsTag by QR / Tag / Asset ID.
     * Does not require AMS registration. Reports if already registered.
     */
    public function lookupPhysical($brandId, $identity)
    {
        $this->ensureReady();
        $identity = trim((string) $identity);
        if ($identity === '') {
            throw new \InvalidArgumentException('Scan or enter an Asset ID / Tag ID.');
        }

        $response = (new AssetsTagClient())->getAsset($identity, (int) $brandId);
        if (empty($response['success']) || !is_array($response['data'])) {
            throw new \RuntimeException((string) ($response['message'] ?? 'Asset not found in asset master API.'));
        }

        $source = $response['data'];
        $externalId = $this->resolveExternalId($source);
        $existing = $this->findPhysicalByExternal((int) $brandId, $externalId);

        return array(
            'found' => true,
            'already_registered' => $existing !== null,
            'registration' => $existing ? $this->presentRegistration($existing) : null,
            'source' => $this->presentSourceAsset($source),
            'warranty' => $existing
                ? $this->lifecycleFromRegistration($existing, 'warranty', $this->extractWarranty($source, $this->presentSourceAsset($source)))
                : $this->extractWarranty($source, $this->presentSourceAsset($source)),
            'maintenance' => $existing
                ? $this->lifecycleFromRegistration($existing, 'maintenance', $this->extractMaintenance($source, $this->presentSourceAsset($source)))
                : $this->extractMaintenance($source, $this->presentSourceAsset($source)),
            'company_ownership' => array(
                'assigned' => !empty($source['companyOwnershipAssigned'])
                    || trim((string) ($source['assignedTo'] ?? '')) !== '',
                'assigned_to' => (string) ($source['assignedTo'] ?? ''),
                'note' => 'Company / organization ownership is not employee assignment.',
            ),
            'employee_assignment' => $existing
                ? $this->presentEmployeeAssignment($existing)
                : array('assigned' => false, 'status' => 'not_assigned', 'message' => 'NOT ASSIGNED'),
        );
    }

    /**
     * Procurement cases that have crossed the receiving / activation gate and
     * still have capacity available for Asset Registration.
     */
    public function listProcurementRegistrationSources($brandId, $nature = '')
    {
        $this->ensureReady();
        $brandId = (int) $brandId;
        $nature = strtolower(trim((string) $nature));
        if (!in_array($nature, array('physical', 'digital'), true)) {
            throw new \InvalidArgumentException('Asset nature must be physical or digital.');
        }
        if (!$this->db->tableExists('amserp_procurements')) {
            return array('rows' => array(), 'total' => 0);
        }

        $builder = $this->db->table('amserp_procurements')
            ->where('brand_id', $brandId)
            ->where('asset_type', $nature)
            ->where('deleted', 0);
        if ($nature === 'physical') {
            $builder->whereIn('status', array('partially_received', 'received', 'completed'))
                ->where('received_qty >', 0);
        } else {
            $builder->whereIn('status', array('digital_active', 'completed'))
                ->where('activated_at IS NOT NULL', null, false);
        }

        $cases = $builder->orderBy('updated_at', 'DESC')->limit(100)->get()->getResultArray();
        $rows = array();
        foreach ($cases as $case) {
            $source = $this->presentProcurementRegistrationSource($case);
            if ((int) $source['remaining_quantity'] > 0) {
                $rows[] = $source;
            }
        }
        return array('rows' => $rows, 'total' => count($rows));
    }

    public function getProcurementRegistrationSource($brandId, $procurementId, $nature = '')
    {
        $this->ensureReady();
        if (!$this->db->tableExists('amserp_procurements')) {
            throw new \RuntimeException('Procurement is not available.');
        }
        $row = $this->db->table('amserp_procurements')
            ->where('id', (int) $procurementId)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('Procurement case not found.');
        }
        $expected = strtolower(trim((string) $nature));
        if ($expected !== '' && (string) $row['asset_type'] !== $expected) {
            throw new \RuntimeException('The selected procurement case does not match this registration type.');
        }

        $source = $this->presentProcurementRegistrationSource($row);
        if (empty($source['eligible'])) {
            throw new \RuntimeException((string) $source['eligibility_message']);
        }
        if ((int) $source['remaining_quantity'] < 1) {
            throw new \RuntimeException('All eligible assets from this procurement case are already registered.');
        }
        return $source;
    }

    protected function presentProcurementRegistrationSource(array $case)
    {
        $id = (int) ($case['id'] ?? 0);
        $nature = (string) ($case['asset_type'] ?? 'physical');
        $sourceReference = 'procurement:' . $id;
        $registered = (int) $this->db->table($this->table)
            ->where('brand_id', (int) $case['brand_id'])
            ->where('deleted', 0)
            ->where('source_module', 'ams_procurement')
            ->groupStart()
                ->where('source_reference', $sourceReference)
                ->orWhere('source_reference', (string) ($case['procurement_no'] ?? ''))
            ->groupEnd()
            ->countAllResults();

        $eligible = false;
        $capacity = 0;
        $message = '';
        if ($nature === 'physical') {
            $capacity = max(0, (int) ($case['received_qty'] ?? 0));
            $eligible = in_array((string) ($case['status'] ?? ''), array('partially_received', 'received', 'completed'), true)
                && $capacity > 0;
            $message = $eligible
                ? 'Accepted physical units are ready for registration.'
                : 'Physical assets become available after at least one unit is accepted through receiving.';
        } else {
            $capacity = 1;
            $eligible = in_array((string) ($case['status'] ?? ''), array('digital_active', 'completed'), true)
                && !empty($case['activated_at']);
            $message = $eligible
                ? 'Activated digital subscription is ready for registration.'
                : 'Digital assets become available only after Finance approval, payment receipt and activation.';
        }

        $latestGrn = null;
        $warranty = null;
        $po = null;
        if ($nature === 'physical') {
            if ($this->db->tableExists('amserp_procurement_grns')) {
                $latestGrn = $this->db->table('amserp_procurement_grns')
                    ->where('procurement_id', $id)->where('deleted', 0)
                    ->where('grn_type', 'purchase')->orderBy('id', 'DESC')->get(1)->getRowArray();
            }
            if ($this->db->tableExists('amserp_procurement_warranties')) {
                $warranty = $this->db->table('amserp_procurement_warranties')
                    ->where('procurement_id', $id)->where('deleted', 0)
                    ->where('record_type', 'coverage')->orderBy('id', 'DESC')->get(1)->getRowArray();
            }
            if ($this->db->tableExists('amserp_purchase_orders')) {
                $po = $this->db->table('amserp_purchase_orders')
                    ->where('procurement_id', $id)->where('deleted', 0)
                    ->orderBy('id', 'DESC')->get(1)->getRowArray();
            }
        }

        return array(
            'procurement_id' => $id,
            'procurement_no' => (string) ($case['procurement_no'] ?? ''),
            'nature' => $nature,
            'status' => (string) ($case['status'] ?? ''),
            'eligible' => $eligible,
            'eligibility_message' => $message,
            'source_module' => 'ams_procurement',
            'source_reference' => $sourceReference,
            'asset_name' => (string) ($case['product_name'] ?? ''),
            'category' => (string) ($case['category'] ?? ''),
            'subcategory' => (string) ($case['subcategory'] ?? ''),
            'manufacturer' => (string) ($case['manufacturer'] ?? ''),
            'model' => (string) ($case['model_name'] ?? ''),
            'specifications' => (string) ($case['specifications'] ?? ''),
            'department_id' => (int) ($case['department_id'] ?? 0),
            'department_name' => (string) ($case['department_name'] ?? ''),
            'request_id' => (int) ($case['source_request_id'] ?? 0),
            'request_no' => (string) ($case['source_request_no'] ?? ''),
            'currency' => (string) ($case['currency'] ?? 'INR'),
            'approved_amount' => (float) ($case['approved_amount'] ?? 0),
            'finance_reference' => (string) ($case['current_finance_request_no'] ?? ''),
            'registered_quantity' => $registered,
            'eligible_quantity' => $capacity,
            'remaining_quantity' => max(0, $capacity - $registered),
            'received_date' => (string) ($latestGrn['delivery_date'] ?? ''),
            'po_reference' => (string) ($po['po_no'] ?? ''),
            'warranty' => array(
                'provider' => (string) ($warranty['provider'] ?? ''),
                'start' => (string) ($warranty['start_date'] ?? ''),
                'end' => (string) ($warranty['end_date'] ?? ''),
                'status' => !empty($warranty['end_date']) && strtotime((string) $warranty['end_date']) < strtotime(date('Y-m-d')) ? 'Expired' : (!empty($warranty) ? 'Active' : ''),
                'coverage' => (string) ($warranty['coverage'] ?? ''),
            ),
            'digital' => array(
                'plan_name' => (string) ($case['digital_plan_name'] ?? ''),
                'billing_cycle' => (string) ($case['digital_billing_cycle'] ?? ''),
                'subscription_reference' => (string) ($case['digital_subscription_ref'] ?? ''),
                'admin_email' => (string) ($case['digital_admin_email'] ?? ''),
                'start_date' => (string) ($case['digital_start_date'] ?? ''),
                'plan_end_date' => (string) ($case['digital_renewal_date'] ?? ''),
                'auto_renewal' => !empty($case['auto_renew']) ? 1 : 0,
                'seat_count' => max(1, (int) ($case['seat_count'] ?? 1)),
            ),
        );
    }

    protected function assertProcurementRegistrationCapacity($brandId, $nature, array $data)
    {
        $procurementId = (int) ($data['procurement_id'] ?? 0);
        if ($procurementId < 1) {
            return null;
        }
        return $this->getProcurementRegistrationSource((int) $brandId, $procurementId, $nature);
    }

    public function registerPhysical(array $user, $identity, array $links = array())
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $this->assertProcurementRegistrationCapacity($brandId, 'physical', $links);
        $lookup = $this->lookupPhysical($brandId, $identity);

        if (!empty($lookup['already_registered'])) {
            $err = new \RuntimeException('Asset already registered');
            $err->amsPayload = array(
                'code' => 'already_registered',
                'registration' => $lookup['registration'],
                'employee_assignment' => $lookup['employee_assignment'],
            );
            throw $err;
        }

        $source = $lookup['source'];
        $externalId = (string) ($source['asset_id'] ?? '');
        if ($externalId === '') {
            throw new \RuntimeException('External Asset ID is missing from the source API response.');
        }

        // Always reuse the existing physical tag when one is present on the source asset.
        $existingTagId = $this->resolveSourceTagId($source, $externalId);
        // Prefer the physical tag/grid as the AMS asset id — do not show a separate AST- code as primary.
        $displayId = $this->preferredPhysicalAssetId(array(
            'external_tag_id' => $existingTagId,
            'external_asset_id' => $externalId,
            'display_asset_id' => $externalId,
            'asset_nature' => 'physical',
        ));

        $now = date('Y-m-d H:i:s');
        $registrationNo = $this->nextNumber($this->table, 'registration_no', 'REG-' . date('Ym') . '-', $brandId);

        $row = array(
            'brand_id' => $brandId,
            'registration_no' => $registrationNo,
            'asset_nature' => 'physical',
            'external_asset_id' => $externalId,
            'external_tag_id' => $existingTagId !== '' ? $existingTagId : $displayId,
            'digital_asset_id' => null,
            'display_asset_id' => $displayId,
            'asset_name' => (string) ($source['asset_name'] ?? 'Physical Asset'),
            'category' => (string) ($source['category'] ?? ''),
            'asset_type' => (string) (
                $source['asset_type']
                ?? $source['type']
                ?? $source['product_type']
                ?? $source['category']
                ?? 'Physical Asset'
            ),
            'brand_name' => (string) ($source['brand'] ?? ''),
            'branch_name' => (string) ($source['branch'] ?? ($links['branch_name'] ?? '')),
            'location_name' => (string) ($source['location'] ?? ''),
            'serial_or_license' => (string) ($source['serial_number'] ?? ''),
            'source_module' => (string) ($links['source_module'] ?? $source['source_module'] ?? 'AssetsTag'),
            'source_reference' => (string) ($links['source_reference'] ?? $source['source_reference'] ?? ''),
            'erp_request_id' => !empty($links['erp_request_id']) ? (int) $links['erp_request_id'] : null,
            'erp_request_no' => (string) ($links['erp_request_no'] ?? ''),
            'inventory_reference' => (string) ($links['inventory_reference'] ?? ''),
            'received_event_at' => !empty($links['received_event_at']) ? (string) $links['received_event_at'] : null,
            'intended_user_id' => !empty($links['intended_user_id']) ? (int) $links['intended_user_id'] : null,
            'intended_user_code' => (string) ($links['intended_user_code'] ?? ''),
            'intended_user_name' => (string) ($links['intended_user_name'] ?? ''),
            'registration_status' => 'registered',
            'lifecycle_status' => 'available',
            'employee_assignment_status' => 'unassigned',
            'active_assignment_id' => null,
            'digital_meta_json' => json_encode(
                array_merge(
                    array(
                        'manufacturer' => (string) ($source['manufacturer'] ?? $source['brand'] ?? ''),
                        'model' => (string) ($source['model'] ?? ''),
                    ),
                    $this->buildLifecycleMetaPayload(
                        $links,
                        $this->extractWarranty(array(), $source),
                        $this->extractMaintenance(array(), $source)
                    )
                ),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            'notes' => (string) ($links['notes'] ?? ''),
            'registered_by_user_id' => $this->actorId($user),
            'registered_by_name' => $this->actorName($user),
            'registered_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        return $this->transactionResult(function () use ($row, $user, $source, $links) {
            $this->db->table($this->table)->insert($row);
            $id = (int) $this->db->insertID();
            $this->appendRegistryEvent(
                (int) $row['brand_id'],
                $id,
                (string) $row['display_asset_id'],
                'asset.registered',
                'registered',
                $user,
                array(
                    'nature' => 'physical',
                    'external_asset_id' => $row['external_asset_id'],
                    'source' => $source,
                    'links' => $links,
                )
            );

            // Mark AMS registration on source asset metadata only when a real tag exists in AssetsTag.
            if ($this->registrationHasRealAssetsTag($row)) {
                try {
                    (new AssetsTagClient())->updateAsset($row['external_asset_id'], array(
                        'source_payload' => array(
                            'ams_registered' => true,
                            'ams_registration_id' => $id,
                            'ams_registration_no' => $row['registration_no'],
                            'ams_registered_at' => $row['registered_at'],
                            'employee_assignment' => array(
                                'assigned' => false,
                                'status' => 'not_assigned',
                            ),
                        ),
                    ), (int) $row['brand_id']);
                } catch (\Throwable $e) {
                    log_message('error', 'AMS physical register writeback: {message}', array('message' => $e->getMessage()));
                }
            }

            if (!empty($links['erp_request_id'])) {
                $this->linkRequestAfterRegistration((int) $links['erp_request_id'], $user, $row['display_asset_id'], $id, $row['registration_no']);
            }

            $this->syncMaintenanceScheduleAfterRegister($user, $id, $row);

            return $this->getDetail((int) $row['brand_id'], $row['display_asset_id']);
        });
    }

    public function registerDigital(array $user, array $data)
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $this->assertProcurementRegistrationCapacity($brandId, 'digital', $data);
        $name = trim((string) ($data['asset_name'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $plan = trim((string) ($data['plan_edition'] ?? $data['plan'] ?? ''));
        $planEnd = trim((string) ($data['renewal_date'] ?? $data['expiry_date'] ?? ''));
        $licenseReference = trim((string) ($data['license_reference'] ?? $data['subscription_reference'] ?? ''));
        if ($name === '' || $category === '' || $plan === '' || $licenseReference === '' || $planEnd === '') {
            throw new \InvalidArgumentException('Asset Name, Category, Plan, Subscription Reference and Plan End / Renewal Date are required for digital registration.');
        }

        $now = date('Y-m-d H:i:s');
        $registrationNo = $this->nextNumber($this->table, 'registration_no', 'REG-' . date('Ym') . '-', $brandId);
        $digitalId = $this->nextNumber($this->table, 'digital_asset_id', 'DIG-' . date('Ym') . '-', $brandId);
        $totalSeats = max(1, (int) ($data['total_quantity'] ?? $data['number_of_seats'] ?? $data['seats'] ?? 1));

        $meta = array(
            'product_service' => trim((string) ($data['product_service'] ?? $data['product'] ?? $name)),
            'plan_edition' => $plan,
            'provider_vendor' => trim((string) ($data['provider_vendor'] ?? $data['provider'] ?? '')),
            'license_reference' => $licenseReference,
            'account_reference' => trim((string) ($data['account_reference'] ?? '')),
            'number_of_seats' => $totalSeats,
            'total_quantity' => $totalSeats,
            'available_seats' => $totalSeats,
            'assigned_seats' => 0,
            'purchase_date' => trim((string) ($data['purchase_date'] ?? '')),
            'activation_date' => trim((string) ($data['activation_date'] ?? '')),
            'expiry_date' => $planEnd,
            'renewal_date' => $planEnd,
            'billing_frequency' => trim((string) ($data['billing_frequency'] ?? '')),
            'subscription_duration' => trim((string) ($data['subscription_duration'] ?? '')),
            'auto_renewal' => !empty($data['auto_renewal']) ? 1 : 0,
            'purchase_amount' => (float) ($data['purchase_amount'] ?? 0),
            'renewal_cost' => (float) ($data['renewal_cost'] ?? $data['purchase_amount'] ?? 0),
            'renewal_reminder_days' => max(1, (int) ($data['renewal_reminder_days'] ?? $data['reminder_days'] ?? 30)),
            'currency' => trim((string) ($data['currency'] ?? 'INR')),
            'finance_reference' => trim((string) ($data['finance_reference'] ?? '')),
            'assigned_email' => trim((string) ($data['assigned_email'] ?? '')),
        );
        $digitalType = trim((string) ($data['asset_type'] ?? $data['digital_category'] ?? $category));
        if ($digitalType === '') {
            $digitalType = 'Software / Subscription';
        }

        $row = array(
            'brand_id' => $brandId,
            'registration_no' => $registrationNo,
            'asset_nature' => 'digital',
            'external_asset_id' => null,
            'external_tag_id' => null,
            'digital_asset_id' => $digitalId,
            'display_asset_id' => $digitalId,
            'asset_name' => $name,
            'category' => $category,
            'asset_type' => $digitalType,
            'brand_name' => trim((string) ($data['brand'] ?? $meta['provider_vendor'])),
            'branch_name' => trim((string) ($data['branch'] ?? '')),
            'location_name' => '',
            'serial_or_license' => $meta['license_reference'],
            'source_module' => trim((string) ($data['source'] ?? $data['source_module'] ?? 'manual_digital')),
            'source_reference' => trim((string) ($data['source_reference'] ?? $meta['finance_reference'])),
            'erp_request_id' => !empty($data['erp_request_id']) ? (int) $data['erp_request_id'] : (!empty($data['original_request_id']) ? (int) $data['original_request_id'] : null),
            'erp_request_no' => trim((string) ($data['erp_request_no'] ?? $data['original_request'] ?? '')),
            'inventory_reference' => null,
            'received_event_at' => null,
            'intended_user_id' => !empty($data['intended_user_id']) ? (int) $data['intended_user_id'] : null,
            'intended_user_code' => trim((string) ($data['intended_user_code'] ?? '')),
            'intended_user_name' => trim((string) ($data['intended_user_name'] ?? '')),
            'registration_status' => 'registered',
            'lifecycle_status' => 'available',
            'employee_assignment_status' => 'unassigned',
            'active_assignment_id' => null,
            'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'registered_by_user_id' => $this->actorId($user),
            'registered_by_name' => $this->actorName($user),
            'registered_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        return $this->transactionResult(function () use ($row, $user, $meta) {
            // Digital registration is AMS-owned and manual/import based only.
            // It must never create or update a record through the physical Asset API.
            $this->db->table($this->table)->insert($row);
            $id = (int) $this->db->insertID();
            $this->appendRegistryEvent(
                (int) $row['brand_id'],
                $id,
                (string) $row['display_asset_id'],
                'asset.registered',
                'registered',
                $user,
                array(
                    'nature' => 'digital',
                    'digital_meta' => $meta,
                    'external_asset_id' => null,
                    'synced_to_assetstag' => false,
                )
            );

            if (!empty($row['erp_request_id'])) {
                $this->linkRequestAfterRegistration((int) $row['erp_request_id'], $user, $row['display_asset_id'], $id, $row['registration_no']);
            }

            return $this->getDetail((int) $row['brand_id'], $row['display_asset_id']);
        });
    }

    public function listRegistered($brandId, array $filters = array())
    {
        $this->ensureReady();
        $limit = min(500, max(1, (int) ($filters['limit'] ?? 200)));
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0);

        $nature = strtolower(trim((string) ($filters['nature'] ?? $filters['asset_type'] ?? '')));
        if ($nature === 'physical' || $nature === 'digital') {
            $builder->where('asset_nature', $nature);
        }

        $assignment = strtolower(trim((string) ($filters['assignment_status'] ?? '')));
        if ($assignment === 'assigned' || $assignment === 'unassigned') {
            $builder->where('employee_assignment_status', $assignment);
        }

        $lifecycle = strtolower(trim((string) ($filters['lifecycle_status'] ?? '')));
        if ($lifecycle !== '') {
            $builder->where('lifecycle_status', $lifecycle);
        }

        $availability = strtolower(trim((string) ($filters['availability'] ?? '')));
        if ($availability === 'available') {
            $builder->where('employee_assignment_status', 'unassigned')
                ->whereIn('lifecycle_status', array('available', 'registered', 'returned'));
        } elseif ($availability === 'unavailable') {
            $builder->groupStart()
                ->where('employee_assignment_status', 'assigned')
                ->orWhereNotIn('lifecycle_status', array('available', 'registered', 'returned'))
                ->groupEnd();
        }

        if (!empty($filters['category'])) {
            $builder->like('category', trim((string) $filters['category']));
        }
        if (!empty($filters['brand'])) {
            $builder->like('brand_name', trim((string) $filters['brand']));
        }
        if (!empty($filters['branch'])) {
            $builder->like('branch_name', trim((string) $filters['branch']));
        }
        if (!empty($filters['source'])) {
            $builder->like('source_module', trim((string) $filters['source']));
        }
        if (!empty($filters['registered_from'])) {
            $builder->where('registered_at >=', trim((string) $filters['registered_from']) . ' 00:00:00');
        }
        if (!empty($filters['registered_to'])) {
            $builder->where('registered_at <=', trim((string) $filters['registered_to']) . ' 23:59:59');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('display_asset_id', $search)
                ->orLike('external_asset_id', $search)
                ->orLike('digital_asset_id', $search)
                ->orLike('registration_no', $search)
                ->orLike('asset_name', $search)
                ->orLike('serial_or_license', $search)
                ->orLike('category', $search)
                ->groupEnd();
        }

        if (!empty($filters['assigned_to_user_id'])) {
            $uid = (int) $filters['assigned_to_user_id'];
            $ids = $this->db->table('amserp_asset_assignments')
                ->select('registration_id')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->where('assignment_status', 'active')
                ->groupStart()
                    ->where('employee_user_id', $uid)
                    ->orWhere('responsible_head_user_id', $uid)
                ->groupEnd()
                ->get()->getResultArray();
            $regIds = array_map(static function ($r) { return (int) $r['registration_id']; }, $ids);
            if (!$regIds) {
                return array(
                    'rows' => array(),
                    'summary' => array('total' => 0, 'physical' => 0, 'digital' => 0, 'available' => 0, 'assigned' => 0),
                    'message' => 'No assigned assets for this employee.',
                );
            }
            $builder->whereIn('id', $regIds)->where('employee_assignment_status', 'assigned');
        }

        $rows = $builder->orderBy('registered_at', 'DESC')->limit($limit)->get()->getResultArray();
        $scheduleMap = $this->loadScheduleMapForRegistrations((int) $brandId, $rows);
        $cycleMap = $this->loadOpenCycleMapForRegistrations((int) $brandId, $rows);
        $out = array();
        foreach ($rows as $row) {
            $sched = isset($scheduleMap[(int) $row['id']]) ? $scheduleMap[(int) $row['id']] : null;
            $cycle = isset($cycleMap[(int) $row['id']]) ? $cycleMap[(int) $row['id']] : null;
            $tracking = $this->toTrackingRow($row, $sched, $cycle);
            if (!empty($filters['needs_maintenance']) && empty($tracking['needs_maintenance']) && empty($tracking['needs_renewal'])) {
                continue;
            }
            if (!empty($filters['service_signal']) && strtolower((string) $filters['service_signal']) === 'maintenance') {
                if (empty($tracking['needs_maintenance'])) {
                    continue;
                }
            }
            $out[] = $tracking;
        }

        return array(
            'rows' => $out,
            'summary' => $this->summarize($out),
            'message' => 'Registered AMS assets loaded.',
        );
    }

    /**
     * Active maintenance schedules keyed by registration_id (earliest due first).
     */
    protected function loadScheduleMapForRegistrations($brandId, array $registrations)
    {
        if (!$registrations || !$this->db->tableExists('amserp_maintenance_schedules')) {
            return array();
        }
        $regIds = array();
        foreach ($registrations as $reg) {
            $id = (int) ($reg['id'] ?? 0);
            if ($id > 0) {
                $regIds[] = $id;
            }
        }
        if (!$regIds) {
            return array();
        }
        $rows = $this->db->table('amserp_maintenance_schedules')
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->whereIn('registration_id', $regIds)
            ->whereIn('status', array('active', 'in_progress'))
            ->orderBy('next_scheduled_at', 'ASC')
            ->get()->getResultArray();
        $map = array();
        foreach ($rows as $row) {
            $rid = (int) ($row['registration_id'] ?? 0);
            if ($rid <= 0 || isset($map[$rid])) {
                continue;
            }
            $map[$rid] = $row;
        }
        return $map;
    }

    /**
     * Open maintenance cycles keyed by registration_id.
     */
    protected function loadOpenCycleMapForRegistrations($brandId, array $registrations)
    {
        if (!$registrations || !$this->db->tableExists('amserp_maintenance_cycles')) {
            return array();
        }
        $regIds = array();
        foreach ($registrations as $reg) {
            $id = (int) ($reg['id'] ?? 0);
            if ($id > 0) {
                $regIds[] = $id;
            }
        }
        if (!$regIds) {
            return array();
        }
        $open = array('upcoming', 'due', 'overdue', 'scheduled', 'in_maintenance', 'work_completed');
        try {
            $rows = $this->db->table('amserp_maintenance_cycles')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->whereIn('registration_id', $regIds)
                ->whereIn('status', $open)
                ->orderBy('due_date', 'ASC')
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $map = array();
        foreach ($rows as $row) {
            $rid = (int) ($row['registration_id'] ?? 0);
            if ($rid <= 0 || isset($map[$rid])) {
                continue;
            }
            if (strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital') {
                continue;
            }
            $map[$rid] = $row;
        }
        return $map;
    }

    /**
     * Recent AMS activity for audits dashboard (asset events + ops tickets).
     */
    public function listRecentActivity($brandId, $limit = 60)
    {
        $this->ensureReady();
        $brandId = (int) $brandId;
        $limit = min(100, max(10, (int) $limit));
        $items = array();

        $events = $this->db->table('amserp_asset_events')
            ->where('brand_id', $brandId)
            ->orderBy('created_at', 'DESC')
            ->limit((int) ceil($limit * 0.6))
            ->get()->getResultArray();
        foreach ($events as $ev) {
            $items[] = array(
                'kind' => 'asset_event',
                'at' => (string) ($ev['created_at'] ?? ''),
                'title' => (string) ($ev['event_type'] ?? 'Asset event'),
                'status' => (string) ($ev['status'] ?? ''),
                'actor' => (string) ($ev['actor_name'] ?? ''),
                'asset_id' => (string) ($ev['asset_id'] ?? ''),
                'reference' => (string) ($ev['entity_type'] ?? ''),
            );
        }

        if ($this->db->tableExists('amserp_ops_tickets')) {
            $tickets = $this->db->table('amserp_ops_tickets')
                ->where('brand_id', $brandId)
                ->where('deleted', 0)
                ->orderBy('created_at', 'DESC')
                ->limit((int) ceil($limit * 0.5))
                ->get()->getResultArray();
            foreach ($tickets as $t) {
                $items[] = array(
                    'kind' => (string) ($t['ticket_type'] ?? 'ops'),
                    'at' => (string) ($t['created_at'] ?? ''),
                    'title' => ucwords(str_replace('_', ' ', (string) ($t['ticket_type'] ?? 'ticket'))) . ' #' . (int) ($t['id'] ?? 0),
                    'status' => (string) ($t['status'] ?? ''),
                    'actor' => (string) ($t['employee_name'] ?? $t['created_by_name'] ?? ''),
                    'asset_id' => (string) ($t['asset_id'] ?? ''),
                    'reference' => (string) ($t['ticket_no'] ?? ''),
                );
            }
        }

        usort($items, static function ($a, $b) {
            return strcmp((string) ($b['at'] ?? ''), (string) ($a['at'] ?? ''));
        });

        return array_slice($items, 0, $limit);
    }

    public function getDetail($brandId, $identity)
    {
        $this->ensureReady();
        $reg = $this->findRegistration((int) $brandId, $identity);
        if (!$reg) {
            throw new \RuntimeException('Registered asset not found in AMS.');
        }

        $presented = $this->presentRegistration($reg);
        $scheduleMap = $this->loadScheduleMapForRegistrations((int) $brandId, array($reg));
        $cycleMap = $this->loadOpenCycleMapForRegistrations((int) $brandId, array($reg));
        $sched = isset($scheduleMap[(int) $reg['id']]) ? $scheduleMap[(int) $reg['id']] : null;
        $openCycle = isset($cycleMap[(int) $reg['id']]) ? $cycleMap[(int) $reg['id']] : null;
        $tracking = $this->toTrackingRow($reg, $sched, $openCycle);
        $assignment = $this->getActiveAssignmentRow((int) $reg['id']);
        $events = $this->listEvents((int) $brandId, (int) $reg['id']);

        $source = null;
        $warranty = array();
        $maintenance = array();
        $storedLife = $this->decodeJson($reg['digital_meta_json'] ?? null);

        if ((string) $reg['asset_nature'] === 'physical' && !empty($reg['external_asset_id'])) {
            try {
                $response = (new AssetsTagClient())->getAsset((string) $reg['external_asset_id'], (int) $brandId);
                if (!empty($response['success']) && is_array($response['data'])) {
                    $source = $this->presentSourceAsset($response['data']);
                    $warranty = $this->extractWarranty($response['data'], $source);
                    $maintenance = $this->extractMaintenance($response['data'], $source);
                }
            } catch (\Throwable $e) {
                log_message('error', 'AMS detail source fetch: {message}', array('message' => $e->getMessage()));
            }
        } else {
            $source = array(
                'asset_id' => (string) ($reg['digital_asset_id'] ?? $reg['display_asset_id'] ?? ''),
                'asset_name' => (string) $reg['asset_name'],
                'category' => (string) $reg['category'],
                'nature' => (string) ($reg['asset_nature'] ?? 'digital'),
                'digital_meta' => $storedLife,
            );
        }

        // Prefer AMS-registered lifecycle fields when present.
        $warranty = $this->lifecycleFromRegistration($reg, 'warranty', $warranty);
        $maintenance = $this->lifecycleFromRegistration($reg, 'maintenance', $maintenance);

        $employee = $this->presentEmployeeAssignment($reg, $assignment);
        $canAssign = $tracking['can_assign'];
        $canTransfer = $tracking['can_transfer'];
        $documents = $this->listAssetDocuments((int) $brandId, (string) ($reg['display_asset_id'] ?? $identity));

        return array_merge($tracking, array(
            'registration' => $presented,
            'source' => $source,
            'notes' => (string) ($reg['notes'] ?? ''),
            'digital_details' => (string) ($reg['asset_nature'] ?? '') === 'digital' ? array(
                'plan_edition' => (string) ($storedLife['plan_edition'] ?? ''),
                'provider_vendor' => (string) ($storedLife['provider_vendor'] ?? ''),
                'license_reference' => (string) ($storedLife['license_reference'] ?? $reg['serial_or_license'] ?? ''),
                'account_reference' => (string) ($storedLife['account_reference'] ?? ''),
                'activation_date' => (string) ($storedLife['activation_date'] ?? ''),
                'expiry_date' => (string) ($storedLife['expiry_date'] ?? ''),
                'renewal_date' => (string) ($storedLife['renewal_date'] ?? ''),
                'billing_frequency' => (string) ($storedLife['billing_frequency'] ?? ''),
                'subscription_duration' => (string) ($storedLife['subscription_duration'] ?? ''),
                'auto_renewal' => !empty($storedLife['auto_renewal']),
                'purchase_amount' => (float) ($storedLife['purchase_amount'] ?? 0),
                'renewal_cost' => (float) ($storedLife['renewal_cost'] ?? $storedLife['purchase_amount'] ?? 0),
                'renewal_reminder_days' => AssetRegistryModel::digitalRenewalReminderDays($storedLife),
                'finance_reference' => (string) ($storedLife['finance_reference'] ?? ''),
                'total_seats' => (int) ($storedLife['total_quantity'] ?? $storedLife['number_of_seats'] ?? 0),
                'assigned_seats' => (int) ($storedLife['assigned_seats'] ?? 0),
                'available_seats' => (int) ($storedLife['available_seats'] ?? 0),
            ) : array(),
            'employee_assignment' => $employee,
            'warranty' => $warranty,
            'maintenance' => $maintenance,
            'documents' => $documents,
            'timeline' => $events,
            'intended_assignee' => array(
                'user_id' => (int) ($reg['intended_user_id'] ?? 0),
                'grid_id' => (string) ($reg['intended_user_code'] ?? ''),
                'name' => (string) ($reg['intended_user_name'] ?? ''),
            ),
            'can_assign' => $canAssign,
            'can_transfer' => $canTransfer,
            'company_ownership_note' => 'Company ownership from source API is not employee assignment.',
        ));
    }

    public function findRegistration($brandId, $identity)
    {
        $this->ensureReady();
        $identity = trim((string) $identity);
        if ($identity === '') {
            return null;
        }
        $builder = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->groupStart()
            ->where('display_asset_id', $identity)
            ->orWhere('external_asset_id', $identity)
            ->orWhere('digital_asset_id', $identity)
            ->orWhere('registration_no', $identity)
            ->orWhere('external_tag_id', $identity)
            ->groupEnd();
        return $builder->get(1)->getRowArray();
    }

    public function findPhysicalByExternal($brandId, $externalId)
    {
        $externalId = trim((string) $externalId);
        if ($externalId === '') {
            return null;
        }
        return $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->where('asset_nature', 'physical')
            ->where('external_asset_id', $externalId)
            ->get(1)->getRowArray();
    }

    /**
     * Register a physical asset that has no external tag (furniture, AC, etc.).
     * Generates a unique AMS tag ID when none is provided.
     */
    public function registerPhysicalManual(array $user, array $data)
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $this->assertProcurementRegistrationCapacity($brandId, 'physical', $data);
        $name = trim((string) ($data['asset_name'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        if ($name === '' || $category === '') {
            throw new \InvalidArgumentException('Asset Name and Category are required.');
        }

        $providedTag = trim((string) ($data['tag_id'] ?? $data['external_tag_id'] ?? ''));
        if ($providedTag !== '') {
            if ($this->tagIdExists($brandId, $providedTag)) {
                throw new \InvalidArgumentException('Tag ID "' . $providedTag . '" is already registered. Use a different tag or leave blank to auto-generate.');
            }
            $tagId = $providedTag;
        } else {
            $tagId = $this->generateUniquePhysicalTagId($brandId);
        }

        $now = date('Y-m-d H:i:s');
        $registrationNo = $this->nextNumber($this->table, 'registration_no', 'REG-' . date('Ym') . '-', $brandId);

        $row = array(
            'brand_id' => $brandId,
            'registration_no' => $registrationNo,
            'asset_nature' => 'physical',
            'external_asset_id' => $tagId,
            'external_tag_id' => $tagId,
            'digital_asset_id' => null,
            'display_asset_id' => $tagId,
            'asset_name' => $name,
            'category' => $category,
            'asset_type' => trim((string) ($data['asset_type'] ?? $data['type'] ?? '')),
            'brand_name' => trim((string) ($data['brand'] ?? '')),
            'branch_name' => trim((string) ($data['branch'] ?? $data['branch_name'] ?? '')),
            'location_name' => trim((string) ($data['location'] ?? $data['location_name'] ?? '')),
            'serial_or_license' => trim((string) ($data['serial_number'] ?? '')),
            'source_module' => trim((string) ($data['source'] ?? 'ams_manual_physical')),
            'source_reference' => trim((string) ($data['source_reference'] ?? '')),
            'erp_request_id' => !empty($data['erp_request_id']) ? (int) $data['erp_request_id'] : null,
            'erp_request_no' => trim((string) ($data['erp_request_no'] ?? '')),
            'inventory_reference' => null,
            'received_event_at' => null,
            'intended_user_id' => null,
            'intended_user_code' => '',
            'intended_user_name' => '',
            'registration_status' => 'registered',
            'lifecycle_status' => 'available',
            'employee_assignment_status' => 'unassigned',
            'assignment_scope' => 'unassigned',
            'active_assignment_id' => null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'department_name' => trim((string) ($data['department'] ?? $data['department_name'] ?? '')),
            'branch_id' => !empty($data['branch_id']) ? (int) $data['branch_id'] : null,
            'digital_meta_json' => json_encode(
                array_merge(
                    array(
                        'manufacturer' => trim((string) ($data['manufacturer'] ?? '')),
                        'model' => trim((string) ($data['model'] ?? '')),
                        'generated_tag' => $providedTag === '',
                    ),
                    $this->buildLifecycleMetaPayload($data)
                ),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'registered_by_user_id' => $this->actorId($user),
            'registered_by_name' => $this->actorName($user),
            'registered_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        return $this->transactionResult(function () use ($row, $user) {
            $this->db->table($this->table)->insert($row);
            $id = (int) $this->db->insertID();
            $this->appendRegistryEvent(
                (int) $row['brand_id'], $id, (string) $row['display_asset_id'],
                'asset.registered', 'registered', $user,
                array(
                    'nature' => 'physical',
                    'untagged' => true,
                    'tag_id' => $row['external_tag_id'],
                    'generated_tag' => !empty($this->decodeJson($row['digital_meta_json'] ?? null)['generated_tag']),
                )
            );
            // Share this transaction's connection so registration + outbox are
            // committed atomically; no orphan remote job or unsynchronized row.
            $outboxId = (new AmsIntegrationOutbox($this->db))->enqueue(
                (int) $row['brand_id'],
                'registration',
                (string) $id,
                'asset.create',
                array(
                    'tag_192' => (string) $row['external_tag_id'],
                    'unique_id' => (string) $row['external_tag_id'],
                    'asset_id' => (string) $row['display_asset_id'],
                    'asset_tag_id' => (string) $row['external_tag_id'],
                    'asset_name' => (string) $row['asset_name'],
                    'category_name' => (string) $row['category'],
                    'brand_name' => (string) $row['brand_name'],
                    'model_name' => (string) ($this->decodeJson($row['digital_meta_json'] ?? null)['model'] ?? ''),
                    'serial_no' => (string) $row['serial_or_license'],
                    'branch_name' => (string) $row['branch_name'],
                    'department_name' => (string) $row['department_name'],
                    'location_name' => (string) $row['location_name'],
                    'status' => 'active',
                    'source_module' => 'asset_management',
                    'source_reference_no' => (string) ($row['source_reference'] ?: $row['registration_no']),
                    'notes' => (string) $row['notes'],
                ),
                (int) $row['brand_id'] . ':registration:' . $id . ':asset.create'
            );
            if ($outboxId <= 0) {
                throw new \RuntimeException('Physical asset was not queued for Asset Master synchronization.');
            }
            $this->syncMaintenanceScheduleAfterRegister($user, $id, $row);
            return $this->getDetail((int) $row['brand_id'], $row['display_asset_id']);
        });
    }

    /**
     * Create/update preventive schedule from registration maintenance config.
     */
    protected function syncMaintenanceScheduleAfterRegister(array $user, $id, array $row)
    {
        try {
            $meta = $this->decodeJson($row['digital_meta_json'] ?? null);
            $mnt = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();
            (new MaintenanceScheduleModel())->syncFromRegistration($user, array_merge($row, array('id' => (int) $id)), $mnt);
        } catch (\Throwable $e) {
            log_message('error', 'AMS maintenance schedule sync: {message}', array('message' => $e->getMessage()));
        }
    }

    /**
     * Prefer an existing physical tag from the source asset; never invent a new one when registering a tagged asset.
     */
    protected function resolveSourceTagId(array $source, $fallbackAssetId = '')
    {
        $candidates = array(
            $source['tag_id'] ?? '',
            $source['asset_tag_id'] ?? '',
            $source['tag192'] ?? '',
            $source['unique_id'] ?? '',
            $source['uniqueId'] ?? '',
        );
        if (!empty($source['raw']) && is_array($source['raw'])) {
            $raw = $source['raw'];
            $candidates[] = $raw['tag192'] ?? '';
            $candidates[] = $raw['tag_192'] ?? '';
            $candidates[] = $raw['uniqueId'] ?? '';
            $candidates[] = $raw['assetTagId'] ?? '';
            $candidates[] = $raw['asset_tag_id'] ?? '';
        }
        foreach ($candidates as $candidate) {
            $tag = trim((string) $candidate);
            if ($tag !== '') {
                return $tag;
            }
        }
        // Last resort: the asset ID itself is the identity / tag on many masters.
        return trim((string) $fallbackAssetId);
    }

    /**
     * Unique AMS tag for assets registered without an existing physical tag.
     */
    protected function generateUniquePhysicalTagId($brandId)
    {
        $prefix = 'AMS-TAG-' . date('Ym') . '-';
        for ($attempt = 0; $attempt < 25; $attempt++) {
            $candidate = $this->nextNumber($this->table, 'external_tag_id', $prefix, (int) $brandId);
            // nextNumber reads latest by column; also guard display_asset_id / external_asset_id collisions.
            if (!$this->tagIdExists((int) $brandId, $candidate)) {
                return $candidate;
            }
            // Force bump if collision on another column.
            $prefix = 'AMS-TAG-' . date('Ym') . date('d') . '-';
        }
        return 'AMS-TAG-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }

    protected function tagIdExists($brandId, $tagId)
    {
        $tagId = trim((string) $tagId);
        if ($tagId === '') {
            return false;
        }
        $row = $this->db->table($this->table)
            ->select('id')
            ->where('brand_id', (int) $brandId)
            ->where('deleted', 0)
            ->groupStart()
                ->where('external_tag_id', $tagId)
                ->orWhere('display_asset_id', $tagId)
                ->orWhere('external_asset_id', $tagId)
            ->groupEnd()
            ->get(1)->getRowArray();
        return $row !== null;
    }

    public function createAssignment(array $user, $assetIdentity, array $assignee, array $details = array())
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Only AMS-registered assets can be assigned. Register the asset first.');
        }

        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        if (in_array($life, array('maintenance', 'incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired', 'beyond_repair'), true)) {
            throw new \RuntimeException('This asset cannot be assigned while in ' . $life . ' status.');
        }

        $scope = strtolower(trim((string) ($details['assignment_scope'] ?? $assignee['assignment_scope'] ?? 'employee')));
        if (!in_array($scope, array('employee', 'department', 'location'), true)) {
            $scope = 'employee';
        }

        $employeeId = (int) ($assignee['user_id'] ?? $assignee['employee_user_id'] ?? 0);
        $employeeName = trim((string) ($assignee['name'] ?? $assignee['employee_name'] ?? ''));
        $departmentName = trim((string) ($details['department_name'] ?? $details['department'] ?? $assignee['department'] ?? ''));
        $locationName = trim((string) ($details['location_name'] ?? $details['location'] ?? ''));

        if ($scope === 'employee' && ($employeeId <= 0 || $employeeName === '')) {
            throw new \InvalidArgumentException('Select a valid employee for employee assignment.');
        }
        if ($scope === 'employee') {
            $details['responsible_head_user_id'] = $employeeId;
            $details['responsible_head_name'] = $employeeName;
            if (empty($details['custodian_name']) && empty($details['custodian'])) {
                $details['custodian_name'] = $employeeName;
            }
        }
        if ($scope === 'department' && $departmentName === '') {
            throw new \InvalidArgumentException('Department is required for department assignment.');
        }
        if ($scope === 'location' && $locationName === '' && $departmentName === '') {
            throw new \InvalidArgumentException('Location (and preferably department) is required for location assignment.');
        }
        if (in_array($scope, array('department', 'location'), true)) {
            $headUserId = (int) ($details['responsible_head_user_id'] ?? 0);
            $headName = trim((string) ($details['responsible_head_name'] ?? ''));
            if ($headUserId <= 0 || $headName === '') {
                throw new \InvalidArgumentException('Accountability person (department head / lead) is required for department or location assignment.');
            }
            // Accountability person is the acting custodian for shared department/location assets.
            $employeeId = $headUserId;
            $employeeName = $headName;
            $assignee['user_id'] = $headUserId;
            $assignee['name'] = $headName;
            if (empty($details['custodian_name']) && empty($details['custodian'])) {
                $details['custodian_name'] = $headName;
            }
        }

        if ((string) $reg['asset_nature'] === 'digital' && $scope !== 'employee') {
            throw new \InvalidArgumentException('Digital assets must be assigned to an employee/seat.');
        }

        if ($scope !== 'employee') {
            $employeeId = $employeeId > 0 ? $employeeId : 0;
            $employeeName = $employeeName !== '' ? $employeeName : 'N/A — ' . ucfirst($scope);
        }

        $now = date('Y-m-d H:i:s');
        $assignmentBase = array(
            'brand_id' => $brandId,
            'registration_id' => (int) $reg['id'],
            'display_asset_id' => $this->preferredPhysicalAssetId($reg),
            'assignment_scope' => $scope,
            'employee_user_id' => $employeeId > 0 ? $employeeId : 0,
            'employee_grid_id' => trim((string) ($assignee['grid_id'] ?? $assignee['employee_code'] ?? $assignee['code'] ?? '')),
            'employee_name' => $employeeName,
            'employee_email' => trim((string) ($assignee['email'] ?? '')),
            'employee_department' => $departmentName,
            'employee_designation' => trim((string) ($assignee['designation'] ?? '')),
            'employee_branch' => trim((string) ($assignee['branch'] ?? $details['branch'] ?? '')),
            'employee_location' => $locationName,
            'department_id' => !empty($details['department_id']) ? (int) $details['department_id'] : null,
            'department_name' => $departmentName,
            'assignment_type' => trim((string) ($details['assignment_type'] ?? ($scope === 'employee' ? 'permanent' : 'department_shared'))),
            'assignment_status' => 'active',
            'assigned_at' => trim((string) ($details['assigned_at'] ?? $now)),
            'expected_return_date' => $this->nullableDate($details['expected_return_date'] ?? null),
            'duration_days' => isset($details['duration_days']) ? (int) $details['duration_days'] : null,
            'custodian_name' => trim((string) ($details['custodian'] ?? $details['custodian_name'] ?? '')),
            'location_name' => $locationName,
            'building' => trim((string) ($details['building'] ?? '')),
            'floor' => trim((string) ($details['floor'] ?? '')),
            'room_area' => trim((string) ($details['room'] ?? $details['room_area'] ?? '')),
            'full_address' => trim((string) ($details['full_address'] ?? '')),
            'responsible_head_name' => trim((string) ($details['responsible_head_name'] ?? '')),
            'responsible_head_user_id' => !empty($details['responsible_head_user_id']) ? (int) $details['responsible_head_user_id'] : null,
            'condition_note' => trim((string) ($details['condition'] ?? '')),
            'erp_request_id' => !empty($details['erp_request_id']) ? (int) $details['erp_request_id'] : (!empty($reg['erp_request_id']) ? (int) $reg['erp_request_id'] : null),
            'erp_request_no' => trim((string) ($details['erp_request_no'] ?? $reg['erp_request_no'] ?? '')),
            'seat_index' => null,
            'access_level' => trim((string) ($details['access_level'] ?? '')),
            'notes' => trim((string) ($details['notes'] ?? '')),
            'details_json' => json_encode(array_merge($details, array('assignment_scope' => $scope)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'assigned_by_user_id' => $this->actorId($user),
            'assigned_by_name' => $this->actorName($user),
            'ended_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        $regId = (int) $reg['id'];
        return $this->transactionResult(function () use ($regId, $assignmentBase, $user, $now, $scope) {
            // Lock registration row, then re-check availability inside the transaction.
            $locked = $this->db->query(
                'SELECT * FROM `' . $this->table . '` WHERE `id` = ? AND `deleted` = 0 FOR UPDATE',
                array($regId)
            )->getRowArray();
            if (!$locked) {
                throw new \RuntimeException('Asset registration could not be locked for assignment.');
            }

            $life = strtolower((string) ($locked['lifecycle_status'] ?? ''));
            if (in_array($life, array('maintenance', 'incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired', 'beyond_repair'), true)) {
                throw new \RuntimeException('This asset cannot be assigned while in ' . $life . ' status.');
            }

            $assignment = $assignmentBase;
            $meta = $this->decodeJson($locked['digital_meta_json'] ?? null);

            if ((string) $locked['asset_nature'] === 'physical'
                && (string) ($locked['employee_assignment_status'] ?? '') === 'assigned') {
                throw new \RuntimeException('This physical asset is already assigned. Transfer or return it first.');
            }

            if ((string) $locked['asset_nature'] === 'digital') {
                $available = (int) ($meta['available_seats'] ?? 0);
                if ($available < 1) {
                    throw new \RuntimeException('No available seats on this digital asset.');
                }
                $assignedSeats = (int) ($meta['assigned_seats'] ?? 0) + 1;
                $total = max(1, (int) ($meta['total_quantity'] ?? $meta['number_of_seats'] ?? 1));
                $meta['assigned_seats'] = $assignedSeats;
                $meta['available_seats'] = max(0, $total - $assignedSeats);
                $assignment['seat_index'] = $assignedSeats;
            }

            $this->db->table('amserp_asset_assignments')->insert($assignment);
            $assignmentId = (int) $this->db->insertID();

            $update = array(
                'employee_assignment_status' => 'assigned',
                'assignment_scope' => $scope,
                'active_assignment_id' => $assignmentId,
                'lifecycle_status' => 'assigned',
                'updated_at' => $now,
            );
            if ($scope !== 'employee') {
                $update['department_name'] = (string) ($assignment['department_name'] ?? '');
                $update['location_name'] = (string) ($assignment['location_name'] ?? '');
                if (!empty($assignment['department_id'])) {
                    $update['department_id'] = (int) $assignment['department_id'];
                }
            }
            if ((string) $locked['asset_nature'] === 'digital') {
                $update['digital_meta_json'] = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $this->db->table($this->table)->where('id', (int) $locked['id'])->update($update);

            $this->appendRegistryEvent(
                (int) $locked['brand_id'],
                (int) $locked['id'],
                (string) $locked['display_asset_id'],
                'asset.assigned',
                'assigned',
                $user,
                array(
                    'assignment_id' => $assignmentId,
                    'assignment_scope' => $scope,
                    'employee_user_id' => $assignment['employee_user_id'],
                    'employee_name' => $assignment['employee_name'],
                    'department_name' => $assignment['department_name'],
                    'location_name' => $assignment['location_name'],
                )
            );

            if ($scope === 'employee') {
                $writeId = (string) ($locked['external_asset_id'] ?: $locked['digital_asset_id'] ?: $locked['display_asset_id']);
                if ($writeId !== '') {
                    $this->writebackPhysicalAssignment(
                        array_merge($locked, array('external_asset_id' => $writeId)),
                        array_merge($assignment, array('id' => $assignmentId))
                    );
                }
            }

            return $this->getDetail((int) $locked['brand_id'], (string) $locked['display_asset_id']);
        });
    }

    /**
     * Transfer a digital seat: end the prior assignment (history preserved), then assign to the new user.
     * Does not overwrite the old assignment row.
     */
    public function transferDigitalSeat(array $user, $assetIdentity, $fromAssignmentId, array $assignee, array $details = array())
    {
        $this->ensureReady();
        $brandId = $this->brandId($user);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Digital asset not found in AMS registry.');
        }
        if ((string) ($reg['asset_nature'] ?? '') !== 'digital') {
            throw new \RuntimeException('Seat transfer applies only to digital assets.');
        }

        $fromAssignmentId = (int) $fromAssignmentId;
        if ($fromAssignmentId <= 0) {
            throw new \InvalidArgumentException('Select the existing assignment to transfer from.');
        }

        $from = $this->db->table('amserp_asset_assignments')
            ->where('id', $fromAssignmentId)
            ->where('registration_id', (int) $reg['id'])
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$from) {
            throw new \RuntimeException('Source assignment not found for this digital asset.');
        }
        if (strtolower((string) ($from['assignment_status'] ?? '')) !== 'active') {
            throw new \RuntimeException('Source assignment is not active and cannot be transferred.');
        }

        $now = date('Y-m-d H:i:s');
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);

        $regId = (int) $reg['id'];
        return $this->transactionResult(function () use ($user, $regId, $from, $fromAssignmentId, $assignee, $details, $now, $assetIdentity) {
            $locked = $this->db->query(
                'SELECT * FROM `' . $this->table . '` WHERE `id` = ? AND `deleted` = 0 FOR UPDATE',
                array($regId)
            )->getRowArray();
            if (!$locked) {
                throw new \RuntimeException('Digital asset registration could not be locked for seat transfer.');
            }

            $stillSource = $this->db->table('amserp_asset_assignments')
                ->where('id', $fromAssignmentId)
                ->where('registration_id', $regId)
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->countAllResults();
            if ((int) $stillSource < 1) {
                throw new \RuntimeException('Source assignment is not active and cannot be transferred.');
            }

            $meta = $this->decodeJson($locked['digital_meta_json'] ?? null);

            // Preserve history: end prior assignment, do not overwrite.
            $this->db->table('amserp_asset_assignments')->where('id', $fromAssignmentId)->update(array(
                'assignment_status' => 'transferred',
                'ended_at' => $now,
                'notes' => trim((string) (($from['notes'] ?? '') . "\nTransferred to new requester on " . $now)),
                'updated_at' => $now,
            ));

            $assignedSeats = max(0, (int) ($meta['assigned_seats'] ?? 1) - 1);
            $total = max(1, (int) ($meta['total_quantity'] ?? $meta['number_of_seats'] ?? 1));
            $meta['assigned_seats'] = $assignedSeats;
            $meta['available_seats'] = max(0, $total - $assignedSeats);

            $stillActive = $this->db->table('amserp_asset_assignments')
                ->where('registration_id', $regId)
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->countAllResults();

            $this->db->table($this->table)->where('id', $regId)->update(array(
                'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'employee_assignment_status' => $stillActive > 0 ? 'assigned' : 'unassigned',
                'active_assignment_id' => null,
                'lifecycle_status' => $stillActive > 0 ? 'assigned' : 'available',
                'updated_at' => $now,
            ));

            $this->appendRegistryEvent(
                (int) $locked['brand_id'],
                (int) $locked['id'],
                (string) $locked['display_asset_id'],
                'asset.seat_transferred_from',
                'transferred',
                $user,
                array(
                    'from_assignment_id' => $fromAssignmentId,
                    'from_employee_name' => (string) ($from['employee_name'] ?? ''),
                    'from_employee_user_id' => (int) ($from['employee_user_id'] ?? 0),
                )
            );

            $details['transfer_from_assignment_id'] = $fromAssignmentId;
            $details['transfer_from_employee_name'] = (string) ($from['employee_name'] ?? '');
            return $this->createAssignment($user, $assetIdentity, $assignee, $details);
        });
    }

    /**
     * Transfer custody of a registered asset from the current assignee to another employee.
     * Physical: ends active assignment then assigns to the new employee.
     * Digital: transfers the matching active seat (or from_assignment_id when provided).
     */
    public function transferCustody(array $user, $assetIdentity, array $toAssignee, array $options = array())
    {
        $this->ensureReady();
        $brandId = $this->brandId($user);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Asset not found in AMS registry. Register it before transferring.');
        }
        $life = strtolower((string) ($reg['lifecycle_status'] ?? ''));
        if (in_array($life, array('maintenance', 'incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired', 'beyond_repair'), true)) {
            throw new \RuntimeException('This asset cannot be transferred while in ' . $life . ' status.');
        }

        $toUserId = (int) ($toAssignee['user_id'] ?? $toAssignee['employee_user_id'] ?? $toAssignee['id'] ?? 0);
        $toName = trim((string) ($toAssignee['name'] ?? $toAssignee['employee_name'] ?? ''));
        if ($toUserId <= 0 || $toName === '') {
            throw new \InvalidArgumentException('Select a valid destination employee for the transfer.');
        }

        $nature = strtolower((string) ($reg['asset_nature'] ?? 'physical'));
        $fromAssignmentId = (int) ($options['from_assignment_id'] ?? 0);
        $fromUserId = (int) ($options['from_employee_user_id'] ?? 0);

        $active = $this->db->table('amserp_asset_assignments')
            ->where('registration_id', (int) $reg['id'])
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        if ($fromAssignmentId > 0) {
            $match = null;
            foreach ($active as $row) {
                if ((int) $row['id'] === $fromAssignmentId) {
                    $match = $row;
                    break;
                }
            }
            if (!$match) {
                throw new \RuntimeException('The source assignment is not active on this asset.');
            }
        } elseif ($fromUserId > 0) {
            $match = null;
            foreach ($active as $row) {
                if ((int) ($row['employee_user_id'] ?? 0) === $fromUserId) {
                    $match = $row;
                    break;
                }
            }
            if (!$match) {
                throw new \RuntimeException('No active assignment found for the current holder of this asset.');
            }
            $fromAssignmentId = (int) $match['id'];
        } else {
            if (count($active) < 1) {
                throw new \RuntimeException('This asset has no active assignment to transfer.');
            }
            if ($nature === 'digital' && count($active) > 1) {
                throw new \InvalidArgumentException('This digital asset has multiple seats. Specify which assignment to transfer.');
            }
            $match = $active[0];
            $fromAssignmentId = (int) $match['id'];
        }

        if ((int) ($match['employee_user_id'] ?? 0) === $toUserId) {
            throw new \InvalidArgumentException('Destination employee already holds this assignment.');
        }

        $details = is_array($options['details'] ?? null) ? $options['details'] : array();
        $details['assignment_scope'] = 'employee';
        $details['notes'] = trim((string) (($details['notes'] ?? '') . "\nTransferred from " . (string) ($match['employee_name'] ?? 'prior holder')));
        $details['transfer_reason'] = trim((string) ($options['reason'] ?? $details['transfer_reason'] ?? ''));

        if ($nature === 'digital') {
            return $this->transferDigitalSeat($user, $assetIdentity, $fromAssignmentId, $toAssignee, $details);
        }

        $now = date('Y-m-d H:i:s');
        $regId = (int) $reg['id'];
        return $this->transactionResult(function () use ($user, $regId, $match, $fromAssignmentId, $assetIdentity, $toAssignee, $details, $now) {
            // Lock registration before ending prior custody / creating the new assignment.
            $locked = $this->db->query(
                'SELECT * FROM `' . $this->table . '` WHERE `id` = ? AND `deleted` = 0 FOR UPDATE',
                array($regId)
            )->getRowArray();
            if (!$locked) {
                throw new \RuntimeException('Asset registration could not be locked for transfer.');
            }

            $stillActive = $this->db->table('amserp_asset_assignments')
                ->where('id', $fromAssignmentId)
                ->where('registration_id', $regId)
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->countAllResults();
            if ((int) $stillActive < 1) {
                throw new \RuntimeException('The source assignment is no longer active and cannot be transferred.');
            }

            $this->db->table('amserp_asset_assignments')->where('id', $fromAssignmentId)->update(array(
                'assignment_status' => 'transferred',
                'ended_at' => $now,
                'notes' => trim((string) (($match['notes'] ?? '') . "\nTransferred on " . $now)),
                'updated_at' => $now,
            ));

            $this->db->table($this->table)->where('id', $regId)->update(array(
                'employee_assignment_status' => 'unassigned',
                'active_assignment_id' => null,
                'lifecycle_status' => 'available',
                'updated_at' => $now,
            ));

            $this->appendRegistryEvent(
                (int) $locked['brand_id'],
                (int) $locked['id'],
                (string) $locked['display_asset_id'],
                'asset.custody_transferred_from',
                'transferred',
                $user,
                array(
                    'from_assignment_id' => $fromAssignmentId,
                    'from_employee_name' => (string) ($match['employee_name'] ?? ''),
                    'from_employee_user_id' => (int) ($match['employee_user_id'] ?? 0),
                    'reason' => (string) ($details['transfer_reason'] ?? ''),
                )
            );

            $details['transfer_from_assignment_id'] = $fromAssignmentId;
            $details['transfer_from_employee_name'] = (string) ($match['employee_name'] ?? '');
            // createAssignment re-locks and re-checks availability inside this same transaction.
            return $this->createAssignment($user, $assetIdentity, $toAssignee, $details);
        });
    }

    /**
     * End active custody and return the asset to the pool (physical or digital seat).
     */
    public function returnCustody(array $user, $assetIdentity, array $options = array())
    {
        $this->ensureReady();
        $brandId = $this->brandId($user);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Asset not found in AMS registry.');
        }

        $fromAssignmentId = (int) ($options['from_assignment_id'] ?? 0);
        $fromUserId = (int) ($options['from_employee_user_id'] ?? 0);
        $active = $this->db->table('amserp_asset_assignments')
            ->where('registration_id', (int) $reg['id'])
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        if (!$active) {
            throw new \RuntimeException('This asset has no active assignment to return.');
        }

        $match = null;
        if ($fromAssignmentId > 0) {
            foreach ($active as $row) {
                if ((int) $row['id'] === $fromAssignmentId) {
                    $match = $row;
                    break;
                }
            }
        }
        if (!$match && $fromUserId > 0) {
            foreach ($active as $row) {
                if ((int) ($row['employee_user_id'] ?? 0) === $fromUserId) {
                    $match = $row;
                    break;
                }
            }
        }
        if (!$match) {
            $match = $active[0];
        }

        $now = date('Y-m-d H:i:s');
        $condition = trim((string) ($options['condition'] ?? $options['return_condition'] ?? ''));
        $nature = strtolower((string) ($reg['asset_nature'] ?? 'physical'));

        return $this->transactionResult(function () use ($user, $reg, $match, $now, $condition, $nature, $options) {
            $this->db->table('amserp_asset_assignments')->where('id', (int) $match['id'])->update(array(
                'assignment_status' => 'returned',
                'ended_at' => $now,
                'condition_note' => $condition !== '' ? $condition : (string) ($match['condition_note'] ?? ''),
                'notes' => trim((string) (($match['notes'] ?? '') . "\nReturned on " . $now)),
                'updated_at' => $now,
            ));

            $update = array(
                'employee_assignment_status' => 'unassigned',
                'active_assignment_id' => null,
                'lifecycle_status' => 'returned',
                'updated_at' => $now,
            );

            if ($nature === 'digital') {
                $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
                $assignedSeats = max(0, (int) ($meta['assigned_seats'] ?? 1) - 1);
                $total = max(1, (int) ($meta['total_quantity'] ?? $meta['number_of_seats'] ?? 1));
                $meta['assigned_seats'] = $assignedSeats;
                $meta['available_seats'] = max(0, $total - $assignedSeats);
                $update['digital_meta_json'] = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $stillActive = $this->db->table('amserp_asset_assignments')
                    ->where('registration_id', (int) $reg['id'])
                    ->where('assignment_status', 'active')
                    ->where('deleted', 0)
                    ->countAllResults();
                if ($stillActive > 0) {
                    $update['employee_assignment_status'] = 'assigned';
                    $update['lifecycle_status'] = 'assigned';
                } else {
                    $update['lifecycle_status'] = 'available';
                }
            }

            $this->db->table($this->table)->where('id', (int) $reg['id'])->update($update);

            $this->appendRegistryEvent(
                (int) $reg['brand_id'],
                (int) $reg['id'],
                (string) $reg['display_asset_id'],
                'asset.returned',
                'returned',
                $user,
                array(
                    'from_assignment_id' => (int) $match['id'],
                    'from_employee_name' => (string) ($match['employee_name'] ?? ''),
                    'from_employee_user_id' => (int) ($match['employee_user_id'] ?? 0),
                    'condition' => $condition,
                    'ops_ticket_id' => (int) ($options['ops_ticket_id'] ?? 0),
                )
            );

            if ($nature === 'physical') {
                $this->writebackPhysicalUnassign($reg, $match);
            }

            return $this->getDetail((int) $reg['brand_id'], $this->preferredPhysicalAssetId($reg));
        });
    }


    /**
     * Confirm a physical asset as lost after an Incident investigation.
     * This is a logical unregister: the registration is retained for audit,
     * but it is removed from active custody and can no longer be assigned.
     */
    public function markPhysicalAssetLost(array $user, $assetIdentity, array $options = array())
    {
        $this->ensureReady();
        $brandId = $this->brandId($user);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Asset not found in AMS registry.');
        }
        if (strtolower((string) ($reg['asset_nature'] ?? 'physical')) !== 'physical') {
            throw new \RuntimeException('Only physical assets can be marked lost.');
        }

        $now = date('Y-m-d H:i:s');
        return $this->transactionResult(function () use ($user, $reg, $options, $now, $brandId) {
            $locked = $this->db->query(
                'SELECT * FROM `amserp_asset_registrations` WHERE `id`=? AND `brand_id`=? AND `deleted`=0 FOR UPDATE',
                array((int) $reg['id'], $brandId)
            )->getRowArray();
            if (!$locked) {
                throw new \RuntimeException('Asset registration no longer exists.');
            }
            if (strtolower((string) ($locked['asset_nature'] ?? 'physical')) !== 'physical') {
                throw new \RuntimeException('Only physical assets can be marked lost.');
            }

            $active = $this->db->table('amserp_asset_assignments')
                ->where('registration_id', (int) $locked['id'])
                ->where('assignment_status', 'active')
                ->where('deleted', 0)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();

            foreach ($active as $assignment) {
                $this->db->table('amserp_asset_assignments')->where('id', (int) $assignment['id'])->update(array(
                    'assignment_status' => 'lost',
                    'ended_at' => $now,
                    'condition_note' => 'Asset confirmed lost',
                    'notes' => trim((string) (($assignment['notes'] ?? '') . "\nClosed as lost by incident " . (string) ($options['incident_no'] ?? ''))),
                    'updated_at' => $now,
                ));
            }

            $meta = $this->decodeJson($locked['digital_meta_json'] ?? null);
            if (!is_array($meta['incident'] ?? null)) {
                $meta['incident'] = array();
            }
            $meta['incident']['lost_confirmed'] = true;
            $meta['incident']['lost_confirmed_at'] = $now;
            $meta['incident']['ops_ticket_id'] = (int) ($options['ops_ticket_id'] ?? 0);
            $meta['incident']['incident_no'] = (string) ($options['incident_no'] ?? '');
            $meta['incident']['note'] = trim((string) ($options['note'] ?? ''));

            $this->db->table($this->table)->where('id', (int) $locked['id'])->where('brand_id', $brandId)->update(array(
                'registration_status' => 'unregistered',
                'lifecycle_status' => 'lost',
                'employee_assignment_status' => 'unassigned',
                'active_assignment_id' => null,
                'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
            ));

            $this->appendRegistryEvent(
                $brandId,
                (int) $locked['id'],
                (string) $locked['display_asset_id'],
                'asset.lost_unregistered',
                'lost',
                $user,
                array(
                    'ops_ticket_id' => (int) ($options['ops_ticket_id'] ?? 0),
                    'incident_no' => (string) ($options['incident_no'] ?? ''),
                    'employee_user_id' => (int) ($options['employee_user_id'] ?? 0),
                    'note' => trim((string) ($options['note'] ?? '')),
                )
            );

            if ($this->registrationHasRealAssetsTag($locked)) {
                $payload = array(
                    'assigned_to_name' => '',
                    'assigned_to_user_id' => 0,
                    'assigned_to_tag_id' => '',
                    'assigned_to_tag_192' => '',
                    'status' => 'Lost',
                    'asset_status' => 'lost',
                    'source_payload' => array(
                        'ams_registered' => true,
                        'ams_registration_id' => (int) $locked['id'],
                        'ams_registration_no' => (string) ($locked['registration_no'] ?? ''),
                        'ams_display_asset_id' => $this->preferredPhysicalAssetId($locked),
                        'lifecycle_status' => 'Lost',
                        'incident' => array(
                            'ticket_id' => (int) ($options['ops_ticket_id'] ?? 0),
                            'ticket_no' => (string) ($options['incident_no'] ?? ''),
                            'status' => 'lost',
                        ),
                    ),
                );
                $this->enqueueAssetsTagWriteback($locked, 'asset.update', $payload, 'lost:' . (int) ($options['ops_ticket_id'] ?? 0));
            }

            return $this->getDetail($brandId, $this->preferredPhysicalAssetId($locked));
        });
    }

    /** Clear AssetsTag assignee fields when a physical asset is returned. */
    public function writebackPhysicalUnassign(array $reg, array $fromAssignment = array())
    {
        if (strtolower((string) ($reg['asset_nature'] ?? 'physical')) === 'digital') {
            return false;
        }
        if (!$this->registrationHasRealAssetsTag($reg)) {
            return false;
        }
        $payload = array(
            'assigned_to_name' => '',
            'assigned_to_user_id' => 0,
            'assigned_to_tag_id' => '',
            'assigned_to_tag_192' => '',
            'status' => 'Available',
            'asset_status' => 'available',
            'source_payload' => array(
                'ams_registered' => true,
                'ams_registration_id' => (int) ($reg['id'] ?? 0),
                'ams_registration_no' => (string) ($reg['registration_no'] ?? ''),
                'ams_display_asset_id' => $this->preferredPhysicalAssetId($reg),
                'lifecycle_status' => 'Returned',
                'employee_assignment' => array(
                    'assigned' => false,
                    'status' => 'returned',
                    'returned_from_user_id' => (int) ($fromAssignment['employee_user_id'] ?? 0),
                    'returned_from_name' => (string) ($fromAssignment['employee_name'] ?? ''),
                    'returned_at' => date('Y-m-d H:i:s'),
                ),
            ),
        );

        return $this->enqueueAssetsTagWriteback($reg, 'asset.update', $payload, 'return');
    }

    /**
     * Assets the user may transfer: currently in their custody, plus (for Team Leads)
     * assets assigned to members of their department team.
     */
    public function listAssignedToUser($brandId, $userId, $limit = 100, array $options = array())
    {
        $this->ensureReady();
        $brandId = (int) $brandId;
        $userId = (int) $userId;
        if ($brandId <= 0 || $userId <= 0) {
            return array();
        }
        $limit = max(1, min(200, (int) $limit));
        $includeTeam = !empty($options['include_team']);
        $teamUserIds = array();
        if ($includeTeam && !empty($options['team_user_ids']) && is_array($options['team_user_ids'])) {
            $teamUserIds = array_values(array_filter(array_map('intval', $options['team_user_ids'])));
        }

        $holderIds = array_values(array_unique(array_merge(array($userId), $teamUserIds)));

        $rows = $this->db->table('amserp_asset_assignments a')
            ->select('a.id AS assignment_id, a.display_asset_id, a.employee_user_id, a.employee_name, a.assigned_at, a.assignment_scope, a.department_id, a.department_name, a.responsible_head_user_id, a.responsible_head_name, a.location_name, r.asset_name, r.asset_nature, r.category, r.id AS registration_id, r.digital_meta_json, r.erp_request_id, r.external_tag_id, r.external_asset_id, r.display_asset_id AS reg_display_asset_id')
            ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
            ->where('a.brand_id', $brandId)
            ->where('a.assignment_status', 'active')
            ->where('a.deleted', 0)
            ->where('r.deleted', 0)
            ->groupStart()
                ->whereIn('a.employee_user_id', $holderIds)
                ->orWhereIn('a.responsible_head_user_id', $holderIds)
            ->groupEnd()
            ->orderBy('a.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $byKey = array();
        foreach ($rows as $row) {
            $mapped = $this->mapTransferableRow($row, (int) ($row['employee_user_id'] ?? 0) === $userId
                || (int) ($row['responsible_head_user_id'] ?? 0) === $userId);
            $key = $mapped['asset_id'] . ':' . (int) $mapped['assignment_id'];
            $byKey[$key] = $mapped;
        }

        // Team Lead / requester: include assets linked to ERP requests they created.
        $requestedIds = $this->erpRequestIdsCreatedBy($brandId, $userId);
        if ($requestedIds) {
            $extra = $this->db->table('amserp_asset_assignments a')
                ->select('a.id AS assignment_id, a.display_asset_id, a.employee_user_id, a.employee_name, a.assigned_at, a.assignment_scope, r.asset_name, r.asset_nature, r.category, r.id AS registration_id, r.digital_meta_json, r.erp_request_id, r.external_tag_id, r.external_asset_id, r.display_asset_id AS reg_display_asset_id')
                ->join('amserp_asset_registrations r', 'r.id = a.registration_id', 'inner')
                ->where('a.brand_id', $brandId)
                ->where('a.assignment_status', 'active')
                ->where('a.deleted', 0)
                ->where('r.deleted', 0)
                ->groupStart()
                    ->whereIn('r.erp_request_id', $requestedIds)
                    ->orWhereIn('a.erp_request_id', $requestedIds)
                ->groupEnd()
                ->orderBy('a.id', 'DESC')
                ->limit($limit)
                ->get()
                ->getResultArray();

            foreach ($extra as $row) {
                $mapped = $this->mapTransferableRow($row, (int) ($row['employee_user_id'] ?? 0) === $userId);
                $key = $mapped['asset_id'] . ':' . (int) $mapped['assignment_id'];
                if (!isset($byKey[$key])) {
                    $byKey[$key] = $mapped;
                }
            }
        }

        return array_values($byKey);
    }

    protected function mapTransferableRow(array $row, $inMyCustody)
    {
        $meta = $this->decodeJson($row['digital_meta_json'] ?? null);
        $primary = $this->preferredPhysicalAssetId(array(
            'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
            'external_tag_id' => (string) ($row['external_tag_id'] ?? ''),
            'external_asset_id' => (string) ($row['external_asset_id'] ?? ''),
            'display_asset_id' => (string) ($row['reg_display_asset_id'] ?? $row['display_asset_id'] ?? ''),
        ));
        return array(
            'assignment_id' => (int) $row['assignment_id'],
            'registration_id' => (int) $row['registration_id'],
            'asset_id' => $primary,
            'asset_name' => (string) ($row['asset_name'] ?? ''),
            'asset_nature' => (string) ($row['asset_nature'] ?? 'physical'),
            'category_name' => (string) ($row['category'] ?? ''),
            'assignment_scope' => (string) ($row['assignment_scope'] ?? 'employee'),
            'department_id' => (int) ($row['department_id'] ?? 0),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'location_name' => (string) ($row['location_name'] ?? ''),
            'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
            'employee_name' => (string) ($row['employee_name'] ?? ''),
            'responsible_head_user_id' => (int) ($row['responsible_head_user_id'] ?? 0),
            'responsible_head_name' => (string) ($row['responsible_head_name'] ?? ''),
            'holder_name' => (string) ($row['responsible_head_name'] ?? $row['employee_name'] ?? ''),
            'holder_user_id' => (int) (($row['responsible_head_user_id'] ?? 0) ?: ($row['employee_user_id'] ?? 0)),
            'in_my_custody' => (bool) $inMyCustody,
            'assigned_at' => (string) ($row['assigned_at'] ?? ''),
            'subscription_end' => (string) ($meta['subscription_end'] ?? $meta['expiry_date'] ?? $meta['expected_renewal'] ?? ''),
            'plan_edition' => (string) ($meta['plan_edition'] ?? $meta['plan'] ?? ''),
        );
    }

    /** ERP request ids created/requested by this user (for TL transfer eligibility). */
    protected function erpRequestIdsCreatedBy($brandId, $userId)
    {
        $brandId = (int) $brandId;
        $userId = (int) $userId;
        if ($brandId <= 0 || $userId <= 0) {
            return array();
        }
        try {
            $erp = $this->erpDb();
            $rows = $erp->table('erp_requests')
                ->select('id')
                ->where('brand_id', $brandId)
                ->groupStart()
                    ->where('requested_by_user_id', $userId)
                    ->orWhere('created_by_user_id', $userId)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->limit(200)
                ->get()
                ->getResultArray();
            return array_values(array_filter(array_map(static function ($r) {
                return (int) ($r['id'] ?? 0);
            }, $rows)));
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function listActiveAssignments($brandId, $assetIdentity)
    {
        $this->ensureReady();
        $reg = $this->findRegistration((int) $brandId, $assetIdentity);
        if (!$reg) {
            return array();
        }
        $rows = $this->db->table('amserp_asset_assignments')
            ->where('registration_id', (int) $reg['id'])
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $out[] = array(
                'assignment_id' => (int) $r['id'],
                'employee_user_id' => (int) ($r['employee_user_id'] ?? 0),
                'employee_name' => (string) ($r['employee_name'] ?? ''),
                'employee_email' => (string) ($r['employee_email'] ?? ''),
                'employee_grid_id' => (string) ($r['employee_grid_id'] ?? ''),
                'assigned_at' => (string) ($r['assigned_at'] ?? ''),
                'seat_index' => (int) ($r['seat_index'] ?? 0),
                'assignment_scope' => (string) ($r['assignment_scope'] ?? 'employee'),
                'department_id' => (int) ($r['department_id'] ?? 0),
                'department_name' => (string) ($r['department_name'] ?? ''),
                'location_name' => (string) ($r['location_name'] ?? ''),
                'responsible_head_user_id' => (int) ($r['responsible_head_user_id'] ?? 0),
                'responsible_head_name' => (string) ($r['responsible_head_name'] ?? ''),
            );
        }
        return $out;
    }

    /** Safe writeback of AMS employee custody onto AssetsTag source_payload + assigned fields. */
    public function writebackPhysicalAssignment(array $reg, array $assignment)
    {
        if (strtolower((string) ($reg['asset_nature'] ?? 'physical')) === 'digital') {
            return false;
        }
        if (!$this->registrationHasRealAssetsTag($reg)) {
            return false;
        }

        $payload = array(
            'assigned_to_name' => (string) ($assignment['employee_name'] ?? ''),
            'assigned_to_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
            'assigned_to_tag_id' => (string) ($assignment['employee_grid_id'] ?? $assignment['employee_code'] ?? ''),
            'assigned_to_tag_192' => (string) ($assignment['employee_grid_id'] ?? $assignment['employee_code'] ?? ''),
            'department_name' => (string) ($assignment['employee_department'] ?? $assignment['department_name'] ?? ''),
            'location_name' => (string) ($assignment['employee_location'] ?? $assignment['location_name'] ?? ''),
            'branch_name' => (string) ($assignment['employee_branch'] ?? $assignment['branch_name'] ?? ''),
            'status' => 'Assigned',
            'asset_status' => 'assigned',
            'source_payload' => array(
                'ams_registered' => true,
                'ams_registration_id' => (int) ($reg['id'] ?? 0),
                'ams_registration_no' => (string) ($reg['registration_no'] ?? ''),
                'ams_display_asset_id' => $this->preferredPhysicalAssetId($reg),
                'lifecycle_status' => 'Assigned',
                'employee_assignment' => array(
                    'assigned' => true,
                    'grid_id' => (string) ($assignment['employee_grid_id'] ?? ''),
                    'employee_name' => (string) ($assignment['employee_name'] ?? ''),
                    'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
                    'employee_email' => (string) ($assignment['employee_email'] ?? ''),
                    'department' => (string) ($assignment['employee_department'] ?? $assignment['department_name'] ?? ''),
                    'location' => (string) ($assignment['employee_location'] ?? $assignment['location_name'] ?? ''),
                    'assignment_date' => (string) ($assignment['assigned_at'] ?? ''),
                    'assignment_type' => (string) ($assignment['assignment_type'] ?? ''),
                    'expected_return_date' => (string) ($assignment['expected_return_date'] ?? ''),
                    'ams_assignment_id' => (int) ($assignment['id'] ?? 0),
                ),
            ),
        );

        $ok = $this->enqueueAssetsTagWriteback($reg, 'asset.update', $payload, 'assign:' . (int) ($assignment['id'] ?? 0));

        // Also mirror custody change as AssetsTag transfer when location/branch changed.
        $toLocation = trim((string) ($assignment['employee_location'] ?? $assignment['location_name'] ?? ''));
        if ($toLocation !== '') {
            $assetId = $this->preferredPhysicalAssetId($reg);
            $this->enqueueAssetsTagSync(
                (int) ($reg['brand_id'] ?? 0),
                'transfer',
                (string) ((int) ($reg['id'] ?? 0)),
                'transfer.create_complete',
                array(
                    'asset_id' => $assetId,
                    'to_location' => $toLocation,
                    'to_branch' => (string) ($assignment['employee_branch'] ?? $assignment['branch_name'] ?? ''),
                    'from_location' => (string) ($reg['location_name'] ?? ''),
                    'from_branch' => (string) ($reg['branch_name'] ?? ''),
                    'requested_by_name' => (string) ($assignment['assigned_by_name'] ?? 'AMS'),
                    'status' => 'completed',
                    'remarks' => 'AMS assignment #' . (int) ($assignment['id'] ?? 0),
                ),
                'transfer:' . (int) ($reg['id'] ?? 0) . ':' . (int) ($assignment['id'] ?? 0)
            );
        }

        return $ok;
    }

    /**
     * Enqueue AssetsTag asset.update writeback and attempt immediate sync.
     * Failures leave the outbox pending/failed for later processPending().
     */
    protected function enqueueAssetsTagWriteback(array $reg, $operation, array $body, $suffix = '')
    {
        $brandId = (int) ($reg['brand_id'] ?? 0);
        $identity = '';
        foreach (array(
            $reg['external_tag_id'] ?? '',
            $reg['external_asset_id'] ?? '',
            $reg['display_asset_id'] ?? '',
        ) as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '' && $this->isRealAssetsTagIdentity($candidate)) {
                $identity = $candidate;
                break;
            }
        }
        if ($identity === '' || $brandId <= 0) {
            return false;
        }

        $payload = array(
            'identity' => $identity,
            'asset_id' => $identity,
            'body' => $body,
        );
        $key = 'asset:' . (int) ($reg['id'] ?? 0) . ':' . $operation . ':' . $suffix;
        return $this->enqueueAssetsTagSync($brandId, 'registration', (string) ((int) ($reg['id'] ?? 0)), $operation, $payload, $key);
    }

    /** Enqueue and make one lease-protected immediate attempt for this row. */
    public function enqueueAssetsTagSync($brandId, $entityType, $entityId, $operation, array $payload, $idempotencyKey = null)
    {
        try {
            $outbox = new AmsIntegrationOutbox();
            $id = $outbox->enqueue($brandId, $entityType, $entityId, $operation, $payload, $idempotencyKey);
            if ($id <= 0) {
                return false;
            }
            return $outbox->processOne($id);
        } catch (\Throwable $e) {
            log_message('error', 'AMS AssetsTag outbox sync: {message}', array('message' => $e->getMessage()));
            return false;
        }
    }

    /** Sync disposal completion to AssetsTag via durable outbox. */
    public function enqueueAssetsTagDisposal(array $reg, array $details = array())
    {
        if (!$this->registrationHasRealAssetsTag($reg)) {
            return false;
        }
        $assetId = $this->preferredPhysicalAssetId($reg);
        $brandId = (int) ($reg['brand_id'] ?? 0);
        $reason = trim((string) ($details['reason'] ?? $details['disposal_reason'] ?? 'AMS disposal completed'));
        if ($reason === '') {
            $reason = 'AMS disposal completed';
        }
        return $this->enqueueAssetsTagSync(
            $brandId,
            'disposal',
            (string) ((int) ($reg['id'] ?? 0)),
            'disposal.create_complete',
            array(
                'asset_id' => $assetId,
                'reason' => $reason,
                'disposal_type' => (string) ($details['method'] ?? $details['disposal_method'] ?? 'retire'),
                'category_name' => (string) ($reg['category'] ?? ''),
                'department_name' => (string) ($reg['department_name'] ?? ''),
                'status' => 'disposed',
                'remarks' => (string) ($details['ticket_no'] ?? ''),
            ),
            'disposal:' . (int) ($reg['id'] ?? 0) . ':' . (string) ($details['ticket_id'] ?? $details['ticket_no'] ?? 'done')
        );
    }

    /**
     * True tag/grid identities that belong in AssetsTag (factor_db2).
     * Synthetic AMS-only ids (AMS-TAG-*, AMS-DIG-*, DIG-*) must not be pushed there.
     */
    protected function isRealAssetsTagIdentity($identity)
    {
        $identity = trim((string) $identity);
        if ($identity === '') {
            return false;
        }
        if (preg_match('/^(AMS-TAG-|AMS-DIG-|AMS-AST-|DIG-)/i', $identity)) {
            return false;
        }
        return true;
    }

    protected function registrationHasRealAssetsTag(array $reg)
    {
        foreach (array(
            $reg['external_tag_id'] ?? '',
            $reg['external_asset_id'] ?? '',
            $reg['display_asset_id'] ?? '',
        ) as $candidate) {
            if ($this->isRealAssetsTagIdentity($candidate)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Physical assets with a real tag/grid use that as the primary AMS asset id.
     * Generated AST- codes stay as external_asset_id for legacy API links only.
     */
    protected function preferredPhysicalAssetId(array $reg)
    {
        $nature = strtolower((string) ($reg['asset_nature'] ?? 'physical'));
        $display = trim((string) ($reg['display_asset_id'] ?? ''));
        $external = trim((string) ($reg['external_asset_id'] ?? ''));
        $tag = trim((string) ($reg['external_tag_id'] ?? ''));

        if ($nature !== 'physical') {
            return $display !== '' ? $display : ($external !== '' ? $external : $tag);
        }

        if ($tag !== '' && !$this->isGeneratedAstCode($tag)) {
            return $tag;
        }
        if ($display !== '') {
            return $display;
        }
        return $external !== '' ? $external : $tag;
    }

    protected function isGeneratedAstCode($id)
    {
        return (bool) preg_match('/^AST-\d{4}-/i', trim((string) $id));
    }

    /**
     * One-shot per request: align display_asset_id (+ active assignment copies) to physical tag/grid.
     */
    protected function syncPhysicalDisplayIdsToTag()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            if (!$this->db->tableExists($this->table)) {
                return;
            }
            $rows = $this->db->table($this->table)
                ->select('id, display_asset_id, external_asset_id, external_tag_id')
                ->where('asset_nature', 'physical')
                ->where('deleted', 0)
                ->where('external_tag_id IS NOT NULL', null, false)
                ->where('external_tag_id !=', '')
                ->limit(500)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $preferred = $this->preferredPhysicalAssetId(array_merge($row, array('asset_nature' => 'physical')));
                $current = trim((string) ($row['display_asset_id'] ?? ''));
                if ($preferred === '' || strcasecmp($preferred, $current) === 0) {
                    continue;
                }
                $this->db->table($this->table)->where('id', (int) $row['id'])->update(array(
                    'display_asset_id' => $preferred,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                if ($this->db->tableExists('amserp_asset_assignments')) {
                    $this->db->table('amserp_asset_assignments')
                        ->where('registration_id', (int) $row['id'])
                        ->where('deleted', 0)
                        ->update(array('display_asset_id' => $preferred));
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal — presentation layer still prefers tag via preferredPhysicalAssetId().
        }
    }

    protected function linkRequestAfterRegistration($requestId, array $user, $displayAssetId, $registrationId, $registrationNo)
    {
        try {
            (new AssetRequestModel())->markRegisteredAsset(
                (int) $requestId,
                $user,
                array(
                    'display_asset_id' => (string) $displayAssetId,
                    'registration_id' => (int) $registrationId,
                    'registration_no' => (string) $registrationNo,
                )
            );
        } catch (\Throwable $e) {
            log_message('error', 'AMS link request after registration: {message}', array('message' => $e->getMessage()));
        }
    }

    protected function toTrackingRow(array $reg, array $schedule = null, array $openCycle = null)
    {
        $nature = (string) ($reg['asset_nature'] ?? 'physical');
        $assigned = (string) ($reg['employee_assignment_status'] ?? 'unassigned') === 'assigned';
        $life = strtolower((string) ($reg['lifecycle_status'] ?? 'available'));
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        $assignment = $assigned ? $this->getActiveAssignmentRow((int) $reg['id']) : null;

        $available = !$assigned && in_array($life, array('available', 'registered', 'returned'), true);
        if ($nature === 'digital') {
            $available = ((int) ($meta['available_seats'] ?? 0)) > 0 && !in_array($life, array('incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired', 'expired'), true);
        }

        $blocked = in_array($life, array('maintenance', 'incident_under_review', 'missing', 'lost', 'damaged_unusable', 'disposal_pending', 'disposed', 'retired', 'beyond_repair'), true);
        $primaryId = $this->preferredPhysicalAssetId($reg);
        $tagId = (string) ($reg['external_tag_id'] ?? $reg['digital_asset_id'] ?? '');
        // Secondary line: show legacy AST code when primary is the physical tag.
        $secondaryId = '';
        if ($nature === 'physical') {
            $external = (string) ($reg['external_asset_id'] ?? '');
            if ($external !== '' && strcasecmp($external, $primaryId) !== 0) {
                $secondaryId = $external;
            } elseif ($tagId !== '' && strcasecmp($tagId, $primaryId) !== 0) {
                $secondaryId = $tagId;
            }
        } else {
            $secondaryId = $tagId !== '' && strcasecmp($tagId, $primaryId) !== 0 ? $tagId : '';
        }

        $signals = $this->computeServiceSignals($reg, $meta, $nature, $schedule, $openCycle);
        $schedStatus = is_array($schedule) ? strtolower((string) ($schedule['status'] ?? '')) : '';
        $cycleStatus = is_array($openCycle) ? strtolower((string) ($openCycle['status'] ?? '')) : '';

        return array(
            'registration_id' => (int) $reg['id'],
            'registration_no' => (string) $reg['registration_no'],
            'asset_id' => $primaryId,
            'asset_code' => $primaryId,
            'tag_id' => $tagId !== '' ? $tagId : $primaryId,
            'tag_secondary' => $secondaryId,
            'needs_maintenance' => !empty($signals['needs_maintenance']),
            'needs_renewal' => !empty($signals['needs_renewal']),
            'service_signal' => (string) ($signals['service_signal'] ?? ''),
            'service_signal_date' => (string) ($signals['service_signal_date'] ?? ''),
            'service_signal_days' => $signals['service_signal_days'],
            'maintenance_stage' => (string) ($signals['maintenance_stage'] ?? ''),
            'maintenance_frequency_label' => (string) ($signals['maintenance_frequency_label'] ?? ''),
            'maintenance_schedule_id' => is_array($schedule) ? (int) ($schedule['id'] ?? 0) : 0,
            'maintenance_frequency' => is_array($schedule) ? (string) ($schedule['frequency'] ?? '') : '',
            'open_maintenance_cycle_id' => (int) ($signals['open_cycle_id'] ?? 0),
            'maintenance_in_progress' => $schedStatus === 'in_progress'
                || in_array($cycleStatus, array('in_maintenance', 'scheduled', 'work_completed'), true)
                || $life === 'maintenance',
            'external_asset_id' => (string) ($reg['external_asset_id'] ?? ''),
            'asset_name' => (string) $reg['asset_name'],
            'nature' => $nature,
            'category' => (string) ($reg['category'] ?? ''),
            'type' => (string) ($reg['asset_type'] ?? ''),
            'serial_number' => (string) ($reg['serial_or_license'] ?? ''),
            'brand' => (string) ($reg['brand_name'] ?? ''),
            'branch' => (string) ($reg['branch_name'] ?? ''),
            'location' => (string) ($assignment['location_name'] ?? $reg['location_name'] ?? ''),
            'department_name' => (string) ($assignment['department_name'] ?? $reg['department_name'] ?? ''),
            'department' => (string) ($assignment['department_name'] ?? $reg['department_name'] ?? ''),
            'assignment_status' => $assigned ? 'assigned' : 'unassigned',
            'assignment_scope' => (string) ($assignment['assignment_scope'] ?? $reg['assignment_scope'] ?? ($assigned ? 'employee' : 'unassigned')),
            'assigned_to' => $assignment ? (
                ((string) ($assignment['assignment_scope'] ?? 'employee') === 'employee')
                    ? (string) $assignment['employee_name']
                    : trim((string) (($assignment['department_name'] ?? '') . ' / ' . ($assignment['location_name'] ?? '')), ' /')
            ) : '',
            'assigned_to_user_id' => $assignment ? (int) $assignment['employee_user_id'] : 0,
            'assigned_to_grid_id' => $assignment ? (string) ($assignment['employee_grid_id'] ?? '') : '',
            'responsible_head_user_id' => $assignment ? (int) ($assignment['responsible_head_user_id'] ?? 0) : 0,
            'responsible_head_name' => $assignment ? (string) ($assignment['responsible_head_name'] ?? '') : '',
            'location_name' => (string) ($assignment['location_name'] ?? $reg['location_name'] ?? ''),
            'availability' => $available ? 'available' : 'unavailable',
            'lifecycle_status' => $life,
            'source' => (string) ($reg['source_module'] ?? 'AMS'),
            'registration_date' => (string) ($reg['registered_at'] ?? ''),
            'registered_by' => (string) ($reg['registered_by_name'] ?? ''),
            'received_date' => (string) ($reg['received_event_at'] ?? $reg['registered_at'] ?? ''),
            'last_updated' => (string) ($reg['updated_at'] ?? ''),
            'total_seats' => (int) ($meta['total_quantity'] ?? $meta['number_of_seats'] ?? 0),
            'assigned_seats' => (int) ($meta['assigned_seats'] ?? 0),
            'available_seats' => (int) ($meta['available_seats'] ?? 0),
            'expiry_date' => (string) ($meta['expiry_date'] ?? ''),
            'erp_request_id' => (int) ($reg['erp_request_id'] ?? 0),
            'erp_request_no' => (string) ($reg['erp_request_no'] ?? ''),
            'intended_user_name' => (string) ($reg['intended_user_name'] ?? ''),
            'intended_user_code' => (string) ($reg['intended_user_code'] ?? ''),
            'active_assignment_id' => (int) ($reg['active_assignment_id'] ?? 0),
            'can_assign' => !$blocked && ($nature === 'digital' ? ((int) ($meta['available_seats'] ?? 0)) > 0 : !$assigned),
            'can_transfer' => !$blocked && (
                ($nature === 'physical' && $assigned)
                || ($nature === 'digital' && (int) ($meta['assigned_seats'] ?? 0) > 0)
            ),
            'status' => $life,
        );
    }

    protected function presentRegistration(array $reg)
    {
        $sync = null;
        try {
            $sync = (new AmsIntegrationOutbox())->latestStatus(
                (int) ($reg['brand_id'] ?? 0),
                'registration',
                (string) ((int) ($reg['id'] ?? 0))
            );
        } catch (\Throwable $e) {
            $sync = null;
        }

        return array(
            'registration_id' => (int) $reg['id'],
            'registration_no' => (string) $reg['registration_no'],
            'registered_at' => (string) $reg['registered_at'],
            'registered_by' => (string) ($reg['registered_by_name'] ?? ''),
            'registered_by_user_id' => (int) ($reg['registered_by_user_id'] ?? 0),
            'nature' => (string) $reg['asset_nature'],
            'source_module' => (string) ($reg['source_module'] ?? ''),
            'source_reference' => (string) ($reg['source_reference'] ?? ''),
            'erp_request_id' => (int) ($reg['erp_request_id'] ?? 0),
            'erp_request_no' => (string) ($reg['erp_request_no'] ?? ''),
            'inventory_reference' => (string) ($reg['inventory_reference'] ?? ''),
            'lifecycle_status' => (string) ($reg['lifecycle_status'] ?? ''),
            'employee_assignment_status' => (string) ($reg['employee_assignment_status'] ?? 'unassigned'),
            'notes' => (string) ($reg['notes'] ?? ''),
            'display_asset_id' => $this->preferredPhysicalAssetId($reg),
            'external_asset_id' => (string) ($reg['external_asset_id'] ?? ''),
            'external_tag_id' => (string) ($reg['external_tag_id'] ?? ''),
            'digital_asset_id' => (string) ($reg['digital_asset_id'] ?? ''),
            'sync_status' => $sync ? (string) ($sync['status'] ?? '') : null,
            'sync' => $sync,
        );
    }

    protected function presentSourceAsset(array $asset)
    {
        $payload = array();
        if (!empty($asset['sourcePayload']) && is_array($asset['sourcePayload'])) {
            $payload = $asset['sourcePayload'];
        } elseif (!empty($asset['source_payload']) && is_array($asset['source_payload'])) {
            $payload = $asset['source_payload'];
        }

        return array(
            'asset_id' => (string) ($asset['assetId'] ?? $asset['asset_id'] ?? $asset['assetCode'] ?? ''),
            'asset_tag_id' => (string) ($asset['assetTagId'] ?? $asset['asset_tag_id'] ?? ''),
            'tag_id' => (string) ($asset['tag192'] ?? $asset['tag_192'] ?? $asset['uniqueId'] ?? ''),
            'asset_name' => (string) ($asset['name'] ?? $asset['asset_name'] ?? ''),
            'category' => (string) ($asset['category'] ?? $asset['category_name'] ?? ''),
            'type' => (string) (
                $asset['assetType']
                ?? $asset['type']
                ?? $asset['productType']
                ?? $payload['asset_type']
                ?? $payload['type']
                ?? $asset['category']
                ?? $asset['category_name']
                ?? 'Physical Asset'
            ),
            'asset_type' => (string) (
                $asset['assetType']
                ?? $asset['type']
                ?? $asset['productType']
                ?? $payload['asset_type']
                ?? $payload['type']
                ?? $asset['category']
                ?? $asset['category_name']
                ?? 'Physical Asset'
            ),
            'brand' => (string) ($asset['brand'] ?? $asset['brand_name'] ?? ''),
            'manufacturer' => (string) ($payload['manufacturer'] ?? $asset['brand'] ?? ''),
            'model' => (string) ($asset['modelName'] ?? $asset['model'] ?? ''),
            'serial_number' => (string) ($asset['serial'] ?? $asset['serial_no'] ?? ''),
            'branch' => (string) ($asset['branch'] ?? $asset['branch_name'] ?? ''),
            'location' => (string) ($asset['location'] ?? $asset['location_name'] ?? ''),
            'department' => (string) ($asset['department'] ?? ''),
            'status' => (string) ($asset['status'] ?? ''),
            'cost' => (float) ($asset['cost'] ?? 0),
            'currency' => (string) ($asset['currency'] ?? 'INR'),
            'warranty' => (string) ($asset['warranty'] ?? ''),
            'warranty_expiry' => (string) ($asset['warrantyExpiry'] ?? ''),
            'purchase_date' => (string) ($payload['purchase_date'] ?? $payload['purchaseDate'] ?? ''),
            'purchase_amount' => (float) ($payload['purchase_amount'] ?? $payload['cost'] ?? $asset['cost'] ?? 0),
            'vendor' => (string) ($payload['vendor'] ?? $payload['supplier'] ?? ''),
            'po' => (string) ($payload['po'] ?? $payload['po_number'] ?? ''),
            'grn' => (string) ($payload['grn'] ?? $payload['grn_number'] ?? ''),
            'source_module' => (string) ($asset['sourceModule'] ?? $payload['source'] ?? 'AssetsTag'),
            'source_reference' => (string) ($asset['sourceReferenceNo'] ?? $payload['reference'] ?? ''),
            'company_assigned_to' => (string) ($asset['assignedTo'] ?? ''),
            'company_ownership_assigned' => !empty($asset['companyOwnershipAssigned']),
            'source_payload' => $payload,
            'raw' => $asset,
        );
    }

    protected function presentEmployeeAssignment(array $reg, $assignment = null)
    {
        if ($assignment === null && (string) ($reg['employee_assignment_status'] ?? '') === 'assigned') {
            $assignment = $this->getActiveAssignmentRow((int) $reg['id']);
        }
        if (!$assignment) {
            return array(
                'assigned' => false,
                'status' => 'not_assigned',
                'message' => 'NOT ASSIGNED',
            );
        }
        return array(
            'assigned' => true,
            'status' => 'assigned',
            'assignment_id' => (int) $assignment['id'],
            'grid_id' => (string) ($assignment['employee_grid_id'] ?? ''),
            'employee_user_id' => (int) $assignment['employee_user_id'],
            'employee_name' => (string) $assignment['employee_name'],
            'email' => (string) ($assignment['employee_email'] ?? ''),
            'department' => (string) ($assignment['employee_department'] ?? ''),
            'designation' => (string) ($assignment['employee_designation'] ?? ''),
            'branch' => (string) ($assignment['employee_branch'] ?? ''),
            'location' => (string) ($assignment['employee_location'] ?? $assignment['location_name'] ?? ''),
            'assigned_at' => (string) ($assignment['assigned_at'] ?? ''),
            'assigned_by' => (string) ($assignment['assigned_by_name'] ?? ''),
            'assignment_type' => (string) ($assignment['assignment_type'] ?? ''),
            'duration_days' => $assignment['duration_days'] !== null ? (int) $assignment['duration_days'] : null,
            'expected_return_date' => (string) ($assignment['expected_return_date'] ?? ''),
            'custodian' => (string) ($assignment['custodian_name'] ?? ''),
            'erp_request_id' => (int) ($assignment['erp_request_id'] ?? 0),
            'erp_request_no' => (string) ($assignment['erp_request_no'] ?? ''),
            'custody_status' => (string) ($assignment['assignment_status'] ?? 'active'),
        );
    }

    protected function getActiveAssignmentRow($registrationId)
    {
        return $this->db->table('amserp_asset_assignments')
            ->where('registration_id', (int) $registrationId)
            ->where('deleted', 0)
            ->where('assignment_status', 'active')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
    }

    protected function listEvents($brandId, $registrationId)
    {
        $rows = $this->db->table('amserp_asset_events')
            ->where('brand_id', (int) $brandId)
            ->where('registration_id', (int) $registrationId)
            ->orderBy('id', 'ASC')
            ->limit(200)
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'event_type' => (string) $row['event_type'],
                'status' => (string) ($row['status'] ?? ''),
                'actor_name' => (string) ($row['actor_name'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'payload' => $this->decodeJson($row['payload_json'] ?? null),
            );
        }
        return $out;
    }

    protected function appendRegistryEvent($brandId, $registrationId, $assetId, $eventType, $status, array $user, array $payload = array())
    {
        $this->db->table('amserp_asset_events')->insert(array(
            'brand_id' => (int) $brandId,
            'asset_id' => (string) $assetId,
            'registration_id' => (int) $registrationId,
            'entity_type' => 'registration',
            'entity_id' => (int) $registrationId,
            'event_type' => (string) $eventType,
            'status' => (string) $status,
            'actor_user_id' => $this->actorId($user),
            'actor_name' => $this->actorName($user),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function resolveExternalId(array $source)
    {
        foreach (array('assetId', 'asset_id', 'assetCode', 'asset_code') as $key) {
            if (!empty($source[$key])) {
                return trim((string) $source[$key]);
            }
        }
        return '';
    }

    protected function extractWarranty(array $raw, array $source)
    {
        $payload = is_array($source['source_payload'] ?? null) ? $source['source_payload'] : array();
        if (!is_array($payload) || empty($payload)) {
            $payload = $raw;
        }
        return array(
            'provider' => (string) ($payload['warranty_provider'] ?? $payload['warrantyProvider'] ?? ''),
            'start' => (string) ($payload['warranty_start'] ?? $payload['warrantyStart'] ?? ''),
            'end' => (string) ($source['warranty_expiry'] ?? $raw['warrantyExpiry'] ?? $payload['warranty_end'] ?? $payload['warrantyEnd'] ?? ''),
            'status' => (string) ($payload['warranty_status'] ?? $payload['warrantyStatus'] ?? ($source['warranty'] ?? '')),
        );
    }

    protected function extractMaintenance(array $raw, array $source)
    {
        $payload = is_array($source['source_payload'] ?? null) ? $source['source_payload'] : array();
        if (!is_array($payload) || empty($payload)) {
            $payload = $raw;
        }
        $m = is_array($payload['maintenance'] ?? null) ? $payload['maintenance'] : $payload;
        return array(
            'current_status' => (string) ($m['maintenance_status'] ?? $m['current_status'] ?? $source['status'] ?? ''),
            'last_maintenance' => (string) ($m['last_maintenance'] ?? ''),
            'next_scheduled' => (string) ($m['next_maintenance'] ?? $m['next_scheduled'] ?? ''),
            'open_repair' => (string) ($m['open_repair'] ?? ''),
            'repair_cost' => (float) ($m['repair_cost'] ?? 0),
            'vendor' => (string) ($m['maintenance_vendor'] ?? $m['vendor'] ?? ''),
            'history' => is_array($m['maintenance_history'] ?? null) ? $m['maintenance_history'] : array(),
        );
    }

    /**
     * Build warranty + scheduled maintenance block for digital_meta_json.
     */
    protected function buildLifecycleMetaPayload(array $input, array $fallbackWarranty = array(), array $fallbackMaint = array())
    {
        $warIn = is_array($input['warranty'] ?? null) ? $input['warranty'] : $input;
        $mntIn = is_array($input['maintenance'] ?? null) ? $input['maintenance'] : $input;

        $pick = static function (array $primary, array $fallback, array $keys) {
            foreach ($keys as $key) {
                if (isset($primary[$key]) && trim((string) $primary[$key]) !== '') {
                    return trim((string) $primary[$key]);
                }
            }
            foreach ($keys as $key) {
                if (isset($fallback[$key]) && trim((string) $fallback[$key]) !== '') {
                    return trim((string) $fallback[$key]);
                }
            }
            return '';
        };

        $reqRaw = $mntIn['maintenance_required'] ?? $mntIn['required'] ?? ($fallbackMaint['required'] ?? 0);
        $required = $reqRaw === true || $reqRaw === 1 || $reqRaw === '1'
            || strcasecmp((string) $reqRaw, 'yes') === 0;

        return array(
            'warranty' => array(
                'provider' => $pick($warIn, $fallbackWarranty, array('warranty_provider', 'provider')),
                'start' => $pick($warIn, $fallbackWarranty, array('warranty_start', 'start')),
                'end' => $pick($warIn, $fallbackWarranty, array('warranty_end', 'end')),
                'status' => $pick($warIn, $fallbackWarranty, array('warranty_status', 'status')),
            ),
            'maintenance' => array(
                'required' => $required ? 1 : 0,
                'frequency' => $pick($mntIn, $fallbackMaint, array('maintenance_frequency', 'frequency')) ?: 'quarterly',
                'interval_days' => (int) ($mntIn['maintenance_interval_days'] ?? $mntIn['interval_days'] ?? $mntIn['custom_interval_days'] ?? $fallbackMaint['interval_days'] ?? 0),
                'start_date' => $pick($mntIn, $fallbackMaint, array('maintenance_start', 'start_date')),
                'last_maintenance' => $pick($mntIn, $fallbackMaint, array('last_maintenance')),
                'next_scheduled' => $pick($mntIn, $fallbackMaint, array('next_maintenance', 'next_scheduled')),
                'reminder_days' => (int) ($mntIn['maintenance_reminder_days'] ?? $mntIn['reminder_days'] ?? $fallbackMaint['reminder_days'] ?? 7),
                'provider' => $pick($mntIn, $fallbackMaint, array('maintenance_provider', 'preferred_provider', 'vendor', 'provider')),
                'estimated_cost' => (float) ($mntIn['maintenance_estimated_cost'] ?? $mntIn['estimated_cost'] ?? $fallbackMaint['estimated_cost'] ?? 0),
                'instructions' => $pick($mntIn, $fallbackMaint, array('maintenance_instructions', 'instructions')),
                'current_status' => $pick($mntIn, $fallbackMaint, array('maintenance_status', 'current_status')) ?: ($required ? 'Scheduled' : 'Not required'),
                'open_repair' => $pick($mntIn, $fallbackMaint, array('open_repair')),
                'repair_cost' => (float) ($mntIn['repair_cost'] ?? $fallbackMaint['repair_cost'] ?? 0),
                'vendor' => $pick($mntIn, $fallbackMaint, array('maintenance_vendor', 'vendor', 'maintenance_provider')),
            ),
        );
    }

    protected function lifecycleFromRegistration(array $reg, $key, array $fallback = array())
    {
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        $block = is_array($meta[$key] ?? null) ? $meta[$key] : array();
        if ($key === 'warranty') {
            return array_merge(array(
                'provider' => '',
                'start' => '',
                'end' => '',
                'status' => '',
            ), $fallback, $block);
        }
        return array_merge(array(
            'required' => 0,
            'frequency' => '',
            'interval_days' => 0,
            'start_date' => '',
            'current_status' => '',
            'last_maintenance' => '',
            'next_scheduled' => '',
            'reminder_days' => 7,
            'provider' => '',
            'estimated_cost' => 0,
            'instructions' => '',
            'open_repair' => '',
            'repair_cost' => 0,
            'vendor' => '',
            'history' => array(),
        ), $fallback, $block);
    }

    protected function summarize(array $rows)
    {
        $summary = array('total' => count($rows), 'physical' => 0, 'digital' => 0, 'available' => 0, 'assigned' => 0, 'needs_maintenance' => 0);
        foreach ($rows as $row) {
            if (($row['nature'] ?? '') === 'digital') {
                $summary['digital']++;
            } else {
                $summary['physical']++;
            }
            if (($row['availability'] ?? '') === 'available') {
                $summary['available']++;
            }
            if (($row['assignment_status'] ?? '') === 'assigned') {
                $summary['assigned']++;
            }
            if (!empty($row['needs_maintenance'])) {
                $summary['needs_maintenance']++;
            }
        }
        return $summary;
    }

    protected function decodeJson($value)
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    public static function digitalRenewalDueDate($meta)
    {
        if (!is_array($meta)) {
            $meta = array();
        }
        foreach (array($meta, is_array($meta['digital'] ?? null) ? $meta['digital'] : array()) as $src) {
            foreach (array('expiry_date', 'subscription_end', 'renewal_date') as $key) {
                $v = trim((string) ($src[$key] ?? ''));
                if ($v !== '') {
                    return $v;
                }
            }
        }
        return '';
    }

    /**
     * Days before plan end when Tracking / Renewals should start showing the asset.
     */
    public static function digitalRenewalReminderDays($meta)
    {
        if (!is_array($meta)) {
            $meta = array();
        }
        $bags = array($meta);
        foreach (array('digital', 'subscription', 'lifecycle', 'renewal') as $nest) {
            if (is_array($meta[$nest] ?? null)) {
                $bags[] = $meta[$nest];
            }
        }
        foreach ($bags as $src) {
            foreach (array('renewal_reminder_days', 'renewal_reminder', 'days_before_renewal') as $key) {
                if (!array_key_exists($key, $src) || $src[$key] === '' || $src[$key] === null) {
                    continue;
                }
                $n = (int) $src[$key];
                if ($n > 0) {
                    return $n;
                }
            }
        }
        // Do not use maintenance reminder_days for digital renewals.
        return 30;
    }

    protected function nullableDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        return $value;
    }

    /**
     * Physical → Needs Maintenance / Maintenance Overdue / In Maintenance.
     * Digital → Renewal Due. Does not change assignment status.
     */
    protected function computeServiceSignals(array $reg, array $meta, $nature, array $schedule = null, array $openCycle = null)
    {
        $physicalWindowDays = 7;
        $digitalWindowDays = 30;
        $today = strtotime(date('Y-m-d'));
        $out = array(
            'needs_maintenance' => false,
            'needs_renewal' => false,
            'service_signal' => '',
            'service_signal_date' => '',
            'service_signal_days' => null,
            'maintenance_stage' => '',
            'maintenance_frequency_label' => '',
            'open_cycle_id' => 0,
        );

        if ($nature === 'digital') {
            if (!empty($meta['auto_renewal'])) {
                return $out;
            }
            $expiry = AssetRegistryModel::digitalRenewalDueDate($meta);
            $reminder = AssetRegistryModel::digitalRenewalReminderDays($meta);
            $days = $this->daysUntilDate($expiry, $today);
            if ($days !== null && $days <= $reminder) {
                $out['needs_renewal'] = true;
                $out['service_signal'] = 'Renewal Due';
                $out['service_signal_date'] = $expiry;
                $out['service_signal_days'] = $days;
                $out['maintenance_stage'] = $days < 0 ? 'Expired' : 'Due';
            }
            return $out;
        }

        if (is_array($openCycle) && !empty($openCycle['id'])) {
            $out['open_cycle_id'] = (int) $openCycle['id'];
            $cst = strtolower((string) ($openCycle['status'] ?? ''));
            $cycleDetails = $this->decodeJson($openCycle['details_json'] ?? null);
            if (!is_array($cycleDetails)) {
                $cycleDetails = is_array($openCycle['details'] ?? null) ? $openCycle['details'] : array();
            }
            $out['maintenance_frequency_label'] = $this->frequencyLabel(
                (string) ($cycleDetails['frequency'] ?? ($schedule['frequency'] ?? ''))
            );
            if (in_array($cst, array('in_maintenance', 'scheduled', 'work_completed'), true)) {
                $out['needs_maintenance'] = true;
                $out['service_signal'] = 'In Maintenance';
                $out['service_signal_date'] = (string) ($openCycle['due_date'] ?? '');
                $out['service_signal_days'] = $this->daysUntilDate($out['service_signal_date'], $today);
                $out['maintenance_stage'] = $cst === 'work_completed'
                    ? 'Work Completed – Finance Handoff Pending'
                    : ($cst === 'scheduled' ? 'Scheduled' : 'In Maintenance');
                return $out;
            }
            if (in_array($cst, array('upcoming', 'due', 'overdue'), true)) {
                $days = $this->daysUntilDate((string) ($openCycle['due_date'] ?? ''), $today);
                $out['needs_maintenance'] = true;
                $out['service_signal'] = ($days !== null && $days < 0) ? 'Maintenance Overdue' : 'Needs Maintenance';
                $out['service_signal_date'] = (string) ($openCycle['due_date'] ?? '');
                $out['service_signal_days'] = $days;
                $out['maintenance_stage'] = $this->labelCycleStage($cst);
                return $out;
            }
        }

        $reminder = is_array($schedule)
            ? max(1, (int) ($schedule['reminder_days'] ?? $physicalWindowDays))
            : $physicalWindowDays;

        if (is_array($schedule) && !empty($schedule['next_scheduled_at'])) {
            $next = (string) $schedule['next_scheduled_at'];
            $days = $this->daysUntilDate($next, $today);
            $freqLabel = $this->frequencyLabel((string) ($schedule['frequency'] ?? 'scheduled'));
            $inProgress = strtolower((string) ($schedule['status'] ?? '')) === 'in_progress';
            if ($inProgress) {
                $out['needs_maintenance'] = true;
                $out['service_signal'] = 'In Maintenance';
                $out['service_signal_date'] = $next;
                $out['service_signal_days'] = $days;
                $out['maintenance_stage'] = 'In Maintenance';
                $out['maintenance_frequency_label'] = $freqLabel;
                return $out;
            }
            if ($days !== null && $days <= $reminder) {
                $out['needs_maintenance'] = true;
                $out['service_signal'] = $days < 0 ? 'Maintenance Overdue' : 'Needs Maintenance';
                $out['service_signal_date'] = $next;
                $out['service_signal_days'] = $days;
                $out['maintenance_stage'] = $days < 0 ? 'Overdue' : 'Due';
                $out['maintenance_frequency_label'] = $freqLabel;
                return $out;
            }
        }

        $mnt = is_array($meta['maintenance'] ?? null) ? $meta['maintenance'] : array();
        $candidate = (string) ($mnt['next_scheduled'] ?? '');
        $candidateDays = $candidate !== '' ? $this->daysUntilDate($candidate, $today) : null;
        $mntReminder = max(1, (int) ($mnt['reminder_days'] ?? $physicalWindowDays));
        if ($candidateDays !== null && $candidateDays <= $mntReminder) {
            $out['needs_maintenance'] = true;
            $out['service_signal'] = $candidateDays < 0 ? 'Maintenance Overdue' : 'Needs Maintenance';
            $out['service_signal_date'] = $candidate;
            $out['service_signal_days'] = $candidateDays;
            $out['maintenance_stage'] = $candidateDays < 0 ? 'Overdue' : 'Due';
        }
        return $out;
    }

    protected function frequencyLabel($frequency)
    {
        $freq = strtolower(str_replace(array('-', ' '), '_', trim((string) $frequency)));
        $map = array(
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'half_yearly' => 'Half-yearly',
            'halfyearly' => 'Half-yearly',
            'annual' => 'Annual',
            'annually' => 'Annual',
            'custom' => 'Custom',
            'scheduled' => 'Scheduled',
        );
        if (isset($map[$freq])) {
            return $map[$freq];
        }
        return $freq !== '' ? ucwords(str_replace('_', ' ', $freq)) : '';
    }

    protected function labelCycleStage($status)
    {
        $map = array(
            'upcoming' => 'Upcoming', 'due' => 'Due', 'overdue' => 'Overdue',
            'scheduled' => 'Scheduled', 'in_maintenance' => 'In Maintenance',
            'work_completed' => 'Work Completed – Finance Handoff Pending',
            'completed' => 'Completed',
        );
        $s = strtolower((string) $status);
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s));
    }

    protected function daysUntilDate($date, $todayTs = null)
    {
        $date = trim((string) $date);
        if ($date === '') {
            return null;
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return null;
        }
        if ($todayTs === null) {
            $todayTs = strtotime(date('Y-m-d'));
        }
        return (int) floor(($ts - $todayTs) / 86400);
    }

    /** Admin: edit safe AMS tracking fields without changing identity, procurement, or custody records. */
    public function updateTrackingDetails(array $user, $assetIdentity, array $input)
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Registered asset not found.');
        }

        $profile = is_array($input['profile'] ?? null) ? $input['profile'] : array();
        $assetName = trim((string) ($profile['asset_name'] ?? $reg['asset_name'] ?? ''));
        $category = trim((string) ($profile['category'] ?? $reg['category'] ?? ''));
        if ($assetName === '' || $category === '') {
            throw new \InvalidArgumentException('Asset name and category are required.');
        }

        $clean = static function ($value, $max = 255) {
            $value = trim((string) $value);
            return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
        };
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        if (!is_array($meta)) {
            $meta = array();
        }

        $coverage = is_array($input['coverage'] ?? null) ? $input['coverage'] : array();
        $warranty = is_array($coverage['warranty'] ?? null) ? $coverage['warranty'] : array();
        $maintenance = is_array($coverage['maintenance'] ?? null) ? $coverage['maintenance'] : array();

        if (!is_array($meta['warranty'] ?? null)) {
            $meta['warranty'] = array();
        }
        foreach (array('provider', 'start', 'end', 'status') as $key) {
            if (array_key_exists($key, $warranty)) {
                $meta['warranty'][$key] = $clean($warranty[$key], 180);
            }
        }

        if (!is_array($meta['maintenance'] ?? null)) {
            $meta['maintenance'] = array();
        }
        foreach (array(
            'required', 'maintenance_required', 'frequency', 'interval_days', 'custom_interval_days',
            'start_date', 'last_maintenance', 'next_scheduled', 'next_maintenance',
            'reminder_days', 'provider', 'preferred_provider', 'vendor',
            'estimated_cost', 'instructions', 'current_status',
        ) as $key) {
            if (!array_key_exists($key, $maintenance)) {
                continue;
            }
            if (in_array($key, array('required', 'maintenance_required'), true)) {
                $raw = $maintenance[$key];
                $meta['maintenance']['required'] = ($raw === true || $raw === 1 || $raw === '1' || strcasecmp((string) $raw, 'yes') === 0) ? 1 : 0;
                continue;
            }
            if (in_array($key, array('interval_days', 'custom_interval_days', 'reminder_days'), true)) {
                $meta['maintenance'][$key === 'custom_interval_days' ? 'interval_days' : $key] = (int) $maintenance[$key];
                continue;
            }
            if ($key === 'estimated_cost') {
                $meta['maintenance']['estimated_cost'] = (float) $maintenance[$key];
                continue;
            }
            if ($key === 'next_maintenance') {
                $meta['maintenance']['next_scheduled'] = $clean($maintenance[$key], 180);
                continue;
            }
            if ($key === 'preferred_provider' || $key === 'vendor') {
                $meta['maintenance']['provider'] = $clean($maintenance[$key], 180);
                $meta['maintenance']['vendor'] = $clean($maintenance[$key], 180);
                continue;
            }
            $meta['maintenance'][$key] = $clean($maintenance[$key], $key === 'instructions' ? 2000 : 180);
        }

        if ((string) ($reg['asset_nature'] ?? '') === 'digital') {
            $digital = is_array($input['digital'] ?? null) ? $input['digital'] : array();
            foreach (array('plan_edition', 'provider_vendor', 'license_reference', 'account_reference', 'activation_date', 'expiry_date', 'renewal_date', 'billing_frequency', 'subscription_duration', 'finance_reference') as $key) {
                if (array_key_exists($key, $digital)) {
                    $meta[$key] = $clean($digital[$key], 255);
                }
            }
            if (array_key_exists('auto_renewal', $digital)) {
                $meta['auto_renewal'] = !empty($digital['auto_renewal']) ? 1 : 0;
            }
            if (array_key_exists('renewal_cost', $digital)) {
                $meta['renewal_cost'] = (float) $digital['renewal_cost'];
            }
            if (array_key_exists('purchase_amount', $digital)) {
                $meta['purchase_amount'] = (float) $digital['purchase_amount'];
                if (!array_key_exists('renewal_cost', $digital) && !isset($meta['renewal_cost'])) {
                    $meta['renewal_cost'] = (float) $digital['purchase_amount'];
                }
            }
            if (array_key_exists('renewal_reminder_days', $digital) || array_key_exists('reminder_days', $digital)) {
                $meta['renewal_reminder_days'] = max(1, (int) ($digital['renewal_reminder_days'] ?? $digital['reminder_days'] ?? 30));
            }
            if (array_key_exists('total_seats', $digital)) {
                $assigned = max(0, (int) ($meta['assigned_seats'] ?? 0));
                $total = (int) $digital['total_seats'];
                if ($total < 1) {
                    throw new \InvalidArgumentException('Total seats must be at least 1.');
                }
                if ($total < $assigned) {
                    throw new \InvalidArgumentException('Total seats cannot be lower than the number of assigned seats.');
                }
                $meta['number_of_seats'] = $total;
                $meta['total_quantity'] = $total;
                $meta['available_seats'] = max(0, $total - $assigned);
            }
        }

        $row = array(
            'asset_name' => $assetName,
            'category' => $category,
            'asset_type' => $clean($profile['asset_type'] ?? $reg['asset_type'] ?? '', 180),
            'brand_name' => $clean($profile['brand'] ?? $reg['brand_name'] ?? '', 180),
            'branch_name' => $clean($profile['branch'] ?? $reg['branch_name'] ?? '', 180),
            'location_name' => $clean($profile['location'] ?? $reg['location_name'] ?? '', 255),
            'serial_or_license' => $clean($profile['serial_or_license'] ?? $reg['serial_or_license'] ?? '', 255),
            'notes' => $clean($profile['notes'] ?? $reg['notes'] ?? '', 2000),
            'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $this->db->table($this->table)->where('id', (int) $reg['id'])->update($row);
        try {
            (new MaintenanceScheduleModel())->syncFromRegistration($user, array_merge($reg, $row, array('id' => (int) $reg['id'])), $meta['maintenance']);
        } catch (\Throwable $e) {
            log_message('error', 'AMS tracking maintenance sync: {message}', array('message' => $e->getMessage()));
        }
        $this->event(
            $brandId,
            (string) $reg['display_asset_id'],
            'asset',
            (int) $reg['id'],
            'asset.tracking_details.updated',
            'updated',
            $user,
            array('profile' => $profile, 'digital' => $input['digital'] ?? array(), 'coverage' => $coverage)
        );
        return $this->getDetail($brandId, (string) $reg['display_asset_id']);
    }

    /** Admin: update or reset warranty and scheduled maintenance on the registered asset. */
    public function updateCoverage(array $user, $assetIdentity, array $input)
    {
        $this->ensureReady();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Registered asset not found.');
        }
        $meta = $this->decodeJson($reg['digital_meta_json'] ?? null);
        if (!is_array($meta)) {
            $meta = array();
        }
        if (!is_array($meta['warranty'] ?? null)) {
            $meta['warranty'] = array();
        }

        if (!empty($input['reset_warranty'])) {
            $meta['warranty_history'] = is_array($meta['warranty_history'] ?? null) ? $meta['warranty_history'] : array();
            $meta['warranty_history'][] = array_merge($meta['warranty'], array('reset_at' => date('Y-m-d H:i:s')));
            $meta['warranty'] = array('provider' => '', 'start' => '', 'end' => '', 'status' => 'Not Available');
        } elseif (isset($input['warranty']) && is_array($input['warranty'])) {
            $meta['warranty'] = array_merge($meta['warranty'], array(
                'provider' => (string) ($input['warranty']['provider'] ?? $meta['warranty']['provider'] ?? ''),
                'start' => (string) ($input['warranty']['start'] ?? $meta['warranty']['start'] ?? ''),
                'end' => (string) ($input['warranty']['end'] ?? $meta['warranty']['end'] ?? ''),
                'status' => (string) ($input['warranty']['status'] ?? $meta['warranty']['status'] ?? ''),
            ));
        }

        if (isset($input['maintenance']) && is_array($input['maintenance'])) {
            if (!is_array($meta['maintenance'] ?? null)) {
                $meta['maintenance'] = array();
            }
            foreach (array(
                'required', 'frequency', 'interval_days', 'start_date', 'last_maintenance',
                'next_scheduled', 'reminder_days', 'provider', 'vendor', 'estimated_cost',
                'instructions', 'current_status',
            ) as $k) {
                if (!array_key_exists($k, $input['maintenance'])) {
                    continue;
                }
                if ($k === 'required') {
                    $raw = $input['maintenance'][$k];
                    $meta['maintenance']['required'] = ($raw === true || $raw === 1 || $raw === '1' || strcasecmp((string) $raw, 'yes') === 0) ? 1 : 0;
                } elseif (in_array($k, array('interval_days', 'reminder_days'), true)) {
                    $meta['maintenance'][$k] = (int) $input['maintenance'][$k];
                } elseif ($k === 'estimated_cost') {
                    $meta['maintenance']['estimated_cost'] = (float) $input['maintenance'][$k];
                } elseif ($k === 'vendor' || $k === 'provider') {
                    $val = (string) $input['maintenance'][$k];
                    $meta['maintenance']['provider'] = $val;
                    $meta['maintenance']['vendor'] = $val;
                } else {
                    $meta['maintenance'][$k] = (string) $input['maintenance'][$k];
                }
            }
        }

        $this->db->table($this->table)->where('id', (int) $reg['id'])->update(array(
            'digital_meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        try {
            if (!empty($meta['maintenance'])) {
                (new MaintenanceScheduleModel())->syncFromRegistration($user, $reg, $meta['maintenance']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'AMS coverage maintenance sync: {message}', array('message' => $e->getMessage()));
        }
        $this->event($brandId, (string) $reg['display_asset_id'], 'coverage', (int) $reg['id'], 'asset.coverage.updated', 'updated', $user, $input);
        return $this->getDetail($brandId, (string) $reg['display_asset_id']);
    }

    public function listAssetDocuments($brandId, $assetIdentity, array $filters = array())
    {
        $this->ensureReady();
        $this->ensureDocumentsTable();
        $reg = $this->findRegistration((int) $brandId, $assetIdentity);
        if (!$reg) {
            return array();
        }
        try {
            if (!$this->db->tableExists('amserp_asset_documents')) {
                return array();
            }
        } catch (\Throwable $e) {
            return array();
        }

        // Pull operational maintenance/repair/renewal files into the asset ledger once.
        $this->syncOperationalDocumentsForRegistration((int) $brandId, $reg);

        try {
            $builder = $this->db->table('amserp_asset_documents')
                ->where('brand_id', (int) $brandId)
                ->where('registration_id', (int) $reg['id'])
                ->where('deleted', 0);

            $docType = strtolower(trim((string) ($filters['doc_type'] ?? $filters['type'] ?? '')));
            if ($docType !== '' && $docType !== 'all') {
                $builder->where('doc_type', $docType);
            }
            $dateFrom = trim((string) ($filters['date_from'] ?? ''));
            $dateTo = trim((string) ($filters['date_to'] ?? ''));
            if ($dateFrom !== '') {
                $builder->where('created_at >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '') {
                $builder->where('created_at <=', $dateTo . ' 23:59:59');
            }
            $search = trim((string) ($filters['search'] ?? ''));
            if ($search !== '') {
                $builder->groupStart()
                    ->like('file_name', $search)
                    ->orLike('notes', $search)
                    ->orLike('doc_type', $search)
                    ->orLike('source', $search)
                    ->groupEnd();
            }

            $query = $builder->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(300)
                ->get();
            $rows = (is_object($query) && method_exists($query, 'getResultArray'))
                ? $query->getResultArray()
                : array();
        } catch (\Throwable $e) {
            log_message('error', 'AMS listAssetDocuments: {message}', array('message' => $e->getMessage()));
            return array();
        }
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['source'] = (string) ($row['source'] ?? 'manual');
            $row['source_id'] = isset($row['source_id']) ? (int) $row['source_id'] : null;
            $row['download_url'] = site_url('api/v1/asset-management/lifecycle/documents/' . (int) $row['id'] . '/download');
        }
        unset($row);
        return $rows;
    }

    /**
     * Canonical document types shown in Asset Tracking.
     *
     * @return string[]
     */
    public static function assetDocumentTypes()
    {
        return array(
            'invoice',
            'receipt',
            'bill',
            'warranty',
            'service_report',
            'quotation',
            'claim',
            'other',
        );
    }

    /**
     * Map operational upload kinds onto tracking document types.
     *
     * @param string $kind
     * @return string
     */
    public static function mapOperationalDocType($kind)
    {
        $kind = strtolower(trim((string) $kind));
        $map = array(
            'payment_receipt' => 'receipt',
            'receipt' => 'receipt',
            'bill' => 'bill',
            'invoice' => 'invoice',
            'supporting' => 'other',
            'maintenance_bill' => 'bill',
            'maintenance_receipt' => 'receipt',
            'repair_receipt' => 'receipt',
            'renewal_receipt' => 'receipt',
            'service_report' => 'service_report',
            'warranty' => 'warranty',
            'quotation' => 'quotation',
            'claim' => 'claim',
        );
        return isset($map[$kind]) ? $map[$kind] : 'other';
    }

    public function uploadAssetDocument(array $user, $assetIdentity, $docType, array $file, $notes = '', $opsTicketId = 0)
    {
        $this->ensureReady();
        $this->ensureDocumentsTable();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $reg = $this->findRegistration($brandId, $assetIdentity);
        if (!$reg) {
            throw new \RuntimeException('Registered asset not found.');
        }
        if (empty($file['tmp_name']) || !is_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('File is required.');
        }
        if ((int) ($file['size'] ?? 0) > 10485760) {
            throw new \InvalidArgumentException('File exceeds 10 MB.');
        }
        $docType = strtolower(trim((string) $docType));
        if (!in_array($docType, self::assetDocumentTypes(), true)) {
            $docType = self::mapOperationalDocType($docType);
        }
        if (!in_array($docType, self::assetDocumentTypes(), true)) {
            $docType = 'other';
        }

        // Financial / evidence docs are always kept as PDF.
        $financial = in_array($docType, array('invoice', 'receipt', 'bill', 'claim', 'quotation', 'service_report'), true);
        $storedFile = $financial
            ? \App\Libraries\AssetManagement\AmsFileStorage::storeUploadAsPdf($file, $user, 'assets', (int) $reg['id'], $docType)
            : \App\Libraries\AssetManagement\AmsFileStorage::storeUpload($file, $user, 'assets', (int) $reg['id'], $docType);

        $this->insertAssetDocumentRow($user, $reg, array(
            'doc_type' => $docType,
            'file_name' => (string) ($storedFile['original_name'] ?? ($file['name'] ?? $storedFile['stored_name'])),
            'stored_name' => (string) $storedFile['stored_name'],
            'relative_path' => (string) $storedFile['relative_path'],
            'mime_type' => (string) ($storedFile['mime'] ?? ($file['type'] ?? '')),
            'file_size' => (int) ($storedFile['size'] ?? ($file['size'] ?? 0)),
            'notes' => trim((string) $notes),
            'ops_ticket_id' => $opsTicketId > 0 ? (int) $opsTicketId : null,
            'source' => 'manual',
            'source_id' => null,
        ));
        return $this->listAssetDocuments($brandId, (string) $reg['display_asset_id']);
    }

    /**
     * Register an already-stored file on the asset documents ledger (idempotent by path).
     *
     * @param array $user
     * @param int|string $registrationIdOrAsset
     * @param array $meta
     * @return array|null inserted/existing row
     */
    public function registerStoredAssetDocument(array $user, $registrationIdOrAsset, array $meta)
    {
        $this->ensureReady();
        $this->ensureDocumentsTable();
        $brandId = (int) ($user['brand_id'] ?? 0);
        $reg = is_array($registrationIdOrAsset)
            ? $registrationIdOrAsset
            : $this->findRegistration($brandId, $registrationIdOrAsset);
        if (!$reg && is_numeric($registrationIdOrAsset)) {
            $reg = $this->db->table('amserp_asset_registrations')
                ->where('brand_id', $brandId)
                ->where('id', (int) $registrationIdOrAsset)
                ->where('deleted', 0)
                ->get(1)->getRowArray();
        }
        if (!$reg) {
            return null;
        }
        $rel = trim((string) ($meta['relative_path'] ?? ''));
        if ($rel === '') {
            return null;
        }
        $existing = $this->db->table('amserp_asset_documents')
            ->where('brand_id', $brandId)
            ->where('registration_id', (int) $reg['id'])
            ->where('relative_path', $rel)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if ($existing) {
            return $existing;
        }
        $docType = self::mapOperationalDocType($meta['doc_type'] ?? 'other');
        return $this->insertAssetDocumentRow($user, $reg, array(
            'doc_type' => $docType,
            'file_name' => (string) ($meta['file_name'] ?? basename($rel)),
            'stored_name' => (string) ($meta['stored_name'] ?? basename($rel)),
            'relative_path' => $rel,
            'mime_type' => (string) ($meta['mime_type'] ?? 'application/pdf'),
            'file_size' => (int) ($meta['file_size'] ?? 0),
            'notes' => trim((string) ($meta['notes'] ?? '')),
            'ops_ticket_id' => !empty($meta['ops_ticket_id']) ? (int) $meta['ops_ticket_id'] : null,
            'source' => (string) ($meta['source'] ?? 'manual'),
            'source_id' => !empty($meta['source_id']) ? (int) $meta['source_id'] : null,
            'created_at' => (string) ($meta['created_at'] ?? date('Y-m-d H:i:s')),
        ));
    }

    /**
     * @param array $user
     * @param array $reg
     * @param array $data
     * @return array|null
     */
    protected function insertAssetDocumentRow(array $user, array $reg, array $data)
    {
        $brandId = (int) ($user['brand_id'] ?? $reg['brand_id'] ?? 0);
        $row = array(
            'brand_id' => $brandId,
            'registration_id' => (int) $reg['id'],
            'display_asset_id' => (string) $reg['display_asset_id'],
            'doc_type' => (string) ($data['doc_type'] ?? 'other'),
            'file_name' => (string) ($data['file_name'] ?? 'document.pdf'),
            'stored_name' => (string) ($data['stored_name'] ?? 'document.pdf'),
            'relative_path' => (string) ($data['relative_path'] ?? ''),
            'mime_type' => (string) ($data['mime_type'] ?? 'application/pdf'),
            'file_size' => (int) ($data['file_size'] ?? 0),
            'notes' => (string) ($data['notes'] ?? ''),
            'ops_ticket_id' => $data['ops_ticket_id'] ?? null,
            'source' => (string) ($data['source'] ?? 'manual'),
            'source_id' => $data['source_id'] ?? null,
            'uploaded_by_user_id' => $this->actorId($user),
            'uploaded_by_name' => $this->actorName($user),
            'created_at' => (string) ($data['created_at'] ?? date('Y-m-d H:i:s')),
            'deleted' => 0,
        );
        if ($row['relative_path'] === '') {
            return null;
        }
        $this->ensureDocumentsTable();
        $this->db->table('amserp_asset_documents')->insert($row);
        $id = (int) $this->db->insertID();
        $row['id'] = $id;
        return $row;
    }

    /**
     * Backfill maintenance / repair / renewal files into the asset documents ledger.
     *
     * @param int $brandId
     * @param array $reg
     */
    protected function syncOperationalDocumentsForRegistration($brandId, array $reg)
    {
        $brandId = (int) $brandId;
        $regId = (int) ($reg['id'] ?? 0);
        $assetId = (string) ($reg['display_asset_id'] ?? '');
        if ($brandId <= 0 || $regId <= 0) {
            return;
        }
        $user = array(
            'brand_id' => $brandId,
            'id' => (int) ($reg['updated_by_user_id'] ?? 0),
            'name' => 'System',
        );

        try {
            if ($this->db->tableExists('amserp_maintenance_cycles')) {
                $cycles = $this->db->table('amserp_maintenance_cycles')
                    ->select('id, cycle_no, documents_json, invoice_no, created_at, updated_at')
                    ->where('brand_id', $brandId)
                    ->where('registration_id', $regId)
                    ->where('deleted', 0)
                    ->orderBy('id', 'DESC')
                    ->limit(100)
                    ->get()->getResultArray();
                foreach ($cycles as $cycle) {
                    $docs = json_decode((string) ($cycle['documents_json'] ?? ''), true);
                    if (!is_array($docs)) {
                        continue;
                    }
                    $ref = (string) ($cycle['cycle_no'] ?? ('#' . $cycle['id']));
                    $invoiceNo = trim((string) ($cycle['invoice_no'] ?? $docs['invoice_no'] ?? ''));
                    if (!empty($docs['bill_path'])) {
                        $this->registerStoredAssetDocument($user, $reg, array(
                            'doc_type' => 'bill',
                            'file_name' => (string) ($docs['bill_name'] ?? 'maintenance-bill.pdf'),
                            'stored_name' => basename((string) $docs['bill_path']),
                            'relative_path' => (string) $docs['bill_path'],
                            'notes' => 'Maintenance bill' . ($invoiceNo !== '' ? (' · Invoice ' . $invoiceNo) : '') . ' · ' . $ref,
                            'source' => 'maintenance',
                            'source_id' => (int) $cycle['id'],
                            'created_at' => (string) ($cycle['updated_at'] ?? $cycle['created_at'] ?? date('Y-m-d H:i:s')),
                        ));
                    }
                    if (!empty($docs['payment_receipt_path'])) {
                        $this->registerStoredAssetDocument($user, $reg, array(
                            'doc_type' => 'receipt',
                            'file_name' => (string) ($docs['payment_receipt_name'] ?? 'maintenance-receipt.pdf'),
                            'stored_name' => basename((string) $docs['payment_receipt_path']),
                            'relative_path' => (string) $docs['payment_receipt_path'],
                            'notes' => 'Maintenance payment receipt · ' . $ref,
                            'source' => 'maintenance',
                            'source_id' => (int) $cycle['id'],
                            'created_at' => (string) ($cycle['updated_at'] ?? $cycle['created_at'] ?? date('Y-m-d H:i:s')),
                        ));
                    }
                    if (!empty($docs['supporting_docs']) && is_array($docs['supporting_docs'])) {
                        foreach ($docs['supporting_docs'] as $support) {
                            if (empty($support['path'])) {
                                continue;
                            }
                            $this->registerStoredAssetDocument($user, $reg, array(
                                'doc_type' => 'other',
                                'file_name' => (string) ($support['name'] ?? 'supporting.pdf'),
                                'stored_name' => basename((string) $support['path']),
                                'relative_path' => (string) $support['path'],
                                'notes' => 'Maintenance supporting document · ' . $ref,
                                'source' => 'maintenance',
                                'source_id' => (int) $cycle['id'],
                                'created_at' => (string) ($cycle['updated_at'] ?? $cycle['created_at'] ?? date('Y-m-d H:i:s')),
                            ));
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            if ($assetId !== '' && $this->db->tableExists('amserp_ops_tickets')) {
                $tickets = $this->db->table('amserp_ops_tickets')
                    ->select('id, ticket_no, details_json, created_at, updated_at')
                    ->where('brand_id', $brandId)
                    ->where('asset_id', $assetId)
                    ->where('ticket_type', 'maintenance')
                    ->where('deleted', 0)
                    ->orderBy('id', 'DESC')
                    ->limit(100)
                    ->get()->getResultArray();
                foreach ($tickets as $ticket) {
                    $details = json_decode((string) ($ticket['details_json'] ?? ''), true);
                    if (!is_array($details) || empty($details['payment_receipt_path'])) {
                        continue;
                    }
                    $ref = (string) ($ticket['ticket_no'] ?? ('#' . $ticket['id']));
                    $this->registerStoredAssetDocument($user, $reg, array(
                        'doc_type' => 'receipt',
                        'file_name' => (string) ($details['payment_receipt_name'] ?? 'repair-receipt.pdf'),
                        'stored_name' => basename((string) $details['payment_receipt_path']),
                        'relative_path' => (string) $details['payment_receipt_path'],
                        'notes' => 'Repair payment receipt · ' . $ref,
                        'ops_ticket_id' => (int) $ticket['id'],
                        'source' => 'repair',
                        'source_id' => (int) $ticket['id'],
                        'created_at' => (string) ($details['payment_receipt_attached_at'] ?? $ticket['updated_at'] ?? $ticket['created_at'] ?? date('Y-m-d H:i:s')),
                    ));
                }
            }
        } catch (\Throwable $e) {
        }

        try {
            if ($regId > 0 && $this->db->tableExists('amserp_renewal_requests')) {
                $renewals = $this->db->table('amserp_renewal_requests')
                    ->select('id, renewal_no, details_json, created_at, updated_at')
                    ->where('brand_id', $brandId)
                    ->where('registration_id', $regId)
                    ->where('deleted', 0)
                    ->orderBy('id', 'DESC')
                    ->limit(100)
                    ->get()->getResultArray();
                foreach ($renewals as $renewal) {
                    $details = json_decode((string) ($renewal['details_json'] ?? ''), true);
                    $payment = is_array($details['payment'] ?? null) ? $details['payment'] : array();
                    if (empty($payment['payment_slip_path'])) {
                        continue;
                    }
                    $ref = (string) ($renewal['renewal_no'] ?? ('#' . $renewal['id']));
                    $this->registerStoredAssetDocument($user, $reg, array(
                        'doc_type' => 'receipt',
                        'file_name' => (string) ($payment['payment_slip_name'] ?? 'renewal-receipt.pdf'),
                        'stored_name' => basename((string) $payment['payment_slip_path']),
                        'relative_path' => (string) $payment['payment_slip_path'],
                        'notes' => 'Renewal payment receipt · ' . $ref,
                        'source' => 'renewal',
                        'source_id' => (int) $renewal['id'],
                        'created_at' => (string) ($payment['receipt_attached_at'] ?? $renewal['updated_at'] ?? $renewal['created_at'] ?? date('Y-m-d H:i:s')),
                    ));
                }
            }
        } catch (\Throwable $e) {
        }
    }

    public function findAssetDocument($brandId, $docId)
    {
        $this->ensureReady();
        $this->ensureDocumentsTable();
        try {
            if (!$this->db->tableExists('amserp_asset_documents')) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }
        $query = $this->db->table('amserp_asset_documents')
            ->where('brand_id', (int) $brandId)
            ->where('id', (int) $docId)
            ->where('deleted', 0)
            ->get(1);
        return (is_object($query) && method_exists($query, 'getRowArray')) ? $query->getRowArray() : null;
    }

    /** Create/upgrade amserp_asset_documents on first document request (production-safe). */
    protected function ensureDocumentsTable()
    {
        (new SchemaInstaller())->ensureAssetDocumentsTable($this->db);
    }

    /** Staff document access is limited to assets in their current custody. */
    public function userCanAccessRegistration(array $user, $registrationId)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);
        $role = strtolower((string) ($user['role'] ?? ''));
        if ($brandId <= 0 || (int) $registrationId <= 0) {
            return false;
        }
        if (in_array($role, array('owner', 'admin', 'manager'), true)) {
            return true;
        }
        if ($userId <= 0) {
            return false;
        }
        return (int) $this->db->table('amserp_asset_assignments')
            ->where('brand_id', $brandId)
            ->where('registration_id', (int) $registrationId)
            ->where('employee_user_id', $userId)
            ->where('assignment_status', 'active')
            ->where('deleted', 0)
            ->countAllResults() > 0;
    }
}
