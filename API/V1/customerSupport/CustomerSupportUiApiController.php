<?php

namespace Api\V1\customerSupport;

/**
 * Session-authenticated UI data dispatcher.
 *
 * Browser pages fetch GET customer-support/api/ui/{page}. This controller
 * authorizes through the same session controllers and returns JSON.
 * It does not serve the integration-secret API.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerSupportUiApiController extends CustomerSupportBaseController
{
    /**
     * @param string $path
     * @return mixed
     */
    public function dispatch($path = '')
    {
        $path = trim(str_replace('\\', '/', (string) $path), '/');
        $match = $this->match($path);
        if ($match === null) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'This Customer Support page is not available.'
            ));
        }

        $class = $match['class'];
        $method = $match['method'];
        if (!class_exists($class) || !method_exists($class, $method)) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'This Customer Support page is not available.'
            ));
        }

        $controller = new $class();
        $controller->initController($this->request, $this->response, service('logger'));

        return call_user_func_array(array($controller, $method), $match['args']);
    }

    /**
     * @param string $path
     * @return array|null
     */
    protected function match($path)
    {
        $rules = array(
            array('~^dashboard$~', SupportTicketsApiController::class, 'dashboard'),
            array('~^my-work$~', AgentWorkspaceApiController::class, 'index'),
            array('~^tickets$~', SupportTicketsApiController::class, 'tickets'),
            array('~^tickets/([^/]+)$~', SupportTicketsApiController::class, 'ticketDetail'),
            array('~^customers$~', CustomersApiController::class, 'index'),
            array('~^customers/view/(\d+)$~', CustomersApiController::class, 'detail'),
            array('~^customer-companies/page$~', CompaniesApiController::class, 'page'),
            array('~^customer-companies/view/(\d+)$~', CompaniesApiController::class, 'viewCompany'),
            array('~^teams$~', TeamsApiController::class, 'teams'),
            array('~^teams/([^/]+)/members$~', TeamsApiController::class, 'teamMembers'),
            array('~^teams/([^/]+)$~', TeamsApiController::class, 'teamDetail'),
            array('~^products$~', ProductsApiController::class, 'index'),
            array('~^email/templates/new$~', EmailTemplatesApiController::class, 'create'),
            array('~^email/templates/(\d+)/edit$~', EmailTemplatesApiController::class, 'edit'),
            array('~^email/templates$~', EmailTemplatesApiController::class, 'index'),
            array('~^email$~', EmailChannelsApiController::class, 'index'),
            array('~^access-control/support-users$~', AccessControlApiController::class, 'supportUsers'),
            array('~^access-control/role-matrix$~', AccessControlApiController::class, 'roleMatrix'),
            array('~^access-control$~', AccessControlApiController::class, 'index'),
            array('~^automation$~', AutomationApiController::class, 'index'),
            array('~^sla$~', SlaApiController::class, 'index'),
            array('~^knowledge/articles/create$~', KnowledgeBaseApiController::class, 'createArticle'),
            array('~^knowledge/articles/(\d+)/edit$~', KnowledgeBaseApiController::class, 'editArticle'),
            array('~^knowledge/articles/(\d+)/preview$~', KnowledgeBaseApiController::class, 'previewArticle'),
            array('~^knowledge$~', KnowledgeBaseApiController::class, 'index'),
            array('~^happiness$~', CsatApiController::class, 'index'),
            array('~^analytics$~', AnalyticsApiController::class, 'index'),
            array('~^notifications$~', NotificationsApiController::class, 'index'),
            // Specific integration subpaths before the integrations root.
            array('~^integrations/module-mapping$~', IntegrationAdminApiController::class, 'index'),
            array('~^integrations/recent-requests$~', IntegrationAdminApiController::class, 'index'),
            array('~^integrations/legacy$~', IntegrationAdminApiController::class, 'index'),
            array('~^integrations$~', IntegrationAdminApiController::class, 'index'),
            array('~^administration$~', AdminApiController::class, 'index'),
            array('~^settings$~', SettingsApiController::class, 'index'),
            array('~^settings/([^/]+)$~', SettingsApiController::class, 'show')
        );

        foreach ($rules as $rule) {
            $found = array();
            if (!preg_match($rule[0], $path, $found)) {
                continue;
            }
            $args = array();
            $count = count($found);
            for ($i = 1; $i < $count; $i++) {
                $args[] = $found[$i];
            }

            return array(
                'class' => $rule[1],
                'method' => $rule[2],
                'args' => $args
            );
        }

        return null;
    }
}
