<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesSupportBridgeService;

class SalesSupportApiController extends SalesBaseController
{
    protected function bridge(): SalesSupportBridgeService
    {
        return new SalesSupportBridgeService();
    }

    public function index()
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->desk($this->getSalesContext(), $this->salesFilters()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->salesPayload();
            $payload['files'] = $this->uploadedFiles();
            return $this->salesJsonSuccess($this->bridge()->createTicket($this->getSalesContext(), $payload), 'Ticket created.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $data = $this->bridge()->showTicket($this->getSalesContext(), $id);
            $data['events'] = array();
            $data['knowledge'] = array();
            try {
                $addons = new \App\Services\Sales\SalesCalendarService();
                $data['events'] = $addons->forTicket($this->getSalesContext(), (string) ($data['id'] ?? ''));
                $data['knowledge'] = $addons->knowledgeForTicket($this->getSalesContext(), (int) ($data['numeric_id'] ?? 0));
            } catch (\Throwable $ignored) {
            }
            return $this->salesJsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function updateStatus($id = 0)
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->changeStatus($this->getSalesContext(), $id, (string) ($this->salesPayload()['status'] ?? '')), 'Status updated.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function resolve($id = 0)
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->changeStatus($this->getSalesContext(), $id, 'resolved'), 'Ticket resolved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function reply($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $payload['files'] = $this->uploadedFiles();
            return $this->salesJsonSuccess($this->bridge()->replyTicket($this->getSalesContext(), $id, $payload), 'Reply saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function note($id = 0)
    {
        try {
            $payload = $this->salesPayload();
            $payload['files'] = $this->uploadedFiles();
            return $this->salesJsonSuccess($this->bridge()->noteTicket($this->getSalesContext(), $id, $payload), 'Internal note saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function attachment($id = 0)
    {
        try {
            $file = $this->bridge()->staffAttachment($this->getSalesContext(), (int) $id);
            return $this->response->download($file['path'], null)->setFileName($file['name']);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function uploadedFiles(): array
    {
        $files = $this->request->getFileMultiple('attachments');
        if (is_array($files) && $files) {
            return $files;
        }
        $one = $this->request->getFile('attachments');
        return $one ? array($one) : array();
    }

    public function assign($id = 0)
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->assignTicket($this->getSalesContext(), $id, $this->salesPayload()), 'Ticket assigned.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function createQuery()
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->createQuery($this->getSalesContext(), $this->salesPayload()), 'Query captured.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function convertQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->convertQuery($this->getSalesContext(), $id), 'Ticket created in Customer Support.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function linkQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->linkQuery($this->getSalesContext(), $id, $this->salesPayload()), 'Query linked to the existing ticket.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function spamQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->spamQuery($this->getSalesContext(), $id), 'Query marked as spam.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function noteQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->noteQuery($this->getSalesContext(), $id, $this->salesPayload()), 'Note saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function replyQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->replyQuery($this->getSalesContext(), $id, $this->salesPayload()), 'Reply saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function assignQuery($id = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->assignQuery($this->getSalesContext(), $id, $this->salesPayload()), 'Query assigned for triage.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveFaq($id = 0)
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->saveFaq($this->getSalesContext(), $this->salesPayload(), (int) $id), 'FAQ saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveSlaPolicies()
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->saveSlaPolicies($this->getSalesContext(), $this->salesPayload()), 'SLA policies saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveSettings()
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->saveSettings($this->getSalesContext(), $this->salesPayload()), 'Support settings saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function forOrder($orderNo = '')
    {
        try {
            return $this->salesJsonSuccess($this->bridge()->forOrder($this->getSalesContext(), (string) $orderNo));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function ingest()
    {
        try {
            $payload = $this->salesPayload();
            $payload['source'] = $payload['source'] ?? 'Email';
            return $this->salesJsonSuccess($this->bridge()->createQuery($this->getSalesContext(), $payload), 'Incoming message captured as a query.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
