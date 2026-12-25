<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class PortalTicketsApiController extends CustomerPortalTicketController
{

    public function conversation($ticketId)
    {
        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();
            $ticket = $ticketService->getPortalTicketDetail($ticketId, $context);

            if (!$ticket) {
                return $this->response
                    ->setStatusCode(404)
                    ->setJSON(array('success' => false, 'message' => 'Ticket not found.'));
            }

            return $this->response->setJSON(
                array(
                    'success' => true,
                    'ticket_id' => $ticketId,
                    'conversation' => isset($ticket['conversation'])
                        ? $ticket['conversation']
                        : array()
                )
            );
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal Conversation Error [' . $ticketId . ']: ' . $e->getMessage());

            return $this->response
                ->setStatusCode(403)
                ->setJSON(array('success' => false, 'message' => 'Customer portal access is required.'));
        }
    }

    public function reply($ticketId)
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->response
                ->setStatusCode(405)
                ->setJSON(array('success' => false, 'message' => 'POST request required.'));
        }

        $isPortalForm = (string) $this->request->getPost('portal_form') === '1';

        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();

            $files = $this->request->getFiles();
            $attachments = isset($files['attachments'])
                ? $files['attachments']
                : array();

            $result = $ticketService->addPortalCustomerReply(
                $ticketId,
                $context,
                trim((string) $this->request->getPost('message')),
                $attachments
            );

            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_success', 'Reply added successfully.');
            }

            return $this->response->setJSON(
                array(
                    'success' => true,
                    'message' => 'Reply added successfully.',
                    'message_id' => isset($result['message_id'])
                        ? $result['message_id']
                        : null,
                    'attachment_count' => isset($result['attachments'])
                        && is_array($result['attachments'])
                            ? count($result['attachments'])
                            : 0
                )
            );
        } catch (\InvalidArgumentException $e) {
            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_error', $e->getMessage());
            }

            return $this->response
                ->setStatusCode(422)
                ->setJSON(array('success' => false, 'message' => $e->getMessage()));
        } catch (\RuntimeException $e) {
            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_error', $e->getMessage());
            }

            return $this->response
                ->setStatusCode(403)
                ->setJSON(array('success' => false, 'message' => $e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal Reply Error [' . $ticketId . ']: ' . $e->getMessage());

            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_error', 'Reply could not be saved.');
            }

            return $this->response
                ->setStatusCode(500)
                ->setJSON(array('success' => false, 'message' => 'Reply could not be saved.'));
        }
    }

    public function close($ticketId)
    {
        return $this->portalStatusAction($ticketId, 'close');
    }

    public function reopen($ticketId)
    {
        return $this->portalStatusAction($ticketId, 'reopen');
    }

    public function viewAttachment($ticketId, $attachmentId)
    {
        return $this->serveAttachment($ticketId, $attachmentId, false);
    }

    public function downloadAttachment($ticketId, $attachmentId)
    {
        return $this->serveAttachment($ticketId, $attachmentId, true);
    }
}
