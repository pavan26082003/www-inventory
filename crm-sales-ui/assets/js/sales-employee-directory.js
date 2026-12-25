window.SC = window.SC || {};

SC.mountSalesEmployeeDirectory = function () {
  var host = document.getElementById("scEdMount");
  if (!host || host.getAttribute("data-ready") === "1") return;
  host.setAttribute("data-ready", "1");
  var state = { users: [], roles: [], branches: [], departments: [], summary: {}, verified: null, editingId: 0 };
  var here = (location.hash || "#sales/employees").split("?")[0];
  var crm = here.indexOf("#crm/") === 0;

  host.innerHTML =
    SC.crumbs([{ href: crm ? "#crm/dashboard" : "#sales/dashboard", label: crm ? "CRM" : "Sales" }, { href: here, label: "Employee Directory" }]) +
    SC.pageHead(
      "Employee Directory",
      "Verify the Factor account, choose the Sales role and branch, then save. Sales and CRM share this directory.",
      '<button type="button" class="btn btn-sm" id="scEdRefresh">Refresh</button>' +
      '<button type="button" class="btn btn-sm" id="scEdReload">Reload Directory</button>' +
      '<button type="button" class="btn btn-primary btn-sm" id="scEdAdd">Add Employee</button>'
    ) +
    '<div id="scEdKpis" class="grid g-3 crm-kpi-grid" style="margin-bottom:14px"></div>' +
    '<div id="scEdStatus" class="card" style="display:none;margin-bottom:14px"><div class="card-b"></div></div>' +
    '<div class="card" style="margin-bottom:14px"><div class="card-b" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">' +
    '<input id="scEdSearch" class="input" type="search" placeholder="Search name, email, Factor ID, role…" style="max-width:320px">' +
    '<select id="scEdIdentityFilter" class="select"><option value="">All identities</option><option value="verified">Verified User</option><option value="needs_verify">Needs to Verify</option><option value="not_registered">Not Registered</option><option value="active">Active</option><option value="inactive">Inactive</option></select>' +
    '<span class="page-sub" id="scEdCount" style="margin-left:auto">0 employees</span></div></div>' +
    '<div id="scEdTable"></div>';

  function setStatus(message, ok) {
    var card = document.getElementById("scEdStatus");
    if (!card) return;
    if (!message) {
      card.style.display = "none";
      return;
    }
    card.style.display = "";
    card.querySelector(".card-b").innerHTML = '<span style="color:' + (ok ? "var(--ok)" : "var(--danger)") + '">' + SC.esc(message) + "</span>";
  }

  function chip(label, kind) {
    return '<span class="chip' + (kind ? " " + kind : "") + '">' + SC.esc(label || "—") + "</span>";
  }

  function identityKind(label) {
    if (label === "Verified User") return "chip-ok";
    if (label === "Inactive") return "chip-dead";
    return "chip-warn";
  }

  function formatWhen(value) {
    if (!value || value === "0000-00-00 00:00:00") return "—";
    var date = new Date(String(value).replace(" ", "T"));
    if (isNaN(date.getTime())) return value;
    return date.toLocaleString();
  }

  function renderKpis() {
    var summary = state.summary || {};
    var box = document.getElementById("scEdKpis");
    if (!box) return;
    box.innerHTML =
      SC.kpi("Total users", summary.total_users || 0, here) +
      SC.kpi("Active", summary.active_users || 0, here) +
      SC.kpi("With role", summary.assigned_users || 0, here) +
      SC.kpi("Active roles", summary.active_roles || 0, here) +
      SC.kpi("Verified identities", summary.verified_identities || 0, here) +
      SC.kpi("Pending invitations", summary.pending_invitations || 0, here);
  }

  function filtered() {
    var term = String((document.getElementById("scEdSearch") || {}).value || "").toLowerCase().trim();
    var filter = String((document.getElementById("scEdIdentityFilter") || {}).value || "");
    return (state.users || []).filter(function (user) {
      var blob = [user.display_name, user.work_email, user.role_names, user.branch_id, user.external_user_id, user.identity_label, user.department].join(" ").toLowerCase();
      if (term && blob.indexOf(term) < 0) return false;
      if (!filter) return true;
      if (filter === "active" || filter === "inactive") return String(user.status || "").toLowerCase() === filter;
      if (filter === "verified") return user.identity_label === "Verified User";
      if (filter === "needs_verify") return user.identity_label === "Needs to Verify";
      if (filter === "not_registered") return user.identity_label === "Not Registered";
      return true;
    });
  }

  function renderTable() {
    var rows = filtered();
    var count = document.getElementById("scEdCount");
    if (count) count.textContent = rows.length + " employee" + (rows.length === 1 ? "" : "s");
    var body = rows.map(function (user) {
      var status = String(user.status || "active").toLowerCase();
      return {
        cells: [
          "<strong>" + SC.esc(user.display_name || "—") + "</strong><div class=\"page-sub\">" + SC.esc(user.work_email || "") + "</div>",
          SC.esc(user.main_user_id || user.external_user_id || "—"),
          chip(user.identity_label || "Not Registered", identityKind(user.identity_label)) +
            (user.login_label ? '<div class="page-sub">' + SC.esc(user.login_label) + "</div>" : ""),
          SC.esc(formatWhen(user.last_login_at)),
          SC.esc(user.access_level || "—"),
          SC.esc(user.role_names || "Unassigned"),
          chip(status === "active" ? "Active" : "Inactive", status === "active" ? "chip-ok" : "chip-dead"),
          '<button type="button" class="btn btn-sm" data-details="' + SC.esc(user.id) + '">Details</button> ' +
          '<button type="button" class="btn btn-sm" data-edit="' + SC.esc(user.id) + '">Edit</button> ' +
          (user.identity_label === "Not Registered" && user.work_email
            ? '<button type="button" class="btn btn-sm" data-invite="' + SC.esc(user.id) + '">Invite</button> '
            : "") +
          '<button type="button" class="btn btn-sm" data-remove="' + SC.esc(user.id) + '">Delete</button>'
        ]
      };
    });
    document.getElementById("scEdTable").innerHTML = SC.table(
      ["Employee", "Factor ID", "eFactor Status", "Last Login", "ERP Access", "Sales Role", "Status", "Actions"],
      body
    );
  }

  function options(items, valueKey, labelKey, emptyLabel) {
    var html = '<option value="">' + SC.esc(emptyLabel || "Select") + "</option>";
    (items || []).forEach(function (item) {
      if (typeof item === "string") {
        html += '<option value="' + SC.esc(item) + '">' + SC.esc(item) + "</option>";
        return;
      }
      html += '<option value="' + SC.esc(item[valueKey]) + '">' + SC.esc(item[labelKey]) + "</option>";
    });
    return html;
  }

  function load() {
    setStatus("", true);
    document.getElementById("scEdTable").innerHTML = '<div class="card"><div class="card-b page-sub">Loading employees…</div></div>';
    SC.api("employees/directory").then(function (data) {
      state.users = (data && data.users) || [];
      state.roles = (data && data.roles) || [];
      state.branches = (data && data.branches) || [];
      state.departments = (data && data.departments) || [];
      state.summary = (data && data.summary) || {};
      renderKpis();
      renderTable();
      if (data && data.message) setStatus(data.message, false);
    }).catch(function (err) {
      document.getElementById("scEdTable").innerHTML = '<div class="card"><div class="card-b" style="color:var(--danger)">' + SC.esc((err && err.message) || "Unable to load the employee directory.") + "</div></div>";
    });
  }

  function findUser(id) {
    id = String(id);
    for (var i = 0; i < state.users.length; i++) {
      if (String(state.users[i].id) === id) return state.users[i];
    }
    return null;
  }

  function formHtml(user) {
    return '<div class="form-section"><h3 style="margin:0 0 4px">Verify eFactor</h3><p class="page-sub">Factor ID, email, name, or phone is enough. The employee is saved only when you click Save Employee.</p>' +
      '<div class="form-grid" style="margin-top:12px">' +
      '<div class="field"><label>Factor / Main User ID</label><input id="scEdExternalId" class="input" inputmode="numeric" placeholder="e.g. 177" value="' + SC.esc(user ? (user.external_user_id || "") : "") + '"></div>' +
      '<div class="field"><label>Phone Number</label><input id="scEdPhone" class="input" placeholder="Enter phone number" value="' + SC.esc(user ? (user.phone || "") : "") + '"></div>' +
      '<div class="field" style="grid-column:1 / -1"><label>Full Name</label><input id="scEdName" class="input" required placeholder="Enter employee full name" value="' + SC.esc(user ? (user.display_name || "") : "") + '"></div>' +
      '<div class="field" style="grid-column:1 / -1"><label>Email</label><input id="scEdEmail" class="input" type="email" required placeholder="Enter work email address" value="' + SC.esc(user ? (user.work_email || "") : "") + '"></div>' +
      '<div class="field" style="grid-column:1 / -1"><button type="button" class="btn btn-primary btn-sm" id="scEdVerify">Verify eFactor</button> <button type="button" class="btn btn-sm" id="scEdInvite" style="display:none">Send App Invitation</button><div id="scEdVerifyNote" class="page-sub" style="margin-top:8px"></div></div>' +
      "</div></div>" +
      '<div class="form-section" style="margin-top:14px"><h3 style="margin:0 0 4px">Work Details</h3><p class="page-sub">The Sales role stays in Sales. Sales/CRM access is granted only after Factor verifies the account.</p>' +
      '<div class="form-grid" style="margin-top:12px">' +
      '<div class="field"><label>Department</label><select id="scEdDepartment" class="select">' + options(state.departments, null, null, "Select department") + "</select></div>" +
      '<div class="field"><label>Designation</label><input id="scEdDesignation" class="input" placeholder="e.g. Sales Executive" value="' + SC.esc(user ? (user.designation || "") : "") + '"></div>' +
      '<div class="field"><label>User access level</label><select id="scEdAccess" class="select"><option value="">Select access level</option><option value="viewer">Viewer</option><option value="operator">Operator</option><option value="manager">Manager</option><option value="admin">Admin</option><option value="owner">Owner</option><option value="restricted">Restricted</option></select></div>' +
      '<div class="field"><label>Sales Role</label><select id="scEdRole" class="select">' + options(state.roles, "id", "role_name", "Select Sales role") + "</select></div>" +
      '<div class="field"><label>Branch</label><select id="scEdBranch" class="select">' + options(state.branches, "id", "branch_name", "Select branch") + "</select></div>" +
      '<div class="field"><label>Status</label><select id="scEdRecordStatus" class="select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>' +
      '<div class="field" style="grid-column:1 / -1"><label class="settings-check"><input id="scEdGrant" type="checkbox"> Allow Sales/CRM module access</label><div class="page-sub">Available after the Factor account is verified.</div></div>' +
      "</div></div>" +
      '<div class="form-section" style="margin-top:14px"><h3 style="margin:0 0 4px">Individual Permissions</h3><p class="page-sub">Fine-grained permissions follow the Sales role after it is assigned.</p></div>';
  }

  function applyForm(user) {
    state.verified = user ? { external_user_id: user.external_user_id, usable: true } : null;
    var access = document.getElementById("scEdAccess");
    var grant = document.getElementById("scEdGrant");
    var department = document.getElementById("scEdDepartment");
    var role = document.getElementById("scEdRole");
    var branch = document.getElementById("scEdBranch");
    var status = document.getElementById("scEdRecordStatus");
    if (department) department.value = user ? (user.department || "") : "";
    if (access) {
      access.value = user ? (user.access_level || "") : "";
      access.disabled = !state.verified;
    }
    if (role) role.value = user ? (user.role_key || "") : "";
    if (branch) branch.value = user ? (user.branch_id || "") : ((state.branches[0] || {}).id || "");
    if (status) status.value = user ? (user.status || "active") : "active";
    if (grant) {
      grant.checked = !!(user && user.status === "active");
      grant.disabled = !state.verified;
    }
  }

  function openForm(user) {
    state.editingId = user ? user.id : 0;
    SC.modal(
      user ? "Edit Employee" : "Add Employee",
      formHtml(user),
      '<button type="button" class="btn" data-close-modal>Close</button><button type="button" class="btn btn-primary" id="scEdSave">Save Employee</button>',
      true
    );
    applyForm(user);
    document.getElementById("scEdVerify").addEventListener("click", verify);
    document.getElementById("scEdInvite").addEventListener("click", sendInvite);
    document.getElementById("scEdSave").addEventListener("click", save);
  }

  function sendInvite() {
    var email = (document.getElementById("scEdEmail") || {}).value || "";
    var note = document.getElementById("scEdVerifyNote");
    var button = document.getElementById("scEdInvite");
    if (button) button.disabled = true;
    if (note) note.textContent = "Sending the app invitation…";
    SC.api("employees/invite", {
      method: "POST",
      body: {
        email: email,
        display_name: (document.getElementById("scEdName") || {}).value || "",
        phone: (document.getElementById("scEdPhone") || {}).value || ""
      }
    }).then(function (res) {
      var message = (res && res.message) || "Invitation sent.";
      if (note) note.textContent = message;
      SC.toast(message);
    }).catch(function (err) {
      var message = (err && err.message) || "Invitation email could not be delivered.";
      if (note) note.textContent = message;
      SC.toast(message, true);
    }).then(function () {
      if (button) button.disabled = false;
    });
  }

  function verify() {
    var note = document.getElementById("scEdVerifyNote");
    if (note) note.textContent = "Checking Factor…";
    SC.api("employees/verify-factor", {
      method: "POST",
      body: {
        external_user_id: document.getElementById("scEdExternalId").value,
        phone: document.getElementById("scEdPhone").value,
        display_name: document.getElementById("scEdName").value,
        email: document.getElementById("scEdEmail").value
      }
    }).then(function (res) {
      var person = (res && res.user) || {};
      state.verified = res && res.usable ? person : null;
      if (res && res.found && person.display_name) document.getElementById("scEdName").value = person.display_name;
      if (res && res.found && person.email) document.getElementById("scEdEmail").value = person.email;
      if (res && res.found && person.external_user_id) document.getElementById("scEdExternalId").value = person.external_user_id;
      var grant = document.getElementById("scEdGrant");
      var access = document.getElementById("scEdAccess");
      if (grant) grant.disabled = !state.verified;
      if (access) access.disabled = !state.verified;
      var invite = document.getElementById("scEdInvite");
      if (invite) invite.style.display = res && res.found ? "none" : "";
      if (note) note.textContent = (res && res.message) || "Factor check finished.";
    }).catch(function (err) {
      state.verified = null;
      if (note) note.textContent = (err && err.message) || "Factor check failed.";
    });
  }

  function save() {
    var body = {
      id: state.editingId || 0,
      external_user_id: document.getElementById("scEdExternalId").value,
      phone: document.getElementById("scEdPhone").value,
      display_name: document.getElementById("scEdName").value,
      email: document.getElementById("scEdEmail").value,
      department: document.getElementById("scEdDepartment").value,
      designation: document.getElementById("scEdDesignation").value,
      access_level: document.getElementById("scEdAccess").value,
      role_key: document.getElementById("scEdRole").value,
      branch_id: document.getElementById("scEdBranch").value,
      status: document.getElementById("scEdRecordStatus").value,
      can_login: document.getElementById("scEdGrant").checked ? 1 : 0
    };
    var path = state.editingId ? "employees/update" : "employees/save";
    setStatus("Saving…", true);
    SC.api(path, { method: "POST", body: body }).then(function (res) {
      SC.toast((res && res.message) || "Employee saved.");
      SC.closeModal();
      load();
    }).catch(function (err) {
      var message = (err && err.message) || "Employee could not be saved.";
      var note = document.getElementById("scEdVerifyNote");
      if (note) note.textContent = message;
      setStatus(message, false);
    });
  }

  function showDetails(user) {
    SC.modal("Employee details",
      '<div class="form-grid">' +
      "<div class=\"field\"><label>Name</label><div>" + SC.esc(user.display_name || "—") + "</div></div>" +
      "<div class=\"field\"><label>Email</label><div>" + SC.esc(user.work_email || "—") + "</div></div>" +
      "<div class=\"field\"><label>Factor ID</label><div>" + SC.esc(user.external_user_id || "—") + "</div></div>" +
      "<div class=\"field\"><label>eFactor status</label><div>" + SC.esc(user.identity_label || "—") + "</div></div>" +
      "<div class=\"field\"><label>Last login</label><div>" + SC.esc(formatWhen(user.last_login_at)) + "</div></div>" +
      "<div class=\"field\"><label>Sales role</label><div>" + SC.esc(user.role_names || "—") + "</div></div>" +
      "<div class=\"field\"><label>Branch</label><div>" + SC.esc(user.branch_id || "—") + "</div></div>" +
      "<div class=\"field\"><label>Department</label><div>" + SC.esc(user.department || "—") + "</div></div>" +
      "<div class=\"field\"><label>Designation</label><div>" + SC.esc(user.designation || "—") + "</div></div>" +
      "<div class=\"field\"><label>Status</label><div>" + SC.esc(user.status || "—") + "</div></div>" +
      "</div>",
      '<button type="button" class="btn" data-close-modal>Close</button>',
      true
    );
  }

  host.addEventListener("click", function (event) {
    var target = event.target.closest("button");
    if (!target) return;
    if (target.id === "scEdAdd") openForm(null);
    if (target.id === "scEdRefresh" || target.id === "scEdReload") load();
    var details = target.getAttribute("data-details");
    var edit = target.getAttribute("data-edit");
    var inviteId = target.getAttribute("data-invite");
    var remove = target.getAttribute("data-remove");
    if (details) showDetails(findUser(details) || {});
    if (edit) openForm(findUser(edit));
    if (inviteId) {
      var invited = findUser(inviteId);
      if (!invited || !invited.work_email) return;
      target.disabled = true;
      SC.api("employees/invite", {
        method: "POST",
        body: { email: invited.work_email, display_name: invited.display_name || "", phone: invited.phone || "" }
      }).then(function (res) {
        SC.toast((res && res.message) || "Invitation sent.");
      }).catch(function (err) {
        setStatus((err && err.message) || "Invitation email could not be delivered.", false);
      }).then(function () {
        target.disabled = false;
      });
    }
    if (remove) {
      var person = findUser(remove);
      if (!person) return;
      if (!window.confirm("Remove " + (person.display_name || "this employee") + " from Sales? The Factor account stays.")) return;
      SC.api("employees/remove", { method: "POST", body: { id: person.id } }).then(function (res) {
        SC.toast((res && res.message) || "Employee removed.");
        load();
      }).catch(function (err) {
        setStatus((err && err.message) || "Employee could not be removed.", false);
      });
    }
  });
  document.getElementById("scEdSearch").addEventListener("input", renderTable);
  document.getElementById("scEdIdentityFilter").addEventListener("change", renderTable);
  load();
};
