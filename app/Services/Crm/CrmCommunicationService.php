<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmCommunicationModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Crm\Providers\CrmCommunicationProviderInterface;
use App\Services\Crm\Providers\EmailCommunicationProvider;
use App\Services\Crm\Providers\ManualCommunicationProvider;
use App\Services\Crm\Providers\InstagramCommunicationProvider;
use App\Services\Crm\Providers\MetaCommunicationProvider;
use App\Services\Crm\Providers\WebsiteChatCommunicationProvider;
use App\Services\Crm\Providers\WhatsAppCommunicationProvider;
use App\Services\Sales\SalesAccessService;
use App\Services\Sales\SalesActivityService;
use App\Services\Sales\SalesLeadService;
use App\Services\Crm\CrmAutomationEngine;

/**
 * Live CRM Communications hub (Phase 6).
 * Manual/CRM Log is always operational; external providers stay disconnected until configured.
 */
class CrmCommunicationService
{
    /** @var CrmCommunicationModel */
    protected $model;

    /** @var SalesBaseModel */
    protected $dbModel;

    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new CrmCommunicationModel();
        $this->dbModel = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function listConversations(array $context, array $filters = array()): array
    {
        $this->assertView($context);
        $this->ensureSchema();
        if (!$this->model->tableExists('crm_communications')) {
            return array('items' => array(), 'total' => 0, 'pagination' => array('page' => 1, 'per_page' => 50, 'total' => 0, 'total_pages' => 1));
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = (int) ($filters['per_page'] ?? 50);
        if (!in_array($per, array(25, 50, 100), true)) {
            $per = 50;
        }

        $b = $this->model->db()->table('crm_communications');
        $this->model->applyTenant($b, $this->inboxContext($context));
        $b->where('deleted_at IS NULL', null, false);

        $status = trim((string) ($filters['status'] ?? ''));
        $channel = trim((string) ($filters['channel'] ?? ''));
        $scope = trim((string) ($filters['scope'] ?? $filters['filter'] ?? ''));
        $q = trim((string) ($filters['q'] ?? ''));

        if ($status !== '' && strcasecmp($status, 'all') !== 0) {
            $b->where('status', $status);
        } elseif (strcasecmp($scope, 'spam') !== 0 && $status === '') {
            // Default inbox excludes Spam
            $b->where('status !=', 'Spam');
        }

        if ($channel !== '' && strcasecmp($channel, 'all') !== 0) {
            $b->where('channel', $this->normalizeChannel($channel));
        }

        if (strcasecmp($scope, 'unread') === 0 && $this->dbModel->db()->fieldExists('unread_count', 'crm_communications')) {
            $b->where('unread_count >', 0);
        } elseif (strcasecmp($scope, 'assigned_to_me') === 0 || strcasecmp($scope, 'mine') === 0) {
            $b->where('owner_user_id', (int) ($context['user_id'] ?? 0));
        } elseif (strcasecmp($scope, 'unassigned') === 0) {
            $b->groupStart()->where('owner_user_id IS NULL', null, false)->orWhere('owner_user_id', 0)->groupEnd();
        } elseif (strcasecmp($scope, 'open') === 0) {
            $b->where('status', 'Open');
        } elseif (strcasecmp($scope, 'pending') === 0) {
            $b->where('status', 'Pending');
        } elseif (strcasecmp($scope, 'waiting') === 0 || strcasecmp($scope, 'waiting_on_customer') === 0) {
            $b->where('status', 'Waiting on Customer');
        } elseif (strcasecmp($scope, 'resolved') === 0) {
            $b->where('status', 'Resolved');
        } elseif (strcasecmp($scope, 'spam') === 0) {
            $b->where('status', 'Spam');
        }

        if (!empty($filters['lead_id'])) {
            $b->where('lead_id', (int) $filters['lead_id']);
        }
        if (!empty($filters['contact_id']) && $this->dbModel->db()->fieldExists('contact_id', 'crm_communications')) {
            $b->where('contact_id', (int) $filters['contact_id']);
        }
        if (!empty($filters['account_id'])) {
            $b->where('account_id', (int) $filters['account_id']);
        }
        if (!empty($filters['opportunity_id']) && $this->dbModel->db()->fieldExists('opportunity_id', 'crm_communications')) {
            $b->where('opportunity_id', (int) $filters['opportunity_id']);
        }
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }

        if ($q !== '') {
            $b->groupStart()
                ->like('contact_name', $q)
                ->orLike('contact_email', $q)
                ->orLike('contact_phone', $q)
                ->orLike('subject', $q)
                ->orLike('thread_no', $q)
                ->orLike('last_message', $q)
                ->groupEnd();
        }

        $countB = clone $b;
        $total = (int) $countB->countAllResults(false);

        $b->orderBy('last_message_at', 'DESC')->orderBy('id', 'DESC');
        $b->limit($per, ($page - 1) * $per);
        $rows = $b->get()->getResultArray();
        $rows = $this->refreshInstagramListNames($context, $rows);

        $items = array_map(function ($r) use ($context) {
            return $this->conversationDto($context, $r);
        }, $rows);

        return array(
            'items' => $items,
            'total' => $total,
            'pagination' => array(
                'page' => $page,
                'per_page' => $per,
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $per)),
            ),
            'providers' => $this->providerStatuses($context),
        );
    }

    public function getConversation(array $context, $id): array
    {
        $this->assertView($context);
        $row = $this->resolveConversation($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        if (strtolower((string) ($row['channel'] ?? '')) === 'instagram') {
            try {
                $fresh = (new \App\Services\Crm\Social\SocialLeadCaptureService())->refreshInstagramConversation($context, $row);
                if (is_array($fresh) && !empty($fresh['id'])) {
                    $row = $fresh;
                }
            } catch (\Throwable $e) {
            }
        }
        $dto = $this->conversationDto($context, $row);
        $dto['messages'] = $this->listMessages($context, (int) $row['id'], array('per_page' => 100));
        $dto['context'] = $this->crmContext($context, $row);
        return $dto;
    }

    public function createConversation(array $context, array $payload): array
    {
        $this->assertReply($context);
        $this->ensureSchema();
        $channel = $this->normalizeChannel($payload['channel'] ?? 'manual');
        $name = trim((string) ($payload['contact_name'] ?? $payload['name'] ?? $payload['participant_name'] ?? 'Unknown'));
        $email = trim((string) ($payload['contact_email'] ?? $payload['email'] ?? ''));
        $phone = trim((string) ($payload['contact_phone'] ?? $payload['phone'] ?? ''));
        $subject = trim((string) ($payload['subject'] ?? ''));
        $body = trim((string) ($payload['body'] ?? $payload['message'] ?? ''));
        $direction = $this->normalizeDirection($payload['direction'] ?? 'Inbound');

        $data = array(
            'thread_no' => $this->nextThreadNo($context),
            'channel' => $channel,
            'subject' => $subject !== '' ? $subject : null,
            'contact_name' => $name,
            'contact_phone' => $phone !== '' ? $phone : null,
            'contact_email' => $email !== '' ? $email : null,
            'status' => 'Open',
            'owner_user_id' => (int) ($payload['owner_user_id'] ?? $context['user_id'] ?? 0) ?: null,
            'last_message' => $body !== '' ? mb_substr($body, 0, 480) : null,
            'last_message_at' => date('Y-m-d H:i:s'),
        );
        if ($this->dbModel->db()->fieldExists('unread_count', 'crm_communications')) {
            $data['unread_count'] = strcasecmp($direction, 'Inbound') === 0 ? 1 : 0;
        }
        if ($this->dbModel->db()->fieldExists('priority', 'crm_communications')) {
            $data['priority'] = trim((string) ($payload['priority'] ?? 'Normal')) ?: 'Normal';
        }
        if ($this->dbModel->db()->fieldExists('linked_entity_type', 'crm_communications') && !empty($payload['linked_entity_type'])) {
            $data['linked_entity_type'] = trim((string) $payload['linked_entity_type']);
            $data['linked_entity_id'] = (int) ($payload['linked_entity_id'] ?? 0) ?: null;
        }
        if (!empty($payload['lead_id']) && $this->dbModel->db()->fieldExists('lead_id', 'crm_communications')) {
            $data['lead_id'] = (int) $payload['lead_id'];
        }
        if (!empty($payload['external_contact_id']) && $this->dbModel->db()->fieldExists('external_contact_id', 'crm_communications')) {
            $data['external_contact_id'] = trim((string) $payload['external_contact_id']);
        }

        $createCtx = $context;
        $createCtx['_ownership_payload'] = $payload;
        if (!empty($payload['brand_shared'])) {
            $createCtx = $this->model->brandWideContext($createCtx);
            $createCtx['factor_brand_id'] = $this->model->factorBrandId($context);
            $createCtx['_shared_brand_record'] = 1;
            $createCtx['_ownership_payload'] = $payload;
        }
        if (!empty($data['lead_id'])) {
            try {
                $createCtx['_ownership_parent'] = (new \App\Services\Sales\SalesFactorOwnershipService())
                    ->loadAuthorizedParent($this->dbModel, $context, 'sales_leads', (int) $data['lead_id']);
            } catch (\Throwable $e) {
            }
        }
        $id = $this->model->insertRow($createCtx, $data);
        if ($body !== '') {
            $this->addMessage($context, $id, array(
                'direction' => $direction,
                'body' => $body,
                'message_type' => 'Text',
                'channel' => $channel,
                'external_message_id' => trim((string) ($payload['external_message_id'] ?? '')),
            ), false);
        }

        // Auto-match identity when possible (no silent multi-match link)
        $matches = (new CrmCommunicationIdentityResolver())->match($context, array(
            'email' => $email,
            'phone' => $phone,
        ));
        if (count($matches) === 1) {
            $this->linkRecord($context, $id, $matches[0]['entity_type'], $matches[0]['entity_id'], false);
        }

        $this->logEvent($context, 'manual', 'conversation_created', 'Outbound', null, 'ok', null, null, $id, null);
        return $this->getConversation($context, $id);
    }

    public function listMessages(array $context, int $conversationId, array $filters = array()): array
    {
        $this->assertView($context);
        if (!$this->model->tableExists('crm_communication_messages')) {
            return array('items' => array(), 'total' => 0);
        }
        $beforeId = (int) ($filters['before_id'] ?? 0);
        $per = (int) ($filters['per_page'] ?? 50);
        if ($per < 1 || $per > 100) {
            $per = 50;
        }
        $b = $this->model->db()->table('crm_communication_messages');
        $messageCtx = $context;
        $messageCtx['skip_branch_scope'] = 1;
        $this->model->applyTenant($b, $messageCtx);
        $b->where('communication_id', $conversationId);
        if ($beforeId > 0) {
            $b->where('id <', $beforeId);
        }
        $b->orderBy('sent_at', 'DESC')->orderBy('id', 'DESC')->limit($per);
        $rows = array_reverse($b->get()->getResultArray());
        $items = array_map(function ($r) {
            return $this->messageDto($r);
        }, $rows);
        return array('items' => $items, 'total' => count($items));
    }

    public function addMessage(array $context, $conversationId, array $payload, bool $viaProvider = true): array
    {
        $this->assertReply($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $convId = (int) $row['id'];
        $direction = $this->normalizeDirection($payload['direction'] ?? 'Outbound');
        $messageType = trim((string) ($payload['message_type'] ?? 'Text')) ?: 'Text';
        if (strcasecmp($messageType, 'Internal Note') === 0 || strcasecmp($direction, 'Internal') === 0) {
            return $this->addInternalNote($context, $convId, $payload);
        }

        $body = trim((string) ($payload['body'] ?? $payload['body_text'] ?? ''));
        if ($body === '' && !empty($payload['template_id'])) {
            $body = (new CrmMessageTemplateService())->render($context, (int) $payload['template_id'], $payload['variables'] ?? array(), $row);
        }
        if ($body === '') {
            throw new \InvalidArgumentException('Message body is required.');
        }

        $externalId = trim((string) ($payload['external_message_id'] ?? ''));
        if ($externalId !== '' && $this->findByExternalMessageId($context, $externalId)) {
            return $this->messageDto($this->findByExternalMessageId($context, $externalId));
        }

        $channel = $this->normalizeChannel($payload['channel'] ?? $row['channel'] ?? 'manual');
        $providerStatus = 'logged';
        $sendError = null;

        if ($viaProvider && strcasecmp($direction, 'Outbound') === 0) {
            $provider = $this->providerForChannel($channel);
            $send = $provider->sendMessage($context, $row, array('body' => $body));
            if (!$send['ok']) {
                // Manual always ok; external must not fake success
                if ($provider->key() !== 'manual') {
                    throw new \RuntimeException($send['error'] ?: 'Channel not connected.');
                }
            }
            $providerStatus = (string) ($send['provider_status'] ?? 'logged');
            if (!empty($send['external_message_id']) && $externalId === '') {
                $externalId = (string) $send['external_message_id'];
            }
            $sendError = $send['error'] ?? null;
            if ($channel === 'instagram' && empty($payload['automation'])) {
                try {
                    (new \App\Services\Crm\Social\InstagramAutoReplyService())->pauseForHandoff($context, $row);
                } catch (\Throwable $e) {
                    unset($e);
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        if (!$viaProvider && !empty($payload['sent_at'])) {
            $stamp = strtotime((string) $payload['sent_at']);
            if ($stamp !== false) {
                $now = date('Y-m-d H:i:s', $stamp);
            }
        }
        $msg = array(
            'communication_id' => $convId,
            'direction' => $this->storageDirection($direction),
            'body' => $this->sanitizeText($body),
            'sent_at' => $now,
            'created_by' => (int) ($context['user_id'] ?? 0) ?: null,
        );
        $this->applyMessageExtraColumns($msg, array(
            'message_type' => $messageType,
            'channel' => $channel,
            'sender_name' => trim((string) ($payload['sender_name'] ?? ($direction === 'Outbound' ? ($context['display_name'] ?? 'CRM User') : ($row['contact_name'] ?? '')))),
            'sender_address' => trim((string) ($payload['sender_address'] ?? '')),
            'recipient_address' => trim((string) ($payload['recipient_address'] ?? '')),
            'subject' => trim((string) ($payload['subject'] ?? '')),
            'body_html' => null,
            'external_message_id' => $externalId !== '' ? $externalId : null,
            'provider_status' => $providerStatus,
            'received_at' => strcasecmp($direction, 'Inbound') === 0 ? $now : null,
            'metadata_json' => !empty($payload['metadata']) ? json_encode($payload['metadata']) : null,
        ));

        $stored = array(
            'company_id' => (int) ($row['company_id'] ?? ($context['company_id'] ?? 0)),
            'brand_id' => (int) ($row['brand_id'] ?? ($context['brand_id'] ?? 0)),
        );
        if ($this->dbModel->db()->fieldExists('factor_brand_id', 'crm_communication_messages')) {
            $stored['factor_brand_id'] = (string) ($row['factor_brand_id'] ?? ($context['factor_brand_id'] ?? ''));
        }
        $this->model->db()->table('crm_communication_messages')->insert(array_merge($msg, $stored));
        $msgId = (int) $this->model->db()->insertID();

        if (empty($payload['skip_thread_touch'])) {
            $upd = array(
                'last_message' => mb_substr($body, 0, 480),
                'last_message_at' => $now,
            );
            if ($this->dbModel->db()->fieldExists('last_inbound_at', 'crm_communications') && strcasecmp($direction, 'Inbound') === 0) {
                $upd['last_inbound_at'] = $now;
            }
            if ($this->dbModel->db()->fieldExists('last_outbound_at', 'crm_communications') && strcasecmp($direction, 'Outbound') === 0) {
                $upd['last_outbound_at'] = $now;
            }
            if ($this->dbModel->db()->fieldExists('unread_count', 'crm_communications')) {
                if (strcasecmp($direction, 'Inbound') === 0) {
                    $upd['unread_count'] = (int) ($row['unread_count'] ?? 0) + 1;
                }
            }
            if (strcasecmp($direction, 'Inbound') === 0 && in_array((string) ($row['status'] ?? ''), array('Resolved', 'Closed'), true)) {
                $upd['status'] = 'Open';
            }
            $this->model->updateRow($context, $convId, $upd);
        } else {
            $existingAt = strtotime((string) ($row['last_message_at'] ?? ''));
            $stamp = strtotime($now);
            if ($stamp !== false && ($existingAt === false || $stamp >= $existingAt)) {
                $this->model->updateRow($context, $convId, array(
                    'last_message' => mb_substr($body, 0, 480),
                    'last_message_at' => $now,
                ));
            }
        }

        if (empty($payload['skip_thread_touch'])) {
            $this->timelineTouch($context, $row, strcasecmp($direction, 'Inbound') === 0 ? 'message_received' : 'message_logged', mb_substr($body, 0, 120), array(
                'conversation_id' => $convId,
                'message_id' => $msgId,
                'channel' => $channel,
                'direction' => $direction,
            ));
        }

        $this->logEvent($context, $channel, 'message_' . strtolower($direction), $direction, $externalId, $sendError ? 'error' : 'ok', null, $sendError, $convId, $msgId);

        $saved = $this->model->db()->table('crm_communication_messages')->where('id', $msgId)->get()->getRowArray();
        $dto = $this->messageDto($saved ?: $msg);
        if (strcasecmp($direction, 'Inbound') === 0) {
            try {
                $fresh = $this->resolveConversation($context, $convId);
                (new CrmAutomationEngine())->dispatch(
                    $context,
                    'inbound_message',
                    'conversation',
                    $convId,
                    $fresh ?: $row,
                    array('message_id' => $msgId)
                );
            } catch (\Throwable $e) {
            }
        }
        return $dto;
    }

    public function addInternalNote(array $context, $conversationId, array $payload): array
    {
        $this->assertReply($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $body = trim((string) ($payload['body'] ?? $payload['note'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Note body is required.');
        }
        $now = date('Y-m-d H:i:s');
        $msg = array(
            'communication_id' => (int) $row['id'],
            'direction' => 'internal',
            'body' => $this->sanitizeText($body),
            'sent_at' => $now,
            'created_by' => (int) ($context['user_id'] ?? 0) ?: null,
            'company_id' => (int) ($context['company_id'] ?? 0),
            'brand_id' => (int) ($context['brand_id'] ?? 0),
        );
        $this->applyMessageExtraColumns($msg, array(
            'message_type' => 'Internal Note',
            'channel' => $row['channel'] ?? 'manual',
            'sender_name' => (string) ($context['display_name'] ?? 'CRM User'),
            'provider_status' => 'internal',
        ));
        $this->model->db()->table('crm_communication_messages')->insert($msg);
        $msgId = (int) $this->model->db()->insertID();
        $saved = $this->model->db()->table('crm_communication_messages')->where('id', $msgId)->get()->getRowArray();
        return $this->messageDto($saved ?: $msg);
    }

    public function assign(array $context, $conversationId, array $payload): array
    {
        $this->assertAssign($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $uid = array_key_exists('owner_user_id', $payload) || array_key_exists('assigned_user_id', $payload)
            ? (int) ($payload['owner_user_id'] ?? $payload['assigned_user_id'] ?? 0)
            : null;
        $data = array('owner_user_id' => $uid ?: null);
        if ($this->dbModel->db()->fieldExists('assigned_team_id', 'crm_communications') && array_key_exists('assigned_team_id', $payload)) {
            $data['assigned_team_id'] = (int) $payload['assigned_team_id'] ?: null;
        }
        $this->model->updateRow($context, (int) $row['id'], $data);
        $this->timelineTouch($context, $row, 'conversation_assigned', 'Conversation assigned', array(
            'conversation_id' => (int) $row['id'],
            'owner_user_id' => $data['owner_user_id'],
        ));
        $this->logEvent($context, 'manual', 'assign', 'Internal', null, 'ok', null, null, (int) $row['id'], null);
        return $this->getConversation($context, (int) $row['id']);
    }

    public function setStatus(array $context, $conversationId, array $payload): array
    {
        $this->assertAssign($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $status = trim((string) ($payload['status'] ?? ''));
        $allowed = array('Open', 'Pending', 'Waiting on Customer', 'Resolved', 'Closed', 'Spam');
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid status. Allowed: ' . implode(', ', $allowed));
        }
        $data = array('status' => $status);
        if (in_array($status, array('Resolved', 'Closed'), true) && $this->dbModel->db()->fieldExists('closed_at', 'crm_communications')) {
            $data['closed_at'] = date('Y-m-d H:i:s');
        }
        $this->model->updateRow($context, (int) $row['id'], $data);
        $this->timelineTouch($context, $row, 'conversation_status', 'Status → ' . $status, array(
            'conversation_id' => (int) $row['id'],
            'status' => $status,
        ));
        return $this->getConversation($context, (int) $row['id']);
    }

    public function markRead(array $context, $conversationId): array
    {
        $this->assertView($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        if ($this->dbModel->db()->fieldExists('unread_count', 'crm_communications')) {
            $this->model->updateRow($context, (int) $row['id'], array('unread_count' => 0));
        }
        return $this->getConversation($context, (int) $row['id']);
    }

    public function linkRecord(array $context, $conversationId, string $entityType, $entityId, bool $timeline = true): array
    {
        $this->assertLink($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $type = strtolower(trim($entityType));
        $id = (int) $entityId;
        if ($id <= 0) {
            throw new \InvalidArgumentException('entity_id is required.');
        }
        $data = array();
        if ($this->dbModel->db()->fieldExists('linked_entity_type', 'crm_communications')) {
            $data['linked_entity_type'] = $type;
            $data['linked_entity_id'] = $id;
        }
        if ($type === 'lead') {
            $data['lead_id'] = $id;
        } elseif ($type === 'contact' && $this->dbModel->db()->fieldExists('contact_id', 'crm_communications')) {
            $data['contact_id'] = $id;
            // Derive account
            if ($this->dbModel->tableExists('sales_contacts')) {
                $c = $this->dbModel->db()->table('sales_contacts')->where('id', $id)->get()->getRowArray();
                if ($c && !empty($c['account_id'])) {
                    $data['account_id'] = (int) $c['account_id'];
                }
            }
        } elseif ($type === 'account') {
            $data['account_id'] = $id;
        } elseif (($type === 'opportunity' || $type === 'crm_opportunity') && $this->dbModel->db()->fieldExists('opportunity_id', 'crm_communications')) {
            $data['opportunity_id'] = $id;
            $data['linked_entity_type'] = 'crm_opportunity';
            $opp = (new CrmOpportunityService())->resolve($context, $id);
            if ($opp) {
                if (!empty($opp['lead_id'])) {
                    $data['lead_id'] = (int) $opp['lead_id'];
                }
                if (!empty($opp['account_id'])) {
                    $data['account_id'] = (int) $opp['account_id'];
                }
            }
        } else {
            throw new \InvalidArgumentException('Unsupported entity_type. Use lead, contact, account, crm_opportunity.');
        }
        $this->model->updateRow($context, (int) $row['id'], $data);
        if ($timeline) {
            $this->timelineTouch($context, array_merge($row, $data), 'conversation_linked', 'Conversation linked to ' . $type . ' #' . $id, array(
                'conversation_id' => (int) $row['id'],
                'entity_type' => $type,
                'entity_id' => $id,
            ));
        }
        return $this->getConversation($context, (int) $row['id']);
    }

    public function createLeadFromConversation(array $context, $conversationId, array $payload = array()): array
    {
        $this->assertLink($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        if (!empty($row['lead_id'])) {
            return array(
                'conversation' => $this->getConversation($context, (int) $row['id']),
                'lead' => (new SalesLeadService())->get($context, (int) $row['lead_id']),
                'already_linked' => true,
            );
        }
        $channel = strtolower((string) ($row['channel'] ?? 'manual'));
        $instagram = $channel === 'instagram';
        $name = trim((string) ($payload['contact'] ?? $payload['company'] ?? $row['contact_name'] ?? ''));
        if ($name === '' || preg_match('/^\d+$/', $name)) {
            $name = $instagram ? 'Instagram user' : 'Unknown';
        }
        if ($instagram && empty($payload['confirm_new']) && empty($payload['link_lead_id'])) {
            $matches = $this->instagramLeadMatches($context, $name);
            if ($matches) {
                return array(
                    'needs_review' => true,
                    'matches' => $matches,
                    'conversation' => $this->getConversation($context, (int) $row['id']),
                );
            }
        }
        if ($instagram && !empty($payload['link_lead_id'])) {
            $this->linkRecord($context, (int) $row['id'], 'lead', (int) $payload['link_lead_id'], true);
            return array(
                'conversation' => $this->getConversation($context, (int) $row['id']),
                'lead' => (new SalesLeadService())->get($context, (int) $payload['link_lead_id']),
                'already_linked' => true,
            );
        }
        $phone = $instagram ? trim((string) ($payload['phone'] ?? '')) : trim((string) ($payload['phone'] ?? $row['contact_phone'] ?? ''));
        $email = $instagram ? trim((string) ($payload['email'] ?? '')) : trim((string) ($payload['email'] ?? $row['contact_email'] ?? ''));
        $lead = (new SalesLeadService())->create($context, array(
            'origin_module' => 'crm',
            'from_social' => $instagram ? 1 : 0,
            'company' => trim((string) ($payload['company'] ?? $name)),
            'contact' => $name,
            'email' => $email,
            'phone' => $phone,
            'source' => trim((string) ($payload['source'] ?? ($instagram ? 'Instagram DM' : ('Communications · ' . ucfirst($channel))))),
            'notes' => 'Created from conversation ' . ($row['thread_no'] ?? $row['id']),
        ));
        $leadId = (int) ($lead['numeric_id'] ?? 0);
        $this->linkRecord($context, (int) $row['id'], 'lead', $leadId, true);
        return array(
            'conversation' => $this->getConversation($context, (int) $row['id']),
            'lead' => $lead,
            'already_linked' => false,
        );
    }

    /**
     * Match a verified Instagram name to an existing lead. A numeric id is not a match.
     *
     * @param array<string,mixed> $context
     * @return array<int,array<string,mixed>>
     */
    protected function instagramLeadMatches(array $context, string $name): array
    {
        $name = strtolower(ltrim(trim($name), '@'));
        if ($name === '' || $name === 'instagram user' || preg_match('/^\d+$/', $name)) {
            return array();
        }
        $db = new SalesBaseModel();
        if (!$db->tableExists('sales_leads')) {
            return array();
        }
        $b = $db->db()->table('sales_leads');
        $db->applyTenant($b, $context);
        $rows = $b->groupStart()->like('name', $name)->orLike('company_name', $name)->groupEnd()->limit(5)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
                'lead_no' => (string) ($row['lead_no'] ?? ''),
                'source' => (string) ($row['source'] ?? ''),
            );
        }
        return $out;
    }

    public function createActivity(array $context, $conversationId, array $payload): array
    {
        $this->assertReply($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        $related = $this->relatedFromConversation($row);
        if (!$related) {
            throw new \InvalidArgumentException('Link a Lead, Contact, Account, or Opportunity before creating an activity.');
        }
        $payload['related_entity_type'] = $related['type'];
        $payload['related_entity_id'] = $related['id'];
        if (empty($payload['subject']) && empty($payload['title'])) {
            $payload['subject'] = 'Follow-up from conversation ' . ($row['thread_no'] ?? $row['id']);
        }
        $activity = (new SalesActivityService())->create($context, $payload);
        $this->timelineTouch($context, $row, 'activity_from_conversation', 'Activity created from conversation', array(
            'conversation_id' => (int) $row['id'],
            'activity_id' => $activity['numeric_id'] ?? $activity['id'] ?? null,
        ));
        return array('activity' => $activity, 'conversation' => $this->getConversation($context, (int) $row['id']));
    }

    public function identityMatches(array $context, $conversationId): array
    {
        $this->assertView($context);
        $row = $this->resolveConversation($context, $conversationId);
        if (!$row) {
            throw new \InvalidArgumentException('Conversation not found.');
        }
        return array(
            'matches' => (new CrmCommunicationIdentityResolver())->match($context, array(
                'email' => $row['contact_email'] ?? '',
                'phone' => $row['contact_phone'] ?? '',
            )),
        );
    }

    public function providerStatuses(array $context): array
    {
        $out = array();
        foreach ($this->allProviders() as $p) {
            $st = $p->connectionStatus($context);
            $out[] = array(
                'key' => $p->key(),
                'name' => $p->displayName(),
                'connected' => !empty($st['connected']),
                'status' => $st['status'],
                'account_label' => $st['account_label'],
                'last_error' => $st['last_error'],
            );
        }
        return $out;
    }

    public function testProvider(array $context, string $providerKey): array
    {
        $this->assertManageIntegrations($context);
        $p = $this->providerByKey($providerKey);
        $result = $p->testConnection($context);
        $this->logEvent($context, $p->key(), 'test_connection', null, null, $result['ok'] ? 'ok' : 'error', null, $result['ok'] ? null : ($result['message'] ?? 'failed'), null, null);
        return $result;
    }

    public function handleWebhook(array $context, string $providerKey, array $payload, array $headers = array()): array
    {
        $p = $this->providerByKey($providerKey);
        if (!$p->verifyWebhook($context, $payload, $headers)) {
            $this->logEvent($context, $providerKey, 'webhook', 'Inbound', null, 'error', 'invalid_signature', 'Webhook verification failed', null, null);
            throw new \RuntimeException('Webhook verification failed.', 403);
        }
        $parsed = $p->parseInboundWebhook($context, $payload, $headers);
        if (empty($parsed['ok'])) {
            throw new \InvalidArgumentException($parsed['error'] ?? 'Unable to parse webhook.');
        }
        // Idempotent ingest if external id present
        $ext = (string) (($parsed['message']['external_message_id'] ?? '') ?: '');
        if ($ext !== '' && $this->findByExternalMessageId($context, $ext)) {
            return array('duplicate' => true, 'message' => $this->messageDto($this->findByExternalMessageId($context, $ext)));
        }
        return $parsed;
    }

    /* ─── Internals ─────────────────────────────────────────────────────── */

    protected function ensureSchema(): void
    {
        try {
            $installer = new \App\Database\SalesCrmSchemaInstaller();
            if (method_exists($installer, 'ensureCrmCommunicationsSchema')) {
                $installer->ensureCrmCommunicationsSchema();
            }
        } catch (\Throwable $e) {
        }
    }

    protected function inboxContext(array $context): array
    {
        $context['include_brand_shared_rows'] = 1;
        return $context;
    }

    protected function resolveConversation(array $context, $id): ?array
    {
        $context = $this->inboxContext($context);
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (ctype_digit($raw)) {
            return $this->model->findById($context, (int) $raw);
        }
        $b = $this->model->db()->table('crm_communications');
        $this->model->applyTenant($b, $context);
        $b->where('thread_no', $raw)->where('deleted_at IS NULL', null, false);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    protected function channelIsConnected(array $context, string $channel): bool
    {
        $c = $this->normalizeChannel($channel);
        if ($c === 'manual') {
            return true;
        }
        try {
            $st = $this->providerForChannel($c)->connectionStatus($context);
            return !empty($st['connected']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function conversationDto(array $context, array $r): array
    {
        $instagram = $this->instagramPresentation($r);
        $contactName = (string) ($r['contact_name'] ?? '');
        if ($instagram['instagram_title'] !== '') {
            $contactName = $instagram['instagram_title'];
        }
        return array(
            'id' => (int) ($r['id'] ?? 0),
            'public_id' => (string) ($r['thread_no'] ?? ''),
            'thread_no' => (string) ($r['thread_no'] ?? ''),
            'channel' => (string) ($r['channel'] ?? 'manual'),
            'subject' => (string) ($r['subject'] ?? ''),
            'status' => (string) ($r['status'] ?? 'Open'),
            'priority' => (string) ($r['priority'] ?? 'Normal'),
            'assigned_user_id' => (int) ($r['owner_user_id'] ?? 0) ?: null,
            'owner_user_id' => (int) ($r['owner_user_id'] ?? 0) ?: null,
            'primary_participant_name' => $contactName,
            'primary_participant_address' => (string) (($r['contact_email'] ?? '') ?: ($r['contact_phone'] ?? '')),
            'contact_name' => $contactName,
            'external_contact_id' => (string) ($r['external_contact_id'] ?? ''),
            'instagram_username' => $instagram['instagram_username'],
            'instagram_display_name' => $instagram['instagram_display_name'],
            'instagram_profile_pic' => $instagram['instagram_profile_pic'],
            'instagram_title' => $instagram['instagram_title'],
            'contact_email' => (string) ($r['contact_email'] ?? ''),
            'contact_phone' => (string) ($r['contact_phone'] ?? ''),
            'last_message' => (string) ($r['last_message'] ?? ''),
            'last_message_at' => (string) ($r['last_message_at'] ?? ''),
            'unread_count' => (int) ($r['unread_count'] ?? 0),
            'lead_id' => (int) ($r['lead_id'] ?? 0) ?: null,
            'contact_id' => (int) ($r['contact_id'] ?? 0) ?: null,
            'account_id' => (int) ($r['account_id'] ?? 0) ?: null,
            'opportunity_id' => (int) ($r['opportunity_id'] ?? 0) ?: null,
            'linked_entity_type' => (string) ($r['linked_entity_type'] ?? ''),
            'linked_entity_id' => (int) ($r['linked_entity_id'] ?? 0) ?: null,
            'created_at' => (string) ($r['created_at'] ?? ''),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'href' => '#crm/communications?thread=' . (int) ($r['id'] ?? 0),
            'channel_connected' => $this->channelIsConnected($context, (string) ($r['channel'] ?? 'manual')),
            'reply_available' => $this->replyAvailable($r),
        );
    }

    /**
     * @param array<string,mixed> $context
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    protected function refreshInstagramListNames(array $context, array $rows)
    {
        $done = 0;
        foreach ($rows as $index => $row) {
            if ($done >= 1) {
                break;
            }
            if (strtolower((string) ($row['channel'] ?? '')) !== 'instagram') {
                continue;
            }
            $name = trim((string) ($row['contact_name'] ?? ''));
            if ($name !== '' && !preg_match('/^[0-9]{8,}$/', $name) && strpos($name, 'Instagram ') !== 0) {
                continue;
            }
            $done++;
            try {
                $fresh = (new \App\Services\Crm\Social\SocialLeadCaptureService())->refreshInstagramProfile($context, $row);
                if (is_array($fresh) && !empty($fresh['id'])) {
                    $rows[$index] = $fresh;
                }
            } catch (\Throwable $e) {
            }
        }
        return $rows;
    }

    /**
     * @param array<string,mixed> $r
     * @return array{instagram_username:string,instagram_display_name:string,instagram_profile_pic:string,instagram_title:string}
     */
    protected function instagramPresentation(array $r)
    {
        $empty = array(
            'instagram_username' => '',
            'instagram_display_name' => '',
            'instagram_profile_pic' => '',
            'instagram_title' => '',
        );
        if (strtolower((string) ($r['channel'] ?? '')) !== 'instagram') {
            return $empty;
        }
        $meta = array();
        if (!empty($r['meta_json'])) {
            $decoded = json_decode((string) $r['meta_json'], true);
            if (is_array($decoded) && isset($decoded['instagram']) && is_array($decoded['instagram'])) {
                $meta = $decoded['instagram'];
            }
        }
        $username = ltrim(trim((string) ($meta['username'] ?? '')), '@');
        if ($username !== '' && preg_match('/^\d+$/', $username)) {
            $username = '';
        }
        $stored = trim((string) ($r['contact_name'] ?? ''));
        if ($username === '' && strpos($stored, '@') === 0 && !preg_match('/^@\d+$/', $stored)) {
            $username = ltrim($stored, '@');
        }
        $display = trim((string) ($meta['name'] ?? ''));
        if ($display !== '' && preg_match('/^\d+$/', $display)) {
            $display = '';
        }
        $pic = trim((string) ($meta['profile_pic'] ?? ''));
        if (stripos($pic, 'https://') !== 0 || strlen($pic) > 500) {
            $pic = '';
        }
        $id = trim((string) ($meta['igsid'] ?? ''));
        if ($id === '') {
            $id = trim((string) ($r['external_contact_id'] ?? ''));
        }
        if ($id === '') {
            $id = trim((string) ($r['contact_phone'] ?? ''));
        }
        if (!preg_match('/^[0-9]{8,}$/', $id) && preg_match('/^[0-9]{8,}$/', $stored)) {
            $id = $stored;
        }
        $title = $username !== '' ? ('@' . $username) : '';
        if ($title === '') {
            $digits = preg_replace('/\D+/', '', $id);
            $title = $digits !== '' ? ('Instagram user ·••' . substr($digits, -4)) : ($stored !== '' ? $stored : 'Instagram');
        }
        return array(
            'instagram_username' => $username !== '' ? ('@' . $username) : '',
            'instagram_display_name' => $display,
            'instagram_profile_pic' => $pic,
            'instagram_title' => $title,
        );
    }

    protected function replyAvailable(array $r): bool
    {
        if (strtolower((string) ($r['channel'] ?? '')) !== 'instagram') {
            return true;
        }
        foreach (array('external_contact_id', 'contact_phone') as $key) {
            $value = preg_replace('/\D+/', '', (string) ($r[$key] ?? ''));
            if ($value !== '' && preg_match('/^[0-9]{15,20}$/', $value)) {
                return true;
            }
        }
        return false;
    }

    protected function messageDto(array $r): array
    {
        $dir = (string) ($r['direction'] ?? 'in');
        $map = array('in' => 'Inbound', 'out' => 'Outbound', 'internal' => 'Internal', 'system' => 'System');
        $direction = $map[strtolower($dir)] ?? (in_array($dir, array('Inbound', 'Outbound', 'Internal', 'System'), true) ? $dir : 'Inbound');
        return array(
            'id' => (int) ($r['id'] ?? 0),
            'conversation_id' => (int) ($r['communication_id'] ?? 0),
            'direction' => $direction,
            'channel' => (string) ($r['channel'] ?? ''),
            'message_type' => (string) ($r['message_type'] ?? 'Text'),
            'sender_name' => (string) ($r['sender_name'] ?? ''),
            'sender_address' => (string) ($r['sender_address'] ?? ''),
            'body_text' => (string) ($r['body'] ?? ''),
            'body' => (string) ($r['body'] ?? ''),
            'subject' => (string) ($r['subject'] ?? ''),
            'external_message_id' => (string) ($r['external_message_id'] ?? ''),
            'provider_status' => (string) ($r['provider_status'] ?? ''),
            'sent_at' => (string) ($r['sent_at'] ?? ''),
            'created_by' => (int) ($r['created_by'] ?? 0) ?: null,
            'is_internal' => strcasecmp($direction, 'Internal') === 0 || strcasecmp((string) ($r['message_type'] ?? ''), 'Internal Note') === 0,
        );
    }

    protected function crmContext(array $context, array $row): array
    {
        $out = array(
            'state' => 'unknown',
            'lead' => null,
            'contact' => null,
            'account' => null,
            'opportunity' => null,
            'matches' => array(),
            'actions' => array('create_lead', 'link_lead', 'link_contact', 'mark_spam'),
        );
        if (!empty($row['lead_id'])) {
            try {
                $lead = (new SalesLeadService())->get($context, (int) $row['lead_id']);
                $out['state'] = 'lead';
                $out['lead'] = $lead;
                $out['actions'] = array('open_lead', 'create_activity', 'add_note', 'create_opportunity');
                // Never expose send-to-sales
            } catch (\Throwable $e) {
            }
        }
        if (!empty($row['contact_id']) && $this->dbModel->tableExists('sales_contacts')) {
            $c = $this->dbModel->db()->table('sales_contacts')->where('id', (int) $row['contact_id'])->get()->getRowArray();
            if ($c) {
                $out['state'] = $out['state'] === 'unknown' ? 'contact' : $out['state'];
                $out['contact'] = array(
                    'id' => (int) $c['id'],
                    'name' => (string) ($c['name'] ?? ''),
                    'email' => (string) ($c['email'] ?? ''),
                    'account_id' => (int) ($c['account_id'] ?? 0) ?: null,
                );
                if ($out['state'] === 'contact') {
                    $out['actions'] = array('open_contact', 'open_account', 'create_activity', 'add_note');
                }
            }
        }
        if (!empty($row['account_id']) && $this->dbModel->tableExists('sales_accounts')) {
            $a = $this->dbModel->db()->table('sales_accounts')->where('id', (int) $row['account_id'])->get()->getRowArray();
            if ($a) {
                $out['account'] = array(
                    'id' => (int) $a['id'],
                    'name' => (string) ($a['name'] ?? ''),
                    'account_type' => (string) ($a['account_type'] ?? 'Prospect'),
                );
            }
        }
        if (!empty($row['opportunity_id'])) {
            try {
                $opp = (new CrmOpportunityService())->get($context, (int) $row['opportunity_id']);
                $out['opportunity'] = $opp;
                $out['state'] = 'opportunity';
                $out['actions'] = array('open_opportunity', 'create_activity', 'add_note');
            } catch (\Throwable $e) {
            }
        }
        if ($out['state'] === 'unknown') {
            $out['matches'] = (new CrmCommunicationIdentityResolver())->match($context, array(
                'email' => $row['contact_email'] ?? '',
                'phone' => $row['contact_phone'] ?? '',
            ));
            if (count($out['matches']) > 1) {
                $out['state'] = 'ambiguous';
                $out['actions'] = array('choose_record', 'create_lead', 'mark_spam');
            }
        }
        return $out;
    }

    protected function relatedFromConversation(array $row): ?array
    {
        if (!empty($row['opportunity_id'])) {
            return array('type' => 'crm_opportunity', 'id' => (int) $row['opportunity_id']);
        }
        if (!empty($row['lead_id'])) {
            return array('type' => 'lead', 'id' => (int) $row['lead_id']);
        }
        if (!empty($row['account_id'])) {
            return array('type' => 'account', 'id' => (int) $row['account_id']);
        }
        if (!empty($row['contact_id']) && $this->dbModel->tableExists('sales_contacts')) {
            $c = $this->dbModel->db()->table('sales_contacts')->where('id', (int) $row['contact_id'])->get()->getRowArray();
            if ($c && !empty($c['account_id'])) {
                return array('type' => 'account', 'id' => (int) $c['account_id']);
            }
        }
        return null;
    }

    protected function timelineTouch(array $context, array $row, string $event, string $detail, array $meta = array()): void
    {
        try {
            $tl = new CrmTimelineService();
            $related = $this->relatedFromConversation($row);
            if (!$related) {
                return;
            }
            $type = $related['type'] === 'crm_opportunity' ? 'crm_opportunity' : $related['type'];
            $tl->add($context, $type, (int) $related['id'], $event, $detail, $meta);
        } catch (\Throwable $e) {
        }
    }

    protected function nextThreadNo(array $context): string
    {
        $year = date('Y');
        $prefix = 'THR-' . $year . '-';
        $b = $this->model->db()->table('crm_communications');
        $this->model->applyTenant($b, $context);
        $b->like('thread_no', $prefix, 'after')->orderBy('id', 'DESC')->limit(1);
        $last = $b->get()->getRowArray();
        $n = 1;
        if ($last && preg_match('/(\d+)$/', (string) $last['thread_no'], $m)) {
            $n = (int) $m[1] + 1;
        }
        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    protected function normalizeChannel(string $channel): string
    {
        $c = strtolower(trim($channel));
        $map = array(
            'manual' => 'manual', 'crm' => 'manual', 'log' => 'manual',
            'email' => 'email',
            'whatsapp' => 'whatsapp', 'wa' => 'whatsapp',
            'website' => 'website', 'chat' => 'website', 'web' => 'website',
            'facebook' => 'facebook', 'instagram' => 'instagram', 'meta' => 'meta',
        );
        return $map[$c] ?? ($c !== '' ? $c : 'manual');
    }

    protected function normalizeDirection(string $direction): string
    {
        $d = strtolower(trim($direction));
        if (in_array($d, array('in', 'inbound'), true)) {
            return 'Inbound';
        }
        if (in_array($d, array('out', 'outbound'), true)) {
            return 'Outbound';
        }
        if (in_array($d, array('internal', 'note'), true)) {
            return 'Internal';
        }
        if ($d === 'system') {
            return 'System';
        }
        return 'Outbound';
    }

    protected function storageDirection(string $direction): string
    {
        if ($direction === 'Inbound') {
            return 'in';
        }
        if ($direction === 'Outbound') {
            return 'out';
        }
        if ($direction === 'Internal') {
            return 'internal';
        }
        return 'system';
    }

    protected function applyMessageExtraColumns(array &$msg, array $extra): void
    {
        if (!$this->model->tableExists('crm_communication_messages')) {
            return;
        }
        foreach ($extra as $col => $val) {
            if ($this->dbModel->db()->fieldExists($col, 'crm_communication_messages')) {
                $msg[$col] = $val;
            }
        }
    }

    protected function findByExternalMessageId(array $context, string $externalId): ?array
    {
        if ($externalId === '' || !$this->dbModel->db()->fieldExists('external_message_id', 'crm_communication_messages')) {
            return null;
        }
        $b = $this->model->db()->table('crm_communication_messages');
        $this->model->applyTenant($b, $context);
        $b->where('external_message_id', $externalId)->limit(1);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    protected function sanitizeText(string $text): string
    {
        $text = strip_tags($text);
        return trim($text);
    }

    protected function logEvent(array $context, string $provider, string $action, ?string $direction, ?string $externalId, string $status, ?string $code, ?string $error, ?int $convId, ?int $msgId): void
    {
        if (!$this->model->tableExists('crm_communication_events')) {
            return;
        }
        try {
            $this->model->db()->table('crm_communication_events')->insert(array(
                'company_id' => (int) ($context['company_id'] ?? 0),
                'brand_id' => (int) ($context['brand_id'] ?? 0),
                'provider' => $provider,
                'action' => $action,
                'direction' => $direction,
                'external_id' => $externalId,
                'status' => $status,
                'error_code' => $code,
                'error_message' => $error ? mb_substr($error, 0, 480) : null,
                'conversation_id' => $convId,
                'message_id' => $msgId,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    /** @return CrmCommunicationProviderInterface[] */
    protected function allProviders(): array
    {
        return array(
            new ManualCommunicationProvider(),
            new EmailCommunicationProvider(),
            new WhatsAppCommunicationProvider(),
            new WebsiteChatCommunicationProvider(),
            new InstagramCommunicationProvider(),
            new MetaCommunicationProvider(),
        );
    }

    protected function providerForChannel(string $channel): CrmCommunicationProviderInterface
    {
        $c = $this->normalizeChannel($channel);
        if ($c === 'email') {
            return new EmailCommunicationProvider();
        }
        if ($c === 'whatsapp') {
            return new WhatsAppCommunicationProvider();
        }
        if ($c === 'website') {
            return new WebsiteChatCommunicationProvider();
        }
        if ($c === 'instagram') {
            return new InstagramCommunicationProvider();
        }
        if (in_array($c, array('facebook', 'meta'), true)) {
            return new MetaCommunicationProvider();
        }
        return new ManualCommunicationProvider();
    }

    protected function providerByKey(string $key): CrmCommunicationProviderInterface
    {
        foreach ($this->allProviders() as $p) {
            if ($p->key() === strtolower(trim($key))) {
                return $p;
            }
        }
        throw new \InvalidArgumentException('Unknown provider: ' . $key);
    }

    protected function assertView(array $context): void
    {
        if (!$this->access->can($context, 'communications.view') && !$this->access->can($context, 'crm.view') && !$this->access->can($context, 'leads.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: communications.view', 403);
        }
    }

    protected function assertReply(array $context): void
    {
        if (!$this->access->can($context, 'communications.reply') && !$this->access->can($context, 'communications.view') && !$this->access->can($context, 'leads.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: communications.reply', 403);
        }
    }

    protected function assertAssign(array $context): void
    {
        if (!$this->access->can($context, 'communications.assign') && !$this->access->can($context, 'crm.view') && empty($context['is_admin'])) {
            // Managers/admins or lead viewers can assign in Phase 6
            if (!$this->access->can($context, 'leads.view')) {
                throw new \RuntimeException('Not allowed: communications.assign', 403);
            }
        }
    }

    protected function assertLink(array $context): void
    {
        if (!$this->access->can($context, 'communications.link') && !$this->access->can($context, 'leads.create') && !$this->access->can($context, 'leads.view') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: communications.link', 403);
        }
    }

    protected function assertManageIntegrations(array $context): void
    {
        if (!$this->access->can($context, 'integrations.manage') && !$this->access->can($context, 'settings.manage') && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed: integrations.manage', 403);
        }
    }
}
