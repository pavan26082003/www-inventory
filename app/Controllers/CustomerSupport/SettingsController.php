<?php

namespace App\Controllers\CustomerSupport;

/**
 * Settings page selection and SSR. PHP 7.4.33 compatible.
 *
 * Prefers a full SSR payload so controls match the database on first paint.
 * If payload load fails for a non-auth reason, the shell still opens and the
 * JSON endpoint hydrates — never a silent Dashboard fallback.
 */
class SettingsController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return $this->show('profile');
    }

    /**
     * @param string $section
     * @return mixed
     */
    public function show($section)
    {
        $legacy = $this->legacySection($section);
        if ($legacy !== '') {
            return redirect()->to($legacy);
        }

        $section = $this->normalize($section);
        if ($this->isWorkspace($section) && !$this->canCustomerSupport('admin.settings.view')) {
            return redirect()->to(site_url('customer-support/settings/profile'))
                ->with('customer_support_error', 'Access denied.');
        }

        if ($this->isCustomerSupportPendingSetup()) {
            return redirect()->to(site_url('customer-support/pending-setup'));
        }

        $query = (string) $this->request->getUri()->getQuery();
        $endpoint = site_url('customer-support/api/settings/' . rawurlencode($section));
        if ($query !== '') {
            $endpoint .= '?' . $query;
        }

        $payload = array(
            'settingsSection' => $section,
            'csJsonEndpoint' => $endpoint
        );

        try {
            $loader = new \Api\V1\customerSupport\SettingsController();
            $loader->initController($this->request, $this->response, service('logger'));
            $payload = array_merge($loader->pagePayload($section), $payload);
        } catch (\Throwable $e) {
            if ($e->getMessage() === 'Access denied.') {
                return $this->customerSupportAccessDeniedResponse(
                    'SETTINGS_ACCESS_DENIED',
                    'You do not have permission to view these settings.'
                );
            }
            // Soft-fail: open Settings shell and let JSON hydrate recover.
            log_message('error', 'Customer Support settings SSR degraded: ' . $e->getMessage());
            $payload['customer_support_error'] = 'Some settings are still loading. If values look empty, refresh the page.';
        }

        $payload['page'] = 'settings';
        $payload['pageTitle'] = 'Settings';
        $payload['settingsSection'] = $section;
        $payload['csJsonEndpoint'] = $endpoint;

        return $this->renderCustomerSupportPage('settings', 'Settings', $payload);
    }

    /**
     * @param string $section
     * @return string
     */
    protected function legacySection($section)
    {
        $section = trim((string) $section);
        if ($section === 'csat') {
            return site_url('customer-support/happiness?tab=settings');
        }
        if ($section === 'retention') {
            return site_url('customer-support/administration?section=retention');
        }
        if ($section === 'communication') {
            return site_url('customer-support/email');
        }
        if ($section === 'portal') {
            return site_url('customer-support/administration?section=portal');
        }
        if ($section === 'ui' || $section === 'locale') {
            return site_url('customer-support/settings/appearance');
        }
        if ($section === 'general') {
            return site_url('customer-support/settings');
        }

        return '';
    }

    /**
     * @param string $section
     * @return string
     */
    protected function normalize($section)
    {
        $section = trim((string) $section);
        $allowed = array(
            'profile', 'appearance', 'notifications', 'work',
            'tickets', 'features', 'workers'
        );
        if (!in_array($section, $allowed, true)) {
            return 'profile';
        }

        return $section;
    }

    /**
     * @param string $section
     * @return bool
     */
    protected function isWorkspace($section)
    {
        return in_array($section, array('tickets', 'features', 'workers'), true);
    }
}
