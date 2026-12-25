<?php

namespace App\Services\APIGuide;

/**
 * Sales simulator examples for API Guide Batches 1 and 2.
 *
 * Batch 1 endpoint IDs: 651-665.
 * Batch 2 endpoint IDs: 666-681.
 * Batch 3 endpoint IDs: 682-699.
 * Batch 4 endpoint IDs: 700-715.
 * Batch 5 endpoint IDs: 716-735.
 * Batch 6 endpoint IDs: 736-752.
 * Batch 7 endpoint IDs: 753-772.
 * Batch 8 endpoint IDs: 773-788.
 * Verified responses stay in ag_responses. Everything else here is a
 * static dummy and is not a closed response contract.
 *
 * PHP 7.4 compatible.
 */
class SalesExamples
{
    public static function isBatchOne($endpointId)
    {
        return in_array((int) $endpointId, self::batchOneIds(), true);
    }

    public static function isBatchTwo($endpointId)
    {
        return in_array((int) $endpointId, self::batchTwoIds(), true);
    }

    public static function isBatchThree($endpointId)
    {
        return in_array((int) $endpointId, self::batchThreeIds(), true);
    }

    public static function isBatchFour($endpointId)
    {
        return in_array((int) $endpointId, self::batchFourIds(), true);
    }

    public static function isBatchFive($endpointId)
    {
        return in_array((int) $endpointId, self::batchFiveIds(), true);
    }

    public static function isBatchSix($endpointId)
    {
        return in_array((int) $endpointId, self::batchSixIds(), true);
    }

    public static function isBatchSeven($endpointId)
    {
        return in_array((int) $endpointId, self::batchSevenIds(), true);
    }

    public static function isBatchEight($endpointId)
    {
        return in_array((int) $endpointId, self::batchEightIds(), true);
    }

    public static function isCsvExport($endpointId)
    {
        return (int) $endpointId === 778;
    }

    public static function isGuidePage($endpointId)
    {
        $endpointId = (int) $endpointId;

        return self::isBatchOne($endpointId)
            || self::isBatchTwo($endpointId)
            || self::isBatchThree($endpointId)
            || self::isBatchFour($endpointId)
            || self::isBatchFive($endpointId)
            || self::isBatchSix($endpointId)
            || self::isBatchSeven($endpointId)
            || self::isBatchEight($endpointId);
    }

    public static function isDocumented($endpointId)
    {
        return in_array((int) $endpointId, array(
            651, 653, 654, 656, 657, 658, 662, 667, 668, 669, 672, 673, 675,
            682, 683, 684, 685, 686, 687, 688, 689, 691, 693, 694, 695, 696, 697,
            701, 703, 704, 705, 707, 708, 709, 710, 712, 713, 714, 715,
            719, 721, 722, 723, 726, 728, 731, 732, 734, 735,
            737, 738, 739, 740, 741, 745, 746,
            762, 763, 764, 765, 766, 767, 768, 769, 770, 771,
            775, 780, 781, 782, 783, 788,
        ), true);
    }

    public static function isMultiple($endpointId)
    {
        return in_array((int) $endpointId, array(681, 692, 698, 725, 730, 742, 743, 744, 772), true);
    }

    public static function isNotVerified($endpointId)
    {
        return in_array((int) $endpointId, array(690, 699), true);
    }

    public static function responseStatus($endpointId)
    {
        return self::isNotVerified($endpointId) ? 422 : 200;
    }

    public static function usesSimulator($endpointId)
    {
        $endpointId = (int) $endpointId;
        if (self::isCsvExport($endpointId)) {
            return false;
        }

        return self::isGuidePage($endpointId) && !self::isDocumented($endpointId);
    }

    public static function exampleJson($endpointId)
    {
        $body = self::example((int) $endpointId);
        if (!is_array($body)) {
            return '';
        }

        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '';
    }

    public static function requestJson($endpointId)
    {
        $samples = array(
            657 => array('id' => 1),
            675 => array(
                'invoice_id' => 15,
                'amount' => 25000,
                'mode' => 'Bank Transfer',
                'reference' => 'UTR-2026-0918',
            ),
            681 => array(
                'buyer' => 'Shah Jewellers',
                'contact' => 'Meera Shah',
                'requirement' => '18K daily-wear ring',
                'estimated_value' => 28500,
                'source' => 'Website',
                'notes' => 'Asked for a September delivery.',
            ),
            683 => self::createRequest(),
            685 => self::qualifyRequest(),
            686 => self::assignRequest(),
            687 => self::assignRequest(),
            688 => self::qualifyRequest(),
            689 => self::assignRequest(),
            690 => self::sendRequest(),
            691 => self::qualifyRequest(),
            694 => self::createRequest(),
            696 => self::assignRequest(),
            697 => self::qualifyRequest(),
            699 => self::sendRequest(),
            701 => self::customerRequest(),
            703 => self::customerRequest(),
            707 => self::ticketRequest(),
            709 => array('status' => 'In Progress'),
            712 => self::ticketRequest(),
            717 => self::opportunityRequest(),
            721 => array('stage' => 'Negotiation'),
            722 => array(
                'final_value' => 125000,
                'customerId' => 'CUS-2026-0001',
            ),
            723 => array(
                'lost_reason' => 'Budget held until next quarter.',
                'competitor' => 'Aurum Atelier',
            ),
            725 => self::followUpRequest(),
            726 => array(
                'outcome' => 'Aarav Mehta confirmed the October review.',
                'notes' => 'Send the revised quotation.',
            ),
            728 => self::noteRequest(),
            730 => self::activityRequest(),
            732 => array(
                'outcome' => 'Spoke with Aarav Mehta.',
                'notes' => 'Send the September quotation.',
            ),
            734 => self::checkInRequest(),
            735 => array(
                'checkin_id' => 8,
                'lat' => 19.07609,
                'lng' => 72.877426,
            ),
            737 => self::quotationRequest(),
            739 => self::quotationSendRequest(),
            741 => self::quotationReviseRequest(),
            742 => self::quotationAcceptRequest(),
            743 => array('reason' => 'Budget held until next quarter.'),
            745 => self::emailSendRequest(),
            748 => self::returnRequest(),
            750 => array('note' => 'Approved for a credit note.'),
            751 => array('reason' => 'The piece was worn and is outside the return window.'),
            752 => array('note' => 'Sent to Aarav Mehta for confirmation.'),
            753 => array('decision' => 'accept', 'note' => 'Aarav Mehta accepted the credit note.'),
            754 => array('amount' => 125000, 'note' => 'Credit note for the bridal diamond necklace.'),
            755 => array('note' => 'Credit note CN-2026-0001 checked.'),
            756 => array('received_qty' => 1, 'condition' => 'Unused, with certificate.', 'note' => 'Necklace received at the Mumbai showroom.'),
            757 => array('result' => 'restockable', 'note' => 'Piece matches the quotation and can be restocked.'),
            758 => array('note' => 'Replacement dispatched for the bridal diamond necklace.'),
            759 => array('note' => 'Aarav Mehta confirmed the replacement arrived.'),
            760 => array('note' => 'Credit note verified and the return is complete.'),
            762 => self::orderRequest(),
            764 => array('skip_advance_check' => true),
            765 => self::handoverRequest(),
            766 => self::handoverRequest(),
            768 => array('notes' => 'Bridal diamond necklace packed for Karat Infinity Pvt Ltd.'),
            769 => self::dispatchRequest(),
            770 => array('tracking' => 'BD20260930001'),
            771 => array('pod' => 'POD-KI-2026-09', 'notes' => 'Received by Aarav Mehta at the Mumbai showroom.'),
            772 => array('rule' => 'on_dispatch'),
            775 => array(
                'invoice_id' => 15,
                'amount' => 25000,
                'mode' => 'Bank Transfer',
                'reference' => 'UTR-2026-0918',
            ),
            786 => self::moduleOrderExample(),
            787 => self::moduleOrderExample(),
        );
        $endpointId = (int) $endpointId;
        if (!isset($samples[$endpointId])) {
            return '';
        }

        $encoded = json_encode(
            $samples[$endpointId],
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

    private static function batchOneIds()
    {
        return array(651, 652, 653, 654, 655, 656, 657, 658, 659, 660, 661, 662, 663, 664, 665);
    }

    private static function batchTwoIds()
    {
        return array(666, 667, 668, 669, 670, 671, 672, 673, 674, 675, 676, 677, 678, 679, 680, 681);
    }

    private static function batchThreeIds()
    {
        $ids = array();
        for ($id = 682; $id <= 699; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    private static function batchFourIds()
    {
        $ids = array();
        for ($id = 700; $id <= 715; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    private static function batchFiveIds()
    {
        $ids = array();
        for ($id = 716; $id <= 735; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    private static function batchSixIds()
    {
        $ids = array();
        for ($id = 736; $id <= 752; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    private static function batchSevenIds()
    {
        $ids = array();
        for ($id = 753; $id <= 772; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    private static function batchEightIds()
    {
        $ids = array();
        for ($id = 773; $id <= 788; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function csvExample($endpointId)
    {
        if (!self::isCsvExport($endpointId)) {
            return '';
        }

        $headers = array(
            'numeric_id', 'id', 'customer', 'customerId', 'deal', 'quote', 'po',
            'date', 'value', 'delivery', 'owner', 'status', 'invoice', 'paid', 'outstanding',
        );
        $row = array(
            '44', 'SO-2026-0001', 'Karat Infinity Pvt Ltd', 'CUS-2026-0001', 'OPP-2026-0001',
            'QT-2026-0001', 'PO-KI-2026-09', '2026-09-30', '125000', '2026-10-15', '42',
            'Draft', '—', '0', '125000',
        );
        $quote = function ($value) {
            return '"' . str_replace('"', '""', (string) $value) . '"';
        };

        return implode(',', array_map($quote, $headers)) . "\n"
            . implode(',', array_map($quote, $row)) . "\n";
    }

    private static function customerRequest()
    {
        return array(
            'name' => 'Karat Infinity Pvt Ltd',
            'phone' => '919876543210',
            'email' => 'aarav.mehta@example.com',
            'gst' => '27AABCK1234R1Z1',
            'territory' => 'Mumbai',
            'credit' => 500000,
        );
    }

    private static function ticketRequest()
    {
        return array(
            'subject' => 'Invoice copy required for September order.',
            'customerId' => 'CUS-2026-0001',
            'order_id' => 44,
            'priority' => 'Medium',
        );
    }

    private static function createRequest()
    {
        return array(
            'company' => 'Karat Infinity Pvt Ltd',
            'contact' => 'Aarav Mehta',
            'phone' => '919876543210',
            'email' => 'aarav.mehta@example.com',
            'product' => 'Bridal diamond necklace',
            'budget' => 285000,
            'source' => 'Website',
            'territory' => 'Mumbai',
        );
    }

    private static function qualifyRequest()
    {
        return array(
            'status' => 'Qualification in Progress',
            'qualification_status' => 'In Progress',
            'expected_value' => 285000,
            'product' => 'Bridal diamond necklace',
        );
    }

    private static function assignRequest()
    {
        return array(
            'owner_user_id' => 42,
            'reason' => 'Assigned to the Mumbai showroom owner.',
        );
    }

    private static function sendRequest()
    {
        return array(
            'idempotency_key' => 'lead-1001-handoff',
        );
    }

    private static function samples()
    {
        return array(
            652 => array(
                'success' => true,
                'message' => 'Sales bootstrap loaded.',
                'data' => array(
                    'context' => array(
                        'can_access' => true,
                        'status' => 'active',
                        'company_id' => 1,
                        'brand_id' => 1,
                        'branch_id' => 3,
                        'brand_name' => 'Sales',
                        'user_id' => 42,
                        'display_name' => 'Meera Shah',
                        'role_name' => 'Sales User',
                        'access_scope' => 'team',
                    ),
                    'hrms' => array(
                        'available' => true,
                        'message' => 'OK',
                    ),
                    'owners' => array(
                        array(
                            'id' => 'E-18',
                            'user_id' => 42,
                            'employee_id' => 18,
                            'name' => 'Meera Shah',
                            'role' => 'Sales Executive',
                            'team' => 'West Sales',
                            'territory' => 'Mumbai',
                            'initials' => 'MS',
                            'assignable' => true,
                        ),
                    ),
                    'products' => array(
                        array(
                            'id' => 'SL-RING-18',
                            'code' => 'SL-RING-18',
                            'name' => '18K daily-wear ring',
                            'category' => 'Jewellery',
                            'unit' => 'Nos',
                            'price' => 28500,
                            'tax' => 3,
                            'status' => 'Active',
                            'types' => 'B2C Sales',
                            'desc' => 'Showroom ring',
                        ),
                    ),
                    'priceBooks' => array(
                        array(
                            'id' => 'PB-RETAIL',
                            'name' => 'Retail price book',
                            'currency' => 'INR',
                            'skus' => 24,
                            'from' => '2026-04-01',
                            'until' => '2027-03-31',
                            'status' => 'Active',
                        ),
                    ),
                    'sources' => array('Manual', 'Website', 'Walk-in', 'Referral'),
                    'salesTypes' => array('B2B Sales', 'B2C Sales', 'Retail Sales'),
                    'roles' => array('Sales User'),
                    'integrations' => array(
                        array(
                            'key' => 'crm',
                            'label' => 'CRM',
                            'status' => 'available',
                            'connected' => false,
                            'available' => true,
                            'last_sync' => null,
                            'last_error' => 'Not connected — Sales continues without this module.',
                            'verify' => true,
                        ),
                    ),
                    'flow' => array(
                        'lead' => array('New', 'Contacted', 'Qualified', 'Proposal', 'Converted'),
                        'deal' => array('Qualification', 'Needs Analysis', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost'),
                        'quote' => array('Draft', 'Sent', 'Accepted', 'Converted'),
                        'order' => array('Draft', 'Confirmed', 'Partial', 'Fulfilled'),
                        'invoice' => array('Draft', 'Sent', 'Paid', 'Overdue'),
                    ),
                ),
            ),
            655 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'kpis' => array(
                        'sales_target' => 2500000,
                        'sales_achieved' => 860000,
                        'target_pct' => 34.4,
                        'remaining_target' => 1640000,
                        'open_inquiries' => 12,
                        'open_pipeline' => 1840000,
                        'pipeline_value' => 1840000,
                        'weighted_pipeline' => 920000,
                        'won_revenue' => 860000,
                        'open_opportunities' => 7,
                        'won_opportunities' => 3,
                        'lost_deals' => 1,
                        'win_rate' => 75,
                        'pending_quotations' => 4,
                        'pending_orders' => 2,
                        'outstanding_invoices' => 145000,
                        'collected_this_month' => 320000,
                        'overdue_activities' => 2,
                        'crm_handoffs_pending' => 1,
                        'currency' => 'INR',
                        'access_scope' => 'team',
                        'role_key' => 'sales_executive',
                        'period' => array(
                            'preset' => 'this_month',
                            'start' => '2026-09-01 00:00:00',
                            'end' => '2026-09-30 23:59:59',
                            'label' => 'September 2026',
                        ),
                        'pipeline_by_stage' => array(
                            array(
                                'stage' => 'Proposal',
                                'count' => 2,
                                'value' => 640000,
                                'expected_value' => 384000,
                            ),
                        ),
                        'todays_work' => array(
                            array(
                                'id' => 44,
                                'type' => 'follow_up',
                                'subject' => 'Call Meera about the ring quotation',
                                'due_at' => '2026-09-30 16:00:00',
                                'priority' => 'High',
                                'href' => '#sales/activities',
                            ),
                        ),
                        'attention_required' => array(
                            array(
                                'key' => 'crm_handoffs',
                                'label' => 'CRM handoffs awaiting acceptance',
                                'count' => 1,
                                'href' => '#crm/opportunities',
                            ),
                        ),
                    ),
                    'pipeline' => array(
                        array(
                            'numeric_id' => 81,
                            'id' => 'OPP-2026-0081',
                            'name' => 'Showroom ring enquiry',
                            'company' => 'Shah Jewellers',
                            'amount' => 28500,
                            'prob' => 60,
                            'stage' => 'Proposal',
                            'status' => 'Open',
                            'origin' => 'sales',
                            'product' => '18K daily-wear ring',
                        ),
                    ),
                    'trend' => array(),
                    'deals' => array(
                        array(
                            'numeric_id' => 81,
                            'id' => 'OPP-2026-0081',
                            'name' => 'Showroom ring enquiry',
                            'company' => 'Shah Jewellers',
                            'amount' => 28500,
                            'stage' => 'Proposal',
                            'status' => 'Open',
                        ),
                    ),
                    'activities' => array(),
                    'context' => array(
                        'can_access' => true,
                        'user_id' => 42,
                        'brand_id' => 1,
                        'access_scope' => 'team',
                    ),
                ),
            ),
            659 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'available' => true,
                    'message' => 'OK',
                    'total' => 1,
                    'items' => array(
                        array(
                            'employee_id' => 18,
                            'external_user_id' => 42,
                            'employee_code' => 'EMP-018',
                            'full_name' => 'Meera Shah',
                            'official_email' => 'meera.shah@example.com',
                            'phone' => '9876543210',
                            'profile_image' => '',
                            'employment_status' => 'active',
                            'designation' => 'Sales Executive',
                            'department' => 'West Sales',
                            'branch' => 'Mumbai',
                            'company' => 'Sales',
                            'brand' => 'Sales',
                            'reporting_manager' => 'Arun Desai',
                            'joining_date' => '2024-06-01',
                            'work_location' => 'Mumbai',
                            'active' => true,
                            'assignable' => true,
                            'sales_profile' => array(),
                            'sales_roles' => array(),
                        ),
                    ),
                ),
            ),
            660 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'total' => 1,
                    'items' => array(
                        array(
                            'id' => 3,
                            'company_id' => 1,
                            'code' => 'sales_executive',
                            'name' => 'Sales Executive',
                            'access_scope' => 'own',
                            'is_system' => 1,
                            'status' => 'active',
                        ),
                    ),
                ),
            ),
            661 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'total' => 2,
                    'items' => array(
                        array(
                            'is_active' => 1,
                            'sort_order' => 10,
                        ),
                        array(
                            'is_active' => 1,
                            'sort_order' => 20,
                        ),
                    ),
                ),
            ),
            663 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'total' => 1,
                    'items' => array(
                        array(
                            'id' => 1,
                        ),
                    ),
                ),
            ),
            664 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'total' => 1,
                    'items' => array(
                        array(
                            'id' => 1,
                            'name' => 'Mumbai',
                            'code' => 'MUM',
                        ),
                    ),
                ),
            ),
            665 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'total' => 1,
                    'items' => array(
                        array(
                            'id' => 1,
                        ),
                    ),
                ),
            ),
            666 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => '4',
                            'scope' => 'Employee',
                            'name' => 'Meera Shah',
                            'period' => 'September 2026',
                            'type' => 'Revenue',
                            'target' => 2500000,
                            'achieved' => 860000,
                            'collection' => 320000,
                            'remaining' => 1640000,
                            'achievement_pct' => 34.4,
                            'status' => 'Behind',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            670 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => 21,
                            'email' => 'meera.shah@example.com',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            671 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => '1',
                            'numeric_id' => 1,
                            'approval_no' => 'APR-2026-0001',
                            'request' => 'Discount',
                            'title' => 'Discount approval',
                            'record' => 'QT-2026-0142',
                            'customer' => 'Shah Jewellers',
                            'by' => 'Meera Shah',
                            'amount' => 2850,
                            'impact' => '10% discount (₹2,850.00)',
                            'level' => 'L1',
                            'date' => '2026-09-30 10:15:00',
                            'status' => 'Pending',
                            'entity_type' => 'quotation',
                            'entity_id' => 142,
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            674 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'numeric_id' => 18,
                            'id' => 'PAY-2026-0018',
                            'invoice' => '15',
                            'customer' => 'Shah Jewellers',
                            'amount' => 25000,
                            'date' => '2026-09-18',
                            'mode' => 'Bank Transfer',
                            'txn' => 'UTR-2026-0918',
                            'status' => 'Collected',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            676 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'numeric_id' => 9,
                            'id' => 'DEL-2026-0009',
                            'order' => 'SO-2026-0044',
                            'status' => 'Packed',
                            'handover_to' => 'Sales desk',
                            'transporter' => '',
                            'tracking' => '',
                            'challan' => '',
                            'pod' => '',
                            'scheduled' => '2026-10-02',
                            'delivered_at' => '',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            677 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'numeric_id' => 9,
                            'id' => 'DEL-2026-0009',
                            'order' => 'SO-2026-0044',
                            'status' => 'Dispatched',
                            'handover_to' => 'Sales desk',
                            'transporter' => 'BlueDart',
                            'tracking' => 'BD-449210',
                            'challan' => 'CH-2026-0009',
                            'pod' => '',
                            'scheduled' => '2026-10-02',
                            'delivered_at' => '',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            678 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => 1,
                        ),
                    ),
                    'total' => 1,
                ),
            ),
            679 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => 1,
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            680 => array(
                'success' => true,
                'message' => 'Success',
                'data' => array(
                    'items' => array(
                        array(
                            'id' => 90,
                            'company_id' => 1,
                            'brand_id' => 1,
                            'entity_type' => 'payment',
                            'entity_id' => 18,
                            'action' => 'create',
                            'old_value' => null,
                            'new_value' => '{"amount":"25000.00","invoice_id":15}',
                            'user_id' => 42,
                            'user_name' => 'Meera Shah',
                            'ip_address' => '127.0.0.1',
                            'user_agent' => 'API Guide',
                            'created_at' => '2026-09-30 10:20:00',
                        ),
                    ),
                    'total' => 1,
                    'page' => 1,
                    'per_page' => 50,
                ),
            ),
            681 => array(
                'success' => true,
                'message' => 'External inquiry ingested.',
                'data' => array(
                    'numeric_id' => 310,
                    'id' => 'INQ-2026-0310',
                    'company' => 'Shah Jewellers',
                    'contact' => 'Meera Shah',
                    'product' => '18K daily-wear ring',
                    'estimated_value' => 28500,
                    'budget' => 28500,
                    'source' => 'Website',
                    'status' => 'New',
                    'qualification_status' => 'Pending',
                    'origin_module' => 'sales',
                ),
            ),
            690 => self::retiredSendExample(),
            692 => self::convertExample(),
            698 => self::convertExample(),
            699 => self::retiredSendExample(),
            700 => self::customerListExample(),
            702 => self::customerListExample(),
            706 => self::ticketListExample('Open'),
            711 => self::ticketListExample('Open'),
            716 => self::opportunityListExample(),
            717 => self::opportunityCreatedExample(),
            718 => self::activityListExample('call', 'Scheduled'),
            720 => self::opportunityListExample(),
            724 => self::activityListExample('follow_up', 'Scheduled'),
            725 => self::activitySavedExample('follow_up', 'Follow-up scheduled.'),
            727 => self::noteListExample(),
            729 => self::activityListExample('call', 'Scheduled'),
            730 => self::activitySavedExample('call', 'Activity saved.'),
            733 => self::visitListExample(),
            736 => self::quotationListExample(),
            742 => self::quotationAcceptExample(),
            743 => self::quotationRejectExample(),
            744 => self::emailComposeExample(),
            747 => self::returnListExample(),
            748 => self::returnSavedExample('Under Review', 'approve', 'Return request created.'),
            749 => self::returnSavedExample('Under Review', 'approve', 'Success'),
            750 => self::returnSavedExample('Approved', 'send_to_customer', 'Return approved.'),
            751 => self::returnSavedExample('Rejected', 'none', 'Return rejected.'),
            752 => self::returnSavedExample('Sent to Customer', 'customer_decision', 'Return sent to customer.'),
            753 => self::returnSavedExample('Customer Accepted', 'issue_credit_note', 'Customer decision recorded.'),
            754 => self::creditNoteExample(),
            755 => self::returnSavedExample('Credit Note Verified', 'close', 'Credit note verified.'),
            756 => self::returnSavedExample('Received', 'inspect', 'Returned goods received.'),
            757 => self::returnSavedExample('Inspected', 'credit_note', 'Inspection recorded.'),
            758 => self::replacementReturnExample('Replacement Dispatched', 'receive_replacement', 'Replacement dispatched.'),
            759 => self::replacementReturnExample('Replacement Received', 'close', 'Replacement received.'),
            760 => self::returnSavedExample('Closed', 'none', 'Return closed.'),
            761 => self::orderListExample(),
            772 => self::invoiceCreatedExample(),
            773 => self::invoiceListExample(),
            774 => self::paymentListExample(),
            776 => self::remindOverdueExample(),
            777 => self::reportBundleExample(),
            779 => self::workflowOverviewExample(),
            784 => self::moduleListExample(),
            785 => self::moduleShowExample(),
            786 => self::moduleCreateExample(),
            787 => self::moduleUpdateExample(),
        );
    }

    private static function moduleOrderExample()
    {
        return array(
            'name' => 'Bridal diamond necklace',
            'company' => 'Karat Infinity Pvt Ltd',
            'stage' => 'Draft',
            'owner' => '42',
            'amount' => '125000',
            'email' => 'aarav.mehta@example.com',
            'source' => 'QT-2026-0001',
            'city' => 'Mumbai',
        );
    }

    private static function invoiceListExample()
    {
        return self::listEnvelope(array(
            array(
                'numeric_id' => 9,
                'id' => 'INV-2026-0001',
                'customer' => 'Karat Infinity Pvt Ltd',
                'customerId' => 'CUS-2026-0001',
                'order' => '44',
                'date' => '2026-09-30',
                'due' => '2026-09-30',
                'amount' => 125000,
                'paid' => 0,
                'outstanding' => 125000,
                'status' => 'Issued',
                'owner' => '42',
            ),
        ));
    }

    private static function paymentListExample()
    {
        return self::listEnvelope(array(
            array(
                'numeric_id' => 18,
                'id' => 'PAY-2026-0018',
                'invoice' => '15',
                'customer' => 'Karat Infinity Pvt Ltd',
                'amount' => 25000,
                'date' => '2026-09-30',
                'mode' => 'Bank Transfer',
                'txn' => 'UTR-2026-0918',
                'status' => 'Collected',
            ),
        ));
    }

    private static function remindOverdueExample()
    {
        return array(
            'success' => true,
            'message' => 'Overdue payment reminders sent.',
            'data' => array(
                'sent' => 0,
                'checked' => 0,
            ),
        );
    }

    private static function reportBundleExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'lead_report' => array(),
                'order_report' => array(self::salesOrderRecord('Draft', '2026-10-15', 'PO-KI-2026-09')),
                'pipeline' => array(),
                'quotations' => array(),
                'collections' => array(
                    array(
                        'numeric_id' => 9,
                        'id' => 'INV-2026-0001',
                        'customer' => 'Karat Infinity Pvt Ltd',
                        'customerId' => 'CUS-2026-0001',
                        'order' => '44',
                        'date' => '2026-09-30',
                        'due' => '2026-09-30',
                        'amount' => 125000,
                        'paid' => 0,
                        'outstanding' => 125000,
                        'status' => 'Issued',
                        'owner' => '42',
                    ),
                ),
                'performance' => array(
                    'currency' => 'INR',
                    'outstanding_invoices' => 125000,
                ),
            ),
        );
    }

    private static function workflowOverviewExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'flow' => array(
                    'lead' => array('New', 'Contacted', 'Qualified', 'Proposal', 'Converted'),
                    'deal' => array('Qualification', 'Needs Analysis', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost'),
                    'quote' => array('Draft', 'Sent', 'Accepted', 'Converted'),
                    'order' => array('Draft', 'Confirmed', 'Partial', 'Fulfilled'),
                    'invoice' => array('Draft', 'Sent', 'Paid', 'Overdue'),
                ),
                'kpis' => array(),
                'pipeline' => array(),
                'context' => array(
                    'user_id' => 42,
                ),
            ),
        );
    }

    private static function moduleListExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'items' => array(self::moduleOrderRow('SO-2026-0001')),
                'total' => 1,
                'resource' => 'orders',
            ),
        );
    }

    private static function moduleShowExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => self::moduleOrderRow('1'),
        );
    }

    private static function moduleCreateExample()
    {
        return array(
            'success' => true,
            'message' => 'Record created.',
            'data' => array_merge(
                array('id' => 'OR-NEW', 'resource' => 'orders'),
                self::moduleOrderExample()
            ),
        );
    }

    private static function moduleUpdateExample()
    {
        return array(
            'success' => true,
            'message' => 'Record updated.',
            'data' => array_merge(
                array('id' => 1, 'resource' => 'orders'),
                self::moduleOrderExample()
            ),
        );
    }

    private static function moduleOrderRow($id)
    {
        return array(
            'id' => $id,
            'name' => 'Bridal diamond necklace',
            'company' => 'Karat Infinity Pvt Ltd',
            'stage' => 'Draft',
            'owner' => '42',
            'amount' => '125000',
            'email' => 'aarav.mehta@example.com',
            'phone' => '919876543210',
            'source' => 'QT-2026-0001',
            'city' => 'Mumbai',
            'subtitle' => 'Order SO-2026-0001',
        );
    }

    private static function orderRequest()
    {
        return array(
            'quote' => 'QT-2026-0001',
            'po' => 'PO-KI-2026-09',
            'delivery' => '2026-10-15',
            'payment' => 'Advance 50 percent',
        );
    }

    private static function handoverRequest()
    {
        return array(
            'handover_to' => 'Sales desk',
            'notes' => 'Ready for packing the bridal diamond necklace.',
        );
    }

    private static function dispatchRequest()
    {
        return array(
            'transporter' => 'City courier',
            'tracking' => 'BD20260930001',
            'challan' => 'CH-2026-0001',
        );
    }

    private static function orderListExample()
    {
        return self::listEnvelope(array(self::salesOrderRecord('Draft', '2026-10-15', 'PO-KI-2026-09')));
    }

    private static function invoiceCreatedExample()
    {
        return array(
            'success' => true,
            'message' => 'Invoice generated and emailed.',
            'data' => array(
                'numeric_id' => 9,
                'id' => 'INV-2026-0001',
                'order' => 'SO-2026-0001',
                'amount' => 125000,
                'status' => 'Issued',
                'pdf_path' => 'writable/sales/invoices/INV-2026-0001_20260930160000.pdf',
                'rule' => 'on_dispatch',
            ),
        );
    }

    private static function replacementReturnExample($status, $next, $message)
    {
        $body = self::returnSavedExample($status, $next, $message);
        $body['data']['return_type'] = 'replacement';
        $body['data']['resolution'] = 'Replacement';
        $body['data']['resolution_key'] = 'replacement';

        return $body;
    }

    private static function creditNoteExample()
    {
        $data = self::returnRecord('Credit Note Issued', 'verify_credit_note');
        $data['credit_note_no'] = 'CN-2026-0001';
        $data['credit_note_amount'] = 125000;
        $data['items'] = array(self::returnItem());
        $data['events'] = array(
            array(
                'type' => 'credit_note_issued',
                'from' => 'Customer Accepted',
                'to' => 'Credit Note Issued',
                'note' => 'CN-2026-0001',
                'at' => '2026-09-30 12:40:00',
            ),
        );
        $data['credit_notes'] = array(
            array(
                'return_id' => 6,
                'credit_note_no' => 'CN-2026-0001',
                'amount' => '125000.00',
                'issued_date' => '2026-09-30',
                'status' => 'Issued',
                'notes' => 'Credit note for the bridal diamond necklace.',
                'created_at' => '2026-09-30 12:40:00',
            ),
        );

        return array(
            'success' => true,
            'message' => 'Credit note issued.',
            'data' => $data,
        );
    }

    private static function opportunityRequest()
    {
        return array(
            'name' => 'Karat Infinity showroom expansion',
            'company' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'amount' => 125000,
            'probability' => 40,
            'stage' => 'Negotiation',
            'expected_close_date' => '2026-10-31',
            'territory' => 'Mumbai',
            'source' => 'Manual',
            'owner_user_id' => 42,
            'contact' => 'Aarav Mehta',
        );
    }

    private static function followUpRequest()
    {
        return array(
            'opportunity' => 'OPP-2026-0001',
            'subject' => 'Call Aarav Mehta about the September quotation',
            'when' => '2026-10-03 15:00:00',
            'notes' => 'Confirm the 125000 proposal and October close.',
            'priority' => 'Medium',
        );
    }

    private static function activityRequest()
    {
        return array(
            'type' => 'call',
            'opportunity' => 'OPP-2026-0001',
            'subject' => 'Call Aarav Mehta about the showroom expansion',
            'when' => '2026-10-02 11:00:00',
            'notes' => 'Discuss the 125000 proposal for Karat Infinity Pvt Ltd.',
            'priority' => 'Medium',
        );
    }

    private static function noteRequest()
    {
        return array(
            'opportunity' => 'OPP-2026-0001',
            'title' => 'September quotation note',
            'body' => 'Aarav Mehta asked for the quotation before the October close.',
        );
    }

    private static function checkInRequest()
    {
        return array(
            'deal_id' => 21,
            'lat' => 19.07609,
            'lng' => 72.877426,
            'purpose' => 'Client visit to Karat Infinity Pvt Ltd',
            'notes' => 'Met Aarav Mehta at the Mumbai showroom.',
        );
    }

    private static function opportunityListExample()
    {
        return self::listEnvelope(array(self::opportunityRecord('Open', 'Negotiation', '')));
    }

    private static function opportunityCreatedExample()
    {
        $row = self::opportunityRecord('Open', 'Negotiation', '');
        $row['contact'] = 'Aarav Mehta';

        return array(
            'success' => true,
            'message' => 'Opportunity created.',
            'data' => $row,
        );
    }

    private static function activityListExample($kind, $status)
    {
        return self::listEnvelope(array(self::activityRecord($kind, $status, '')));
    }

    private static function activitySavedExample($kind, $message)
    {
        return array(
            'success' => true,
            'message' => $message,
            'data' => self::activityRecord($kind, 'Scheduled', ''),
        );
    }

    private static function noteListExample()
    {
        return self::listEnvelope(array(
            array(
                'numeric_id' => 4,
                'title' => 'September quotation note',
                'body' => 'Aarav Mehta asked for the quotation before the October close.',
                'note_type' => 'general',
                'at' => '2026-09-30 11:30:00',
            ),
        ));
    }

    private static function visitListExample()
    {
        return self::listEnvelope(array(
            array(
                'id' => 3,
                'visit_no' => 'VIS-2026-0001',
                'company_id' => 1,
                'brand_id' => 1,
                'deal_id' => 21,
                'purpose' => 'Client visit to Karat Infinity Pvt Ltd',
                'owner_user_id' => 42,
                'status' => 'In Progress',
                'planned_at' => '2026-09-30 11:30:00',
                'created_by' => 42,
                'created_at' => '2026-09-30 11:30:00',
            ),
        ));
    }

    private static function listEnvelope(array $items)
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'items' => $items,
                'total' => count($items),
                'page' => 1,
                'per_page' => 50,
            ),
        );
    }

    private static function opportunityRecord($status, $stage, $contact)
    {
        $lost = $status === 'Lost';
        $row = array(
            'numeric_id' => 21,
            'id' => 'OPP-2026-0001',
            'name' => 'Karat Infinity showroom expansion',
            'company' => 'Karat Infinity Pvt Ltd',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => $lost ? null : 'CUS-2026-0001',
            'account_id' => $lost ? null : 18,
            'prospect' => $lost ? true : false,
            'amount' => 125000,
            'offer' => 125000,
            'prob' => $status === 'Won' ? 100 : ($lost ? 0 : 40),
            'stage' => $status === 'Won' ? 'Won' : ($lost ? 'Lost' : $stage),
            'close' => '2026-10-31',
            'owner' => '42',
            'owner_user_id' => 42,
            'source' => 'Manual',
            'origin' => 'sales',
            'crm_handoff_id' => null,
            'crm_opportunity_id' => null,
            'crm_owner_user_id' => null,
            'product' => '',
            'type' => 'B2B Sales',
            'email' => $lost ? '' : 'aarav.mehta@example.com',
            'inquiryId' => null,
            'competitor' => $lost ? 'Aurum Atelier' : '',
            'next' => $status === 'Won' ? 'Won' : ($lost ? 'Lost' : $stage),
            'overdue' => false,
            'territory' => 'Mumbai',
            'status' => $status,
        );
        if ($contact !== '') {
            $row['contact'] = $contact;
        }

        return $row;
    }

    private static function activityRecord($kind, $status, $outcome)
    {
        if ($kind === 'follow_up') {
            $subject = 'Call Aarav Mehta about the September quotation';
            $type = 'Follow-up';
            $typeKey = 'follow_up';
            $numeric = 1;
            $publicId = 'ACT-2026-0002';
            $when = '2026-10-03 15:00:00';
            $due = '03 Oct 2026 15:00';
            $notes = 'Confirm the 125000 proposal and October close.';
        } else {
            $subject = 'Call Aarav Mehta about the showroom expansion';
            $type = 'Call';
            $typeKey = 'call';
            $numeric = 15;
            $publicId = 'ACT-2026-0001';
            $when = '2026-10-02 11:00:00';
            $due = '02 Oct 2026 11:00';
            $notes = 'Discuss the 125000 proposal for Karat Infinity Pvt Ltd.';
        }

        return array(
            'numeric_id' => $numeric,
            'id' => $publicId,
            'name' => $subject,
            'subject' => $subject,
            'type' => $type,
            'type_key' => $typeKey,
            'related' => 'OPP-2026-0001',
            'relatedType' => 'Opportunity',
            'related_entity_type' => 'deal',
            'related_entity_id' => 21,
            'owner' => '42',
            'due' => $due,
            'when' => $when,
            'priority' => 'Medium',
            'status' => $status,
            'notes' => $notes,
            'outcome' => $outcome,
            'checkin' => '',
        );
    }

    private static function customerListExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'items' => array(self::customerRecord()),
                'total' => 1,
                'page' => 1,
                'per_page' => 50,
            ),
        );
    }

    private static function ticketListExample($status)
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'items' => array(self::ticketRecord($status)),
                'total' => 1,
                'page' => 1,
                'per_page' => 50,
            ),
        );
    }

    private static function customerRecord()
    {
        return array(
            'numeric_id' => 18,
            'id' => 'CUS-2026-0001',
            'name' => 'Karat Infinity Pvt Ltd',
            'type' => 'Customer',
            'contact' => 'Karat Infinity Pvt Ltd',
            'phone' => '919876543210',
            'email' => 'aarav.mehta@example.com',
            'owner' => '42',
            'territory' => 'Mumbai',
            'revenue' => 0,
            'status' => 'Active',
            'gst' => '27AABCK1234R1Z1',
            'credit' => 500000,
            'terms' => '',
            'priceBook' => '',
            'billing' => '',
            'shipping' => '',
            'since' => '2026-09-30 11:10:00',
            'origin_module' => 'sales',
            'linked_customer_id' => 0,
        );
    }

    private static function ticketRecord($status)
    {
        return array(
            'numeric_id' => 7,
            'id' => 'SUP-2026-0001',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'order' => 'SO-2026-0001',
            'order_id' => 44,
            'issue' => 'Invoice copy required for September order.',
            'subject' => 'Invoice copy required for September order.',
            'issue_type' => 'Product Issue',
            'priority' => 'Medium',
            'status' => $status,
            'owner' => '42',
            'opened' => '2026-09-30 11:20:00',
            'updated' => '2026-09-30 11:20:00',
        );
    }

    private static function retiredSendExample()
    {
        return array(
            'success' => false,
            'message' => 'CRM leads no longer send directly to Sales. Qualify the lead, Create a CRM Opportunity, Mark Won, then Accept the Sales Handoff.',
            'data' => array(),
        );
    }

    private static function convertExample()
    {
        $inquiry = self::inquiryRecord('New');
        $inquiry['status'] = 'Converted to Opportunity';
        $inquiry['oppId'] = 'OPP-2026-0001';
        $inquiry['opportunity'] = array(
            'numeric_id' => 81,
            'id' => 'OPP-2026-0001',
            'name' => 'Bridal diamond necklace · Karat Infinity Pvt Ltd',
            'company' => 'Karat Infinity Pvt Ltd',
            'customer' => 'Karat Infinity Pvt Ltd',
            'amount' => 285000,
            'prob' => 20,
            'stage' => 'New Opportunity',
            'status' => 'Open',
            'origin' => 'sales',
            'product' => 'Bridal diamond necklace',
            'email' => 'aarav.mehta@example.com',
            'inquiryId' => '1001',
        );

        return array(
            'success' => true,
            'message' => 'Inquiry converted to opportunity.',
            'data' => $inquiry,
        );
    }

    private static function inquiryRecord($status)
    {
        return array(
            'numeric_id' => 1001,
            'id' => 'INQ-2026-0001',
            'company' => 'Karat Infinity Pvt Ltd',
            'contact' => 'Aarav Mehta',
            'phone' => '919876543210',
            'email' => 'aarav.mehta@example.com',
            'type' => 'B2B Sales',
            'product' => 'Bridal diamond necklace',
            'qty' => 1,
            'budget' => 285000,
            'estimated_value' => 285000,
            'purchase' => '',
            'territory' => 'Mumbai',
            'source' => 'Website',
            'source_id' => null,
            'campaign' => '',
            'campaign_id' => null,
            'utm_source' => '',
            'utm_medium' => '',
            'utm_campaign' => '',
            'owner' => '42',
            'owner_user_id' => 42,
            'manual_override' => false,
            'last_assignment_rule_id' => null,
            'last_assigned_at' => '',
            'status' => $status,
            'qualification_status' => 'Pending',
            'buying_intent' => '',
            'lead_score' => 0,
            'score' => 0,
            'created' => '2026-09-30 11:00:00',
            'oppId' => null,
            'origin_module' => 'sales',
            'handed_to_sales' => false,
            'sales_inquiry_lead_id' => 0,
            'handed_to_sales_at' => '',
            'crm_opportunity_id' => null,
            'qualification' => array(),
        );
    }

    private static function quotationRequest()
    {
        return array(
            'title' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'opportunity' => 'OPP-2026-0001',
            'email' => 'aarav.mehta@example.com',
            'valid' => '2026-10-31',
            'payment' => 'Advance 50 percent',
            'delivery' => 'Mumbai showroom',
            'items' => array(self::quotationLineRequest()),
        );
    }

    private static function quotationLineRequest()
    {
        return array(
            'product' => 'Bridal diamond necklace',
            'description' => 'Showroom piece for Karat Infinity Pvt Ltd.',
            'qty' => 1,
            'rate' => 125000,
            'uom' => 'Nos',
            'tax_rate' => 0,
            'tax' => 0,
        );
    }

    private static function quotationSendRequest()
    {
        return array(
            'to' => 'aarav.mehta@example.com',
            'note' => 'Please review the bridal diamond necklace quotation.',
            'kind' => 'quotation',
        );
    }

    private static function quotationReviseRequest()
    {
        return array(
            'discount_pct' => 5,
            'reason' => 'Aarav Mehta asked for a small concession before the October close.',
        );
    }

    private static function quotationAcceptRequest()
    {
        return array(
            'acceptance_mode' => 'online',
            'evidence' => 'PO-KI-2026-09',
        );
    }

    private static function emailSendRequest()
    {
        return array(
            'quote' => 'QT-2026-0001',
            'to' => 'aarav.mehta@example.com',
            'note' => 'Please review the bridal diamond necklace quotation.',
            'kind' => 'quotation',
        );
    }

    private static function returnRequest()
    {
        return array(
            'quote' => 'QT-2026-0001',
            'order' => 'SO-2026-0001',
            'reason' => 'Size did not match the showroom set.',
            'resolution' => 'credit_note',
            'condition' => 'Unused, with certificate.',
            'notes' => 'Aarav Mehta requested a credit note.',
            'items' => array(
                array(
                    'key' => 'order_item:9',
                    'qty' => 1,
                ),
            ),
        );
    }

    private static function quotationListExample()
    {
        return self::listEnvelope(array(self::quotationRecord('Draft', 125000, 0, 'R0', array())));
    }

    private static function quotationAcceptExample()
    {
        $quote = self::quotationRecord('Accepted', 125000, 0, 'R0', array());
        $quote['locked'] = true;
        $quote['accepted_at'] = '2026-09-30 12:00:00';
        $quote['acceptance_mode'] = 'online';
        $quote['acceptance_evidence'] = 'PO-KI-2026-09';
        $quote['order_id'] = 'SO-2026-0001';
        $quote['order'] = self::orderRecord();

        return array(
            'success' => true,
            'message' => 'Quotation accepted.',
            'data' => $quote,
        );
    }

    private static function quotationRejectExample()
    {
        $quote = self::quotationRecord('Rejected', 125000, 0, 'R0', array());

        return array(
            'success' => true,
            'message' => 'Quotation rejected.',
            'data' => $quote,
        );
    }

    private static function emailComposeExample()
    {
        return array(
            'success' => true,
            'message' => 'Success',
            'data' => array(
                'to' => 'aarav.mehta@example.com',
                'subject' => 'Quotation QT-2026-0001 — please review and accept',
                'kind' => 'quotation',
                'note' => 'Please review the quotation and use Accept or Reject. The quotation is updated automatically when you click Accept.',
                'html' => '<p>Quotation QT-2026-0001 for Karat Infinity Pvt Ltd. Grand total INR 125000.00.</p>',
                'quote' => self::quotationRecord('Draft', 125000, 0, 'R0', array()),
                'related' => array(
                    'opp' => 'OPP-2026-0001',
                    'inquiry' => '',
                    'quote' => 'QT-2026-0001',
                ),
                'will_create_quote' => false,
            ),
        );
    }

    private static function returnListExample()
    {
        return self::listEnvelope(array(self::returnRecord('Under Review', 'approve')));
    }

    private static function returnSavedExample($status, $next, $message)
    {
        $data = self::returnRecord($status, $next);
        $data['items'] = array(self::returnItem());
        $data['events'] = array(
            array(
                'type' => 'created',
                'from' => '',
                'to' => 'Under Review',
                'note' => 'Size did not match the showroom set.',
                'at' => '2026-09-30 12:20:00',
            ),
        );
        $data['credit_notes'] = array();

        return array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        );
    }

    private static function quotationRecord($status, $total, $discount, $version, array $versions)
    {
        return array(
            'numeric_id' => 12,
            'id' => 'QT-2026-0001',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'oppId' => 'OPP-2026-0001',
            'date' => '2026-09-30 11:40:00',
            'valid' => '2026-10-31',
            'amount' => 125000,
            'discount' => $discount,
            'tax' => 0,
            'ship' => 0,
            'total' => $total,
            'status' => $status,
            'owner' => '42',
            'version' => $version,
            'versions' => $versions,
            'locked' => false,
            'acceptance_mode' => '',
            'acceptance_evidence' => '',
            'pdf_path' => '',
            'terms' => 'Advance 50 percent',
            'payment' => 'Advance 50 percent',
            'delivery' => 'Mumbai showroom',
            'email' => 'aarav.mehta@example.com',
            'sent_at' => '',
            'viewed_at' => '',
            'accepted_at' => '',
            'approval_status' => 'Not Required',
            'customer_response' => '',
            'items' => array(self::quotationItem()),
            'order_id' => null,
        );
    }

    private static function quotationItem()
    {
        return array(
            'id' => 4,
            'product_id' => null,
            'product' => 'Bridal diamond necklace',
            'name' => 'Bridal diamond necklace',
            'sku' => '',
            'description' => 'Showroom piece for Karat Infinity Pvt Ltd.',
            'qty' => 1,
            'quantity' => 1,
            'uom' => 'Nos',
            'rate' => 125000,
            'unit_price' => 125000,
            'discount_pct' => 0,
            'discount' => 0,
            'tax_rate' => 0,
            'tax' => 0,
            'amount' => 125000,
            'line_total' => 125000,
        );
    }

    private static function salesOrderRecord($status, $delivery, $po)
    {
        return array(
            'numeric_id' => 44,
            'id' => 'SO-2026-0001',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'deal' => 'OPP-2026-0001',
            'quote' => 'QT-2026-0001',
            'po' => $po,
            'date' => '2026-09-30',
            'value' => 125000,
            'delivery' => $delivery,
            'owner' => '42',
            'status' => $status,
            'invoice' => '—',
            'paid' => 0,
            'outstanding' => 125000,
        );
    }

    private static function orderRecord()
    {
        return array(
            'numeric_id' => 44,
            'id' => 'SO-2026-0001',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'deal' => 'OPP-2026-0001',
            'quote' => 'QT-2026-0001',
            'po' => 'PO-KI-2026-09',
            'date' => '2026-09-30 12:00:00',
            'value' => 125000,
            'delivery' => '',
            'owner' => '42',
            'status' => 'Draft',
            'invoice' => '—',
            'paid' => 0,
            'outstanding' => 125000,
        );
    }

    private static function returnRecord($status, $next)
    {
        return array(
            'numeric_id' => 6,
            'id' => 'RT-2026-0001',
            'customer' => 'Karat Infinity Pvt Ltd',
            'customerId' => 'CUS-2026-0001',
            'quote' => 'QT-2026-0001',
            'quoteId' => 12,
            'order' => 'SO-2026-0001',
            'orderId' => 44,
            'invoice' => '',
            'reason' => 'Size did not match the showroom set.',
            'condition' => 'Unused, with certificate.',
            'qty' => 1,
            'amount' => 125000,
            'return_type' => 'return_credit',
            'resolution' => 'Credit Note',
            'resolution_key' => 'credit_note',
            'status' => $status,
            'next_action' => $next,
            'credit_note_no' => '',
            'credit_note_amount' => 0,
            'date' => '2026-09-30',
            'owner' => '42',
        );
    }

    private static function returnItem()
    {
        return array(
            'id' => 3,
            'product' => 'Bridal diamond necklace',
            'sku' => '',
            'sold_qty' => 1,
            'qty' => 1,
            'replacement_qty' => 0,
            'unit_price' => 125000,
            'amount' => 125000,
        );
    }
}
