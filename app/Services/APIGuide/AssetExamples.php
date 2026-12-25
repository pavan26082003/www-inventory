<?php

namespace App\Services\APIGuide;

/**
 * Documentation examples for Asset Management guide pages.
 * Batch 1 core and staff requests: 789-799.
 * Batch 2 asset registry and registration: 800-811.
 * Batch 3 admin asset requests: 812-826.
 * Batch 4 procurement setup: 827-841.
 * Batch 5 procurement fulfillment and documents: 842-851.
 * Batch 6 procurement returns: 852-862.
 * Batch 7 assignments and transfers: 863-873.
 * Batch 8 asset returns and dashboards: 874-883.
 * Batch 9 operations and exit clearance: 884-898.
 * Batch 10 incidents: 899-908.
 * Batch 11 disposals: 909-926.
 * Batch 12 lifecycle schedules and cycles: 927-939.
 * Batch 13 lifecycle renewals and documents: 940-952.
 * Batch 14 audits and notifications: 953-961.
 * Batch 15 settings and request tracking: 962-974.
 */
class AssetExamples
{
    public static function isGuidePage($endpointId)
    {
        $endpointId = (int) $endpointId;
        return $endpointId >= 789 && $endpointId <= 974;
    }

    public static function isDocumented($endpointId)
    {
        return in_array((int) $endpointId, array(789, 827, 960, 961, 962, 963, 964, 965, 966, 967, 968, 969), true);
    }

    public static function isMultiple($endpointId)
    {
        return in_array((int) $endpointId, array(796, 799, 814, 815, 816, 818, 819, 820, 821, 823, 828, 841, 842, 864, 866, 869, 872, 873, 881, 884, 886, 889, 891, 937, 938, 943, 944, 945, 971, 974), true);
    }

    public static function isHtml($endpointId)
    {
        return in_array((int) $endpointId, array(831, 832), true);
    }

    public static function isDownload($endpointId)
    {
        return in_array((int) $endpointId, array(830, 908, 926, 952), true);
    }

    public static function htmlNotice($endpointId = 0)
    {
        $endpointId = (int) $endpointId;
        if ($endpointId === 832) {
            return 'This route returns text/html; charset=UTF-8 for a Purchase Return Note. The path id is the return id. A missing note is HTTP 404 plain text: Purchase Return Note not found.';
        }
        return 'This route returns text/html; charset=UTF-8 for a purchase order. The path id is the purchase order id. A missing order is HTTP 404 plain text: Purchase order not found.';
    }

    public static function downloadNotice($endpointId = 0)
    {
        $endpointId = (int) $endpointId;
        if ($endpointId === 908) {
            $subject = 'the stored incident document';
        } elseif ($endpointId === 926) {
            $subject = 'the stored disposal document';
        } elseif ($endpointId === 952) {
            $subject = 'the stored lifecycle document';
        } else {
            $subject = 'the stored procurement document';
        }

        return "File response — successful calls return " . $subject . ".\n\n"
            . "Status: 200\n"
            . "Content-Type: application/octet-stream\n"
            . "Content-Disposition: attachment; filename=\"<stored file name>\"\n\n"
            . "Binary file body — no JSON response body.";
    }

    public static function isUnverified($endpointId)
    {
        return in_array((int) $endpointId, array(896, 897), true);
    }

    public static function failureJson($endpointId)
    {
        $messages = array(
            896 => 'Exit Clearance now requires each asset to be submitted individually. Refresh the page and use Submit Asset on each item.',
            897 => 'Exit Clearance now requires Admin to mark each submitted asset Received before closing the request. Refresh the page.',
        );
        $endpointId = (int) $endpointId;
        if (!isset($messages[$endpointId])) {
            return '';
        }
        $json = json_encode(array(
            'success' => false,
            'message' => $messages[$endpointId],
            'data' => null,
            'errors' => array(),
            'meta' => array(
                'csrf_name' => 'csrf_test_name',
                'csrf_hash' => 'simulator-csrf-hash',
            ),
        ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $json === false ? '' : $json;
    }

    public static function usesSimulator($endpointId)
    {
        return self::isGuidePage($endpointId)
            && !self::isDocumented($endpointId)
            && !self::isHtml($endpointId)
            && !self::isDownload($endpointId)
            && !self::isUnverified($endpointId);
    }

    public static function responseStatus($endpointId)
    {
        return in_array((int) $endpointId, array(795, 796, 807, 808, 809, 864, 866, 871, 878, 879, 885, 901, 902, 907, 911, 912, 925, 933, 944, 951, 956), true) ? 201 : 200;
    }

    public static function requestJson($endpointId)
    {
        if (!self::isGuidePage($endpointId)) {
            return '';
        }
        $body = self::requestBody((int) $endpointId);
        if ($body === null) {
            return '';
        }
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        if ($body === array()) {
            return '{}';
        }
        $json = json_encode($body, $flags);
        return $json === false ? '{}' : $json;
    }

    public static function exampleJson($endpointId)
    {
        $endpointId = (int) $endpointId;
        if (!self::isGuidePage($endpointId)) {
            return '';
        }
        $samples = self::samples();
        if (!isset($samples[$endpointId])) {
            return '';
        }
        $json = json_encode($samples[$endpointId], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $json === false ? '' : $json;
    }

    private static function requestBody($endpointId)
    {
        if (in_array($endpointId, array(795, 796), true)) {
            return array(
                'asset_type' => 'physical',
                'asset_category' => 'Laptop / Notebook',
                'asset_name' => 'Dell Latitude 5450',
                'asset_details' => '14-inch laptop with 16 GB memory.',
                'quantity' => 1,
                'priority' => 'normal',
                'required_by' => '2026-10-15',
                'usage_location' => 'Pune Office',
                'business_justification' => 'Replacement laptop for daily field work.',
                'request_for' => 'myself',
            );
        }
        if ($endpointId === 798) {
            return array();
        }
        if ($endpointId === 799) {
            return array(
                'decision' => 'approve',
                'notes' => 'Forward to Asset Management.',
            );
        }
        if ($endpointId === 801) {
            return array(
                'profile' => array(
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'category' => 'Laptop / Notebook',
                    'asset_type' => 'Laptop / Notebook',
                    'brand' => 'Lenovo',
                    'branch' => 'Pune Office',
                    'location' => 'Pune Office, Tower B',
                    'serial_or_license' => 'SN-2026-1002',
                    'notes' => 'Updated after registration.',
                ),
                'coverage' => array(
                    'warranty' => array(
                        'provider' => 'Lenovo Care',
                        'start' => '2026-10-01',
                        'end' => '2029-09-30',
                        'status' => 'In warranty',
                    ),
                    'maintenance' => array(
                        'required' => 1,
                        'frequency' => 'quarterly',
                        'reminder_days' => 7,
                    ),
                ),
            );
        }
        if ($endpointId === 806) {
            return array('identity' => 'AST-1002');
        }
        if ($endpointId === 807) {
            return array(
                'identity' => 'AST-1002',
                'procurement_id' => 18,
                'erp_request_id' => 12,
                'erp_request_no' => 'AR-2026-0012',
                'intended_user_id' => 2001,
                'intended_user_code' => 'EMP-2001',
                'intended_user_name' => 'Neha Kapoor',
                'branch_name' => 'Pune Office',
                'notes' => 'Register the tagged laptop from procurement case 18.',
            );
        }
        if ($endpointId === 808) {
            return array(
                'asset_name' => 'Lenovo ThinkPad E14',
                'category' => 'Laptop / Notebook',
                'asset_type' => 'Laptop / Notebook',
                'tag_id' => 'EF-AST-1002',
                'serial_number' => 'SN-2026-1002',
                'brand' => 'Lenovo',
                'manufacturer' => 'Lenovo',
                'model' => 'ThinkPad E14',
                'branch' => 'Pune Office',
                'location' => 'Pune Office, Tower B',
                'notes' => 'Manual registration for an untagged laptop.',
            );
        }
        if ($endpointId === 809) {
            return array(
                'asset_name' => 'Design Suite',
                'category' => 'Software License',
                'asset_type' => 'Software License',
                'plan_edition' => 'Business',
                'license_reference' => 'LIC-2026-1002',
                'renewal_date' => '2027-10-01',
                'number_of_seats' => 5,
                'provider_vendor' => 'Northwind Software',
                'billing_frequency' => 'yearly',
                'currency' => 'INR',
            );
        }
        if ($endpointId === 814) {
            return array(
                'action' => 'approve',
                'comment' => 'Approved for assignment from the registry.',
            );
        }
        if (in_array($endpointId, array(815, 816, 818, 819, 822, 823, 826), true)) {
            return array();
        }
        if ($endpointId === 817) {
            return array(
                'product_name' => 'Design Suite',
                'digital_category' => 'Software License',
                'plan_edition' => 'Business',
                'seats' => 5,
                'billing_frequency' => 'Annual',
                'duration' => '1 Year',
                'estimated_amount' => 48000,
                'currency' => 'INR',
                'business_purpose' => 'Design licenses for the Pune team.',
                'vendor' => 'Northwind Software',
            );
        }
        if ($endpointId === 820) {
            return array(
                'comment' => 'Finance approval confirmed for AR-2026-0024.',
            );
        }
        if ($endpointId === 821) {
            return array(
                'product_name' => 'Design Suite',
                'plan' => 'Business',
                'provider' => 'Northwind Software',
                'subscription_reference' => 'LIC-2026-0024',
                'invoice_number' => 'INV-2026-0024',
                'actual_amount' => 48000,
                'currency' => 'INR',
                'payment_date' => '2026-10-01',
                'seats' => 5,
            );
        }
        if ($endpointId === 824) {
            return array('identity' => 'AST-1002');
        }
        if ($endpointId === 825) {
            return array(
                'asset_id' => 'AST-1002',
                'assignment_scope' => 'employee',
            );
        }
        if ($endpointId === 829) {
            return array(
                'asset_type' => 'physical',
                'product_name' => 'Laptop',
                'category' => 'Computer & Laptop',
                'specifications' => '14-inch laptop, 16 GB memory.',
                'quantity' => 1,
                'delivery_address' => 'Pune Office, Tower B',
                'source_request_id' => 24,
                'source_request_no' => 'AR-2026-0024',
                'currency' => 'INR',
                'budget_amount' => 75000,
            );
        }
        if ($endpointId === 834) {
            return array(
                'product_name' => 'Laptop',
                'category' => 'Computer & Laptop',
                'specifications' => '14-inch laptop, 16 GB memory.',
                'quantity' => 1,
                'delivery_address' => 'Pune Office, Tower B',
                'currency' => 'INR',
                'budget_amount' => 75000,
            );
        }
        if ($endpointId === 835) {
            return array('vendor_ids' => array(8));
        }
        if ($endpointId === 836) {
            return array(
                'name' => 'Apex Business Systems',
                'email' => 'quotes@apex.example',
                'phone' => '9000000031',
                'contact_person' => 'Apex Desk',
                'address' => 'Pune',
            );
        }
        if ($endpointId === 837) {
            return array('vendor_id' => 8);
        }
        if ($endpointId === 838) {
            return array(
                'response_deadline' => '2026-10-20',
                'rfq_terms' => 'Quote delivery and warranty separately.',
            );
        }
        if ($endpointId === 839) {
            return array(
                'vendor_id' => 8,
                'vendor_quotation_ref' => 'QT-2026-0031',
                'quantity_quoted' => 1,
                'unit_price' => 72000,
                'total_amount' => 72000,
                'currency' => 'INR',
                'payment_terms' => '100% after delivery',
                'valid_until' => '2026-11-15',
            );
        }
        if ($endpointId === 840) {
            return array('quotation_id' => 52);
        }
        if ($endpointId === 841) {
            return array(
                'purpose' => 'quote_approval',
                'note' => 'Send the selected Apex quotation for AR-2026-0024.',
            );
        }
        if (in_array($endpointId, array(842, 843, 844, 846), true)) {
            return array();
        }
        if ($endpointId === 845) {
            return array(
                'payment_terms' => '100% after delivery',
                'billing_entity' => 'E-Factor',
                'delivery_address' => 'Pune Office, Tower B',
                'return_terms' => 'Return accepted under the purchase order terms.',
                'replacement_terms' => 'Vendor replaces defective units.',
                'company_bank_name' => 'Guide Bank',
                'company_account_masked' => 'XXXX0031',
                'payment_instructions' => 'Pay the invoice after delivery of QT-2026-0031.',
            );
        }
        if ($endpointId === 847) {
            return array(
                'amount' => 72000,
                'payment_date' => '2026-10-12',
                'payment_reference' => 'TXN-2026-0031',
                'payment_type' => 'final',
                'payment_method' => 'bank transfer',
                'notes' => 'Final payment for QT-2026-0031.',
            );
        }
        if ($endpointId === 848) {
            return array(
                'received_qty' => 1,
                'accepted_qty' => 1,
                'rejected_qty' => 0,
                'delivery_date' => '2026-10-18',
                'delivery_challan_no' => 'DC-2026-0031',
                'invoice_no' => 'INV-2026-0031',
                'invoice_amount' => 72000,
                'received_by' => 'Neha Kapoor',
                'condition_notes' => 'Laptop received in sealed packing.',
                'replacement_terms' => 'Vendor replaces defective units.',
            );
        }
        if ($endpointId === 849) {
            return array(
                'start_date' => '2026-10-01',
                'renewal_date' => '2027-09-30',
                'billing_cycle' => 'Annual',
                'payment_amount' => 72000,
                'subscription_ref' => 'LIC-2026-0031',
                'admin_email' => 'assets@example.com',
                'plan_name' => 'Design Suite',
                'seat_count' => 5,
                'auto_renew' => 'yes',
            );
        }
        if ($endpointId === 850) {
            return array(
                'doc_type' => 'invoice',
                'entity_type' => 'purchase_order',
                'entity_id' => 44,
                'po_id' => 44,
            );
        }
        if ($endpointId === 851) {
            return array(
                'record_type' => 'coverage',
                'warranty_type' => 'OEM',
                'provider' => 'Apex Business Systems',
                'start_date' => '2026-10-18',
                'end_date' => '2029-10-17',
                'coverage' => 'Parts and labour for the laptop.',
                'po_id' => 44,
                'notes' => 'Warranty from quotation QT-2026-0031.',
            );
        }
        if (in_array($endpointId, array(854, 856, 857, 858, 862), true)) {
            return array();
        }
        if ($endpointId === 852) {
            return array(
                'grn_id' => 61,
                'reason_code' => 'damaged',
                'reason' => 'Laptop arrived with a cracked panel.',
                'quantity' => 1,
                'resolution' => 'replacement',
                'replacement_due_date' => '2026-11-05',
                'condition_status' => 'damaged',
                'serial_numbers' => 'SN-2026-1002',
                'prn_date' => '2026-10-20',
            );
        }
        if ($endpointId === 853) {
            return array(
                'status' => 'vendor_rejected',
                'vendor_status' => 'rejected',
                'resolution_notes' => 'Vendor rejected the return for AR-2026-0024.',
            );
        }
        if ($endpointId === 855) {
            return array(
                'dispatch_date' => '2026-10-22',
                'dispatch_reference' => 'DC-RET-2026-0007',
                'dispatch_method' => 'courier',
                'notes' => 'Laptop handed to Apex Business Systems.',
            );
        }
        if ($endpointId === 859) {
            return array(
                'resolution_notes' => 'PRN 7 closed after vendor rejection.',
            );
        }
        if ($endpointId === 860) {
            return array(
                'received_qty' => 1,
                'accepted_qty' => 1,
                'rejected_qty' => 0,
                'delivery_date' => '2026-11-02',
                'delivery_challan_no' => 'DC-RPL-2026-0007',
                'received_by' => 'Neha Kapoor',
                'condition_notes' => 'Replacement laptop accepted.',
            );
        }
        if ($endpointId === 861) {
            return array(
                'reason' => 'Procurement cancelled after the vendor rejected PRN 7.',
            );
        }
        if ($endpointId === 864) {
            return array(
                'asset_id' => 'AST-1002',
                'assignment_scope' => 'employee',
                'employee_user_id' => 2001,
                'department_name' => 'Sales',
                'notes' => 'Assign the laptop to Neha Kapoor.',
            );
        }
        if ($endpointId === 866) {
            return array(
                'transfer_mode' => 'direct',
                'asset_id' => 'AST-1002',
                'from_assignment_id' => 41,
                'to_employee_user_id' => 2002,
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_nature' => 'physical',
                'reason' => 'Move the laptop to the Sales desk.',
            );
        }
        if ($endpointId === 871) {
            return array(
                'asset_id' => 'AST-1002',
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_nature' => 'physical',
                'reason' => 'Move the laptop within Sales.',
                'priority' => 'normal',
                'from_assignment_id' => 41,
                'to_employee_user_id' => 2002,
                'details' => array(
                    'from_assignment_id' => 41,
                    'to_employee_user_id' => 2002,
                ),
            );
        }
        if ($endpointId === 872) {
            return array(
                'decision' => 'approve',
                'notes' => 'Forward the laptop transfer to Admin.',
            );
        }
        if ($endpointId === 873) {
            return array(
                'decision' => 'transfer',
                'notes' => 'Approve custody move for AST-1002.',
            );
        }
        if ($endpointId === 878) {
            return array(
                'asset_id' => 'AST-1002',
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_nature' => 'physical',
                'reason' => 'Laptop is no longer needed on the Sales desk.',
                'priority' => 'normal',
                'from_assignment_id' => 41,
                'return_condition' => 'good',
                'details' => array(
                    'from_assignment_id' => 41,
                    'return_condition' => 'good',
                ),
            );
        }
        if ($endpointId === 879) {
            return array(
                'asset_id' => 'AST-1002',
                'reason' => 'Recover the laptop from the current holder.',
                'employee_user_id' => 2001,
                'from_assignment_id' => 41,
                'return_condition' => 'good',
            );
        }
        if ($endpointId === 880) {
            return array(
                'notes' => 'Handed the laptop to the asset desk.',
            );
        }
        if ($endpointId === 881) {
            return array(
                'decision' => 'receive',
                'notes' => 'Laptop received in good condition.',
            );
        }
        if (in_array($endpointId, array(891, 896, 897), true)) {
            return array();
        }
        if ($endpointId === 885) {
            return array(
                'type' => 'maintenance',
                'asset_id' => 'AST-1002',
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_nature' => 'physical',
                'reason' => 'Laptop keyboard is failing on the Sales desk.',
                'priority' => 'normal',
            );
        }
        if ($endpointId === 886) {
            return array(
                'action' => 'forward_to_admin',
            );
        }
        if ($endpointId === 887) {
            return array();
        }
        if ($endpointId === 893) {
            return array(
                'note' => 'Ready to hand in AST-1002.',
            );
        }
        if ($endpointId === 894) {
            return array(
                'condition_note' => 'Laptop received in good condition.',
            );
        }
        if ($endpointId === 895) {
            return array(
                'note' => 'All assigned assets for employee 2001 are received.',
            );
        }
        if ($endpointId === 898) {
            return array(
                'reason' => 'Clearance opened for the wrong employee.',
            );
        }
        if (in_array($endpointId, array(901, 904), true)) {
            return array(
                'incident_type' => 'damage',
                'asset_id' => 'AST-1002',
                'severity' => 'medium',
                'description' => 'Laptop screen damaged',
                'asset_usability' => 'partially_usable',
            );
        }
        if (in_array($endpointId, array(902, 905), true)) {
            return array(
                'incident_type' => 'damage',
                'asset_id' => 'AST-1002',
                'severity' => 'medium',
                'incident_at' => '2026-10-01 09:30:00',
                'description' => 'Laptop screen damaged',
                'asset_usability' => 'partially_usable',
                'incident_location' => 'Pune Office',
            );
        }
        if ($endpointId === 906) {
            return array(
                'action' => 'start_review',
            );
        }
        if ($endpointId === 907) {
            return array(
                'doc_type' => 'evidence',
                'notes' => 'Photo of the damaged laptop screen.',
            );
        }
        if (in_array($endpointId, array(911, 914), true)) {
            return array(
                'asset_id' => 'AST-1002',
                'asset_condition' => 'beyond_repair',
                'disposal_method' => 'write_off',
                'disposal_reason' => 'Asset beyond economical repair',
            );
        }
        if (in_array($endpointId, array(912, 915), true)) {
            return array(
                'asset_id' => 'AST-1002',
                'asset_condition' => 'beyond_repair',
                'disposal_method' => 'write_off',
                'disposal_reason' => 'Asset beyond economical repair',
                'estimated_value' => 0,
            );
        }
        if (in_array($endpointId, array(916, 917), true)) {
            return array(
                'remarks' => 'Condition and reason checked for AST-1002.',
            );
        }
        if (in_array($endpointId, array(918, 919), true)) {
            return array(
                'reason' => 'Disposal is not required for this laptop.',
            );
        }
        if ($endpointId === 920) {
            return array(
                'final_disposal_method' => 'write_off',
                'disposal_date' => '2026-10-01',
                'reference_number' => 'DSP-REF-0014',
                'final_remarks' => 'Asset beyond economical repair',
                'physical_custody_confirmed' => 'yes',
                'book_value' => 0,
            );
        }
        if ($endpointId === 921) {
            return array(
                'notes' => 'Send the write-off evidence to Finance.',
            );
        }
        if ($endpointId === 922) {
            return array();
        }
        if ($endpointId === 923) {
            return array(
                'note' => 'Finance handoff confirmed in Asset Management.',
            );
        }
        if ($endpointId === 924) {
            return array(
                'remarks' => 'Write-off completed for AST-1002.',
            );
        }
        if ($endpointId === 925) {
            return array(
                'doc_type' => 'other',
                'notes' => 'Write-off evidence for AST-1002.',
            );
        }
        if ($endpointId === 933) {
            return array(
                'asset_id' => 'AST-1002',
                'frequency' => 'annual',
                'maintenance_type' => 'preventive',
                'next_scheduled' => '2027-10-01',
                'provider' => 'Apex Business Systems',
                'notes' => 'Annual maintenance',
                'checklist' => array('Inspect the screen'),
            );
        }
        if ($endpointId === 934) {
            return array(
                'completed_on' => '2026-10-01',
                'work_performed' => 'Annual maintenance completed.',
                'provider' => 'Apex Business Systems',
            );
        }
        if (in_array($endpointId, array(935, 937), true)) {
            return array();
        }
        if ($endpointId === 938) {
            return array(
                'action' => 'start',
                'service_type' => 'paid',
                'provider' => 'Apex Business Systems',
            );
        }
        if ($endpointId === 939) {
            return array(
                'doc_kind' => 'payment_receipt',
            );
        }
        if (in_array($endpointId, array(943, 946), true)) {
            return array();
        }
        if ($endpointId === 944) {
            return array(
                'asset_id' => 'AST-1002',
                'request_kind' => 'renewal',
                'provider' => 'Apex Business Systems',
                'product_plan' => 'Design Suite',
                'reason' => 'Annual subscription renewal.',
            );
        }
        if ($endpointId === 945) {
            return array(
                'action' => 'admin_approve',
                'notes' => 'Approved for renewal.',
            );
        }
        if ($endpointId === 949) {
            return array(
                'warranty' => array(
                    'provider' => 'Apex Business Systems',
                    'start' => '2026-10-01',
                    'end' => '2027-10-01',
                    'status' => 'Active',
                ),
                'maintenance' => array(
                    'frequency' => 'annual',
                    'provider' => 'Apex Business Systems',
                    'next_scheduled' => '2027-10-01',
                ),
            );
        }
        if ($endpointId === 951) {
            return array(
                'doc_type' => 'receipt',
                'notes' => 'Renewal receipt for AST-1002.',
            );
        }
        if ($endpointId === 956) {
            return array(
                'audit_title' => 'Q4 physical verification',
                'audit_scope' => 'full_inventory',
                'scheduled_date' => '2026-10-15',
                'auditor_name' => 'Neha Kapoor',
                'objective' => 'Confirm registered physical assets.',
                'asset_nature_scope' => 'physical',
                'priority' => 'normal',
            );
        }
        if ($endpointId === 957) {
            return array(
                'action' => 'start',
            );
        }
        if ($endpointId === 958) {
            return array(
                'verification_status' => 'verified',
                'observed_assignee' => 'Employee 2002',
                'observed_location' => 'Pune Office',
                'observed_condition' => 'Good / as expected',
            );
        }
        if ($endpointId === 960) {
            return array(
                'key' => 'event:61',
            );
        }
        if ($endpointId === 961) {
            return array();
        }
        if ($endpointId === 963) {
            return array(
                'in_app_enabled' => true,
                'show_badge' => true,
                'desktop_enabled' => false,
                'priority_only' => false,
                'notify_own_actions' => false,
                'refresh_interval_seconds' => 60,
                'quiet_hours_enabled' => false,
                'quiet_from' => '20:00',
                'quiet_to' => '08:00',
                'timezone' => 'Asia/Kolkata',
                'categories' => array(
                    'requests' => true,
                    'custody' => true,
                    'service' => true,
                    'incidents' => true,
                    'disposal' => true,
                    'finance' => true,
                    'audits' => true,
                    'system' => true,
                ),
            );
        }
        if ($endpointId === 965) {
            return array(
                'from_name' => 'Asset Management',
                'from_email' => 'assets@example.com',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_crypto' => 'tls',
                'smtp_user' => 'assets@example.com',
                'smtp_pass' => 'simulator-smtp-pass',
                'public_base_url' => 'https://assets.example.com',
            );
        }
        if ($endpointId === 966) {
            return array(
                'test_email_to' => 'neha.kapoor@example.com',
                'from_email' => 'assets@example.com',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_crypto' => 'tls',
                'smtp_user' => 'assets@example.com',
            );
        }
        if ($endpointId === 968) {
            return array(
                'company_name' => 'Apex Business Systems',
            );
        }
        if ($endpointId === 971) {
            return array();
        }
        if ($endpointId === 974) {
            return array(
                'product_name' => 'Design Suite',
                'digital_category' => 'Software',
                'plan_edition' => 'Annual',
                'seats' => 1,
                'emails' => 'assets@example.com',
                'business_purpose' => 'Team design subscription for AST-1002.',
                'finance_purpose' => 'new',
                'estimated_amount' => 72000,
                'currency' => 'INR',
            );
        }
        return null;
    }

    private static function samples()
    {
        $meta = array(
            'csrf_name' => 'csrf_test_name',
            'csrf_hash' => 'simulator-csrf-hash',
        );
        $row = array(
            'id' => 12,
            'request_no' => 'AR-2026-0012',
            'asset_type' => 'physical',
            'asset_category' => 'Laptop / Notebook',
            'asset_name' => 'Dell Latitude 5450',
            'quantity' => 1,
            'priority' => 'normal',
            'request_for' => 'myself',
            'approval_status' => 'pending_lead',
            'request_status' => 'submitted',
            'requested_by_user_id' => 2001,
        );
        $draft = $row;
        $draft['request_status'] = 'draft';
        $draft['approval_status'] = 'draft';

        return array(
            790 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'options' => array(
                        'department_id' => 11,
                        'department_name' => 'Information Technology',
                        'branch_name' => 'Pune Office',
                        'role' => 'viewer',
                        'role_label' => 'Staff',
                        'request_for_options' => array('myself'),
                        'physical_categories' => array('Laptop / Notebook', 'Other'),
                        'digital_categories' => array('Software License', 'Other'),
                        'digital_durations' => array('Permanent', '30 Days', '90 Days', '6 Months', '1 Year', 'Project Duration', 'Custom'),
                    ),
                    'requester' => array(
                        'id' => 2001,
                        'name' => 'Neha Kapoor',
                        'email' => 'neha.kapoor@example.com',
                        'employee_code' => 'EMP-2001',
                        'department_id' => 11,
                        'department' => 'Information Technology',
                        'branch' => 'Pune Office',
                        'role' => 'viewer',
                        'role_label' => 'Staff',
                        'is_team_lead' => false,
                        'is_department_head' => false,
                    ),
                ),
                'meta' => $meta,
            ),
            791 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'rows' => array($row),
                    'summary' => array('pending_lead' => 1, 'total' => 1),
                ),
                'meta' => $meta,
            ),
            792 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'rows' => array($row),
                    'summary' => array(
                        'total' => 1,
                        'pending_lead' => 1,
                        'forwarded' => 0,
                        'rejected' => 0,
                        'in_progress' => 0,
                        'completed' => 0,
                    ),
                    'pagination' => array('page' => 1, 'pages' => 1, 'total' => 1, 'limit' => 25),
                ),
                'meta' => $meta,
            ),
            793 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array_merge($row, array('can_lead_review' => true)),
                'meta' => $meta,
            ),
            794 => array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'rows' => array($row),
                    'summary' => array('total' => 1),
                ),
                'meta' => $meta,
            ),
            795 => array(
                'success' => true,
                'message' => 'Draft saved in ERP requests.',
                'data' => $draft,
                'meta' => $meta,
            ),
            796 => array(
                'success' => true,
                'message' => 'Asset request submitted for Team Lead review.',
                'data' => $row,
                'meta' => $meta,
            ),
            797 => array(
                'success' => true,
                'message' => 'OK',
                'data' => $row,
                'meta' => $meta,
            ),
            798 => array(
                'success' => true,
                'message' => 'Asset request cancelled.',
                'data' => array_merge($row, array(
                    'request_status' => 'cancelled',
                    'approval_status' => 'cancelled',
                )),
                'meta' => $meta,
            ),
            799 => array(
                'success' => true,
                'message' => 'Request approved and forwarded to Admin.',
                'data' => array_merge($row, array(
                    'approval_status' => 'pending',
                    'can_lead_review' => false,
                )),
                'meta' => $meta,
            ),
        ) + self::registrySamples($meta) + self::adminRequestSamples($meta) + self::procurementSamples($meta);
    }

    private static function registrySamples(array $meta)
    {
        $asset = array(
            'registration_id' => 42,
            'registration_no' => 'REG-202610-0012',
            'asset_id' => 'AST-1002',
            'asset_code' => 'AST-1002',
            'tag_id' => 'EF-AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'nature' => 'physical',
            'category' => 'Laptop / Notebook',
            'type' => 'Laptop / Notebook',
            'serial_number' => 'SN-2026-1002',
            'brand' => 'Lenovo',
            'branch' => 'Pune Office',
            'location' => 'Pune Office, Tower B',
            'assignment_status' => 'unassigned',
            'availability' => 'available',
            'lifecycle_status' => 'available',
            'source' => 'ams_procurement',
            'erp_request_id' => 12,
            'erp_request_no' => 'AR-2026-0012',
        );
        $list = array(
            'rows' => array($asset),
            'summary' => array(
                'total' => 1,
                'physical' => 1,
                'digital' => 0,
                'available' => 1,
                'assigned' => 0,
                'needs_maintenance' => 0,
            ),
            'message' => 'Registered AMS assets loaded.',
        );
        $detail = array_merge($asset, array(
            'notes' => 'Register the tagged laptop from procurement case 18.',
            'warranty' => array(
                'provider' => 'Lenovo Care',
                'start' => '2026-10-01',
                'end' => '2029-09-30',
                'status' => 'In warranty',
            ),
            'maintenance' => array(
                'required' => 1,
                'frequency' => 'quarterly',
                'reminder_days' => 7,
            ),
            'employee_assignment' => array(
                'assigned' => false,
                'status' => 'not_assigned',
            ),
        ));
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $digital = array(
            'registration_id' => 43,
            'registration_no' => 'REG-202610-0013',
            'asset_id' => 'DIG-202610-0008',
            'asset_code' => 'DIG-202610-0008',
            'asset_name' => 'Design Suite',
            'nature' => 'digital',
            'category' => 'Software License',
            'type' => 'Software License',
            'serial_number' => 'LIC-2026-1002',
            'availability' => 'available',
            'lifecycle_status' => 'available',
            'total_seats' => 5,
            'assigned_seats' => 0,
            'available_seats' => 5,
        );

        return array(
            800 => $wrap('OK', $list, $meta),
            801 => $wrap('Asset details updated.', $detail, $meta),
            802 => $wrap('OK', $detail, $meta),
            803 => $wrap('OK', array(
                'rows' => array(array(
                    'procurement_id' => 18,
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'asset_type' => 'physical',
                    'category' => 'Laptop / Notebook',
                    'remaining_quantity' => 1,
                    'eligible' => true,
                    'request_id' => 12,
                    'request_no' => 'AR-2026-0012',
                )),
                'total' => 1,
            ), $meta),
            804 => $wrap('OK', array(
                'procurement_id' => 18,
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_type' => 'physical',
                'category' => 'Laptop / Notebook',
                'serial_number' => 'SN-2026-1002',
                'remaining_quantity' => 1,
                'eligible' => true,
                'request_id' => 12,
                'request_no' => 'AR-2026-0012',
            ), $meta),
            805 => $wrap('OK', array(
                'found' => true,
                'already_registered' => false,
                'registration' => null,
                'source' => array(
                    'asset_id' => 'AST-1002',
                    'tag_id' => 'EF-AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'serial_number' => 'SN-2026-1002',
                    'category' => 'Laptop / Notebook',
                ),
                'company_ownership' => array(
                    'assigned' => false,
                    'assigned_to' => '',
                    'note' => 'Company / organization ownership is not employee assignment.',
                ),
                'employee_assignment' => array(
                    'assigned' => false,
                    'status' => 'not_assigned',
                    'message' => 'NOT ASSIGNED',
                ),
            ), $meta),
            806 => $wrap('OK', array(
                'found' => true,
                'already_registered' => false,
                'registration' => null,
                'source' => array(
                    'asset_id' => 'AST-1002',
                    'tag_id' => 'EF-AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'serial_number' => 'SN-2026-1002',
                ),
            ), $meta),
            807 => $wrap('Physical asset registered in AMS.', $detail, $meta),
            808 => $wrap('Untagged physical asset registered with AMS ID.', array_merge($detail, array(
                'asset_id' => 'EF-AST-1002',
                'asset_code' => 'EF-AST-1002',
                'tag_id' => 'EF-AST-1002',
                'source' => 'ams_manual_physical',
            )), $meta),
            809 => $wrap('Digital asset registered in AMS.', $digital, $meta),
            810 => $wrap('OK', $list, $meta),
            811 => $wrap('OK', $detail, $meta),
        );
    }

    private static function adminRequestSamples(array $meta)
    {
        $request = array(
            'id' => 24,
            'request_no' => 'AR-2026-0024',
            'asset_type' => 'physical',
            'asset_name' => 'Laptop',
            'asset_category' => 'Laptop / Notebook',
            'quantity' => 1,
            'approval_status' => 'approved',
            'request_status' => 'processing',
            'fulfillment_status' => 'available',
            'requested_by_user_id' => 2001,
            'requester_name' => 'Neha Kapoor',
        );
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $list = array(
            'rows' => array($request),
            'pagination' => array('page' => 1, 'limit' => 25, 'total' => 1, 'pages' => 1),
            'summary' => array('total' => 1, 'pending' => 0, 'approved' => 1),
        );

        return array(
            812 => $wrap('OK', $list, $meta),
            813 => $wrap('OK', $request, $meta),
            814 => $wrap('Approved. Matching registered assets are available — assign now.', $request, $meta),
            815 => $wrap('Unassigned matching AMS digital/physical assets are available.', array_merge($request, array(
                'availability' => array('has_availability' => true, 'has_transferable' => false),
            )), $meta),
            816 => $wrap('Procurement case PRC-2026-0024 created. Continue in Procurement workspace.', array_merge($request, array(
                'fulfillment_status' => 'procuring',
                'procurement' => array('procurement_no' => 'PRC-2026-0024', 'id' => 18),
            )), $meta),
            817 => $wrap('Digital purchase plan saved.', array_merge($request, array(
                'asset_type' => 'digital',
                'asset_name' => 'Design Suite',
                'fulfillment_status' => 'preparing_purchase_plan',
            )), $meta),
            818 => $wrap('Finance request FIN-2026-0024 created and sent to Finance.', array_merge($request, array(
                'asset_type' => 'digital',
                'digital_finance_request_no' => 'FIN-2026-0024',
                'digital_finance_local' => false,
            )), $meta),
            819 => $wrap('Finance approved. Complete purchase, then send payment details to Finance.', array_merge($request, array(
                'asset_type' => 'digital',
                'fulfillment_status' => 'finance_approved',
            )), $meta),
            820 => $wrap('Finance approval confirmed. Complete purchase and record payment.', array_merge($request, array(
                'asset_type' => 'digital',
                'fulfillment_status' => 'finance_approved',
            )), $meta),
            821 => $wrap('Payment recorded. Attach payment slip, then send payment details to Finance before registration.', array_merge($request, array(
                'asset_type' => 'digital',
                'fulfillment_status' => 'payment_recorded',
            )), $meta),
            822 => $wrap('Payment slip attached.', array_merge($request, array(
                'asset_type' => 'digital',
                'fulfillment_status' => 'payment_recorded',
            )), $meta),
            823 => $wrap('Payment details sent to Finance. Register the digital asset, then assign.', array_merge($request, array(
                'asset_type' => 'digital',
                'fulfillment_status' => 'payment_recorded',
            )), $meta),
            824 => $wrap('Asset identified and linked to this request.', array_merge($request, array(
                'fulfillment_status' => 'awaiting_registration',
                'identified_asset' => array(
                    'asset_id' => 'AST-1002',
                    'tag_id' => 'EF-AST-1002',
                    'asset_name' => 'Laptop',
                    'serial_number' => 'SN-2026-1002',
                ),
            )), $meta),
            825 => $wrap('Asset assigned and request fulfilled.', array_merge($request, array(
                'request_status' => 'completed',
                'fulfillment_status' => 'fulfilled',
            )), $meta),
            826 => $wrap('Asset receipt confirmed. Register the asset, then assign.', array_merge($request, array(
                'fulfillment_status' => 'received',
            )), $meta),
        );
    }

    private static function procurementSamples(array $meta)
    {
        $case = array(
            'id' => 31,
            'procurement_no' => 'PRC-202610-0031',
            'asset_type' => 'physical',
            'product_name' => 'Laptop',
            'category' => 'Computer & Laptop',
            'quantity' => 1,
            'currency' => 'INR',
            'budget_amount' => 75000,
            'status' => 'draft',
            'stage' => 'requirement',
            'source_request_id' => 24,
            'source_request_no' => 'AR-2026-0024',
        );
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $list = array(
            'items' => array($case),
            'summary' => array('total' => 1),
            'flow' => 'purchase',
        );

        return array(
            828 => $wrap('OK', $list, $meta),
            829 => $wrap('Procurement case created.', $case, $meta),
            833 => $wrap('OK', $case, $meta),
            834 => $wrap('Requirement updated.', $case, $meta),
            835 => $wrap('Vendors added to procurement.', array_merge($case, array('status' => 'vendors_added')), $meta),
            836 => $wrap('Vendor added to this procurement only.', array_merge($case, array(
                'status' => 'vendors_added',
                'vendor_name' => 'Apex Business Systems',
            )), $meta),
            837 => $wrap('Vendor removed.', $case, $meta),
            838 => $wrap('RFQ sent to selected vendors.', array_merge($case, array(
                'status' => 'rfq_open',
                'rfq_no' => 'RFQ-202610-0031',
                'rfq_send_result' => array('sent' => 1, 'errors' => array()),
            )), $meta),
            839 => $wrap('Vendor quotation recorded.', array_merge($case, array(
                'status' => 'quotation_review',
                'quotation_no' => 'QT-202610-0031',
                'vendor_quotation_ref' => 'QT-2026-0031',
            )), $meta),
            840 => $wrap('Quotation selected.', array_merge($case, array(
                'status' => 'quote_selected',
                'selected_quotation_id' => 52,
            )), $meta),
            841 => $wrap('Request sent to Finance.', array_merge($case, array(
                'status' => 'finance_pending',
                'has_finance' => true,
            )), $meta),
            842 => $wrap('Finance status refreshed.', array_merge($case, array(
                'status' => 'finance_approved',
                'finance_status' => 'approved',
                'has_finance' => true,
            )), $meta),
            843 => $wrap('Approved in Asset Management.', array_merge($case, array(
                'status' => 'finance_approved',
                'finance_status' => 'approved',
            )), $meta),
            844 => $wrap('Draft PO created.', array_merge($case, array(
                'status' => 'po_draft',
                'stage' => 'order',
                'current_po_id' => 44,
                'po_no' => 'PO-202610-0044',
                'selected_quotation_id' => 52,
                'vendor_name' => 'Apex Business Systems',
            )), $meta),
            845 => $wrap('Purchase order updated.', array_merge($case, array(
                'status' => 'po_draft',
                'stage' => 'order',
                'current_po_id' => 44,
                'po_no' => 'PO-202610-0044',
                'delivery_address' => 'Pune Office, Tower B',
            )), $meta),
            846 => $wrap('Purchase order emailed to vendor.', array_merge($case, array(
                'status' => 'po_sent',
                'stage' => 'order',
                'current_po_id' => 44,
                'po_no' => 'PO-202610-0044',
                'vendor_name' => 'Apex Business Systems',
            )), $meta),
            847 => $wrap('Payment recorded and receipt returned to Finance.', array_merge($case, array(
                'status' => 'po_accepted',
                'stage' => 'receiving',
                'current_po_id' => 44,
                'po_no' => 'PO-202610-0044',
                'payment_no' => 'PAY-202610-0031',
                'vendor_name' => 'Apex Business Systems',
            )), $meta),
            848 => $wrap('GRN created and documents tagged to the PO.', array_merge($case, array(
                'status' => 'received',
                'stage' => 'receiving',
                'current_po_id' => 44,
                'po_no' => 'PO-202610-0044',
                'grn_no' => 'GRN-202610-0061',
            )), $meta),
            849 => $wrap('Digital purchase and activation recorded.', array(
                'id' => 31,
                'procurement_no' => 'PRC-202610-0031',
                'asset_type' => 'digital',
                'product_name' => 'Design Suite',
                'source_request_no' => 'AR-2026-0024',
                'status' => 'digital_active',
                'stage' => 'activation',
                'digital_subscription_ref' => 'LIC-2026-0031',
                'currency' => 'INR',
                'total_paid' => 72000,
            ), $meta),
            850 => $wrap('Document uploaded.', array_merge($case, array(
                'status' => 'po_accepted',
                'current_po_id' => 44,
                'document_id' => 15,
                'doc_type' => 'invoice',
            )), $meta),
            851 => $wrap('Warranty / claim record saved.', array_merge($case, array(
                'status' => 'received',
                'current_po_id' => 44,
                'warranty_id' => 12,
                'provider' => 'Apex Business Systems',
            )), $meta),
            852 => $wrap('Physical Purchase Return Note created.', array_merge($case, array(
                'status' => 'return_open',
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'vendor_name' => 'Apex Business Systems',
                'source_request_no' => 'AR-2026-0024',
            )), $meta),
            853 => $wrap('Purchase return updated.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'vendor_rejected',
            )), $meta),
            854 => $wrap('PRN emailed to vendor.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'vendor_name' => 'Apex Business Systems',
                'return_status' => 'vendor_review',
            )), $meta),
            855 => $wrap('Returned goods and proof recorded.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'goods_returned',
            )), $meta),
            856 => $wrap('Refund settled and PRN closed.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'resolved',
            )), $meta),
            857 => $wrap('Refund marked completed in Asset Management.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'refund_completed',
            )), $meta),
            858 => $wrap('Refund completed and PRN closed.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'resolved',
            )), $meta),
            859 => $wrap('PRN closed.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'return_status' => 'closed',
            )), $meta),
            860 => $wrap('Replacement GRN recorded against the PRN.', array_merge($case, array(
                'return_id' => 7,
                'return_no' => 'PRN-202610-0007',
                'grn_no' => 'RGRN-202610-0007',
                'return_status' => 'resolved',
            )), $meta),
            861 => $wrap('Procurement closed.', array_merge($case, array(
                'status' => 'cancelled',
                'stage' => 'closed',
                'close_reason' => 'Procurement cancelled after the vendor rejected PRN 7.',
            )), $meta),
            862 => $wrap('Procurement completed.', array_merge($case, array(
                'status' => 'completed',
                'stage' => 'completed',
            )), $meta),
        ) + self::custodySamples($meta);
    }

    private static function custodySamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $assignment = array(
            'assignment_id' => 41,
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'assignment_scope' => 'employee',
            'employee_user_id' => 2001,
            'employee_name' => 'Neha Kapoor',
            'department_name' => 'Sales',
        );
        $ticket = array(
            'id' => 12,
            'ticket_no' => 'TR-202610-0012',
            'ticket_type' => 'transfer',
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'asset_nature' => 'physical',
            'status' => 'submitted',
            'employee_user_id' => 2001,
        );

        return array(
            863 => $wrap('OK', array(
                'employees' => array(array('id' => 2001, 'name' => 'Neha Kapoor', 'department_name' => 'Sales')),
                'departments' => array(array('id' => 18, 'name' => 'Sales')),
                'assignable_requests' => array(),
                'available_assets' => array(array('asset_id' => 'AST-1002', 'can_assign' => true)),
                'request' => null,
                'assignment_scopes' => array('employee', 'department', 'location'),
            ), $meta),
            864 => $wrap('Asset assigned (employee).', $assignment, $meta),
            865 => $wrap('OK', array(
                'review_queue' => array($ticket),
                'history' => array(),
                'summary' => array('total' => 1, 'awaiting_admin' => 1),
            ), $meta),
            866 => $wrap('Asset transferred successfully.', array(
                'ticket' => array_merge($ticket, array('status' => 'completed')),
                'transfer_mode' => 'direct',
                'asset_request_id' => 0,
                'asset_request_fulfilled' => false,
                'to_employee' => array('id' => 2002, 'name' => 'Employee 2002', 'grid_id' => 'EMP-2002'),
            ), $meta),
            867 => $wrap('OK', array(
                'rows' => array(array(
                    'id' => 24,
                    'request_no' => 'AR-2026-0024',
                    'asset_type' => 'physical',
                    'asset_name' => 'Laptop',
                    'intended_assignee' => array('user_id' => 2001, 'name' => 'Neha Kapoor'),
                )),
                'summary' => array('total' => 1, 'physical' => 1, 'digital' => 0),
            ), $meta),
            868 => $wrap('OK', array(
                'assets' => array(array('asset_id' => 'AST-1002', 'can_transfer' => true)),
                'asset' => array(
                    'asset_id' => 'AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'asset_nature' => 'physical',
                ),
                'assignments' => array($assignment),
            ), $meta),
            869 => $wrap('OK', array(
                'rows' => array($assignment),
                'can_request_transfer' => true,
                'team_member_count' => 3,
            ), $meta),
            870 => $wrap('OK', array(
                'my_requests' => array($ticket),
                'lead_queue' => array(),
                'is_team_lead' => true,
                'summary' => array('total' => 1),
            ), $meta),
            871 => $wrap('Transfer request sent to Admin.', array_merge($ticket, array('status' => 'submitted')), $meta),
            872 => $wrap('Request approved and forwarded to Admin.', array_merge($ticket, array('status' => 'submitted')), $meta),
            873 => $wrap('Transfer approved and custody updated.', array_merge($ticket, array('status' => 'completed')), $meta),
        ) + self::returnSamples($meta);
    }

    private static function returnSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $ticket = array(
            'id' => 15,
            'ticket_no' => 'RT-202610-0015',
            'ticket_type' => 'return',
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'asset_nature' => 'physical',
            'status' => 'submitted',
            'employee_user_id' => 2001,
        );

        return array(
            874 => $wrap('OK', array(
                'review_queue' => array($ticket),
                'history' => array(),
                'summary' => array('total' => 1, 'awaiting_admin' => 1, 'physical' => 1, 'digital' => 0),
            ), $meta),
            875 => $wrap('OK', array(
                'my_requests' => array($ticket),
                'is_team_lead' => false,
                'summary' => array('total' => 1, 'awaiting_admin' => 1),
            ), $meta),
            876 => $wrap('OK', array(
                'rows' => array(array(
                    'asset_id' => 'AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'assignment_id' => 41,
                    'employee_user_id' => 2001,
                )),
                'is_team_lead' => false,
                'can_request_return' => true,
            ), $meta),
            877 => $wrap('OK', array(
                'rows' => array(array(
                    'assignment_id' => 41,
                    'asset_id' => 'AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'asset_nature' => 'physical',
                    'holder_user_id' => 2001,
                    'holder_name' => 'Neha Kapoor',
                    'in_my_custody' => false,
                )),
            ), $meta),
            878 => $wrap('Return request sent to Admin.', $ticket, $meta),
            879 => $wrap('Return notice sent to the staff holder. They can submit the asset from Return Request.', array_merge($ticket, array(
                'status' => 'approved',
            )), $meta),
            880 => $wrap('Marked as submitted. Admin will release custody after receiving the asset.', array_merge($ticket, array(
                'status' => 'in_progress',
            )), $meta),
            881 => $wrap('Asset received. Custody has been released.', array_merge($ticket, array(
                'status' => 'completed',
            )), $meta),
            882 => $wrap('OK', array(
                'open_tickets' => 2,
                'kpis' => array(
                    'total_assets' => 12,
                    'assigned_assets' => 4,
                    'available_assets' => 8,
                    'attention' => 1,
                    'open_requests' => 1,
                    'active_incidents' => 0,
                ),
                'role' => 'admin',
            ), $meta),
            883 => $wrap('OK', array(
                'my_open' => 1,
                'open_tickets' => 1,
                'high_priority' => 0,
                'by_type' => array('return' => array('open' => 1)),
                'role' => 'staff',
            ), $meta),
        ) + self::opsSamples($meta);
    }

    private static function opsSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $ticket = array(
            'id' => 18,
            'ticket_no' => 'OPS-202610-0018',
            'ticket_type' => 'maintenance',
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'status' => 'submitted',
            'employee_user_id' => 2001,
        );

        return array(
            884 => $wrap('OK', array(
                'rows' => array($ticket),
                'summary' => array('total' => 1),
                'ticket_type' => 'maintenance',
                'queue' => 'active',
                'total' => 1,
            ), $meta),
            885 => $wrap('Ticket created.', $ticket, $meta),
            886 => $wrap('Repair updated.', $ticket, $meta),
            887 => $wrap('Payment receipt attached. Send it to Finance when ready.', $ticket, $meta),
            888 => $wrap('OK', array(
                'open_tickets' => 1,
                'role' => 'admin',
                'is_staff' => false,
            ), $meta),
            889 => $wrap('OK', array(
                'employees' => array(array(
                    'id' => 2001,
                    'name' => 'Neha Kapoor',
                    'department_name' => 'Sales',
                )),
            ), $meta),
            890 => $wrap('OK', array(
                'rows' => array(),
                'hrms' => array('available' => false),
            ), $meta),
            891 => $wrap('HRMS Exit Clearance sync complete.', array(
                'synced' => 0,
                'linked' => 0,
                'failed' => 0,
                'message' => 'HRMS Exit Clearance sync complete.',
            ), $meta),
            892 => $wrap('OK', array(
                'employee_user_id' => 2001,
                'assets' => array(array(
                    'assignment_id' => 41,
                    'asset_id' => 'AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                )),
                'summary' => array('total' => 1, 'physical' => 1, 'digital' => 0),
            ), $meta),
            893 => $wrap('Asset submitted. Awaiting Asset Admin receipt.', array_merge($ticket, array(
                'ticket_type' => 'exit_clearance',
                'status' => 'in_progress',
            )), $meta),
            894 => $wrap('Asset received and unassigned.', array_merge($ticket, array(
                'ticket_type' => 'exit_clearance',
                'status' => 'in_progress',
            )), $meta),
            895 => $wrap('Asset Exit Clearance closed and moved to history.', array_merge($ticket, array(
                'ticket_type' => 'exit_clearance',
                'status' => 'completed',
            )), $meta),
            898 => $wrap('Asset Exit Clearance cancelled.', array_merge($ticket, array(
                'ticket_type' => 'exit_clearance',
                'status' => 'cancelled',
            )), $meta),
        ) + self::incidentSamples($meta);
    }

    private static function incidentSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $incident = array(
            'id' => 22,
            'ticket_no' => 'INC-202610-0022',
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'incident_type' => 'damage',
            'severity' => 'medium',
            'employee_user_id' => 2001,
            'status' => 'reported',
            'reason' => 'Laptop screen damaged',
        );

        return array(
            899 => $wrap('OK', array(
                'permissions' => array('can_report' => true, 'can_manage' => true),
                'statuses' => array('draft', 'reported'),
                'physical_types' => array('damage', 'loss'),
                'severities' => array('low', 'medium', 'high', 'critical'),
            ), $meta),
            900 => $wrap('OK', array(
                'rows' => array($incident),
                'summary' => array('total' => 1, 'open' => 1, 'damage' => 1),
            ), $meta),
            901 => $wrap('Incident draft saved.', array_merge($incident, array('status' => 'draft')), $meta),
            902 => $wrap('Incident reported.', $incident, $meta),
            903 => $wrap('OK', $incident, $meta),
            904 => $wrap('Incident draft saved.', array_merge($incident, array('status' => 'draft')), $meta),
            905 => $wrap('Incident reported.', $incident, $meta),
            906 => $wrap('Incident workflow updated.', array_merge($incident, array('status' => 'under_review')), $meta),
            907 => $wrap('Incident document uploaded.', $incident, $meta),
        ) + self::disposalSamples($meta);
    }

    private static function disposalSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $case = array(
            'id' => 14,
            'ticket_no' => 'DSP-202610-0014',
            'asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'status' => 'submitted',
            'reason' => 'Asset beyond economical repair',
        );

        return array(
            909 => $wrap('OK', array(
                'physical_methods' => array('scrap', 'sell', 'donate', 'return_to_vendor', 'recycle', 'write_off'),
                'digital_methods' => array('cancel_subscription', 'revoke_licence', 'disable_account', 'permanently_discontinue'),
                'conditions' => array('good', 'fair', 'poor', 'damaged', 'obsolete', 'beyond_repair', 'not_applicable'),
                'amount_types' => array('none', 'sale', 'scrap', 'refund', 'expense'),
            ), $meta),
            910 => $wrap('OK', array(
                'rows' => array($case),
                'summary' => array('total' => 1, 'submitted' => 1),
            ), $meta),
            911 => $wrap('Disposal draft saved.', array_merge($case, array('status' => 'draft')), $meta),
            912 => $wrap('Disposal request submitted.', $case, $meta),
            913 => $wrap('OK', $case, $meta),
            914 => $wrap('Disposal draft saved.', array_merge($case, array('status' => 'draft')), $meta),
            915 => $wrap('Disposal request submitted.', $case, $meta),
            916 => $wrap('Disposal is under review.', array_merge($case, array('status' => 'under_review')), $meta),
            917 => $wrap('Disposal approved.', array_merge($case, array('status' => 'approved')), $meta),
            918 => $wrap('Disposal rejected.', array_merge($case, array('status' => 'rejected')), $meta),
            919 => $wrap('Disposal cancelled.', array_merge($case, array('status' => 'cancelled')), $meta),
            920 => $wrap('Disposal execution recorded.', array_merge($case, array('status' => 'disposal_in_progress')), $meta),
            921 => $wrap('Disposal sent to Finance (shared ERP request).', array_merge($case, array('status' => 'finance_pending')), $meta),
            922 => $wrap('Finance status refreshed.', array_merge($case, array('status' => 'finance_pending')), $meta),
            923 => $wrap('Finance handoff confirmed in Asset Management.', array_merge($case, array('status' => 'finance_pending')), $meta),
            924 => $wrap('Asset disposal completed.', array_merge($case, array('status' => 'completed')), $meta),
            925 => $wrap('Disposal document uploaded.', $case, $meta),
        ) + self::lifecycleSamples($meta);
    }

    private static function lifecycleSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $schedule = array(
            'id' => 17,
            'display_asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'frequency' => 'annual',
            'status' => 'active',
            'next_scheduled_at' => '2027-10-01',
            'notes' => 'Annual maintenance',
        );
        $cycle = array(
            'id' => 28,
            'schedule_id' => 17,
            'display_asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'status' => 'due',
            'due_date' => '2026-10-01',
        );

        return array(
            927 => $wrap('OK', array(
                'open_repair_requests' => 0,
                'under_repair' => 0,
                'critical_issues' => 0,
                'scheduled_this_month' => 1,
                'overdue_maintenance' => 0,
                'warranty_covered_open' => 0,
                'waiting_finance' => 0,
                'waiting_vendor' => 0,
                'beyond_repair' => 0,
                'maintenance_cost_period' => 0,
            ), $meta),
            928 => $wrap('OK', array(
                'rows' => array(array(
                    'asset_id' => 'AST-1002',
                    'asset_name' => 'Lenovo ThinkPad E14',
                    'needs_maintenance' => true,
                    'maintenance_schedule_id' => 17,
                    'maintenance_frequency' => 'annual',
                )),
                'kpis' => array('needs_maintenance' => 1, 'active' => 1),
            ), $meta),
            929 => $wrap('OK', array('rows' => array(array(
                'asset_id' => 'AST-1002',
                'asset_name' => 'Lenovo ThinkPad E14',
                'asset_nature' => 'physical',
            ))), $meta),
            930 => $wrap('OK', array(
                'filter' => 'active_warranty',
                'rows' => array(array('asset_id' => 'AST-1002', 'warranty_status' => 'Active')),
            ), $meta),
            931 => $wrap('OK', array('rows' => array(array(
                'asset_id' => 'AST-1002',
                'asset_name' => 'Lenovo ThinkPad E14',
            ))), $meta),
            932 => $wrap('OK', array(
                'rows' => array($schedule),
                'summary' => array('active' => 1, 'overdue' => 0, 'due_soon' => 0, 'due_today' => 0, 'in_progress' => 0),
            ), $meta),
            933 => $wrap('Maintenance schedule created.', $schedule, $meta),
            934 => $wrap('Maintenance completed. Next date calculated.', $schedule, $meta),
            935 => $wrap('Maintenance started. Asset marked under maintenance.', array_merge($schedule, array('status' => 'in_progress')), $meta),
            936 => $wrap('OK', array('rows' => array($cycle), 'kpis' => array('due' => 1)), $meta),
            937 => $wrap('Maintenance cycles refreshed.', array('created' => 1), $meta),
            938 => $wrap('Maintenance cycle updated.', array_merge($cycle, array('status' => 'in_maintenance')), $meta),
            939 => $wrap('Document attached.', $cycle, $meta),
        ) + self::renewalSamples($meta);
    }

    private static function renewalSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $renewal = array(
            'id' => 9,
            'renewal_no' => 'RNW-202610-0009',
            'display_asset_id' => 'AST-1002',
            'asset_name' => 'Lenovo ThinkPad E14',
            'provider' => 'Apex Business Systems',
            'product_plan' => 'Design Suite',
            'status' => 'pending_admin_review',
        );

        return array(
            940 => $wrap('OK', array('rows' => array(array(
                'kind' => 'asset_event',
                'asset_id' => 'AST-1002',
                'title' => 'Coverage updated',
            ))), $meta),
            941 => $wrap('OK', array('rows' => array($renewal)), $meta),
            942 => $wrap('OK', array(
                'rows' => array(array(
                    'kind' => 'renewal',
                    'id' => 9,
                    'reference' => 'RNW-202610-0009',
                    'asset_id' => 'AST-1002',
                    'workflow_type' => 'Digital Renewal',
                )),
                'total' => 1,
            ), $meta),
            943 => $wrap('Due digital renewals refreshed.', array(
                'renewals_created' => 1,
                'maintenance' => array('created' => 1),
                'summary' => array('upcoming' => 1, 'due_30' => 1),
            ), $meta),
            944 => $wrap('Renewal request submitted for Admin review.', $renewal, $meta),
            945 => $wrap('Renewal updated.', array_merge($renewal, array('status' => 'approved')), $meta),
            946 => $wrap('Payment receipt attached. Send to Finance is now available.', $renewal, $meta),
            947 => $wrap('OK', array(
                'department_approval_limit' => 5000,
                'finance_approval_limit' => 25000,
                'renewal_alert_days' => array(60, 30, 15, 7),
            ), $meta),
            948 => $wrap('OK', array(
                'warranty' => array('provider' => 'Apex Business Systems', 'end' => '2027-10-01'),
                'maintenance' => array('frequency' => 'annual'),
            ), $meta),
            949 => $wrap('Coverage updated.', array(
                'warranty' => array('provider' => 'Apex Business Systems', 'status' => 'Active'),
                'maintenance' => array('frequency' => 'annual', 'next_scheduled' => '2027-10-01'),
            ), $meta),
            950 => $wrap('OK', array(
                'rows' => array(array('id' => 30, 'doc_type' => 'receipt', 'file_name' => 'payment-receipt.pdf')),
                'doc_types' => array('invoice', 'receipt', 'bill', 'warranty', 'service_report', 'quotation', 'claim', 'other'),
            ), $meta),
            951 => $wrap('Document uploaded.', array(
                'rows' => array(array('id' => 30, 'doc_type' => 'receipt', 'file_name' => 'payment-receipt.pdf')),
            ), $meta),
        ) + self::auditSamples($meta);
    }

    private static function auditSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };
        $audit = array(
            'id' => 33,
            'ticket_no' => 'AUD-202610-0033',
            'audit_title' => 'Q4 physical verification',
            'audit_scope' => 'full_inventory',
            'scheduled_date' => '2026-10-15',
            'auditor_name' => 'Neha Kapoor',
            'status' => 'scheduled',
            'priority' => 'normal',
            'objective' => 'Confirm registered physical assets.',
        );
        $log = array(
            'id' => 61,
            'event_type' => 'audit_scheduled',
            'source' => 'audit',
            'asset_id' => 'AST-1002',
            'actor_user_id' => 2001,
            'actor_name' => 'Neha Kapoor',
            'risk' => 'normal',
            'immutable' => true,
        );

        return array(
            953 => $wrap('OK', array(
                'summary' => array(
                    'events_30_days' => 4,
                    'high_risk_events' => 0,
                    'events_today' => 1,
                    'active_actors' => 1,
                    'open_audits' => 1,
                    'completed_audits' => 0,
                ),
                'logs' => array($log),
                'verification_audits' => array($audit),
                'filter_options' => array(
                    'sources' => array('registration', 'assignment', 'request', 'maintenance', 'renewal', 'incident', 'disposal', 'finance', 'audit', 'system'),
                    'risks' => array('normal', 'medium', 'high', 'critical'),
                    'statuses' => array('scheduled', 'in_progress', 'findings_review', 'completed', 'cancelled'),
                ),
            ), $meta),
            954 => $wrap('OK', $log, $meta),
            955 => $wrap('OK', $audit, $meta),
            956 => $wrap('Verification audit scheduled.', $audit, $meta),
            957 => $wrap('Audit workflow updated.', array_merge($audit, array('status' => 'in_progress')), $meta),
            958 => $wrap('Asset verification saved.', array_merge($audit, array('status' => 'in_progress')), $meta),
            959 => $wrap('OK', array(
                'rows' => array(array(
                    'key' => 'event:61',
                    'title' => 'Audit Scheduled',
                    'asset_id' => 'AST-1002',
                    'actor' => 'Neha Kapoor',
                    'read' => false,
                    'source' => 'audit_event',
                )),
                'unread_count' => 1,
                'disabled' => false,
            ), $meta),
        ) + self::settingsSamples($meta);
    }

    private static function settingsSamples(array $meta)
    {
        $wrap = function ($message, $data, $meta) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
                'meta' => $meta,
            );
        };

        return array(
            970 => $wrap('OK', array('rows' => array(array(
                'id' => 21,
                'status' => 'pending',
                'attempts' => 1,
            ))), $meta),
            971 => $wrap('Asset Master synchronization completed.', array('synced' => true), $meta),
            972 => $wrap('OK', array(
                'rows' => array(array(
                    'id' => 33,
                    'request_no' => 'AR-2026-0024',
                    'request_status' => 'processing',
                )),
                'pagination' => array('page' => 1, 'limit' => 25, 'total' => 1, 'pages' => 1),
            ), $meta),
            973 => $wrap('OK', array(
                'id' => 33,
                'request_no' => 'AR-2026-0024',
                'request_status' => 'processing',
            ), $meta),
            974 => $wrap('Created Finance request FIN-2026-0033 (linked to AR-2026-0024).', array(
                'id' => 33,
                'request_no' => 'FIN-2026-0033',
                'finance_request_no' => 'FIN-2026-0033',
                'asset_request_no' => 'AR-2026-0024',
                'estimated_amount' => 72000,
                'currency' => 'INR',
            ), $meta),
        );
    }
}
