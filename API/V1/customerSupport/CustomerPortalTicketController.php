<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\TicketService;

/**
 * CustomerPortalTicketController
 *
 * Customer-side public conversation, reply and attachment endpoints.
 * Uses Build 10A explicit portal identity mapping and never trusts customer IDs
 * supplied by the browser.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalTicketController extends CustomerPortalBaseController
{


    /**
     * Close a Resolved ticket. Raiser only.
     *
     * @param string $ticketId
     * @return mixed
     */

    /**
     * Reopen a Resolved or Closed ticket. Raiser only. Reason is required.
     *
     * @param string $ticketId
     * @return mixed
     */

    /**
     * @param string $ticketId
     * @param string $action
     * @return mixed
     */
    protected function portalStatusAction($ticketId, $action)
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
            if ($action === 'reopen') {
                $result = $ticketService->reopenPortalCustomerTicket(
                    $ticketId,
                    $context,
                    (string) $this->request->getPost('reason')
                );
                $message = isset($result['message'])
                    ? $result['message']
                    : 'Ticket reopened successfully.';
            } else {
                $result = $ticketService->closePortalCustomerTicket(
                    $ticketId,
                    $context
                );
                $message = isset($result['message'])
                    ? $result['message']
                    : 'Ticket closed successfully.';
            }

            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_success', $message);
            }

            return $this->response->setJSON(array(
                'success' => true,
                'message' => $message,
                'to_status' => isset($result['to_status']) ? $result['to_status'] : null
            ));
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
            log_message('error', 'Customer Portal ' . $action . ' Error [' . $ticketId . ']: ' . $e->getMessage());

            if ($isPortalForm) {
                return redirect()->to(
                    site_url('customer-support/portal/tickets/' . rawurlencode($ticketId))
                )->with('customer_portal_error', 'Ticket status could not be updated.');
            }

            return $this->response
                ->setStatusCode(500)
                ->setJSON(array('success' => false, 'message' => 'Ticket status could not be updated.'));
        }
    }


    protected function serveAttachment($ticketId, $attachmentId, $forceDownload)
    {
        try {
            $context = $this->requirePortalContext();
            $ticketService = new TicketService();
            $attachment = $ticketService->getPortalAuthorizedAttachment(
                $ticketId,
                $attachmentId,
                $context
            );

            if (!$attachment) {
                return $this->response->setStatusCode(404)->setBody('Attachment not found.');
            }

            $path = isset($attachment['absolute_path'])
                ? (string) $attachment['absolute_path']
                : '';

            if ($path === '' || !is_file($path)) {
                return $this->response->setStatusCode(404)->setBody('Attachment not found.');
            }

            $mimeType = !empty($attachment['mime_type'])
                ? (string) $attachment['mime_type']
                : 'application/octet-stream';
            $fileName = !empty($attachment['original_file_name'])
                ? (string) $attachment['original_file_name']
                : 'attachment';
            $fileName = str_replace(array("\r", "\n", '"'), '', basename($fileName));

            $content = file_get_contents($path);
            if ($content === false) {
                throw new \RuntimeException('Unable to read attachment file.');
            }

            $disposition = $forceDownload ? 'attachment' : 'inline';

            return $this->response
                ->setHeader('Content-Type', $mimeType)
                ->setHeader('Content-Length', (string) filesize($path))
                ->setHeader(
                    'Content-Disposition',
                    $disposition . '; filename="' . $fileName . '"'
                )
                ->setBody($content);
        } catch (\Throwable $e) {
            log_message('error', 'Customer Portal Attachment Error [' . $ticketId . ']: ' . $e->getMessage());
            return $this->response->setStatusCode(404)->setBody('Attachment not found.');
        }
    }
}
