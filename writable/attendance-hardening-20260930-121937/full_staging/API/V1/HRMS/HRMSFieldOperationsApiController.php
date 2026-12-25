<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSFieldOperationsModel;
use App\Models\HRMS\HRMSFieldTravelBudgetModel;
use App\Models\HRMS\HRMSFieldExpenseClaimModel;
use Throwable;

/**
 * HRMS Field Operations + Tracking bridge.
 *
 * Owns Field Operations assignments, work-session tracking linkage, evidence
 * policy and manager work review. Attendance is intentionally independent.
 * PHP 7.4 compatible.
 */
class HRMSFieldOperationsApiController extends HRMSBaseController
{
    protected HRMSFieldOperationsModel $fieldModel;
    /** @var HRMSFieldTravelBudgetModel */
    protected $travelBudgetModel;
    /** @var HRMSFieldExpenseClaimModel */
    protected $expenseClaimModel;

    public function __construct()
    {
        parent::__construct();
        $this->fieldModel = new HRMSFieldOperationsModel();
        $this->travelBudgetModel = new HRMSFieldTravelBudgetModel();
        $this->expenseClaimModel = new HRMSFieldExpenseClaimModel();
    }

    public function field_operations()
    {
        return $this->renderWorkspacePage(
            'field-operations-overview',
            'field-operations-overview',
            'Field Operations Overview',
            'overview'
        );
    }

    /** Legacy and primary Overview workspace. */
    public function overview()
    {
        return $this->renderWorkspacePage(
            'field-operations-overview',
            'field-operations-overview',
            'Field Operations Overview',
            'overview'
        );
    }

    /** Operational assignment and employee work workspace. */
    public function field_work()
    {
        return $this->renderWorkspacePage(
            'field-operations-field-work',
            'field-operations-field-work',
            'Field Work',
            'fieldwork'
        );
    }

    /** Read-only live-map and tracking activity workspace. */
    public function live_tracking()
    {
        return $this->renderWorkspacePage(
            'field-operations-live-tracking',
            'field-operations-live-tracking',
            'Live Tracking',
            'live'
        );
    }

    /** Simplified employee expense-claim review workspace. */
    public function travel_claims()
    {
        return $this->renderWorkspacePage(
            'field-operations-travel-claims',
            'field-operations-travel-claims',
            'Expense Claims',
            'travelbudget'
        );
    }

    /** Compatibility page for the existing review queue. */
    public function reviews()
    {
        return $this->renderWorkspacePage(
            'field-operations-reviews',
            'field-operations-reviews',
            'Field Work Reviews',
            'review'
        );
    }

    /** Compatibility page for existing work-proof/history links. */
    public function records()
    {
        return $this->renderWorkspacePage(
            'field-operations-records',
            'field-operations-records',
            'Field Work Records',
            'history'
        );
    }

    /** Secondary configuration workspace. */
    public function settings()
    {
        return $this->renderWorkspacePage(
            'field-operations-settings',
            'field-operations-settings',
            'Field Operations Settings',
            'configs'
        );
    }

    /** Compatibility page for employee self-service field work. */
    public function my_work()
    {
        return $this->renderWorkspacePage(
            'field-operations-my-work',
            'field-operations-my-work',
            'My Field Work',
            'mywork'
        );
    }

    /** Employee self-service expense claims. */
    public function my_claims()
    {
        return $this->renderWorkspacePage(
            'field-operations-my-claims',
            'field-operations-my-claims',
            'My Claims',
            'myclaims'
        );
    }

    /**
     * Render one Field Operations workspace with the same authorized data
     * contract. This keeps legacy URLs, the primary workspaces, and the
     * existing tracking/attendance boundaries on one implementation.
     *
     * Page-mode authorization (UI hide is not enough):
     * - Settings (configs): field_operations.manage only
     * - Manager workspaces: manage / explicit view / managed-work reviewers
     * - Employee self pages: enabled field agent / assigned field work only
     *   (admins/managers without a field profile cannot open self-service pages)
     */
    protected function renderWorkspacePage(string $view, string $activePage, string $pageTitle, string $mode)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $settingsModes = array('configs');
        $managerModes = array('overview', 'fieldwork', 'live', 'travelbudget', 'review', 'history');
        $employeeModes = array('mywork', 'myclaims');
        if (in_array($mode, $settingsModes, true)) {
            if ($blocked = $this->guardSettings()) {
                return $blocked;
            }
        } elseif (in_array($mode, $managerModes, true)) {
            if ($blocked = $this->guardManagerWorkspace()) {
                return $blocked;
            }
        } elseif (in_array($mode, $employeeModes, true)) {
            if ($blocked = $this->guardEmployeeSelfService()) {
                return $blocked;
            }
        } elseif ($blocked = $this->guardView()) {
            return $blocked;
        }

        try {
            $data = $this->fieldModel->getPageData($this->getHrmsBrandId(), $this->getHrmsContext(), $this->filters());
            $data['field_operations_endpoints'] = $this->endpoints();
            $data['field_operations_page_mode'] = $mode;
            $data['page_title'] = $pageTitle;
            $data['active_page'] = $activePage;
            $data['module_key'] = 'field_operations';

            return $this->renderHrmsPartial($view, $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            log_message('error', 'HRMS field operations workspace failed: ' . $e->getMessage());
            return $this->hrmsHtmlException('Unable to load field operations page.', $e, 500);
        }
    }

    public function data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }

        try {
            $data = $this->fieldModel->getPageData($this->getHrmsBrandId(), $this->getHrmsContext(), $this->filters());
            $data['field_operations_endpoints'] = $this->endpoints();
            return $this->hrmsJsonSuccess($data, 'Field operations loaded.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS field operations data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load field operations data.', 500);
        }
    }

    public function assignment_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? $this->request->getGetPost('assignment_id') ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'view')) {
            return $blocked;
        }

        try {
            $assignment = $this->fieldModel->getAssignmentById($this->getHrmsBrandId(), $assignmentId);
            if (empty($assignment)) {
                return $this->hrmsJsonError('Field assignment not found.', 404);
            }
            return $this->hrmsJsonSuccess(['assignment' => $assignment], 'Assignment loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to load assignment.', 500);
        }
    }


    public function route_summary()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? $this->request->getGetPost('assignment_id') ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'view')) {
            return $blocked;
        }

        try {
            $summary = $this->fieldModel->getRouteSummaryForAssignment($this->getHrmsBrandId(), $assignmentId);
            if (empty($summary)) {
                return $this->hrmsJsonError('Unable to build route summary for this assignment.', 404);
            }
            return $this->hrmsJsonSuccess($summary, 'Route summary loaded.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS field operations route summary failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load route summary.', 500);
        }
    }

    public function location_search()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardFieldAgentOrManage()) {
            return $blocked;
        }

        $query = trim((string) ($this->request->getGet('q') ?: $this->request->getGet('query') ?: ''));
        if (strlen($query) < 3) {
            return $this->hrmsJsonError('Search at least 3 characters for a landmark, client, address, or area.', 422);
        }

        $lat = is_numeric($this->request->getGet('lat')) ? (float) $this->request->getGet('lat') : 0.0;
        $lng = is_numeric($this->request->getGet('lng')) ? (float) $this->request->getGet('lng') : 0.0;

        try {
            $results = $this->fieldModel->searchDestinationLocations($query, $lat, $lng);
            return $this->hrmsJsonSuccess(array('results' => $results), 'Destination search loaded.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS field destination search failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to search destination locations.', 500);
        }
    }

    public function location_reverse()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardFieldAgentOrManage()) {
            return $blocked;
        }

        $lat = $this->request->getGet('lat');
        $lng = $this->request->getGet('lng');
        if (!is_numeric($lat) || !is_numeric($lng)) {
            return $this->hrmsJsonError('Latitude and longitude are required.', 422);
        }

        try {
            $location = $this->fieldModel->reverseDestinationLocation((float) $lat, (float) $lng);
            if (empty($location)) {
                return $this->hrmsJsonError('Unable to resolve address for this map point.', 404);
            }
            return $this->hrmsJsonSuccess(array('location' => $location), 'Destination address resolved.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS field destination reverse geocode failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to resolve destination address.', 500);
        }
    }

    public function save_work_type()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        try {
            $id = $this->fieldModel->saveWorkType($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            if ($id <= 0) {
                return $this->hrmsJsonError('Unable to save field work type. Type name is required.', 422);
            }
            return $this->hrmsJsonSuccess(['id' => $id], 'Field work type saved.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS save field work type failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save field work type.', 500);
        }
    }

    public function save_field_profile()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        try {
            $id = $this->fieldModel->saveFieldEmployeeProfile(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            if ($id <= 0) {
                return $this->hrmsJsonError('Unable to save Field Agent profile. Select a valid employee.', 422);
            }
            return $this->hrmsJsonSuccess(array('id' => $id), 'Field Agent profile saved.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS save Field Agent profile failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save Field Agent profile.', 500);
        }
    }

    public function field_profile_status($profileId = 0)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $id = (int) ($profileId ?: ($payload['id'] ?? $payload['profile_id'] ?? 0));
        $status = trim((string) ($payload['status'] ?? 'inactive'));
        if ($id <= 0) {
            return $this->hrmsJsonError('Missing Field Agent profile id.', 422);
        }

        try {
            $ok = $this->fieldModel->changeFieldEmployeeProfileStatus(
                $this->getHrmsBrandId(),
                $id,
                $status,
                $this->getHrmsUserId()
            );
            return $ok
                ? $this->hrmsJsonSuccess(array(), 'Field Agent profile status updated.')
                : $this->hrmsJsonError('Unable to update Field Agent profile status.', 422);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to update Field Agent profile status.', 500);
        }
    }

    public function save_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['id'] ?? $payload['assignment_id'] ?? 0);
        $employeeId = (int) ($payload['employee_user_id'] ?? $payload['employee_id'] ?? 0);

        // Prevent dispatching new Field Work assignments to employees not enabled for Field Operations.
        if ($assignmentId <= 0 && $employeeId > 0) {
            if (!$this->fieldModel->isFieldWorkEnabled($this->getHrmsBrandId(), $employeeId)) {
                return $this->hrmsJsonError('Selected employee is not enabled for Field Operations.', 403);
            }
        }

        try {
            $id = $this->fieldModel->saveAssignment($this->getHrmsBrandId(), $payload, $this->getHrmsUserId());
            if ($id <= 0) {
                $detail = trim($this->fieldModel->getLastAssignmentSaveError());
                return $this->hrmsJsonError(
                    $detail !== '' ? $detail : 'Unable to save field assignment. Employee and title are required.',
                    422
                );
            }
            return $this->hrmsJsonSuccess(['id' => $id], 'Field assignment saved.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS save field assignment failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save field assignment.', 500);
        }
    }

    /**
     * Employee self-creates field work for themselves.
     * employee_user_id is always the authenticated actor — client cannot override it.
     */
    public function save_self_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $context = $this->getHrmsContext();
        $access  = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        // Only field agents (or admins) can self-create.
        if (empty($access['can_open'])) {
            return $this->hrmsJsonError('You do not have access to Field Operations.', 403);
        }

        // Self-create eligibility restriction.
        if (!$this->fieldModel->isFieldWorkEnabled($this->getHrmsBrandId(), $this->getHrmsUserId())) {
            return $this->hrmsJsonError('You are not enabled for Field Operations.', 403);
        }

        try {
            $id = $this->fieldModel->saveEmployeeSelfAssignment(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            if ($id <= 0) {
                $detail = trim($this->fieldModel->getLastAssignmentSaveError());
                return $this->hrmsJsonError(
                    $detail !== '' ? $detail : 'Unable to create field work. Title is required and your account must be active.',
                    422
                );
            }
            return $this->hrmsJsonSuccess(['id' => $id], 'Field work created. You can now Start Work when ready.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS save self field assignment failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create field work.', 500);
        }
    }

    /** Employee begins travel; the tracking session is linked separately and securely. */
    public function start_travel()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'start')) {
            return $blocked;
        }
        try {
            $result = $this->fieldModel->employeeStartTravel(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId(),
                $payload
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to start travel.'), (int) ($result['http_code'] ?? 422));
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Travel can start.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS employee start travel failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to start travel.', 500);
        }
    }

    /** Employee confirms arrival using the latest authorised tracking GPS point. */
    public function check_in()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'start')) {
            return $blocked;
        }
        try {
            $result = $this->fieldModel->employeeCheckIn(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId(),
                $payload
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to check in.'), (int) ($result['http_code'] ?? 422));
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Check-in recorded.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS employee check-in failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to check in.', 500);
        }
    }

    /** Employee starts actual work after Start Travel and Check In. */
    public function start_work()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'start')) {
            return $blocked;
        }

        try {
            $result = $this->fieldModel->employeeStartWork(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId(),
                $payload
            );
            if (empty($result['success'])) {
                $code = (int) ($result['http_code'] ?? 422);
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to start field work.'), $code);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Field work can start.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS employee start field work failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to start field work.', 500);
        }
    }

    /** Employee ends assignment work; Field Operations policy runs independently of Attendance. */
    public function end_work()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'stop')) {
            return $blocked;
        }

        try {
            $result = $this->fieldModel->employeeEndWork(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId(),
                $payload
            );
            if (empty($result['success'])) {
                $code = (int) ($result['http_code'] ?? 422);
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to end field work.'), $code);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Field work ended.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS employee end field work failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to end field work.', 500);
        }
    }

    /** Server-authoritative active field-work recovery after refresh. */
    public function active_work()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        try {
            $state = $this->fieldModel->getActiveWorkState(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId()
            );
            return $this->hrmsJsonSuccess($state, !empty($state['has_active_session']) ? 'Active field work recovered.' : 'No active field work.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS active field work recovery failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to check active field work.', 500);
        }
    }

    /**
     * Secure tracking session link: validates ownership before linking.
     */
    public function link_tracking_secure()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload      = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'start')) {
            return $blocked;
        }

        $context         = $this->getHrmsContext();
        $externalUserId  = (int) ($context['external_user_id'] ?? $context['main_user_id'] ?? 0);

        try {
            $ok = $this->fieldModel->linkTrackingSessionSecure(
                $this->getHrmsBrandId(),
                $assignmentId,
                $payload,
                $this->getHrmsUserId(),
                $externalUserId
            );
            return $ok
                ? $this->hrmsJsonSuccess([], 'Tracking session linked to assignment.')
                : $this->hrmsJsonError('Unable to link tracking session. Validation failed — check that the session belongs to your account and references this assignment.', 422);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to link tracking session.', 500);
        }
    }

    /**
     * Manager Field Team: returns authorized employees with availability.
     */
    public function field_team()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }

        $context = $this->getHrmsContext();
        $access  = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        $isAdmin = !empty($access['can_manage']);

        try {
            $team = $this->fieldModel->getFieldTeam(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $isAdmin
            );
            return $this->hrmsJsonSuccess(['field_team' => $team, 'count' => count($team)], 'Field team loaded.');
        } catch (Throwable $e) {
            log_message('error', 'HRMS field team failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load field team.', 500);
        }
    }

    /**
     * Manager: get live location for a specific employee (with auth check).
     */
    public function employee_location()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload    = $this->requestPayload();
        $employeeId = (int) ($payload['employee_user_id'] ?? $payload['employee_id'] ?? $this->request->getGet('employee_user_id') ?? 0);
        if ($employeeId <= 0) {
            return $this->hrmsJsonError('Missing employee_user_id.', 422);
        }

        $context = $this->getHrmsContext();
        $access  = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );
        $isAdmin = !empty($access['can_manage']);

        try {
            $result = $this->fieldModel->getEmployeeLocationForManager(
                $this->getHrmsBrandId(),
                $employeeId,
                $this->getHrmsUserId(),
                $isAdmin
            );
            if (empty($result['success'])) {
                $code = isset($result['code']) && $result['code'] === 'unauthorized' ? 403 : 404;
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Location unavailable.'), $code);
            }
            return $this->hrmsJsonSuccess($result, 'Employee location loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to load employee location.', 500);
        }
    }

    public function status()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        $status = trim((string) ($payload['status'] ?? 'assigned'));
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'status')) {
            return $blocked;
        }

        try {
            $ok = $this->fieldModel->changeAssignmentStatus($this->getHrmsBrandId(), $assignmentId, $status, $this->getHrmsUserId(), (string) ($payload['note'] ?? ''));
            return $ok ? $this->hrmsJsonSuccess([], 'Assignment status updated.') : $this->hrmsJsonError('Unable to update assignment status.', 422);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to update assignment status.', 500);
        }
    }

    public function proof_uploaded()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'proof')) {
            return $blocked;
        }

        try {
            $ok = $this->fieldModel->incrementProofCount($this->getHrmsBrandId(), $assignmentId, $this->getHrmsUserId());
            return $ok ? $this->hrmsJsonSuccess([], 'Assignment proof count updated.') : $this->hrmsJsonError('Unable to update proof count.', 422);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to update proof count.', 500);
        }
    }

    public function review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }
        if ($blocked = $this->guardAssignmentAction($assignmentId, 'review')) {
            return $blocked;
        }

        try {
            $ok = $this->fieldModel->reviewAssignment($this->getHrmsBrandId(), $assignmentId, $payload, $this->getHrmsUserId());
            return $ok ? $this->hrmsJsonSuccess([], 'Field work review saved.') : $this->hrmsJsonError('Unable to review assignment.', 422);
        } catch (Throwable $e) {
            log_message('error', 'HRMS review field assignment failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to review assignment.', 500);
        }
    }


    public function archive_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }

        try {
            $result = $this->fieldModel->archiveAssignment(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId(),
                (string) ($payload['reason'] ?? '')
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to archive assignment.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Assignment archived.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS archive field assignment failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to archive assignment.', 500);
        }
    }

    public function restore_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }

        $payload = $this->requestPayload();
        $assignmentId = (int) ($payload['assignment_id'] ?? $payload['id'] ?? 0);
        if ($assignmentId <= 0) {
            return $this->hrmsJsonError('Missing assignment_id.', 422);
        }

        try {
            $result = $this->fieldModel->restoreArchivedAssignment(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to restore assignment.'), 422);
            }
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Assignment restored.'));
        } catch (Throwable $e) {
            log_message('error', 'HRMS restore archived field assignment failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to restore assignment.', 500);
        }
    }

    protected function guardView()
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_open'])) {
            return null;
        }

        return $this->hrmsJsonError('Field Operations is available only for field agents, assignment managers, HR, or admins.', 403);
    }

    /**
     * Manager / reviewer workspaces (Overview, Field Work, Live Tracking,
     * Travel & Claims, Reviews, Records). Field-agent-only users are denied
     * even if they can open employee self-service pages.
     */
    protected function guardManagerWorkspace()
    {
        $context = $this->getHrmsContext();
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            $permissions,
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_manage'])
            || !empty($access['has_managed_work'])
            || !empty($access['can_review'])
        ) {
            return null;
        }

        if (in_array('*', $permissions, true) || in_array('field_operations.view', $permissions, true)) {
            return null;
        }

        return $this->hrmsJsonError('Manager Field Operations workspaces are not available for your account.', 403);
    }

    /**
     * Settings configuration requires field_operations.manage.
     */
    protected function guardSettings()
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_manage']) || !empty($access['can_configure_profiles'])) {
            return null;
        }

        return $this->hrmsJsonError('You do not have permission to open Field Operations Settings.', 403);
    }

    /**
     * Employee self-service pages (My Field Work / My Travel & Claims).
     * Requires an enabled field profile and/or assigned field work — not
     * manage permission alone.
     */
    protected function guardEmployeeSelfService()
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['is_field_agent']) || !empty($access['has_assigned_work'])) {
            return null;
        }

        return $this->hrmsJsonError('My Field Work is available only for enabled Field Operations employees.', 403);
    }

    protected function guardManage()
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_manage'])) {
            return null;
        }

        return $this->hrmsJsonError('You do not have permission to manage Field Operations.', 403);
    }

    /**
     * Destination search/reverse for managers and enabled field agents (self-create).
     */
    protected function guardFieldAgentOrManage()
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_manage'])
            || !empty($access['is_field_agent'])
            || !empty($access['can_start_own_tracking'])
            || !empty($access['has_assigned_work'])
        ) {
            return null;
        }

        return $this->hrmsJsonError('You do not have permission to search Field Operations destinations.', 403);
    }

    protected function guardAssignmentAction(int $assignmentId, string $action)
    {
        $context = $this->getHrmsContext();
        $access = $this->fieldModel->getAccessSummary(
            $this->getHrmsBrandId(),
            $this->getHrmsUserId(),
            is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
            is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
        );

        if (!empty($access['can_manage'])) {
            return null;
        }

        $assignment = $this->fieldModel->getAssignmentById($this->getHrmsBrandId(), $assignmentId);
        if (empty($assignment)) {
            return $this->hrmsJsonError('Field assignment not found.', 404);
        }

        $userId = $this->getHrmsUserId();
        $isEmployee = $userId > 0 && (int) ($assignment['employee_user_id'] ?? 0) === $userId;
        $isManager = $userId > 0 && (int) ($assignment['manager_user_id'] ?? 0) === $userId;

        if ($isEmployee && in_array($action, array('view', 'start', 'stop', 'proof'), true)) {
            return null;
        }
        if ($isManager && in_array($action, array('view', 'review'), true)) {
            return null;
        }

        return $this->hrmsJsonError('This field assignment is not available for your account.', 403);
    }

    public function travel_budget_policies()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $policies = $this->travelBudgetModel->listPolicies($this->getHrmsBrandId());
            $public = array();
            foreach ($policies as $policy) {
                $public[] = $this->travelBudgetModel->publicPolicy($policy);
            }
            return $this->hrmsJsonSuccess(array('policies' => $public));
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to load travel policies.', 500);
        }
    }

    public function travel_budget_policy_store()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }
        try {
            $result = $this->travelBudgetModel->savePolicy(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save travel policy.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel policy saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to save travel policy.', 500);
        }
    }

    public function travel_budget_policy_assign()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardManage()) {
            return $blocked;
        }
        try {
            $payload = $this->requestPayload();
            $result = $this->travelBudgetModel->assignPolicyToEmployee(
                $this->getHrmsBrandId(),
                (int) ($payload['employee_user_id'] ?? ($payload['user_id'] ?? 0)),
                $payload['travel_policy_id'] ?? null,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to assign travel policy.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel policy assigned.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to assign travel policy.', 500);
        }
    }

    public function travel_budget_dashboard()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $context = $this->getHrmsContext();
            $access = $this->fieldModel->getAccessSummary(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
                is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
            );
            $isAdmin = !empty($access['can_manage']);
            if (!$isAdmin && empty($access['has_managed_work'])) {
                return $this->hrmsJsonError('You do not have permission to view team travel budget.', 403);
            }
            $filters = array(
                'period' => $this->request->getGet('period') ?: ($this->requestPayload()['period'] ?? 'month'),
                'start_date' => $this->request->getGet('start_date') ?: ($this->requestPayload()['start_date'] ?? ''),
                'end_date' => $this->request->getGet('end_date') ?: ($this->requestPayload()['end_date'] ?? ''),
                'employee_user_id' => (int) ($this->request->getGet('employee_user_id') ?: ($this->requestPayload()['employee_user_id'] ?? 0)),
                'request_status' => $this->request->getGet('request_status') ?: ($this->requestPayload()['request_status'] ?? ''),
            );
            $data = $this->travelBudgetModel->getManagerBudgetDashboard(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $isAdmin,
                $filters
            );
            if (empty($data['success'])) {
                return $this->hrmsJsonError((string) ($data['message'] ?? 'Unable to load travel budget.'), 403);
            }
            return $this->hrmsJsonSuccess($data);
        } catch (Throwable $e) {
            log_message('error', 'HRMS travel budget dashboard failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load travel budget dashboard.', 500);
        }
    }

    public function travel_budget_preview()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $assignmentId = (int) ($this->request->getGet('assignment_id') ?: ($this->requestPayload()['assignment_id'] ?? 0));
            if ($assignmentId <= 0) {
                return $this->hrmsJsonError('Assignment is required.', 422);
            }
            if ($blocked = $this->guardAssignmentAction($assignmentId, 'view')) {
                return $blocked;
            }
            $preview = $this->travelBudgetModel->buildAssignmentBudgetPreview(
                $this->getHrmsBrandId(),
                $assignmentId,
                $this->getHrmsUserId()
            );
            if (empty($preview['success'])) {
                return $this->hrmsJsonError((string) ($preview['message'] ?? 'Unable to preview travel budget.'), 422);
            }
            return $this->hrmsJsonSuccess($preview);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to preview travel budget.', 500);
        }
    }

    public function travel_budget_employee_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $context = $this->getHrmsContext();
            $access = $this->fieldModel->getAccessSummary(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
                is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
            );
            $isAdmin = !empty($access['can_manage']);
            if (!$isAdmin && empty($access['has_managed_work'])) {
                return $this->hrmsJsonError('You do not have permission to view team travel budget.', 403);
            }
            $employeeUserId = (int) ($this->request->getGet('employee_user_id') ?: ($this->requestPayload()['employee_user_id'] ?? 0));
            if ($employeeUserId <= 0) {
                return $this->hrmsJsonError('Employee is required.', 422);
            }
            $filters = array(
                'period' => $this->request->getGet('period') ?: ($this->requestPayload()['period'] ?? 'month'),
                'start_date' => $this->request->getGet('start_date') ?: ($this->requestPayload()['start_date'] ?? ''),
                'end_date' => $this->request->getGet('end_date') ?: ($this->requestPayload()['end_date'] ?? ''),
                'request_status' => $this->request->getGet('request_status') ?: ($this->requestPayload()['request_status'] ?? ''),
            );
            $data = $this->travelBudgetModel->getEmployeeBudgetDetail(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $isAdmin,
                $employeeUserId,
                $filters
            );
            if (empty($data['success'])) {
                return $this->hrmsJsonError((string) ($data['message'] ?? 'Unable to load employee travel summary.'), 403);
            }
            return $this->hrmsJsonSuccess($data);
        } catch (Throwable $e) {
            log_message('error', 'HRMS travel budget employee detail failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load employee travel summary.', 500);
        }
    }

    public function travel_budget_submit()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $payload = $this->requestPayload();
            $assignmentId = (int) ($payload['assignment_id'] ?? 0);
            if ($assignmentId <= 0) {
                return $this->hrmsJsonError('Assignment is required.', 422);
            }
            if ($blocked = $this->guardAssignmentAction($assignmentId, 'view')) {
                return $blocked;
            }
            $result = $this->travelBudgetModel->submitRequest(
                $this->getHrmsBrandId(),
                $payload,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit request.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel budget request submitted.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to submit travel budget request.', 500);
        }
    }

    public function travel_budget_document_upload()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardView()) return $blocked;
        try {
            $assignmentId = (int) $this->request->getPost('assignment_id');
            if ($assignmentId <= 0 || ($blocked = $this->guardAssignmentAction($assignmentId, 'view'))) return $blocked ?: $this->hrmsJsonError('Assignment is required.', 422);
            $assignment = $this->fieldModel->getAssignmentById($this->getHrmsBrandId(), $assignmentId);
            if (empty($assignment) || (int) ($assignment['employee_user_id'] ?? 0) !== $this->getHrmsUserId()) return $this->hrmsJsonError('You can only add documents to your own Field Work.', 403);
            $file = $this->request->getFile('supporting_document');
            if (!$file || !$file->isValid() || $file->hasMoved()) return $this->hrmsJsonError('Select a valid supporting document.', 422);
            if ((int) $file->getSize() <= 0 || (int) $file->getSize() > 10485760) return $this->hrmsJsonError('Supporting document must be 10 MB or smaller.', 422);
            $ext = strtolower((string) $file->getExtension());
            $allowed = array('jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','pdf'=>'application/pdf');
            if (!isset($allowed[$ext])) return $this->hrmsJsonError('Only JPEG, PNG, WEBP, or PDF documents are allowed.', 422);
            $detected = function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $file->getTempName()) : (string) $file->getMimeType();
            if ($detected === 'image/pjpeg') $detected = 'image/jpeg';
            if ($detected !== $allowed[$ext]) return $this->hrmsJsonError('The document type does not match its file extension.', 422);
            $brandId = $this->getHrmsBrandId(); $userId = $this->getHrmsUserId();
            $relative = 'uploads/hrms/field_travel_budget/' . $brandId . '/' . $userId . '/' . $assignmentId;
            $directory = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new \RuntimeException('Storage directory unavailable.');
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            $file->move($directory, $stored);
            $absolute = $directory . DIRECTORY_SEPARATOR . $stored;
            $result = $this->travelBudgetModel->createDraftDocument($brandId, $assignmentId, $userId, array(
                'linked_category' => substr(trim((string) $this->request->getPost('linked_category')), 0, 80),
                'file_original_name' => substr(basename((string) $file->getClientName()), 0, 255), 'file_stored_name' => $stored,
                'file_mime' => $detected, 'file_size' => (int) filesize($absolute), 'file_path' => $relative . '/' . $stored,
                'file_hash' => hash_file('sha256', $absolute),
            ));
            if (empty($result['success'])) { @unlink($absolute); return $this->hrmsJsonError((string)($result['message'] ?? 'Unable to save supporting document.'), 422); }
            return $this->hrmsJsonSuccess($result, 'Supporting document added.');
        } catch (Throwable $e) { log_message('error', 'HRMS budget document upload failed: ' . $e->getMessage()); return $this->hrmsJsonError('Unable to upload supporting document.', 500); }
    }

    public function travel_budget_document_remove()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardView()) return $blocked;
        try { $result=$this->travelBudgetModel->removeDraftDocument($this->getHrmsBrandId(),(int)($this->requestPayload()['document_id']??0),$this->getHrmsUserId()); if(empty($result['success']))return $this->hrmsJsonError((string)($result['message']??'Unable to remove supporting document.'),422); $path=(string)($result['document']['file_path']??''); if(strpos($path,'uploads/hrms/field_travel_budget/')===0 && strpos($path,'..')===false){$absolute=rtrim(WRITEPATH,'/\\').DIRECTORY_SEPARATOR.str_replace('/',DIRECTORY_SEPARATOR,$path);if(is_file($absolute))@unlink($absolute);} return $this->hrmsJsonSuccess(array('success'=>true),'Supporting document removed.'); } catch(Throwable $e){log_message('error','HRMS budget document removal failed: '.$e->getMessage());return $this->hrmsJsonError('Unable to remove supporting document.',500);}
    }

    public function travel_budget_document_download($documentId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $documentId = (int) ($documentId !== null ? $documentId : ($this->request->getGet('document_id') ?? 0));
            if ($documentId <= 0) {
                return $this->hrmsJsonError('Document is required.', 422);
            }
            $access = $this->fieldTravelAccess();
            $doc = $this->travelBudgetModel->getBudgetDocumentForAccess(
                $this->getHrmsBrandId(),
                $documentId,
                $this->getHrmsUserId(),
                !empty($access['can_manage']),
                !empty($access['has_managed_work']) || !empty($access['can_manage'])
            );
            if (empty($doc)) {
                return $this->hrmsJsonError('Supporting document not found.', 404);
            }
            $path = (string) ($doc['file_path'] ?? '');
            if ($path === '' || strpos($path, 'uploads/hrms/field_travel_budget/') !== 0 || strpos($path, '..') !== false) {
                return $this->hrmsJsonError('Supporting document is unavailable.', 404);
            }
            $absolute = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (!is_file($absolute)) {
                return $this->hrmsJsonError('Supporting document file is missing.', 404);
            }
            $mime = (string) ($doc['file_mime'] ?? 'application/octet-stream');
            $name = (string) ($doc['file_original_name'] ?? ('document-' . $documentId));
            return $this->response
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . str_replace(array('"', "\r", "\n"), '', $name) . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody(file_get_contents($absolute));
        } catch (Throwable $e) {
            log_message('error', 'HRMS budget document download failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to download supporting document.', 500);
        }
    }

    public function travel_budget_request_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $access = $this->fieldTravelAccess();
            $requestId = (int) ($this->request->getGet('request_id') ?? ($this->requestPayload()['request_id'] ?? 0));
            $result = $this->travelBudgetModel->getScopedRequestDetail(
                $this->getHrmsBrandId(),
                $requestId,
                $this->getHrmsUserId(),
                !empty($access['can_manage']),
                !empty($access['has_managed_work']) || !empty($access['can_manage'])
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Travel budget request not found.'), 404);
            }
            return $this->hrmsJsonSuccess($result);
        } catch (Throwable $e) {
            log_message('error', 'HRMS travel budget request detail failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load travel budget request.', 500);
        }
    }

    public function travel_budget_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $context = $this->getHrmsContext();
            $access = $this->fieldModel->getAccessSummary(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
                is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
            );
            $isAdmin = !empty($access['can_manage']);
            if (!$isAdmin && empty($access['has_managed_work'])) {
                return $this->hrmsJsonError('You do not have permission to review travel budget requests.', 403);
            }
            $payload = $this->requestPayload();
            $requestId = (int) ($payload['request_id'] ?? ($payload['id'] ?? 0));
            $result = $this->travelBudgetModel->reviewRequest(
                $this->getHrmsBrandId(),
                $requestId,
                $payload,
                $this->getHrmsUserId(),
                $isAdmin
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to review request.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel budget request updated.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to review travel budget request.', 500);
        }
    }

    public function travel_budget_allocate()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $context = $this->getHrmsContext();
            $access = $this->fieldModel->getAccessSummary(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                is_array($context['permissions'] ?? null) ? $context['permissions'] : array(),
                is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array()
            );
            $isAdmin = !empty($access['can_manage']);
            if (!$isAdmin && empty($access['has_managed_work'])) {
                return $this->hrmsJsonError('You do not have permission to allocate travel budget.', 403);
            }
            $payload = $this->requestPayload();
            $requestId = (int) ($payload['request_id'] ?? ($payload['id'] ?? 0));
            $result = $this->travelBudgetModel->markAllocated(
                $this->getHrmsBrandId(),
                $requestId,
                $payload,
                $this->getHrmsUserId(),
                $isAdmin
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to allocate budget.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Budget marked as allocated.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to mark budget allocated.', 500);
        }
    }

    public function travel_budget_my_requests()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $assignmentId = (int) ($this->request->getGet('assignment_id') ?: 0);
            $rows = $this->travelBudgetModel->listRequestsForEmployee(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $assignmentId
            );
            return $this->hrmsJsonSuccess(array('requests' => $rows));
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to load travel budget requests.', 500);
        }
    }

    public function travel_budget_my_request_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $requestId = (int) ($this->request->getGet('request_id') ?: 0);
            if ($requestId <= 0) {
                return $this->hrmsJsonError('Travel budget request is required.', 422);
            }
            $result = $this->travelBudgetModel->getEmployeeRequestDetail(
                $this->getHrmsBrandId(),
                $requestId,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Travel budget request not found.'), 404);
            }
            return $this->hrmsJsonSuccess($result);
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to load travel budget request.', 500);
        }
    }

    public function travel_budget_my_request_update()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $payload = $this->requestPayload();
            $requestId = (int) ($payload['request_id'] ?? 0);
            if ($requestId <= 0) {
                return $this->hrmsJsonError('Travel budget request is required.', 422);
            }
            $result = $this->travelBudgetModel->updateEmployeeSubmittedRequest(
                $this->getHrmsBrandId(),
                $requestId,
                $payload,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update travel budget request.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel budget request updated.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to update travel budget request.', 500);
        }
    }

    public function travel_budget_my_request_cancel()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }
        if ($blocked = $this->guardView()) {
            return $blocked;
        }
        try {
            $payload = $this->requestPayload();
            $requestId = (int) ($payload['request_id'] ?? 0);
            if ($requestId <= 0) {
                return $this->hrmsJsonError('Travel budget request is required.', 422);
            }
            $result = $this->travelBudgetModel->cancelEmployeeSubmittedRequest(
                $this->getHrmsBrandId(),
                $requestId,
                $this->getHrmsUserId()
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to cancel travel budget request.'), 422);
            }
            return $this->hrmsJsonSuccess($result, 'Travel budget request cancelled.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError('Unable to cancel travel budget request.', 500);
        }
    }

    /** Monthly travel claims are additive to the legacy assignment budget flow. */
    public function monthly_claim_workspace()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        try {
            $access = $this->fieldTravelAccess();
            $filters = array(
                'claim_month' => $this->request->getGet('claim_month') ?: ($this->requestPayload()['claim_month'] ?? ''),
                'employee_user_id' => (int) ($this->request->getGet('employee_user_id') ?: ($this->requestPayload()['employee_user_id'] ?? 0)),
                'claim_status' => $this->request->getGet('claim_status') ?: ($this->requestPayload()['claim_status'] ?? ''),
            );
            $result = $this->travelBudgetModel->monthlyClaimWorkspace($this->getHrmsBrandId(), $this->getHrmsUserId(), !empty($access['can_manage']), !empty($access['has_managed_work']), $filters);
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result) : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to load monthly travel claims.'), 403);
        } catch (Throwable $e) {
            log_message('error', 'HRMS monthly travel claim workspace failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load monthly travel claims.', 500);
        }
    }

    public function monthly_claim_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        $claimId = (int) ($this->request->getGet('claim_id') ?: ($this->requestPayload()['claim_id'] ?? 0));
        if ($claimId <= 0) { return $this->hrmsJsonError('Monthly claim is required.', 422); }
        try {
            $access = $this->fieldTravelAccess();
            $result = $this->travelBudgetModel->getMonthlyClaimDetail($this->getHrmsBrandId(), $claimId, $this->getHrmsUserId(), !empty($access['can_manage']), !empty($access['has_managed_work']));
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result) : $this->hrmsJsonError((string) ($result['message'] ?? 'Monthly claim not found.'), 404);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to load monthly claim.', 500); }
    }

    public function monthly_claim_submit()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        try {
            $payload = $this->requestPayload();
            $result = $this->travelBudgetModel->submitMonthlyClaim($this->getHrmsBrandId(), $this->getHrmsUserId(), (string) ($payload['claim_month'] ?? ''), (string) ($payload['employee_note'] ?? ''));
            if (!empty($result['success'])) { return $this->hrmsJsonSuccess($result, 'Monthly travel claim submitted.'); }
            return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit monthly claim.'), ($result['code'] ?? '') === 'duplicate_claim' ? 409 : 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to submit monthly claim.', 500); }
    }

    public function monthly_claim_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        try {
            $access = $this->fieldTravelAccess();
            if (empty($access['can_manage']) && empty($access['has_managed_work'])) { return $this->hrmsJsonError('You do not have permission to review monthly claims.', 403); }
            $payload = $this->requestPayload();
            $result = $this->travelBudgetModel->reviewMonthlyClaim($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), $payload, $this->getHrmsUserId(), !empty($access['can_manage']));
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Monthly travel claim updated.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to review monthly claim.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to review monthly claim.', 500); }
    }

    public function monthly_claim_expense_store()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        try {
            $payload = $this->requestPayload();
            $result = $this->travelBudgetModel->addMonthlyClaimExpense($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), $payload, $this->getHrmsUserId());
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Claim expense added.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to add claim expense.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to add claim expense.', 500); }
    }

    public function monthly_claim_odometer_store()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        if ($blocked = $this->guardView()) { return $blocked; }
        try {
            $payload = $this->requestPayload();
            $result = $this->travelBudgetModel->saveMonthlyClaimOdometer($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), (int) ($payload['claim_line_id'] ?? 0), $payload, $this->getHrmsUserId());
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Odometer evidence saved.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save odometer evidence.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to save odometer evidence.', 500); }
    }

    protected function fieldTravelAccess(): array
    {
        $context = $this->getHrmsContext();
        return $this->fieldModel->getAccessSummary($this->getHrmsBrandId(), $this->getHrmsUserId(), is_array($context['permissions'] ?? null) ? $context['permissions'] : array(), is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array());
    }


    /** Simplified claims list for employee self-service or manager review. */
    public function expense_claim_workspace()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardView()) return $blocked;
        try {
            $access = $this->fieldTravelAccess();
            $filters = array(
                'status' => $this->request->getGet('status') ?: '',
                'employee_user_id' => (int) ($this->request->getGet('employee_user_id') ?: 0),
                'q' => $this->request->getGet('q') ?: '',
                'mine' => (int) ($this->request->getGet('mine') ?: 0) === 1,
            );
            $result = $this->expenseClaimModel->workspace(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                !empty($access['can_manage']),
                !empty($access['has_managed_work']),
                $filters
            );
            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to load expense claims.'), 503);
            }
            if (!empty($filters['mine'])) {
                $result['assignments'] = $this->expenseClaimModel->employeeAssignments($this->getHrmsBrandId(), $this->getHrmsUserId());
            }
            return $this->hrmsJsonSuccess($result);
        } catch (Throwable $e) {
            log_message('error', 'HRMS expense claim workspace failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load expense claims.', 500);
        }
    }

    public function expense_claim_create()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardEmployeeSelfService()) return $blocked;
        try {
            $result = $this->expenseClaimModel->createClaim($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload());
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Expense claim created.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to create expense claim.'), 422);
        } catch (Throwable $e) {
            log_message('error', 'HRMS expense claim create failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create expense claim.', 500);
        }
    }

    public function expense_claim_update()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardEmployeeSelfService()) return $blocked;
        try {
            $payload = $this->requestPayload();
            $result = $this->expenseClaimModel->updateDraftClaim($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), $this->getHrmsUserId(), $payload);
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Expense claim updated.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to update expense claim.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to update expense claim.', 500); }
    }

    public function expense_claim_detail()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardView()) return $blocked;
        try {
            $claimId = (int) ($this->request->getGet('claim_id') ?: ($this->requestPayload()['claim_id'] ?? 0));
            if ($claimId <= 0) return $this->hrmsJsonError('Expense claim is required.', 422);
            $access = $this->fieldTravelAccess();
            $result = $this->expenseClaimModel->detail($this->getHrmsBrandId(), $claimId, $this->getHrmsUserId(), !empty($access['can_manage']), !empty($access['has_managed_work']));
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result) : $this->hrmsJsonError((string) ($result['message'] ?? 'Expense claim not found.'), 404);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to load expense claim.', 500); }
    }

    public function expense_claim_expense_store()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardEmployeeSelfService()) return $blocked;
        $moved = array();
        $claimId = (int) $this->request->getPost('claim_id');
        try {
            if ($claimId <= 0) return $this->hrmsJsonError('Expense claim is required.', 422);
            $files = array();
            if (method_exists($this->request, 'getFileMultiple')) {
                $files = $this->request->getFileMultiple('proofs') ?: array();
            }
            if (empty($files)) {
                $single = $this->request->getFile('proof');
                if ($single) $files = array($single);
            }
            $files = array_values(array_filter($files, function ($file) { return $file && $file->isValid() && !$file->hasMoved(); }));
            if (empty($files)) return $this->hrmsJsonError('Add at least one bill or proof for this expense.', 422);
            if (count($files) > 5) return $this->hrmsJsonError('You can attach up to 5 proofs to one expense.', 422);

            $allowed = array('jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','pdf'=>'application/pdf');
            $validated = array();
            foreach ($files as $file) {
                if ((int) $file->getSize() <= 0 || (int) $file->getSize() > 10485760) return $this->hrmsJsonError('Each bill or proof must be 10 MB or smaller.', 422);
                $ext = strtolower((string) $file->getExtension());
                if (!isset($allowed[$ext])) return $this->hrmsJsonError('Only JPEG, PNG, WEBP, or PDF proofs are allowed.', 422);
                $detected = (string) $file->getMimeType();
                if (function_exists('finfo_open')) {
                    $fi = finfo_open(FILEINFO_MIME_TYPE);
                    if ($fi) { $detected = (string) finfo_file($fi, $file->getTempName()); finfo_close($fi); }
                }
                if ($detected === 'image/pjpeg') $detected = 'image/jpeg';
                if ($detected !== $allowed[$ext]) return $this->hrmsJsonError('A proof file type does not match its extension.', 422);
                $validated[] = array('file'=>$file, 'ext'=>$ext, 'mime'=>$detected);
            }

            $payload = $this->request->getPost();
            $expense = $this->expenseClaimModel->addExpense($this->getHrmsBrandId(), $claimId, $this->getHrmsUserId(), is_array($payload) ? $payload : array());
            if (empty($expense['success'])) return $this->hrmsJsonError((string) ($expense['message'] ?? 'Unable to add expense.'), 422);
            $expenseId = (int) ($expense['expense_id'] ?? 0);
            $brandId = $this->getHrmsBrandId();
            $userId = $this->getHrmsUserId();
            $relative = 'uploads/hrms/field_expense_claims/' . $brandId . '/' . $userId . '/' . $claimId . '/' . $expenseId;
            $directory = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) throw new \RuntimeException('Expense proof storage is unavailable.');

            foreach ($validated as $item) {
                $file = $item['file'];
                $stored = bin2hex(random_bytes(16)) . '.' . $item['ext'];
                $file->move($directory, $stored);
                $absolute = $directory . DIRECTORY_SEPARATOR . $stored;
                $moved[] = $absolute;
                $saved = $this->expenseClaimModel->addProof($brandId, $claimId, $expenseId, $userId, array(
                    'file_original_name' => substr(basename((string) $file->getClientName()), 0, 255),
                    'file_stored_name' => $stored,
                    'file_mime' => $item['mime'],
                    'file_size' => (int) filesize($absolute),
                    'file_path' => $relative . '/' . $stored,
                    'file_hash' => hash_file('sha256', $absolute),
                ));
                if (empty($saved['success'])) throw new \RuntimeException((string) ($saved['message'] ?? 'Unable to save proof metadata.'));
            }
            $detail = $this->expenseClaimModel->detail($brandId, $claimId, $userId, false, false);
            return $this->hrmsJsonSuccess($detail, 'Expense added with proof.');
        } catch (Throwable $e) {
            foreach ($moved as $path) { if (is_file($path)) @unlink($path); }
            if ($claimId > 0 && isset($expenseId) && $expenseId > 0) $this->expenseClaimModel->deleteExpenseAfterFailedUpload($this->getHrmsBrandId(), $claimId, $expenseId, $this->getHrmsUserId());
            log_message('error', 'HRMS expense proof upload failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to add expense and proof.', 500);
        }
    }

    public function expense_claim_expense_remove()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardEmployeeSelfService()) return $blocked;
        try {
            $payload = $this->requestPayload();
            $result = $this->expenseClaimModel->removeExpense($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), (int) ($payload['expense_id'] ?? 0), $this->getHrmsUserId());
            if (empty($result['success'])) return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to remove expense.'), 422);
            foreach ((array) ($result['proofs'] ?? array()) as $proof) {
                $path = (string) ($proof['file_path'] ?? '');
                if ($path !== '' && strpos($path, 'uploads/hrms/field_expense_claims/') === 0 && strpos($path, '..') === false) {
                    $absolute = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
                    if (is_file($absolute)) @unlink($absolute);
                }
            }
            return $this->hrmsJsonSuccess(array('success'=>true), 'Expense removed.');
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to remove expense.', 500); }
    }

    public function expense_claim_submit()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardEmployeeSelfService()) return $blocked;
        try {
            $payload = $this->requestPayload();
            $result = $this->expenseClaimModel->submitClaim($this->getHrmsBrandId(), (int) ($payload['claim_id'] ?? 0), $this->getHrmsUserId(), $payload);
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Expense claim submitted for manager review.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit expense claim.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to submit expense claim.', 500); }
    }

    public function expense_claim_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardManagerWorkspace()) return $blocked;
        try {
            $payload = $this->requestPayload();
            $access = $this->fieldTravelAccess();
            $result = $this->expenseClaimModel->reviewClaim(
                $this->getHrmsBrandId(),
                (int) ($payload['claim_id'] ?? 0),
                $this->getHrmsUserId(),
                !empty($access['can_manage']),
                !empty($access['has_managed_work']),
                (string) ($payload['decision'] ?? ''),
                (string) ($payload['manager_note'] ?? '')
            );
            return !empty($result['success']) ? $this->hrmsJsonSuccess($result, 'Expense claim updated.') : $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to review expense claim.'), 422);
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to review expense claim.', 500); }
    }

    public function expense_claim_proof_download($proofId = null)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->guardView()) return $blocked;
        try {
            $proofId = (int) ($proofId !== null ? $proofId : ($this->request->getGet('proof_id') ?? 0));
            if ($proofId <= 0) return $this->hrmsJsonError('Proof is required.', 422);
            $access = $this->fieldTravelAccess();
            $proof = $this->expenseClaimModel->getProofForAccess($this->getHrmsBrandId(), $proofId, $this->getHrmsUserId(), !empty($access['can_manage']), !empty($access['has_managed_work']));
            if (empty($proof)) return $this->hrmsJsonError('Expense proof not found.', 404);
            $path = (string) ($proof['file_path'] ?? '');
            if ($path === '' || strpos($path, 'uploads/hrms/field_expense_claims/') !== 0 || strpos($path, '..') !== false) return $this->hrmsJsonError('Expense proof is unavailable.', 404);
            $absolute = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
            if (!is_file($absolute)) return $this->hrmsJsonError('Expense proof file is missing.', 404);
            $mime = (string) ($proof['file_mime'] ?? 'application/octet-stream');
            $name = (string) ($proof['file_original_name'] ?? ('expense-proof-' . $proofId));
            return $this->response
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . str_replace(array('"', "\r", "\n"), '', $name) . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody(file_get_contents($absolute));
        } catch (Throwable $e) { return $this->hrmsJsonError('Unable to open expense proof.', 500); }
    }

    protected function requestPayload(): array
    {
        $payload = $this->request->getPost();
        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            }
        }
        return is_array($payload) ? $payload : [];
    }

    protected function filters(): array
    {
        return [
            'date' => $this->request->getGet('date') ?: '',
            'status' => $this->request->getGet('status') ?: '',
            'q' => $this->request->getGet('q') ?: '',
            'employee_user_id' => (int) ($this->request->getGet('employee_user_id') ?: 0),
            'manager_user_id' => (int) ($this->request->getGet('manager_user_id') ?: 0),
            'archived' => $this->request->getGet('archived') ?: '0',
            'history' => (int) ($this->request->getGet('history') ?: 0),
            'limit' => (int) ($this->request->getGet('limit') ?: 80),
        ];
    }

    protected function endpoints(): array
    {
        return [
            'data'                => site_url('hrms/admin/field-operations/data'),
            'assignmentDetail'    => site_url('hrms/admin/field-operations/assignment-detail'),
            'routeSummary'        => site_url('hrms/admin/field-operations/route-summary'),
            'locationSearch'      => site_url('hrms/admin/field-operations/location-search'),
            'locationReverse'     => site_url('hrms/admin/field-operations/location-reverse'),
            'saveWorkType'        => site_url('hrms/admin/field-operations/work-types/store'),
            'saveAssignment'      => site_url('hrms/admin/field-operations/assignments/store'),
            'saveSelfAssignment'  => site_url('hrms/admin/field-operations/assignments/self-store'),
            'startTravel'         => site_url('hrms/admin/field-operations/start-travel'),
            'checkIn'             => site_url('hrms/admin/field-operations/check-in'),
            'startWork'           => site_url('hrms/admin/field-operations/start-work'),
            'endWork'             => site_url('hrms/admin/field-operations/end-work'),
            'activeWork'          => site_url('hrms/admin/field-operations/active-work'),
            'linkTrackingSecure'  => site_url('hrms/admin/field-operations/tracking/link-secure'),
            'proofUploaded'       => site_url('hrms/admin/field-operations/proof/uploaded'),
            'review'              => site_url('hrms/admin/field-operations/review'),
            'archiveAssignment'   => site_url('hrms/admin/field-operations/assignments/archive'),
            'restoreAssignment'   => site_url('hrms/admin/field-operations/assignments/restore'),
            'profileStore'        => site_url('hrms/admin/field-operations/field-profiles/store'),
            'profileStatusBase'   => site_url('hrms/admin/field-operations/field-profiles/status'),
            'fieldTeam'           => site_url('hrms/admin/field-operations/field-team'),
            'employeeLocation'    => site_url('hrms/admin/field-operations/employee-location'),
            'expenseClaimWorkspace' => site_url('hrms/admin/field-operations/expense-claims/workspace'),
            'expenseClaimCreate'    => site_url('hrms/admin/field-operations/expense-claims/create'),
            'expenseClaimUpdate'    => site_url('hrms/admin/field-operations/expense-claims/update'),
            'expenseClaimDetail'    => site_url('hrms/admin/field-operations/expense-claims/detail'),
            'expenseClaimExpenseStore' => site_url('hrms/admin/field-operations/expense-claims/expenses/store'),
            'expenseClaimExpenseRemove' => site_url('hrms/admin/field-operations/expense-claims/expenses/remove'),
            'expenseClaimSubmit'    => site_url('hrms/admin/field-operations/expense-claims/submit'),
            'expenseClaimReview'    => site_url('hrms/admin/field-operations/expense-claims/review'),
            'expenseClaimProofDownload' => site_url('hrms/admin/field-operations/expense-claims/proofs/download'),
            'trackingStart'       => base_url('API/V1/Tracking/sessions.php?action=start'),
            'trackingStop'        => base_url('API/V1/Tracking/sessions.php?action=stop'),
            'trackingLocation'    => base_url('API/V1/Tracking/location.php'),
            'trackingBatch'       => base_url('API/V1/Tracking/location.php?action=batch'),
            'trackingHeartbeat'   => base_url('API/V1/Tracking/heartbeat.php'),
            'trackingProof'       => base_url('API/V1/Tracking/proof.php?action=upload'),
            'trackingLive'        => base_url('API/V1/Tracking/map.php?action=live'),
            'trackingRoute'       => base_url('API/V1/Tracking/map.php?action=route'),
            'trackingLiveMap'     => site_url('tracking/live-map'),
        ];
    }
}
