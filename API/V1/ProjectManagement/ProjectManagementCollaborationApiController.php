<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Services\ProjectManagement\ProjectManagementCollaborationService;

/**
 * Cross-context collaboration API — Phase 14D2.
 *
 * Kept separate from the Messaging CRUD controller so sharing/conversion/link
 * orchestration does not make the messaging controller/model another monolith.
 * PHP 7.4 compatible.
 */
class ProjectManagementCollaborationApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementCollaborationService|null */
    private $service = null;

    public function shareOptions()
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) {
            return $this->projectManagementJsonSuccess($service->shareOptions($context), 'Message destinations loaded.');
        });
    }

    public function resolveContext()
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) {
            $type = trim((string) $this->request->getGet('context_type'));
            $id = (int) $this->request->getGet('context_id');
            return $this->resultResponse($service->resolveContext($context, $type, $id));
        });
    }

    public function shareContext()
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) {
            return $this->resultResponse($service->shareContext($context, $this->requestData()));
        });
    }

    public function linkMessageToWorkItem($messageId = null)
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            $input = $this->requestData();
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($service->linkMessageToWorkItem($context, $id, (int) ($input['work_item_id'] ?? 0)));
        });
    }

    public function convertMessageToWorkItem($messageId = null)
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($service->convertMessageToWorkItem($context, $id, $this->requestData()));
        });
    }

    public function addMessageAsComment($messageId = null)
    {
        return $this->withService(function (ProjectManagementCollaborationService $service, array $context) use ($messageId) {
            $id = is_numeric($messageId) ? (int) $messageId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Message id is required.', 400);
            }
            return $this->resultResponse($service->addMessageAsComment($context, $id, $this->requestData()));
        });
    }

    private function withService(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        try {
            $service = $this->service();
            $readiness = $service->messagingReadiness();
            if (empty($readiness['ready'])) {
                return $this->projectManagementJsonError(
                    'PMS messaging schema is incomplete.',
                    503,
                    array(
                        'code' => 'PMS_MESSAGING_SCHEMA_INCOMPLETE',
                        'database' => (string) ($readiness['database'] ?? ''),
                        'missing_count' => (int) ($readiness['missing_count'] ?? 0),
                        'missing' => is_array($readiness['missing'] ?? null) ? $readiness['missing'] : array(),
                        'missing_keys' => is_array($readiness['missing_keys'] ?? null) ? $readiness['missing_keys'] : array(),
                    )
                );
            }
            return $callback($service, $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS collaboration backend is temporarily unavailable. Check the application logs and runtime remediation status.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Collaboration API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError(
                'PMS collaboration request failed. Check the application logs.',
                500,
                (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $e->getMessage()) : array()
            );
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }


    private function requestData(): array
    {
        $json = $this->request ? $this->request->getJSON(true) : null;
        if (is_array($json) && !empty($json)) {
            return $json;
        }
        $post = $this->request ? $this->request->getPost() : array();
        return is_array($post) ? $post : array();
    }

    private function service(): ProjectManagementCollaborationService
    {
        if ($this->service instanceof ProjectManagementCollaborationService) {
            return $this->service;
        }
        $this->service = new ProjectManagementCollaborationService();
        return $this->service;
    }
}
