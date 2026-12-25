<?php

namespace Api\V1\customerSupport;

use App\Services\CustomerSupport\NotificationService;
use App\Services\CustomerSupport\PersonalSettingsService;
use App\Services\CustomerSupport\SettingsService;
use App\Services\CustomerSupport\TicketAttachmentService;

/**
 * Central Customer Support settings. Personal preferences and workspace configuration.
 * PHP 7.4.33 compatible.
 */
class SettingsController extends CustomerSupportBaseController
{
    public function index()
    {
        return $this->show('profile');
    }

    public function show($section = 'profile')
    {
        $legacy = $this->legacySectionRedirect($section);
        if ($legacy !== '') {
            return redirect()->to($legacy);
        }

        $person = $this->requireInternalPerson();
        $section = $this->normalizeSection($section);
        if (!$this->canSeeSection($section)) {
            return redirect()->to(site_url('customer-support/settings/profile'))
                ->with('customer_support_error', 'Access denied.');
        }

        return $this->customerSupportUiResponse($this->pagePayload($section));
    }

    /**
     * Settings values for one section.
     *
     * @param string $section
     * @return array
     */
    public function pagePayload($section = 'profile')
    {
        $person = $this->requireInternalPerson();
        $section = $this->normalizeSection($section);
        if (!$this->canSeeSection($section)) {
            throw new \RuntimeException('Access denied.');
        }

        return $this->pageData($person, $section);
    }


    protected function savePersonal($section, array $person)
    {
        $service = new PersonalSettingsService();
        $posted = $this->request->getPost() ? $this->request->getPost() : array();
        $personId = (int) $person['id'];

        if ($section === 'profile') {
            $service->save($personId, 'profile.display_name', trim((string) (isset($posted['display_name']) ? $posted['display_name'] : '')));
            $service->save($personId, 'profile.signature', trim((string) (isset($posted['signature']) ? $posted['signature'] : '')));
            return;
        }

        if ($section === 'appearance') {
            $theme = isset($posted['theme']) ? (string) $posted['theme'] : 'system';
            if (!in_array($theme, array('system', 'light', 'dark'), true)) {
                throw new \InvalidArgumentException('Theme is not valid.');
            }
            $accent = isset($posted['accent']) ? (string) $posted['accent'] : 'violet';
            if (!in_array($accent, array('violet', 'purple', 'indigo', 'pink', 'red', 'orange', 'green', 'teal', 'slate', 'blue', ''), true)) {
                throw new \InvalidArgumentException('Accent is not valid.');
            }
            $style = isset($posted['style']) ? (string) $posted['style'] : 'modern';
            if (!in_array($style, array('modern', 'classic', 'glass', 'contrast'), true)) {
                throw new \InvalidArgumentException('Theme style is not valid.');
            }
            $edge = isset($posted['edge']) ? (string) $posted['edge'] : 'softened';
            if (!in_array($edge, array('sharp', 'softened', 'rounded'), true)) {
                throw new \InvalidArgumentException('Edge style is not valid.');
            }
            $widget = isset($posted['widget']) ? (string) $posted['widget'] : 'elevated';
            if (!in_array($widget, array('flat', 'elevated', 'glass'), true)) {
                throw new \InvalidArgumentException('Widget style is not valid.');
            }
            $density = isset($posted['density']) ? (string) $posted['density'] : '';
            if (!in_array($density, array('', 'comfortable', 'compact', 'spacious'), true)) {
                throw new \InvalidArgumentException('Density is not valid.');
            }
            $sidebar = isset($posted['sidebar']) ? (string) $posted['sidebar'] : '';
            if (!in_array($sidebar, array('', 'expanded', 'compact', 'auto'), true)) {
                throw new \InvalidArgumentException('Sidebar display is not valid.');
            }
            $shadow = isset($posted['shadow']) ? (string) $posted['shadow'] : 'soft';
            if (!in_array($shadow, array('none', 'soft', 'medium'), true)) {
                throw new \InvalidArgumentException('Card shadow is not valid.');
            }
            $icons = isset($posted['icons']) ? (string) $posted['icons'] : 'outline';
            if (!in_array($icons, array('outline', 'duotone', 'filled'), true)) {
                throw new \InvalidArgumentException('Icon style is not valid.');
            }
            $service->save($personId, 'appearance.theme', $theme);
            $service->save($personId, 'appearance.style', $style);
            $service->save($personId, 'appearance.accent', $accent === '' ? 'violet' : $accent);
            $service->save($personId, 'appearance.edge', $edge);
            $service->save($personId, 'appearance.widget', $widget);
            $service->save($personId, 'appearance.density', $density);
            $service->save($personId, 'appearance.sidebar', $sidebar);
            $service->save($personId, 'appearance.shadow', $shadow);
            $service->save($personId, 'appearance.icons', $icons);
            return;
        }

        if ($section === 'notifications') {
            if (!$this->canCustomerSupport('notification.manage_preferences') && !$this->canCustomerSupport('notification.view')) {
                throw new \RuntimeException('Access denied.');
            }
            if (!$this->canCustomerSupport('notification.manage_preferences')) {
                throw new \RuntimeException('You can view notification preferences but not change them.');
            }
            (new NotificationService())->savePreferences($personId, isset($person['factor_user_id']) ? $person['factor_user_id'] : null, $posted);
            return;
        }

        if ($section === 'work') {
            $landing = isset($posted['landing']) ? (string) $posted['landing'] : '';
            if (!in_array($landing, array('', 'dashboard', 'my-work', 'tickets'), true)) {
                throw new \InvalidArgumentException('Landing page is not valid.');
            }
            $rows = isset($posted['rows']) ? (string) $posted['rows'] : '';
            if (!in_array($rows, array('', '10', '25', '50', '100'), true)) {
                throw new \InvalidArgumentException('Rows per page is not valid.');
            }
            $order = isset($posted['conversation_order']) ? (string) $posted['conversation_order'] : 'oldest';
            if (!in_array($order, array('oldest', 'newest'), true)) {
                throw new \InvalidArgumentException('Conversation order is not valid.');
            }
            $tab = isset($posted['ticket_tab']) ? (string) $posted['ticket_tab'] : '';
            if (!in_array($tab, array('', 'conversation', 'sla', 'assignment'), true)) {
                throw new \InvalidArgumentException('Ticket section is not valid.');
            }
            $view = isset($posted['ticket_view']) ? (string) $posted['ticket_view'] : '';
            if ($view !== '' && $view !== 'all' && strpos($view, 'view:') !== 0) {
                throw new \InvalidArgumentException('Ticket view is not valid.');
            }
            if ($landing === 'dashboard' && !$this->canCustomerSupport('dashboard.view')) {
                throw new \InvalidArgumentException('That starting page is not available.');
            }
            if ($landing === 'my-work' && !$this->canCustomerSupport('agent_workspace.view')) {
                throw new \InvalidArgumentException('That starting page is not available.');
            }
            if ($landing === 'tickets' && !$this->canCustomerSupport('ticket.view')) {
                throw new \InvalidArgumentException('That starting page is not available.');
            }
            if (strpos($view, 'view:') === 0) {
                $viewId = (int) substr($view, 5);
                $owned = false;
                try {
                    $views = (new \App\Services\CustomerSupport\SavedViewService())->listTicketViews($personId);
                    foreach ($views as $savedView) {
                        if ((int) $savedView['id'] === $viewId) {
                            $owned = true;
                            break;
                        }
                    }
                } catch (\Throwable $e) {
                    $owned = false;
                }
                if (!$owned) {
                    throw new \InvalidArgumentException('Ticket view is not valid.');
                }
            }
            $columns = isset($posted['columns']) && is_array($posted['columns']) ? $posted['columns'] : array();
            $service->save($personId, 'work.landing', $landing);
            $service->save($personId, 'work.rows', $rows);
            $service->save($personId, 'work.remember_filters', !empty($posted['remember_filters']) ? '1' : '0');
            $service->save($personId, 'work.remember_sort', !empty($posted['remember_sort']) ? '1' : '0');
            $service->save($personId, 'work.conversation_order', $order);
            $service->save($personId, 'work.ticket_tab', $tab);
            $service->save($personId, 'work.ticket_view', $view);
            $service->save($personId, 'work.columns', $this->cleanColumns($columns));
            return;
        }
    }

    protected function saveWorkspace($section, array $person)
    {
        if (!$this->canCustomerSupport('admin.settings.manage')) {
            throw new \RuntimeException('Access denied.');
        }

        $posted = $this->request->getPost() ? $this->request->getPost() : array();
        if ($section === 'features') {
            foreach (array_keys((new SettingsService())->defaults()['features']) as $featureKey) {
                if (!isset($posted[$featureKey])) {
                    $posted[$featureKey] = '0';
                }
            }
            if ($this->featureDisableNeedsConfirm($posted) && (string) (isset($posted['confirm_dangerous']) ? $posted['confirm_dangerous'] : '') !== '1') {
                throw new \InvalidArgumentException('Confirm this change before disabling a platform feature.');
            }
        }

        $map = array(
            'tickets' => 'tickets',
            'features' => 'features',
            'workers' => 'workers'
        );
        (new SettingsService())->saveGroup($map[$section], $posted, array(
            'person_id' => (int) $person['id'],
            'factor_user_id' => isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : ''
        ), 'settings');
    }

    protected function pageData(array $person, $section)
    {
        $personal = (new PersonalSettingsService())->all((int) $person['id']);
        $settings = new SettingsService();
        $notifications = new NotificationService();
        $catalog = $notifications->eventCatalog();
        $prefs = array();
        foreach ($catalog as $key => $meta) {
            $prefs[$key] = $notifications->preferenceFor((int) $person['id'], $key);
        }

        $savedViews = array();
        try {
            $savedViews = (new \App\Services\CustomerSupport\SavedViewService())->listTicketViews((int) $person['id']);
        } catch (\Throwable $e) {
            $savedViews = array();
        }

        $auth = array();
        try {
            $auth = $this->getCustomerSupportAuthorizationContext();
        } catch (\Throwable $e) {
            $auth = array();
        }
        $identity = isset($auth['identity']) && is_array($auth['identity']) ? $auth['identity'] : array();
        $roleName = '';
        if (isset($auth['roles']) && is_array($auth['roles'])) {
            foreach ($auth['roles'] as $roleRow) {
                if (is_array($roleRow) && !empty($roleRow['role_name'])) {
                    $roleName = (string) $roleRow['role_name'];
                    break;
                }
            }
        }

        // Canonical Factor identity for read-only account fields. CS person
        // rows use work_email; never invent Factor writes here.
        $accountName = '';
        foreach (array('display_name', 'name') as $nameKey) {
            if ($accountName === '' && !empty($identity[$nameKey])) {
                $accountName = trim((string) $identity[$nameKey]);
            }
            if ($accountName === '' && !empty($person[$nameKey])) {
                $accountName = trim((string) $person[$nameKey]);
            }
        }
        $accountEmail = '';
        if (!empty($identity['email'])) {
            $accountEmail = trim((string) $identity['email']);
        } elseif (!empty($person['email'])) {
            $accountEmail = trim((string) $person['email']);
        } elseif (!empty($person['work_email'])) {
            $accountEmail = trim((string) $person['work_email']);
        }

        $settingsPerson = $person;
        $settingsPerson['email'] = $accountEmail;
        $settingsPerson['work_email'] = !empty($person['work_email'])
            ? (string) $person['work_email']
            : $accountEmail;
        if ($accountName !== '') {
            $settingsPerson['display_name'] = $accountName;
        }

        return array(
            'page' => 'settings',
            'pageTitle' => 'Settings',
            'settingsSection' => $section,
            'settingsPersonal' => $personal,
            'settingsWorkspace' => array(
                'tickets' => $settings->group('tickets'),
                'features' => $settings->group('features'),
                'workers' => $settings->group('workers')
            ),
            'settingsSavedViews' => $savedViews,
            'settingsAttachmentPolicy' => (new TicketAttachmentService())->policy(),
            'settingsNotifications' => $catalog,
            'settingsNotificationPrefs' => $prefs,
            'settingsCanWorkspace' => $this->canCustomerSupport('admin.settings.view'),
            'settingsCanManageWorkspace' => $this->canCustomerSupport('admin.settings.manage'),
            'settingsCanNotify' => $this->canCustomerSupport('notification.manage_preferences'),
            'settingsPerson' => $settingsPerson,
            'settingsIdentity' => array(
                'display_name' => $accountName,
                'email' => $accountEmail,
                'factor_user_id' => !empty($identity['factor_user_id'])
                    ? (string) $identity['factor_user_id']
                    : (isset($person['factor_user_id']) ? (string) $person['factor_user_id'] : ''),
                'role_name' => $roleName
            ),
            'settingsReturnTo' => site_url('customer-support/settings/' . $section),
            'authorization' => $auth
        );
    }

    protected function requireInternalPerson()
    {
        $this->requireCustomerSupportBrandId();
        $context = $this->authorizationService->getCurrentContext();
        $person = isset($context['person']) && is_array($context['person']) ? $context['person'] : null;
        if (!$person || empty($person['id'])) {
            throw new \RuntimeException('Your Customer Support person profile was not found.');
        }

        return $person;
    }

    protected function normalizeSection($section)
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

    protected function isWorkspace($section)
    {
        return in_array($section, array('tickets', 'features', 'workers'), true);
    }

    protected function legacySectionRedirect($section)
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

    protected function featureDisableNeedsConfirm(array $posted)
    {
        foreach (array('api', 'email', 'csat', 'kb') as $key) {
            if (isset($posted[$key]) && (string) $posted[$key] === '0') {
                return true;
            }
        }

        return false;
    }

    protected function canSeeSection($section)
    {
        if (!$this->isWorkspace($section)) {
            return true;
        }

        return $this->canCustomerSupport('admin.settings.view');
    }

    protected function cleanColumns(array $posted)
    {
        $modules = array('tickets', 'customers', 'companies', 'teams', 'email', 'automation', 'sla', 'knowledge', 'happiness', 'my-work', 'products', 'access');
        $required = array(
            'tickets' => array('ticket_id'),
            'customers' => array('name'),
            'companies' => array('name'),
            'teams' => array('team'),
            'email' => array('ticket'),
            'automation' => array('name'),
            'sla' => array('policy'),
            'knowledge' => array('title'),
            'happiness' => array('ticket'),
            'my-work' => array('ticket'),
            'products' => array('code'),
            'access' => array('employee')
        );
        $out = array();
        foreach ($modules as $module) {
            $columns = isset($required[$module]) ? $required[$module] : array();
            $postedColumns = isset($posted[$module]) && is_array($posted[$module]) ? $posted[$module] : array();
            foreach ($postedColumns as $column) {
                $column = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $column));
                if ($column !== '') {
                    $columns[] = $column;
                }
            }
            $out[$module] = array_values(array_unique($columns));
        }

        return $out;
    }
}
