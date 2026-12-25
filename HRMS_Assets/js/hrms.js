/**
 * HRMS Admin Shell — Enterprise Edition  (Final Clean v2)
 * ─────────────────────────────────────────────────────────
 * Changes from v1:
 *  • HRMS_THEME — unified theme API exposed on window.
 *    Both the navbar toggle AND the settings page call the
 *    same applyTheme(). They stay in sync via the custom
 *    event  "hrms:theme-changed"  fired on document.
 *
 * Full feature list:
 *  • Hash-based SPA routing with stale-request guard
 *  • Sidebar accordion with ARIA support
 *  • Mobile sidebar + backdrop
 *  • Sound alert engine (Web Audio API)
 *  • Lucide icon refresh
 *  • Public API for partial scripts (window.HRMS_ADMIN)
 */

(function () {
  "use strict";

  // Common WebView lifecycle adapter. Page handlers are tied to their DOM root.
  // Native events also work when the WebView fails to update document.hidden.
  if (!window.EFactorWebViewLifecycle) {
    window.EFactorWebViewLifecycle = (function () {
      var entries = [], hidden = !!document.hidden, hiddenAt = hidden ? Date.now() : 0;
      var lastResume = -Infinity;
      function prune() {
        entries = entries.filter(function (entry) {
          if (!entry.root || entry.root.isConnected) return true;
          if (entry.dispose) { try { entry.dispose(); } catch (e) {} }
          return false;
        });
      }
      function notify(kind, detail) {
        prune();
        entries.slice().forEach(function (entry) {
          if (entry.root && !entry.root.isConnected) return;
          try {
            var result = entry[kind] && entry[kind](detail);
            if (result && typeof result.catch === 'function') result.catch(function (e) { console.warn('[HRMS lifecycle]', e); });
          } catch (e) { console.warn('[HRMS lifecycle]', e); }
        });
      }
      function hide() {
        if (hidden) return;
        hidden = true; hiddenAt = Date.now();
        notify('hide', {});
      }
      function resume(source) {
        var now = Date.now(), wasHidden = hidden;
        if (!wasHidden && now - lastResume < 1000) return;
        var elapsed = wasHidden && hiddenAt ? now - hiddenAt : 0;
        hidden = false; hiddenAt = 0; lastResume = now;
        notify('resume', { source: source, hiddenMs: elapsed });
      }
      window.addEventListener('efactor-webview-hidden', hide);
      window.addEventListener('efactor-webview-visible', function () { resume('native'); });
      document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') resume('document'); else hide();
      });
      document.addEventListener('hrms:page-loaded', prune);
      return {
        isHidden: function () { return hidden; },
        prune: prune,
        register: function (root, handlers) {
          prune();
          var entry = { root: root, resume: handlers.resume, hide: handlers.hide, dispose: handlers.dispose };
          entries.push(entry);
          return function () { entries = entries.filter(function (item) { return item !== entry; }); };
        }
      };
    })();
  }


  /* ══════════════════════════════════════════════════════════
     TEMPORARY LIVE DIAGNOSTICS  (window.HRMSDiag)
     ──────────────────────────────────────────────────────────
     Prints a structured, sanitized group to DevTools -> Console
     whenever an HRMS request fails or returns an inconsistent
     response, so the failing stage can be identified without
     server log access.

     Never prints SQL, SQLSTATE, credentials, absolute paths,
     stack traces, session identifiers or CSRF tokens: the server
     only ever sends a fixed-vocabulary `stage` and an opaque
     `error_id`, and redactText() scrubs anything that slips into
     a raw body.

     TO DISABLE: set ENABLED to false below (and/or set
     HRMS_DIAGNOSTICS=0 on the server).
     TO REMOVE:  delete this block. Every call site is written as
     `window.HRMSDiag && window.HRMSDiag.x(...)`, so removal is safe.
  ══════════════════════════════════════════════════════════ */

  var HRMSDiag = (function () {
    var ENABLED = true;

    /* Belt-and-braces scrub in case a raw server body reaches the console. */
    function redactText(value) {
      return String(value == null ? "" : value)
        .replace(/\b(SELECT|INSERT|UPDATE|DELETE|FROM|WHERE|JOIN)\b[\s\S]{0,400}/gi, "[sql redacted]")
        .replace(/SQLSTATE\[[^\]]*\][^\n]*/gi, "[sqlstate redacted]")
        .replace(/(?:[A-Za-z]:\\|\/(?:var|home|usr|etc|opt)\/)[^\s"'<>]+/g, "[path redacted]")
        .replace(/#\d+\s+\/[^\s]+\(\d+\)/g, "[trace redacted]")
        /* Matches compound identifiers too, e.g. csrf_token / X-Api-Key / session_id. */
        .replace(/[\w-]*(?:password|passwd|secret|token|csrf|apikey|api[_-]?key|session[_-]?id|phpsessid)[\w-]*\s*[:=]\s*\S+/gi, "[credential redacted]")
        .replace(/\b[a-f0-9]{32,}\b/gi, "[hash redacted]")
        .replace(/\s+/g, " ")
        .trim();
    }

    /**
     * Turn any failed response body into { message, stage, errorId }.
     * Handles JSON first, then HTML/text. Never returns raw markup.
     */
    function parseBody(body) {
      if (body == null || body === "") {
        return { message: "", stage: "", errorId: "" };
      }

      var raw = String(body);
      var message = "";
      var stage = "";
      var errorId = "";

      try {
        var parsed = JSON.parse(raw);
        if (parsed && typeof parsed === "object") {
          message = parsed.message || parsed.error || "";
          if (parsed.diagnostic && typeof parsed.diagnostic === "object") {
            stage = parsed.diagnostic.stage || "";
            errorId = parsed.diagnostic.error_id || "";
          }
        }
      } catch (e) {
        message = "";
      }

      if (!message) {
        message = raw
          .replace(/<script[\s\S]*?<\/script>/gi, " ")
          .replace(/<style[\s\S]*?<\/style>/gi, " ")
          .replace(/<[^>]+>/g, " ");
      }

      /* HTML error bodies carry the reference lines as plain text. */
      if (!errorId) {
        var idMatch = raw.match(/HRMS-[A-Z]{2,4}-\d{8}-\d{6}-[a-f0-9]{4}/);
        if (idMatch) errorId = idMatch[0];
      }
      if (!stage) {
        var stageMatch = raw.match(/Stage:\s*([a-z0-9:_-]+)/i);
        if (stageMatch) stage = stageMatch[1];
      }

      return { message: redactText(message), stage: stage, errorId: errorId };
    }

    function emit(level, label, fields) {
      if (!ENABLED || typeof console === "undefined") return;
      var group = console.groupCollapsed ? "groupCollapsed" : "log";
      var head = label + (fields.Stage ? "  stage=" + fields.Stage : "") +
        (fields.HTTP != null ? "  HTTP " + fields.HTTP : "");

      try {
        console[group](head);
        Object.keys(fields).forEach(function (key) {
          var value = fields[key];
          if (value === undefined || value === null || value === "") return;
          console[level === "error" ? "error" : level === "warn" ? "warn" : "log"](key + ": " + value);
        });
        if (console.groupEnd) console.groupEnd();
      } catch (e) {
        /* console unavailable; diagnostics must never break the page */
      }
    }

    return {
      enabled: function () { return ENABLED; },
      parseBody: parseBody,
      redact: redactText,

      /** A request failed (non-2xx or network error). */
      requestFailure: function (label, info) {
        info = info || {};
        var parsed = parseBody(info.body);
        emit("error", label, {
          URL: info.url,
          Method: info.method || "GET",
          HTTP: info.status,
          "Content-Type": info.contentType,
          Stage: info.stage || parsed.stage,
          "Error ID": info.errorId || parsed.errorId,
          Message: info.message || parsed.message
        });
      },

      /** The response was 2xx but internally inconsistent. */
      inconsistent: function (label, fields) {
        emit("warn", label, fields || {});
      },

      /** Plain informational snapshot. */
      info: function (label, fields) {
        emit("log", label, fields || {});
      }
    };
  })();

  window.HRMSDiag = HRMSDiag;

  /* ══════════════════════════════════════════════════════════
     ROUTE REGISTRY
  ══════════════════════════════════════════════════════════ */

  var ROUTES = {
    dashboard: { title: "Dashboard", group: null, partial: "dashboard" },
    "employee-list": { title: "Employee Directory", group: "employees", partial: "employee-list" },
    "employee-details": { title: "Employee Details", group: "employees", partial: "employee-details" },
    "department-details": { title: "Department Details", group: "employees", partial: "department-details", navKey: "departments" },
    "designation-details": { title: "Designation Details", group: "employees", partial: "designation-details", navKey: "designations" },
    "my-profile": { title: "My Profile", group: null, partial: "employee-details" },
    departments: { title: "Departments", group: "employees", partial: "departments" },
    designations: { title: "Designations", group: "employees", partial: "designations" },
    branches: { title: "Branches", group: "employees", partial: "branches" },
    "daily-attendance": { title: "Daily Attendance", group: "attendance", partial: "daily-attendance" },
    "monthly-attendance": { title: "Monthly Attendance", group: "attendance", partial: "monthly-attendance" },
    "manual-attendance": { title: "Manual Attendance", group: "attendance", partial: "manual-attendance" },
    "attendance-workbench": { title: "Attendance Workbench", group: "attendance", partial: "attendance-workbench" },
    "attendance-settings": { title: "Attendance Settings", group: "attendance", partial: "attendance-settings" },
    /* Legacy V2 hash kept as a bookmark alias; V1 settings UI is retired. */
    "attendance-settings-v2": { title: "Attendance Settings", group: "attendance", partial: "attendance-settings", navKey: "attendance-settings" },
    "attendance-corrections": { title: "Attendance Workbench", group: "attendance", partial: "attendance-workbench" },
    requests: { title: "Requests", group: null, partial: "requests" },
    "device-logs": { title: "Device Logs & Health", group: "logs", partial: "device-logs" },
    "sync-runs": { title: "Sync Runs", group: "logs", partial: "sync-runs" },
    "face-logs": { title: "Face Logs", group: "logs", partial: "face-logs" },
    "activity-logs": { title: "Admin Activity Logs", group: "logs", partial: "activity-logs" },
    "company-rules": { title: "Company Rules", group: "organization", partial: "company-rules" },
    "attendance-rules": { title: "Attendance Rules", group: "organization", partial: "attendance-rules" },
    "calendar-off-days": { title: "Calendar & Off Days", group: "organization", partial: "calendar-off-days" },
    payroll: { title: "Payroll", group: null, partial: "payroll" },
    "payroll-overview": { title: "Payroll Overview", group: "payroll", partial: "payroll-overview" },
    "process-payroll": { title: "Process Payroll", group: "payroll", partial: "process-payroll" },
    "process-payroll-v2": { title: "Process Payroll V2", group: "payroll", partial: "process-payroll-v2", navKey: "process-payroll" },
    "salary-structure": { title: "Salary Structure", group: "payroll", partial: "salary-structure" },
    "payroll-records": { title: "Payroll Records", group: "payroll", partial: "payroll-records" },
    "payroll-review": { title: "Process Payroll", group: "payroll", partial: "process-payroll", navKey: "process-payroll" },
    "attendance-reports": { title: "Attendance Reports", group: "reports", partial: "attendance-reports" },
    "employee-reports": { title: "Employee Reports", group: "reports", partial: "employee-reports" },
    "payroll-reports": { title: "Payroll Reports", group: "reports", partial: "payroll-reports" },
    "late-leave-reports": { title: "Late / Leave Reports", group: "reports", partial: "late-leave-reports" },
    messages: { title: "Messages", group: null, partial: "messages" },
    settings: { title: "Settings", group: null, partial: "settings" },
    performance: { title: "Performance", group: "performance", partial: "performance" },
    "performance-overview": { title: "Performance Overview", group: "performance", partial: "performance-overview" },
    "performance-objectives": { title: "KRAs & KPIs", group: "performance", partial: "performance-objectives" },
    "performance-team": { title: "Team Performance", group: "performance", partial: "performance-team" },
    "performance-quarterly": { title: "PMS Review History", group: "performance", partial: "performance-appraisals" },
    "performance-appraisals": { title: "Appraisals", group: "performance", partial: "performance-appraisals" },
    "performance-reviews": { title: "Appraisals", group: "performance", partial: "performance-reviews" },
    "performance-outcomes": { title: "Performance Workbench", group: "performance", partial: "performance-workbench" },
    "performance-workbench": { title: "Performance Workbench", group: "performance", partial: "performance-workbench" },
    "performance-settings": { title: "PMS Settings", group: "performance", partial: "performance-settings" },
    "performance-settings-appraisal": { title: "PMS Settings", group: "performance", partial: "performance-settings" },
    "performance-settings-kra-kpi": { title: "PMS Settings", group: "performance", partial: "performance-settings" },
    "performance-settings-recommendations": { title: "PMS Settings", group: "performance", partial: "performance-settings" },
    "performance-settings-general": { title: "PMS Settings", group: "performance", partial: "performance-settings" },
    "performance-employee": { title: "Employee Performance", group: "performance", partial: "performance-employee" },
    "roles-permissions": { title: "Roles & Permissions", group: null, partial: "roles-permissions" },
    /* Employee self-service careers and referrals */
    "employee-careers": { title: "Careers", group: null, partial: "employee-careers" },
    "my-interviews": { title: "My Interviews", group: null, partial: "my-interviews" },

    /* Recruitment V2 — from-scratch canonical workspaces */
    /* Paused V2 bookmarks always resolve to the governed V1 workspaces. */
    "recruitment-v2-overview": { title: "Recruitment V2", group: "recruitment", partial: "recruitment-v2-overview" },
    "recruitment-v2-hiring": { title: "Hiring Board V2", group: "recruitment", partial: "recruitment-v2-hiring" },
    "recruitment-v2-candidates": { title: "Candidates V2", group: "recruitment", partial: "recruitment-v2-candidates" },
    "recruitment-v2-employee-careers": { title: "Internal Careers V2", group: null, partial: "recruitment-v2-employee-careers" },

    /* Recruitment — canonical top-level workspaces */
    "recruitment-dashboard": { title: "Recruitment Overview", group: "recruitment", partial: "recruitment-dashboard" },
    "recruitment-hiring-jobs": { title: "Hiring", group: "recruitment", partial: "recruitment-hiring-jobs" },
    "recruitment-candidate-pipeline": { title: "Candidates", group: "recruitment", partial: "recruitment-candidate-pipeline" },
    "recruitment-selection-offers": { title: "Candidates", group: "recruitment", partial: "recruitment-selection-offers" },
    "recruitment-setup": { title: "Recruitment Settings", group: "recruitment", partial: "recruitment-setup" },
    "recruitment-onboarding": { title: "Onboarding", group: "recruitment", partial: "recruitment-onboarding" },
    "recruitment-onboarding-workspace": { title: "Candidate Onboarding", group: "recruitment", partial: "recruitment-onboarding-workspace", navKey: "recruitment-onboarding" },
    "recruitment-job-details": { title: "Job Details", group: "recruitment", partial: "recruitment-job-details", navKey: "recruitment-hiring-jobs" },
    "exit-management-v2": { title: "Exit Management", group: null, partial: "exit-management-v2" },
    "employee-relations-v2": { title: "Employee Relations", group: null, partial: "employee-relations-v2" },

    /* Employee Relations — simplified primary navigation; legacy routes remain compatible. */
    "hr-cases-overview": { title: "ER Overview", group: "hr-cases", partial: "hr-cases-overview" },
    "hr-cases-cases": { title: "ER Cases", group: "hr-cases", partial: "hr-cases-cases" },
    "hr-cases-my-actions": { title: "My ER Actions", group: "hr-cases", partial: "hr-cases-my-actions" },
    "hr-cases-investigations": { title: "ER Cases", group: "hr-cases", partial: "hr-cases-investigations" },
    "hr-cases-decisions": { title: "ER Cases", group: "hr-cases", partial: "hr-cases-decisions" },
    "hr-cases-administration": { title: "ER Settings", group: "hr-cases", partial: "hr-cases-administration" },

    /* Backward-compatible legacy recruitment hashes */
    "recruitment-jobs": { title: "Hiring & Jobs", group: "recruitment", partial: "recruitment-jobs" },
    "recruitment-candidates": { title: "Candidate Pipeline", group: "recruitment", partial: "recruitment-candidates" },
    /* Appraisals — five consolidated workspaces */
    "appraisal-dashboard": { title: "Appraisal Dashboard", group: "appraisals", partial: "appraisal-dashboard" },
    "my-appraisal": { title: "My Appraisal", group: "appraisals", partial: "my-appraisal" },
    "team-appraisals": { title: "Team Appraisals", group: "appraisals", partial: "team-appraisals" },
    "appraisal-setup": { title: "Appraisal Setup", group: "appraisals", partial: "appraisal-setup" },
    "review-finalize": { title: "Review & Finalize", group: "appraisals", partial: "review-finalize" },

    /* Legacy appraisal hashes — kept for bookmarks; server maps into workspaces */
    "appraisal-overview": { title: "Appraisal Dashboard", group: "appraisals", partial: "appraisal-overview" },
    "appraisal-self-review": { title: "My Appraisal", group: "appraisals", partial: "appraisal-self-review" },
    "appraisal-team-reviews": { title: "Team Appraisals", group: "appraisals", partial: "appraisal-team-reviews" },
    "appraisal-approval-desk": { title: "Review & Finalize", group: "appraisals", partial: "appraisal-approval-desk" },
    "appraisal-cycles": { title: "Appraisal Setup", group: "appraisals", partial: "appraisal-cycles" },
    "appraisal-form-templates": { title: "Appraisal Setup", group: "appraisals", partial: "appraisal-form-templates" },
    "appraisal-calibration": { title: "Review & Finalize", group: "appraisals", partial: "appraisal-calibration" },
    "appraisal-final-results": { title: "My Result", group: "appraisals", partial: "appraisal-final-results" },
    "appraisal-history": { title: "My Appraisal", group: "appraisals", partial: "appraisal-history" },
    "appraisal-reports": { title: "Appraisal Dashboard", group: "appraisals", partial: "appraisal-reports" },
    "appraisal-settings": { title: "Appraisal Setup", group: "appraisals", partial: "appraisal-settings" },

    /* Legacy hidden routes kept temporarily for direct-link safety */
    "appraisals": { title: "Legacy Appraisals Leaderboard", group: "appraisals", partial: "appraisals" },
    "work-hive": { title: "WorkHive", group: "workhive", partial: "work-hive" },
    "field-operations": { title: "Field Operations", group: "field-operations", partial: "field-operations-overview" },
    "field-operations-overview": { title: "Field Operations Overview", group: "field-operations", partial: "field-operations-overview" },
    "field-operations-field-work": { title: "Field Work", group: "field-operations", partial: "field-operations-field-work" },
    "field-operations-work": { title: "Field Work", group: "field-operations", partial: "field-operations-work", navKey: "field-operations-field-work" },
    "field-operations-new-assignment": { title: "New Assignment", group: "field-operations", partial: "field-operations-new-assignment", navKey: "field-operations-field-work" },
    /* Legacy bookmarks resolve to Overview; session inspection lives in Assignment > Location. */
    "field-operations-live-tracking": { title: "Field Operations Overview", group: "field-operations", partial: "field-operations-overview", navKey: "field-operations-overview" },
    "field-operations-travel-claims": { title: "Travel & Claims", group: "field-operations", partial: "field-operations-travel-claims" },
    "field-operations-settings": { title: "Field Operations Settings", group: "field-operations", partial: "field-operations-settings" },
    "field-operations-my-work": { title: "My Field Work", group: "field-operations", partial: "field-operations-my-work" },
    "field-operations-my-claims": { title: "My Travel & Claims", group: "field-operations", partial: "field-operations-my-claims" },
    "performance-rules": { title: "Performance Rules", group: "workhive", partial: "performance-rules" }
  };

  /* ══════════════════════════════════════════════════════════
     STATE
  ══════════════════════════════════════════════════════════ */

  var currentRouteRequestId = 0;
  var pageInitCallbacks = Object.create(null);

  /* ══════════════════════════════════════════════════════════
     BOOT
  ══════════════════════════════════════════════════════════ */

  document.addEventListener("DOMContentLoaded", boot);

  function boot() {
    initTheme();        // sets up HRMS_THEME + navbar button
    initNavDate();
    initGroups();
    initMobileSidebar();

    // added this for user profile popup //start
    initUserProfilePopup();
    // end
    initNavbarPremiumControls();

    exposePublicApi();
    initSidebarProfileNav();
    initPublicCareersShortcut();
    initAppraisalWorkspaceTabs();
    initRecruitmentWorkspaceTabs();
    initRouting();
    refreshIcons();
  }

  function initAppraisalWorkspaceTabs() {
    document.addEventListener("click", function (event) {
      var btn = event.target.closest("[data-ws-switch-tab]");
      if (!btn) return;
      var tab = String(btn.getAttribute("data-ws-switch-tab") || "").trim();
      if (!tab) return;
      event.preventDefault();
      var routeKey = getRouteKey();
      var workspaces = {
        "appraisal-dashboard": true,
        "my-appraisal": true,
        "team-appraisals": true,
        "appraisal-setup": true,
        "review-finalize": true
      };
      if (!workspaces[routeKey]) {
        var host = btn.closest("[data-ad-route], [data-ma-route], [data-ta-route], [data-asu-route], [data-rf-route]");
        if (host) {
          routeKey = host.getAttribute("data-ad-route")
            || host.getAttribute("data-ma-route")
            || host.getAttribute("data-ta-route")
            || host.getAttribute("data-asu-route")
            || host.getAttribute("data-rf-route")
            || routeKey;
        }
      }
      try {
        sessionStorage.setItem("hrms_appraisal_pending_tab", tab);
        sessionStorage.setItem("hrms_appraisal_ws_tab_" + routeKey, tab);
      } catch (e) {}
      if (window.location.hash !== "#" + routeKey) {
        window.location.hash = "#" + routeKey;
      } else {
        renderCurrentRoute();
      }
    });
  }
  function initRecruitmentWorkspaceTabs() {
    document.addEventListener("click", function (event) {
      var btn = event.target.closest("[data-rhj-switch-tab], [data-rec-switch-tab]");
      if (!btn) return;
      var tab = String(btn.getAttribute("data-rhj-switch-tab") || btn.getAttribute("data-rec-switch-tab") || "").trim();
      if (!tab) return;
      event.preventDefault();
      var routeKey = String(btn.getAttribute("data-rec-workspace") || "recruitment-hiring-jobs").trim();
      if (!routeKey) routeKey = "recruitment-hiring-jobs";
      try {
        sessionStorage.setItem("hrms_recruitment_pending_tab", tab);
        sessionStorage.setItem("hrms_recruitment_ws_tab_" + routeKey, tab);
      } catch (e) {}
      if (window.location.hash !== "#" + routeKey) {
        window.location.hash = "#" + routeKey;
      } else {
        renderCurrentRoute();
      }
    });
  }

  /* ══════════════════════════════════════════════════════════
     ACCOUNT MENU + EMPLOYEE QUICK CARD
  ══════════════════════════════════════════════════════════ */

  function initUserProfilePopup() {
    initHrmsAccountMenu();
    initHrmsEmployeeQuickCard();
  }

  function initHrmsAccountMenu() {
    document.addEventListener("click", function (event) {
      var trigger = event.target.closest("[data-hrms-account-trigger]");

      if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        toggleHrmsAccountMenu(trigger);
        return;
      }

      var menu = document.querySelector("[data-hrms-account-menu]");
      if (menu && !menu.hidden && !event.target.closest("[data-hrms-account-menu]")) {
        closeHrmsAccountMenu();
      }
    });

    document.addEventListener("click", function (event) {
      var routeBtn = event.target.closest("[data-hrms-account-route]");
      if (!routeBtn) return;

      event.preventDefault();
      navigateHrmsShell(routeBtn.getAttribute("data-hrms-account-route"), buildRouteParamsFromButton(routeBtn));
      closeHrmsAccountMenu();
    });

    window.addEventListener("resize", closeHrmsAccountMenu);
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        closeHrmsAccountMenu();
        closeHrmsEmployeeQuickCard();
      }
    });
  }

  function toggleHrmsAccountMenu(trigger) {
    var menu = document.querySelector("[data-hrms-account-menu]");
    if (!menu) return;

    if (!menu.hidden && menu.getAttribute("data-anchor") === "topbar") {
      closeHrmsAccountMenu();
      return;
    }

    renderHrmsAccountMenu(menu);
    menu.hidden = false;
    menu.classList.add("is-open");
    menu.setAttribute("aria-hidden", "false");
    menu.setAttribute("data-anchor", "topbar");
    trigger.setAttribute("aria-expanded", "true");
    positionPopover(menu, trigger, 340, "right");
    refreshIcons();
  }

  function closeHrmsAccountMenu() {
    var menu = document.querySelector("[data-hrms-account-menu]");
    var trigger = document.querySelector("[data-hrms-account-trigger]");
    if (menu) {
      menu.hidden = true;
      menu.classList.remove("is-open");
      menu.setAttribute("aria-hidden", "true");
      menu.removeAttribute("data-anchor");
    }
    if (trigger) trigger.setAttribute("aria-expanded", "false");
  }

  function renderHrmsAccountMenu(menu) {
    var ctx = getHrmsContext();
    var name = ctx.appuser || "User";
    var role = ctx.roleName || ctx.roleKey || "Account";
    var photo = ctx.appuserPhoto || "";
    var initials = getUserInitials(name);
    var avatar = photo ? '<img src="' + escapeHtml(photo) + '" alt="' + escapeHtml(name) + '">' : escapeHtml(initials);
    var config = (window.HRMS_ADMIN && window.HRMS_ADMIN.accountMenu) || {};
    var account = Array.isArray(config.account) ? config.account : [];
    var shortcuts = Array.isArray(config.shortcuts) ? config.shortcuts : [];
    var exitUrl = String(config.exit_url || config.exitUrl || "").trim();
    if (!account.length) {
      account = [{ route: "my-profile", icon: "user-round", label: "My Profile", hint: "Your employee record" }];
    }

    var html = '';
    html += '<section class="hm-account-panel" role="menu" aria-label="Account shortcuts">';
    html += '<div class="hm-account-head">';
    html += '<div class="hm-account-avatar">' + avatar + '</div>';
    html += '<div class="hm-account-id"><strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(labelize(role)) + '</span></div>';
    html += '</div>';
    html += renderAccountSection("Account", account);
    html += renderAccountSection("Shortcuts", shortcuts);
    if (exitUrl) {
      html += '<div class="hm-account-exit">';
      html += '<a class="hm-menu-item hm-menu-exit" href="' + escapeHtml(exitUrl) + '" role="menuitem">';
      html += '<span class="hm-menu-icon"><i data-lucide="layout-grid"></i></span>';
      html += '<span class="hm-menu-copy"><strong>Exit</strong><span>Back to apps</span></span>';
      html += '</a></div>';
    }
    html += '</section>';
    menu.innerHTML = html;
  }

  function renderAccountSection(title, items) {
    if (!items || !items.length) return "";
    var html = '<div class="hm-account-section"><h4>' + escapeHtml(title) + '</h4>';
    items.forEach(function (item) {
      if (!item || !item.route) return;
      html += accountButton(item.route, item.icon || "arrow-right", item.label || "Open", item.hint || "", { employee_id: null, message_to: null });
    });
    html += "</div>";
    return html;
  }

  function accountButton(route, icon, label, hint, params) {
    var attrs = '';
    params = params || {};
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      attrs += ' data-param-' + escapeHtml(key.replace(/_/g, '-')) + '="' + escapeHtml(value === null ? '__remove__' : value) + '"';
    });

    var hintHtml = hint ? '<span>' + escapeHtml(hint) + '</span>' : '';
    return '<button type="button" class="hm-menu-item" data-hrms-account-route="' + escapeHtml(route) + '"' + attrs + '>' +
      '<span class="hm-menu-icon"><i data-lucide="' + escapeHtml(icon) + '"></i></span>' +
      '<span class="hm-menu-copy"><strong>' + escapeHtml(label) + '</strong>' + hintHtml + '</span></button>';
  }

  function initHrmsEmployeeQuickCard() {
    var openTimer = null;
    var closeTimer = null;

    function clearQuickTimers() {
      window.clearTimeout(openTimer);
      window.clearTimeout(closeTimer);
      openTimer = null;
      closeTimer = null;
    }

    function scheduleOpen(trigger) {
      window.clearTimeout(closeTimer);
      window.clearTimeout(openTimer);
      openTimer = window.setTimeout(function () {
        openHrmsEmployeeQuickCard(trigger);
      }, 220);
    }

    function scheduleClose() {
      window.clearTimeout(openTimer);
      window.clearTimeout(closeTimer);
      closeTimer = window.setTimeout(closeHrmsEmployeeQuickCard, 180);
    }

    document.addEventListener("click", function (event) {
      var trigger = event.target.closest("[data-hrms-employee-card]");

      if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        clearQuickTimers();
        openHrmsEmployeeQuickCard(trigger);
        return;
      }

      var routeBtn = event.target.closest("[data-hrms-quick-route]");
      if (routeBtn) {
        event.preventDefault();
        navigateHrmsShell(routeBtn.getAttribute("data-hrms-quick-route"), buildRouteParamsFromButton(routeBtn));
        closeHrmsEmployeeQuickCard();
        return;
      }

      var pop = document.querySelector("[data-hrms-employee-popover]");
      if (pop && !pop.hidden && !event.target.closest("[data-hrms-employee-popover]")) {
        closeHrmsEmployeeQuickCard();
      }
    });

    document.addEventListener("pointerover", function (event) {
      if (event.pointerType === "touch") return;
      var trigger = event.target.closest("[data-hrms-employee-card]");
      if (!trigger) return;
      var related = event.relatedTarget;
      if (related && trigger.contains(related)) return;
      scheduleOpen(trigger);
    });

    document.addEventListener("pointerout", function (event) {
      if (event.pointerType === "touch") return;
      var trigger = event.target.closest("[data-hrms-employee-card]");
      if (!trigger) return;
      var related = event.relatedTarget;
      var pop = document.querySelector("[data-hrms-employee-popover]");
      if ((related && trigger.contains(related)) || (pop && related && pop.contains(related))) return;
      scheduleClose();
    });

    document.addEventListener("focusin", function (event) {
      var trigger = event.target.closest("[data-hrms-employee-card]");
      if (trigger) scheduleOpen(trigger);
    });

    document.addEventListener("focusout", function (event) {
      var trigger = event.target.closest("[data-hrms-employee-card]");
      if (!trigger) return;
      var pop = document.querySelector("[data-hrms-employee-popover]");
      if (pop && event.relatedTarget && pop.contains(event.relatedTarget)) return;
      scheduleClose();
    });

    var popover = document.querySelector("[data-hrms-employee-popover]");
    if (popover) {
      popover.addEventListener("pointerenter", function () {
        window.clearTimeout(closeTimer);
      });
      popover.addEventListener("pointerleave", scheduleClose);
      popover.addEventListener("focusin", function () {
        window.clearTimeout(closeTimer);
      });
      popover.addEventListener("focusout", function (event) {
        if (!popover.contains(event.relatedTarget)) scheduleClose();
      });
    }

    window.addEventListener("resize", function () {
      clearQuickTimers();
      closeHrmsEmployeeQuickCard();
    });
  }

  function openHrmsEmployeeQuickCard(trigger) {
    var pop = document.querySelector("[data-hrms-employee-popover]");
    if (!pop) return;

    var userId = trigger.getAttribute("data-hrms-profile-user-id") || trigger.getAttribute("data-employee-id") || trigger.getAttribute("data-user-id") || "";
    var userName = trigger.getAttribute("data-hrms-profile-user-name") || trigger.getAttribute("data-user-name") || trigger.textContent || "";

    pop.hidden = false;
    pop.classList.add("is-open");
    pop.setAttribute("aria-hidden", "false");
    setQuickCardState("Loading profile...", false);
    positionPopover(pop, trigger, 380, "left");

    fetchUserProfile(userId, userName)
      .then(function (payload) {
        renderEmployeeQuickCard(payload, userId, userName);
        positionPopover(pop, trigger, 380, "left");
        refreshIcons();
      })
      .catch(function (error) {
        setQuickCardState(error && error.message ? error.message : "Unable to load profile.", true);
      });
  }

  function closeHrmsEmployeeQuickCard() {
    var pop = document.querySelector("[data-hrms-employee-popover]");
    if (!pop) return;
    pop.hidden = true;
    pop.classList.remove("is-open");
    pop.setAttribute("aria-hidden", "true");
  }

  function setQuickCardState(message, isError) {
    var pop = document.querySelector("[data-hrms-employee-popover]");
    if (!pop) return;
    var state = pop.querySelector("[data-hrms-employee-card-state]");
    var body = pop.querySelector("[data-hrms-employee-card-body]");
    if (state) {
      state.hidden = false;
      state.setAttribute("data-state", isError ? "error" : "loading");
      state.textContent = message || "Loading...";
    }
    if (body) body.innerHTML = "";
  }

  function renderEmployeeQuickCard(payload, fallbackId, fallbackName) {
    var pop = document.querySelector("[data-hrms-employee-popover]");
    if (!pop) return;

    payload = payload || {};
    var profile = payload.profile || payload || {};
    var visibility = payload.visibility || {};
    var ctx = getHrmsContext();
    var id = parseInt(profile.id || fallbackId || 0, 10) || 0;
    var name = profile.display_name || profile.name || fallbackName || "Employee";
    var photo = profile.profile_photo_url || profile.profile_photo_path || "";
    var isSelf = visibility.self_profile === true || (ctx.hrmsUserId && parseInt(ctx.hrmsUserId, 10) === id);
    var canManage = visibility.manage_employee === true || isAdminOrHrContext();
    var canManagerView = visibility.attendance === true || isManagerContext() || canManage;
    var canMessage = visibility.message === true;
    var avatar = photo ? '<img src="' + escapeHtml(photo) + '" alt="' + escapeHtml(name) + '">' : escapeHtml(profile.initials || getUserInitials(name));

    var state = pop.querySelector("[data-hrms-employee-card-state]");
    var body = pop.querySelector("[data-hrms-employee-card-body]");
    if (state) state.hidden = true;
    if (!body) return;

    var sub = [profile.employee_code || '', profile.department_name || '', profile.designation_name || ''].filter(Boolean).join(' · ');

    var html = '';
    html += '<section class="hm-quick-card">';
    html += '<div class="hm-quick-head">';
    html += '<div class="hm-quick-avatar">' + avatar + '</div>';
    html += '<div class="hm-quick-id"><strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(sub || 'Employee profile') + '</span>';
    html += '<div class="hm-quick-meta">';
    if (profile.status) html += '<span class="hm-chip is-green">' + escapeHtml(labelize(profile.status)) + '</span>';
    if (profile.employment_type) html += '<span class="hm-chip is-blue">' + escapeHtml(labelize(profile.employment_type)) + '</span>';
    if (profile.branch_name) html += '<span class="hm-chip is-purple">' + escapeHtml(profile.branch_name) + '</span>';
    if (profile.can_login !== undefined) html += '<span class="hm-chip is-orange">' + (parseInt(profile.can_login, 10) ? 'Login enabled' : 'No login') + '</span>';
    html += '</div></div></div>';

    html += '<div class="hm-quick-grid">';
    html += quickButton(isSelf ? 'my-profile' : 'employee-details', 'id-card', isSelf ? 'My Profile' : 'View Details', { employee_id: isSelf ? null : id, message_to: null });
    if (!isSelf && canMessage) html += quickButton('messages', 'message-circle', 'Start Message', { message_to: id, employee_id: null });
    if (visibility.attendance === true || isSelf) {
      html += quickButton('daily-attendance', 'calendar-check', 'Daily Attendance', { employee_id: id, message_to: null });
      html += quickButton('monthly-attendance', 'calendar-days', 'Monthly Attendance', { employee_id: id, message_to: null });
    }
    if (canManagerView) html += quickButton('requests', 'send', 'Requests', { employee_id: id, message_to: null });
    if (canManagerView) html += quickButton(isSelf ? 'my-appraisal' : 'team-appraisals', 'award', isSelf ? 'My Appraisal' : 'Team Appraisals', { employee_id: isSelf ? null : id, message_to: null });
    if (canManage) html += quickButton('employee-details', 'wallet-cards', 'Salary Setup', { employee_id: id, message_to: null, open_tab: 'salary' });
    if (canManage) html += quickButton('roles-permissions', 'shield-check', 'Roles & Access', { employee_id: id, message_to: null });
    html += '</div>';

    if (isSelf) {
      html += '<div class="hm-quick-note">This is your profile. Employee dashboard shortcuts will be shown from the employee dashboard, not this quick card.</div>';
    }

    html += '</section>';
    body.innerHTML = html;
  }

  function quickButton(route, icon, label, params) {
    var attrs = '';
    params = params || {};
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      attrs += ' data-param-' + escapeHtml(key.replace(/_/g, '-')) + '="' + escapeHtml(value === null ? '__remove__' : value) + '"';
    });

    return '<button type="button" class="hm-quick-action" data-hrms-quick-route="' + escapeHtml(route) + '"' + attrs + '>' +
      '<i data-lucide="' + escapeHtml(icon) + '"></i><span>' + escapeHtml(label) + '</span></button>';
  }

  function fetchUserProfile(userId, userName) {
    var endpoint = getUserProfileEndpoint();
    var id = parseInt(userId, 10) || 0;
    var url = endpoint;

    if (id > 0) {
      url += "/" + encodeURIComponent(String(id));
    } else {
      url += "?name=" + encodeURIComponent(String(userName || "").trim());
    }

    return fetch(url, {
      method: "GET",
      credentials: "same-origin",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json"
      }
    })
      .then(function (response) {
        return response.text().then(function (text) {
          var data = null;
          try { data = text ? JSON.parse(text) : null; } catch (e) { data = null; }
          if (!response.ok || !data || data.success === false) {
            throw new Error((data && data.message) || ("Profile request failed with status " + response.status));
          }
          if (data.data) return data.data;
          return { profile: data.profile || {} };
        });
      });
  }

  function getUserProfileEndpoint() {
    var configured = window.HRMS_ADMIN && window.HRMS_ADMIN.endpoints && window.HRMS_ADMIN.endpoints.userProfile;
    if (configured) return String(configured).replace(/\/+$/, "");

    var base = String((window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl) || (document.body && document.body.dataset.baseUrl) || "/").replace(/\/+$/, "");
    if (base.indexOf("/index.php") !== -1) return base + "/hrms/admin/users/profile";
    if (window.location.pathname.indexOf("/index.php/") !== -1) return window.location.pathname.split("/index.php/")[0] + "/index.php/hrms/admin/users/profile";
    return base + "/hrms/admin/users/profile";
  }

  function buildRouteParamsFromButton(btn) {
    var params = {};
    Array.prototype.forEach.call(btn.attributes || [], function (attr) {
      if (attr.name.indexOf("data-param-") !== 0) return;
      var key = attr.name.replace("data-param-", "").replace(/-/g, "_");
      params[key] = attr.value === "__remove__" ? null : attr.value;
    });
    return params;
  }

  function navigateHrmsShell(routeKey, params) {
    if (!routeKey) return;

    params = params || {};
    var url = new URL(window.location.href);

    Object.keys(params).forEach(function (key) {
      var value = params[key];
      if (value === null || value === "" || value === "__remove__") {
        url.searchParams.delete(key);
      } else {
        url.searchParams.set(key, value);
      }
    });

    url.hash = routeKey;
    var next = url.toString();

    if (next !== window.location.href) {
      window.history.pushState({}, "", next);
    }

    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
      window.HRMS_ADMIN.renderCurrentRoute();
    } else {
      window.dispatchEvent(new HashChangeEvent("hashchange"));
    }
  }

  function positionPopover(popover, anchor, preferredWidth, align) {
    if (!popover || !anchor) return;

    var rect = anchor.getBoundingClientRect();
    var gap = 10;
    var width = Math.min(preferredWidth || 360, window.innerWidth - 24);
    var left = align === "right" ? rect.right - width : rect.left;
    var top = rect.bottom + gap;

    left = Math.max(12, Math.min(left, window.innerWidth - width - 12));

    popover.style.width = width + "px";
    popover.style.left = left + "px";
    popover.style.top = top + "px";
    popover.style.right = "auto";
    popover.style.bottom = "auto";

    requestAnimationFrame(function () {
      var popRect = popover.getBoundingClientRect();
      if (popRect.bottom > window.innerHeight - 12) {
        var flippedTop = Math.max(12, rect.top - popRect.height - gap);
        popover.style.top = flippedTop + "px";
      }
    });
  }

  function getHrmsContext() {
    return (window.HRMS_ADMIN && window.HRMS_ADMIN.context) ? window.HRMS_ADMIN.context : {};
  }

  function isAdminOrHrContext() {
    var ctx = getHrmsContext();
    var text = String((ctx.roleKey || "") + " " + (ctx.roleName || "")).toLowerCase();
    return text.indexOf("admin") !== -1 || text.indexOf("owner") !== -1 || text.indexOf("hr") !== -1 || text.indexOf("payroll") !== -1;
  }

  function isManagerContext() {
    var ctx = getHrmsContext();
    var text = String((ctx.roleKey || "") + " " + (ctx.roleName || "")).toLowerCase();
    return text.indexOf("manager") !== -1 || text.indexOf("supervisor") !== -1 || text.indexOf("lead") !== -1;
  }

  function getUserInitials(name) {
    var parts = String(name || "U").trim().split(/\s+/).filter(Boolean);
    var first = (parts[0] || "U").charAt(0).toUpperCase();
    var last = parts.length > 1 ? parts[parts.length - 1].charAt(0).toUpperCase() : "";
    return first + (last && last !== first ? last : "");
  }

  function labelize(value) {
    return String(value == null ? "" : value)
      .replace(/_/g, " ")
      .replace(/\b\w/g, function (char) { return char.toUpperCase(); });
  }



  /* ══════════════════════════════════════════════════════════
     PREMIUM NAVBAR CONTROLS
     - Global employee search
     - Language dropdown
     - Notification popup
  ══════════════════════════════════════════════════════════ */

  var HRMS_LANG_STORAGE = "hrms_language_mode";
  var HRMS_LANGUAGES = [
    { code: "en", short: "EN", label: "English", local: "English" },
    { code: "hi", short: "HI", label: "Hindi", local: "हिन्दी" },
    { code: "te", short: "TE", label: "Telugu", local: "తెలుగు" },
    { code: "ta", short: "TA", label: "Tamil", local: "தமிழ்" },
    { code: "kn", short: "KN", label: "Kannada", local: "ಕನ್ನಡ" },
    { code: "ml", short: "ML", label: "Malayalam", local: "മലയാളം" }
  ];

  function initNavbarPremiumControls() {
    initHrmsGlobalSearch();
    initHrmsLanguageDropdown();
    initHrmsNotificationPopup();

    document.addEventListener("hrms:page-loaded", function () {
      applyHrmsLanguage(getSavedHrmsLanguage(), false);
      refreshNotificationBadge(false);
    });

    setInterval(function () {
      if (window.EFactorWebViewLifecycle.isHidden()) return;
      refreshNotificationBadge(false);
    }, 60000);
    window.EFactorWebViewLifecycle.register(null, { resume: function (detail) {
      var menu = document.querySelector('[data-hrms-notification-menu]');
      if (menu && !menu.hidden && menu.classList.contains('is-open')) loadNotificationMenu(menu);
      else refreshNotificationBadge(false);
      var now = new Date(), clock = document.getElementById('hrmsNowTime'), date = document.getElementById('hrmsNowDate');
      if (clock) clock.textContent = now.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
      if (date) date.textContent = now.toLocaleDateString([], { month: 'short', day: 'numeric', year: 'numeric' });
      if (window.HRMS_SHELL_REALTIME_STARTED && window.EfactorMessagingRealtime && window.EfactorMessagingRealtime.resume) {
        window.EfactorMessagingRealtime.resume(detail.hiddenMs);
      }
      return refreshVisibleDashboard();
    }});
  }

  function initHrmsLanguageDropdown() {
    applyHrmsLanguage(getSavedHrmsLanguage(), false);

    document.addEventListener("click", function (event) {
      var trigger = event.target.closest("[data-hrms-language-trigger]");
      if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        toggleLanguageMenu(trigger);
        return;
      }

      var option = event.target.closest("[data-hrms-language-option]");
      if (option) {
        event.preventDefault();
        applyHrmsLanguage(option.getAttribute("data-hrms-language-option") || "en", true);
        closeLanguageMenu();
        return;
      }

      var menu = document.querySelector("[data-hrms-language-menu]");
      if (menu && !menu.hidden && !event.target.closest("[data-hrms-language-menu]")) {
        closeLanguageMenu();
      }
    });
  }

  function getSavedHrmsLanguage() {
    try { return localStorage.getItem(HRMS_LANG_STORAGE) || "en"; } catch (e) { return "en"; }
  }

  function getLanguageByCode(code) {
    code = String(code || "en").toLowerCase();
    for (var i = 0; i < HRMS_LANGUAGES.length; i++) {
      if (HRMS_LANGUAGES[i].code === code) return HRMS_LANGUAGES[i];
    }
    return HRMS_LANGUAGES[0];
  }

  function toggleLanguageMenu(trigger) {
    var menu = document.querySelector("[data-hrms-language-menu]");
    if (!menu) return;
    if (!menu.hidden) { closeLanguageMenu(); return; }

    renderLanguageMenu(menu);
    menu.hidden = false;
    menu.classList.add("is-open");
    menu.setAttribute("aria-hidden", "false");
    trigger.setAttribute("aria-expanded", "true");
    positionPopover(menu, trigger, 320, "right");
    refreshIcons();
  }

  function closeLanguageMenu() {
    var menu = document.querySelector("[data-hrms-language-menu]");
    var trigger = document.querySelector("[data-hrms-language-trigger]");
    if (menu) {
      menu.hidden = true;
      menu.classList.remove("is-open");
      menu.setAttribute("aria-hidden", "true");
    }
    if (trigger) trigger.setAttribute("aria-expanded", "false");
  }

  function renderLanguageMenu(menu) {
    var current = getSavedHrmsLanguage();
    var html = '<section class="hrms-language-panel" role="menu" aria-label="Language options">';
    html += '<div class="hrms-language-title">Language</div>';
    HRMS_LANGUAGES.forEach(function (lang) {
      html += '<button type="button" class="hrms-language-option ' + (lang.code === current ? 'is-active' : '') + '" data-hrms-language-option="' + escapeHtml(lang.code) + '">';
      html += '<span class="hrms-language-code">' + escapeHtml(lang.short) + '</span>';
      html += '<span class="hrms-language-copy"><strong>' + escapeHtml(lang.label) + '</strong><span>' + escapeHtml(lang.local) + '</span></span>';
      html += '</button>';
    });
    html += '</section>';
    menu.innerHTML = html;
  }

  function applyHrmsLanguage(code, persist) {
    var lang = getLanguageByCode(code);
    if (persist) {
      try { localStorage.setItem(HRMS_LANG_STORAGE, lang.code); } catch (e) { }
    }
    document.documentElement.setAttribute("lang", lang.code);
    if (document.body) document.body.setAttribute("data-hrms-language", lang.code);

    var label = document.querySelector("[data-hrms-language-label]");
    var shortLabel = document.querySelector("[data-hrms-language-short]");
    if (label) label.textContent = lang.label;
    if (shortLabel) shortLabel.textContent = lang.short;

    document.dispatchEvent(new CustomEvent("hrms:language-changed", { detail: { code: lang.code, label: lang.label } }));
  }

  function initHrmsGlobalSearch() {
    var input = document.querySelector("[data-hrms-global-search-input]");
    var anchor = document.querySelector("[data-hrms-global-search]");
    if (!input || !anchor) return;

    var timer = null;
    input.addEventListener("input", function () {
      var q = String(input.value || "").trim();
      clearTimeout(timer);
      globalSearchSeq++; // drop any answer still in flight for an older query
      if (q.length < 2) { closeGlobalSearchResults(); return; }
      timer = setTimeout(function () { runGlobalEmployeeSearch(q, anchor); }, 220);
    });

    input.addEventListener("keydown", function (event) {
      var panel = document.querySelector("[data-hrms-global-search-results]");
      var results = panel && !panel.hidden ? panel.querySelectorAll("[data-hrms-search-employee]") : [];
      if (event.key === "Escape") { closeGlobalSearchResults(); return; }
      if (event.key === "ArrowDown" && results.length) { event.preventDefault(); results[0].focus(); return; }
      if (event.key === "Enter") {
        event.preventDefault();
        var q = String(input.value || "").trim();
        if (results.length) { results[0].click(); return; }
        if (q.length >= 2) { clearTimeout(timer); runGlobalEmployeeSearch(q, anchor); }
      }
    });

    document.addEventListener("keydown", function (event) {
      var current = document.activeElement;
      if (!current || !current.matches || !current.matches("[data-hrms-search-employee]")) return;
      var list = Array.prototype.slice.call(document.querySelectorAll("[data-hrms-global-search-results] [data-hrms-search-employee]"));
      var index = list.indexOf(current);
      if (event.key === "ArrowDown") { event.preventDefault(); if (list[index + 1]) list[index + 1].focus(); }
      else if (event.key === "ArrowUp") { event.preventDefault(); if (index > 0) list[index - 1].focus(); else input.focus(); }
      else if (event.key === "Escape") { closeGlobalSearchResults(); input.focus(); }
    });

    input.addEventListener("focus", function () {
      var q = String(input.value || "").trim();
      if (q.length >= 2) runGlobalEmployeeSearch(q, anchor);
    });

    document.addEventListener("click", function (event) {
      var result = event.target.closest("[data-hrms-search-employee]");
      if (result) {
        event.preventDefault();
        var employeeId = result.getAttribute("data-hrms-search-employee");
        input.value = "";
        closeGlobalSearchResults();
        navigateHrmsShell("employee-details", { employee_id: employeeId, message_to: null });
        return;
      }

      var panel = document.querySelector("[data-hrms-global-search-results]");
      if (panel && !panel.hidden && !event.target.closest("[data-hrms-global-search-results]") && !event.target.closest("[data-hrms-global-search]")) {
        closeGlobalSearchResults();
      }
    });
  }

  var globalSearchSeq = 0;
  function runGlobalEmployeeSearch(query, anchor) {
    var panel = document.querySelector("[data-hrms-global-search-results]");
    if (!panel) return;
    var seq = ++globalSearchSeq;
    panel.innerHTML = '<section class="hrms-search-panel"><div class="hrms-search-empty">Searching employees...</div></section>';
    openAnchoredPanel(panel, anchor, 460, "left");

    // Employee directory search (HRMS employee ids, branch-scoped). Not the chat contact list.
    var url = getEndpointUrl("employeeQuickSearch", "/hrms/admin/employees-quick-search");
    url = appendQuery(url, { q: query });

    fetch(url, { method: "GET", credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" } })
      .then(parseJsonResponse)
      .then(function (json) {
        if (seq !== globalSearchSeq) return;
        var data = json.data || json || {};
        renderGlobalSearchResults(panel, data.users || [], query);
        openAnchoredPanel(panel, anchor, 460, "left");
        refreshIcons();
      })
      .catch(function (error) {
        if (seq !== globalSearchSeq) return;
        var message = error && error.message && !/^Request failed/.test(error.message) ? error.message : "Unable to search employees.";
        panel.innerHTML = '<section class="hrms-search-panel"><div class="hrms-search-empty">' + escapeHtml(message) + '</div></section>';
        openAnchoredPanel(panel, anchor, 460, "left");
      });
  }

  function renderGlobalSearchResults(panel, users, query) {
    var html = '<section class="hrms-search-panel" role="listbox" aria-label="Employee search results">';
    html += '<div class="hrms-search-title">Search results</div>';
    html += '<div class="hrms-search-list">';
    if (!users || !users.length) {
      html += '<div class="hrms-search-empty">No employee found for “' + escapeHtml(query) + '”.</div>';
    } else {
      users.slice(0, 8).forEach(function (user) {
        var name = user.display_name || user.name || "Employee";
        var avatar = escapeHtml(user.initials || getUserInitials(name));
        var status = String(user.status || "").toLowerCase();
        var line1 = [user.employee_code || ('ID ' + (user.id || '')), user.work_email || user.mobile || ''].filter(Boolean).join(' · ');
        var line2 = [user.department_name || '', user.designation_name || '', (status && status !== 'active') ? (status.charAt(0).toUpperCase() + status.slice(1)) : ''].filter(Boolean).join(' · ');
        line1 = [line1, line2].filter(Boolean).join(' — ');
        html += '<button type="button" class="hrms-search-result" data-hrms-search-employee="' + escapeHtml(user.id || '') + '">';
        html += '<span class="hrms-search-avatar">' + avatar + '</span>';
        html += '<span class="hrms-search-copy"><strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(line1 || line2 || 'Employee') + '</span></span>';
        html += '</button>';
      });
    }
    html += '</div></section>';
    panel.innerHTML = html;
  }

  function closeGlobalSearchResults() {
    var panel = document.querySelector("[data-hrms-global-search-results]");
    if (!panel) return;
    panel.hidden = true;
    panel.classList.remove("is-open");
    panel.setAttribute("aria-hidden", "true");
  }

  function initHrmsNotificationPopup() {
    refreshNotificationBadge(false);

    document.addEventListener("click", function (event) {
      var trigger = event.target.closest("[data-hrms-notification-trigger]");
      if (trigger) {
        event.preventDefault();
        event.stopPropagation();
        toggleNotificationMenu(trigger);
        return;
      }

      var route = event.target.closest("[data-hrms-notification-route]");
      if (route) {
        event.preventDefault();
        var routeParams = buildRouteParamsFromButton(route);
        var policyNoticeId = parseInt(routeParams.company_document_notification_id || 0, 10) || 0;
        if (policyNoticeId > 0) {
          var readUrl = getEndpointUrl('companyDocumentNotificationRead', '/hrms/admin/employees/company-documents/notifications/' + policyNoticeId + '/read');
          fetch(appendAuthQuery(readUrl), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
          }).catch(function () {});
          delete routeParams.company_document_notification_id;
        }
        navigateHrmsShell(route.getAttribute("data-hrms-notification-route"), routeParams);
        closeNotificationMenu();
        return;
      }

      var menu = document.querySelector("[data-hrms-notification-menu]");
      if (menu && !menu.hidden && !event.target.closest("[data-hrms-notification-menu]")) {
        closeNotificationMenu();
      }
    });
  }

  function toggleNotificationMenu(trigger) {
    var menu = document.querySelector("[data-hrms-notification-menu]");
    if (!menu) return;
    if (!menu.hidden) { closeNotificationMenu(); return; }

    menu.innerHTML = '<section class="hrms-notification-panel"><div class="hrms-notification-title">Notifications</div><div class="hrms-notification-empty">Loading...</div></section>';
    openAnchoredPanel(menu, trigger, 390, "right");
    trigger.setAttribute("aria-expanded", "true");
    loadNotificationMenu(menu);
  }

  function closeNotificationMenu() {
    var menu = document.querySelector("[data-hrms-notification-menu]");
    var trigger = document.querySelector("[data-hrms-notification-trigger]");
    if (menu) {
      menu.hidden = true;
      menu.classList.remove("is-open");
      menu.setAttribute("aria-hidden", "true");
    }
    if (trigger) trigger.setAttribute("aria-expanded", "false");
  }

  var notificationBadgePending = null;
  function refreshNotificationBadge(showErrors) {
    if (notificationBadgePending) return notificationBadgePending;
    notificationBadgePending = Promise.allSettled([fetchMessagesNoticeData(), fetchAnnouncementNoticeData(), fetchRequestNoticeData(), fetchCompanyDocumentNoticeData()]).then(function (results) {
      setNotificationBadge(countNoticeItems(getFulfilledValue(results[0]), getFulfilledValue(results[1]), getFulfilledValue(results[2]), getFulfilledValue(results[3])));
    }).catch(function () { if (showErrors) setNotificationBadge(0); }).finally(function () { notificationBadgePending = null; });
    return notificationBadgePending;
  }

  function loadNotificationMenu(menu) {
    Promise.allSettled([fetchMessagesNoticeData(), fetchAnnouncementNoticeData(), fetchRequestNoticeData(), fetchCompanyDocumentNoticeData()]).then(function (results) {
      renderNotificationMenu(menu, results[0], results[1], results[2], results[3]);
      refreshIcons();
    });
  }

  function renderNotificationMenu(menu, messageResult, announcementResult, requestResult, policyResult) {
    var messages = getFulfilledValue(messageResult);
    var announcements = getFulfilledValue(announcementResult);
    var requests = getFulfilledValue(requestResult);
    var policies = getFulfilledValue(policyResult);
    var messageFailed = !messageResult || messageResult.status !== 'fulfilled';
    var announcementFailed = !announcementResult || announcementResult.status !== 'fulfilled';
    var requestFailed = !requestResult || requestResult.status !== 'fulfilled';
    var policyFailed = !policyResult || policyResult.status !== 'fulfilled';
    var announcementItems = unreadAnnouncements(announcements);
    var messageItems = unreadMessageThreads(messages);
    var requestItems = pendingInboxRows(requests);
    var policyItems = unreadCompanyDocumentNotices(policies);
    var total = countNoticeItems(messageFailed ? null : messages, announcementFailed ? null : announcements, requestFailed ? null : requests, policyFailed ? null : policies);
    var subtitle = 'Nothing new';
    if (messageFailed || announcementFailed || requestFailed || policyFailed) subtitle = 'Some lists could not be loaded';
    else if (total === 1) subtitle = '1 item waiting';
    else if (total > 1) subtitle = total + ' items waiting';

    setNotificationBadge(total);

    var html = '<section class="hrms-notification-panel" role="menu" aria-label="Notifications">';
    html += '<div class="hrms-notification-head"><div class="hrms-notification-title">Notifications<span>' + escapeHtml(subtitle) + '</span></div>';
    if (total > 0) html += '<span class="hrms-notification-total">' + escapeHtml(total > 99 ? '99+' : String(total)) + '</span>';
    html += '</div><div class="hrms-notification-sections">';
    html += renderNotificationSection('Company policies', renderCompanyDocumentNoticeItems(policyItems), policyItems.length, policyFailed);
    html += renderNotificationSection('Announcements', renderAnnouncementNoticeItems(announcementItems), announcementItems.length, announcementFailed);
    html += renderNotificationSection('Messages', renderMessageNoticeItems(messageItems), messageItems.length, messageFailed);
    html += renderNotificationSection('Request inbox', renderRequestNoticeItems(requestItems), requestItems.length, requestFailed);
    html += '</div><div class="hrms-notification-foot">';
    html += notificationLink('my-profile', 'Open My Profile');
    html += notificationLink('messages', 'Open messages');
    html += notificationLink('requests', 'Open requests');
    html += '</div></section>';
    menu.innerHTML = html;
  }

  function renderNotificationSection(title, itemsHtml, count, failed) {
    var countHtml = (!failed && count > 0) ? '<em>' + escapeHtml(String(count)) + '</em>' : '';
    var body = failed
      ? '<div class="hrms-notification-empty is-error">Could not load.</div>'
      : (itemsHtml || '<div class="hrms-notification-empty">No new items.</div>');
    return '<div class="hrms-notification-section"><h4><span>' + escapeHtml(title) + '</span>' + countHtml + '</h4>' + body + '</div>';
  }

  function unreadAnnouncements(data) {
    var list = (data && data.announcements) ? data.announcements : [];
    return list.filter(function (item) { return !item.is_read; });
  }

  function unreadMessageThreads(data) {
    var list = (data && data.threads) ? data.threads : [];
    return list.filter(function (item) { return parseInt(item.unread_count || 0, 10) > 0; });
  }

  function pendingInboxRows(data) {
    var rows = (data && data.rows) ? data.rows : [];
    return rows.filter(function (item) {
      return item.is_inbox && String(item.status || '').toLowerCase() === 'pending';
    });
  }

  function unreadCompanyDocumentNotices(data) {
    var list = (data && data.notifications) ? data.notifications : [];
    return list.filter(function (item) { return !item.is_read; });
  }

  function countNoticeItems(messages, announcements, requests, policies) {
    return unreadAnnouncements(announcements).length
      + unreadMessageThreads(messages).length
      + pendingInboxRows(requests).length
      + unreadCompanyDocumentNotices(policies).length;
  }

  function renderCompanyDocumentNoticeItems(list) {
    var html = '';
    list.slice(0, 5).forEach(function (item) {
      html += notificationButton('my-profile', 'file-text', 'is-blue', item.title || 'Company Policy Updated', item.message || item.document_title || 'View policy', noticeTimeLabel(item.created_at, ''), {
        tab: 'company-docs',
        document_id: item.document_id || null,
        version_id: item.version_id || null,
        company_document_notification_id: item.id || null,
        thread_id: null,
        messages_tab: null,
        announcement_id: null,
        request_id: null,
        message_to: null,
        employee_id: null
      });
    });
    return html;
  }

  function noticeTimeLabel(value, fallback) {
    var raw = String(value || '').trim();
    var parsed = raw ? Date.parse(raw.replace(' ', 'T')) : NaN;
    if (!parsed) return fallback || '';
    var diff = Date.now() - parsed;
    if (diff < 0) diff = 0;
    var minutes = Math.floor(diff / 60000);
    if (minutes < 1) return 'Just now';
    if (minutes < 60) return minutes + 'm';
    var hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + 'h';
    var days = Math.floor(hours / 24);
    if (days < 7) return days + 'd';
    if (days < 30) return Math.floor(days / 7) + 'w';
    var months = Math.floor(days / 30);
    if (months < 12) return months + 'mo';
    return Math.floor(days / 365) + 'y';
  }

  function renderAnnouncementNoticeItems(list) {
    var html = '';
    list.slice(0, 5).forEach(function (item) {
      html += notificationButton('messages', 'megaphone', 'is-orange', item.title || 'Announcement', item.scope_label || item.creator_name || 'Announcement', item.created_label || '', {
        messages_tab: 'announcements',
        announcement_id: item.id || null,
        thread_id: null,
        request_id: null,
        message_to: null,
        employee_id: null
      });
    });
    return html;
  }

  function renderMessageNoticeItems(list) {
    var html = '';
    list.slice(0, 5).forEach(function (item) {
      html += notificationButton('messages', 'message-circle', 'is-blue', item.title || 'Message', item.last_message_preview || 'Unread message', item.last_message_label || '', {
        thread_id: item.id || null,
        messages_tab: null,
        announcement_id: null,
        request_id: null,
        message_to: null,
        employee_id: null
      });
    });
    return html;
  }

  function renderRequestNoticeItems(list) {
    var html = '';
    list.slice(0, 5).forEach(function (item) {
      var detail = [item.request_type_label || item.request_type || 'Request', item.display_name || ''].filter(Boolean).join(' · ');
      html += notificationButton('requests', 'inbox', 'is-purple', item.title || item.request_code || 'Pending request', detail, noticeTimeLabel(item.created_at, ''), {
        request_id: item.id || null,
        thread_id: null,
        messages_tab: null,
        announcement_id: null,
        message_to: null,
        employee_id: null
      });
    });
    return html;
  }

  function notificationLink(route, label) {
    return '<button type="button" class="hrms-notification-link" data-hrms-notification-route="' + escapeHtml(route) + '"' + notificationParamAttrs({
      message_to: null,
      employee_id: null,
      messages_tab: null,
      announcement_id: null,
      thread_id: null,
      request_id: null
    }) + '>' + escapeHtml(label) + '</button>';
  }

  function notificationButton(route, icon, iconClass, title, sub, time, params) {
    var timeHtml = time ? '<span class="hrms-notification-time">' + escapeHtml(time) + '</span>' : '';
    return '<button type="button" class="hrms-notification-item" data-hrms-notification-route="' + escapeHtml(route) + '"' + notificationParamAttrs(params) + '><span class="hrms-notification-icon ' + escapeHtml(iconClass || '') + '"><i data-lucide="' + escapeHtml(icon) + '"></i></span><span class="hrms-notification-copy"><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml(sub || '') + '</span></span>' + timeHtml + '</button>';
  }

  function notificationParamAttrs(params) {
    var attrs = '';
    params = params || {};
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      attrs += ' data-param-' + escapeHtml(key.replace(/_/g, '-')) + '="' + escapeHtml(value === null || value === undefined ? '__remove__' : value) + '"';
    });
    return attrs;
  }

  function setNotificationBadge(count) {
    var dot = document.querySelector('[data-hrms-notification-dot]');
    if (!dot) return;
    count = parseInt(count || 0, 10) || 0;
    if (count > 0) {
      dot.hidden = false;
      dot.textContent = count > 9 ? '9+' : String(count);
      dot.classList.add('has-count');
    } else {
      dot.hidden = true;
      dot.textContent = '';
      dot.classList.remove('has-count');
    }
  }

  function fetchMessagesNoticeData() {
    var url = getEndpointUrl('messagesInit', '/hrms/messages/init');
    return fetchJson(url).then(function (json) { return json.data || json || {}; });
  }

  function fetchAnnouncementNoticeData() {
    var url = getEndpointUrl('announcementsList', '/hrms/announcements/list');
    return fetchJson(url).then(function (json) { return json.data || json || {}; });
  }

  function fetchCompanyDocumentNoticeData() {
    var url = getEndpointUrl('companyDocumentNotifications', '/hrms/admin/employees/company-documents/notifications');
    return fetchJson(url).then(function (json) { return json.data || json || {}; }).catch(function () { return { notifications: [] }; });
  }

  function fetchRequestNoticeData() {
    var url = getEndpointUrl('requestsData', '/hrms/admin/requests/data');
    return fetchJson(url).then(function (json) { return json.data || json || {}; });
  }

  function getFulfilledValue(result) {
    return result && result.status === 'fulfilled' ? result.value : null;
  }

  function fetchJson(url) {
    return fetch(appendAuthQuery(url), { method: 'GET', credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } }).then(parseJsonResponse);
  }

  function parseJsonResponse(response) {
    return response.text().then(function (text) {
      var data = null;
      try { data = text ? JSON.parse(text) : {}; } catch (e) { data = null; }
      if (!response.ok || !data || data.success === false) {
        throw new Error((data && data.message) || ('Request failed with status ' + response.status));
      }
      return data;
    });
  }

  function getEndpointUrl(key, fallbackPath) {
    var configured = window.HRMS_ADMIN && window.HRMS_ADMIN.endpoints && window.HRMS_ADMIN.endpoints[key];
    if (configured) return appendAuthQuery(String(configured));
    var base = String((window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl) || (document.body && document.body.dataset.baseUrl) || '/').replace(/\/+$/, '');
    if (base.indexOf('/index.php') !== -1) return appendAuthQuery(base + fallbackPath);
    if (window.location.pathname.indexOf('/index.php/') !== -1) return appendAuthQuery(window.location.pathname.split('/index.php/')[0] + '/index.php' + fallbackPath);
    return appendAuthQuery(base + fallbackPath);
  }

  function appendQuery(url, params) {
    var out = new URL(appendAuthQuery(url), window.location.origin);
    Object.keys(params || {}).forEach(function (key) { out.searchParams.set(key, params[key]); });
    return out.toString();
  }

  function appendAuthQuery(url) {
    var out = new URL(url, window.location.origin);
    var allowed = { user_id: true, appuser: true, erp_brand_id: true, hrms_brand_id: true };

    function applyPair(key, value) {
      key = String(key || '');
      value = value == null ? '' : String(value);
      if (!allowed[key] || value === '' || out.searchParams.has(key)) return;
      out.searchParams.set(key, value);
    }

    var current = new URLSearchParams(window.location.search || '');
    current.forEach(function (value, key) { applyPair(key, value); });

    var admin = window.HRMS_ADMIN || {};
    var body = document.body || null;
    var authQuery = String(admin.authQuery || (body ? body.getAttribute('data-auth-query') : '') || '');
    if (authQuery) {
      authQuery.replace(/^\?/, '').split('&').forEach(function (part) {
        if (!part) return;
        var bits = part.split('=');
        var key = decodeURIComponent(bits.shift() || '');
        var value = decodeURIComponent(bits.join('=') || '');
        applyPair(key, value);
      });
    }

    var ctx = admin.context || {};
    applyPair('user_id', ctx.externalUserId || (body ? body.getAttribute('data-user-id') : ''));
    applyPair('appuser', ctx.appuser || '');
    applyPair('erp_brand_id', ctx.erpBrandId || (body ? body.getAttribute('data-erp-brand-id') : ''));
    applyPair('hrms_brand_id', ctx.brandId || (body ? body.getAttribute('data-brand-id') : ''));
    // Older page links can carry brand_id=HRMS_ID. Drop that ambiguous hint.
    if (out.searchParams.has('brand_id')) out.searchParams.delete('brand_id');

    return out.toString();
  }

  function openAnchoredPanel(panel, anchor, width, align) {
    if (!panel || !anchor) return;
    panel.hidden = false;
    panel.classList.add('is-open');
    panel.setAttribute('aria-hidden', 'false');
    positionPopover(panel, anchor, width || 360, align || 'right');
  }

  /* ══════════════════════════════════════════════════════════
     PUBLIC API  (window.HRMS_ADMIN)
  ══════════════════════════════════════════════════════════ */

  function exposePublicApi() {
    window.HRMS_ADMIN = window.HRMS_ADMIN || {};
    window.HRMS_ADMIN.routes = ROUTES;
    window.HRMS_ADMIN.refreshIcons = refreshIcons;
    window.HRMS_ADMIN.renderCurrentRoute = renderCurrentRoute;
    window.HRMS_ADMIN.navigate = navigateHrmsShell;
    window.HRMS_ADMIN.registerPageInit = registerPageInit;
    window.HRMS_ADMIN.playSound = playSound;
    window.HRMS_ADMIN.showToast = showToast;
    window.HRMS_ADMIN.appendAuthQuery = appendAuthQuery;
    window.HRMS_ADMIN.loadingHtml = routeLoaderHtml;

    // Backward-compatible globals
    window.refreshIcons = refreshIcons;
    window.renderCurrentRoute = renderCurrentRoute;
  }

  function registerPageInit(routeKey, callback) {
    if (!routeKey || typeof callback !== "function") return;
    pageInitCallbacks[routeKey] = callback;
  }

  function runPageInit(routeKey, route) {
    var cb = pageInitCallbacks[routeKey];
    if (typeof cb === "function") {
      requestAnimationFrame(function () { cb({ routeKey: routeKey, route: route }); });
    }
  }

  function initHrmsDateTimePill() {
  var timeEl = document.getElementById('hrmsNowTime');
  var dateEl = document.getElementById('hrmsNowDate');

  if (!timeEl || !dateEl) return;

  function updateDateTime() {
    var now = new Date();

    var timeText = now.toLocaleTimeString([], {
      hour: 'numeric',
      minute: '2-digit',
      hour12: true
    });

    var dateText = now.toLocaleDateString([], {
      month: 'short',
      day: 'numeric',
      year: 'numeric'
    });

    timeEl.textContent = timeText;
    dateEl.textContent = dateText;
  }

  updateDateTime();
  setInterval(updateDateTime, 30000);
}

  /* ══════════════════════════════════════════════════════════
     UNIFIED THEME SYSTEM
     ─────────────────────────────────────────────────────────
     One mode selector with 10 matched light/dark palette families.

     window.HRMS_THEME exposes:
       .get()        → "light" | "dark"   (current mode)
       .set(mode)    → applies theme everywhere, persists, fires event
       .toggle()     → flips between light / dark

     Every consumer — navbar button, settings page, partials —
     calls window.HRMS_THEME.set() and listens to the event.
     Nobody reads/writes localStorage or data-theme directly.

     Event fired on document:
       "hrms:theme-changed"  →  event.detail = { mode: "dark" }
  ══════════════════════════════════════════════════════════ */

  var THEME_STORAGE = "hrms_theme_mode";
  var PALETTE_STORAGE = "hrms_theme_palette";
  var LEGACY_DARK_PALETTE_STORAGE = "hrms_dark_palette";
  var THEME_PALETTES = [
    "neutral-graphite", "inv-magenta", "inv-lavender", "inv-red", "inv-indigo",
    "inv-midnight", "inv-coral", "inv-apricot", "inv-charcoal", "inv-royal",
    "inv-slate", "inv-teal", "inv-violet", "inv-rose"
  ];
  // Charcoal is the default for every browser that has not chosen a palette (new logins included).
  var DEFAULT_PALETTE = "inv-charcoal";
  var savedPalette = DEFAULT_PALETTE;
  var paletteWasChosen = false;
  var previewActive = false;

  function normalizeThemePalette(value) {
    return THEME_PALETTES.indexOf(String(value || "")) !== -1 ? String(value) : DEFAULT_PALETTE;
  }

  // Every palette except the legacy Neutral Graphite gets matched light + dark tokens,
  // so the Charcoal default looks the same in both modes without an explicit choice.
  function applyPaletteToDom(value, explicit) {
    var key = normalizeThemePalette(value);
    [document.documentElement, document.body].filter(Boolean).forEach(function (el) {
      el.setAttribute("data-hrms-dark-palette", key); // Backward compatible alias
      if (explicit || key !== "neutral-graphite") el.setAttribute("data-hrms-light-palette", key);
      else el.removeAttribute("data-hrms-light-palette");
    });
  }

  function initTheme() {
    try {
      var stored = localStorage.getItem(PALETTE_STORAGE);
      if (!stored) stored = localStorage.getItem(LEGACY_DARK_PALETTE_STORAGE);
      paletteWasChosen = !!stored && THEME_PALETTES.indexOf(stored) !== -1;
      savedPalette = normalizeThemePalette(stored);
    } catch (e) {
      paletteWasChosen = false;
      savedPalette = DEFAULT_PALETTE;
    }
    applyPaletteToDom(savedPalette, paletteWasChosen);

    var api = {
      get: function () {
        return document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light";
      },
      getPalette: function () { return savedPalette; },
      getVisiblePalette: function () {
        return normalizeThemePalette(document.documentElement.getAttribute("data-hrms-dark-palette"));
      },
      palettes: THEME_PALETTES.slice(),
      set: function (mode) {
        mode = mode === "dark" ? "dark" : "light";
        previewActive = false;
        applyPaletteToDom(savedPalette, paletteWasChosen);
        applyThemeToDom(mode);
        try { localStorage.setItem(THEME_STORAGE, mode); } catch (e) { }
        document.dispatchEvent(new CustomEvent("hrms:theme-changed", {
          detail: { mode: mode, palette: savedPalette }
        }));
        updateNavbarToggleUI(mode);
      },
      toggle: function () { api.set(api.get() === "dark" ? "light" : "dark"); },
      previewPalette: function (key) {
        if (THEME_PALETTES.indexOf(key) === -1) return false;
        previewActive = true;
        applyPaletteToDom(key, true);
        document.dispatchEvent(new CustomEvent("hrms:theme-changed", {
          detail: { mode: api.get(), palette: key, preview: true }
        }));
        return true;
      },
      setPalette: function (key) {
        if (THEME_PALETTES.indexOf(key) === -1) return false;
        previewActive = false;
        savedPalette = key;
        paletteWasChosen = true;
        applyPaletteToDom(key, true);
        try {
          localStorage.setItem(PALETTE_STORAGE, key);
          localStorage.setItem(LEGACY_DARK_PALETTE_STORAGE, key);
        } catch (e) { }
        document.dispatchEvent(new CustomEvent("hrms:palette-changed", {
          detail: { palette: key, mode: api.get() }
        }));
        // Maintain the original event for any existing dark-only listeners.
        document.dispatchEvent(new CustomEvent("hrms:dark-palette-changed", {
          detail: { palette: key }
        }));
        return true;
      },
      cancelPreview: function () {
        if (!previewActive) return;
        previewActive = false;
        applyPaletteToDom(savedPalette, paletteWasChosen);
        document.dispatchEvent(new CustomEvent("hrms:theme-changed", {
          detail: { mode: api.get(), palette: savedPalette }
        }));
      }
    };
    window.HRMS_THEME = api;

    var saved = "light";
    try { saved = localStorage.getItem(THEME_STORAGE) || "light"; } catch (e) { }
    api.set(saved === "dark" ? "dark" : "light");

    /* Any uncommitted Settings preview is abandoned when navigating away. */
    window.addEventListener("hashchange", api.cancelPreview);
    var btn = document.getElementById("hrmsThemeToggle");
    if (btn) btn.addEventListener("click", function () { api.toggle(); });
  }

  function applyThemeToDom(mode) {
    var isDark = mode === "dark";
    [document.documentElement, document.body].filter(Boolean).forEach(function (el) {
      el.setAttribute("data-theme", mode);
      el.setAttribute("data-ems-theme", mode);
      el.classList.toggle("dark", isDark);
      el.classList.toggle("ems-theme-dark", isDark);
    });
  }

  /* Updates ONLY the navbar toggle button visuals */
  function updateNavbarToggleUI(m) {
    var btn = document.getElementById("hrmsThemeToggle");
    if (!btn) return;

    var isDark = m === "dark";
    var iconSlot = btn.querySelector("[data-theme-icon]");
    var label = btn.querySelector("[data-theme-label]");

    if (iconSlot) {
      iconSlot.innerHTML = isDark
        ? '<i data-lucide="moon"></i>'
        : '<i data-lucide="sun"></i>';
    }

    if (label) label.textContent = isDark ? "Dark" : "Light";
    btn.classList.toggle("is-dark", isDark);
    btn.classList.toggle("is-light", !isDark);

    btn.setAttribute("aria-pressed", String(isDark));
    btn.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");

    refreshIcons();

    /* Spin the icon as tactile feedback */
    btn.classList.remove("ems-icon-spin");
    void btn.offsetWidth;                 // force reflow
    btn.classList.add("ems-icon-spin");
    setTimeout(function () { btn.classList.remove("ems-icon-spin"); }, 380);
  }

  /* ══════════════════════════════════════════════════════════
     SOUND ENGINE
  ══════════════════════════════════════════════════════════ */

  var audioCtx = null;

  var SOUND_DEFS = {
    "default": {
      navigate: [{ f: 660, d: .07, g: .35 }],
      success: [{ f: 880, d: .08, g: .55 }, { f: 1100, d: .12, g: .38 }],
      error: [{ f: 220, d: .18, g: .65 }, { f: 180, d: .22, g: .45 }],
      warning: [{ f: 550, d: .1, g: .45 }, { f: 440, d: .14, g: .3 }],
      info: [{ f: 660, d: .07, g: .35 }]
    },
    soft: {
      navigate: [{ f: 600, d: .06, g: .22 }],
      success: [{ f: 660, d: .14, g: .28 }, { f: 880, d: .18, g: .16 }],
      error: [{ f: 300, d: .22, g: .28 }],
      warning: [{ f: 440, d: .16, g: .25 }],
      info: [{ f: 520, d: .1, g: .2 }]
    },
    chime: {
      navigate: [{ f: 880, d: .07, g: .3 }],
      success: [{ f: 1047, d: .06, g: .45 }, { f: 1319, d: .09, g: .36 }, { f: 1568, d: .14, g: .28 }],
      error: [{ f: 262, d: .22, g: .55 }, { f: 233, d: .28, g: .38 }],
      warning: [{ f: 698, d: .12, g: .38 }, { f: 587, d: .18, g: .28 }],
      info: [{ f: 880, d: .1, g: .3 }, { f: 1047, d: .14, g: .22 }]
    },
    none: null
  };

  function getAudioCtx() {
    if (!audioCtx) {
      try { audioCtx = new (window.AudioContext || window.webkitAudioContext)(); }
      catch (e) { return null; }
    }
    return audioCtx;
  }

  function playSound(event) {
    if (!isSoundEnabled()) return;
    var def = SOUND_DEFS[getSoundTheme()];
    if (!def) return;
    var notes = def[event] || def.info;
    if (!notes || !notes.length) return;
    var ctx = getAudioCtx();
    if (!ctx) return;
    var now = ctx.currentTime;
    notes.forEach(function (note, i) {
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.type = note.type || "sine";
      osc.frequency.setValueAtTime(note.f, now + i * 0.07);
      gain.gain.setValueAtTime(note.g, now + i * 0.07);
      gain.gain.exponentialRampToValueAtTime(0.0001, now + i * 0.07 + note.d + 0.04);
      osc.start(now + i * 0.07);
      osc.stop(now + i * 0.07 + note.d + 0.06);
    });
  }

  function isSoundEnabled() {
    try {
      var s = localStorage.getItem("hrms_sound_alerts");
      if (s === "0" || s === "false") return false;
    } catch (e) { }
    return true;
  }

  function getSoundTheme() {
    try {
      var t = localStorage.getItem("hrms_sound_theme") || "default";
      return t === "click" ? "default" : t;
    } catch (e) { return "default"; }
  }

  /* ══════════════════════════════════════════════════════════
     TOAST NOTIFICATIONS
  ══════════════════════════════════════════════════════════ */

  var toastWrap = null;

  function getToastWrap() {
    if (!toastWrap) {
      toastWrap = document.getElementById("hrmsToastWrap");
      if (!toastWrap) {
        toastWrap = document.createElement("div");
        toastWrap.id = "hrmsToastWrap";
        toastWrap.style.cssText = "position:fixed;right:20px;bottom:20px;z-index:10000;display:flex;flex-direction:column;gap:8px;pointer-events:none";
        toastWrap.setAttribute("aria-live", "polite");
        toastWrap.setAttribute("aria-atomic", "true");
        document.body.appendChild(toastWrap);
      }
    }
    return toastWrap;
  }

  var TOAST_ICONS = { success: "check-circle", error: "alert-circle", warning: "alert-triangle", info: "info" };

  function showToast(message, type, duration) {
    type = type || "info";
    duration = duration || 3600;
    var wrap = getToastWrap();
    var el = document.createElement("div");
    el.style.cssText = "display:flex;align-items:flex-start;gap:10px;max-width:330px;padding:12px 15px;border-radius:12px;background:" + toastColor(type) + ";color:#fff;box-shadow:0 8px 28px rgba(0,0,0,.22);font-size:13px;font-weight:500;line-height:1.45;opacity:0;transform:translateY(10px) scale(.97);transition:opacity .22s ease,transform .22s ease;pointer-events:auto;cursor:pointer";
    el.setAttribute("role", "alert");
    el.innerHTML = '<i data-lucide="' + (TOAST_ICONS[type] || "info") + '" style="width:16px;height:16px;flex-shrink:0;margin-top:1px"></i><span>' + escapeHtml(message) + '</span>';
    wrap.appendChild(el);
    if (window.lucide && window.lucide.createIcons) lucide.createIcons({ nodes: [el] });
    el.addEventListener("click", function () { dismissToast(el); });
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { el.style.opacity = "1"; el.style.transform = "translateY(0) scale(1)"; });
    });
    setTimeout(function () { dismissToast(el); }, duration);
  }

  function dismissToast(el) {
    el.style.opacity = "0"; el.style.transform = "translateY(10px) scale(.97)";
    setTimeout(function () { el.remove(); }, 280);
  }

  function toastColor(type) {
    return ({ success: "#15803d", error: "#b91c1c", warning: "#b45309", info: "#0369a1" })[type] || "#1e293b";
  }

  /* ══════════════════════════════════════════════════════════
     SIDEBAR GROUPS (accordion)
  ══════════════════════════════════════════════════════════ */

  function initGroups() {
    document.querySelectorAll(".nav-parent").forEach(function (btn) {
      btn.addEventListener("click", function () { toggleGroup(btn.dataset.group); });
    });
  }

  function toggleGroup(group, forceOpen) {
    if (!group) return;
    var btn = document.querySelector(".nav-parent[data-group='" + cssEscape(group) + "']");
    var menu = document.getElementById("group-" + group);
    if (!btn || !menu) return;
    var open = forceOpen === true ? true : !menu.classList.contains("open");
    btn.classList.toggle("open", open);
    btn.setAttribute("aria-expanded", String(open));
    menu.classList.toggle("open", open);
  }

  function closeAllGroups() {
    document.querySelectorAll(".nav-parent").forEach(function (b) {
      b.classList.remove("open"); b.setAttribute("aria-expanded", "false");
    });
    document.querySelectorAll(".nav-sub").forEach(function (m) { m.classList.remove("open"); });
  }

  /* ══════════════════════════════════════════════════════════
     MOBILE SIDEBAR
  ══════════════════════════════════════════════════════════ */

  function initMobileSidebar() {
    var sidebar = document.getElementById("sidebar");
    var toggle = document.getElementById("menuToggle");
    var backdrop = document.getElementById("mobileBackdrop");
    if (!sidebar || !toggle || !backdrop) return;
    toggle.addEventListener("click", function () {
      sidebar.classList.toggle("open"); backdrop.classList.toggle("open");
    });
    backdrop.addEventListener("click", closeMobileSidebar);
    window.addEventListener("keydown", function (e) { if (e.key === "Escape") closeMobileSidebar(); });
  }

  function closeMobileSidebar() {
    var s = document.getElementById("sidebar");
    var b = document.getElementById("mobileBackdrop");
    if (s) s.classList.remove("open");
    if (b) b.classList.remove("open");
  }

  /* ══════════════════════════════════════════════════════════
     NAVBAR DATE
  ══════════════════════════════════════════════════════════ */

  function initNavDate() {
    var el = document.getElementById("navDateText");
    if (!el) return;
    el.textContent = new Date().toLocaleDateString("en-US", {
      weekday: "short", month: "long", day: "numeric", year: "numeric"
    });
  }

  /* ══════════════════════════════════════════════════════════
     HASH ROUTING
  ══════════════════════════════════════════════════════════ */

  function initSidebarProfileNav() {
    document.addEventListener("click", function (event) {
      var link = event.target.closest("[data-hrms-profile-nav]");
      if (!link) return;
      event.preventDefault();
      navigateHrmsShell("my-profile", { employee_id: null, message_to: null });
    });
  }

  function initPublicCareersShortcut() {
    var links = Array.prototype.slice.call(document.querySelectorAll("[data-public-careers-shortcut]"));
    if (!links.length) return;
    var base = String((window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl) || (document.body && document.body.dataset.baseUrl) || "/").replace(/\/+$/, "");
    var endpoint = base.indexOf("/index.php") >= 0
      ? base + "/hrms/admin/recruitment/referrals/overview"
      : (window.location.pathname.indexOf("/index.php/") >= 0
          ? window.location.pathname.split("/index.php/")[0] + "/index.php/hrms/admin/recruitment/referrals/overview"
          : base + "/hrms/admin/recruitment/referrals/overview");

    function setUnavailable(message) {
      links.forEach(function (link) {
        link.setAttribute("href", "#");
        link.removeAttribute("target");
        link.dataset.publicCareersUnavailable = "1";
        link.setAttribute("title", message || "The public Careers page is not enabled.");
      });
    }

    fetch(appendAuthQuery(endpoint), {
      method: "GET",
      credentials: "same-origin",
      headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" }
    }).then(function (response) {
      return response.json().then(function (payload) {
        if (!response.ok || payload.success === false) throw new Error(payload.message || "Unable to load the public Careers link.");
        return payload;
      });
    }).then(function (payload) {
      var data = payload.data || payload;
      var page = data.careers_page || {};
      var url = String(page.url || "").trim();
      if (!page.enabled || !url) { setUnavailable("The public Careers page is not enabled yet."); return; }
      links.forEach(function (link) {
        link.setAttribute("href", url);
        link.setAttribute("target", "_blank");
        link.setAttribute("rel", "noopener");
        delete link.dataset.publicCareersUnavailable;
        link.removeAttribute("title");
      });
    }).catch(function () {
      setUnavailable("Unable to load the public Careers page link right now.");
    });

    links.forEach(function (link) {
      link.addEventListener("click", function (event) {
        if (link.dataset.publicCareersUnavailable === "1" || link.getAttribute("href") === "#") {
          event.preventDefault();
          showToast(link.getAttribute("title") || "The public Careers page is not available.", "info");
        }
      });
    });
  }

  /* Leaflet popup close uses <a href="#close">. That is not an HRMS route, but
     isSafeRouteKey("close") is true, so the shell used to navigate to invalid-route. */
  var NON_SHELL_HASH_KEYS = {
    close: true,
    open: true,
    top: true,
    bottom: true,
    leaflet: true
  };
  var lastValidRouteKey = "dashboard";

  function isNonShellHashKey(key) {
    key = String(key || "").toLowerCase();
    if (!key) return true;
    if (NON_SHELL_HASH_KEYS[key]) return true;
    if (key.indexOf("leaflet") === 0) return true;
    return false;
  }

  function initRouting() {
    window.addEventListener("hashchange", renderCurrentRoute);
    var content = document.getElementById("appContent");
    if (content) {
      content.addEventListener("click", function (event) {
        var link = event.target.closest('a[href^="#"]');
        if (!link || !content.contains(link)) return;
        // Map / widget controls (Leaflet popup X, etc.) must not drive SPA routing.
        if (link.classList.contains("leaflet-popup-close-button") ||
            link.closest(".leaflet-popup-close-button") ||
            link.closest(".leaflet-control") ||
            (link.closest(".leaflet-container") && !link.hasAttribute("data-route"))) {
          event.preventDefault();
          return;
        }
        var routeKey = String(link.getAttribute("href") || "").replace(/^#/, "").trim();
        if (!routeKey || !isSafeRouteKey(routeKey) || isNonShellHashKey(routeKey)) {
          if (isNonShellHashKey(routeKey) || link.classList.contains("leaflet-popup-close-button")) {
            event.preventDefault();
          }
          return;
        }
        var resolved = resolveRoute(routeKey);
        if (!resolved || !resolved.route || resolved.route.partial === "invalid-route") {
          event.preventDefault();
          return;
        }
        event.preventDefault();
        navigateHrmsShell(routeKey);
      });
    }
    renderCurrentRoute();
  }

  function getRouteKey() {
    return (window.location.hash || "").replace(/^#/, "") || "dashboard";
  }


  function isSafeRouteKey(key) {
    return /^[a-z0-9][a-z0-9\-]{0,80}$/.test(String(key || ""));
  }

  function resolveRoute(key) {
    key = isSafeRouteKey(key) ? String(key) : "invalid-route";
    var dashboardWorkspace = /^dashboard-(admin|hr|manager|hod|employee)$/.exec(key);
    if (dashboardWorkspace) {
      return { routeKey: "dashboard", route: { title: "Dashboard", group: null, partial: "dashboard", query: { workspace: dashboardWorkspace[1] } } };
    }

    var recruitmentOnboardingDetail = /^recruitment-onboarding-(\d+)$/.exec(key);
    if (recruitmentOnboardingDetail) {
      return {
        routeKey: "recruitment-onboarding",
        route: {
          title: "Candidate Onboarding",
          group: "recruitment",
          partial: "recruitment-onboarding-workspace",
          query: { id: Number(recruitmentOnboardingDetail[1]) }
        }
      };
    }
    var recruitmentJobDetail = /^recruitment-job-(\d+)$/.exec(key);
    if (recruitmentJobDetail) {
      return {
        routeKey: "recruitment-hiring-jobs",
        route: {
          title: "Job Details",
          group: "recruitment",
          partial: "recruitment-job-details",
          query: { id: Number(recruitmentJobDetail[1]) }
        }
      };
    }
    var reviewerTaskRoute = /^performance-review-task-(\d+)$/.exec(key);
    if (reviewerTaskRoute) {
      return {
        routeKey: "performance-appraisals",
        route: {
          title: "Complete Appraisal Review",
          group: "performance",
          partial: "performance-reviewer-task",
          query: { id: Number(reviewerTaskRoute[1]) }
        }
      };
    }
    var performanceDetail = /^performance-(team|appraisal)-(\d+)$/.exec(key);
    if (performanceDetail) {
      return {
        routeKey: "performance-" + (performanceDetail[1] === "team" ? "team" : "appraisals"),
        route: {
          title: performanceDetail[1] === "team" ? "Employee Performance" : "Appraisal Details",
          group: "performance",
          partial: performanceDetail[1] === "team" ? "performance-employee" : "performance-appraisal-detail",
          query: { id: Number(performanceDetail[2]) }
        }
      };
    }
    performanceDetail = /^performance-workbench-(recommendation|outcome)-(\d+)$/.exec(key);
    if (performanceDetail) {
      return {
        routeKey: "performance-workbench",
        route: {
          title: "Performance Workbench Details",
          group: "performance",
          partial: "performance-workbench-detail",
          query: { kind: performanceDetail[1], id: Number(performanceDetail[2]) }
        }
      };
    }
    if (ROUTES[key]) {
      return { routeKey: ROUTES[key].navKey || key, route: ROUTES[key] };
    }

    var link = document.querySelector('[data-route="' + cssEscape(key) + '"]');
    if (link) {
      var group = null;
      var sub = link.closest('.nav-sub');
      if (sub && sub.id && sub.id.indexOf('group-') === 0) {
        group = sub.id.replace(/^group-/, '');
      }
      var label = link.getAttribute('data-title') || (link.textContent || '').trim() || labelize(key);
      return {
        routeKey: key,
        route: {
          title: label,
          group: group,
          partial: key
        }
      };
    }

    return {
      routeKey: key,
      route: {
        title: "Page Not Found",
        group: null,
        partial: "invalid-route"
      }
    };
  }

  var RECRUITMENT_HASH_REWRITE = {
    /* Recruitment V2 now has isolated preview routes; legacy aliases below stay on V1. */

    /* Legacy Talent/Recruitment aliases stay on the original V1 workspaces. */
    "headcount-plan": { hash: "recruitment-hiring-jobs" },
    "talent-overview": { hash: "recruitment-dashboard" },
    "talent-hiring-requests": { hash: "recruitment-hiring-jobs", tab: "board" },
    "talent-job-openings": { hash: "recruitment-hiring-jobs" },
    "talent-candidates": { hash: "recruitment-candidate-pipeline" },
    "talent-interviews": { hash: "recruitment-selection-offers" },
    "talent-offers": { hash: "recruitment-selection-offers" },
    "talent-public-forms": { hash: "recruitment-setup" },
    "talent-onboarding": { hash: "recruitment-onboarding" },
    "talent-employee-sync": { hash: "employee-list" },
    "talent-exit-management": { hash: "exit-management-v2" },
    /* Exit Management V1 was retired; every old Exit hash opens the single Exit Management workspace. */
    "exit-dashboard": { hash: "exit-management-v2" },
    "exit-overview": { hash: "exit-management-v2" },
    "exit-my-exit": { hash: "exit-management-v2" },
    "exit-manager-queue": { hash: "exit-management-v2" },
    "exit-case-inbox": { hash: "exit-management-v2" },
    "exit-offboarding-workbench": { hash: "exit-management-v2" },
    "exit-department-clearances": { hash: "exit-management-v2" },
    "exit-settlement-documents": { hash: "exit-management-v2" },
    "exit-insights": { hash: "exit-management-v2" },
    "exit-settings": { hash: "exit-management-v2" },
    "exit-audit-log": { hash: "exit-management-v2" },
    "exit-case-overview": { hash: "exit-management-v2" },
    "exit-case-decision": { hash: "exit-management-v2" },
    "exit-case-notice": { hash: "exit-management-v2" },
    "exit-case-handover": { hash: "exit-management-v2" },
    "exit-case-clearance": { hash: "exit-management-v2" },
    "exit-case-settlement": { hash: "exit-management-v2" },
    "exit-case-documents": { hash: "exit-management-v2" },
    "exit-case-interview": { hash: "exit-management-v2" },
    "exit-case-closure": { hash: "exit-management-v2" },
    "exit-case-timeline": { hash: "exit-management-v2" },
    "exit-case-queues": { hash: "exit-management-v2" },
    "exit-offboarding": { hash: "exit-management-v2" },
    "exit-setup": { hash: "exit-management-v2" },
    "recruitment-jobs": { hash: "recruitment-hiring-jobs" },
    "recruitment-candidates": { hash: "recruitment-candidate-pipeline" },
    "recruitment-v2-overview": { hash: "recruitment-dashboard" },
    "recruitment-v2-hiring": { hash: "recruitment-hiring-jobs" },
    "recruitment-v2-candidates": { hash: "recruitment-candidate-pipeline" },
    "recruitment-v2-employee-careers": { hash: "employee-careers" }
  };

  var FIELD_OPERATIONS_HASH_REWRITE = {
    /* Keep the former single-page bookmark on the new operational overview. */
    "field-operations": { hash: "field-operations-overview" }
  };

  var ONBOARDING_HASH_REWRITE = {
    "company-setup": { hash: "dashboard" }
  };

  var EMPLOYEE_MASTER_HASH_REWRITE = {
    "employee-organization": { hash: "departments" },
    "employee-positions-workforce": { hash: "designations" },
    "employee-movements": { hash: "employee-list" },
    "employee-configuration": { hash: "employee-list" },
    "employee-setup": { hash: "employee-list" },
    "branches": { hash: "departments" }
  };

  var APPRAISAL_HASH_REWRITE = {
    "appraisal-overview": { hash: "appraisal-dashboard", tab: "overview" },
    "appraisal-reports": { hash: "appraisal-dashboard", tab: "analytics" },
    "appraisal-self-review": { hash: "my-appraisal", tab: "current" },
    "appraisal-history": { hash: "my-appraisal", tab: "history" },
    "appraisal-team-reviews": { hash: "team-appraisals", tab: "queue" },
    "appraisal-cycles": { hash: "appraisal-setup", tab: "cycles" },
    "appraisal-form-templates": { hash: "appraisal-setup", tab: "templates" },
    "appraisal-settings": { hash: "appraisal-setup", tab: "settings" },
    "appraisal-approval-desk": { hash: "review-finalize", tab: "queue", stage: "department" },
    "appraisal-approval": { hash: "review-finalize", tab: "queue", stage: "department" },
    "appraisal-calibration": { hash: "review-finalize", tab: "queue", stage: "calibration" },
    "appraisal-final-results": { hash: "review-finalize", tab: "results", stage: "publish" }
  };

  // Initialize once per authorized company shell before its first page renders.
  // The server still validates login, company scope and manage permission.
  var attendanceDefaultsEntryPromise = null;
  function initializeAttendanceDefaultsOnEntry() {
    var admin = window.HRMS_ADMIN || {};
    var url = admin.endpoints && admin.endpoints.attendanceDefaultsInitialize;
    if (!url) return Promise.resolve();
    if (attendanceDefaultsEntryPromise) return attendanceDefaultsEntryPromise;
    var headers = {"X-Requested-With":"XMLHttpRequest", "Accept":"application/json", "Content-Type":"application/json"};
    var csrf = admin.csrf || {};
    if (csrf.hash) headers[csrf.header || "X-CSRF-TOKEN"] = csrf.hash;
    var controller = typeof AbortController === "function" ? new AbortController() : null;
    var timer = controller ? window.setTimeout(function(){controller.abort();}, 15000) : null;
    var options = {method:"POST", credentials:"same-origin", headers:headers, body:JSON.stringify({})};
    if (controller) options.signal = controller.signal;
    attendanceDefaultsEntryPromise = fetch(appendAuthQuery(url), options).then(function(response){
      return response.json().then(function(body){
        if (!response.ok || body.success !== true) throw new Error(body.message || "Attendance defaults could not be initialized.");
        var result = body.data || {};
        if (result.errors && result.errors.length) throw new Error("Some attendance defaults could not be created. Open Attendance Settings to retry.");
        // Avoid redundant initialization when Attendance Settings mounts.
        window.HRMSAttendanceDefaultsReadyBrand = String((admin.context || {}).brandId || "");
      });
    }).catch(function(error){
      showToast(error.name === "AbortError" ? "Attendance setup is still pending. Open Attendance Settings to check." : "Attendance defaults not ready. Open Attendance Settings to review or retry.", "warning");
    }).finally(function(){if(timer)window.clearTimeout(timer);});
    return attendanceDefaultsEntryPromise;
  }

  async function renderCurrentRoute() {
    var requestId = ++currentRouteRequestId;
    var key = getRouteKey();

    // Ignore widget hashes (Leaflet popup "#close", etc.) so closing a map
    // popup never navigates the HRMS shell to invalid-route.
    if (isNonShellHashKey(key)) {
      var restore = lastValidRouteKey || "dashboard";
      if (window.location.hash !== "#" + restore) {
        history.replaceState(null, "", "#" + restore);
      }
      return;
    }

    // Old deep links now resolve to the Company tab of the single Settings page.
    if (key === 'settings-branches') {
      history.replaceState(null, '', '#settings');
      key = 'settings';
    }

    if (ONBOARDING_HASH_REWRITE[key]) {
      var onboardingRewrite = ONBOARDING_HASH_REWRITE[key];
      if (window.location.hash !== "#" + onboardingRewrite.hash) {
        history.replaceState(null, "", "#" + onboardingRewrite.hash);
      }
      key = onboardingRewrite.hash;
    }

    if (EMPLOYEE_MASTER_HASH_REWRITE[key]) {
      var employeeMasterRewrite = EMPLOYEE_MASTER_HASH_REWRITE[key];
      if (window.location.hash !== "#" + employeeMasterRewrite.hash) {
        history.replaceState(null, "", "#" + employeeMasterRewrite.hash);
      }
      key = employeeMasterRewrite.hash;
    }

    if (FIELD_OPERATIONS_HASH_REWRITE[key]) {
      var fieldOperationsRewrite = FIELD_OPERATIONS_HASH_REWRITE[key];
      if (window.location.hash !== "#" + fieldOperationsRewrite.hash) {
        history.replaceState(null, "", "#" + fieldOperationsRewrite.hash);
      }
      key = fieldOperationsRewrite.hash;
    }

    if (RECRUITMENT_HASH_REWRITE[key]) {
      var recruitmentRewrite = RECRUITMENT_HASH_REWRITE[key];
      try {
        if (recruitmentRewrite.tab) sessionStorage.setItem("hrms_recruitment_pending_tab", recruitmentRewrite.tab);
      } catch (e) {}
      if (window.location.hash !== "#" + recruitmentRewrite.hash) {
        history.replaceState(null, "", "#" + recruitmentRewrite.hash);
      }
      key = recruitmentRewrite.hash;
    }

    var PAYROLL_HASH_REWRITE = {
      "payroll-overview": "workflow",
      "process-payroll": "workflow",
      "process-payroll-v2": "workflow",
      "payroll-review": "workflow",
      "payroll-records": "history",
      "payroll-company-settings": "workflow",
      "salary-structure": "workflow"
    };
    if (PAYROLL_HASH_REWRITE[key]) {
      var payrollSection = PAYROLL_HASH_REWRITE[key];
      var payrollEmployeeId = "";
      try {
        var payrollRewriteUrl = new URL(window.location.href);
        payrollEmployeeId = payrollRewriteUrl.searchParams.get("employee_id") || "";
        if (key === "salary-structure" && payrollEmployeeId) {
          try { sessionStorage.setItem("hrms_employee_open_tab", "salary"); } catch (salaryTabError) {}
          payrollRewriteUrl.searchParams.set("employee_id", payrollEmployeeId);
          payrollRewriteUrl.hash = "employee-details";
          history.replaceState(null, "", payrollRewriteUrl.pathname + payrollRewriteUrl.search + payrollRewriteUrl.hash);
          key = "employee-details";
        } else {
          payrollRewriteUrl.hash = "payroll";
          payrollRewriteUrl.searchParams.set("payroll_section", payrollSection);
          history.replaceState(null, "", payrollRewriteUrl.pathname + payrollRewriteUrl.search + payrollRewriteUrl.hash);
          key = "payroll";
        }
      } catch (payrollRewriteError) {
        history.replaceState(null, "", "#payroll");
        key = "payroll";
      }
    }

    if (APPRAISAL_HASH_REWRITE[key]) {
      var rewrite = APPRAISAL_HASH_REWRITE[key];
      try {
        if (rewrite.tab) sessionStorage.setItem("hrms_appraisal_pending_tab", rewrite.tab);
        if (rewrite.stage) sessionStorage.setItem("hrms_appraisal_pending_stage", rewrite.stage);
      } catch (e) {}
      if (window.location.hash !== "#" + rewrite.hash) {
        history.replaceState(null, "", "#" + rewrite.hash);
      }
      key = rewrite.hash;
    }

    var resolvedRoute = resolveRoute(key);
    var route = resolvedRoute.route;
    var routeKey = resolvedRoute.routeKey;

    if (route && route.partial && route.partial !== "invalid-route" && isSafeRouteKey(routeKey) && !isNonShellHashKey(routeKey)) {
      lastValidRouteKey = routeKey;
    } else if (route && route.partial === "invalid-route" && isNonShellHashKey(key)) {
      // Defensive: never render the not-found page for widget hashes.
      var fallbackRoute = lastValidRouteKey || "dashboard";
      if (window.location.hash !== "#" + fallbackRoute) {
        history.replaceState(null, "", "#" + fallbackRoute);
      }
      return;
    }

    // Process Payroll owns the shell ?month= value. Other routes must not keep
    // it, otherwise a later page that forwards the query string would inherit
    // a payroll month it did not select.
    if (["process-payroll", "process-payroll-v2", "payroll"].indexOf(route.partial || routeKey) === -1) {
      try {
        var payrollUrl = new URL(window.location.href);
        var payrollQueryChanged = false;
        if (payrollUrl.searchParams.has("month")) {
          payrollUrl.searchParams.delete("month");
          payrollQueryChanged = true;
        }
        if (payrollUrl.searchParams.has("payroll_section")) {
          payrollUrl.searchParams.delete("payroll_section");
          payrollQueryChanged = true;
        }
        if (payrollQueryChanged) {
          history.replaceState(null, "", payrollUrl.pathname + payrollUrl.search + payrollUrl.hash);
        }
      } catch (payrollUrlError) {}
    }

    updatePageTitle(route.title);
    setActiveNav(routeKey, route.group);
    closeMobileSidebar();

    var content = document.getElementById("appContent");
    if (!content) return;

    // Every HRMS route is a new workspace. Do not preserve the previous page's
    // scroll offset, otherwise the next page (especially Dashboard) can render
    // with its header/hero already clipped above the visible area.
    if (typeof content.scrollTo === "function") {
      content.scrollTo({ top: 0, left: 0, behavior: "auto" });
    } else {
      content.scrollTop = 0;
      content.scrollLeft = 0;
    }

    setContentHtml(content, renderLoading(route));

    try {
      await initializeAttendanceDefaultsOnEntry();
      if (requestId !== currentRouteRequestId) return;
      var html = await fetchPartial(route.partial || routeKey, route.query || null);
      if (requestId !== currentRouteRequestId) return;
      setContentHtml(content, html);
      // HTML replacement can change scroll metrics. Re-assert the route origin
      // before page-specific initializers/custom scrollbar observers run.
      content.scrollTop = 0;
      content.scrollLeft = 0;
      refreshIcons();
      runPageInit(routeKey, route);
      content.dispatchEvent(new CustomEvent("hrms:page-loaded", {
        bubbles: true, detail: { routeKey: routeKey, route: route }
      }));
    } catch (error) {
      if (requestId !== currentRouteRequestId) return;
      setContentHtml(content, renderLoadError(route, error));
      refreshIcons();
    }
  }

  var dashboardResumePending = null;
  function refreshVisibleDashboard() {
    var current = document.querySelector('#appContent [data-hrms-dashboard]');
    var resolved = resolveRoute(getRouteKey());
    if (!current || resolved.routeKey !== 'dashboard' || dashboardResumePending) return;
    var routeId = currentRouteRequestId, hash = window.location.hash, search = window.location.search;
    dashboardResumePending = fetchPartial('dashboard', resolved.route.query || null).then(function (html) {
      if (!current.isConnected || routeId !== currentRouteRequestId || hash !== window.location.hash || search !== window.location.search) return;
      var parsed = new DOMParser().parseFromString(html, 'text/html');
      var next = parsed.querySelector('[data-hrms-dashboard]');
      if (!next) throw new Error('Dashboard refresh did not return a dashboard.');
      current.replaceWith(document.importNode(next, true));
      refreshIcons();
    }).catch(function (error) { console.warn('[HRMS dashboard resume]', error); }).finally(function () { dashboardResumePending = null; });
    return dashboardResumePending;
  }

  async function fetchPartial(partialName, routeQuery) {
    if (!partialName) throw new Error("Missing partial name.");
    var url = getPageEndpoint() + "/" + encodeURIComponent(partialName);

    var partialsWithQuery = [
      "appraisals",
      "employee-careers",
      "recruitment-dashboard",
      "recruitment-hiring-jobs",
      "recruitment-candidate-pipeline",
      "recruitment-selection-offers",
      "recruitment-onboarding",
      "recruitment-setup",
      "appraisal-dashboard",
      "my-appraisal",
      "team-appraisals",
      "appraisal-setup",
      "review-finalize",
      "appraisal-overview",
      "appraisal-self-review",
      "appraisal-team-reviews",
      "appraisal-approval-desk",
      "appraisal-cycles",
      "appraisal-form-templates",
      "appraisal-calibration",
      "appraisal-final-results",
      "appraisal-history",
      "appraisal-reports",
      "appraisal-settings",
      "employee-details",
      "department-details",
      "designation-details",
      "recruitment-onboarding-workspace",
      "recruitment-job-details",
      "messages",
      // Daily Attendance owns an intentionally clean filter lifecycle. Do not
      // forward unrelated/stale shell query parameters (for example an old
      // department_id) into its server-rendered bootstrap. Authentication
      // query keys are still added below by appendAuthQuery().
      "monthly-attendance",
      "attendance-workbench",
      "salary-structure",
      "payroll",
      "requests"
    ];

    if (partialsWithQuery.indexOf(partialName) !== -1 && window.location.search) {
      url += window.location.search;
    }

    // Dashboard reporting period. Forward only its own filter keys, never unrelated shell query values.
    if (partialName === "dashboard") {
      try {
        var dashParams = new URL(window.location.href).searchParams;
        var dashPeriod = String(dashParams.get("period") || "").toLowerCase();
        if (["today", "week", "month", "custom"].indexOf(dashPeriod) !== -1) {
          url += (url.indexOf("?") >= 0 ? "&" : "?") + "period=" + encodeURIComponent(dashPeriod);
          if (dashPeriod === "custom") {
            var dashFrom = dashParams.get("from") || "", dashTo = dashParams.get("to") || "";
            if (/^\d{4}-\d{2}-\d{2}$/.test(dashFrom) && /^\d{4}-\d{2}-\d{2}$/.test(dashTo)) {
              url += "&from=" + encodeURIComponent(dashFrom) + "&to=" + encodeURIComponent(dashTo);
            }
          }
        }
      } catch (dashQueryError) {}
    }

    if (routeQuery && typeof routeQuery === "object") {
      Object.keys(routeQuery).forEach(function (name) {
        var value = routeQuery[name];
        if (value === null || value === undefined || value === "") return;
        url += (url.indexOf("?") >= 0 ? "&" : "?")
          + encodeURIComponent(name) + "=" + encodeURIComponent(String(value));
      });
    }

    if (partialName === "process-payroll" || partialName === "process-payroll-v2") {
      var payrollMonth = "";
      try {
        payrollMonth = new URL(window.location.href).searchParams.get("month") || "";
      } catch (payrollMonthError) {
        payrollMonth = "";
      }
      if (/^\d{4}-\d{2}$/.test(payrollMonth)) {
        payrollMonth += "-01";
      }
      if (/^\d{4}-\d{2}-\d{2}$/.test(payrollMonth)) {
        url += (url.indexOf("?") >= 0 ? "&" : "?") + "month=" + encodeURIComponent(payrollMonth);
      }
    }

    var recruitmentWorkspacePages = ["recruitment-hiring-jobs", "recruitment-selection-offers", "recruitment-onboarding", "recruitment-setup"];
    if (recruitmentWorkspacePages.indexOf(partialName) !== -1) {
      var recruitmentTab = "";
      try {
        recruitmentTab = sessionStorage.getItem("hrms_recruitment_pending_tab")
          || sessionStorage.getItem("hrms_recruitment_ws_tab_" + partialName)
          || "";
        sessionStorage.removeItem("hrms_recruitment_pending_tab");
      } catch (e) { recruitmentTab = ""; }
      if (partialName === "recruitment-hiring-jobs" && recruitmentTab === "requests") {
        recruitmentTab = "board";
      }
      if (recruitmentTab) {
        url += (url.indexOf("?") >= 0 ? "&" : "?") + "tab=" + encodeURIComponent(recruitmentTab);
      }
    }

    var workspacePages = ["appraisal-dashboard", "my-appraisal", "team-appraisals", "appraisal-setup", "review-finalize"];
    if (workspacePages.indexOf(partialName) !== -1) {
      var tab = "";
      var stage = "";
      try {
        tab = sessionStorage.getItem("hrms_appraisal_pending_tab")
          || sessionStorage.getItem("hrms_appraisal_ws_tab_" + partialName)
          || "";
        stage = sessionStorage.getItem("hrms_appraisal_pending_stage") || "";
        sessionStorage.removeItem("hrms_appraisal_pending_tab");
        sessionStorage.removeItem("hrms_appraisal_pending_stage");
      } catch (e) { tab = ""; stage = ""; }

      // Normalize legacy tab aliases into current Review & Finalize vocabulary.
      if (partialName === "review-finalize") {
        var legacyTab = String(tab || "").toLowerCase();
        if (legacyTab === "approval" || legacyTab === "appraisal-approval" || legacyTab === "appraisal-approval-desk") {
          tab = "queue";
          if (!stage) stage = "department";
        } else if (legacyTab === "calibration" || legacyTab === "appraisal-calibration") {
          tab = "queue";
          if (!stage) stage = "calibration";
        } else if (legacyTab === "final-results" || legacyTab === "appraisal-final-results") {
          tab = "results";
          if (!stage) stage = "publish";
        }
      }

      if (tab) {
        url += (url.indexOf("?") >= 0 ? "&" : "?") + "tab=" + encodeURIComponent(tab);
      }
      if (stage) {
        url += (url.indexOf("?") >= 0 ? "&" : "?") + "workflow_stage=" + encodeURIComponent(stage);
      }
    }

    url = appendAuthQuery(url);

    var res = await fetch(url, {
      method: "GET", credentials: "same-origin", cache: "no-store",
      headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" }
    });
    var text = await res.text();
    if (!res.ok) {
      if (window.HRMSDiag) {
        window.HRMSDiag.requestFailure(diagLabelFor(partialName), {
          url: url,
          method: "GET",
          status: res.status,
          contentType: res.headers ? res.headers.get("Content-Type") : "",
          body: text
        });
      }
      throw new Error("Page request failed with status " + res.status + serverErrorDetail(text));
    }
    return text;
  }

  /* Console prefix per HRMS area, so the three live failures are easy to tell apart. */
  function diagLabelFor(partialName) {
    var key = String(partialName || "");
    if (key.indexOf("employee") === 0) return "[HRMS Employee Directory]";
    if (key.indexOf("daily-attendance") === 0) return "[HRMS Daily Attendance]";
    var route = ROUTES[key];
    return "[HRMS " + ((route && route.title) || key || "Page") + "]";
  }

  /* The server sends a description with its 4xx/5xx body; without this the UI
     would report only a bare status code and the real cause stays invisible. */
  function serverErrorDetail(body) {
    var parsed = window.HRMSDiag ? window.HRMSDiag.parseBody(body) : null;
    var detail = parsed ? parsed.message : "";
    if (!detail) return "";
    if (detail.length > 300) detail = detail.slice(0, 300) + "...";
    return " - " + detail;
  }

  function getPageEndpoint() {
    var c = window.HRMS_ADMIN && window.HRMS_ADMIN.endpoints && window.HRMS_ADMIN.endpoints.page;
    if (c) return String(c).replace(/\/+$/, "");
    var base = String((window.HRMS_ADMIN && window.HRMS_ADMIN.baseUrl) || (document.body && document.body.dataset.baseUrl) || "/").replace(/\/+$/, "");
    if (base.includes("/index.php")) return base + "/hrms/admin/page";
    if (window.location.pathname.includes("/index.php/")) return window.location.pathname.split("/index.php/")[0] + "/index.php/hrms/admin/page";
    return base + "/hrms/admin/page";
  }

  /* ══════════════════════════════════════════════════════════
     CONTENT INJECTION
  ══════════════════════════════════════════════════════════ */

  function setContentHtml(container, html) {
    container.innerHTML = html;
    window.EFactorWebViewLifecycle.prune();
    Array.from(container.querySelectorAll("script")).forEach(function (old) {
      var neo = document.createElement("script");
      Array.from(old.attributes).forEach(function (a) { neo.setAttribute(a.name, a.value); });
      if (!old.src) neo.textContent = old.textContent;
      old.replaceWith(neo);
    });
  }

  /* ══════════════════════════════════════════════════════════
     NAVIGATION HELPERS
  ══════════════════════════════════════════════════════════ */

  function updatePageTitle(title) {
    var el = document.getElementById("pageTitle");
    if (el) el.textContent = title || "Dashboard";
  }

  function setActiveNav(routeKey, group) {
    var navRouteKey = routeKey === "recruitment-selection-offers" ? "recruitment-candidate-pipeline" : (routeKey === "process-payroll-v2" ? "process-payroll" : routeKey);
    document.querySelectorAll("[data-route]").forEach(function (el) {
      el.classList.toggle("active", el.dataset.route === navRouteKey);
    });
    closeAllGroups();
    if (group) toggleGroup(group, true);
  }

  /* ══════════════════════════════════════════════════════════
     LUCIDE ICONS
  ══════════════════════════════════════════════════════════ */

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  /* ══════════════════════════════════════════════════════════
     LOADING / ERROR TEMPLATES
  ══════════════════════════════════════════════════════════ */

  var ROUTE_LOADER_SVG = '<svg class="ems-route-spinner" aria-hidden="true" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/><path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/></svg>';

  function routeLoaderHtml(mode, label) {
    var variant = mode === "inline" ? " is-inline" : ((mode === "panel" || mode === "compact") ? " is-compact" : "");
    var title = escapeHtml(label || "Loading");
    return '<section class="ems-route-loader' + variant + '" role="status" aria-live="polite" aria-label="' + title + '">' + ROUTE_LOADER_SVG + '<span class="ems-route-spinner-sr">' + title + '</span></section>';
  }

  window.hrmsLoadingHtml = routeLoaderHtml;

  function renderLoading(route) {
    return routeLoaderHtml("page", "Loading " + ((route && route.title) || "HRMS"));
  }

  function renderLoadError(route, error) {
    var msg = (error && error.message) ? error.message : String(error || "Unknown error");
    return '<section class="placeholder-page"><article class="placeholder-card"><span class="placeholder-kicker"><i data-lucide="triangle-alert"></i> Error</span><h2>Unable to load ' + escapeHtml(route.title || "page") + '</h2><p>' + escapeHtml(msg) + '</p><div class="placeholder-note">Route: ' + escapeHtml(getPageEndpoint()) + '/' + escapeHtml(route.partial || "") + '</div></article></section>';
  }

  /* ══════════════════════════════════════════════════════════
     UTILITIES
  ══════════════════════════════════════════════════════════ */

  function escapeHtml(v) {
    return String(v == null ? "" : v).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
  }

  function cssEscape(v) {
    if (window.CSS && typeof window.CSS.escape === "function") return window.CSS.escape(v);
    return String(v).replace(/["\\]/g, "\\$&");
  }

})();
