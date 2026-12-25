<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesCalendarService;

/**
 * Additive calendar, quick text, and FAQ links.
 * These actions never change a support ticket.
 * PHP 7.4 compatible.
 */
class SalesCalendarApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $from = (string) ($this->request->getGet('from') ?: date('Y-m-d', strtotime('sunday this week') ?: time()));
            $to = (string) ($this->request->getGet('to') ?: date('Y-m-d', strtotime($from . ' +6 days')));
            return $this->salesJsonSuccess((new SalesCalendarService())->listEvents($this->getSalesContext(), $from, $to));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function save($id = 0)
    {
        try {
            $saved = (new SalesCalendarService())->save($this->getSalesContext(), $this->salesPayload(), (int) $id);
            return $this->salesJsonSuccess($saved, 'Event saved. The linked ticket was not changed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function status($id = 0)
    {
        try {
            $status = (string) ($this->salesPayload()['status'] ?? '');
            $saved = (new SalesCalendarService())->setStatus($this->getSalesContext(), (int) $id, $status);
            return $this->salesJsonSuccess($saved, 'Event updated. The linked ticket was not changed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function quickTexts()
    {
        try {
            return $this->salesJsonSuccess((new SalesCalendarService())->quickTexts($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveQuickText()
    {
        try {
            return $this->salesJsonSuccess((new SalesCalendarService())->saveQuickText($this->getSalesContext(), $this->salesPayload()), 'Saved reply stored.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function linkKnowledge()
    {
        try {
            $payload = $this->salesPayload();
            $rows = (new SalesCalendarService())->linkKnowledge(
                $this->getSalesContext(),
                (int) ($payload['ticket_id'] ?? 0),
                (int) ($payload['faq_id'] ?? 0)
            );
            return $this->salesJsonSuccess($rows, 'FAQ linked. The ticket was not changed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function unlinkKnowledge()
    {
        try {
            (new SalesCalendarService())->unlinkKnowledge($this->getSalesContext(), (int) ($this->salesPayload()['id'] ?? 0));
            return $this->salesJsonSuccess(array('removed' => true), 'FAQ link removed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
