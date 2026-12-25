<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmCommunicationService;
use App\Services\Crm\CrmMessageTemplateService;

class CrmCommunicationsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $filters = array_merge($this->crmFilters(), array(
                'channel' => trim((string) $this->request->getGet('channel')),
                'scope' => trim((string) ($this->request->getGet('scope') ?: $this->request->getGet('filter'))),
                'lead_id' => (int) $this->request->getGet('lead_id'),
                'contact_id' => (int) $this->request->getGet('contact_id'),
                'account_id' => (int) $this->request->getGet('account_id'),
                'opportunity_id' => (int) $this->request->getGet('opportunity_id'),
                'owner_user_id' => (int) $this->request->getGet('owner_user_id'),
            ));
            return $this->crmJsonSuccess((new CrmCommunicationService())->listConversations($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $dto = (new CrmCommunicationService())->createConversation($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Conversation created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->getConversation($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function messages($id = 0)
    {
        try {
            $filters = array(
                'before_id' => (int) $this->request->getGet('before_id'),
                'per_page' => (int) ($this->request->getGet('per_page') ?: 50),
            );
            $row = (new CrmCommunicationService())->getConversation($this->getSalesContext(), $id);
            return $this->crmJsonSuccess((new CrmCommunicationService())->listMessages($this->getSalesContext(), (int) $row['id'], $filters));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function postMessage($id = 0)
    {
        try {
            $dto = (new CrmCommunicationService())->addMessage($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Message saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function internalNote($id = 0)
    {
        try {
            $dto = (new CrmCommunicationService())->addInternalNote($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Internal note added.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function assign($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->assign($this->getSalesContext(), $id, $this->crmPayload()), 'Assigned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function status($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->setStatus($this->getSalesContext(), $id, $this->crmPayload()), 'Status updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function link($id = 0)
    {
        try {
            $p = $this->crmPayload();
            $type = (string) ($p['entity_type'] ?? $p['linked_entity_type'] ?? '');
            $entityId = $p['entity_id'] ?? $p['linked_entity_id'] ?? 0;
            return $this->crmJsonSuccess(
                (new CrmCommunicationService())->linkRecord($this->getSalesContext(), $id, $type, $entityId),
                'Linked.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createLead($id = 0)
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmCommunicationService())->createLeadFromConversation($this->getSalesContext(), $id, $this->crmPayload()),
                'Lead created and linked.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createActivity($id = 0)
    {
        try {
            return $this->crmJsonSuccess(
                (new CrmCommunicationService())->createActivity($this->getSalesContext(), $id, $this->crmPayload()),
                'Activity created.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function markRead($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->markRead($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function matches($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->identityMatches($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function providers()
    {
        try {
            return $this->crmJsonSuccess(array('items' => (new CrmCommunicationService())->providerStatuses($this->getSalesContext())));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function testProvider($provider = '')
    {
        try {
            return $this->crmJsonSuccess((new CrmCommunicationService())->testProvider($this->getSalesContext(), (string) $provider));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function webhook($provider = '')
    {
        try {
            $headers = array();
            foreach (array('X-Hub-Signature-256', 'X-Hub-Signature', 'Authorization', 'X-Webhook-Token') as $h) {
                $v = $this->request->getHeaderLine($h);
                if ($v !== '') {
                    $headers[$h] = $v;
                }
            }
            $data = (new CrmCommunicationService())->handleWebhook(
                $this->getSalesContext(),
                (string) $provider,
                $this->crmPayload(),
                $headers
            );
            return $this->crmJsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function templates()
    {
        try {
            return $this->crmJsonSuccess((new CrmMessageTemplateService())->list($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function templateCreate()
    {
        try {
            return $this->crmJsonSuccess((new CrmMessageTemplateService())->create($this->getSalesContext(), $this->crmPayload()), 'Template saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function templateUpdate($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmMessageTemplateService())->update($this->getSalesContext(), (int) $id, $this->crmPayload()), 'Template updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function templateDelete($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmMessageTemplateService())->delete($this->getSalesContext(), (int) $id), 'Template deleted.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
