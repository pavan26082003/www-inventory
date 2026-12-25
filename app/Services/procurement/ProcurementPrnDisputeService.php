<?php

namespace App\Services\procurement;

use App\Models\Procurement\ProcurementReturnDocumentModel;
use App\Models\Procurement\ProcurementSettingsModel;
use Config\Database;
use Config\Procurement_Database;

/**
 * PRN rejection / dispute workflow.
 * Flag: wf_prn_dispute_enabled.
 * Never auto-applies vendor rating on reject — classification + review only.
 * Original vendor response rows are append-only.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementPrnDisputeService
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
        return $this->caps->isWorkflowEnabled((int) $brandId, 'wf_prn_dispute_enabled');
    }

    /**
     * Validate vendor rejection payload when workflow enabled.
     * @return array{success:bool,message?:string}
     */
    public function validateRejection($brandId, array $input, $evidenceFile = null)
    {
        if (!$this->isEnabled($brandId)) {
            return array('success' => true, 'skipped' => true);
        }

        $reason = trim((string) ($input['rejection_reason'] ?? ($input['reason'] ?? '')));
        $explanation = trim((string) ($input['rejection_explanation'] ?? ($input['detailed_explanation'] ?? ($input['remarks'] ?? ''))));
        $disputedItem = trim((string) ($input['disputed_item'] ?? ($input['disputed_item_name'] ?? '')));
        $disputedQty = (float) ($input['disputed_qty'] ?? ($input['vendor_rejected_qty'] ?? ($input['rejected_qty'] ?? 0)));
        $contact = trim((string) ($input['vendor_contact_person'] ?? ($input['contact_person'] ?? '')));

        if ($reason === '') {
            return array('success' => false, 'message' => 'Rejection reason is required.');
        }
        if ($explanation === '') {
            return array('success' => false, 'message' => 'Detailed rejection explanation is required.');
        }
        if ($disputedItem === '') {
            return array('success' => false, 'message' => 'Disputed item is required.');
        }
        if ($disputedQty <= 0) {
            return array('success' => false, 'message' => 'Disputed quantity is required.');
        }
        if ($contact === '') {
            return array('success' => false, 'message' => 'Vendor contact person is required.');
        }

        $hasFile = $evidenceFile && is_object($evidenceFile) && method_exists($evidenceFile, 'isValid') && $evidenceFile->isValid();
        $hasDocId = !empty($input['evidence_document_id']) || !empty($input['document_id']);
        if (!$hasFile && !$hasDocId) {
            return array('success' => false, 'message' => 'Supporting document / evidence is required to reject a PRN.');
        }

        return array('success' => true);
    }

    /**
     * After return row updated to vendor_rejected — persist dispute thread + status.
     * Does not overwrite prior vendor_response_json; stores a new action/message snapshot.
     */
    public function onVendorRejected($user, array $return, array $input, $evidenceFile = null)
    {
        $brandId = (int) ($return['brand_id'] ?? 0);
        $returnId = (int) ($return['id'] ?? 0);
        if ($brandId <= 0 || $returnId <= 0 || !$this->isEnabled($brandId)) {
            return array('success' => true, 'skipped' => true);
        }

        $now = date('Y-m-d H:i:s');
        $documentId = !empty($input['evidence_document_id']) ? (int) $input['evidence_document_id'] : 0;

        if ($evidenceFile && is_object($evidenceFile) && method_exists($evidenceFile, 'isValid') && $evidenceFile->isValid()) {
            try {
                $upload = (new ProcurementReturnDocumentModel())->uploadAndLink($user, array(
                    'document_type' => 'prn_rejection_evidence',
                    'document_no' => (string) ($return['return_no'] ?? ('PRN-' . $returnId)) . '-REJ',
                    'entity_type' => 'purchase_return',
                    'entity_id' => $returnId,
                    'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                    'source_type' => 'vendor_upload',
                ), $evidenceFile);
                if (!empty($upload['success'])) {
                    $documentId = (int) ($upload['data']['document_id'] ?? 0);
                }
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => 'Unable to store rejection evidence: ' . $e->getMessage());
            }
        }

        $payload = array(
            'rejection_reason' => trim((string) ($input['rejection_reason'] ?? ($input['reason'] ?? ''))),
            'rejection_explanation' => trim((string) ($input['rejection_explanation'] ?? ($input['detailed_explanation'] ?? ($input['remarks'] ?? '')))),
            'disputed_item' => trim((string) ($input['disputed_item'] ?? '')),
            'disputed_qty' => (float) ($input['disputed_qty'] ?? ($input['vendor_rejected_qty'] ?? ($input['rejected_qty'] ?? 0))),
            'vendor_contact_person' => trim((string) ($input['vendor_contact_person'] ?? ($input['contact_person'] ?? ''))),
            'vendor_remarks' => trim((string) ($input['remarks'] ?? '')),
            'response_date' => $now,
            'evidence_document_id' => $documentId > 0 ? $documentId : null,
            // Preserve snapshot of original rejection — never mutated by later Proc actions.
            'original_vendor_decision' => 'rejected',
        );

        $slaDays = 5;
        try {
            $settings = $this->db->table('proc_company_settings')->select('prn_dispute_sla_days')->where('brand_id', $brandId)->get(1)->getRowArray();
            if (!empty($settings['prn_dispute_sla_days'])) {
                $slaDays = max(1, (int) $settings['prn_dispute_sla_days']);
            }
        } catch (\Throwable $e) {
        }

        $this->db->table('proc_pm_purchase_returns')
            ->where('id', $returnId)
            ->where('brand_id', $brandId)
            ->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'procurement_review_required',
                'rejection_classification' => null,
                'sla_due_at' => date('Y-m-d H:i:s', strtotime('+' . $slaDays . ' days')),
                'updated_at' => $now,
            )));

        $this->addMessage($brandId, $returnId, 'vendor_rejection', $this->formatVendorRejectionMessage($payload), $documentId, 'vendor', null);
        $this->addAction($brandId, $returnId, 'vendor_rejected', $payload, 'Vendor rejected PRN — Procurement review required.', null);

        $this->sendDisputeEmail($brandId, $return, 'vendor_rejected', 'Vendor rejected PRN ' . (string) ($return['return_no'] ?? $returnId), array(
            'message' => $this->formatVendorRejectionMessage($payload),
            'intro' => 'Your PRN rejection was received. Procurement will review the evidence before closing or disputing.',
        ));

        return array(
            'success' => true,
            'message' => 'Vendor Rejected – Procurement Review Required',
            'data' => array('dispute_status' => 'procurement_review_required', 'evidence_document_id' => $documentId),
        );
    }

    public function acceptVendorRejection($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'accept_vendor_rejection', $input, function ($return, $brandId) use ($input, $user) {
            $remarks = trim((string) ($input['remarks'] ?? ''));
            if ($remarks === '') {
                return array('success' => false, 'message' => 'Procurement remarks are required to accept vendor rejection.');
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'vendor_rejection_accepted',
                'return_status' => 'closed',
                'prn_status' => 'closed',
                'updated_at' => $now,
            )));
            $this->addAction($brandId, (int) $return['id'], 'accept_vendor_rejection', $input, $remarks, (int) ($user['id'] ?? 0));
            $this->sendDisputeEmail($brandId, $return, 'rejection_accepted', 'Procurement accepted vendor rejection for PRN ' . (string) ($return['return_no'] ?? ''));
            return array('success' => true, 'message' => 'PRN closed as Vendor Rejection Accepted.');
        });
    }

    public function requestClarification($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'request_clarification', $input, function ($return, $brandId) use ($input, $user) {
            $message = trim((string) ($input['message'] ?? ($input['remarks'] ?? '')));
            if ($message === '') {
                return array('success' => false, 'message' => 'Clarification message is required.');
            }
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'clarification_requested',
                'updated_at' => date('Y-m-d H:i:s'),
            )));
            $this->addMessage($brandId, (int) $return['id'], 'clarification_request', $message, 0, 'procurement', (int) ($user['id'] ?? 0));
            $this->addAction($brandId, (int) $return['id'], 'request_clarification', $input, $message, (int) ($user['id'] ?? 0));

            $clarifyUrl = $this->ensureVendorClarifyUrl($return);
            $this->sendDisputeEmail($brandId, $return, 'clarification_requested', 'Clarification requested on PRN ' . (string) ($return['return_no'] ?? ''), array(
                'message' => $message,
                'cta_url' => $clarifyUrl,
                'cta_label' => 'Reply with clarification',
                'intro' => 'Procurement needs more information on your PRN rejection before deciding next steps.',
            ));
            return array(
                'success' => true,
                'message' => 'Clarification requested from vendor.' . ($clarifyUrl !== '' ? ' Reply link emailed.' : ' Vendor email/token missing — share clarification manually.'),
                'data' => array('clarify_url' => $clarifyUrl),
            );
        });
    }

    public function disputeRejection($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'dispute_rejection', $input, function ($return, $brandId) use ($input, $user) {
            $message = trim((string) ($input['message'] ?? ($input['remarks'] ?? '')));
            if ($message === '') {
                return array('success' => false, 'message' => 'Dispute message is required.');
            }
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'disputed',
                'updated_at' => date('Y-m-d H:i:s'),
            )));
            $this->addMessage($brandId, (int) $return['id'], 'dispute', $message, !empty($input['document_id']) ? (int) $input['document_id'] : 0, 'procurement', (int) ($user['id'] ?? 0));
            $this->addAction($brandId, (int) $return['id'], 'dispute_rejection', $input, $message, (int) ($user['id'] ?? 0));
            $clarifyUrl = $this->ensureVendorClarifyUrl($return);
            $this->sendDisputeEmail($brandId, $return, 'disputed', 'Procurement disputed vendor rejection for PRN ' . (string) ($return['return_no'] ?? ''), array(
                'message' => $message,
                'cta_url' => $clarifyUrl,
                'cta_label' => 'Respond to dispute',
                'intro' => 'Procurement has formally disputed your rejection of this PRN.',
            ));
            return array('success' => true, 'message' => 'Formal dispute sent to vendor.');
        });
    }

    public function negotiatePartial($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'negotiate_partial', $input, function ($return, $brandId) use ($input, $user) {
            $acceptedQty = (float) ($input['accepted_qty'] ?? 0);
            $remarks = trim((string) ($input['remarks'] ?? ''));
            if ($acceptedQty <= 0) {
                return array('success' => false, 'message' => 'Partial accepted quantity is required.');
            }
            // Do not overwrite original vendor rejection payload; store negotiation separately.
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'partial_resolution',
                'updated_at' => date('Y-m-d H:i:s'),
            )));
            $payload = array_merge($input, array('accepted_qty' => $acceptedQty));
            $this->addAction($brandId, (int) $return['id'], 'negotiate_partial', $payload, $remarks, (int) ($user['id'] ?? 0));
            $this->addMessage($brandId, (int) $return['id'], 'partial_resolution', $remarks !== '' ? $remarks : ('Partial qty ' . $acceptedQty), 0, 'procurement', (int) ($user['id'] ?? 0));
            $this->sendDisputeEmail($brandId, $return, 'partial_resolution', 'Partial PRN resolution proposed for ' . (string) ($return['return_no'] ?? ''));
            return array('success' => true, 'message' => 'Partial resolution recorded. Original vendor rejection preserved.');
        });
    }

    public function escalate($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'escalate', $input, function ($return, $brandId) use ($input, $user) {
            $target = trim((string) ($input['escalate_to'] ?? 'procurement_manager'));
            $allowed = array('procurement_manager', 'vendor_account_manager', 'vendor_management_review', 'contract_review', 'vendor_hold_review');
            if (!in_array($target, $allowed, true)) {
                return array('success' => false, 'message' => 'Invalid escalation target.');
            }
            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'dispute_status' => 'escalated',
                'updated_at' => date('Y-m-d H:i:s'),
            )));
            $this->addAction($brandId, (int) $return['id'], 'escalate', array_merge($input, array('escalate_to' => $target)), (string) ($input['remarks'] ?? ''), (int) ($user['id'] ?? 0));
            $this->sendDisputeEmail($brandId, $return, 'escalated', 'PRN dispute escalated (' . $target . ') for ' . (string) ($return['return_no'] ?? ''));
            return array('success' => true, 'message' => 'Dispute escalated.');
        });
    }

    /**
     * Classify rejection and optionally propose (not apply) rating deduction.
     */
    public function classifyRejection($user, $returnId, array $input = array())
    {
        return $this->runProcAction($user, $returnId, 'classify_rejection', $input, function ($return, $brandId) use ($input, $user) {
            $classification = trim((string) ($input['rejection_classification'] ?? ''));
            $allowed = array('justified', 'partially_justified', 'unjustified', 'insufficient_evidence', 'contractual_dispute', 'pending_review');
            if (!in_array($classification, $allowed, true)) {
                return array('success' => false, 'message' => 'Invalid rejection classification.');
            }

            $this->db->table('proc_pm_purchase_returns')->where('id', (int) $return['id'])->update($this->onlyExisting('proc_pm_purchase_returns', array(
                'rejection_classification' => $classification,
                'updated_at' => date('Y-m-d H:i:s'),
            )));
            $this->addAction($brandId, (int) $return['id'], 'classify_rejection', $input, (string) ($input['remarks'] ?? ''), (int) ($user['id'] ?? 0));

            $deduction = 0.0;
            if ($classification === 'unjustified') {
                $deduction = (float) ($input['deduction'] ?? 0.25);
            } elseif ($classification === 'partially_justified') {
                $deduction = (float) ($input['deduction'] ?? 0.1);
            }

            $ratingEvent = null;
            if ($deduction > 0 && ($input['propose_rating'] ?? '1') !== '0') {
                $rating = new ProcurementVendorRatingReviewService();
                $ratingEvent = $rating->propose(array(
                    'brand_id' => $brandId,
                    'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                    'rating_category' => 'prn_cooperation',
                    'deduction' => $deduction,
                    'reason' => 'PRN rejection classified as ' . $classification,
                    'related_entity_type' => 'purchase_return',
                    'related_entity_id' => (int) $return['id'],
                    'rejection_classification' => $classification,
                    'responsibility' => 'vendor',
                ));
            }

            return array(
                'success' => true,
                'message' => 'Classification saved. Rating was ' . ($deduction > 0 ? 'proposed for review' : 'not proposed') . '.',
                'data' => array('rejection_classification' => $classification, 'rating_event' => $ratingEvent),
            );
        });
    }

    public function vendorClarificationReply($brandId, $returnId, array $input = array(), $file = null)
    {
        $brandId = (int) $brandId;
        $returnId = (int) $returnId;
        if (!$this->isEnabled($brandId)) {
            return array('success' => false, 'message' => 'PRN dispute workflow disabled.');
        }
        $message = trim((string) ($input['message'] ?? ($input['remarks'] ?? '')));
        if ($message === '') {
            return array('success' => false, 'message' => 'Clarification message required.');
        }
        $return = $this->db->table('proc_pm_purchase_returns')
            ->where('id', $returnId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($return)) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        $disputeStatus = strtolower(trim((string) ($return['dispute_status'] ?? '')));
        if (!in_array($disputeStatus, array('clarification_requested', 'disputed', 'partial_resolution', 'escalated', 'procurement_review_required'), true)) {
            return array('success' => false, 'message' => 'This PRN is not waiting for vendor clarification.');
        }

        $docId = 0;
        if ($file && is_object($file) && method_exists($file, 'isValid') && $file->isValid()) {
            $upload = (new ProcurementReturnDocumentModel())->uploadAndLink(array('brand_id' => $brandId, 'id' => 0), array(
                'brand_id' => $brandId,
                'document_type' => 'prn_clarification',
                'entity_type' => 'purchase_return',
                'entity_id' => $returnId,
                'source_type' => 'vendor_upload',
            ), $file);
            if (!empty($upload['data']['document_id'])) {
                $docId = (int) $upload['data']['document_id'];
            }
        }
        $this->addMessage($brandId, $returnId, 'vendor_clarification', $message, $docId, 'vendor', null);
        $this->addAction($brandId, $returnId, 'vendor_clarification_reply', array(
            'message' => $message,
            'document_id' => $docId > 0 ? $docId : null,
        ), $message, null);
        $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->where('brand_id', $brandId)->update($this->onlyExisting('proc_pm_purchase_returns', array(
            'dispute_status' => 'procurement_review_required',
            'updated_at' => date('Y-m-d H:i:s'),
        )));

        // Notify procurement mailbox if configured via vendor email path reverse — best effort to vendor ack.
        $this->sendDisputeEmail($brandId, $return, 'vendor_clarification_received', 'Vendor clarified PRN ' . (string) ($return['return_no'] ?? $returnId), array(
            'message' => $message,
            'intro' => 'Vendor submitted clarification. Dispute is back in Procurement review.',
            'to_procurement' => true,
        ));

        return array('success' => true, 'message' => 'Clarification submitted for Procurement review.', 'data' => array(
            'return_no' => (string) ($return['return_no'] ?? ''),
            'dispute_status' => 'procurement_review_required',
        ));
    }

    /**
     * Public token path for vendor clarification reply.
     */
    public function vendorClarificationReplyByToken($token, array $input = array(), $file = null)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'Clarification link is invalid or expired.');
        }
        $return = $this->db->table('proc_pm_purchase_returns')
            ->where('vendor_accept_token', $token)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();
        if (empty($return)) {
            return array('success' => false, 'message' => 'Clarification link is invalid or expired.');
        }
        return $this->vendorClarificationReply((int) ($return['brand_id'] ?? 0), (int) ($return['id'] ?? 0), $input, $file);
    }

    public function getClarifyContextByToken($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'Clarification link is invalid or expired.');
        }
        $return = $this->db->table('proc_pm_purchase_returns')
            ->where('vendor_accept_token', $token)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();
        if (empty($return)) {
            return array('success' => false, 'message' => 'Clarification link is invalid or expired.');
        }

        $brandId = (int) ($return['brand_id'] ?? 0);
        $returnId = (int) ($return['id'] ?? 0);
        if (!$this->isEnabled($brandId)) {
            return array('success' => false, 'message' => 'PRN dispute workflow is disabled.');
        }

        if (empty($return['vendor_name']) && !empty($return['vendor_id'])) {
            try {
                $v = $this->db->table('proc_vendors')->where('id', (int) $return['vendor_id'])->get(1)->getRowArray();
                if (!empty($v['vendor_name'])) {
                    $return['vendor_name'] = $v['vendor_name'];
                }
            } catch (\Throwable $e) {
            }
        }
        if (empty($return['po_no']) && !empty($return['po_id'])) {
            try {
                $po = $this->db->table('proc_pm_purchase_orders')->where('id', (int) $return['po_id'])->get(1)->getRowArray();
                if (!empty($po['po_no'])) {
                    $return['po_no'] = $po['po_no'];
                }
            } catch (\Throwable $e) {
            }
        }

        $latestAsk = '';
        try {
            $msg = $this->db->table('proc_pm_prn_dispute_messages')
                ->where('brand_id', $brandId)
                ->where('return_id', $returnId)
                ->whereIn('message_type', array('clarification_request', 'dispute'))
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($msg['message_body'])) {
                $latestAsk = (string) $msg['message_body'];
            }
        } catch (\Throwable $e) {
        }

        return array(
            'success' => true,
            'message' => 'OK',
            'data' => array(
                'return_id' => $returnId,
                'return_no' => (string) ($return['return_no'] ?? ''),
                'po_no' => (string) ($return['po_no'] ?? ''),
                'vendor_name' => (string) ($return['vendor_name'] ?? ''),
                'dispute_status' => (string) ($return['dispute_status'] ?? ''),
                'procurement_message' => $latestAsk,
                'brand_id' => $brandId,
            ),
        );
    }

    public function getDisputeThread($brandId, $returnId)
    {
        $brandId = (int) $brandId;
        $returnId = (int) $returnId;
        $return = array();
        try {
            $return = $this->db->table('proc_pm_purchase_returns')
                ->where('brand_id', $brandId)
                ->where('id', $returnId)
                ->get(1)
                ->getRowArray() ?: array();
        } catch (\Throwable $e) {
            $return = array();
        }
        if (!empty($return)) {
            if (empty($return['vendor_name']) && !empty($return['vendor_id'])) {
                try {
                    $v = $this->db->table('proc_vendors')->where('id', (int) $return['vendor_id'])->get(1)->getRowArray();
                    if (!empty($v['vendor_name'])) {
                        $return['vendor_name'] = $v['vendor_name'];
                    }
                } catch (\Throwable $e) {
                }
            }
            if (empty($return['po_no']) && !empty($return['po_id'])) {
                try {
                    $po = $this->db->table('proc_pm_purchase_orders')->where('id', (int) $return['po_id'])->get(1)->getRowArray();
                    if (!empty($po['po_no'])) {
                        $return['po_no'] = $po['po_no'];
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        $messages = array();
        $actions = array();
        try {
            $messages = $this->db->table('proc_pm_prn_dispute_messages')->where('brand_id', $brandId)->where('return_id', $returnId)->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
        }
        try {
            $actions = $this->db->table('proc_pm_prn_dispute_actions')->where('brand_id', $brandId)->where('return_id', $returnId)->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
        }
        return array(
            'return' => $return,
            'messages' => $messages,
            'actions' => $actions,
        );
    }

    public function listOpenDisputes($brandId, array $filters = array())
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            return array();
        }
        $q = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', $brandId)
            ->groupStart()
                ->where('vendor_accept_status', 'rejected')
                ->orWhere('return_status', 'vendor_rejected')
                ->orWhereIn('dispute_status', array(
                    'procurement_review_required', 'clarification_requested', 'disputed',
                    'partial_resolution', 'escalated', 'vendor_rejection_accepted',
                ))
            ->groupEnd();
        if (!empty($filters['dispute_status'])) {
            $q->where('dispute_status', (string) $filters['dispute_status']);
        }
        $rows = $q->orderBy('id', 'DESC')->get(200)->getResultArray();
        foreach ($rows as &$row) {
            if (empty($row['vendor_name']) && !empty($row['vendor_id'])) {
                try {
                    $v = $this->db->table('proc_vendors')->where('id', (int) $row['vendor_id'])->get(1)->getRowArray();
                    if (!empty($v['vendor_name'])) {
                        $row['vendor_name'] = $v['vendor_name'];
                    }
                } catch (\Throwable $e) {
                }
            }
            if (empty($row['po_no']) && !empty($row['po_id'])) {
                try {
                    $po = $this->db->table('proc_pm_purchase_orders')->where('id', (int) $row['po_id'])->get(1)->getRowArray();
                    if (!empty($po['po_no'])) {
                        $row['po_no'] = $po['po_no'];
                    }
                } catch (\Throwable $e) {
                }
            }
        }
        unset($row);
        return $rows;
    }

    private function runProcAction($user, $returnId, $actionKey, array $input, $callback)
    {
        $brandId = (int) ($user['brand_id'] ?? 0);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand context required.');
        }
        if (!$this->isEnabled($brandId)) {
            return array('success' => false, 'message' => 'PRN dispute workflow is disabled for this brand.');
        }
        $return = $this->db->table('proc_pm_purchase_returns')->where('id', (int) $returnId)->where('brand_id', $brandId)->get(1)->getRowArray();
        if (empty($return)) {
            return array('success' => false, 'message' => 'PRN not found.');
        }
        if (strtolower((string) ($return['vendor_accept_status'] ?? '')) !== 'rejected'
            && strtolower((string) ($return['return_status'] ?? '')) !== 'vendor_rejected') {
            // Allow escalation/classify even mid-dispute
            if (!in_array((string) ($return['dispute_status'] ?? ''), array('procurement_review_required', 'clarification_requested', 'disputed', 'partial_resolution', 'escalated'), true)) {
                return array('success' => false, 'message' => 'PRN is not in a vendor-rejected dispute state.');
            }
        }
        return $callback($return, $brandId);
    }

    private function addMessage($brandId, $returnId, $type, $body, $documentId, $role, $userId)
    {
        $this->db->table('proc_pm_prn_dispute_messages')->insert(array(
            'brand_id' => (int) $brandId,
            'return_id' => (int) $returnId,
            'message_type' => (string) $type,
            'message_body' => (string) $body,
            'document_id' => $documentId > 0 ? (int) $documentId : null,
            'sent_by_role' => (string) $role,
            'sent_by_user_id' => $userId ? (int) $userId : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function addAction($brandId, $returnId, $actionKey, array $payload, $remarks, $userId)
    {
        $this->db->table('proc_pm_prn_dispute_actions')->insert(array(
            'brand_id' => (int) $brandId,
            'return_id' => (int) $returnId,
            'action_key' => (string) $actionKey,
            'action_payload_json' => json_encode($payload),
            'remarks' => (string) $remarks,
            'acted_by' => $userId ? (int) $userId : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function sendDisputeEmail($brandId, array $return, $eventKey, $subject, array $options = array())
    {
        try {
            $to = '';
            $toProcurement = !empty($options['to_procurement']);
            if ($toProcurement) {
                try {
                    $settingsRow = $this->db->table('proc_company_settings')->where('brand_id', (int) $brandId)->get(1)->getRowArray();
                    $to = trim((string) ($settingsRow['procurement_notify_email'] ?? ($settingsRow['notify_email'] ?? ($settingsRow['from_email'] ?? ''))));
                } catch (\Throwable $e) {
                }
            }
            if ($to === '') {
                $vendor = $this->db->table('proc_vendors')->where('id', (int) ($return['vendor_id'] ?? 0))->get(1)->getRowArray();
                if (!empty($vendor)) {
                    $to = trim((string) ($vendor['email'] ?? ($vendor['primary_contact_email'] ?? '')));
                }
                if ($to === '' && !empty($return['vendor_email'])) {
                    $to = trim((string) $return['vendor_email']);
                }
            }
            if ($to === '') {
                return;
            }

            $message = trim((string) ($options['message'] ?? ''));
            $intro = trim((string) ($options['intro'] ?? ''));
            $ctaUrl = trim((string) ($options['cta_url'] ?? ''));
            $ctaLabel = trim((string) ($options['cta_label'] ?? 'Open link'));
            // Allow multiple emails same day (e.g. repeated clarifications).
            $idempotency = implode('|', array(
                'prn_dispute',
                $brandId,
                (int) $return['id'],
                $eventKey,
                substr(sha1($subject . '|' . $message . '|' . $ctaUrl . '|' . date('Y-m-d H')), 0, 16),
            ));
            $exists = $this->db->table('proc_pm_notification_dedupe')->where('idempotency_key', $idempotency)->get(1)->getRowArray();
            if (!empty($exists['sent_at'])) {
                return;
            }

            $poNo = (string) ($return['po_no'] ?? '');
            if ($poNo === '' && !empty($return['po_id'])) {
                try {
                    $po = $this->db->table('proc_pm_purchase_orders')->select('po_no')->where('id', (int) $return['po_id'])->get(1)->getRowArray();
                    $poNo = (string) ($po['po_no'] ?? '');
                } catch (\Throwable $e) {
                }
            }

            $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a;line-height:1.5;max-width:640px">'
                . '<h2 style="margin:0 0 12px;font-size:18px;">' . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . '</h2>'
                . ($intro !== '' ? '<p style="margin:0 0 12px;">' . htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') . '</p>' : '')
                . '<p style="margin:0 0 8px;">Return No: <strong>' . htmlspecialchars((string) ($return['return_no'] ?? ''), ENT_QUOTES, 'UTF-8') . '</strong></p>'
                . ($poNo !== '' ? '<p style="margin:0 0 8px;">PO: <strong>' . htmlspecialchars($poNo, ENT_QUOTES, 'UTF-8') . '</strong></p>' : '')
                . ($message !== ''
                    ? '<div style="margin:14px 0;padding:12px 14px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc"><div style="font-size:12px;color:#64748b;margin-bottom:6px;text-transform:uppercase;letter-spacing:.04em;">Message</div><div style="white-space:pre-wrap;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div></div>'
                    : '')
                . ($ctaUrl !== ''
                    ? '<p style="margin:18px 0;"><a href="' . htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#25346f;color:#fff;text-decoration:none;padding:12px 16px;border-radius:10px;font-weight:800;">' . htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') . '</a></p><p style="font-size:12px;color:#64748b;word-break:break-all;">Or open: ' . htmlspecialchars($ctaUrl, ENT_QUOTES, 'UTF-8') . '</p>'
                    : '<p style="margin:12px 0 0;color:#64748b;">Please reply via the clarification link from Procurement if provided.</p>')
                . '</div>';

            $settings = new ProcurementSettingsModel();
            $mail = $settings->dispatchMail($brandId, $to, '[Procurement] ' . $subject, $html, strip_tags($html));
            $this->db->table('proc_pm_notification_dedupe')->insert(array(
                'brand_id' => (int) $brandId,
                'event_key' => 'prn_' . $eventKey,
                'entity_type' => 'purchase_return',
                'entity_id' => (int) $return['id'],
                'level_key' => $eventKey,
                'anchor_date' => date('Y-m-d'),
                'pending_qty' => null,
                'idempotency_key' => $idempotency,
                'sent_at' => !empty($mail['success']) ? date('Y-m-d H:i:s') : null,
                'retry_count' => 0,
                'last_error' => empty($mail['success']) ? (string) ($mail['message'] ?? '') : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('warning', 'PRN dispute email failed: ' . $e->getMessage());
        }
    }

    private function ensureVendorClarifyUrl(array $return)
    {
        $token = trim((string) ($return['vendor_accept_token'] ?? ''));
        $returnId = (int) ($return['id'] ?? 0);
        if ($token === '' && $returnId > 0) {
            try {
                $token = bin2hex(random_bytes(16));
                $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->update($this->onlyExisting('proc_pm_purchase_returns', array(
                    'vendor_accept_token' => $token,
                    'updated_at' => date('Y-m-d H:i:s'),
                )));
                $return['vendor_accept_token'] = $token;
            } catch (\Throwable $e) {
                $token = '';
            }
        }
        if ($token === '') {
            return '';
        }
        return site_url('procurement/returns/vendor/clarify/' . rawurlencode($token));
    }

    private function formatVendorRejectionMessage(array $payload)
    {
        $parts = array();
        if (!empty($payload['rejection_reason'])) {
            $parts[] = 'Reason: ' . trim((string) $payload['rejection_reason']);
        }
        if (!empty($payload['rejection_explanation'])) {
            $parts[] = 'Explanation: ' . trim((string) $payload['rejection_explanation']);
        }
        if (!empty($payload['disputed_item'])) {
            $parts[] = 'Item: ' . trim((string) $payload['disputed_item']);
        }
        if (isset($payload['disputed_qty']) && (float) $payload['disputed_qty'] > 0) {
            $parts[] = 'Qty: ' . (string) $payload['disputed_qty'];
        }
        if (!empty($payload['vendor_contact_person'])) {
            $parts[] = 'Contact: ' . trim((string) $payload['vendor_contact_person']);
        }
        if (!empty($payload['evidence_document_id'])) {
            $parts[] = 'Evidence doc #' . (int) $payload['evidence_document_id'];
        }
        if (!empty($payload['vendor_remarks'])) {
            $parts[] = 'Remarks: ' . trim((string) $payload['vendor_remarks']);
        }
        return !empty($parts) ? implode("\n", $parts) : 'Vendor rejected this PRN.';
    }

    private function onlyExisting($table, array $data)
    {
        static $cache = array();
        if (!isset($cache[$table])) {
            $cache[$table] = array();
            try {
                foreach ($this->db->getFieldNames($table) as $f) {
                    $cache[$table][$f] = true;
                }
            } catch (\Throwable $e) {
            }
        }
        $out = array();
        foreach ($data as $k => $v) {
            if (isset($cache[$table][$k])) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
