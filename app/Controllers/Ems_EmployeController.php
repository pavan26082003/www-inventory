<?php

namespace App\Controllers;

use App\Models\Ems_Model;

class Ems_EmployeeController extends Ems_Base_Controller
{
    /**
     * Main EMS model.
     * Keep controller thin: all real database work should live in Ems_Model.
     * This controller only resolves login/brand scope, page routing, permission checks,
     * payload preparation and safe responses.
     */
    protected $Ems_Model;

    public function __construct()
    {
        parent::__construct();
        $this->Ems_Model = new Ems_EmployeeModel();
    }

    /**
     * Full EMS admin shell.
     * URL example: /ems/admin
     */
    public function index()
    {
        $this->requireEmsLogin();

        $userId  = $this->getScopedUserId();
        $brandId = $this->getScopedBrandId();

        $viewData = $this->getEmsBaseViewData([
            "page_title"        => "EMS Admin",
            "dashboard_summary" => $this->loadDashboardSummary($userId, $brandId),
            "active_module"     => "dashboard",
        ]);

        return $this->renderEmsShell($viewData);
    }

    /**
     * Backward compatible alias.
     */
    public function admin()
    {
        return $this->index();
    }

    /**
     * Main partial injector endpoint.
     * URL example: /ems/admin/page/employee-list
     *
     * Connected employee-module pages:
     * - employee-list.php
     * - departments.php
     * - designations.php
     */
    public function page($page = "dashboard")
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        $page   = $this->normalizeEmsPageKey($page);
        $routes = $this->getEmsRoutes();
        $route  = $routes[$page] ?? $this->buildFallbackRoute($page);

        $permissionError = $this->requireEmsPermission($route["module"] ?? $page, "view");

        if ($permissionError) {
            return $permissionError;
        }

        $viewFile = $this->sanitizeViewFile($route["view"] ?? $page);

        if ($viewFile === "") {
            return $this->emsHtmlError("Invalid EMS page requested.", 404);
        }

        try {
            $viewData = $this->getEmsBaseViewData([
                "title"       => $route["title"] ?? ucwords(str_replace("-", " ", $page)),
                "page_title"  => $route["title"] ?? "EMS Admin",
                "description" => $route["description"] ?? "EMS module page.",
                "module_key"  => $page,
                "active_page" => $page,
                "kicker"      => $route["kicker"] ?? "EMS",
                "icon"        => $route["icon"] ?? "sparkles",
            ]);

            $viewData = array_merge($viewData, $this->loadPagePayload($page));

            return $this->renderEmsPartial($viewFile, $viewData);
        } catch (\Throwable $e) {
            $this->logControllerException("EMS page failed: " . $page, $e);
            return $this->emsHtmlException("Unable to load EMS page: " . $page, $e, 500);
        }
    }

    /**
     * Optional direct route helpers if you want separate URLs later.
     */
    public function employee_list()
    {
        return $this->page("employee-list");
    }

    public function departments()
    {
        return $this->page("departments");
    }

    public function designations()
    {
        return $this->page("designations");
    }

    /**
     * JSON summary endpoint referenced by index.php window.EMS_ADMIN.endpoints.summary.
     */
    public function summary()
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        try {
            $data = $this->loadDashboardSummary($this->getScopedUserId(), $this->getScopedBrandId());
            return $this->emsJsonSuccess($data, "Dashboard summary loaded.");
        } catch (\Throwable $e) {
            $this->logControllerException("EMS summary failed", $e);
            return $this->emsJsonException("Unable to load dashboard summary.", $e, 500);
        }
    }

    /**
     * JSON endpoint for employee-list data.
     */
    public function employees_data()
    {
        return $this->jsonPagePayload("employee-list", "Employee list loaded.");
    }

    /**
     * JSON endpoint for departments data.
     */
    public function departments_data()
    {
        return $this->jsonPagePayload("departments", "Departments loaded.");
    }

    /**
     * JSON endpoint for designations data.
     */
    public function designations_data()
    {
        return $this->jsonPagePayload("designations", "Designations loaded.");
    }

    /**
     * Safe placeholder endpoint referenced by current shell JS config.
     * Later connect this to attendance model.
     */
    public function daily()
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        $data = $this->callModelIfAvailable("getDailyAttendanceSummary", [
            $this->getScopedBrandId(),
            $this->getScopedUserId(),
            $this->getRequestFilters(),
        ]);

        return $this->emsJsonSuccess(is_array($data) ? $data : [], "Daily attendance loaded.");
    }

    /**
     * Safe placeholder endpoint referenced by current shell JS config.
     * Later connect this to face/device log model.
     */
    public function face_logs()
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        $data = $this->callModelIfAvailable("getFaceLogs", [
            $this->getScopedBrandId(),
            $this->getScopedUserId(),
            $this->getRequestFilters(),
        ]);

        return $this->emsJsonSuccess(is_array($data) ? $data : [], "Face logs loaded.");
    }

    /**
     * Temporary health endpoint while developing EMS DB/model.
     * Remove from public routes before production deployment.
     */
    public function db_test()
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        try {
            if (method_exists($this->Ems_Model, "db_test")) {
                return $this->emsJsonSuccess($this->Ems_Model->db_test(), "EMS database connected successfully.");
            }

            return $this->emsJsonSuccess([
                "brand_id" => $this->getScopedBrandId(),
                "user_id"  => $this->getScopedUserId(),
                "model"    => "Ems_Model loaded",
            ], "EMS controller is ready. Add db_test() to Ems_Model for database details.");
        } catch (\Throwable $e) {
            $this->logControllerException("EMS database test failed", $e);
            return $this->emsJsonException("EMS database test failed.", $e, 500);
        }
    }

    /**
     * Temporary employee-module test endpoint.
     */
    public function employee_test()
    {
        return $this->jsonPagePayload("employee-list", "Employee module data loaded.");
    }

    private function jsonPagePayload($page, $message)
    {
        $loginError = $this->requireEmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        try {
            return $this->emsJsonSuccess($this->loadPagePayload($page), $message);
        } catch (\Throwable $e) {
            $this->logControllerException("EMS JSON payload failed: " . $page, $e);
            return $this->emsJsonException("Unable to load " . $page . " data.", $e, 500);
        }
    }

    /**
     * Page payload switch. This is the main link between the three injected views
     * and the model layer.
     */
    private function loadPagePayload($page)
    {
        $brandId = $this->getScopedBrandId();
        $userId  = $this->getScopedUserId();
        $filters = $this->getRequestFilters();

        switch ($page) {
            case "dashboard":
                $summary = $this->loadDashboardSummary($userId, $brandId);

                return [
                    "dashboard"         => $summary,
                    "dashboard_summary" => $summary,
                ];

            case "employee-list":
                return $this->loadEmployeeListPayload($brandId, $userId, $filters);

            case "departments":
                return $this->loadDepartmentsPayload($brandId, $userId, $filters);

            case "designations":
                return $this->loadDesignationsPayload($brandId, $userId, $filters);

            default:
                return [];
        }
    }

    private function loadDashboardSummary($userId, $brandId)
    {
        $data = $this->callModelIfAvailable("get_dashboard_summary", [$userId, $brandId]);

        if (is_array($data)) {
            return $this->withDashboardDefaults($data);
        }

        $data = $this->callModelIfAvailable("getDashboardSummary", [$brandId, $userId]);

        if (is_array($data)) {
            return $this->withDashboardDefaults($data);
        }

        return $this->withDashboardDefaults([]);
    }

    private function loadEmployeeListPayload($brandId, $userId, $filters)
    {
        $data = $this->callModelIfAvailable("getEmployeeListPageData", [$brandId, $userId, $filters]);

        if (!is_array($data)) {
            $data = $this->callModelIfAvailable("get_employee_list_page_data", [$brandId, $userId, $filters]);
        }

        if (!is_array($data)) {
            $data = [];
        }

        return $this->normalizeEmployeeListPayload($data);
    }

    private function loadDepartmentsPayload($brandId, $userId, $filters)
    {
        $data = $this->callModelIfAvailable("getDepartmentsPageData", [$brandId, $userId, $filters]);

        if (!is_array($data)) {
            $data = $this->callModelIfAvailable("getDepartmentPageData", [$brandId, $userId, $filters]);
        }

        if (!is_array($data)) {
            $data = $this->callModelIfAvailable("get_departments_page_data", [$brandId, $userId, $filters]);
        }

        if (!is_array($data)) {
            $data = [];
        }

        return $this->normalizeDepartmentsPayload($data);
    }

    private function loadDesignationsPayload($brandId, $userId, $filters)
    {
        $data = $this->callModelIfAvailable("getDesignationsPageData", [$brandId, $userId, $filters]);

        if (!is_array($data)) {
            $data = $this->callModelIfAvailable("getDesignationPageData", [$brandId, $userId, $filters]);
        }

        if (!is_array($data)) {
            $data = $this->callModelIfAvailable("get_designations_page_data", [$brandId, $userId, $filters]);
        }

        if (!is_array($data)) {
            $data = [];
        }

        return $this->normalizeDesignationsPayload($data);
    }

    /**
     * Backward-safe model caller.
     * It allows your current model methods to accept fewer parameters today,
     * while the next enterprise model can accept brand/user/filter scope later.
     */
    private function callModelIfAvailable($method, $arguments = [])
    {
        if (!$this->Ems_Model || !method_exists($this->Ems_Model, $method)) {
            return null;
        }

        try {
            $reflection = new \ReflectionMethod($this->Ems_Model, $method);
            $maxParams  = $reflection->getNumberOfParameters();
            $args       = array_slice((array) $arguments, 0, $maxParams);

            return $reflection->invokeArgs($this->Ems_Model, $args);
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    private function normalizeEmployeeListPayload($data)
    {
        $employees = $this->arrayValue($data, "employees", []);
        $branches  = $this->arrayValue($data, "branches", []);
        $departments = $this->arrayValue($data, "departments", []);
        $designations = $this->arrayValue($data, "designations", []);

        return [
            "todayLabel"           => $data["todayLabel"] ?? date("M d, Y"),
            "employees"            => is_array($employees) ? $employees : [],
            "totalEmployees"       => (int) ($data["totalEmployees"] ?? count(is_array($employees) ? $employees : [])),
            "summary"              => $this->arrayValue($data, "summary", []),
            "branches"             => $this->ensureOptionList($branches, "All Branches"),
            "departments"          => $this->ensureOptionList($departments, "All Departments"),
            "designations"         => $this->ensureOptionList($designations, "All Designations"),
            "employmentStatuses"   => $this->ensureOptionList($this->arrayValue($data, "employmentStatuses", []), "All Employment Statuses", ["Active", "On Probation", "Inactive", "Resigned"]),
            "attendanceStatuses"   => $this->ensureOptionList($this->arrayValue($data, "attendanceStatuses", []), "All Today Statuses", ["Present", "Late", "Absent", "On Leave"]),
            "employeePageMeta"     => $this->arrayValue($data, "employeePageMeta", []),
        ];
    }

    private function normalizeDepartmentsPayload($data)
    {
        $departments = $this->arrayValue($data, "departments", []);

        return [
            "departments"      => is_array($departments) ? $departments : [],
            "totalDepartments" => (int) ($data["totalDepartments"] ?? count(is_array($departments) ? $departments : [])),
            "totalEmployees"   => (int) ($data["totalEmployees"] ?? 0),
            "activeShifts"     => (int) ($data["activeShifts"] ?? 0),
            "avgHeadcount"     => (int) ($data["avgHeadcount"] ?? 0),
            "departmentMeta"   => $this->arrayValue($data, "departmentMeta", []),
        ];
    }

    private function normalizeDesignationsPayload($data)
    {
        $designations = $this->arrayValue($data, "designations", []);

        return [
            "designations"       => is_array($designations) ? $designations : [],
            "totalDesignations"  => (int) ($data["totalDesignations"] ?? count(is_array($designations) ? $designations : [])),
            "designationMeta"    => $this->arrayValue($data, "designationMeta", []),
        ];
    }

    private function withDashboardDefaults($data)
    {
        $data = is_array($data) ? $data : [];

        $defaults = [
            "total_employees"     => 0,
            "present_today"       => 0,
            "absent_today"        => 0,
            "late_today"          => 0,
            "on_leave"            => 0,
            "weekly_off"          => 0,
            "approved_leave"      => 0,
            "pending_leave"       => 0,
            "pending_corrections" => 0,
            "payroll_pending"     => 0,
            "overtime_today"      => 0,
            "user_id"             => $this->getScopedUserId(),
            "brand_id"            => $this->getScopedBrandId(),
        ];

        return array_merge($defaults, $data);
    }

    private function ensureOptionList($items, $firstLabel, $defaults = [])
    {
        $items = is_array($items) ? $items : [];
        $list  = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $label = $item["name"]
                    ?? $item["title"]
                    ?? $item["department"]
                    ?? $item["designation"]
                    ?? $item["branch"]
                    ?? $item["label"]
                    ?? null;
            } else {
                $label = $item;
            }

            $label = trim((string) $label);

            if ($label !== "" && !in_array($label, $list, true)) {
                $list[] = $label;
            }
        }

        foreach ((array) $defaults as $default) {
            $default = trim((string) $default);

            if ($default !== "" && !in_array($default, $list, true)) {
                $list[] = $default;
            }
        }

        $final = [];
        $firstLabel = trim((string) $firstLabel);

        if ($firstLabel !== "") {
            $final[] = $firstLabel;
        }

        foreach ($list as $label) {
            if ($label !== $firstLabel) {
                $final[] = $label;
            }
        }

        return $final;
    }

    private function arrayValue($array, $key, $default = [])
    {
        return (is_array($array) && array_key_exists($key, $array)) ? $array[$key] : $default;
    }

    private function getRequestFilters()
    {
        $filters = [];

        if ($this->request) {
            $get  = $this->request->getGet();
            $post = $this->request->getPost();

            if (is_array($get)) {
                $filters = array_merge($filters, $get);
            }

            if (is_array($post)) {
                $filters = array_merge($filters, $post);
            }
        }

        return $this->sanitizeArray($filters);
    }

    private function sanitizeArray($data)
    {
        $clean = [];

        foreach ((array) $data as $key => $value) {
            $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $key);

            if ($safeKey === "") {
                continue;
            }

            if (is_array($value)) {
                $clean[$safeKey] = $this->sanitizeArray($value);
                continue;
            }

            $clean[$safeKey] = trim((string) $value);
        }

        return $clean;
    }

    private function getScopedUserId()
    {
        $userId = (int) $this->getEmsUserId();
        return $userId > 0 ? $userId : 55;
    }

    private function getScopedBrandId()
    {
        $brandId = (int) $this->getEmsBrandId();
        return $brandId > 0 ? $brandId : 1;
    }

    private function sanitizeViewFile($viewFile)
    {
        $viewFile = trim((string) $viewFile);
        $viewFile = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $viewFile);
        $viewFile = trim($viewFile, "/");

        if (strpos($viewFile, "..") !== false) {
            return "";
        }

        return $viewFile;
    }

    private function buildFallbackRoute($page)
    {
        return [
            "title"       => ucwords(str_replace("-", " ", $page)),
            "group"       => null,
            "module"      => $page,
            "view"        => $page,
            "description" => "EMS module page.",
            "icon"        => "sparkles",
            "kicker"      => "EMS",
        ];
    }

    private function emsHtmlError($message, $statusCode = 400)
    {
        return $this->response
            ->setStatusCode((int) $statusCode)
            ->setBody(
                "<div style='margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:system-ui,-apple-system,Segoe UI,sans-serif;'>" .
                htmlspecialchars((string) $message, ENT_QUOTES, "UTF-8") .
                "</div>"
            );
    }

    private function emsHtmlException($message, \Throwable $e, $statusCode = 500)
    {
        if (!empty($this->emsDevelopmentMode)) {
            $message .= "\n\n" . $e->getMessage() . "\n" . $e->getFile() . ":" . $e->getLine();
        }

        return $this->response
            ->setStatusCode((int) $statusCode)
            ->setBody(
                "<pre style='white-space:pre-wrap;margin:18px;padding:16px;border:1px solid #fecaca;border-radius:14px;background:#fff7f7;color:#991b1b;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;'>" .
                htmlspecialchars((string) $message, ENT_QUOTES, "UTF-8") .
                "</pre>"
            );
    }

    private function emsJsonException($message, \Throwable $e, $statusCode = 500)
    {
        $data = [];

        if (!empty($this->emsDevelopmentMode)) {
            $data = [
                "error" => $e->getMessage(),
                "file"  => $e->getFile(),
                "line"  => $e->getLine(),
            ];
        }

        return $this->emsJsonError($message, $statusCode, $data);
    }

    private function logControllerException($message, \Throwable $e)
    {
        log_message(
            "error",
            $message . ": " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine()
        );
    }

    private function getEmsRoutes()
    {
        return [
            "dashboard" => $this->emsRoute(
                "Dashboard",
                null,
                "dashboard",
                "dashboard",
                "Main EMS dashboard overview.",
                "layout-dashboard",
                "Dashboard"
            ),

            "employee-list" => $this->emsRoute(
                "Employee List",
                "employees",
                "employees",
                "employee-list",
                "Manage employee profiles, branches, departments, designations and attendance identity.",
                "users",
                "Employee Master"
            ),

            "departments" => $this->emsRoute(
                "Departments",
                "employees",
                "departments",
                "departments",
                "Create and manage company departments with managers, headcount and active shift mapping.",
                "building-2",
                "Organization Setup"
            ),

            "designations" => $this->emsRoute(
                "Designations",
                "employees",
                "designations",
                "designations",
                "Manage job titles, department mapping, pay grade, level and reporting structure.",
                "badge-check",
                "Employee Roles"
            ),

            "employee-details" => $this->emsRoute(
                "Employee Details",
                "employees",
                "employees",
                "employee-details",
                "View complete employee profile, attendance, salary, documents and history.",
                "id-card",
                "Employee Profile"
            ),

            "daily-attendance" => $this->emsRoute(
                "Daily Attendance",
                "attendance",
                "attendance",
                "daily-attendance",
                "View and manage daily attendance records.",
                "calendar-check",
                "Today Register"
            ),

            "monthly-attendance" => $this->emsRoute(
                "Monthly Attendance",
                "attendance",
                "attendance",
                "monthly-attendance",
                "Review monthly attendance in payroll-ready format.",
                "calendar-days",
                "Payroll Ready"
            ),

            "manual-attendance" => $this->emsRoute(
                "Manual Attendance",
                "attendance",
                "attendance",
                "manual-attendance",
                "Mark and correct attendance manually.",
                "calendar-plus",
                "Attendance Entry"
            ),

            "attendance-corrections" => $this->emsRoute(
                "Attendance Corrections",
                "attendance",
                "attendance",
                "attendance-corrections",
                "Review and approve attendance corrections.",
                "file-pen-line",
                "Correction Workflow"
            ),

            "device-logs" => $this->emsRoute(
                "Device Logs and Health",
                "logs",
                "logs",
                "device-logs",
                "Monitor biometric device logs, sync status and health.",
                "router",
                "Audit Logs"
            ),

            "face-logs" => $this->emsRoute(
                "Face Logs",
                "logs",
                "logs",
                "face-logs",
                "Track face recognition logs and verification attempts.",
                "scan-face",
                "Face Recognition"
            ),

            "activity-logs" => $this->emsRoute(
                "Admin Activity Logs",
                "logs",
                "logs",
                "activity-logs",
                "Track admin user activity and audit events.",
                "scroll-text",
                "Audit Trail"
            ),

            "company-rules" => $this->emsRoute(
                "Company Rules",
                "organization",
                "organization",
                "company-rules",
                "Configure company-wide attendance and payroll rules.",
                "settings-2",
                "Organization Rules"
            ),

            "attendance-rules" => $this->emsRoute(
                "Attendance Rules",
                "organization",
                "organization",
                "attendance-rules",
                "Configure late marks, grace time, half day rules and attendance policy.",
                "clock-3",
                "Attendance Policy"
            ),

            "calendar-off-days" => $this->emsRoute(
                "Calendar and Off Days",
                "organization",
                "organization",
                "calendar-off-days",
                "Maintain holidays, weekly offs and special working days.",
                "calendar-heart",
                "Holiday Setup"
            ),

            "payroll-overview" => $this->emsRoute(
                "Payroll Overview",
                "payroll",
                "payroll",
                "payroll-overview",
                "View payroll overview and monthly readiness.",
                "wallet-cards",
                "Payroll"
            ),

            "process-payroll" => $this->emsRoute(
                "Process Payroll",
                "payroll",
                "payroll",
                "process-payroll",
                "Calculate and process payroll.",
                "calculator",
                "Payroll Engine"
            ),

            "salary-structure" => $this->emsRoute(
                "Salary Structure",
                "payroll",
                "payroll",
                "salary-structure",
                "Manage salary components and employee salary mapping.",
                "badge-indian-rupee",
                "Salary Setup"
            ),

            "payroll-records" => $this->emsRoute(
                "Payroll Records",
                "payroll",
                "payroll",
                "payroll-records",
                "View previous payroll runs and payslip records.",
                "history",
                "Payroll Records"
            ),

            "messages" => $this->emsRoute(
                "Messages",
                null,
                "messages",
                "messages",
                "View EMS alerts, reminders and admin messages.",
                "message-square-text",
                "Communication"
            ),

            "roles-permissions" => $this->emsRoute(
                "Roles and Permissions",
                "settings",
                "roles-permissions",
                "roles-permissions",
                "Manage owner, admin, HR, manager and employee access.",
                "shield-check",
                "Access Control"
            ),

            "settings" => $this->emsRoute(
                "Company Details",
                "settings",
                "settings",
                "settings",
                "Manage company details and EMS preferences.",
                "settings",
                "Settings"
            ),
        ];
    }

    private function emsRoute($title, $group, $module, $view, $description, $icon = "sparkles", $kicker = "Module Ready")
    {
        return [
            "title"       => $title,
            "group"       => $group,
            "module"      => $module,
            "view"        => $view,
            "description" => $description,
            "icon"        => $icon,
            "kicker"      => $kicker,
        ];
    }
}
