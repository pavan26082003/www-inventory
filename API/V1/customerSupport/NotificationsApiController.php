<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\MentionService;
use App\Services\CustomerSupport\NotificationService;
use App\Services\CustomerSupport\ProductivityService;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class NotificationsApiController extends NotificationController
{

    public function inbox()
    {
        try {
            return $this->response->setJSON(array(
                'success' => true,
                'data' => $this->pagePayload()
            ));
        } catch (\Throwable $e) {
            $denied = $e->getMessage() === 'Access denied.';

            return $this->response->setStatusCode($denied ? 403 : 500)->setJSON(array(
                'success' => false,
                'message' => $denied ? 'Access denied.' : 'Unable to load notifications.'
            ));
        }
    }

    public function unread()
    {
        $failed = $this->customerSupportInitializationFailure();
        if ($failed) {
            return $failed;
        }

        try {
            if (!$this->canCustomerSupport('notification.view')) {
                $error = $this->customerSupportPermissionErrorResponse();
                if ($error) {
                    return $error;
                }

                return $this->response->setStatusCode(403)->setJSON(array('ok' => false));
            }

            $person = $this->currentPerson();
            $this->releaseCustomerSupportSessionLock();
            $personId = $person ? (int) $person['id'] : 0;
            $service = new NotificationService();

            return $this->response->setJSON($this->customerSupportJsonReady(array(
                'ok' => true,
                'count' => $service->unreadCount($personId),
                'items' => $personId > 0 ? $service->preview($personId, 12) : array()
            )));
        } catch (\Throwable $e) {
            $this->logCustomerSupportFailure('notifications-unread', $e);

            return $this->response->setStatusCode(500)->setJSON(array('ok' => false));
        }
    }

    public function markRead($id)
    {
        if (!$this->canCustomerSupport('notification.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $person = $this->requirePerson();
        $service = new NotificationService();
        $service->markRead((int) $id, (int) $person['id'], true);

        $row = (new \App\Models\CustomerSupport\NotificationModel())
            ->getOwned((int) $id, (int) $person['id']);

        $destination = $row
            ? $service->destinationForRow($row)
            : site_url('customer-support/dashboard');

        return redirect()->to($destination);
    }

    public function markUnread($id)
    {
        if (!$this->canCustomerSupport('notification.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $person = $this->requirePerson();
        (new NotificationService())->markRead((int) $id, (int) $person['id'], false);

        return redirect()->to(site_url('customer-support/dashboard'))
            ->with('customer_support_success', 'Notification marked unread.');
    }

    public function markAllRead()
    {
        if (!$this->canCustomerSupport('notification.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $person = $this->requirePerson();
        (new NotificationService())->markAllRead((int) $person['id']);

        return redirect()->to($this->safeNotificationReturn($this->request->getPost('return_to')))
            ->with('customer_support_success', 'All notifications marked read.');
    }

    public function preferences()
    {
        if (
            !$this->canCustomerSupport('notification.manage_preferences')
            && !$this->canCustomerSupport('notification.view')
        ) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        $returnTo = trim((string) $this->request->getGet('return_to'));
        $target = site_url('customer-support/settings/notifications');
        if ($returnTo !== '') {
            $target .= '?return_to=' . rawurlencode($returnTo);
        }

        return redirect()->to($target);
    }

    public function savePreferences()
    {
        return redirect()->to(site_url('customer-support/settings/notifications'));
    }

    public function audit()
    {
        if (!$this->canCustomerSupport('notification.admin')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        return redirect()->to(site_url('customer-support/administration?section=notifications'));
    }

    public function mentionSearch()
    {
        if (
            !$this->canCustomerSupport('ticket.mention')
            && !$this->canCustomerSupport('ticket.view')
        ) {
            return $this->response->setStatusCode(403)->setJSON(array('ok' => false));
        }

        $this->requireCustomerSupportBrandId();
        $q = trim((string) $this->request->getGet('q'));
        $people = (new MentionService())->search($q, 12);
        $out = array();
        foreach ($people as $person) {
            $out[] = array(
                'id' => (int) $person['id'],
                'name' => isset($person['display_name']) ? (string) $person['display_name'] : ('#' . $person['id'])
            );
        }

        return $this->response->setJSON(array('ok' => true, 'people' => $out));
    }

    public function follow($ticketId)
    {
        if (!$this->canCustomerSupport('ticket.follow') && !$this->canCustomerSupport('ticket.view')) {
            return redirect()->to(site_url('customer-support/tickets/' . $ticketId))
                ->with('customer_support_error', 'Access denied.');
        }

        $person = $this->requirePerson();
        try {
            (new ProductivityService())->followTicket($ticketId, (int) $person['id'], $this->actorId());
            return redirect()->to(site_url('customer-support/tickets/' . $ticketId))
                ->with('customer_support_success', 'You are following this ticket.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/tickets/' . $ticketId))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function unfollow($ticketId)
    {
        $person = $this->requirePerson();
        (new ProductivityService())->unfollowTicket($ticketId, (int) $person['id']);

        return redirect()->to(site_url('customer-support/tickets/' . $ticketId))
            ->with('customer_support_success', 'You unfollowed this ticket.');
    }

    public function toggleFavorite()
    {
        if (!$this->canCustomerSupport('agent_workspace.view')) {
            return redirect()->to(site_url('customer-support/my-work'))
                ->with('customer_support_error', 'Access denied.');
        }

        $person = $this->requirePerson();
        $type = (string) $this->request->getPost('item_type');
        $id = (int) $this->request->getPost('item_id');
        $on = (new ProductivityService())->toggleFavorite((int) $person['id'], $type, $id);

        return redirect()->back()
            ->with('customer_support_success', $on ? 'Added to favorites.' : 'Removed from favorites.');
    }
}
