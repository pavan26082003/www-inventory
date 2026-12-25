<?php

namespace App\Models\AssetManagement;

/**
 * Real AMS → Finance handoffs with idempotency.
 * Operational statuses stay separate from finance_status.
 */
class AssetLifecycleFinanceService extends AssetManagementBaseModel
{
    /**
     * @param string $sourceType repair|maintenance|digital_renewal|disposal
     */
    public function sendToFinance(array $user, $sourceType, $sourceId, array $data = array())
    {
        $this->ensureSchema();
        $sourceType = strtolower(trim((string) $sourceType));
        $sourceId = (int) $sourceId;
        $brandId = $this->brandId($user);
        $financeCapability = $this->knownFinanceCapability($user);
        if (!in_array($sourceType, array('repair', 'maintenance', 'digital_renewal', 'disposal'), true)) {
            throw new \InvalidArgumentException('Invalid Finance source type.');
        }

        $ctx = $this->loadSource($user, $sourceType, $sourceId);
        $financeSource = $sourceType === 'maintenance'
            && strtolower((string) ($ctx['asset_type'] ?? 'physical')) === 'digital'
                ? 'digital_renewal'
                : $sourceType;
        $amount = (float) ($ctx['total'] ?? $ctx['amount'] ?? 0);
        if ($amount <= 0 && empty($ctx['requires_zero_value_handoff'])) {
            throw new \RuntimeException('Finance submission requires an amount greater than zero.');
        }
        $receiptPath = trim((string) ($ctx['receipt_path'] ?? ''));
        $invoice = trim((string) ($ctx['invoice_no'] ?? ''));
        if ($receiptPath === '') {
            throw new \RuntimeException('Attach the bill/payment receipt before sending to Finance.');
        }

        $idempotencyKey = (string) ($data['idempotency_key'] ?? ($sourceType . ':' . $sourceId . ':v1'));
        $existing = $this->db->table('amserp_finance_handoffs')
            ->where('brand_id', $brandId)
            ->where('idempotency_key', $idempotencyKey)
            ->get(1)->getRowArray();
        // Idempotent success: Finance already has the request — return it so the
        // operational case (repair/renewal) can still close and write history.
        if ($existing && in_array(strtolower((string) ($existing['status'] ?? '')), array('sent', 'acknowledged', 'recorded'), true)) {
            $erpId = (int) ($existing['erp_request_id'] ?? 0);
            $erpNo = (string) ($existing['erp_request_no'] ?? '');
            $existingConfirmed = strtolower((string) ($existing['status'] ?? '')) === 'acknowledged';
            $this->stampSourceFinance($sourceType, $sourceId, $brandId, $erpId > 0 ? $erpId : (int) $existing['id'], $erpNo, $existingConfirmed ? 'confirmed' : 'sent');
            return array(
                'erp_finance_request_id' => $erpId > 0 ? $erpId : (int) $existing['id'],
                'erp_finance_request_no' => $erpNo,
                'finance_status' => $existingConfirmed ? 'confirmed' : 'sent',
                'submitted_at' => (string) ($existing['submitted_at'] ?? date('Y-m-d H:i:s')),
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'already_sent' => true,
                'ams_self_confirmed' => $existingConfirmed,
                'local_only' => $erpId <= 0,
            );
        }

        // Always create the shared erp_requests row. When Finance is not connected,
        // AMS admins confirm/update that same ERP row themselves (see amsConfirmHandoff).
        $life = new AssetLifecycleService();
        $fin = $life->createFinanceChildRequest($user, $ctx['parent'], array(
            'kind' => $financeSource === 'digital_renewal'
                ? 'digital_renewal'
                : ($financeSource === 'maintenance' ? 'maintenance' : ($financeSource === 'disposal' ? 'asset_disposal' : 'repair')),
            'title' => (string) ($ctx['title'] ?? 'AMS Finance handoff'),
            'estimated_amount' => $amount,
            'currency' => (string) ($data['currency'] ?? $ctx['currency'] ?? 'INR'),
            'vendor' => (string) ($ctx['vendor'] ?? ''),
            'problem' => (string) ($ctx['description'] ?? ''),
            'justification' => (string) ($ctx['description'] ?? ''),
            'department' => (string) ($ctx['department'] ?? ''),
            'existing_registration_id' => (int) ($ctx['registration_id'] ?? 0),
            'existing_asset_id' => (string) ($ctx['asset_id'] ?? ''),
            'product_name' => (string) ($ctx['asset_name'] ?? ''),
            'emails' => (string) ($data['emails'] ?? $data['account_emails'] ?? $ctx['account_emails'] ?? ''),
            'login_email' => (string) ($data['login_email'] ?? $data['emails'] ?? $ctx['account_emails'] ?? ''),
            'plan' => (string) ($ctx['plan'] ?? ''),
            'plan_edition' => (string) ($ctx['plan'] ?? ''),
        ));
        $erpId = (int) ($fin['id'] ?? $fin['finance_request_id'] ?? 0);
        $erpNo = (string) ($fin['request_no'] ?? $fin['finance_request_no'] ?? '');
        if ($erpId <= 0 || $erpNo === '') {
            throw new \RuntimeException('Finance request was not created. Check account email, amount, and receipt, then try again.');
        }
        $now = date('Y-m-d H:i:s');

        $payload = array(
            'source' => $financeSource,
            'operational_request_no' => (string) ($ctx['request_no'] ?? ''),
            'asset_id' => (string) ($ctx['asset_id'] ?? ''),
            'asset_name' => (string) ($ctx['asset_name'] ?? ''),
            'asset_type' => (string) ($ctx['asset_type'] ?? ''),
            'assigned_employee' => (string) ($ctx['assigned_employee'] ?? ''),
            'department' => (string) ($ctx['department'] ?? ''),
            'requestor' => (string) ($ctx['requestor'] ?? ''),
            'vendor' => (string) ($ctx['vendor'] ?? ''),
            'description' => (string) ($ctx['description'] ?? ''),
            'completion_date' => (string) ($ctx['completion_date'] ?? ''),
            'amount' => $amount,
            'tax' => (float) ($ctx['tax'] ?? 0),
            'total' => (float) ($ctx['total'] ?? $amount),
            'invoice_no' => $invoice,
            'payment_receipt_path' => $receiptPath,
            'payment_receipt_name' => (string) ($ctx['receipt_name'] ?? ''),
            'notes' => (string) ($data['notes'] ?? $ctx['notes'] ?? ''),
            'documents' => is_array($ctx['documents'] ?? null) ? $ctx['documents'] : array(),
            'disposal_method' => (string) ($ctx['disposal_method'] ?? ''),
            'source_id' => $sourceId,
            'ticket_id' => $sourceId,
            'amount_type' => (string) ($ctx['amount_type'] ?? ''),
            'disposal_amount' => (float) ($ctx['disposal_amount'] ?? 0),
            'disposal_expense' => (float) ($ctx['disposal_expense'] ?? 0),
            'accounting_write_off' => !empty($ctx['accounting_write_off']),
            'submitted_at' => $now,
            'ams_can_self_confirm' => !empty($financeCapability['ams_fallback_ok']),
        );

        // Copy receipt bytes into Finance-readable storage + embed transfer fields so Finance
        // can keep the PDF on the Assets / request document trail.
        $payload = array_merge($payload, $this->prepareReceiptForFinance($user, $ctx, $payload, $erpId, $erpNo, $financeSource));

        if ($erpId > 0) {
            try {
                $erp = $this->erpDb();
                $financeRow = $erp->table('erp_requests')->where('id', $erpId)->get(1)->getRowArray();
                if (!$financeRow) {
                    throw new \RuntimeException('The created Finance request could not be reloaded.');
                }
                $meta = json_decode((string) ($financeRow['meta_json'] ?? ''), true);
                $reqPayload = json_decode((string) ($financeRow['request_payload_json'] ?? ''), true);
                if (!is_array($meta)) {
                    $meta = array();
                }
                if (!is_array($reqPayload)) {
                    $reqPayload = array();
                }
                $evidenceStatus = $sourceType === 'disposal'
                    ? 'disposal_evidence_received'
                    : 'payment_evidence_received';
                $meta['ams_finance_handoff'] = $payload;
                $meta['finance_status'] = $evidenceStatus;
                $meta['not_staff_asset_request'] = true;
                $reqPayload['ams_finance_handoff'] = $payload;
                // Flatten receipt fields so Finance envelope merge can see them without nesting.
                foreach (array(
                    'payment_receipt_path',
                    'payment_receipt_name',
                    'payment_receipt_mime',
                    'payment_receipt_size',
                    'payment_receipt_base64',
                    'payment_receipt_finance_path',
                    'payment_receipt_dms_document_id',
                    'payment_receipt_dms_document_no',
                    'payment_receipt_document_storage',
                    'asset_id',
                    'asset_name',
                    'invoice_no',
                    'amount',
                    'vendor',
                    'operational_request_no',
                ) as $flatKey) {
                    if (array_key_exists($flatKey, $payload) && $payload[$flatKey] !== '' && $payload[$flatKey] !== null) {
                        $reqPayload[$flatKey] = $payload[$flatKey];
                    }
                }
                $updated = $erp->table('erp_requests')->where('id', $erpId)->update(array(
                    'fulfillment_status' => $evidenceStatus,
                    'total_estimated_amount' => $amount,
                    'meta_json' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'request_payload_json' => json_encode($reqPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_by_user_id' => $this->actorId($user),
                    'updated_at' => $now,
                ));
                if (!$updated) {
                    throw new \RuntimeException('Finance evidence payload could not be saved.');
                }

                // Re-queue MIR with receipt evidence so Finance inbox import receives the PDF.
                $this->requeueFinanceMirWithEvidence($user, $financeSource, $sourceType, $sourceId, $erpId, $erpNo, $payload, $ctx);
            } catch (\Throwable $e) {
                $kind = $sourceType === 'disposal' ? 'disposal details or evidence' : 'payment evidence';
                throw new \RuntimeException(
                    'Finance request exists, but ' . $kind . ' could not be synchronized. Retry the handoff.',
                    0,
                    $e
                );
            }
        }

        if ($existing) {
            $saved = $this->db->table('amserp_finance_handoffs')->where('id', (int) $existing['id'])->update(array(
                'erp_request_id' => $erpId,
                'erp_request_no' => $erpNo,
                'status' => 'sent',
                'amount' => $amount,
                'currency' => (string) ($ctx['currency'] ?? 'INR'),
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'submitted_at' => $now,
                'submitted_by_user_id' => $this->actorId($user),
                'updated_at' => $now,
            ));
        } else {
            $saved = $this->db->table('amserp_finance_handoffs')->insert(array(
                'brand_id' => $brandId,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'idempotency_key' => $idempotencyKey,
                'erp_request_id' => $erpId,
                'erp_request_no' => $erpNo,
                'status' => 'sent',
                'amount' => $amount,
                'currency' => (string) ($ctx['currency'] ?? 'INR'),
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'submitted_at' => $now,
                'submitted_by_user_id' => $this->actorId($user),
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        if (!$saved) {
            throw new \RuntimeException('Finance request exists, but the AMS handoff record could not be saved. Retry the handoff.');
        }

        $this->stampSourceFinance($sourceType, $sourceId, $brandId, $erpId, $erpNo, 'sent');

        return array(
            'erp_finance_request_id' => $erpId,
            'erp_finance_request_no' => $erpNo,
            'finance_status' => 'sent',
            'submitted_at' => $now,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'ams_can_self_confirm' => !empty($financeCapability['ams_fallback_ok']),
        );
    }

    /**
     * Read the decision made on the shared ERP Finance request and mirror only
     * its status into the AMS lifecycle record. AMS never manufactures a
     * Finance response through this method.
     */
    public function syncHandoff(array $user, $sourceType, $sourceId)
    {
        $this->ensureSchema();
        $sourceType = strtolower(trim((string) $sourceType));
        $sourceId = (int) $sourceId;
        $brandId = $this->brandId($user);
        if (!in_array($sourceType, array('repair', 'maintenance', 'digital_renewal', 'disposal'), true)) {
            throw new \InvalidArgumentException('Invalid Finance source type.');
        }

        $handoff = $this->db->table('amserp_finance_handoffs')
            ->where('brand_id', $brandId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        if (!$handoff) {
            throw new \RuntimeException('Finance handoff record is missing. Send the evidence before refreshing status.');
        }
        $erpId = (int) ($handoff['erp_request_id'] ?? 0);
        if ($erpId <= 0) {
            throw new \RuntimeException('Finance request reference is missing.');
        }

        $finance = $this->erpDb()->table('erp_requests')
            ->where('id', $erpId)
            ->where('brand_id', $brandId)
            ->where('target_module', 'finance')
            ->get(1)->getRowArray();
        if (!$finance) {
            throw new \RuntimeException('The linked Finance request could not be found.');
        }

        $approval = strtolower(trim((string) ($finance['approval_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($finance['fulfillment_status'] ?? '')));
        $requestStatus = strtolower(trim((string) ($finance['request_status'] ?? '')));
        $rejected = in_array($approval, array('rejected', 'declined', 'cancelled'), true)
            || in_array($fulfillment, array('rejected', 'declined', 'cancelled', 'finance_rejected'), true)
            || in_array($requestStatus, array('rejected', 'declined', 'cancelled'), true);
        $confirmed = in_array($fulfillment, AmsModuleCapabilities::financeConfirmedFulfillments(), true)
            || ($approval === 'approved' && in_array($requestStatus, array('approved', 'completed', 'settled'), true));

        $status = $rejected ? 'rejected' : ($confirmed ? 'acknowledged' : 'sent');
        $this->db->table('amserp_finance_handoffs')->where('id', (int) $handoff['id'])->update(array(
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->stampSourceFinance(
            $sourceType,
            $sourceId,
            $brandId,
            $erpId,
            (string) ($handoff['erp_request_no'] ?? $finance['request_no'] ?? ''),
            $rejected ? 'rejected' : ($confirmed ? 'confirmed' : 'sent')
        );

        return array(
            'erp_finance_request_id' => $erpId,
            'erp_finance_request_no' => (string) ($handoff['erp_request_no'] ?? $finance['request_no'] ?? ''),
            'finance_status' => $status,
            'confirmed' => $confirmed,
            'rejected' => $rejected,
            'approval_status' => $approval,
            'fulfillment_status' => $fulfillment,
            'request_status' => $requestStatus,
        );
    }

    /**
     * When Finance is confirmed unavailable, let an authorized AMS administrator
     * record the fallback decision on the same shared ERP Finance request.
     * Finance request and unlock the operational case (disposal / repair / etc.).
     *
     * @param string $sourceType repair|maintenance|digital_renewal|disposal
     * @return array
     */
    public function amsConfirmHandoff(array $user, $sourceType, $sourceId, array $data = array())
    {
        $this->ensureSchema();
        $sourceType = strtolower(trim((string) $sourceType));
        $sourceId = (int) $sourceId;
        $brandId = $this->brandId($user);
        if (!in_array($sourceType, array('repair', 'maintenance', 'digital_renewal', 'disposal'), true)) {
            throw new \InvalidArgumentException('Invalid Finance source type.');
        }

        $handoff = $this->db->table('amserp_finance_handoffs')
            ->where('brand_id', $brandId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        $erpId = (int) ($handoff['erp_request_id'] ?? 0);
        $erpNo = (string) ($handoff['erp_request_no'] ?? '');

        // Fallback: read stamped ids from the operational source when handoff row is missing.
        if ($erpId <= 0) {
            $ctx = $this->loadSource($user, $sourceType, $sourceId);
            $parent = is_array($ctx['parent'] ?? null) ? $ctx['parent'] : array();
            $details = is_array($parent['details'] ?? null) ? $parent['details'] : array();
            $erpId = (int) ($details['finance_request_id'] ?? $parent['erp_finance_request_id'] ?? 0);
            $erpNo = (string) ($details['finance_request_no'] ?? $parent['erp_finance_request_no'] ?? '');
        }

        // Legacy AMS-local handoffs (no erp_requests row): create ERP now, then confirm.
        if ($erpId <= 0 || ($handoff && empty($handoff['erp_request_id']))) {
            $ctx = $this->loadSource($user, $sourceType, $sourceId);
            $financeSource = $sourceType === 'maintenance'
                && strtolower((string) ($ctx['asset_type'] ?? 'physical')) === 'digital'
                    ? 'digital_renewal'
                    : $sourceType;
            $life = new AssetLifecycleService();
            $fin = $life->createFinanceChildRequest($user, $ctx['parent'], array(
                'kind' => $financeSource === 'digital_renewal'
                    ? 'digital_renewal'
                    : ($financeSource === 'maintenance' ? 'maintenance' : ($financeSource === 'disposal' ? 'asset_disposal' : 'repair')),
                'title' => (string) ($ctx['title'] ?? 'AMS Finance handoff'),
                'estimated_amount' => (float) ($ctx['total'] ?? $ctx['amount'] ?? 0),
                'currency' => (string) ($ctx['currency'] ?? 'INR'),
                'vendor' => (string) ($ctx['vendor'] ?? ''),
                'problem' => (string) ($ctx['description'] ?? ''),
                'justification' => (string) ($ctx['description'] ?? ''),
                'department' => (string) ($ctx['department'] ?? ''),
                'existing_registration_id' => (int) ($ctx['registration_id'] ?? 0),
                'existing_asset_id' => (string) ($ctx['asset_id'] ?? ''),
                'product_name' => (string) ($ctx['asset_name'] ?? ''),
            ));
            $erpId = (int) ($fin['id'] ?? 0);
            $erpNo = (string) ($fin['request_no'] ?? '');
            if ($erpId <= 0) {
                throw new \RuntimeException('Unable to create the shared ERP Finance request for confirmation.');
            }
            $now = date('Y-m-d H:i:s');
            if ($handoff) {
                $this->db->table('amserp_finance_handoffs')->where('id', (int) $handoff['id'])->update(array(
                    'erp_request_id' => $erpId,
                    'erp_request_no' => $erpNo,
                    'status' => 'sent',
                    'updated_at' => $now,
                ));
            } else {
                $this->db->table('amserp_finance_handoffs')->insert(array(
                    'brand_id' => $brandId,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'idempotency_key' => $sourceType . ':' . $sourceId . ':ams_confirm',
                    'erp_request_id' => $erpId,
                    'erp_request_no' => $erpNo,
                    'status' => 'sent',
                    'amount' => (float) ($ctx['total'] ?? $ctx['amount'] ?? 0),
                    'currency' => (string) ($ctx['currency'] ?? 'INR'),
                    'payload_json' => json_encode(array('ams_confirm_created' => true), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'submitted_at' => $now,
                    'submitted_by_user_id' => $this->actorId($user),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
        }

        $fulfillment = trim((string) ($data['fulfillment_status'] ?? ''));
        if ($fulfillment === '') {
            $fulfillment = 'completed';
            if ($sourceType === 'disposal') {
                $ctx = $this->loadSource($user, $sourceType, $sourceId);
                $execution = is_array($ctx['parent']['details']['execution'] ?? null)
                    ? $ctx['parent']['details']['execution']
                    : array();
                $fulfillment = AmsModuleCapabilities::disposalFulfillmentForExecution($execution);
            } elseif ($sourceType === 'repair' || $sourceType === 'maintenance') {
                $fulfillment = 'payment_completed';
            }
        }

        $comment = trim((string) ($data['note'] ?? $data['notes'] ?? ''));
        (new AssetFinanceRequestModel())->amsConfirmErpRequest($erpId, $brandId, $user, array(
            'fulfillment_status' => $fulfillment,
            'request_status' => 'completed',
            'approval_status' => 'approved',
            'comment' => $comment !== ''
                ? $comment
                : 'Confirmed in Asset Management (Finance module not connected or unavailable).',
            'meta_patch' => array(
                'ams_handoff_source_type' => $sourceType,
                'ams_handoff_source_id' => $sourceId,
            ),
        ));

        $now = date('Y-m-d H:i:s');
        $this->db->table('amserp_finance_handoffs')
            ->where('brand_id', $brandId)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->update(array(
                'erp_request_id' => $erpId,
                'erp_request_no' => $erpNo !== '' ? $erpNo : null,
                'status' => 'acknowledged',
                'updated_at' => $now,
            ));

        $this->stampSourceFinance($sourceType, $sourceId, $brandId, $erpId, $erpNo, 'confirmed');

        return array(
            'erp_finance_request_id' => $erpId,
            'erp_finance_request_no' => $erpNo,
            'finance_status' => 'confirmed',
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'ams_self_confirmed' => true,
        );
    }

    protected function loadSource(array $user, $sourceType, $sourceId)
    {
        $brandId = $this->brandId($user);
        if ($sourceType === 'disposal') {
            return (new AssetDisposalModel())->financeContext($user, $sourceId);
        }
        if ($sourceType === 'repair') {
            $row = (new OpsTicketModel())->findTicket($brandId, $sourceId);
            if (!$row) {
                throw new \RuntimeException('Repair ticket not found.');
            }
            $d = is_array($row['details'] ?? null) ? $row['details'] : array();
            return array(
                'parent' => $row,
                'request_no' => (string) ($row['ticket_no'] ?? ''),
                'asset_id' => (string) ($row['asset_id'] ?? ''),
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_type' => 'physical',
                'assigned_employee' => (string) ($row['employee_name'] ?? ''),
                'department' => (string) ($d['department_name'] ?? ''),
                'requestor' => (string) ($d['raised_by_name'] ?? $row['employee_name'] ?? ''),
                'vendor' => (string) ($d['vendor'] ?? ''),
                'description' => (string) ($row['reason'] ?? $d['work_done'] ?? ''),
                'completion_date' => (string) ($d['quality_verified_at'] ?? $row['updated_at'] ?? ''),
                'amount' => (float) ($d['actual_cost'] ?? $d['estimated_cost'] ?? 0),
                'tax' => (float) ($d['tax_amount'] ?? 0),
                'total' => (float) ($d['total_amount'] ?? $d['actual_cost'] ?? $d['estimated_cost'] ?? 0),
                'invoice_no' => (string) ($d['invoice_no'] ?? ''),
                'receipt_path' => (string) ($d['payment_receipt_path'] ?? ''),
                'receipt_name' => (string) ($d['payment_receipt_name'] ?? ''),
                'currency' => 'INR',
                'registration_id' => (int) ($d['registration_id'] ?? 0),
                'title' => 'Repair payment — ' . (string) ($row['asset_name'] ?? $row['ticket_no'] ?? ''),
                'notes' => (string) ($d['payment_receipt_note'] ?? ''),
            );
        }
        if ($sourceType === 'maintenance') {
            $row = (new MaintenanceCycleModel())->findCycle($brandId, $sourceId);
            if (!$row) {
                throw new \RuntimeException('Maintenance cycle not found.');
            }
            $docs = is_array($row['documents'] ?? null) ? $row['documents'] : array();
            $details = is_array($row['details'] ?? null) ? $row['details'] : array();
            $assignedEmployee = '';
            $department = '';
            $assetType = strtolower((string) ($row['asset_nature'] ?? 'physical')) === 'digital' ? 'digital' : 'physical';
            try {
                $reg = $this->db->table('amserp_asset_registrations')
                    ->where('id', (int) ($row['registration_id'] ?? 0))
                    ->get(1)->getRowArray();
                if ($reg) {
                    $department = (string) ($reg['department_name'] ?? '');
                    $asg = $this->db->table('amserp_asset_assignments')
                        ->where('registration_id', (int) $reg['id'])
                        ->where('assignment_status', 'active')
                        ->where('deleted', 0)
                        ->orderBy('id', 'DESC')
                        ->get(1)->getRowArray();
                    if ($asg) {
                        $assignedEmployee = (string) ($asg['employee_name'] ?? '');
                        if ($department === '') {
                            $department = (string) ($asg['department_name'] ?? '');
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
            return array(
                'parent' => array(
                    'id' => (int) $row['id'],
                    'ticket_no' => (string) ($row['cycle_no'] ?? ''),
                    'ticket_type' => 'maintenance',
                    'asset_id' => (string) ($row['display_asset_id'] ?? ''),
                    'asset_name' => (string) ($row['asset_name'] ?? ''),
                    'registration_id' => (int) ($row['registration_id'] ?? 0),
                    'department_name' => $department,
                ),
                'request_no' => (string) ($row['cycle_no'] ?? ''),
                'asset_id' => (string) ($row['display_asset_id'] ?? ''),
                'asset_name' => (string) ($row['asset_name'] ?? ''),
                'asset_type' => $assetType,
                'assigned_employee' => $assignedEmployee,
                'department' => $department,
                'requestor' => $this->actorName($user),
                'vendor' => (string) ($row['provider'] ?? ''),
                'description' => (string) ($row['work_performed'] ?? 'Scheduled maintenance'),
                'completion_date' => (string) ($details['completion_date'] ?? $row['completed_at'] ?? ''),
                'amount' => (float) ($row['actual_cost'] ?? $row['estimated_cost'] ?? 0),
                'tax' => (float) ($row['tax_amount'] ?? 0),
                'total' => (float) ($row['total_amount'] ?? $row['actual_cost'] ?? 0),
                'invoice_no' => (string) ($row['invoice_no'] ?? $docs['invoice_no'] ?? ''),
                'receipt_path' => (string) ($docs['payment_receipt_path'] ?? ''),
                'receipt_name' => (string) ($docs['payment_receipt_name'] ?? ''),
                'currency' => (string) ($row['currency'] ?? 'INR'),
                'registration_id' => (int) ($row['registration_id'] ?? 0),
                'title' => ($assetType === 'digital' ? 'Digital renewal payment — ' : 'Maintenance payment — ')
                    . (string) ($row['asset_name'] ?? $row['cycle_no'] ?? ''),
                'notes' => (string) ($row['completion_notes'] ?? ''),
                'plan' => (string) ($details['new_plan'] ?? $details['plan'] ?? ''),
            );
        }

        $row = (new RenewalRequestModel())->findRenewal($brandId, $sourceId);
        if (!$row) {
            throw new \RuntimeException('Renewal request not found.');
        }
        $pay = is_array($row['payment'] ?? null) ? $row['payment'] : array();
        $details = is_array($row['details'] ?? null) ? $row['details'] : array();
        if (empty($pay) && is_array($details['payment'] ?? null)) {
            $pay = $details['payment'];
        }
        $acct = is_array($details['account_details'] ?? null) ? $details['account_details'] : (is_array($row['account_details'] ?? null) ? $row['account_details'] : array());
        $accountEmails = trim((string) ($acct['login_email'] ?? $acct['recovery_contact_email'] ?? $acct['account_emails'] ?? $pay['account_emails'] ?? ''));
        return array(
            'parent' => $row,
            'request_no' => (string) ($row['renewal_no'] ?? ''),
            'asset_id' => (string) ($row['display_asset_id'] ?? ''),
            'asset_name' => (string) ($row['asset_name'] ?? ''),
            'asset_type' => 'digital',
            'assigned_employee' => (string) ($row['assigned_user_name'] ?? $row['raised_for_name'] ?? ''),
            'department' => (string) ($row['department_name'] ?? ''),
            'requestor' => (string) ($row['raised_by_name'] ?? ''),
            'vendor' => (string) ($row['provider'] ?? ''),
            'description' => 'Digital renewal — ' . (string) ($row['product_plan'] ?? ''),
            'completion_date' => (string) ($pay['subscription_start'] ?? $row['updated_at'] ?? ''),
            'amount' => (float) ($pay['actual_amount'] ?? $row['actual_amount'] ?? $row['estimated_amount'] ?? 0),
            'tax' => (float) ($row['tax_amount'] ?? $pay['tax_amount'] ?? 0),
            'total' => (float) ($row['total_amount'] ?? $pay['actual_amount'] ?? $row['estimated_amount'] ?? 0),
            'invoice_no' => (string) ($pay['invoice'] ?? ''),
            'receipt_path' => (string) ($pay['payment_slip_path'] ?? ''),
            'receipt_name' => (string) ($pay['payment_slip_name'] ?? ''),
            'currency' => (string) ($pay['currency'] ?? $row['currency'] ?? 'INR'),
            'registration_id' => (int) ($row['registration_id'] ?? 0),
            'title' => 'Renewal payment — ' . (string) ($row['asset_name'] ?? $row['renewal_no'] ?? ''),
            'notes' => (string) ($pay['notes'] ?? ''),
            'account_emails' => $accountEmails,
            'plan' => (string) ($pay['new_plan'] ?? $row['product_plan'] ?? ''),
        );
    }

    protected function stampSourceFinance($sourceType, $sourceId, $brandId, $erpId, $erpNo, $financeStatus)
    {
        $now = date('Y-m-d H:i:s');
        if ($sourceType === 'disposal') {
            $row = $this->db->table('amserp_ops_tickets')->where('id', (int) $sourceId)->where('brand_id', (int) $brandId)->where('ticket_type', 'disposal')->get(1)->getRowArray();
            if (!$row) {
                return;
            }
            $details = json_decode((string) ($row['details_json'] ?? ''), true);
            if (!is_array($details)) {
                $details = array();
            }
            $details['finance_status'] = $financeStatus;
            $details['finance_request_id'] = $erpId;
            $details['finance_request_no'] = $erpNo;
            $details['finance_sent_at'] = $details['finance_sent_at'] ?? $now;
            if ($financeStatus === 'confirmed') {
                $details['finance_confirmed_at'] = $now;
            }
            $this->db->table('amserp_ops_tickets')->where('id', (int) $sourceId)->update(array(
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
            ));
            return;
        }
        if ($sourceType === 'repair') {
            $row = $this->db->table('amserp_ops_tickets')->where('id', (int) $sourceId)->where('brand_id', (int) $brandId)->get(1)->getRowArray();
            if (!$row) {
                return;
            }
            $details = json_decode((string) ($row['details_json'] ?? ''), true);
            if (!is_array($details)) {
                $details = array();
            }
            $details['finance_status'] = $financeStatus;
            $details['finance_request_id'] = $erpId;
            $details['finance_request_no'] = $erpNo;
            $details['finance_sent_at'] = $details['finance_sent_at'] ?? $now;
            if ($financeStatus === 'confirmed') {
                $details['finance_confirmed_at'] = $now;
            }
            $this->db->table('amserp_ops_tickets')->where('id', (int) $sourceId)->update(array(
                'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'updated_at' => $now,
            ));
            return;
        }
        if ($sourceType === 'maintenance') {
            $this->db->table('amserp_maintenance_cycles')->where('id', (int) $sourceId)->where('brand_id', (int) $brandId)->update(array(
                'finance_status' => $financeStatus,
                'erp_finance_request_id' => $erpId,
                'erp_finance_request_no' => $erpNo,
                'updated_at' => $now,
            ));
            return;
        }
        $this->db->table('amserp_renewal_requests')->where('id', (int) $sourceId)->where('brand_id', (int) $brandId)->update(array(
            'finance_status' => $financeStatus,
            'erp_finance_request_id' => $erpId,
            'erp_finance_request_no' => $erpNo,
            'updated_at' => $now,
        ));
    }

    /**
     * Read the AMS-stored receipt and publish it into Finance document storage
     * (DMS or Finance local path) so Finance Assets / Requests can keep the PDF.
     */
    protected function prepareReceiptForFinance(array $user, array $ctx, array $payload, $erpId, $erpNo, $financeSource)
    {
        $out = array();
        $relative = trim((string) ($payload['payment_receipt_path'] ?? $ctx['receipt_path'] ?? ''));
        $name = trim((string) ($payload['payment_receipt_name'] ?? $ctx['receipt_name'] ?? ''));
        if ($relative === '') {
            return $out;
        }

        $absolute = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath($relative);
        if (!$absolute || !is_file($absolute)) {
            throw new \RuntimeException('Payment receipt file could not be read for Finance handoff.');
        }

        $bytes = @file_get_contents($absolute);
        if ($bytes === false || $bytes === '') {
            throw new \RuntimeException('Payment receipt file is empty or unreadable.');
        }
        $size = strlen($bytes);
        $mime = function_exists('mime_content_type') ? (string) @mime_content_type($absolute) : '';
        if ($mime === '') {
            $ext = strtolower((string) pathinfo($absolute, PATHINFO_EXTENSION));
            $mime = $ext === 'pdf' ? 'application/pdf' : 'application/octet-stream';
        }
        if ($name === '') {
            $name = basename($absolute);
        }

        $out['payment_receipt_mime'] = $mime;
        $out['payment_receipt_size'] = $size;
        // Embed for Finance import when the file is a normal receipt size.
        if ($size > 0 && $size <= 8 * 1024 * 1024) {
            $out['payment_receipt_base64'] = base64_encode($bytes);
        }

        $assetId = trim((string) ($ctx['asset_id'] ?? $payload['asset_id'] ?? ''));
        $docType = $financeSource === 'disposal' ? 'Asset Disposal Evidence' : 'Payment Receipt';
        $title = $docType . ' — ' . ($assetId !== '' ? $assetId : (string) ($ctx['request_no'] ?? $erpNo));
        $actorId = $this->actorId($user);
        $brandId = $this->brandId($user);

        try {
            $router = new \App\Services\Dms\ModuleDocumentStorageRouter();
            // Store against the asset so Finance Assets document trail can find it.
            if ($assetId !== '') {
                $assetStore = $router->storeDocument(array(
                    'company_id' => $brandId,
                    'brand_id' => $brandId,
                    'branch_id' => (int) ($user['branch_id'] ?? 0),
                    'source_module' => 'FINANCE',
                    'source_record_type' => 'Asset',
                    'source_record_id' => $assetId,
                    'source_record_number' => $assetId,
                    'document_type' => $docType,
                    'title' => $title,
                    'file_path' => $absolute,
                    'file_name' => $name,
                    'file_extension' => strtolower((string) pathinfo($name, PATHINFO_EXTENSION)) ?: 'pdf',
                    'binary' => $bytes,
                    'generated_by' => $actorId,
                    'actor_user_id' => $actorId,
                    'classification' => 'Internal',
                    'idempotency_key' => 'ams-fin-receipt-asset-' . $brandId . '-' . $assetId . '-' . md5($relative),
                ));
                if (!empty($assetStore['success'])) {
                    if (!empty($assetStore['local_file_path'])) {
                        $out['payment_receipt_finance_path'] = (string) $assetStore['local_file_path'];
                    }
                    if (!empty($assetStore['dms_document_id'])) {
                        $out['payment_receipt_dms_document_id'] = (int) $assetStore['dms_document_id'];
                        $out['payment_receipt_dms_document_no'] = (string) ($assetStore['document_no'] ?? '');
                    }
                    $out['payment_receipt_document_storage'] = (string) ($assetStore['document_storage'] ?? '');
                }
            }

            // Also store against the shared ERP Finance request id.
            if ((int) $erpId > 0) {
                $reqStore = $router->storeDocument(array(
                    'company_id' => $brandId,
                    'brand_id' => $brandId,
                    'branch_id' => (int) ($user['branch_id'] ?? 0),
                    'source_module' => 'FINANCE',
                    'source_record_type' => 'Finance Request',
                    'source_record_id' => (string) $erpId,
                    'source_record_number' => (string) ($erpNo !== '' ? $erpNo : ('ERP-' . $erpId)),
                    'document_type' => $docType,
                    'title' => $title . ' · ' . (string) ($erpNo !== '' ? $erpNo : $erpId),
                    'file_path' => $absolute,
                    'file_name' => $name,
                    'file_extension' => strtolower((string) pathinfo($name, PATHINFO_EXTENSION)) ?: 'pdf',
                    'binary' => $bytes,
                    'generated_by' => $actorId,
                    'actor_user_id' => $actorId,
                    'classification' => 'Internal',
                    'idempotency_key' => 'ams-fin-receipt-erp-' . $brandId . '-' . (int) $erpId . '-' . md5($relative),
                ));
                if (!empty($reqStore['success'])) {
                    if (empty($out['payment_receipt_finance_path']) && !empty($reqStore['local_file_path'])) {
                        $out['payment_receipt_finance_path'] = (string) $reqStore['local_file_path'];
                    }
                    if (empty($out['payment_receipt_dms_document_id']) && !empty($reqStore['dms_document_id'])) {
                        $out['payment_receipt_dms_document_id'] = (int) $reqStore['dms_document_id'];
                        $out['payment_receipt_dms_document_no'] = (string) ($reqStore['document_no'] ?? '');
                    }
                    if (empty($out['payment_receipt_document_storage'])) {
                        $out['payment_receipt_document_storage'] = (string) ($reqStore['document_storage'] ?? '');
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'AMS→Finance receipt document store failed: ' . $e->getMessage());
            // Path + base64 still travel with the ERP payload so Finance can store on import.
        }

        $out['documents'] = array_values(array_filter(array_merge(
            is_array($payload['documents'] ?? null) ? $payload['documents'] : array(),
            array(array(
                'doc_type' => 'payment_receipt',
                'file_name' => $name,
                'mime' => $mime,
                'size' => $size,
                'ams_path' => $relative,
                'finance_path' => (string) ($out['payment_receipt_finance_path'] ?? ''),
                'dms_document_id' => (int) ($out['payment_receipt_dms_document_id'] ?? 0),
                'dms_document_no' => (string) ($out['payment_receipt_dms_document_no'] ?? ''),
            ))
        )));

        return $out;
    }

    protected function requeueFinanceMirWithEvidence(array $user, $financeSource, $sourceType, $sourceId, $erpId, $erpNo, array $payload, array $ctx)
    {
        $kind = $financeSource === 'disposal'
            ? 'asset_disposal'
            : ($financeSource === 'digital_renewal'
                ? 'digital_renewal'
                : ($financeSource === 'maintenance' ? 'maintenance' : 'repair'));
        $mirKey = $kind === 'asset_disposal'
            ? 'asset_management.disposal_finance_approval.requested'
            : 'asset_management.lifecycle_finance_approval.requested';
        $referenceType = $kind === 'asset_disposal'
            ? 'ams_disposal'
            : ($kind === 'digital_renewal'
                ? 'ams_digital_renewal'
                : ($kind === 'maintenance' ? 'ams_maintenance' : 'ams_repair'));

        // Prefer refs over embedding huge base64 again in MIR when Finance path/DMS already exists.
        $mirPayload = $payload;
        if (!empty($mirPayload['payment_receipt_finance_path']) || !empty($mirPayload['payment_receipt_dms_document_id'])) {
            // Keep base64 as fallback only when Finance storage failed.
            if (!empty($mirPayload['payment_receipt_finance_path']) || !empty($mirPayload['payment_receipt_dms_document_id'])) {
                // still keep base64 for import robustness on first receive
            }
        }

        try {
            (new AssetFinanceRequestModel())->queueFinanceMirHandoff(array(
                'erp_request_id' => (int) $erpId,
                'brand_id' => $this->brandId($user),
                'branch_id' => (int) ($user['branch_id'] ?? 0),
                'request_key' => $mirKey,
                'reference_type' => $referenceType,
                'reference_id' => (int) $sourceId,
                'payload' => array_merge($mirPayload, array(
                    'request_type' => $kind === 'asset_disposal'
                        ? 'asset_disposal_finance_handoff'
                        : ($kind === 'digital_renewal'
                            ? 'digital_renewal_finance_approval'
                            : ($kind === 'maintenance' ? 'maintenance_finance_approval' : 'repair_finance_approval')),
                    'request_no' => (string) $erpNo,
                    'handoff_id' => (int) $sourceId,
                    'handoff_no' => (string) ($ctx['request_no'] ?? $erpNo),
                    'amount' => (float) ($payload['amount'] ?? 0),
                    'currency_code' => (string) ($payload['currency'] ?? $ctx['currency'] ?? 'INR'),
                    'source_module' => 'asset_management',
                    'has_payment_receipt' => 1,
                )),
                'actor_user_id' => $this->actorId($user),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'AMS finance MIR re-queue with receipt failed: ' . $e->getMessage());
        }
    }
}
