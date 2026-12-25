<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesEmailChannelService;

class SalesEmailChannelApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $filters = array(
                'q' => (string) ($this->request->getGet('q') ?? ''),
                'status' => (string) ($this->request->getGet('status') ?? ''),
                'direction' => (string) ($this->request->getGet('direction') ?? ''),
                'from' => (string) ($this->request->getGet('from') ?? ''),
                'to' => (string) ($this->request->getGet('to') ?? ''),
                'page' => (int) ($this->request->getGet('page') ?? 1),
                'per_page' => (int) ($this->request->getGet('per_page') ?? 25),
            );
            return $this->salesJsonSuccess((new SalesEmailChannelService())->page($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveMailbox()
    {
        try {
            return $this->salesJsonSuccess((new SalesEmailChannelService())->saveMailbox($this->getSalesContext(), $this->salesPayload()), 'Mailbox saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function setDefault($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesEmailChannelService())->setDefault($this->getSalesContext(), (int) $id), 'Default mailbox updated.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function setStatus($id = 0)
    {
        try {
            $active = !empty($this->salesPayload()['active']);
            return $this->salesJsonSuccess((new SalesEmailChannelService())->setStatus($this->getSalesContext(), (int) $id, $active), $active ? 'Mailbox activated.' : 'Mailbox paused.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function testMailbox($id = 0)
    {
        try {
            $to = (string) ($this->salesPayload()['to_email'] ?? '');
            return $this->salesJsonSuccess((new SalesEmailChannelService())->testSmtp($this->getSalesContext(), (int) $id, $to));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
