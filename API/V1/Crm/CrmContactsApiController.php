<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmContactModel;

class CrmContactsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $items = (new CrmContactModel())->listContacts($this->getSalesContext(), $this->crmFilters());
            return $this->crmJsonSuccess(array('items' => $items, 'total' => count($items)));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->crmPayload();
            $name = trim((string) ($payload['name'] ?? trim((string) ($payload['first_name'] ?? '') . ' ' . (string) ($payload['last_name'] ?? ''))));
            if ($name === '') {
                return $this->crmJsonError('Contact name is required.', 422);
            }
            $model = new CrmContactModel();
            $row = array(
                'name' => $name,
                'first_name' => trim((string) ($payload['first_name'] ?? '')),
                'last_name' => trim((string) ($payload['last_name'] ?? '')),
                'email' => trim((string) ($payload['email'] ?? '')),
                'phone' => trim((string) ($payload['phone'] ?? ($payload['mobile'] ?? ''))),
                'mobile' => trim((string) ($payload['mobile'] ?? '')),
                'designation' => trim((string) ($payload['designation'] ?? '')),
                'account_id' => (int) ($payload['account_id'] ?? 0) ?: null,
                'is_primary' => !empty($payload['is_primary']) ? 1 : 0,
                'status' => 'Active',
                'created_by' => (int) ($this->getSalesContext()['user_id'] ?? 0),
            );
            $id = $model->insertRow($this->getSalesContext(), $row);
            $accountId = (int) ($row['account_id'] ?? 0);
            if ($accountId > 0) {
                try {
                    (new \App\Services\Crm\CrmTimelineService())->add(
                        $this->getSalesContext(),
                        'account',
                        $accountId,
                        'contact_created',
                        'Contact created: ' . $name
                    );
                } catch (\Throwable $e) {
                }
            }
            $saved = $model->findById($this->getSalesContext(), $id);
            return $this->crmJsonSuccess($saved ?: array('id' => $id), 'Contact created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $row = (new CrmContactModel())->findById($this->getSalesContext(), (int) $id);
            if (!$row) {
                return $this->crmJsonError('Contact not found.', 404);
            }
            return $this->crmJsonSuccess($row);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
