<?php

namespace App\Services\APIGuide;

/**
 * CRM simulator examples for Batch 1 and Batch 2.
 *
 * Batch 1 endpoint IDs: 165-178, 184, 289, 290.
 * Batch 2 endpoint IDs: 179-183, 185-191, 244-246.
 * Batch 3 endpoint IDs: 192-210.
 * Batch 4 endpoint IDs: 211-230.
 * Batch 5 endpoint IDs: 231-243.
 * Batch 6 endpoint IDs: 247-263.
 * Batch 7 endpoint IDs: 264-288.
 * These success payloads are not one closed contract, except where a
 * later batch stores a verified example. Values are static dummies.
 * Field names come from the current CRM controllers and services.
 *
 * PHP 7.4 compatible.
 */
class CrmExamples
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

    public static function isCsvExport($endpointId)
    {
        return in_array((int) $endpointId, array(254, 255), true);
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
            || self::isBatchSeven($endpointId);
    }

    public static function isDocumented($endpointId)
    {
        return in_array((int) $endpointId, array(186, 225, 226, 230, 252, 253), true);
    }

    public static function isMultiple($endpointId)
    {
        return in_array((int) $endpointId, array(170, 177, 178, 182), true);
    }

    public static function isOpen($endpointId)
    {
        $endpointId = (int) $endpointId;
        if (!self::isGuidePage($endpointId) || self::isMultiple($endpointId) || self::isDocumented($endpointId) || self::isCsvExport($endpointId)) {
            return false;
        }

        return true;
    }

    public static function usesSimulator($endpointId)
    {
        $endpointId = (int) $endpointId;

        return self::isMultiple($endpointId) || self::isOpen($endpointId);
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
        $samples = self::requests();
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

    /**
     * Catalogue rows for CRM Batch 1 only.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function parameters()
    {
        $rows = array();
        $add = function ($endpointId, $name, $location, $type, $required, $description, $example = '', $default = '', $sort = 100) use (&$rows) {
            $rows[] = array(
                'endpoint_id' => (int) $endpointId,
                'name' => $name,
                'location' => $location,
                'data_type' => $type,
                'is_required' => $required ? 1 : 0,
                'description' => $description,
                'example_value' => $example,
                'default_value' => $default,
                'sort_order' => (int) $sort,
            );
        };

        $add(167, 'page', 'query', 'integer', false, 'Page number. Used when the Sales lead list fallback runs.', '1', '1', 10);
        $add(167, 'per_page', 'query', 'integer', false, 'Page size. Alias: limit. Used when the Sales lead list fallback runs.', '50', '50', 20);
        $add(167, 'q', 'query', 'string', false, 'Search company, contact, lead number, email, or phone. Alias: search.', 'Karat', '', 30);
        $add(167, 'status', 'query', 'string', false, 'Lead status filter.', 'Qualified', '', 40);
        $add(167, 'source', 'query', 'string', false, 'Lead source filter.', 'website', '', 50);

        $add(168, 'company', 'body', 'string', false, 'Buyer or company name. Alias: company_name. Required when contact is empty.', 'Karat Infinity Pvt Ltd', '', 10);
        $add(168, 'contact', 'body', 'string', false, 'Contact name. Alias: name. Required when company is empty.', 'Aarav Mehta', '', 20);
        $add(168, 'phone', 'body', 'string', false, 'Phone number.', '9876543210', '', 30);
        $add(168, 'email', 'body', 'string', false, 'Email address.', 'aarav.mehta@example.com', '', 40);
        $add(168, 'product', 'body', 'string', false, 'Product interest. Alias: product_interest.', 'CRM Platform', '', 50);
        $add(168, 'budget', 'body', 'number', false, 'Estimated value. Alias: estimated_value.', '125000', '0', 60);
        $add(168, 'purchase', 'body', 'string', false, 'Expected purchase date (Y-m-d). Alias: expected_purchase_date.', '2026-12-15', '', 70);
        $add(168, 'source', 'body', 'string', false, 'Lead source. Defaults to CRM when omitted.', 'website', 'CRM', 80);
        $add(168, 'territory', 'body', 'string', false, 'Territory.', 'West', '', 90);
        $add(168, 'sales_type_id', 'body', 'integer', false, 'Sales type id. Defaults to the brand default type when omitted.', '', '', 100);
        $add(168, 'owner_user_id', 'body', 'integer', false, 'Owner user id. Defaults to the signed-in user when omitted.', '1', '', 110);
        $add(168, 'campaign_id', 'body', 'integer', false, 'Campaign id. The campaign must be attributable.', '11', '', 120);
        $add(168, 'campaign', 'body', 'string', false, 'Campaign name. Alias: campaign_name. Used when campaign_id is omitted.', 'September Launch', '', 130);
        $add(168, 'source_id', 'body', 'integer', false, 'Lead source id.', '2', '', 140);
        $add(168, 'utm_source', 'body', 'string', false, 'UTM source. Stored when the column exists.', 'website', '', 150);
        $add(168, 'utm_medium', 'body', 'string', false, 'UTM medium. Stored when the column exists.', 'cpc', '', 160);
        $add(168, 'utm_campaign', 'body', 'string', false, 'UTM campaign. Stored when the column exists.', 'september-launch', '', 170);

        $add(169, 'leadId', 'path', 'string', true, 'Lead number such as LD-1001, or the numeric id.', 'LD-1001', '', 10);
        $add(169, 'criteria', 'body', 'object', false, 'Qualification score map. Known keys: contact, requirement, fit, budget, decision_maker, timeline, qty, demo, quotation, no_disqualifier. Alias: qualification.', self::criteriaJson(), '', 20);
        $add(169, 'score_pct', 'body', 'integer', false, 'Score percent. Calculated from criteria when omitted.', '74', '', 30);
        $add(169, 'min_score', 'body', 'integer', false, 'Minimum score used for the recommendation.', '70', '70', 40);
        $add(169, 'decision', 'body', 'string', false, 'qualified, unqualified, or needs more information. Alias: status.', 'qualified', '', 50);
        $add(169, 'buying_intent', 'body', 'string', false, 'Buying intent. Defaults to Confirmed when the decision is qualified.', 'Confirmed', '', 60);
        $add(169, 'unqualified_reason', 'body', 'string', false, 'Required when decision is unqualified. Alias: disqualify_reason.', '', '', 70);

        $add(170, 'leadId', 'path', 'string', true, 'Lead number such as LD-1001, or the numeric id.', 'LD-1001', '', 10);
        $add(170, 'name', 'body', 'string', false, 'Opportunity name. Defaults from the lead product and company.', 'Enterprise CRM Expansion', '', 20);
        $add(170, 'product', 'body', 'string', false, 'Product. Defaults to the lead product interest.', 'CRM Platform', '', 30);
        $add(170, 'expected_value', 'body', 'number', false, 'Expected value. Alias: amount. Defaults to the lead estimated value.', '125000', '', 40);
        $add(170, 'probability', 'body', 'integer', false, 'Win probability.', '25', '25', 50);
        $add(170, 'expected_close', 'body', 'string', false, 'Expected close date (Y-m-d). Defaults to the lead expected purchase date.', '2026-12-31', '', 60);
        $add(170, 'stage', 'body', 'string', false, 'Opening stage. Invalid values fall back to Qualification.', 'Qualification', 'Qualification', 70);
        $add(170, 'owner_user_id', 'body', 'integer', false, 'Owner user id. Defaults to the lead owner.', '1', '', 80);
        $add(170, 'notes', 'body', 'string', false, 'Opportunity notes.', 'Created from qualified lead LD-1001', '', 90);
        $add(170, 'account_id', 'body', 'integer', false, 'Existing account id. When omitted, an account is found or created from the lead company.', '301', '', 100);
        $add(170, 'force', 'body', 'boolean', false, 'Create the opportunity even when the lead is not yet qualified.', '', '', 110);

        $add(171, 'leadId', 'path', 'string', true, 'Lead number such as LD-1001, or the numeric id.', 'LD-1001', '', 10);
        $add(171, 'status', 'body', 'string', true, 'New lead status. Need Assessment is stored as Needs Assessment.', 'Needs Assessment', '', 20);
        $add(171, 'qualification_status', 'body', 'string', false, 'Optional qualification status.', 'In Progress', '', 30);

        $add(172, 'leadId', 'path', 'string', true, 'Lead number such as LD-1001, or the numeric id.', 'LD-1001', '', 10);

        $add(173, 'q', 'query', 'string', false, 'Search name, opportunity number, account, or contact. Alias: search.', 'Karat', '', 10);
        $add(173, 'status', 'query', 'string', false, 'Opportunity status filter.', 'Open', '', 20);
        $add(173, 'stage', 'query', 'string', false, 'Opportunity stage filter.', 'Qualification', '', 30);

        $add(174, 'name', 'body', 'string', true, 'Opportunity name.', 'Enterprise CRM Expansion', '', 10);
        $add(174, 'lead_id', 'body', 'integer', false, 'Related lead numeric id.', '1001', '', 20);
        $add(174, 'account_id', 'body', 'integer', false, 'Account id.', '301', '', 30);
        $add(174, 'contact_id', 'body', 'integer', false, 'Contact id.', '401', '', 40);
        $add(174, 'account_name', 'body', 'string', false, 'Account name. Alias: company.', 'Karat Infinity Pvt Ltd', '', 50);
        $add(174, 'contact_name', 'body', 'string', false, 'Contact name. Alias: contact.', 'Aarav Mehta', '', 60);
        $add(174, 'product', 'body', 'string', false, 'Product.', 'CRM Platform', '', 70);
        $add(174, 'quantity', 'body', 'number', false, 'Quantity. Alias: qty.', '1', '1', 80);
        $add(174, 'expected_value', 'body', 'number', false, 'Expected value. Alias: amount.', '125000', '0', 90);
        $add(174, 'probability', 'body', 'integer', false, 'Win probability. Alias: prob.', '20', '20', 100);
        $add(174, 'expected_close', 'body', 'string', false, 'Expected close date (Y-m-d). Alias: close.', '2026-12-31', '', 110);
        $add(174, 'stage', 'body', 'string', false, 'Opening stage. Invalid values fall back to Qualification.', 'Qualification', 'Qualification', 120);
        $add(174, 'owner_user_id', 'body', 'integer', false, 'Owner user id. Defaults to the signed-in user.', '1', '', 130);
        $add(174, 'owner_name', 'body', 'string', false, 'Owner display name.', 'Arjun Mehta', '', 140);
        $add(174, 'team_name', 'body', 'string', false, 'Team name. Alias: team.', 'Enterprise Sales', '', 150);
        $add(174, 'territory', 'body', 'string', false, 'Territory.', 'West', '', 160);
        $add(174, 'sales_type', 'body', 'string', false, 'Sales type. Alias: type.', 'B2B Sales', 'B2B Sales', 170);
        $add(174, 'source', 'body', 'string', false, 'Source.', 'website', '', 180);
        $add(174, 'campaign', 'body', 'string', false, 'Campaign name.', 'September Launch', '', 190);
        $add(174, 'campaign_id', 'body', 'integer', false, 'Campaign id.', '11', '', 200);
        $add(174, 'competitors', 'body', 'string', false, 'Competitors. Alias: competitor.', 'Contoso', '', 210);
        $add(174, 'next_step', 'body', 'string', false, 'Next step. Alias: next.', 'Discovery call', '', 220);
        $add(174, 'notes', 'body', 'string', false, 'Notes.', 'Initial qualification complete', '', 230);

        $add(175, 'opportunityId', 'path', 'string', true, 'Opportunity number such as COPP-1001, or the numeric id.', 'COPP-1001', '', 10);

        $add(176, 'opportunityId', 'path', 'string', true, 'Opportunity number such as COPP-1001, or the numeric id.', 'COPP-1001', '', 10);
        $add(176, 'stage', 'body', 'string', true, 'Open stage. Won and Lost use the win and lose APIs. Advance one open stage at a time.', 'Discovery', '', 20);
        $add(176, 'probability', 'body', 'integer', false, 'Updated win probability.', '40', '', 30);
        $add(176, 'next_step', 'body', 'string', false, 'Updated next step.', 'Confirm evaluation scope', '', 40);

        $add(177, 'opportunityId', 'path', 'string', true, 'Opportunity number such as COPP-1001, or the numeric id.', 'COPP-1001', '', 10);
        $add(177, 'won_value', 'body', 'number', false, 'Won value. Alias: final_value. Required unless the opportunity is already Won.', '125000', '', 20);
        $add(177, 'billing_contact', 'body', 'string', false, 'Billing contact stored on the Sales handoff.', 'Aarav Mehta', '', 30);
        $add(177, 'shipping_contact', 'body', 'string', false, 'Shipping contact stored on the Sales handoff.', 'Aarav Mehta', '', 40);
        $add(177, 'customer_requirement', 'body', 'string', false, 'Customer requirement stored on the Sales handoff.', 'CRM Platform for 25 users', '', 50);
        $add(177, 'expected_delivery', 'body', 'string', false, 'Expected delivery date (Y-m-d).', '2027-01-15', '', 60);
        $add(177, 'po_reference', 'body', 'string', false, 'Customer purchase-order reference stored on the handoff.', 'CUST-PO-1001', '', 70);
        $add(177, 'commercial_notes', 'body', 'string', false, 'Commercial notes stored on the handoff.', 'Won at the expected value', '', 80);

        $add(178, 'opportunityId', 'path', 'string', true, 'Opportunity number such as COPP-1002, or the numeric id.', 'COPP-1002', '', 10);
        $add(178, 'lost_reason', 'body', 'string', true, 'Lost reason. Alias: reason. Required unless the opportunity is already Lost.', 'Budget deferred', '', 20);
        $add(178, 'lost_competitor', 'body', 'string', false, 'Competitor. Alias: competitor.', 'Contoso', '', 30);
        $add(178, 'lost_notes', 'body', 'string', false, 'Lost notes. Alias: notes.', 'Revisit next quarter', '', 40);

        $add(184, 'entityType', 'path', 'string', true, 'lead, opportunity, crm_opportunity, handoff, or account.', 'lead', '', 10);
        $add(184, 'entityId', 'path', 'string', true, 'Numeric id or public reference, such as LD-1001.', 'LD-1001', '', 20);

        $add(289, 'leadId', 'path', 'integer', true, 'Numeric lead id. This route accepts digits only.', '1001', '', 10);

        $add(290, 'leadId', 'path', 'integer', true, 'Numeric lead id. This route accepts digits only.', '1001', '', 10);
        $add(290, 'criteria', 'body', 'object', false, 'Qualification score map. Known keys: contact, requirement, fit, budget, decision_maker, timeline, qty, demo, quotation, no_disqualifier. Alias: qualification.', self::criteriaJson(), '', 20);
        $add(290, 'score_pct', 'body', 'integer', false, 'Score percent. Calculated from criteria when omitted.', '74', '', 30);
        $add(290, 'min_score', 'body', 'integer', false, 'Minimum score used for the recommendation.', '70', '70', 40);
        $add(290, 'decision', 'body', 'string', false, 'qualified, unqualified, or needs more information. Alias: status.', 'qualified', '', 50);
        $add(290, 'buying_intent', 'body', 'string', false, 'Buying intent. Defaults to Confirmed when the decision is qualified.', 'Confirmed', '', 60);
        $add(290, 'unqualified_reason', 'body', 'string', false, 'Required when decision is unqualified. Alias: disqualify_reason.', '', '', 70);

        return $rows;
    }

    public static function csvExample($endpointId)
    {
        if (!self::isCsvExport($endpointId)) {
            return '';
        }

        $lines = array('stage,lead_count,pct_of_total,average_days_in_stage,average_days_in_stage_note,estimated_value');
        foreach (self::funnelStages() as $stage) {
            $count = $stage === 'Qualified' ? 1 : 0;
            $pct = $stage === 'Qualified' ? 100 : 0;
            $value = $stage === 'Qualified' ? 125000 : 0;
            $lines[] = $stage . ',' . $count . ',' . $pct . ',,Unavailable without stage-history timestamps,' . $value;
        }

        return implode("\n", $lines) . "\n";
    }

    public static function batchSevenIds()
    {
        $ids = array();
        for ($id = 264; $id <= 288; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function batchSixIds()
    {
        $ids = array();
        for ($id = 247; $id <= 263; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function batchFiveIds()
    {
        $ids = array();
        for ($id = 231; $id <= 243; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function batchFourIds()
    {
        $ids = array();
        for ($id = 211; $id <= 230; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function batchThreeIds()
    {
        $ids = array();
        for ($id = 192; $id <= 210; $id++) {
            $ids[] = $id;
        }

        return $ids;
    }

    public static function batchTwoIds()
    {
        return array(
            179, 180, 181, 182, 183,
            185, 186, 187, 188, 189, 190, 191,
            244, 245, 246,
        );
    }

    public static function batchOneIds()
    {
        return array(
            165, 166, 167, 168, 169, 170, 171, 172, 173, 174, 175, 176, 177, 178,
            184, 289, 290,
        );
    }

    private static function criteriaJson()
    {
        $encoded = json_encode(self::criteria());

        return $encoded !== false ? $encoded : '{}';
    }

    private static function criteria()
    {
        return array(
            'contact' => true,
            'requirement' => true,
            'fit' => true,
            'budget' => true,
            'decision_maker' => true,
            'timeline' => true,
            'qty' => false,
            'demo' => false,
            'quotation' => false,
            'no_disqualifier' => true,
        );
    }

    private static function webhookExampleRequest()
    {
        return array(
            'object' => 'whatsapp_business_account',
            'entry' => array(
                array(
                    'id' => '1234567890',
                    'changes' => array(
                        array(
                            'field' => 'messages',
                            'value' => array(
                                'messages' => array(
                                    array(
                                        'id' => 'wamid.example',
                                        'from' => '919876543210',
                                        'type' => 'text',
                                        'text' => array(
                                            'body' => 'Please share the September proposal.',
                                        ),
                                    ),
                                ),
                            ),
                        ),
                    ),
                ),
            ),
        );
    }

    private static function requests()
    {
        return array(
            169 => array(
                'criteria' => self::criteria(),
                'score_pct' => 74,
                'min_score' => 70,
                'decision' => 'qualified',
                'buying_intent' => 'Confirmed',
            ),
            290 => array(
                'criteria' => self::criteria(),
                'score_pct' => 74,
                'min_score' => 70,
                'decision' => 'qualified',
                'buying_intent' => 'Confirmed',
            ),
            220 => self::webhookExampleRequest(),
            234 => array(
                'direction' => 'Outbound',
                'channel' => 'whatsapp',
                'template_id' => 1,
                'variables' => array(
                    'contact_name' => 'Aarav Mehta',
                    'company_name' => 'Karat Infinity Pvt Ltd',
                    'owner_name' => 'Arjun Mehta',
                ),
                'metadata' => array(
                    'thread_no' => 'THR-2026-0001',
                ),
            ),
            249 => self::savedReportCreateRequest(),
            250 => self::savedReportUpdateRequest(),
            251 => self::savedReportUpdateRequest(),
            255 => array(
                'period' => 'this_month',
                'owner_user_id' => 1,
            ),
            258 => self::savedReportCreateRequest(),
            263 => array(
                'settings' => array(
                    'owner_user_id' => 1,
                ),
            ),
            265 => self::assignmentRequest(),
            267 => self::assignmentRequest(),
            268 => self::assignmentRequest(),
            271 => self::ruleTestRequest(),
            274 => self::automationRequest(),
            276 => self::automationRequest(),
            277 => self::automationRequest(),
            280 => self::ruleTestRequest(),
            284 => self::slaRequest(),
            285 => self::slaRequest(),
            286 => self::slaRequest(),
        );
    }

    private static function samples()
    {
        return array(
            165 => self::wrap('CRM context loaded.', self::contextData()),
            166 => self::wrap('Success', self::dashboardData()),
            167 => self::wrap('Success', array(
                'items' => array(self::leadDto(false)),
                'total' => 1,
            )),
            168 => self::wrap('CRM lead created.', self::createdLeadDto()),
            169 => self::wrap('Lead qualification saved.', self::qualificationDto()),
            170 => self::wrap('CRM opportunity created.', self::createdOpportunityDto()),
            171 => self::wrap('Lead status updated.', self::statusLeadDto()),
            172 => self::wrap('Success', self::leadDto(true)),
            173 => self::wrap('Success', array(
                'items' => array(self::opportunityDto('Qualification', 'Open', 20, 25000)),
                'total' => 1,
                'stages' => array(
                    'Qualification',
                    'Discovery',
                    'Demo',
                    'Evaluation',
                    'Proposal Requested',
                    'Negotiation',
                    'Decision',
                    'Won',
                    'Lost',
                ),
            )),
            174 => self::wrap('Opportunity created.', self::opportunityDetail('Qualification', 'Open', 20, 25000, false)),
            175 => self::wrap('Success', self::opportunityDetail('Qualification', 'Open', 20, 25000, true)),
            176 => self::wrap('Stage updated.', self::opportunityDetail('Discovery', 'Open', 40, 50000, false)),
            177 => self::wrap('Opportunity won · Sales handoff created.', self::wonOpportunityDto()),
            178 => self::wrap('Opportunity marked Lost.', self::lostOpportunityDto()),
            184 => self::wrap('Success', array(
                'items' => array(self::timelineEvent()),
                'total' => 1,
                'entity_type' => 'lead',
                'entity_id' => 1001,
            )),
            289 => self::wrap('Success', self::qualificationDto()),
            290 => self::wrap('Qualification saved.', self::qualificationDto()),
            179 => self::wrap('Success', array(
                'items' => array(self::handoffDto('Pending', false)),
                'total' => 1,
            )),
            180 => self::wrap('Handoff created.', self::handoffDto('Pending', false)),
            181 => self::wrap('Success', self::handoffDto('Pending', false)),
            182 => self::wrap('Handoff accepted · Sales deal linked.', self::acceptedHandoffDto()),
            183 => self::wrap('Handoff rejected.', self::rejectedHandoffDto()),
            185 => self::wrap('Success', array(
                'items' => array(self::accountRow()),
                'total' => 1,
            )),
            187 => self::wrap('Success', self::accountRow()),
            188 => self::wrap('Success', array(
                'items' => array(self::contactRow()),
                'total' => 1,
            )),
            189 => self::wrap('Success', self::contactRow()),
            190 => self::wrap('Success', array(
                'items' => array(self::activityDto()),
                'total' => 1,
                'page' => 1,
                'per_page' => 50,
            )),
            191 => self::wrap('Activity logged.', self::activityDto()),
            244 => self::wrap('Success', array(
                'items' => array(array(
                    'id' => 1,
                    'account_no' => 'ACC-1',
                    'name' => 'Karat Infinity Pvt Ltd',
                    'status' => 'Active',
                    'type' => 'Prospect',
                )),
                'total' => 1,
            )),
            245 => self::wrap('Success', self::customer360('lead')),
            246 => self::wrap('Success', self::customer360('account')),
            192 => self::wrap('Success', array(
                'items' => array(self::campaignListRow('Active', 80000, '')),
                'total' => 1,
                'page' => 1,
                'per_page' => 50,
            )),
            193 => self::wrap('Campaign created.', self::campaignSummary(12, 'CMP-1002', 'September Launch', 'Draft', 0, '', '2026-09-01', '2026-09-30')),
            194 => self::wrap('Campaign status updated.', self::campaignSummary(11, 'CMP-1001', 'September Launch', 'Paused', 80000, '', '2026-09-01', '2026-10-31')),
            195 => self::wrap('Campaign cloned.', self::campaignSummary(13, 'CMP-1003', 'September Launch West', 'Draft', 0, '', '2026-09-01', '2026-10-31')),
            196 => self::wrap('Success', array(
                'items' => array(self::campaignLeadItem()),
                'total' => 1,
            )),
            197 => self::wrap('Success', self::campaignFunnel()),
            198 => self::wrap('Success', self::campaignRevenue()),
            199 => self::wrap('Success', self::campaignAttribution()),
            200 => self::wrap('Success', array('metrics' => self::campaignMetrics(80000))),
            201 => self::wrap('Success', self::campaignSummary(11, 'CMP-1001', 'September Launch', 'Active', 80000, '', '2026-09-01', '2026-10-31')),
            202 => self::wrap('Campaign updated.', self::campaignSummary(11, 'CMP-1001', 'September Launch', 'Active', 90000, 'West territory push', '2026-09-01', '2026-10-31')),
            203 => self::wrap('Campaign updated.', self::campaignSummary(11, 'CMP-1001', 'September Launch', 'Active', 90000, 'West territory push', '2026-09-01', '2026-10-31')),
            204 => self::wrap('Success', array(
                'items' => array(self::leadSourceMetrics()),
                'total' => 1,
            )),
            205 => self::wrap('Success', array(
                'items' => array(self::leadDto(false)),
                'total' => 1,
            )),
            206 => self::wrap('Success', array(
                'items' => array(self::campaignListRow('Active', 80000, '')),
                'total' => 1,
            )),
            207 => self::wrap('Success', self::leadSourceConversion()),
            208 => self::wrap('Success', self::leadSourceValue()),
            209 => self::wrap('Success', array(
                'granularity' => 'week',
                'points' => array(array(
                    'period' => '2026-W40',
                    'leads' => 1,
                    'qualified' => 1,
                    'opportunities' => 1,
                    'won' => 0,
                    'value' => 0,
                )),
            )),
            210 => self::wrap('Success', self::leadSourceDetail()),
            211 => self::wrap('Success', array(
                'items' => array(self::leadSourceMetrics()),
                'total' => 1,
            )),
            212 => self::wrap('Success', array(
                'items' => array(self::leadDto(false)),
                'total' => 1,
            )),
            213 => self::wrap('Success', array(
                'items' => array(self::campaignListRow('Active', 80000, '')),
                'total' => 1,
            )),
            214 => self::wrap('Success', self::leadSourceConversion()),
            215 => self::wrap('Success', self::leadSourceValue()),
            216 => self::wrap('Success', array(
                'granularity' => 'week',
                'points' => array(array(
                    'period' => '2026-W40',
                    'leads' => 1,
                    'qualified' => 1,
                    'opportunities' => 1,
                    'won' => 0,
                    'value' => 0,
                )),
            )),
            217 => self::wrap('Success', self::leadSourceDetail()),
            218 => self::wrap('Success', array('items' => self::providerStatuses())),
            219 => self::wrap('Success', array(
                'ok' => false,
                'message' => 'WhatsApp Business is Not Connected. Credentials / OAuth are required before live send.',
                'details' => array('status' => 'Not Connected'),
            )),
            220 => self::wrap('Success', array(
                'duplicate' => true,
                'message' => array(
                    'id' => 5011,
                    'conversation_id' => 4011,
                    'direction' => 'Inbound',
                    'channel' => 'whatsapp',
                    'message_type' => 'Text',
                    'sender_name' => 'Aarav Mehta',
                    'sender_address' => '9876543210',
                    'body_text' => 'Please share the September proposal.',
                    'body' => 'Please share the September proposal.',
                    'subject' => '',
                    'external_message_id' => 'wamid.1001',
                    'provider_status' => '',
                    'sent_at' => '2026-09-29 15:10:00',
                    'created_by' => null,
                    'is_internal' => false,
                ),
            )),
            221 => self::wrap('Success', array(
                'items' => array(self::templateDto(1, 'TPL-2026-0001', 'Active')),
                'total' => 1,
            )),
            222 => self::wrap('Template saved.', self::templateDto(2, 'TPL-2026-0002', 'Active')),
            223 => self::wrap('Template updated.', self::templateDto(1, 'TPL-2026-0001', 'Active')),
            224 => self::wrap('Template updated.', self::templateDto(1, 'TPL-2026-0001', 'Active')),
            227 => self::wrap('Success', array(
                'items' => array(self::templateDto(1, 'TPL-2026-0001', 'Active')),
                'total' => 1,
            )),
            228 => self::wrap('Template saved.', self::templateDto(2, 'TPL-2026-0002', 'Active')),
            229 => self::wrap('Template updated.', self::templateDto(1, 'TPL-2026-0001', 'Active')),
            231 => self::wrap('Success', array(
                'items' => array(self::conversationDto('Open', 1)),
                'total' => 1,
                'pagination' => array(
                    'page' => 1,
                    'per_page' => 50,
                    'total' => 1,
                    'total_pages' => 1,
                ),
                'providers' => self::providerStatuses(),
            )),
            232 => self::wrap('Conversation created.', self::conversationDetail('Open', 1)),
            233 => self::wrap('Success', array(
                'items' => array(self::conversationMessage(5011, 'Inbound', 'Text', 'Please share the September proposal.', false)),
                'total' => 1,
            )),
            234 => self::wrap('Message saved.', self::conversationMessage(5012, 'Outbound', 'Text', 'Hello Aarav Mehta, this is Arjun Mehta from Karat Infinity Pvt Ltd.', false)),
            235 => self::wrap('Internal note added.', self::conversationMessage(5013, 'Internal', 'Internal Note', 'Confirm stakeholders before the call.', true)),
            236 => self::wrap('Assigned.', self::conversationDetail('Open', 1)),
            237 => self::wrap('Status updated.', self::conversationDetail('Pending', 1)),
            238 => self::wrap('Linked.', self::conversationDetail('Open', 1)),
            239 => self::wrap('Lead created and linked.', array(
                'conversation' => self::conversationDetail('Open', 1),
                'lead' => self::leadDto(false),
                'already_linked' => false,
            )),
            240 => self::wrap('Activity created.', array(
                'activity' => self::activityDto(),
                'conversation' => self::conversationDetail('Open', 1),
            )),
            241 => self::wrap('Success', self::conversationDetail('Open', 0)),
            242 => self::wrap('Success', array(
                'matches' => array(array(
                    'entity_type' => 'contact',
                    'entity_id' => 401,
                    'label' => 'Aarav Mehta',
                    'email' => 'aarav.mehta@example.com',
                    'phone' => '9876543210',
                )),
            )),
            243 => self::wrap('Success', self::conversationDetail('Open', 1)),
            247 => self::wrap('Success', self::reportCatalog()),
            248 => self::wrap('Success', array(
                'items' => array(self::savedReportDto(1, false)),
                'total' => 1,
            )),
            249 => self::wrap('Report saved.', self::savedReportDto(11, false)),
            250 => self::wrap('Saved report updated.', self::savedReportDto(1, true)),
            251 => self::wrap('Saved report updated.', self::savedReportDto(1, true)),
            256 => self::wrap('Success', self::leadFunnelRun()),
            257 => self::wrap('Success', self::reportCatalog()),
            258 => self::wrap('Report saved.', self::savedReportDto(11, false)),
            259 => self::wrap('Success', array(
                'items' => self::integrationCatalog(),
                'total' => 8,
            )),
            260 => self::wrap('Connected.', self::integrationRow(1, 'facebook', 'Facebook', 1, 'Facebook Page', 12, 'Healthy', '2026-09-29 15:06:00')),
            261 => self::wrap('Disconnected.', self::integrationRow(1, 'facebook', 'Facebook', 0, 'Facebook Page', 12, '—', '2026-09-29 15:06:00')),
            262 => self::wrap('Success', array(
                'section' => 'general',
                'settings' => array(
                    'owner_user_id' => 1,
                ),
            )),
            263 => self::wrap('Settings saved.', array(
                'section' => 'general',
                'settings' => array(
                    'owner_user_id' => 1,
                ),
            )),
            264 => self::wrap('Success', array(
                'items' => array(self::assignmentDto(1, true, 'West website leads')),
                'total' => 1,
            )),
            265 => self::wrap('Assignment rule saved.', self::assignmentDto(1, true, 'West website leads')),
            266 => self::wrap('Success', self::assignmentDto(1, true, 'West website leads')),
            267 => self::wrap('Updated.', self::assignmentDto(1, true, 'West website leads')),
            268 => self::wrap('Updated.', self::assignmentDto(1, true, 'West website leads')),
            269 => self::wrap('Success', self::assignmentDto(1, true, 'West website leads')),
            270 => self::wrap('Success', self::assignmentDto(1, false, 'West website leads')),
            271 => self::wrap('Success', self::assignmentTestResult()),
            272 => self::wrap('Cloned.', self::assignmentDto(2, false, 'West website leads (Copy)', 'ASG-2026-0002')),
            273 => self::wrap('Success', array(
                'items' => array(self::automationDto(1, true, 'West lead follow-up')),
                'total' => 1,
            )),
            274 => self::wrap('Automation rule saved.', self::automationDto(1, true, 'West lead follow-up')),
            275 => self::wrap('Success', self::automationDto(1, true, 'West lead follow-up')),
            276 => self::wrap('Updated.', self::automationDto(1, true, 'West lead follow-up')),
            277 => self::wrap('Updated.', self::automationDto(1, true, 'West lead follow-up')),
            278 => self::wrap('Success', self::automationDto(1, true, 'West lead follow-up')),
            279 => self::wrap('Success', self::automationDto(1, false, 'West lead follow-up')),
            280 => self::wrap('Success', self::automationTestResult()),
            281 => self::wrap('Cloned.', self::automationDto(2, false, 'West lead follow-up (Copy)', 'AUTO-2026-0002')),
            282 => self::wrap('Success', array(
                'items' => array(self::executionRow()),
                'total' => 1,
            )),
            283 => self::wrap('Success', array(
                'items' => array(self::slaDto(1, true)),
                'total' => 1,
            )),
            284 => self::wrap('SLA rule saved.', self::slaDto(1, true)),
            285 => self::wrap('Updated.', self::slaDto(1, true)),
            286 => self::wrap('Updated.', self::slaDto(1, true)),
            287 => self::wrap('Success', self::slaDto(1, true)),
            288 => self::wrap('Success', self::slaDto(1, false)),
        );
    }

    private static function wrap($message, array $data)
    {
        return array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        );
    }

    private static function contextData()
    {
        return array(
            'can_access' => true,
            'can_login' => true,
            'status' => 'active',
            'deny_reason' => '',
            'company_id' => 1,
            'brand_id' => 1,
            'branch_id' => 1,
            'brand_name' => 'Karat Infinity',
            'brand_code' => 'KARAT',
            'brand_logo_url' => '',
            'user_id' => 1,
            'erp_user_id' => 1,
            'external_user_id' => 1,
            'display_name' => 'Arjun Mehta',
            'email' => 'arjun.mehta@example.com',
            'is_admin' => false,
            'erp_can_access' => true,
            'role_name' => 'Sales User',
            'role_key' => 'sales_executive',
            'role_keys' => array('sales_executive'),
            'roles' => array(array(
                'code' => 'sales_executive',
                'name' => 'Sales User',
            )),
            'access_level' => 'user',
            'access_scope' => 'own',
            'standalone' => true,
            'permissions' => array(
                'leads.view' => true,
                'leads.create' => true,
                'leads.edit' => true,
            ),
            'profile_photo_url' => '',
            'hrms_brand_id' => 1,
            'module_key' => 'crm',
            'module_code' => 'CRM',
            'modules' => array(
                'sales' => true,
                'crm' => true,
                'home' => true,
            ),
            'demo_mode' => false,
            'team_ids' => array(1),
            'territories' => array('West'),
            'integrations' => array(
                'hrms' => true,
                'crm' => true,
                'inventory' => false,
                'finance' => false,
                'manufacturing' => false,
                'procurement' => false,
                'dms' => false,
            ),
            'module' => 'crm',
        );
    }

    private static function dashboardData()
    {
        return array(
            'kpis' => array(
                'leads_generated' => 1,
                'qualified_leads' => 1,
                'sent_to_sales' => 0,
                'qualification_pct' => 100,
                'followups_due' => 0,
                'by_status' => array(
                    'Qualified' => 1,
                ),
            ),
            'sources' => array(self::sourceMetric()),
            'campaigns' => array(array(
                'id' => 11,
                'campaign_no' => 'CMP-1001',
                'name' => 'September Launch',
                'status' => 'Active',
            )),
            'top_lead_sources' => array(self::sourceMetric()),
            'top_campaigns' => array(array(
                'id' => 11,
                'campaign_no' => 'CMP-1001',
                'name' => 'September Launch',
                'status' => 'Active',
            )),
            'recent_leads' => array(array(
                'id' => 1001,
                'lead_no' => 'LD-1001',
                'name' => 'Aarav Mehta',
                'company_name' => 'Karat Infinity Pvt Ltd',
                'email' => 'aarav.mehta@example.com',
                'phone' => '9876543210',
                'status' => 'Qualified',
                'source' => 'website',
                'estimated_value' => 125000,
                'origin_module' => 'crm',
            )),
            'module' => 'crm',
        );
    }

    private static function sourceMetric()
    {
        return array(
            'id' => 2,
            'code' => 'website',
            'name' => 'website',
            'channel_group' => 'digital',
            'status' => 'Active',
            'leads' => 1,
            'qualified' => 1,
            'crm_opportunities' => 1,
            'won' => 0,
            'lead_to_qualified_rate' => 100,
            'lead_to_won_rate' => 0,
            'pipeline_value' => 125000,
            'won_crm_value' => 0,
            'sales_deal_value' => 0,
            'confirmed_sales_value' => null,
            'average_lead_score' => 74,
            'average_opportunity_value' => 125000,
            'average_crm_cycle_days' => null,
            'cpl' => null,
            'cac' => null,
        );
    }

    private static function createdLeadDto()
    {
        $dto = self::leadDto(false);
        $dto['status'] = 'New';
        $dto['qualification_status'] = 'Pending';
        $dto['lead_score'] = 0;
        $dto['score'] = 0;
        $dto['qualification'] = array();
        $dto['buying_intent'] = '';

        return $dto;
    }

    private static function statusLeadDto()
    {
        $dto = self::leadDto(false);
        $dto['status'] = 'Needs Assessment';
        $dto['qualification_status'] = 'In Progress';

        return $dto;
    }

    private static function leadDto($withTimeline)
    {
        $dto = array(
            'numeric_id' => 1001,
            'id' => 'LD-1001',
            'company' => 'Karat Infinity Pvt Ltd',
            'contact' => 'Aarav Mehta',
            'phone' => '9876543210',
            'email' => 'aarav.mehta@example.com',
            'type' => 'B2B Sales',
            'product' => 'CRM Platform',
            'qty' => 1,
            'budget' => 125000,
            'estimated_value' => 125000,
            'purchase' => '2026-12-15',
            'territory' => 'West',
            'source' => 'website',
            'source_id' => 2,
            'campaign' => 'September Launch',
            'campaign_id' => 11,
            'utm_source' => 'website',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'september-launch',
            'owner' => '1',
            'owner_user_id' => 1,
            'manual_override' => false,
            'last_assignment_rule_id' => null,
            'last_assigned_at' => '',
            'status' => 'Qualified',
            'qualification_status' => 'Qualified',
            'buying_intent' => 'Confirmed',
            'lead_score' => 74,
            'score' => 74,
            'created' => '2026-09-01 09:00:00',
            'oppId' => null,
            'origin_module' => 'crm',
            'handed_to_sales' => false,
            'sales_inquiry_lead_id' => 0,
            'handed_to_sales_at' => '',
            'crm_opportunity_id' => null,
            'qualification' => self::criteria(),
        );
        if ($withTimeline) {
            $dto['timeline'] = array(self::timelineEvent());
        }

        return $dto;
    }

    private static function qualificationDto()
    {
        return array(
            'lead_id' => 1001,
            'score_pct' => 74,
            'status' => 'Qualified',
            'buying_intent' => 'Confirmed',
            'criteria' => self::criteria(),
            'min_score' => 70,
            'recommendation' => 'Qualified',
            'id' => 15,
        );
    }

    private static function createdOpportunityDto()
    {
        $dto = self::opportunityDetail('Qualification', 'Open', 25, 31250, true);
        $dto['account'] = array(
            'id' => 301,
            'account_no' => 'ACC-301',
            'name' => 'Karat Infinity Pvt Ltd',
            'account_type' => 'Prospect',
            'phone' => '9876543210',
            'email' => 'aarav.mehta@example.com',
            'territory' => 'West',
            'source_lead_id' => 1001,
            'owner_user_id' => 1,
            'status' => 'Active',
            'origin_module' => 'crm',
        );
        $dto['contact'] = array(
            'id' => 401,
            'contact_no' => 'CON-401',
            'account_id' => 301,
            'first_name' => 'Aarav',
            'last_name' => 'Mehta',
            'name' => 'Aarav Mehta',
            'email' => 'aarav.mehta@example.com',
            'phone' => '9876543210',
            'mobile' => '9876543210',
            'is_primary' => 1,
            'source_lead_id' => 1001,
            'owner_user_id' => 1,
            'status' => 'Active',
        );
        $dto['conversion'] = array(
            'status' => 'created',
            'lead_id' => 1001,
        );

        return $dto;
    }

    private static function wonOpportunityDto()
    {
        $dto = self::opportunityDetail('Won', 'Won', 100, 125000, true);
        $dto['offer'] = 125000;
        $dto['sales_handoff_id'] = 81;
        $dto['handoff'] = array(
            'id' => 81,
            'handoff_no' => 'HO-1001',
            'opportunity_id' => 501,
            'account_id' => 301,
            'contact_id' => 401,
            'lead_id' => 1001,
            'final_value' => 125000,
            'quantity' => 1,
            'status' => 'Pending',
            'sales_record_id' => null,
            'sales_record_type' => null,
            'sales_record_ref' => null,
            'billing_contact' => 'Aarav Mehta',
            'po_reference' => 'CUST-PO-1001',
            'commercial_notes' => 'Won at the expected value',
            'reject_reason' => '',
            'accepted_at' => '',
            'created_at' => '2026-09-29 10:30:00',
            'open_in_sales' => null,
        );

        return $dto;
    }

    private static function lostOpportunityDto()
    {
        $dto = self::opportunityDetail('Lost', 'Lost', 0, 0, true);
        $dto['id'] = 'COPP-1002';
        $dto['numeric_id'] = 502;
        $dto['offer'] = 125000;
        $dto['lost_reason'] = 'Budget deferred';
        $dto['crmLeadId'] = '1002';

        return $dto;
    }

    private static function opportunityDto($stage, $status, $probability, $expectedRevenue)
    {
        $won = $status === 'Won';
        $id = $status === 'Lost' ? 'COPP-1002' : 'COPP-1001';
        $numericId = $status === 'Lost' ? 502 : 501;
        $leadId = $status === 'Lost' ? '1002' : '1001';

        return array(
            'id' => $id,
            'numeric_id' => $numericId,
            'name' => 'Enterprise CRM Expansion',
            'company' => 'Karat Infinity Pvt Ltd',
            'account_id' => 301,
            'contact' => 'Aarav Mehta',
            'contact_id' => 401,
            'crmLeadId' => $leadId,
            'product' => 'CRM Platform',
            'qty' => 1,
            'amount' => 125000,
            'offer' => $won ? 125000 : 125000,
            'prob' => $probability,
            'expected_revenue' => $expectedRevenue,
            'close' => '2026-12-31',
            'stage' => $stage,
            'status' => $status,
            'owner' => 'Arjun Mehta',
            'team' => 'Enterprise Sales',
            'territory' => 'West',
            'type' => 'B2B Sales',
            'source' => 'website',
            'campaign' => 'September Launch',
            'campaign_id' => 11,
            'competitor' => 'Contoso',
            'next' => $stage === 'Discovery' ? 'Confirm evaluation scope' : 'Discovery call',
            'notes' => 'Initial qualification complete',
            'lost_reason' => $status === 'Lost' ? 'Budget deferred' : '',
            'sales_handoff_id' => $won ? 81 : 0,
            'origin_module' => 'crm',
            'created' => '2026-09-29 10:00:00',
        );
    }

    private static function opportunityDetail($stage, $status, $probability, $expectedRevenue, $withTimeline)
    {
        $dto = self::opportunityDto($stage, $status, $probability, $expectedRevenue);
        if ($withTimeline) {
            $event = 'created';
            $detail = 'Opportunity created: Enterprise CRM Expansion';
            if ($stage === 'Discovery') {
                $event = 'stage';
                $detail = 'Stage Qualification → Discovery';
            } elseif ($status === 'Won') {
                $event = 'won';
                $detail = 'Opportunity marked Won · value 125000';
            } elseif ($status === 'Lost') {
                $event = 'lost';
                $detail = 'Opportunity Lost · Budget deferred';
            }
            $dto['timeline'] = array(array(
                'id' => 901,
                'when' => '2026-09-29 10:30:00',
                'event' => $event,
                'detail' => $detail,
                'actor' => 'Arjun Mehta',
                'meta' => array(),
            ));
        }

        return $dto;
    }

    private static function timelineEvent()
    {
        return array(
            'id' => 901,
            'when' => '2026-09-29 10:30:00',
            'event' => 'qualification',
            'detail' => 'Qualification Qualified · score 74%',
            'actor' => 'Arjun Mehta',
            'meta' => array(
                'score' => 74,
                'status' => 'Qualified',
            ),
        );
    }

    private static function handoffDto($status, $accepted)
    {
        return array(
            'id' => 1,
            'handoff_no' => 'HO-1001',
            'opportunity_id' => 501,
            'account_id' => 301,
            'contact_id' => 401,
            'lead_id' => 1001,
            'final_value' => 125000,
            'quantity' => 1,
            'status' => $status,
            'sales_record_id' => $accepted ? 8101 : null,
            'sales_record_type' => $accepted ? 'deal' : null,
            'sales_record_ref' => $accepted ? 'OPP-8101' : null,
            'billing_contact' => 'Aarav Mehta',
            'po_reference' => 'CUST-PO-1001',
            'commercial_notes' => 'Annual subscription, net 30',
            'reject_reason' => '',
            'accepted_at' => $accepted ? '2026-09-29 16:00:00' : null,
            'created_at' => '2026-09-29 14:00:00',
            'open_in_sales' => $accepted ? '#sales/opportunities/OPP-8101' : '',
        );
    }

    private static function acceptedHandoffDto()
    {
        $dto = self::handoffDto('Accepted', true);
        $dto['already_accepted'] = false;
        $dto['success'] = true;
        $dto['sales_deal'] = array(
            'numeric_id' => 8101,
            'id' => 'OPP-8101',
            'name' => 'Enterprise CRM Expansion',
            'status' => 'Open',
        );

        return $dto;
    }

    private static function rejectedHandoffDto()
    {
        $dto = self::handoffDto('Rejected', false);
        $dto['reject_reason'] = 'Commercial terms not agreed';

        return $dto;
    }

    private static function accountRow()
    {
        return array(
            'id' => 1,
            'account_no' => 'ACC-1',
            'name' => 'Karat Infinity Pvt Ltd',
            'account_type' => 'Prospect',
            'phone' => '9876543210',
            'email' => 'aarav.mehta@example.com',
            'territory' => 'West',
            'status' => 'Active',
            'origin_module' => 'crm',
        );
    }

    private static function contactRow()
    {
        return array(
            'id' => 1,
            'account_id' => 1,
            'name' => 'Aarav Mehta',
            'email' => 'aarav.mehta@example.com',
            'phone' => '9876543210',
            'status' => 'Active',
        );
    }

    private static function activityDto()
    {
        return array(
            'numeric_id' => 701,
            'id' => 'ACT-1001',
            'name' => 'Discovery call with Aarav Mehta',
            'subject' => 'Discovery call with Aarav Mehta',
            'type' => 'Call',
            'type_key' => 'call',
            'related' => 'COPP-1001',
            'relatedType' => 'CRM Opportunity',
            'related_entity_type' => 'crm_opportunity',
            'related_entity_id' => 501,
            'owner' => '1',
            'due' => '2026-09-29 15:00:00',
            'when' => '2026-09-29 15:00:00',
            'priority' => 'Medium',
            'status' => 'Scheduled',
            'notes' => 'Confirm evaluation scope and stakeholders',
            'outcome' => '',
            'checkin' => '',
        );
    }

    private static function customer360($mode)
    {
        if ($mode === 'lead') {
            $account = self::accountRow();
            $account['id'] = 301;
            $account['account_no'] = 'ACC-301';
            $contact = self::contactRow();
            $contact['id'] = 401;
            $contact['account_id'] = 301;
            $opportunity = self::opportunityDto('Qualification', 'Open', 20, 25000);
            $opportunity['handoff'] = self::handoffDto('Pending', false);
            $handoffs = array(self::handoffDto('Pending', false));
            $lead = self::leadDto(false);
            $summary = array(
                'contacts' => 1,
                'open_opps' => 1,
                'won_opps' => 0,
                'won_value' => 0,
                'handoffs_pending' => 1,
                'handoffs_accepted' => 0,
                'open_in_sales' => null,
                'communications' => array(
                    'items' => array(),
                    'open_count' => 0,
                    'unread_count' => 0,
                    'href' => '#crm/communications?account_id=301',
                ),
            );
        } else {
            $account = self::accountRow();
            $contact = self::contactRow();
            $opportunity = array(
                'id' => 'COPP-1003',
                'numeric_id' => 503,
                'name' => 'Karat showroom rollout',
                'company' => 'Karat Infinity Pvt Ltd',
                'account_id' => 1,
                'contact_id' => 1,
                'stage' => 'Discovery',
                'status' => 'Open',
                'amount' => 48000,
            );
            $handoffs = array();
            $lead = null;
            $summary = array(
                'contacts' => 1,
                'open_opps' => 1,
                'won_opps' => 0,
                'won_value' => 0,
                'handoffs_pending' => 0,
                'handoffs_accepted' => 0,
                'open_in_sales' => null,
                'communications' => array(
                    'items' => array(),
                    'open_count' => 0,
                    'unread_count' => 0,
                    'href' => '#crm/communications?account_id=1',
                ),
            );
        }

        return array(
            'label' => 'Prospect 360',
            'is_customer' => false,
            'handoff_accepted' => false,
            'mode' => $mode,
            'account' => $account,
            'lead' => $lead,
            'contacts' => array($contact),
            'opportunities' => array($opportunity),
            'handoffs' => $handoffs,
            'summary' => $summary,
            'timeline' => array(array(
                'id' => 901,
                'when' => '2026-09-29 10:30:00',
                'event' => 'qualification',
                'detail' => 'Qualification Qualified · score 74%',
                'actor' => 'Arjun Mehta',
            )),
        );
    }

    private static function campaignBase($id, $no, $name, $status, $spend, $notes, $start, $end)
    {
        return array(
            'id' => (int) $id,
            'campaign_no' => $no,
            'name' => $name,
            'campaign_type' => 'Digital',
            'channel' => 'Website',
            'owner_user_id' => 1,
            'owner' => 'Arjun Mehta',
            'status' => $status,
            'start_date' => $start,
            'end_date' => $end,
            'budget' => 250000,
            'actual_spend' => (float) $spend,
            'currency' => 'INR',
            'target_audience' => 'Jewellery retailers',
            'target_industry' => 'Retail',
            'territory' => 'West',
            'product_group' => 'CRM Platform',
            'description' => 'September acquisition campaign',
            'utm_source' => 'website',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'september-launch',
            'external_ref' => '',
            'notes' => $notes,
            'created_at' => '2026-09-01 09:00:00',
            'updated_at' => '2026-09-29 14:00:00',
        );
    }

    private static function campaignMetrics($spend)
    {
        $spend = (float) $spend;
        $leads = $spend > 0 ? 1 : 0;
        $qualified = $leads;
        $opps = $leads;
        $pipeline = $leads ? 125000 : 0;
        $cpl = $leads > 0 ? round($spend / $leads, 2) : null;

        return array(
            'leads' => $leads,
            'qualified_leads' => $qualified,
            'crm_opportunities' => $opps,
            'won_opportunities' => 0,
            'accepted_handoffs' => 0,
            'pipeline_value' => $pipeline,
            'expected_pipeline_value' => $leads ? 25000 : 0,
            'won_crm_value' => 0,
            'accepted_handoff_value' => 0,
            'sales_deal_value' => 0,
            'confirmed_sales_value' => null,
            'confirmed_sales_available' => false,
            'actual_spend' => $spend,
            'budget' => 250000,
            'cpl' => $cpl,
            'cost_per_qualified' => $cpl,
            'cost_per_opportunity' => $cpl,
            'cost_per_won' => null,
            'lead_to_qualified_rate' => $leads ? 100 : 0,
            'qualified_to_opportunity_rate' => $qualified ? 100 : 0,
            'opportunity_to_won_rate' => 0,
            'lead_to_won_rate' => 0,
            'average_lead_score' => $leads ? 74 : 0,
            'average_opportunity_value' => $opps ? 125000 : 0,
            'average_crm_cycle_days' => null,
            'roi_pct' => null,
            'crm_won_return_ratio' => $spend > 0 ? round(((0 - $spend) / $spend) * 100, 2) : null,
            'pipeline_return_ratio' => $spend > 0 ? round((($pipeline - $spend) / $spend) * 100, 2) : null,
        );
    }

    private static function campaignListRow($status, $spend, $notes)
    {
        $row = self::campaignBase(11, 'CMP-1001', 'September Launch', $status, $spend, $notes, '2026-09-01', '2026-10-31');
        $m = self::campaignMetrics($spend);

        return array_merge($row, array(
            'leads' => $m['leads'],
            'qualified_leads' => $m['qualified_leads'],
            'crm_opportunities' => $m['crm_opportunities'],
            'won_opportunities' => $m['won_opportunities'],
            'pipeline_value' => $m['pipeline_value'],
            'won_crm_value' => $m['won_crm_value'],
            'sales_deal_value' => $m['sales_deal_value'],
            'confirmed_sales_value' => $m['confirmed_sales_value'],
            'cpl' => $m['cpl'],
            'conversion_pct' => $m['lead_to_won_rate'],
            'roi_pct' => $m['roi_pct'],
            'crm_won_return_ratio' => $m['crm_won_return_ratio'],
        ));
    }

    private static function campaignSummary($id, $no, $name, $status, $spend, $notes, $start, $end)
    {
        $dto = self::campaignBase($id, $no, $name, $status, $spend, $notes, $start, $end);
        $m = self::campaignMetrics($spend);
        $dto['metrics'] = $m;
        $dto['kpis'] = array(
            'leads' => $m['leads'],
            'qualified' => $m['qualified_leads'],
            'crm_opportunities' => $m['crm_opportunities'],
            'won' => $m['won_opportunities'],
            'pipeline_value' => $m['pipeline_value'],
            'won_crm_value' => $m['won_crm_value'],
            'sales_deal_value' => $m['sales_deal_value'],
            'confirmed_sales_value' => $m['confirmed_sales_value'],
            'confirmed_sales_available' => false,
            'cpl' => $m['cpl'],
            'lead_to_qualified_rate' => $m['lead_to_qualified_rate'],
            'qualified_to_opportunity_rate' => $m['qualified_to_opportunity_rate'],
            'opportunity_to_won_rate' => $m['opportunity_to_won_rate'],
            'lead_to_won_rate' => $m['lead_to_won_rate'],
            'roi_pct' => $m['roi_pct'],
            'crm_won_return_ratio' => $m['crm_won_return_ratio'],
        );

        return $dto;
    }

    private static function campaignLeadItem()
    {
        $lead = self::leadDto(false);
        $lead['qualified'] = true;
        $lead['crm_opportunity'] = array(
            'id' => 'COPP-1001',
            'numeric_id' => 501,
            'stage' => 'Qualification',
            'status' => 'Open',
            'value' => 125000,
        );
        $lead['won'] = false;
        $lead['handoff_status'] = null;
        $lead['sales_record_ref'] = null;
        $lead['open_in_sales'] = null;

        return $lead;
    }

    private static function campaignFunnel()
    {
        $m = self::campaignMetrics(80000);

        return array(
            'stages' => array(
                array('key' => 'leads', 'label' => 'Leads', 'count' => $m['leads']),
                array('key' => 'qualified', 'label' => 'Qualified Leads', 'count' => $m['qualified_leads']),
                array('key' => 'opportunities', 'label' => 'CRM Opportunities', 'count' => $m['crm_opportunities']),
                array('key' => 'won', 'label' => 'Won CRM Opportunities', 'count' => $m['won_opportunities']),
                array('key' => 'handoffs_accepted', 'label' => 'Accepted Sales Handoffs', 'count' => $m['accepted_handoffs']),
            ),
            'rates' => array(
                'lead_to_qualified_rate' => $m['lead_to_qualified_rate'],
                'qualified_to_opportunity_rate' => $m['qualified_to_opportunity_rate'],
                'opportunity_to_won_rate' => $m['opportunity_to_won_rate'],
                'lead_to_won_rate' => $m['lead_to_won_rate'],
            ),
            'sales_stage' => array(
                'accepted_handoffs' => 0,
                'sales_deal_value' => 0,
                'confirmed_sales_value' => null,
                'confirmed_sales_available' => false,
            ),
        );
    }

    private static function campaignRevenue()
    {
        $m = self::campaignMetrics(80000);

        return array(
            'labels' => array(
                'pipeline_value' => 'Open Pipeline',
                'expected_pipeline_value' => 'Expected Pipeline',
                'won_crm_value' => 'CRM Won Value',
                'accepted_handoff_value' => 'Accepted Handoff Value',
                'sales_deal_value' => 'Sales Deal Value',
                'confirmed_sales_value' => 'Confirmed Revenue',
            ),
            'totals' => array(
                'pipeline_value' => $m['pipeline_value'],
                'expected_pipeline_value' => $m['expected_pipeline_value'],
                'won_crm_value' => 0,
                'accepted_handoff_value' => 0,
                'sales_deal_value' => 0,
                'confirmed_sales_value' => null,
                'confirmed_sales_available' => false,
                'confirmed_sales_note' => 'Not available from current Sales integration',
            ),
            'pipeline_by_opportunity' => array(array(
                'id' => 'COPP-1001',
                'name' => 'Enterprise CRM Expansion',
                'stage' => 'Qualification',
                'value' => 125000,
            )),
            'won_crm_opportunities' => array(),
            'linked_handoffs' => array(),
            'linked_sales_records' => array(),
            'value_by_product' => array(array('key' => 'CRM Platform', 'value' => 125000)),
            'value_by_territory' => array(array('key' => 'West', 'value' => 125000)),
        );
    }

    private static function campaignAttribution()
    {
        return array(
            'items' => array(array(
                'lead_id' => 'LD-1001',
                'lead_name' => 'Aarav Mehta',
                'company' => 'Karat Infinity Pvt Ltd',
                'first_source' => 'website',
                'first_campaign' => 'CMP-1001',
                'last_source' => 'website',
                'last_campaign' => 'CMP-1001',
                'crm_opportunity' => 'COPP-1001',
                'opportunity_value' => 125000,
                'won' => false,
                'handoff_status' => null,
                'sales_value' => null,
                'sales_record_ref' => null,
            )),
            'total' => 1,
            'mode' => 'first_touch_last_touch',
        );
    }

    private static function leadSourceMetrics()
    {
        return array(
            'id' => 2,
            'code' => 'website',
            'name' => 'Website',
            'channel_group' => 'Organic',
            'status' => 'Active',
            'leads' => 1,
            'qualified' => 1,
            'crm_opportunities' => 1,
            'won' => 0,
            'lead_to_qualified_rate' => 100,
            'lead_to_won_rate' => 0,
            'pipeline_value' => 125000,
            'won_crm_value' => 0,
            'sales_deal_value' => 0,
            'confirmed_sales_value' => null,
            'average_lead_score' => 74,
            'average_opportunity_value' => 125000,
            'average_crm_cycle_days' => null,
            'cpl' => null,
            'cac' => null,
        );
    }

    private static function leadSourceDetail()
    {
        $metrics = self::leadSourceMetrics();
        $metrics['overview'] = self::leadSourceMetrics();

        return $metrics;
    }

    private static function leadSourceConversion()
    {
        return array(
            'stages' => array(
                array('key' => 'leads', 'label' => 'Leads', 'count' => 1),
                array('key' => 'qualified', 'label' => 'Qualified', 'count' => 1),
                array('key' => 'opportunities', 'label' => 'CRM Opportunities', 'count' => 1),
                array('key' => 'won', 'label' => 'Won', 'count' => 0),
            ),
            'rates' => array(
                'lead_to_qualified_rate' => 100,
                'lead_to_won_rate' => 0,
            ),
        );
    }

    private static function leadSourceValue()
    {
        return array(
            'pipeline_value' => 125000,
            'won_crm_value' => 0,
            'sales_deal_value' => 0,
            'confirmed_sales_value' => null,
            'confirmed_sales_available' => false,
            'confirmed_sales_note' => 'Not available from current Sales integration',
            'labels' => array(
                'pipeline_value' => 'Open Pipeline',
                'won_crm_value' => 'CRM Won Value',
                'sales_deal_value' => 'Sales Deal Value',
                'confirmed_sales_value' => 'Confirmed Revenue',
            ),
        );
    }

    private static function providerStatuses()
    {
        return array(
            array(
                'key' => 'manual',
                'name' => 'Manual / CRM Log',
                'connected' => true,
                'status' => 'Connected',
                'account_label' => 'CRM Log (no external send)',
                'last_error' => null,
            ),
            array(
                'key' => 'email',
                'name' => 'Email',
                'connected' => false,
                'status' => 'Not Connected',
                'account_label' => null,
                'last_error' => 'Provider credentials are not configured.',
            ),
            array(
                'key' => 'whatsapp',
                'name' => 'WhatsApp Business',
                'connected' => false,
                'status' => 'Not Connected',
                'account_label' => null,
                'last_error' => 'Provider credentials are not configured.',
            ),
            array(
                'key' => 'website',
                'name' => 'Website Chat',
                'connected' => false,
                'status' => 'Not Connected',
                'account_label' => null,
                'last_error' => 'Provider credentials are not configured.',
            ),
            array(
                'key' => 'meta',
                'name' => 'Facebook / Instagram (Meta)',
                'connected' => false,
                'status' => 'Not Connected',
                'account_label' => null,
                'last_error' => 'Provider credentials are not configured.',
            ),
        );
    }

    private static function templateDto($id, $no, $status)
    {
        return array(
            'id' => (int) $id,
            'template_no' => $no,
            'name' => 'Website follow-up',
            'channel' => 'whatsapp',
            'category' => 'General',
            'subject' => '',
            'body' => 'Hello {{contact_name}}, this is {{owner_name}} from {{company_name}}.',
            'status' => $status,
            'created_at' => '2026-09-29 11:00:00',
            'updated_at' => '2026-09-29 15:00:00',
        );
    }

    private static function conversationDto($status, $unread)
    {
        return array(
            'id' => 4011,
            'public_id' => 'THR-2026-0001',
            'thread_no' => 'THR-2026-0001',
            'channel' => 'whatsapp',
            'subject' => 'September proposal',
            'status' => $status,
            'priority' => 'Normal',
            'assigned_user_id' => 1,
            'owner_user_id' => 1,
            'primary_participant_name' => 'Aarav Mehta',
            'primary_participant_address' => 'aarav.mehta@example.com',
            'contact_name' => 'Aarav Mehta',
            'contact_email' => 'aarav.mehta@example.com',
            'contact_phone' => '9876543210',
            'last_message' => 'Please share the September proposal.',
            'last_message_at' => '2026-09-29 15:10:00',
            'unread_count' => (int) $unread,
            'lead_id' => 1001,
            'contact_id' => 401,
            'account_id' => 301,
            'opportunity_id' => 501,
            'linked_entity_type' => 'crm_opportunity',
            'linked_entity_id' => 501,
            'created_at' => '2026-09-29 15:00:00',
            'updated_at' => '2026-09-29 15:20:00',
            'href' => '#crm/communications?thread=4011',
        );
    }

    private static function conversationMessage($id, $direction, $type, $body, $internal)
    {
        return array(
            'id' => (int) $id,
            'conversation_id' => 4011,
            'direction' => $direction,
            'channel' => 'whatsapp',
            'message_type' => $type,
            'sender_name' => $internal || $direction === 'Outbound' ? 'Arjun Mehta' : 'Aarav Mehta',
            'sender_address' => $direction === 'Inbound' ? '9876543210' : '',
            'body_text' => $body,
            'body' => $body,
            'subject' => 'September proposal',
            'external_message_id' => $direction === 'Inbound' ? 'wamid.1001' : '',
            'provider_status' => $internal ? 'internal' : 'logged',
            'sent_at' => '2026-09-29 15:10:00',
            'created_by' => $direction === 'Inbound' ? null : 1,
            'is_internal' => (bool) $internal,
        );
    }

    private static function conversationDetail($status, $unread)
    {
        $dto = self::conversationDto($status, $unread);
        $dto['messages'] = array(
            'items' => array(self::conversationMessage(5011, 'Inbound', 'Text', 'Please share the September proposal.', false)),
            'total' => 1,
        );
        $dto['context'] = array(
            'state' => 'opportunity',
            'lead' => array(
                'id' => 'LD-1001',
                'numeric_id' => 1001,
                'company' => 'Karat Infinity Pvt Ltd',
                'contact' => 'Aarav Mehta',
            ),
            'contact' => array(
                'id' => 401,
                'name' => 'Aarav Mehta',
                'email' => 'aarav.mehta@example.com',
                'account_id' => 301,
            ),
            'account' => array(
                'id' => 301,
                'name' => 'Karat Infinity Pvt Ltd',
                'account_type' => 'Prospect',
            ),
            'opportunity' => array(
                'id' => 'COPP-1001',
                'numeric_id' => 501,
                'name' => 'Enterprise CRM Expansion',
                'status' => 'Open',
            ),
            'matches' => array(),
            'actions' => array('open_opportunity', 'create_activity', 'add_note'),
        );

        return $dto;
    }

    private static function savedReportCreateRequest()
    {
        return array(
            'name' => 'September lead funnel',
            'report_key' => 'lead-funnel',
            'description' => 'West territory lead stages',
            'is_favorite' => false,
            'filters' => array(
                'period' => 'this_month',
                'owner_user_id' => 1,
                'territory' => 'West',
            ),
            'columns' => array('stage', 'lead_count', 'estimated_value'),
        );
    }

    private static function savedReportUpdateRequest()
    {
        return array(
            'name' => 'September lead funnel',
            'is_favorite' => true,
            'filters' => array(
                'period' => 'this_month',
                'territory' => 'West',
            ),
            'columns' => array('stage', 'lead_count'),
        );
    }

    private static function savedReportDto($id, $favorite)
    {
        $request = $favorite ? self::savedReportUpdateRequest() : self::savedReportCreateRequest();

        return array(
            'id' => (int) $id,
            'name' => $request['name'],
            'report_key' => 'lead-funnel',
            'description' => 'West territory lead stages',
            'is_favorite' => (bool) $favorite,
            'is_shared' => false,
            'visibility' => 'private',
            'filters' => $request['filters'],
            'columns' => $request['columns'],
            'owner_user_id' => 1,
            'created_at' => '2026-09-29 15:06:00',
            'updated_at' => '2026-09-29 15:06:00',
        );
    }

    private static function reportCatalog()
    {
        $groups = array(
            'Leads' => array(
                array('lead-funnel', 'Lead Funnel', 'Lead counts by CRM stage'),
                array('lead-aging', 'Lead Aging', 'Leads by age bucket'),
                array('lead-conversion', 'Lead Conversion', 'Lead → Qualified → Opportunity → Won'),
                array('leads-by-owner', 'Leads by Owner', 'Conversion grouped by owner'),
                array('leads-by-source', 'Leads by Source', 'Conversion grouped by source'),
                array('leads-by-territory', 'Leads by Territory', 'Conversion grouped by territory'),
                array('leads-by-product', 'Leads by Product', 'Conversion grouped by product interest'),
                array('lead-response-time', 'Lead Response Time', 'First CRM activity response times'),
                array('qualification-outcomes', 'Qualification Outcomes', 'Qualification scores and results'),
                array('unqualified-reasons', 'Unqualified / Lost Reasons', 'Unqualified lead reasons'),
            ),
            'Opportunities' => array(
                array('opportunity-pipeline', 'Opportunity Pipeline', 'Open CRM opportunities and values'),
                array('opportunity-aging', 'Opportunity Aging', 'Open opportunities by age'),
                array('win-loss', 'Win / Loss', 'Won and lost CRM opportunities'),
                array('sales-cycle', 'Sales Cycle', 'CRM cycle durations where timestamps exist'),
                array('owner-performance', 'Owner Performance', 'Operational CRM performance by owner'),
                array('stage-conversion', 'Stage Conversion', 'Opportunity counts by current stage'),
            ),
            'Activities' => array(
                array('activity-summary', 'Activity Summary', 'Activity volume and completion'),
                array('overdue-activities', 'Overdue Activities', 'Open activities past due date'),
                array('activity-completion', 'Activity Completion', 'Completion rates by type/owner'),
            ),
            'Marketing' => array(
                array('campaign-performance', 'Campaign Performance', 'Campaign metrics (Phase 4 definitions)'),
                array('lead-source-performance', 'Lead Source Performance', 'Source analytics (Phase 4 definitions)'),
                array('attribution', 'Attribution', 'First / last touch attribution'),
            ),
            'Accounts' => array(
                array('prospect-accounts', 'Prospect Accounts', 'Prospect accounts with open CRM pipeline'),
                array('accounts-open-opps', 'Accounts with Open Opportunities', 'Accounts holding open CRM opportunities'),
            ),
            'CRM → Sales' => array(
                array('handoff-summary', 'Handoff Summary', 'Sales handoff statuses and acceptance'),
                array('handoff-aging', 'Handoff Aging', 'Pending/processing handoff age'),
                array('crm-won-sales-conversion', 'CRM Won → Sales Conversion', 'Won opportunities through Sales acceptance'),
            ),
        );
        $categories = array();
        $total = 0;
        foreach ($groups as $name => $reports) {
            $items = array();
            foreach ($reports as $report) {
                $items[] = array(
                    'key' => $report[0],
                    'title' => $report[1],
                    'description' => $report[2],
                    'category' => $name,
                );
                $total++;
            }
            $categories[] = array('name' => $name, 'reports' => $items);
        }

        return array(
            'categories' => $categories,
            'total' => $total,
        );
    }

    private static function funnelStages()
    {
        return array(
            'New',
            'Assigned',
            'Contacted',
            'Needs Assessment',
            'Demo Scheduled',
            'Demo Completed',
            'Qualified',
            'Unqualified',
            'Converted',
        );
    }

    private static function leadFunnelRun()
    {
        $rows = array();
        $funnel = array();
        foreach (self::funnelStages() as $stage) {
            $count = $stage === 'Qualified' ? 1 : 0;
            $rows[] = array(
                'stage' => $stage,
                'lead_count' => $count,
                'pct_of_total' => $count === 1 ? 100 : 0,
                'average_days_in_stage' => null,
                'average_days_in_stage_note' => 'Unavailable without stage-history timestamps',
                'estimated_value' => $count === 1 ? 125000 : 0,
            );
            $funnel[] = array('stage' => $stage, 'value' => $count);
        }

        return array(
            'report_key' => 'lead-funnel',
            'title' => 'Lead Funnel',
            'category' => 'Leads',
            'description' => 'Lead counts by CRM stage',
            'filters' => array(
                'period' => 'this_month',
                'from' => '2026-09-01',
                'to' => '2026-09-29',
                'date_by' => '',
                'owner_user_id' => null,
                'territory' => '',
                'source' => '',
                'campaign_id' => null,
                'product' => '',
                'status' => '',
                'stage' => '',
                'q' => '',
                'group_by' => '',
                'attribution_view' => 'last_touch',
                'page' => 1,
                'per_page' => 50,
                'sort' => '',
                'dir' => 'desc',
            ),
            'summary' => array(
                'total_leads' => 1,
                'qualified' => 1,
                'converted' => 0,
                'unqualified' => 0,
                'lead_to_qualified_rate' => 100,
                'lead_to_converted_rate' => 0,
            ),
            'rows' => $rows,
            'charts' => array(
                'funnel' => $funnel,
            ),
            'pagination' => array(
                'page' => 1,
                'per_page' => 50,
                'total' => count($rows),
                'total_pages' => 1,
            ),
        );
    }

    private static function integrationCatalog()
    {
        $providers = array(
            array('facebook', 'Facebook'),
            array('instagram', 'Instagram'),
            array('whatsapp', 'WhatsApp'),
            array('google', 'Google Ads'),
            array('google-forms', 'Google Lead Forms'),
            array('indiamart', 'IndiaMART'),
            array('justdial', 'Justdial'),
            array('tradeindia', 'TradeIndia'),
        );
        $items = array();
        $id = 1;
        foreach ($providers as $provider) {
            $items[] = self::integrationRow($id, $provider[0], $provider[1], 0, null, 0, '—', null);
            $id++;
        }

        return $items;
    }

    private static function integrationRow($id, $provider, $displayName, $connected, $accountLabel, $leadsReceived, $health, $lastSyncAt)
    {
        return array(
            'id' => (int) $id,
            'provider' => $provider,
            'display_name' => $displayName,
            'connected' => (int) $connected,
            'account_label' => $accountLabel,
            'last_sync_at' => $lastSyncAt,
            'leads_received' => (int) $leadsReceived,
            'health' => $health,
        );
    }

    private static function ruleConditions()
    {
        return array(
            'logic' => 'AND',
            'items' => array(
                array(
                    'field' => 'territory',
                    'op' => 'equals',
                    'value' => 'West',
                ),
            ),
        );
    }

    private static function followupAction($subject = 'First response', $dueMinutes = 30)
    {
        return array(
            'type' => 'create_followup',
            'subject' => $subject,
            'due_minutes' => (int) $dueMinutes,
        );
    }

    private static function assignmentRequest()
    {
        return array(
            'name' => 'West website leads',
            'entity_type' => 'lead',
            'strategy' => 'round_robin',
            'priority' => 10,
            'enabled' => true,
            'stop_processing' => true,
            'conditions' => self::ruleConditions(),
            'pool' => array(1),
            'fallback_user_id' => 1,
            'fallback_mode' => 'fallback_user',
            'respect_manual_override' => true,
        );
    }

    private static function assignmentDto($id, $enabled, $name, $ruleNo = 'ASG-2026-0001')
    {
        $request = self::assignmentRequest();

        return array(
            'id' => (int) $id,
            'rule_no' => $ruleNo,
            'name' => $name,
            'entity_type' => $request['entity_type'],
            'priority' => $request['priority'],
            'enabled' => (bool) $enabled,
            'stop_processing' => $request['stop_processing'],
            'conditions' => $request['conditions'],
            'strategy' => $request['strategy'],
            'target_user_id' => null,
            'target_team_id' => null,
            'pool' => $request['pool'],
            'fallback_user_id' => $request['fallback_user_id'],
            'fallback_mode' => $request['fallback_mode'],
            'respect_manual_override' => $request['respect_manual_override'],
            'created_at' => '2026-09-29 15:21:00',
            'updated_at' => '2026-09-29 15:21:00',
        );
    }

    private static function assignmentTestResult()
    {
        return array(
            'matched' => true,
            'condition_details' => array(
                array(
                    'matched' => true,
                    'field' => 'territory',
                    'op' => 'equals',
                    'expected' => 'West',
                    'actual' => 'West',
                ),
            ),
            'resolved_assignee' => 1,
            'actions_that_would_execute' => array(
                array(
                    'action' => 'assign',
                    'user_id' => 1,
                    'strategy' => 'round_robin',
                ),
            ),
            'warnings' => array(),
            'mutated' => false,
        );
    }

    private static function automationRequest()
    {
        return array(
            'name' => 'West lead follow-up',
            'trigger' => 'lead_created',
            'entity_type' => 'lead',
            'execution_mode' => 'immediate',
            'priority' => 10,
            'enabled' => true,
            'stop_processing' => false,
            'conditions' => self::ruleConditions(),
            'actions' => array(self::followupAction()),
        );
    }

    private static function automationDto($id, $enabled, $name, $ruleNo = 'AUTO-2026-0001')
    {
        $request = self::automationRequest();

        return array(
            'id' => (int) $id,
            'rule_no' => $ruleNo,
            'name' => $name,
            'entity_type' => $request['entity_type'],
            'trigger' => $request['trigger'],
            'trigger_key' => $request['trigger'],
            'execution_mode' => $request['execution_mode'],
            'priority' => $request['priority'],
            'enabled' => (bool) $enabled,
            'stop_processing' => $request['stop_processing'],
            'conditions' => $request['conditions'],
            'actions' => $request['actions'],
            'created_at' => '2026-09-29 15:21:00',
            'updated_at' => '2026-09-29 15:21:00',
        );
    }

    private static function automationTestResult()
    {
        $action = self::followupAction();

        return array(
            'matched' => true,
            'condition_details' => array(
                array(
                    'matched' => true,
                    'field' => 'territory',
                    'op' => 'equals',
                    'expected' => 'West',
                    'actual' => 'West',
                ),
            ),
            'actions_that_would_execute' => array(
                array(
                    'type' => $action['type'],
                    'params' => $action,
                ),
            ),
            'warnings' => array(),
            'mutated' => false,
        );
    }

    private static function ruleTestRequest()
    {
        return array(
            'record' => array(
                'territory' => 'West',
                'source' => 'website',
                'status' => 'Qualified',
            ),
        );
    }

    private static function slaRequest()
    {
        return array(
            'name' => 'Lead first response',
            'entity_type' => 'lead',
            'sla_type' => 'first_response',
            'target_minutes' => 60,
            'enabled' => true,
            'conditions' => self::ruleConditions(),
            'escalation_actions' => array(
                self::followupAction('SLA breached — first response overdue', 30),
                array(
                    'type' => 'notify_owner',
                    'title' => 'Lead SLA breached',
                    'message' => 'No first response within SLA target.',
                ),
            ),
        );
    }

    private static function slaDto($id, $enabled)
    {
        $request = self::slaRequest();

        return array(
            'id' => (int) $id,
            'rule_no' => 'SLA-2026-0001',
            'name' => $request['name'],
            'entity_type' => $request['entity_type'],
            'sla_type' => $request['sla_type'],
            'target_minutes' => $request['target_minutes'],
            'enabled' => (bool) $enabled,
            'conditions' => $request['conditions'],
            'escalation_actions' => $request['escalation_actions'],
            'created_at' => '2026-09-29 15:21:00',
        );
    }

    private static function executionRow()
    {
        return array(
            'id' => 1,
            'execution_id' => 'a1b2c3d4e5f60718',
            'event_chain_id' => 'c0ffee00b7a7c001',
            'rule_id' => 1,
            'rule_type' => 'automation',
            'event_type' => 'lead_created',
            'entity_type' => 'lead',
            'entity_id' => 1001,
            'condition_matched' => 1,
            'status' => 'Succeeded',
            'actions_attempted' => 1,
            'actions_succeeded' => 1,
            'actions_failed' => 0,
            'error_message' => null,
            'duration_ms' => 12,
            'idempotency_key' => 'r1:lead:1001:lead_created:2026092915',
            'created_at' => '2026-09-29 15:21:00',
        );
    }
}
