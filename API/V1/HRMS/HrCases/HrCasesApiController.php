<?php

namespace Api\V1\HRMS\HrCases;

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseEscalationService;
use App\Services\HRMS\HrCases\HrCaseEvidenceStorageService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use App\Services\HRMS\HrCases\HrCaseReadinessService;
use App\Services\HRMS\HrCases\HrCaseReferralService;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use App\Services\HRMS\HrCases\HrCaseVocabularyService;

/** Canonical HR Cases / Employee Relations API. PHP 7.4 compatible. */
class HrCasesApiController extends HrCasesBaseApiController
{
    /** @var HrCaseModel */
    protected $caseModel;

    public function __construct()
    {
        parent::__construct();
        $this->caseModel = new HrCaseModel();
    }

    public function pageDashboard()
    {
        $guard = $this->guardIntent('hr_cases.view');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            $scope = $this->caseScope();
            $filters = array(
                '_scope_mode' => $scope['mode'],
                '_actor_user_id' => $this->getHrmsUserId(),
                '_can_view_confidential' => $scope['can_confidential'],
                '_permissions' => $this->getHrmsPermissions(),
            );
            return array(
                'dashboard' => $this->caseModel->getDashboard($this->getHrmsBrandId(), $filters),
                'capabilities' => $this->capabilityMap($scope),
            );
        }, 'HR Cases dashboard loaded.');
    }

    public function cases()
    {
        $guard = $this->guardIntent('hr_cases.view');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            $scope = $this->caseScope();
            $filters = $this->request->getGet();
            $filters = is_array($filters) ? $filters : array();
            $requestedView = trim((string) ($filters['view'] ?? ''));
            $effectiveMode = $scope['mode'];
            if ($requestedView === 'self' && HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.self.view')) {
                $effectiveMode = 'self';
            } elseif ($requestedView === 'manager' && HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.manager.view')) {
                $effectiveMode = 'manager';
            }
            $filters['_scope_mode'] = $effectiveMode;
            $filters['_actor_user_id'] = $this->getHrmsUserId();
            $filters['_can_view_confidential'] = $scope['can_confidential'];
            $filters['_permissions'] = $this->getHrmsPermissions();
            $page = max(1, (int) ($filters['page'] ?? 1));
            $perPage = max(1, (int) ($filters['per_page'] ?? ($filters['limit'] ?? 25)));
            $result = $this->caseModel->getCaseList($this->getHrmsBrandId(), $filters, $page, $perPage);
            $result['capabilities'] = $this->capabilityMap(array('mode' => $effectiveMode));
            return $result;
        }, 'HR Cases loaded.');
    }

    public function people()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $permissions = $this->getHrmsPermissions();
        $allowed = HrCasePermissionResolver::can($permissions, 'hr_cases.manage')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.assign')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.decide')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.manager.create');
        if (!$allowed) {
            return $this->hrmsJsonError('You do not have permission to search Employee Master for this HR Case action.', 403);
        }

        return $this->safeJson(function () use ($permissions) {
            $query = trim((string) ($this->request->getGet('q') ?? ''));
            $purpose = strtolower(trim((string) ($this->request->getGet('purpose') ?? '')));
            $limit = max(1, min(30, (int) ($this->request->getGet('limit') ?? 20)));
            $scopeMode = HrCasePermissionResolver::scopeMode($permissions);
            $people = $purpose === 'approver'
                ? $this->caseModel->searchApprovers($this->getHrmsBrandId(), $query, $limit)
                : $this->caseModel->searchPeople(
                    $this->getHrmsBrandId(),
                    $this->getHrmsUserId(),
                    $scopeMode,
                    $query,
                    $limit
                );
            return array(
                'people' => $people,
                'scope_mode' => $scopeMode,
                'purpose' => $purpose,
            );
        }, 'Employee Master people loaded.');
    }

    public function caseWorkspace($caseId)
    {
        $guard = $this->guardIntent('hr_cases.view');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () use ($caseId) {
            $scope = $this->caseScope();
            $access = $this->assertScopedCaseAccess($this->caseModel, (int) $caseId, $scope['mode']);
            $workspace = $this->caseModel->getCaseWorkspace(
                $this->getHrmsBrandId(),
                (int) $caseId,
                (string) ($access['mode'] ?? $scope['mode']),
                $this->getHrmsUserId(),
                $this->getHrmsPermissions()
            );
            if (empty($access['can_view_allegation']) && isset($workspace['case'])) {
                $workspace['case']['allegation'] = null;
            }
            $resolvedMode = (string) ($access['mode'] ?? $scope['mode']);
            if (!in_array($resolvedMode, array('self', 'manager', 'none'), true)) {
                $workspace['readiness'] = (new HrCaseReadinessService())->evaluate(
                    $this->getHrmsBrandId(),
                    (int) $caseId
                );
            }
            return array(
                'workspace' => $workspace,
                'capabilities' => $this->capabilityMap(array('mode' => (string) ($access['mode'] ?? $scope['mode']))),
            );
        }, 'HR Case workspace loaded.');
    }

    public function createCase()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $payload = $this->inputData();
        $permissions = $this->getHrmsPermissions();
        $canManage = HrCasePermissionResolver::can($permissions, 'hr_cases.manage');
        $canTriage = HrCasePermissionResolver::can($permissions, 'hr_cases.triage');
        $canManagerCreate = HrCasePermissionResolver::can($permissions, 'hr_cases.manager.create');
        $canSelfCreate = HrCasePermissionResolver::can($permissions, 'hr_cases.self.create');

        // Employee self-service complaints/grievances must enter through Requests so the
        // intake, routing, audit trail, and conversion boundary stay authoritative.
        if ($canSelfCreate && !$canManage && !$canTriage && !$canManagerCreate) {
            return $this->hrmsJsonError(
                'Employee concerns must be submitted through Requests and then taken into Employee Relations by an authorized HR reviewer.',
                403
            );
        }

        if (!$canManage && !$canTriage && !$canManagerCreate) {
            return $this->hrmsJsonError('You do not have permission to create an HR Case.', 403);
        }

        $actorId = $this->getHrmsUserId();
        $brandId = $this->getHrmsBrandId();
        $managerOnlyCreate = $canManagerCreate && !$canManage && !$canTriage;
        if ($managerOnlyCreate) {
            // A manager-created concern is always raised by the authenticated manager.
            // Search UI is report-scoped, but enforce the same boundary server-side so a
            // crafted request cannot target arbitrary employees in the brand.
            $payload['reporter_user_id'] = $actorId;
            foreach (array('primary_subject_user_id', 'primary_affected_user_id') as $field) {
                $employeeId = (int) ($payload[$field] ?? 0);
                if ($employeeId <= 0 || $employeeId === $actorId) {
                    continue;
                }
                if (!$this->caseModel->isReportingManager($brandId, $employeeId, $actorId)) {
                    return $this->hrmsJsonError('Managers can create concerns only for employees in their current reporting scope.', 403);
                }
            }
        }

        $autoStartReview = ($canManage || $canTriage) && !$managerOnlyCreate;

        return $this->safeJson(function () use ($payload, $actorId, $brandId, $autoStartReview) {
            $case = $this->caseModel->createCase($brandId, $actorId, $payload);
            if ($autoStartReview && !empty($case['id'])) {
                $case = $this->caseModel->startOwnerReview(
                    $brandId,
                    (int) $case['id'],
                    $actorId,
                    array('reason' => 'HR-created case opened directly in HR Review.')
                );
            }
            return array(
                'case' => $case,
                'review_started' => $autoStartReview ? 1 : 0,
            );
        }, $autoStartReview ? 'HR Case created and opened in HR Review.' : 'HR Case created.');
    }

    public function triage()
    {
        $guard = $this->guardIntent('hr_cases.triage');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $case = $this->caseModel->triageCase($this->getHrmsBrandId(), $caseId, $this->getHrmsUserId(), $payload);
            return array('case' => $case);
        }, 'HR Case triaged.');
    }

    /**
     * Simplified Employee Relations entry point.
     * One authorised HR reviewer takes ownership and moves intake into HR Review.
     * Detailed submitted/triage/assigned states remain preserved underneath.
     */
    public function startReview()
    {
        $guard = $this->guardIntent('hr_cases.triage');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $case = $this->caseModel->startOwnerReview(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('case' => $case);
        }, 'HR Review started.');
    }

    public function assign()
    {
        $guard = $this->guardIntent('hr_cases.assign');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $case = $this->caseModel->updateAssignment($this->getHrmsBrandId(), $caseId, $this->getHrmsUserId(), $payload);
            return array('case' => $case);
        }, 'HR Case assignment updated.');
    }

    public function transition()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $p = $this->getHrmsPermissions();
        $payload = $this->inputData();
        $target = strtolower(trim((string) ($payload['target_status'] ?? ($payload['status'] ?? ''))));
        $isClosureTransition = in_array($target, array('resolved', 'closed'), true);

        // In the simplified ER flow an investigator may collect facts, but only an
        // authorised HR decision-maker may resolve/close the case. This prevents an
        // optional investigator from accidentally becoming a de-facto case approver.
        if ($isClosureTransition) {
            $ok = HrCasePermissionResolver::can($p, 'hr_cases.decide')
                || HrCasePermissionResolver::can($p, 'hr_cases.manage');
        } else {
            $ok = HrCasePermissionResolver::can($p, 'hr_cases.investigate')
                || HrCasePermissionResolver::can($p, 'hr_cases.triage')
                || HrCasePermissionResolver::can($p, 'hr_cases.decide')
                || HrCasePermissionResolver::can($p, 'hr_cases.manage');
        }
        if (!$ok) {
            return $this->hrmsJsonError(
                $isClosureTransition
                    ? 'Only an authorised HR decision-maker can resolve or close an Employee Relations case.'
                    : 'You do not have permission to access this HR Cases action.',
                403
            );
        }

        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $target = trim((string) ($payload['target_status'] ?? ($payload['status'] ?? '')));
            $reason = trim((string) ($payload['reason'] ?? ''));
            $options = array(
                'expected_version' => (int) ($payload['expected_version'] ?? ($payload['version_no'] ?? 0)),
                'actor_role' => (string) ($payload['actor_role'] ?? 'hr'),
            );
            if (!empty($payload['resume']) || $target === 'resume') {
                $case = (new HrCaseStateMachineService())->resume(
                    $this->getHrmsBrandId(),
                    $caseId,
                    $this->getHrmsUserId(),
                    $reason,
                    $options
                );
            } else {
                $case = (new HrCaseStateMachineService())->transition(
                    $this->getHrmsBrandId(),
                    $caseId,
                    $this->getHrmsUserId(),
                    $target,
                    $reason,
                    $options
                );
            }
            return array('case' => $case);
        }, 'HR Case transition completed.');
    }

    public function addParticipant()
    {
        $guard = $this->guardIntent('hr_cases.assign');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $participant = $this->caseModel->addParticipant(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('participant' => $participant);
        }, 'Participant added.');
    }

    public function addEvidence()
    {
        $guard = $this->guardIntent('hr_cases.evidence.manage');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        $uploadedFile = $this->request->getFile('evidence_file');
        return $this->safeJson(function () use ($payload, $uploadedFile) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);

            $storage = new HrCaseEvidenceStorageService();
            $stored = array();
            try {
                $uploadAttempted = false;
                if (is_object($uploadedFile)) {
                    if (method_exists($uploadedFile, 'getError')) {
                        $uploadAttempted = (int) $uploadedFile->getError() !== UPLOAD_ERR_NO_FILE;
                    } else {
                        $uploadAttempted = method_exists($uploadedFile, 'getClientName') && trim((string) $uploadedFile->getClientName()) !== '';
                    }
                }
                if ($uploadAttempted && (!method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid())) {
                    throw new \InvalidArgumentException('The evidence file upload failed. Choose the file again and retry.');
                }
                if ($uploadAttempted) {
                    $stored = $storage->storeUploadedFile(
                        $uploadedFile,
                        $this->getHrmsBrandId(),
                        $caseId,
                        $this->getHrmsUserId()
                    );
                    $payload['document_id'] = (int) ($stored['document_id'] ?? 0);
                    $payload['content_hash'] = (string) ($stored['content_hash'] ?? '');
                    $payload['reference_code'] = (string) ($stored['reference_code'] ?? '');
                    if (trim((string) ($payload['source_label'] ?? '')) === '') {
                        $payload['source_label'] = 'Secure HRMS upload';
                    }
                }

                $evidence = (new HrCaseInvestigationService())->addEvidence(
                    $this->getHrmsBrandId(),
                    $caseId,
                    $this->getHrmsUserId(),
                    $payload
                );
                if (!empty($stored)) {
                    $evidence['file_name'] = (string) ($stored['file_name'] ?? '');
                    $evidence['mime_type'] = (string) ($stored['mime_type'] ?? '');
                    $evidence['size_bytes'] = (int) ($stored['size_bytes'] ?? 0);
                    $evidence['storage_driver'] = 'secure_local';
                    $evidence['file_available'] = 1;
                }
                return array('evidence' => $evidence);
            } catch (\Throwable $e) {
                if (!empty($stored['document_id'])) {
                    $storage->discardStoredDocument(
                        $this->getHrmsBrandId(),
                        $caseId,
                        (int) $stored['document_id']
                    );
                }
                throw $e;
            }
        }, 'Evidence added.');
    }

    public function evidenceFile($evidenceId = 0)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $permissions = $this->getHrmsPermissions();
        $allowed = HrCasePermissionResolver::can($permissions, 'hr_cases.evidence.manage')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.investigate')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.decide')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.approve')
            || HrCasePermissionResolver::can($permissions, 'hr_cases.manage');
        if (!$allowed) {
            return $this->hrmsJsonError('You do not have permission to access Employee Relations evidence files.', 403);
        }

        try {
            $file = (new HrCaseEvidenceStorageService())->getEvidenceFile(
                $this->getHrmsBrandId(),
                (int) $evidenceId
            );
            $caseId = (int) ($file['case_id'] ?? 0);
            $access = $this->assertScopedCaseAccess($this->caseModel, $caseId);
            if ((string) ($file['confidentiality'] ?? '') === 'highly_confidential'
                && !HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view')
                && (string) ($access['mode'] ?? '') !== 'investigator') {
                return $this->hrmsJsonError('You do not have confidential access to this evidence attachment.', 403);
            }

            $binary = @file_get_contents((string) ($file['absolute_path'] ?? ''));
            if ($binary === false) {
                return $this->hrmsJsonError('Evidence attachment was not found.', 404);
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) ($file['file_name'] ?? 'evidence'));
            if ($name === '') {
                $name = 'evidence';
            }
            $mime = trim((string) ($file['mime_type'] ?? ''));
            if ($mime === '') {
                $mime = 'application/octet-stream';
            }
            $disposition = strtolower(trim((string) ($this->request->getGet('disposition') ?? 'attachment')));
            $disposition = $disposition === 'inline' ? 'inline' : 'attachment';

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', $disposition . '; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Relations evidence stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Evidence attachment was not found.', 404);
        }
    }

    public function requestStatement()
    {
        $guard = $this->guardIntent('hr_cases.investigate');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $statement = (new HrCaseInvestigationService())->requestStatement(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('statement' => $statement);
        }, 'Statement requested.');
    }

    /**
     * Record a participant statement or response directly by HR.
     * Participant self-service remains optional and is never required to move the case.
     */
    public function recordStatement()
    {
        $guard = $this->guardIntent('hr_cases.investigate');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $statement = (new HrCaseInvestigationService())->recordStatementByHr(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('statement' => $statement);
        }, 'Statement outcome recorded by HR.');
    }

    public function statementDetail()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }

        $caseId = (int) ($this->request->getGet('case_id') ?? 0);
        $statementId = (int) ($this->request->getGet('statement_id') ?? 0);

        return $this->safeJson(function () use ($caseId, $statementId) {
            if ($caseId <= 0 || $statementId <= 0) {
                throw new \InvalidArgumentException('Case id and statement id are required.');
            }

            $permissions = $this->getHrmsPermissions();
            $canReadInvestigation = HrCasePermissionResolver::can($permissions, 'hr_cases.investigate')
                || HrCasePermissionResolver::can($permissions, 'hr_cases.manage');

            if ($canReadInvestigation) {
                $this->assertScopedCaseAccess($this->caseModel, $caseId);
            } elseif (!HrCasePermissionResolver::can($permissions, 'hr_cases.self.view')) {
                throw new \LogicException('You do not have permission to read this statement.');
            }

            $statement = (new HrCaseInvestigationService())->getStatementDetail(
                $this->getHrmsBrandId(),
                $caseId,
                $statementId,
                $this->getHrmsUserId(),
                $canReadInvestigation
            );
            return array('statement' => $statement);
        }, 'Statement loaded.');
    }

    public function submitStatement()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            // Participant submission is deliberately separate from investigator work.
            // The service binds the requested statement to the authenticated participant.
            $p = $this->getHrmsPermissions();
            if (!HrCasePermissionResolver::can($p, 'hr_cases.self.view')) {
                throw new \LogicException('You do not have permission to submit a participant statement.');
            }
            $statement = (new HrCaseInvestigationService())->submitStatement(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('statement' => $statement);
        }, 'Statement submitted.');
    }

    public function recordFinding()
    {
        $guard = $this->guardIntent('hr_cases.findings.manage');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $finding = (new HrCaseInvestigationService())->recordFinding(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('finding' => $finding);
        }, 'Finding recorded.');
    }

    public function saveDecision()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $result = (new HrCaseDecisionService())->saveRecommendation(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return $result;
        }, 'Decision recommendation saved.');
    }

    public function decideApproval()
    {
        $guard = $this->guardIntent('hr_cases.approve');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $approval = (new HrCaseDecisionService())->decideApproval(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('approval' => $approval);
        }, 'Approval decision recorded.');
    }

    public function finalizeDecision()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);

            $service = new HrCaseDecisionService();
            $decisionId = (int) ($payload['decision_id'] ?? 0);

            // Simplified single-owner flow: one request saves and confirms the
            // decision for the same authorised HR user.
            if ($decisionId <= 0) {
                $saved = $service->saveRecommendation(
                    $this->getHrmsBrandId(),
                    $caseId,
                    $this->getHrmsUserId(),
                    $payload
                );
                $decisionId = (int) ($saved['decision']['id'] ?? 0);
                if ($decisionId <= 0) {
                    throw new \RuntimeException('Unable to prepare the HR decision for confirmation.');
                }
                $payload['decision_id'] = $decisionId;
            }

            $decision = $service->finalizeDecision(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('decision' => $decision);
        }, 'HR decision confirmed.');
    }

    public function addAction()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $action = (new HrCaseDecisionService())->createAction(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('action' => $action);
        }, 'Action created.');
    }

    public function updateAction()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $action = (new HrCaseDecisionService())->updateActionStatus(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('action' => $action);
        }, 'Corrective action updated.');
    }

    public function issueDisciplinaryWarning()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            return (new HrCaseDecisionService())->issueDisciplinaryWarning(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Disciplinary warning issued.');
    }

    public function recordDisciplinaryWarningReceipt()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            return (new HrCaseDecisionService())->recordDisciplinaryWarningReceiptByHr(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Warning receipt outcome recorded by HR.');
    }

    public function acknowledgeDisciplinaryWarning()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        if (!HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.self.view')) {
            return $this->hrmsJsonError('You do not have permission to acknowledge this disciplinary warning.', 403);
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            return (new HrCaseDecisionService())->acknowledgeDisciplinaryWarning(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Disciplinary warning acknowledgement recorded.');
    }

    public function recordRetentionDecision()
    {
        $guard = $this->guardIntent('hr_cases.decide');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $result = (new HrCaseDecisionService())->recordRetentionDecision(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return $result;
        }, 'Retention employee decision recorded.');
    }

    public function addContactAttempt()
    {
        $guard = $this->guardIntent('hr_cases.investigate');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            $attempt = (new HrCaseInvestigationService())->addContactAttempt(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
            return array('contact_attempt' => $attempt);
        }, 'Contact attempt recorded.');
    }

    public function referPip()
    {
        $guard = $this->guardIntent('hr_cases.pip_referral');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            return (new HrCaseReferralService())->referToPip(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'PIP referral recorded.');
    }

    public function referExit()
    {
        $guard = $this->guardIntent('hr_cases.exit_referral');
        if ($guard) {
            return $guard;
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $caseId = $this->payloadId($payload, array('case_id', 'id'));
            $this->assertScopedCaseAccess($this->caseModel, $caseId);
            return (new HrCaseReferralService())->referToExit(
                $this->getHrmsBrandId(),
                $caseId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Exit referral created.');
    }

    public function insights()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        $p = $this->getHrmsPermissions();
        $allowed = HrCasePermissionResolver::can($p, 'hr_cases.insights.view')
            || HrCasePermissionResolver::can($p, 'hr_cases.manage')
            || HrCasePermissionResolver::can($p, 'hr_cases.triage')
            || HrCasePermissionResolver::can($p, 'hr_cases.assign');
        if (!$allowed) {
            return $this->hrmsJsonError('You do not have permission to access this HR Cases action.', 403);
        }
        return $this->safeJson(function () {
            $scope = $this->caseScope();
            return array(
                'insights' => $this->caseModel->getInsights($this->getHrmsBrandId(), array(
                    '_exclude_highly_confidential' => empty($scope['can_confidential']),
                )),
                'capabilities' => $this->capabilityMap($scope),
            );
        }, 'HR Cases insights loaded.');
    }

    public function audit()
    {
        $guard = $this->guardIntent('hr_cases.audit.view');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            $filters = (array) $this->request->getGet();
            $rows = $this->caseModel->getAuditEvents($this->getHrmsBrandId(), $filters);
            if (!$this->caseScope()['can_confidential']) {
                $rows = array_values(array_filter($rows, function ($row) {
                    return !in_array((string) ($row['confidentiality'] ?? ''), array('restricted', 'highly_confidential'), true);
                }));
            }
            return array('rows' => $rows);
        }, 'HR Cases audit events loaded.');
    }

    public function types()
    {
        $guard = $this->guardIntent('hr_cases.view');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            return array(
                'types' => $this->caseModel->getCaseTypes($this->getHrmsBrandId()),
                'vocabularies' => HrCaseVocabularyService::payload(),
            );
        }, 'HR Case types loaded.');
    }

    public function capabilities()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        return $this->safeJson(function () {
            return array('capabilities' => $this->capabilityMap($this->caseScope()));
        }, 'HR Cases capabilities loaded.');
    }

    public function evaluateEscalations()
    {
        $guard = $this->guardIntent('hr_cases.escalate');
        if ($guard) {
            return $guard;
        }
        return $this->safeJson(function () {
            return (new HrCaseEscalationService())->evaluateOverdue($this->getHrmsBrandId());
        }, 'SLA escalations evaluated.');
    }
}
