<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\MentionService;
use App\Services\CustomerSupport\NotificationService;
use App\Services\CustomerSupport\ProductivityService;

/**
 * Build 17 Notification Center, preferences and mention search.
 * Internal only. PHP 7.4.33 compatible.
 */
class NotificationController extends CustomerSupportBaseController
{
    protected function actorId()
    {
        if (isset($this->login_user) && isset($this->login_user->id)) {
            return (string) $this->login_user->id;
        }

        return null;
    }

    protected function currentPerson()
    {
        $this->requireCustomerSupportBrandId();
        $context = $this->authorizationService->getCurrentContext();
        return isset($context['person']) && is_array($context['person'])
            ? $context['person']
            : null;
    }

    protected function requirePerson()
    {
        $person = $this->currentPerson();
        if (!$person || empty($person['id'])) {
            throw new \RuntimeException('Your Customer Support person profile was not found.');
        }

        return $person;
    }

    public function pagePayload()
    {
        if (!$this->canCustomerSupport('notification.view')) {
            throw new \RuntimeException('Access denied.');
        }

        $person = $this->requirePerson();
        $tab = trim((string) $this->request->getGet('tab'));
        if ($tab === '') {
            $tab = 'all';
        }
        $query = trim((string) $this->request->getGet('q'));
        $filters = array();
        if ($tab === 'unread') {
            $filters['unread_only'] = 1;
        } elseif ($tab !== 'all') {
            $filters['category'] = $tab;
        }
        if ($query !== '') {
            $filters['q'] = $query;
        }
        $service = new NotificationService();

        return array(
            'notificationTab' => $tab,
            'notificationQuery' => $query,
            'notificationUnread' => $service->unreadCount((int) $person['id']),
            'notifications' => $service->listPage((int) $person['id'], $filters, 1),
            'notificationCanAdmin' => $this->canCustomerSupport('notification.admin')
        );
    }

    public function index()
    {
        if (!$this->canCustomerSupport('notification.view')) {
            return redirect()->to(site_url('customer-support/dashboard'))
                ->with('customer_support_error', 'Access denied.');
        }

        return redirect()->to(site_url('customer-support/dashboard'))
            ->with('customer_support_success', 'Notifications are available from the bell.');
    }


    protected function safeNotificationReturn($candidate)
    {
        $service = new NotificationService();
        $path = $service->trustedInternalUrl((string) $candidate);
        if ($path === '' || preg_match('#/customer-support/notifications(/|$)#', $path)) {
            return site_url('customer-support/dashboard');
        }

        return rtrim((string) site_url('/'), '/') . '/' . ltrim($path, '/');
    }


}
