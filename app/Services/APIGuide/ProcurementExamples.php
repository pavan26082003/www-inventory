<?php

namespace App\Services\APIGuide;

/**
 * Simulator examples for Procurement endpoints whose success
 * contract is not one closed shape.
 *
 * These examples are not official contracts. Field names come
 * from current source. Values are static dummies.
 */
class ProcurementExamples
{
    public static function isMultiple($endpointId)
    {
        return in_array((int) $endpointId, self::multipleIds(), true);
    }

    public static function isOpen($endpointId)
    {
        return in_array((int) $endpointId, self::openIds(), true);
    }

    public static function usesSimulator($endpointId)
    {
        $endpointId = (int) $endpointId;

        return self::isMultiple($endpointId) || self::isOpen($endpointId);
    }

    public static function multipleIds()
    {
        return array(155, 157, 161, 162, 163);
    }

    public static function openIds()
    {
        return array(153, 154, 156, 159, 160);
    }

    public static function exampleJson($endpointId)
    {
        $body = self::example((int) $endpointId);
        if ($body === null) {
            return '';
        }

        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '';
    }

    public static function example($endpointId)
    {
        $samples = self::samples();
        if (!isset($samples[$endpointId])) {
            return null;
        }

        return $samples[$endpointId];
    }

    private static function samples()
    {
        return array(
            153 => array(
                'success' => true,
                'data' => array(array(
                    'id' => 120,
                    'erp_request_id' => 120,
                    'brand_id' => 1,
                    'request_no' => 'REQ-100120',
                    'request_title' => 'Office supplies',
                    'request_type' => 'purchase_request',
                    'request_status' => 'submitted',
                    'approval_status' => 'pending',
                    'status' => 'active',
                    'tracking_request_no' => 'REQ-100120',
                    'title' => 'Office supplies',
                    'purpose' => 'Restock consumables',
                    'items' => array(),
                    'documents' => array(),
                    'events' => array(),
                    'already_accepted' => false,
                    'local_sourcing_id' => 0,
                )),
            ),
            154 => array(
                'success' => true,
                'data' => array(array(
                    'id' => 41,
                    'brand_id' => 1,
                    'sourcing_request_id' => 55,
                    'quotation_id' => 1001,
                    'vendor_id' => 25,
                    'handoff_no' => 'REQ-20260928-100000-412',
                    'amount' => 25000,
                    'finance_status' => 'pending',
                    'quotation_no' => 'QT-1001',
                    'quotation_total_amount' => 25000,
                    'request_no' => 'REQ-100055',
                    'sourcing_title' => 'Office supplies',
                    'vendor_name' => 'Northwind Supplies',
                    'po_id' => 501,
                    'po_no' => 'PO-501',
                    'po_status' => 'draft',
                )),
            ),
            155 => array(
                'success' => true,
                'message' => 'Selected quotation sent to Finance.',
                'data' => array(
                    'finance_handoff_id' => 41,
                    'erp_request_id' => 120,
                    'sourcing_request_id' => 55,
                    'quotation_id' => 1001,
                ),
            ),
            156 => array(
                'success' => true,
                'data' => array(
                    'incoming' => array(array(
                        'id' => 88,
                        'brand_id' => 1,
                        'request_no' => 'REQ-100088',
                        'request_type' => 'purchase_return_request',
                        'request_status' => 'submitted',
                        'source_module' => 'inventory',
                        'target_module' => 'procurement',
                        'integration_request_id' => 15,
                        'request_key' => 'inventory.purchase_return.procurement_requested',
                        'reference_type' => 'purchase_return',
                        'integration_status' => 'pending',
                        'items' => array(),
                    )),
                    'queue' => array(array(
                        'id' => 9,
                        'brand_id' => 1,
                        'po_id' => 501,
                        'po_no' => 'PO-501',
                        'vendor_name' => 'Northwind Supplies',
                        'status' => 'open',
                        'items' => array(),
                    )),
                ),
            ),
            157 => array(
                'success' => true,
                'message' => 'Vendor submitted to Finance for verification.',
                'data' => array(
                    'procurement_vendor_id' => 25,
                    'finance_party_id' => 88,
                    'verification_status' => 'pending_verification',
                    'payment_eligibility_status' => 'pending_verification',
                    'correlation_id' => 'corr-demo0001',
                    'idempotency_key' => 'proc-vendor-submit-1-25-demo',
                    'finance_response' => array(
                        'verification_status' => 'pending_verification',
                        'payment_eligibility_status' => 'pending_verification',
                    ),
                ),
            ),
            159 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'procurement_vendor_id' => 25,
                    'finance_party_id' => 88,
                    'lifecycle_status' => 'active',
                    'finance_verification_status' => 'verified',
                    'finance_payment_eligibility' => 'payment_eligible',
                    'finance_payment_hold' => 0,
                    'finance_hold_reason' => '',
                    'bank_verification_status' => 'verified',
                    'last_sync_at' => '2026-09-28 10:00:00',
                    'default_payment_terms' => array(
                        'id' => 3,
                        'brand_id' => 1,
                        'vendor_id' => 25,
                        'payment_mode' => 'credit',
                        'advance_pct' => 0,
                        'credit_days' => 30,
                        'balance_trigger' => 'after_grn',
                        'is_active' => 1,
                    ),
                ),
            ),
            160 => array(
                'success' => true,
                'message' => 'Bank details updated. Finance reverification required before payment eligibility.',
                'data' => array(
                    'finance_sync' => array(
                        'success' => true,
                        'status' => 200,
                        'message' => 'Vendor sync accepted.',
                        'data' => array(
                            'accepted' => true,
                        ),
                    ),
                    'bank_verification_status' => 'reverification_required',
                    'correlation_id' => 'corr-demo0004',
                ),
            ),
            161 => array(
                'success' => true,
                'message' => 'Finance status applied.',
                'data' => array(
                    'procurement_vendor_id' => 25,
                    'applied' => array(
                        'finance_party_id' => 88,
                        'finance_verification_status' => 'verified',
                        'finance_payment_eligibility' => 'payment_eligible',
                        'finance_payment_hold' => 0,
                        'finance_hold_reason' => '',
                        'bank_verification_status' => 'verified',
                        'lifecycle_status' => 'active',
                        'finance_verified_at' => '2026-09-28 10:00:00',
                        'finance_last_sync_at' => '2026-09-28 10:00:00',
                        'updated_at' => '2026-09-28 10:00:00',
                    ),
                    'correlation_id' => 'corr-demo0002',
                ),
            ),
            162 => array(
                'success' => true,
                'message' => 'Payment status applied to Procurement.',
                'data' => array(
                    'applied' => true,
                    'payment_status' => 'paid',
                    'payment_schedule_id' => 11,
                ),
            ),
            163 => array(
                'success' => true,
                'message' => 'Payment request submitted to Finance.',
                'data' => array(
                    'procurement_payment_request_id' => 4,
                    'finance_request_id' => 'FIN-REQ-1004',
                    'eligible_amount' => 25000,
                    'correlation_id' => 'payreq-demo0001',
                    'finance' => array(
                        'finance_request_id' => 'FIN-REQ-1004',
                        'eligible_amount' => 25000,
                        'status' => 'accepted',
                        'approval_status' => 'pending_approval',
                    ),
                ),
            ),
        );
    }
}
