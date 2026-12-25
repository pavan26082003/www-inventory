/* Additive Sales/CRM operations: role workspace, tasks, workbench, settings.
   Existing dashboards stay in place. This file only appends. */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.roleWorkspaceHtml = function (ws, onHome) {
  if (!ws || !ws.kind) return "";
  var sections = (ws.sections || []).map(function (sec) {
    var body = "";
    if (sec.metrics && sec.metrics.length) {
      body = '<div class="grid g-4">' + sec.metrics.map(function (m) {
        var val = typeof m.value === "number" && m.value > 999 ? SC.inrL(m.value) : SC.esc(String(m.value != null ? m.value : "—"));
        if (/target|revenue|pipeline|outstanding|achievement/i.test(String(m.label || "")) && typeof m.value === "number" && m.value > 100) val = SC.inrL(m.value);
        return SC.kpi(m.label, val, m.href || opsDrill(m.label));
      }).join("") + "</div>";
    } else if (sec.rows && sec.rows.length) {
      body = SC.table(["Employee", "Open deals", "Open tasks", "Load", "Workload"], sec.rows.map(function (r) {
        return { cells: [SC.esc(r.name || "Unmapped owner"), String(r.open_deals || 0), String(r.open_tasks || 0), String(r.load || 0), SC.esc(r.workload || "")] };
      }));
    } else if (sec.items && sec.items.length) {
      body = SC.table(["Item", "Detail", "Status"], sec.items.map(function (it) {
        return { cells: [
          SC.esc(it.title || it.label || "—"),
          SC.esc(it.related_label || it.amount || it.value || "—"),
          SC.esc(it.status_display || it.status || "")
        ]};
      }));
    } else {
      body = '<p class="page-sub">Nothing in this section yet.</p>';
    }
    return '<div class="card" style="margin-top:14px"><div class="card-h">' + SC.esc(sec.title || "Section") + '</div><div class="card-b">' + body + "</div></div>";
  }).join("");
  var head = onHome
    ? ""
    : "";
  var assignCard = (SC.canAssignWork && SC.canAssignWork())
    ? '<div class="card" style="margin-top:14px"><div class="card-b"><strong>Assign a task</strong><p class="page-sub">An owner or administrator can assign work to a manager, or to anyone else on the team.</p><button type="button" class="btn btn-primary btn-sm" data-action="ops-task-new" data-entity="general" data-label="Assigned by owner">Assign task</button></div></div>'
    : "";
  return '<div class="ops-addon" style="margin-top:18px">' +
    '<div class="page-sub" style="margin-bottom:6px">' + SC.esc(ws.title || "Operations") +
    (ws.additive ? " · added below the existing dashboard" : "") + "</div>" +
    head + assignCard + sections + "</div>";
};

function opsLoad(key, path, render) {
  var cur = SC.state[key];
  if (cur && cur.error && !cur._loading) return SC.empty(cur.error);
  if (cur && !cur._loading) return render(cur);
  if (!cur) {
    SC.state[key] = { _loading: true };
    SC.api(path).then(function (data) {
      SC.state[key] = data || {};
      SC.route();
    }).catch(function (err) {
      SC.state[key] = { error: (err && err.message) || "Unable to load" };
      SC.route();
    });
  }
  return SC.empty("Loading…");
}

SC.pages.workTasks = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var q = h.q || {};
  var manager = SC.canAssignWork && SC.canAssignWork();
  var view = q.view || (manager ? "pending" : "mine");
  if (manager && view === "mine") view = "pending";
  var tabs = manager
    ? [["pending", "Pending Work"], ["assigned", "Assigned By Me"], ["assigned_tasks", "Assigned Tasks"], ["team", "Team Tasks"], ["overdue", "Overdue"], ["completed", "Completed"]]
    : [["mine", "My Tasks"], ["overdue", "Overdue"], ["completed", "Completed"]];
  var headActions = (manager ? '<button type="button" class="btn btn-primary btn-sm" data-action="ops-task-new" data-entity="general" data-label="">+ Assign Task</button> ' : "") +
    '<a class="btn btn-sm" href="#sales/workbench">Team workbench</a>';
  var bar = '<div class="tabs" style="flex-wrap:wrap">' + tabs.map(function (t) {
    return '<a class="tab' + (view === t[0] ? " active" : "") + '" href="#sales/tasks?view=' + t[0] + '">' + t[1] + "</a>";
  }).join("") + "</div>";
  var head = SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/tasks", label: "Assigned Work" }]) +
    SC.pageHead("Assigned work", "Pending records and tasks are assigned from this desk. You do not have to open each page first.", headActions) + bar;
  if (view === "pending") {
    return head + opsLoad("opsPending", "operations/pending", function (data) {
      var groups = data.groups || [];
      var people = data.assignees || [];
      if (!groups.length) return '<div class="card"><div class="card-b page-sub">No pending work in your scope.</div></div>';
      return groups.map(function (g) {
        return '<div class="card" style="margin-top:14px"><div class="card-h">' + SC.esc(g.title) + ' <span class="chip">' + (g.items || []).length + "</span></div><div class=\"card-b\">" +
          SC.table(["Type", "Record", "Customer", "Current owner", "Team", "Status", "Priority", "Due / age", "Recommended action", "Assign to", ""], (g.items || []).map(function (r, i) {
            var key = g.key + "-" + i;
            var who = people.map(function (p) {
              return '<option value="' + p.user_id + '">' + SC.esc(p.name) + " · " + SC.esc(p.role || "—") + " · " + SC.esc(p.team || "No team") + " · " + (p.open_deals || 0) + " deals / " + (p.open_tasks || 0) + " tasks / " + SC.esc(p.workload || "Normal") + "</option>";
            }).join("");
            var assignBtn = '<button class="btn btn-sm btn-primary" data-action="ops-row-assign" data-mode="' + SC.esc(r.mode) + '" data-entity="' + SC.esc(r.entity_type) + '" data-id="' + SC.esc(String(r.id)) + '" data-num="' + SC.esc(String(r.numeric_id || "")) + '" data-label="' + SC.esc(r.record || r.id) + '" data-key="' + key + '" data-create="0">' + (r.mode === "task" ? "Assign task" : "Assign") + "</button>";
            var bothBtn = r.mode === "owner"
              ? ' <button class="btn btn-sm" data-action="ops-row-assign" data-mode="owner" data-entity="' + SC.esc(r.entity_type) + '" data-id="' + SC.esc(String(r.id)) + '" data-num="' + SC.esc(String(r.numeric_id || "")) + '" data-label="' + SC.esc(r.record || r.id) + '" data-key="' + key + '" data-create="1">Assign + Create Task</button>'
              : "";
            var buttons = r.mode === "view"
              ? (r.task_id ? '<a class="btn btn-sm" href="#sales/tasks/' + r.task_id + '">Open task</a>' : "—")
              : assignBtn + bothBtn;
            return { cells: [
              SC.esc(r.type) + (r.suggested ? ' <span class="chip">Suggested</span>' : ""),
              SC.esc(r.record || r.id),
              SC.esc(r.customer || "—"),
              SC.esc(r.owner || "Unassigned"),
              SC.esc(r.team || "—"),
              SC.statusChip(r.status || ""),
              SC.esc(r.priority || ""),
              SC.esc(r.age || "—"),
              SC.esc(r.action || ""),
              who ? '<select class="select ops-who" data-key="' + key + '">' + who + "</select>" : "—",
              buttons
            ]};
          })) + "</div></div>";
      }).join("");
    });
  }
  var qs = "view=" + encodeURIComponent(view);
  ["employee", "status", "priority", "entity", "overdue"].forEach(function (k) {
    if (q[k]) qs += "&" + k + "=" + encodeURIComponent(q[k]);
  });
  var filters = "";
  if (view === "assigned_tasks" || view === "team" || view === "assigned") {
    filters = '<div class="card" style="margin-bottom:14px"><div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap">' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '">All</a>' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '&overdue=1">Overdue</a>' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '&priority=High">High</a>' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '&entity=lead">Leads</a>' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '&entity=invoice">Invoices</a>' +
      '<a class="btn btn-sm" href="#sales/tasks?view=' + view + '&entity=order">Orders</a>' +
      "</div></div>";
  }
  return head + filters + opsLoad("opsTasks" + qs, "operations/tasks?" + qs, function (data) {
    var items = data.items || [];
    if (!items.length) return '<div class="card"><div class="card-b page-sub">Nothing in this tab.</div></div>';
    var manage = view === "assigned" || view === "assigned_tasks" || view === "team" || view === "overdue";
    return SC.table(["Task", "Customer / related", "Entity", "Assigned by", "Assigned to", "Priority", "Due", "Status", "Outcome", "Next action", ""], items.map(function (t) {
      var actions = '<a class="btn btn-sm" href="#sales/tasks/' + t.id + '">History</a>';
      if (manage && manager) {
        actions += ' <button class="btn btn-sm" data-action="ops-task-manage" data-id="' + t.id + '" data-task-action="reassign">Reassign</button>' +
          ' <button class="btn btn-sm" data-action="ops-task-manage" data-id="' + t.id + '" data-task-action="extend">Due date</button>' +
          ' <button class="btn btn-sm" data-action="ops-task-manage" data-id="' + t.id + '" data-task-action="priority">Priority</button>' +
          ' <button class="btn btn-sm" data-action="ops-task" data-id="' + t.id + '" data-task-action="cancel">Cancel</button>';
      }
      return { cells: [
        '<a href="#sales/tasks/' + t.id + '">' + SC.esc(t.title) + "</a>",
        SC.esc(t.related_label || "—"),
        SC.esc(t.related_entity_type || "General"),
        SC.esc(t.assigned_by_name || "—"),
        SC.esc(t.assigned_to_name || "—"),
        SC.esc(t.priority || ""),
        SC.esc(t.due_at || "—"),
        SC.statusChip(t.status_display || t.status),
        SC.esc(t.outcome || "—"),
        SC.esc(t.next_action || "—"),
        actions
      ]};
    }));
  });
};

SC.pages.workTaskDetail = function (id) {
  return opsLoad("opsTask" + id, "operations/tasks/" + id, function (t) {
    var history = (t.history || []).map(function (h) {
      return { cells: [SC.esc(h.created_at || ""), SC.esc(h.event_type || ""), SC.esc(h.note || ""), SC.esc(h.old_value || "—"), SC.esc(h.new_value || "—")] };
    });
    var actions = ["acknowledge", "start", "complete", "block"].map(function (a) {
      return '<button type="button" class="btn btn-sm" data-action="ops-task" data-id="' + t.id + '" data-task-action="' + a + '">' + a + "</button>";
    }).join(" ");
    return SC.crumbs([{ href: "#sales/tasks", label: "Assigned Work" }, { href: "#sales/tasks/" + id, label: t.task_no || id }]) +
      SC.pageHead(t.title || "Task", "Assigned work with a kept history.") +
      '<div class="card"><div class="card-b"><div class="kv">' +
      "<dt>Status</dt><dd>" + SC.esc(t.status || "") + "</dd>" +
      "<dt>Priority</dt><dd>" + SC.esc(t.priority || "") + "</dd>" +
      "<dt>Due</dt><dd>" + SC.esc(t.due_at || "—") + "</dd>" +
      "<dt>Instructions</dt><dd>" + SC.esc(t.instructions || t.description || "—") + "</dd>" +
      "<dt>Outcome</dt><dd>" + SC.esc(t.outcome || "—") + "</dd></div>" +
      '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' + actions + "</div></div></div>" +
      '<div class="card" style="margin-top:14px"><div class="card-h">History</div><div class="card-b">' +
      (history.length ? SC.table(["When", "Event", "Note", "From", "To"], history) : '<p class="page-sub">No history yet.</p>') +
      "</div></div>";
  });
};

SC.canAssignWork = function () {
  return SC.hasPerm("leads.assign") || SC.hasPerm("lead.assign") || SC.hasPerm("assignment.manage") || SC.hasPerm("sales.*") || (SC.isAdmin && SC.isAdmin());
};
SC.opsAssignOpen = function (entity, ids, ownerRole) {
  ids = [].concat(ids || []).filter(function (id) { return id != null && String(id) !== ""; });
  if (!ids.length) { SC.toast("Select a record first", true); return; }
  SC.state.opsAssign = { entity: entity, ids: ids, owner_role: ownerRole || "owner" };
  SC.api("operations/assignees").then(function (data) {
    var people = data.items || [];
    if (!people.length) { SC.toast("No employees are available for this team", true); return; }
    var options = people.map(function (p) {
      return '<option value="' + p.user_id + '">' + SC.esc(p.name) + " · " + SC.esc(p.role || "—") + " · " + SC.esc(p.team || "No team") + " · " + (p.open_leads || 0) + " leads / " + (p.open_tasks || 0) + " tasks / " + SC.esc(p.workload || "") + "</option>";
    }).join("");
    SC.modal("Assign",
      '<div class="field"><label>Assign to</label><select class="select" id="opsAssignee" style="width:100%">' + options + "</select></div>" +
      '<div class="field"><label>Reason</label><input class="input" id="opsAssignReason" placeholder="Why this person"></div>' +
      '<label class="settings-check"><input type="checkbox" id="opsAssignTask"> Create the first follow-up task</label>' +
      '<p class="page-sub">' + ids.length + " record(s). Workload is shown beside each employee.</p>",
      '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="ops-do-assign">Assign</button>');
  }).catch(function (err) { SC.toast((err && err.message) || "Employees could not be loaded", true); });
};
SC.opsTaskOpen = function (entity, id, label, userId) {
  SC.state.opsTask = { entity: entity || "general", id: id, label: label || "" };
  var types = [["general", "General"], ["lead", "Lead"], ["customer", "Customer"], ["contact", "Contact"], ["opportunity", "Opportunity"], ["deal", "Deal"], ["quotation", "Quotation"], ["po", "Customer PO"], ["order", "Sales Order"], ["invoice", "Invoice"], ["return", "Return"], ["contract", "Contract"]];
  SC.api("operations/assignees").then(function (data) {
    var options = (data.items || []).map(function (p) {
      var selected = String(p.user_id) === String(userId || "") ? " selected" : "";
      return '<option value="' + p.user_id + '"' + selected + ">" + SC.esc(p.name) + " · " + SC.esc(p.role || "—") + " · " + SC.esc(p.team || "No team") + " · " + (p.open_deals || 0) + " deals / " + (p.open_tasks || 0) + " tasks / " + SC.esc(p.workload || "Normal") + "</option>";
    }).join("");
    var typeOpts = types.map(function (t) {
      return '<option value="' + t[0] + '"' + (t[0] === (entity || "general") ? " selected" : "") + ">" + t[1] + "</option>";
    }).join("");
    SC.modal("Assign task",
      '<div class="field"><label>Title</label><input class="input" id="opsTaskTitle" value="' + SC.esc(label ? ("Follow up " + label) : "Follow up") + '"></div>' +
      '<div class="field"><label>Related type</label><select class="select" id="opsTaskType" style="width:100%">' + typeOpts + "</select></div>" +
      '<div class="field"><label>Related record</label><select class="select" id="opsTaskRecord" style="width:100%"><option value="">' + SC.esc(label || "None") + "</option></select></div>" +
      '<div class="field"><label>Assign to</label><select class="select" id="opsTaskWho" style="width:100%">' + options + "</select></div>" +
      '<div class="field"><label>Priority</label><select class="select" id="opsTaskPriority"><option>Medium</option><option>High</option><option>Low</option><option>Urgent</option></select></div>' +
      '<div class="form-grid"><div class="field"><label>Due date</label><input class="input" id="opsTaskDate" type="date"></div><div class="field"><label>Due time</label><input class="input" id="opsTaskTime" type="time" value="17:00"></div></div>' +
      '<div class="field"><label>Instructions</label><textarea class="textarea" id="opsTaskNote"></textarea></div>',
      '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="ops-do-task">Assign task</button>');
    var typeEl = document.getElementById("opsTaskType");
    function loadRecords() {
      var type = typeEl ? typeEl.value : "general";
      var box = document.getElementById("opsTaskRecord");
      if (!box || type === "general") return;
      SC.api("operations/related?type=" + encodeURIComponent(type)).then(function (pack) {
        var cur = box.value;
        box.innerHTML = '<option value="">Select record</option>' + (pack.items || []).map(function (r) {
          var val = r.id + "|" + r.ref + "|" + r.label;
          return '<option value="' + SC.esc(val) + '">' + SC.esc(r.ref + " · " + r.label) + "</option>";
        }).join("");
        if (cur) box.value = cur;
      }).catch(function () {});
    }
    if (typeEl) typeEl.addEventListener("change", loadRecords);
    if (entity && entity !== "general") loadRecords();
  }).catch(function (err) { SC.toast((err && err.message) || "Employees could not be loaded", true); });
};
SC.pages.workbench = function (force) {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var q = h.q || {};
  var tab = (force && force.tab) || q.tab || "overview";
  var tabs = [["overview", "Overview"], ["employees", "Employees"], ["assignment", "Assignment"], ["targets", "Targets"], ["performance", "Performance"], ["tasks", "Team Tasks"]];
  var bar = '<div class="tabs" style="flex-wrap:wrap">' + tabs.map(function (t) {
    return '<a class="tab' + (tab === t[0] ? " active" : "") + '" href="#sales/workbench?tab=' + t[0] + '">' + t[1] + "</a>";
  }).join("") + "</div>";
  var head = SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/workbench", label: "Workbench" }]) +
    SC.pageHead("Team workbench", "Assign work to a manager or to a team member. Targets and performance use the same people.",
      (SC.canAssignWork && SC.canAssignWork()) ? '<button type="button" class="btn btn-primary btn-sm" data-action="ops-task-new" data-entity="general" data-label="Team work">Assign task</button>' : "") + bar;
  if (tab === "assignment") {
    return head + opsLoad("opsQueue", "operations/queues", function (data) {
      function block(title, entity, rows) {
        return '<div class="card" style="margin-top:14px"><div class="card-h">' + title + '</div><div class="card-b">' +
          (rows && rows.length ? SC.table(["Record", "Title", "Status", ""], rows.map(function (r) {
            return { id: r.ref || r.id, cells: [SC.esc(r.ref || ""), SC.esc(r.title || ""), SC.esc(r.status || ""), '<button class="btn btn-sm" data-action="ops-assign" data-entity="' + entity + '" data-id="' + SC.esc(String(r.ref || r.id)) + '">Assign</button>'] };
          }), { check: true }) + '<button class="btn btn-sm" data-action="ops-bulk" data-entity="' + entity + '">Bulk assign selected</button>' : '<p class="page-sub">Nothing unassigned in your scope.</p>') +
          "</div></div>";
      }
      return block("Unassigned leads", "lead", data.leads) + block("Unassigned customers", "account", data.customers) +
        block("Unassigned opportunities", "opportunity", data.opportunities) + block("Unassigned deals", "deal", data.deals);
    });
  }
  if (tab === "targets") {
    return head + opsLoad("opsTargetsTab", "operations/targets", function (data) {
      var items = data.items || [];
      var table = items.length ? SC.table(["Level", "Employee", "Period", "Target", "Achieved", "Remaining", "%", "Status"], items.map(function (t) {
        var money = String(t.level || "").indexOf("call") < 0;
        return { cells: [SC.esc(t.level), SC.esc(t.owner), SC.esc(t.period), t.target > 0 ? (money ? SC.inr(t.target) : String(t.target)) : "Not set", money ? SC.inr(t.achieved) : String(t.achieved || 0), t.gap == null ? "—" : (money ? SC.inr(t.gap) : String(t.gap)), t.achievement_pct == null ? "—" : (t.achievement_pct + "%"), SC.statusChip(t.status || "Not Set")] };
      })) : '<p class="page-sub">No targets for this period.</p>';
      return table + '<div class="card" style="margin-top:14px"><div class="card-h">Set target</div><div class="card-b"><div class="form-grid">' +
        '<div class="field"><label>Employee user id</label><input class="input" id="opsTargetUser" placeholder="From the employee row"></div>' +
        '<div class="field"><label>Type</label><select class="select" id="opsTargetMetric"><option value="revenue">Revenue</option><option value="calls">Calls</option><option value="visits">Visits</option><option value="meetings">Meetings</option></select></div>' +
        '<div class="field"><label>Target</label><input class="input" id="opsTargetValue" type="number"></div></div>' +
        '<button class="btn btn-primary btn-sm" data-action="ops-save-target">Save target</button></div></div>';
    });
  }
  if (tab === "performance") {
    return head + opsLoad("opsPerfTab", "performance", function (data) {
      var items = data.items || [];
      if (!items.length) return '<div class="card"><div class="card-b page-sub">No performance rows for this scope.</div></div>';
      return '<div class="grid g-4" style="margin-bottom:14px">' + SC.kpi("Top performer", data.summary && data.summary.top_performer || "—") + "</div>" +
        SC.table(["Employee", "Role", "Team", "Assigned tasks", "Open tasks", "Overdue", "Completed", "Target", "Won revenue", "Won", "Pipeline", "Conversion", "Orders", "Collections"], items.map(function (r) {
          return { cells: [SC.esc(r.name || "—"), SC.esc(r.role || "—"), SC.esc(r.team || "—"), String(r.assigned_tasks || 0), String(r.open_tasks || 0), String(r.overdue_tasks || 0), String(r.completed_tasks || 0), r.target > 0 ? SC.inr(r.target) : "Not set", SC.inr(r.won_value || 0), String(r.won_deals || 0), SC.inr(r.open_pipeline || 0), (r.win_rate != null ? r.win_rate + "%" : "—"), String(r.orders || 0), SC.inr(r.collected || 0)] };
        }));
    });
  }
  if (tab === "tasks") {
    return head + opsLoad("opsTeamTasks", "operations/tasks?view=team", function (data) {
      var items = data.items || [];
      if (!items.length) return '<div class="card"><div class="card-b page-sub">No team tasks.</div></div>';
      return SC.table(["Task", "Related", "Assigned by", "Assigned to", "Priority", "Due", "Status"], items.map(function (t) {
        return { cells: ['<a href="#sales/tasks/' + t.id + '">' + SC.esc(t.title) + "</a>", SC.esc(t.related_label || "—"), SC.esc(t.assigned_by_name || "—"), SC.esc(t.assigned_to_name || "—"), SC.esc(t.priority || ""), SC.esc(t.due_at || "—"), SC.statusChip(t.status || "")] };
      }));
    });
  }
  var qs = ["team", "role", "workload", "overdue"].filter(function (k) { return q[k]; }).map(function (k) {
    return k + "=" + encodeURIComponent(q[k]);
  }).join("&");
  return head +
    (tab === "overview" ? "" : "") +
    '<div class="card" style="margin-bottom:14px"><div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap">' +
    ["", "Low", "Normal", "High", "At Capacity"].map(function (band) {
      var href = band ? ("#sales/workbench?workload=" + encodeURIComponent(band)) : "#sales/workbench";
      return '<a class="btn btn-sm' + ((q.workload || "") === band ? " btn-primary" : "") + '" href="' + href + '">' + (band || "All workloads") + "</a>";
    }).join("") +
    '<a class="btn btn-sm' + (q.overdue ? " btn-primary" : "") + '" href="#sales/workbench?overdue=1">Overdue only</a></div></div>' +
    opsLoad("opsBench" + qs, "operations/workbench" + (qs ? "?" + qs : ""), function (data) {
      var kpis = [
        ["Unassigned leads", data.unassigned_leads || 0],
        ["Unassigned deals", data.unassigned_deals || 0],
        ["Pending handoffs", data.pending_handoffs || 0],
        ["Tasks due today", data.tasks_due_today || 0],
        ["Overdue tasks", data.overdue_tasks || 0]
      ];
      var people = data.employees || [];
      var limits = data.thresholds || {};
      var drills = {
        "Unassigned leads": "#crm/leads",
        "Unassigned deals": "#sales/opportunities",
        "Pending handoffs": "#crm/handoffs",
        "Tasks due today": "#sales/tasks?view=today",
        "Overdue tasks": "#sales/tasks?view=overdue"
      };
      var cards = '<div class="grid g-4" style="margin-bottom:14px">' + kpis.map(function (k) { return SC.kpi(k[0], String(k[1]), drills[k[0]] || "#sales/tasks"); }).join("") + "</div>";
      var table = '<p class="page-sub">Low up to ' + (limits.low || "—") + " · Normal up to " + (limits.normal || "—") + " · High up to " + (limits.high || "—") + " · above that is At Capacity. Open a name to see that person's work.</p>" +
        '<div class="card"><div class="card-h">Employee workload</div><div class="card-b">' +
        (people.length ? SC.table(["Employee", "Role", "Team", "Leads", "Customers", "Deals", "Assigned tasks", "Open tasks", "Overdue", "Completed", "Pipeline", "Target", "Achievement", "Workload", ""], people.map(function (r) {
          var ach = r.achievement_pct == null ? "Not set" : (r.achievement_pct + "%");
          return { cells: [
            '<a href="#sales/workbench/' + r.user_id + '">' + SC.esc(r.name || "Unmapped owner") + "</a>",
            SC.esc(r.role || "—"),
            SC.esc(r.team || "—"),
            String(r.open_leads || 0),
            String(r.customers || 0),
            String(r.open_deals || 0),
            '<a href="#sales/tasks?view=assigned_tasks&employee=' + r.user_id + '">' + String(r.assigned_tasks || 0) + "</a>",
            String(r.open_tasks || 0),
            String(r.overdue_tasks || 0),
            String(r.completed_tasks || 0),
            SC.inr(r.pipeline || 0),
            r.target > 0 ? SC.inr(r.target) : "Not set",
            ach,
            SC.statusChip(r.workload || ""),
            (SC.canAssignWork && SC.canAssignWork()) ? '<button type="button" class="btn btn-sm" data-action="ops-task-new" data-entity="general" data-user="' + r.user_id + '" data-label="' + SC.esc(r.name || "") + '">Assign task</button>' : ""
          ]};
        })) : '<p class="page-sub">No team members match this filter. Teams are configured under Sales settings, not hardcoded.</p>') +
        "</div></div>";
      return tab === "employees" ? table : cards + table;
    });
};

SC.pages.purchaseOrders = function () {
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/purchase-orders", label: "Customer PO" }]) +
    SC.pageHead("Customer purchase orders", "Verify a customer PO, then create one sales order. Email receipt stays Pending until a mailbox is connected.",
      '<button class="btn btn-primary btn-sm" data-action="ops-po-new" data-via="Manual">+ Add PO</button> <button class="btn btn-sm" data-action="ops-po-new" data-via="Upload">Upload PO</button>' + SC.ieButtons({ import: false })) +
    opsLoad("opsPos", "operations/purchase-orders", function (data) {
      var items = data.items || [];
      if (!items.length) return '<div class="card"><div class="card-b page-sub">No customer purchase orders yet.</div></div>';
      return SC.table(["PO number", "Customer", "Quote", "Deal", "Amount", "PO date", "Received via", "Owner", "Verification", "Order", ""], items.map(function (p) {
        var order = p.order ? '<a href="#sales/orders/' + SC.esc(p.order) + '">' + SC.esc(p.order) + "</a>" : "—";
        var verified = p.verification_status === "Verified" || p.verification_status === "Converted";
        var actions = '<a class="btn btn-sm" href="#sales/purchase-orders/' + p.id + '">View</a> ';
        if (!verified) actions += '<button class="btn btn-sm" data-action="ops-po" data-id="' + p.id + '" data-task-action="verify">Verify</button> <button class="btn btn-sm" data-action="ops-po" data-id="' + p.id + '" data-task-action="reject">Request correction</button> ';
        if (!p.order) actions += '<button class="btn btn-sm" data-action="ops-po" data-id="' + p.id + '" data-task-action="order">Create order</button> ';
        actions += '<a class="btn btn-sm" href="' + SC.emailHref({ po: p.po_number || p.id }) + '">Email</a> <button class="btn btn-sm" data-action="ops-assign" data-entity="po" data-id="' + SC.esc(p.po_number) + '">Assign owner</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="po" data-id="' + p.id + '" data-label="' + SC.esc(p.po_number) + '">Assign task</button>';
        var via = SC.esc(p.received_via || "Manual");
        if (p.integration_status) via += '<div class="page-sub">' + SC.esc(p.integration_status) + "</div>";
        return { cells: [
          '<a href="#sales/purchase-orders/' + p.id + '">' + SC.esc(p.po_number) + "</a>",
          SC.esc(p.customer || "—"), SC.esc(p.quote || "—"), SC.esc(p.deal || "—"), SC.inr(p.amount || 0), SC.esc(p.po_date || "—"),
          via, SC.esc(p.owner || "Unassigned"), SC.statusChip(p.verification_status || "Received"), order, actions
        ]};
      }));
    });
};

SC.pages.contracts = function () {
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/contracts", label: "Contracts" }]) +
    SC.pageHead("Contracts", "AMC and renewal agreements. Renewal creates a follow-up and does not write a finance invoice.",
      '<button class="btn btn-primary btn-sm" data-action="ops-contract-new">+ Add Contract</button>' + SC.ieButtons({ import: false })) +
    opsLoad("opsContracts", "operations/contracts", function (data) {
      var items = data.items || [];
      if (!items.length) return '<div class="card"><div class="card-b page-sub">No contracts yet.</div></div>';
      return SC.table(["Contract", "Customer", "Deal", "PO", "Type", "Value", "Owner", "Start", "End", "Renewal", "Status", "Assigned tasks", ""], items.map(function (c) {
        return { cells: [
          '<a href="#sales/contracts/' + c.id + '">' + SC.esc(c.contract_no) + "</a><div class=\"page-sub\">" + SC.esc(c.title || "") + "</div>",
          SC.esc(c.customer || "—"), SC.esc(c.deal || "—"), SC.esc(c.po || "—"), SC.esc(c.contract_type || "—"),
          SC.inr(c.contract_value || 0), SC.esc(c.owner || "Unassigned"), SC.esc(c.start_date || "—"), SC.esc(c.end_date || "—"),
          SC.esc(c.renewal_date || "—"), SC.statusChip(c.status || "Draft"), String(c.assigned_tasks || 0),
          '<a class="btn btn-sm" href="#sales/contracts/' + c.id + '">View</a> <a class="btn btn-sm" href="' + SC.emailHref({ contract: c.contract_no || c.id }) + '">Email</a> <button class="btn btn-sm" data-action="ops-assign" data-entity="contract" data-id="' + SC.esc(c.contract_no) + '">Assign owner</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="contract" data-id="' + c.id + '" data-label="' + SC.esc(c.contract_no) + '">Assign task</button>'
        ]};
      }));
    });
};

SC.opsRuleLabel = function (key) {
  var map = {
    "committee.roles": "Buying committee roles",
    "forecast.best_probability": "Best-case forecast probability %",
    "forecast.commit_probability": "Commit forecast probability %",
    "general.currency": "Company currency",
    "general.date_format": "Date format",
    "general.timezone": "Timezone",
    "handoff.require_close_date": "Handoff requires close date",
    "handoff.require_contact": "Handoff requires contact",
    "handoff.require_requirement": "Handoff requires requirement",
    "handoff.require_value": "Handoff requires value",
    "margin.alert_pct": "Low margin alert %",
    "sla.handoff_pending_hours": "Handoff SLA hours"
  };
  if (map[key]) return map[key];
  return String(key || "").replace(/\./g, " · ").replace(/_/g, " ");
};
SC.opsRulesHtml = function () {
  return opsLoad("opsSettings", "operations/settings", function (data) {
      var settings = data.settings || [];
      var rules = data.approval_rules || [];
      var settingRows = settings.map(function (s) {
        return '<div class="rule-row">' +
          '<div class="rule-label">' + SC.esc(SC.opsRuleLabel(s.setting_key)) +
          '<div class="page-sub" style="margin:2px 0 0">' + SC.esc(s.setting_key) + "</div></div>" +
          '<input class="input" data-setting-key="' + SC.esc(s.setting_key) + '" value="' + SC.esc(s.setting_value || "") + '">' +
          '<button type="button" class="btn btn-sm" data-action="ops-save-setting" data-key="' + SC.esc(s.setting_key) + '">Save</button></div>';
      }).join("");
      var approvalRows = rules.map(function (r) {
        return { cells: [SC.esc(r.name), SC.esc(r.metric), String(r.min_value), String(r.max_value), SC.esc(r.approver_role || ""), r.requires_approval ? "Yes" : "No"] };
      });
      return '<div class="card"><div class="card-h">Company rules</div><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">These control later transactions (currency, forecast, handoff). Add a new key or change a value, then save.</p>' +
        '<div class="rule-add">' +
        '<input class="input" id="ops_new_key" placeholder="Key, e.g. general.currency">' +
        '<input class="input" id="ops_new_value" placeholder="Value">' +
        '<button type="button" class="btn btn-primary" data-action="ops-add-setting"><i data-lucide="plus"></i> Add rule</button></div>' +
        (settings.length ? '<div class="rule-list">' + settingRows + "</div>" : '<p class="page-sub">No settings stored yet.</p>') +
        "</div></div>" +
        '<div class="card" style="margin-top:14px"><div class="card-h">Quote approval rules</div><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">When a quotation discount or margin falls in a band, these rules decide who must approve.</p>' +
        '<div class="rule-add rule-add-wide">' +
        '<input class="input" id="ops_rule_name" placeholder="Rule name">' +
        '<select class="select" id="ops_rule_metric"><option value="discount_pct">Discount %</option><option value="margin_pct">Margin %</option></select>' +
        '<input class="input" id="ops_rule_min" type="number" placeholder="From">' +
        '<input class="input" id="ops_rule_max" type="number" placeholder="To">' +
        '<input class="input" id="ops_rule_role" placeholder="Approver role">' +
        '<label class="settings-check"><input type="checkbox" id="ops_rule_req" checked> Needs approval</label>' +
        '<button type="button" class="btn btn-primary" data-action="ops-add-approval"><i data-lucide="plus"></i> Add approval rule</button></div>' +
        (rules.length ? SC.table(["Rule", "Metric", "From", "To", "Approver", "Required"], approvalRows) : '<p class="page-sub">No approval rules yet.</p>') +
        "</div></div>";
    });
};
SC.pages.opsSettings = function () {
  return SC.crumbs([{ href: "#sales/settings", label: "Settings" }, { href: "#sales/settings?tab=rules", label: "Business Rules" }]) +
    SC.pageHead("Business rules", "These rules live under Settings. Changes apply to later transactions.") +
    SC.opsRulesHtml();
};
SC.pages.employeeWorkbench = function (id) {
  return opsLoad("opsEmp" + id, "operations/workbench/" + id, function (data) {
    var e = data.employee || {};
    var ach = e.achievement_pct == null ? "Not set" : (e.achievement_pct + "%");
    var conv = e.conversion_pct == null ? "—" : (e.conversion_pct + "%");
    function list(title, rows, cols) {
      return '<div class="card" style="margin-top:14px"><div class="card-h">' + title + '</div><div class="card-b">' +
        (rows && rows.length ? SC.table(cols, rows) : '<p class="page-sub">None assigned.</p>') + "</div></div>";
    }
    var tasks = (data.tasks || []).map(function (t) {
      return { cells: ['<a href="#sales/tasks/' + t.id + '">' + SC.esc(t.title || "") + "</a>", SC.esc(t.priority || ""), SC.esc(t.due_at || "—"), SC.statusChip(t.status || "")] };
    });
    function recs(rows) {
      return (rows || []).map(function (r) {
        return { cells: [SC.esc(r.ref || ""), SC.esc(r.title || ""), SC.esc(r.status || ""), r.amount ? SC.inr(r.amount) : "—"] };
      });
    }
    return SC.crumbs([{ href: "#sales/workbench", label: "Workbench" }, { href: "#sales/workbench/" + id, label: e.name || id }]) +
      SC.pageHead(e.name || "Employee", (e.role || "—") + " · " + (e.team || "No team")) +
      '<div class="grid g-4" style="margin-bottom:14px">' +
      SC.kpi("Open leads", String(e.open_leads || 0)) + SC.kpi("Open opportunities", String(e.open_opportunities || 0)) +
      SC.kpi("Open deals", String(e.open_deals || 0)) + SC.kpi("Open tasks", String(e.open_tasks || 0)) +
      SC.kpi("Won revenue", SC.inr(e.won_revenue || 0)) + SC.kpi("Target", e.target > 0 ? SC.inr(e.target) : "Not set") +
      SC.kpi("Achievement", ach) + SC.kpi("Conversion", conv) + "</div>" +
      list("Assigned leads", recs(data.leads), ["Lead", "Name", "Status", "Value"]) +
      list("Assigned opportunities", recs(data.opportunities), ["Opportunity", "Name", "Stage", "Value"]) +
      list("Assigned deals", recs(data.deals), ["Deal", "Name", "Status", "Value"]) +
      list("Customers", recs(data.customers), ["Customer", "Name", "Status", "Value"]) +
      list("Tasks", tasks, ["Task", "Priority", "Due", "Status"]);
  });
};

function opsDrill(label) {
  var l = String(label || "").toLowerCase();
  if (l.indexOf("unassigned lead") >= 0) return "#crm/leads";
  if (l.indexOf("handoff") >= 0) return "#crm/handoffs";
  if (l.indexOf("due today") >= 0) return "#sales/tasks?view=today";
  if (l.indexOf("overdue") >= 0) return "#sales/tasks?view=overdue";
  if (l.indexOf("pipeline") >= 0) return "#sales/pipeline";
  if (l.indexOf("target") >= 0 || l.indexOf("achievement") >= 0 || l.indexOf("won") >= 0) return "#sales/targets";
  if (l.indexOf("approval") >= 0) return "#sales/approvals";
  return "#sales/tasks";
}

SC.postSaleView = function (desk) {
  desk = desk || {};
  var settings = desk.settings || {};
  var emails = desk.emails || [];
  var queries = desk.queries || [];
  var feedback = desk.feedback || [];
  var analytics = desk.analytics || {};
  var mail = emails.length ? SC.table(["Order", "Customer", "Status", "Trigger", "Sent", "Delivery", "Open", "Click"], emails.map(function (row) {
    return { cells: [SC.esc(row.order), SC.esc(row.customer), SC.statusChip(row.status), SC.esc(row.trigger), SC.esc(row.sent_at || "—"), SC.esc(row.delivered), SC.esc(row.opened), SC.esc(row.clicked)] };
  })) : '<p class="page-sub">No thank-you email has been created.</p>';
  var queryTable = queries.length ? SC.table(["Query", "Customer", "Order", "Product", "Status", "Salesperson", "Ticket", ""], queries.map(function (row) {
    return { cells: [
      SC.esc(row.id), SC.esc(row.customer), SC.esc(row.order), SC.esc(row.product), SC.statusChip(row.status), SC.esc(row.assigned_to),
      row.ticket ? '<a href="#sales/support/' + encodeURIComponent(row.ticket) + '">' + SC.esc(row.ticket) + "</a>" : "—",
      '<button type="button" class="btn btn-sm" data-action="postsale-reply" data-id="' + SC.esc(row.id) + '">Reply</button> <button type="button" class="btn btn-sm" data-action="postsale-note" data-id="' + SC.esc(row.id) + '">Note</button> <button type="button" class="btn btn-sm" data-action="ops-task-new" data-entity="post_sale" data-id="' + SC.esc(row.id) + '" data-label="' + SC.esc("Follow up " + row.id) + '">Task</button>'
    ]};
  })) : '<p class="page-sub">No post-sale queries.</p>';
  var feedbackTable = feedback.length ? SC.table(["When", "Type", "Customer", "Salesperson", "Overall", "Ticket"], feedback.map(function (row) {
    return { cells: [SC.esc(row.at), SC.esc(row.kind), SC.esc(row.customer), SC.esc(row.salesperson), String((row.scores && row.scores.overall) || "—"), SC.esc(row.ticket || "—")] };
  })) : '<p class="page-sub">No feedback yet.</p>';
  var settingsForm = desk.can_manage ? '<div class="card" style="margin-top:14px"><div class="card-h">Thank-you email</div><div class="card-b"><div class="form-grid">' +
    '<div class="field"><label>Enable</label><select class="select" id="psEnabled"><option value="1"' + (settings.enabled === "1" ? " selected" : "") + '>On</option><option value="0"' + (settings.enabled === "0" ? " selected" : "") + ">Off</option></select></div>" +
    '<div class="field"><label>Trigger</label><select class="select" id="psTrigger">' + ["delivered", "order_completed", "invoice_paid", "order_confirmed"].map(function (opt) {
      var label = { delivered: "Delivered", order_completed: "Order Completed", invoice_paid: "Invoice Paid", order_confirmed: "Order Confirmed" }[opt];
      return '<option value="' + opt + '"' + (settings.trigger === opt ? " selected" : "") + ">" + label + "</option>";
    }).join("") + "</select></div></div>" +
    '<button type="button" class="btn btn-sm" data-action="postsale-settings">Save</button></div></div>' : "";
  return "<h3>Thank-you emails</h3>" + mail + "<h3>Queries and complaints</h3>" + queryTable + "<h3>Feedback</h3>" + feedbackTable +
    "<h3>Support analytics</h3><div class=\"grid g-4\">" +
    SC.kpi("Tickets raised", String(analytics.tickets_raised || 0)) +
    SC.kpi("Resolved", String(analytics.tickets_resolved || 0)) +
    SC.kpi("Open", String(analytics.open_tickets || 0)) +
    SC.kpi("Sales feedback", analytics.sales_feedback == null ? "—" : String(analytics.sales_feedback)) +
    SC.kpi("Support feedback", analytics.support_feedback == null ? "—" : String(analytics.support_feedback)) +
    SC.kpi("Negative feedback", String(analytics.negative_feedback || 0)) +
    "</div><p class=\"page-sub\">" + SC.esc(analytics.first_response_note || "") + "</p>" + settingsForm;
};

SC.supportClear = function () {
  SC.state.supportDesk = undefined;
  Object.keys(SC.state).forEach(function (key) {
    if (key.indexOf("supportTicket") === 0 || key.indexOf("orderSupport") === 0) delete SC.state[key];
  });
  SC.state.customer360 = {};
  SC.state.customer360Loading = {};
};

SC.supportPeople = function () {
  return (SC_DATA.owners || []).filter(function (o) {
    var name = String(o.name || "");
    return name && name !== "Employee" && name !== "Unassigned" && name !== "Unmapped owner" && !/^User #/.test(name) && !/^\d+$/.test(name);
  });
};

SC.supportMatch = function (row, q) {
  if (!q) return true;
  var blob = [row.id, row.subject, row.customer, row.contact, row.email, row.phone, row.order, row.product, row.issue, row.agent, row.team, row.action].join(" ").toLowerCase();
  return blob.indexOf(q) >= 0;
};

SC.supportOpen = function (row) {
  return row.status_key !== "resolved" && row.status_key !== "closed";
};

SC.supportBucket = function (row, key, viewer) {
  viewer = viewer || {};
  if (key === "open") return SC.supportOpen(row);
  if (key === "waiting_customer" || key === "pending_customer") return row.status_key === "pending_customer";
  if (key === "waiting_support") return SC.supportOpen(row) && (row.status_key === "new" || row.status_key === "open" || row.status_key === "in_progress" || row.customer_replied);
  if (key === "resolved") return (row.status_key === "resolved" || row.status_key === "closed") && String(row.updated || "").indexOf(new Date().toISOString().slice(0, 7)) === 0;
  if (key === "warranty") return String(row.type || "").toLowerCase().indexOf("warranty") >= 0;
  if (key === "sla" || key === "breached") return SC.supportOpen(row) && row.sla && row.sla.status === "Breached";
  if (key === "at_risk") return SC.supportOpen(row) && row.sla && row.sla.status === "At risk";
  if (key === "unassigned") return SC.supportOpen(row) && !Number(row.assigned_user_id);
  if (key === "customer_replied") return !!row.customer_replied;
  if (key === "mine") return Number(row.assigned_user_id) === Number(viewer.user_id) && SC.supportOpen(row);
  if (key === "team") {
    if (viewer.see_all_queues) return true;
    return (viewer.team_ids || []).indexOf(Number(row.team_id)) >= 0;
  }
  if (key === "escalations") return SC.supportOpen(row) && ((row.sla && (row.sla.status === "At risk" || row.sla.status === "Breached")) || row.escalated);
  return true;
};

SC.pages.support = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var q = h.q || {};
  return opsLoad("supportDesk", "support", function (data) {
    return SC.supportView(data, q);
  });
};

SC.pages.supportDetail = function (id) {
  return opsLoad("supportTicket" + id, "support/" + encodeURIComponent(id), function (t) {
    return SC.supportTicketView(t);
  });
};

SC.supportView = function (data, q) {
  data = data || {};
  q = q || {};
  var tab = q.tab || "overview";
  var kpi = q.kpi || "";
  var search = (SC.state.supportQ || "").toLowerCase();
  var viewer = data.viewer || {};
  var tabs = [
    ["overview", "Overview"], ["tickets", "Tickets"], ["mine", "My Tickets"], ["team", "Team Queue"],
    ["escalations", "Escalations"], ["analytics", "Support Analytics / CSAT"]
  ];
  if (data.can_manage || data.can_sla) tabs.push(["settings", "Settings"]);
  tabs.push(["queries", "Queries"], ["postsale", "Post-sale"], ["warranty", "Warranty / Service"], ["faq", "FAQ"], ["knowledge", "Knowledge"], ["activity", "Support Activity"]);
  if (tab === "query" && q.ref) return SC.supportQueryView(data, q.ref);
  var tickets = (data.tickets || []).filter(function (row) {
    if (!kpi || tab === "mine" || tab === "team" || tab === "escalations" || tab === "analytics" || tab === "overview") return true;
    return SC.supportBucket(row, kpi, viewer);
  }).filter(function (row) { return SC.supportMatch(row, search); });
  var queries = (data.queries || []).filter(function (row) {
    if (kpi === "queries") return row.status === "New" || row.status === "Under Review";
    return SC.supportMatch(row, search);
  });
  var head = SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/support", label: "After-Sales Support" }]) +
    SC.pageHead("Customer Support / After-Sales Support", "Tickets, replies, and assignment stay in Sales. This desk does not open a separate support application.",
      (data.can_create ? '<button type="button" class="btn btn-sm" data-action="support-query-new">+ New Query</button> <button type="button" class="btn btn-primary btn-sm" data-action="support-ticket-new">+ Create Ticket</button> ' : "") +
      '<button type="button" class="btn btn-sm" data-action="support-export">Export</button> <button type="button" class="btn btn-sm" data-action="support-refresh">Refresh</button>');
  var kpis = '<div class="grid g-4" style="margin-bottom:14px">' + (data.kpis || []).map(function (card) {
    var dest = card.key === "queries" ? "queries" : (card.key === "warranty" ? "warranty" : "tickets");
    return '<a class="card" href="#sales/support?tab=' + dest + "&kpi=" + encodeURIComponent(card.key) + '"><div class="card-b"><div class="page-sub">' + SC.esc(card.label) + '</div><div style="font-size:22px;font-weight:650">' + SC.esc(String(card.value)) + "</div></div></a>";
  }).join("") + "</div>";
  var finder = '<div style="display:flex;gap:8px;margin-bottom:12px"><input class="input" id="supportQ" placeholder="Ticket, customer, contact, subject, email, order, product" value="' + SC.esc(SC.state.supportQ || "") + '"><button class="btn btn-sm" data-action="support-search">Search</button></div>';
  var body = "";
  if (tab === "postsale") body = opsLoad("postSaleDesk", "post-sale", function (desk) { return SC.postSaleView(desk); });
  else if (tab === "queries") body = SC.supportQueryTable(queries);
  else if (tab === "tickets") body = SC.supportTicketTable(tickets);
  else if (tab === "mine") body = SC.supportQueuePage("Assigned to you", tickets.filter(function (row) { return SC.supportBucket(row, "mine", viewer); }));
  else if (tab === "team") body = SC.supportTeamQueue(data, tickets, viewer);
  else if (tab === "escalations") body = SC.supportEscalations(data, tickets, viewer, kpi);
  else if (tab === "analytics") body = SC.supportAnalytics(data);
  else if (tab === "warranty") body = SC.supportWarranty(data.warranty || []);
  else if (tab === "faq") body = SC.supportFaq(data);
  else if (tab === "knowledge") body = SC.supportFaq(data);
  else if (tab === "activity") body = SC.supportActivity(data.activity || []);
  else if (tab === "settings") body = SC.supportSettingsPage(data);
  else body = SC.supportOverview(data);
  return head + kpis + '<div class="tabs">' + tabs.map(function (item) {
    return '<a class="tab' + (tab === item[0] ? " active" : "") + '" href="#sales/support?tab=' + item[0] + '">' + item[1] + "</a>";
  }).join("") + "</div>" + finder + body + '<p class="page-sub">' + SC.esc(data.sla_note || "") + "</p>";
};

SC.supportAttentionCard = function (label, value, href, note) {
  return '<a class="card" href="' + href + '"><div class="card-b"><div class="page-sub">' + SC.esc(label) + '</div><div style="font-size:22px;font-weight:650">' + SC.esc(String(value)) + "</div>" +
    (note ? '<div class="page-sub">' + note + "</div>" : "") + "</div></a>";
};

SC.supportOverview = function (data) {
  var ops = data.operations || {};
  var counts = ops.counts || {};
  var oldest = ops.oldest;
  var cards = [
    ["Unassigned", counts.unassigned || 0, "#sales/support?tab=tickets&kpi=unassigned", "Needs an owner"],
    ["Customer Replied", counts.customer_replied || 0, "#sales/support?tab=tickets&kpi=customer_replied", "Latest public message is from the customer"],
    ["At Risk", counts.at_risk || 0, "#sales/support?tab=escalations&kpi=at_risk", "Inside the warning window"],
    ["Breached", counts.breached || 0, "#sales/support?tab=escalations&kpi=breached", "Past a due time"],
    ["Pending Customer", counts.pending_customer || 0, "#sales/support?tab=tickets&kpi=pending_customer", "SLA clock is paused"]
  ];
  var html = '<div class="grid g-4" style="margin-bottom:14px">' + cards.map(function (card) {
    return SC.supportAttentionCard(card[0], card[1], card[2], card[3]);
  }).join("") + (oldest
    ? SC.supportAttentionCard("Oldest Open", oldest.age, "#sales/support/" + encodeURIComponent(oldest.id), SC.esc(oldest.id) + " · " + SC.esc(oldest.customer))
    : SC.supportAttentionCard("Oldest Open", "—", "#sales/support?tab=tickets", "No open tickets")) + "</div>";
  html += "<h3>Recent escalations</h3>" + SC.supportEscalationLog(ops.recent_escalations || []);
  html += "<h3>Agent workload</h3>" + SC.supportWorkloadTable(ops.workload || []);
  return html;
};

SC.supportQueueTable = function (rows) {
  if (!rows.length) return '<div class="card"><div class="card-b page-sub">No tickets in this queue.</div></div>';
  return SC.table(["Ticket", "Customer", "Priority", "Status", "Team", "Owner", "Age", "SLA", "Required action", ""], rows.map(function (row) {
    return { cells: [
      '<a href="#sales/support/' + encodeURIComponent(row.id) + '">' + SC.esc(row.id) + "</a>",
      SC.esc(row.customer), SC.esc(row.priority || "Not set"), SC.statusChip(row.status),
      SC.esc(row.team || "No team"), SC.esc(row.agent || "Unassigned"), SC.esc(row.age || "—"),
      SC.esc((row.sla && row.sla.status) || "Not configured"), SC.esc(row.action || "—"),
      '<button type="button" class="btn btn-sm" data-action="support-ticket-assign" data-id="' + SC.esc(row.id) + '">Reassign</button>'
    ]};
  }));
};

SC.supportQueuePage = function (title, rows) {
  return "<h3>" + SC.esc(title) + "</h3>" + SC.supportQueueTable(rows);
};

SC.supportWorkloadTable = function (rows) {
  if (!rows.length) return '<p class="page-sub">No team members are recorded.</p>';
  return SC.table(["Agent", "Team", "Open", "At risk", "Breached", "Resolved"], rows.map(function (row) {
    return { cells: [SC.esc(row.name), SC.esc(row.team || "—"), String(row.open || 0), String(row.at_risk || 0), String(row.breached || 0), String(row.resolved || 0)] };
  }));
};

SC.supportTeamQueue = function (data, tickets, viewer) {
  var ops = data.operations || {};
  var unassigned = tickets.filter(function (row) {
    if (!SC.supportOpen(row) || Number(row.assigned_user_id)) return false;
    if (viewer.see_all_queues) return true;
    return (viewer.team_ids || []).indexOf(Number(row.team_id)) >= 0;
  });
  var queued = tickets.filter(function (row) {
    return SC.supportOpen(row) && SC.supportBucket(row, "team", viewer) && Number(row.assigned_user_id) > 0;
  });
  var teams = (ops.teams || []).map(function (team) {
    var people = (team.members || []).map(function (member) {
      return SC.esc(member.name) + " · " + Number(member.open || 0) + " open";
    }).join(", ");
    return '<div class="card" style="margin-top:10px"><div class="card-b"><strong>' + SC.esc(team.name) + '</strong><div class="page-sub">Manager ' + SC.esc(team.manager || "Unassigned") + "</div><div>" + (people || "No members") + "</div></div></div>";
  }).join("");
  return "<h3>Teams</h3>" + (teams || '<p class="page-sub">No sales teams are recorded.</p>') +
    "<h3>Unassigned queue</h3>" + SC.supportQueueTable(unassigned) +
    "<h3>Team queue</h3>" + SC.supportQueueTable(queued) +
    "<h3>Workload</h3>" + SC.supportWorkloadTable(ops.workload || []);
};

SC.supportEscalationLog = function (rows) {
  if (!rows.length) return '<p class="page-sub">No escalation records yet.</p>';
  return SC.table(["When", "Ticket", "Customer", "Owner", "Age", "Status", "Reason"], rows.map(function (row) {
    return { cells: [
      SC.esc(row.at || "—"),
      row.id ? '<a href="#sales/support/' + encodeURIComponent(row.id) + '">' + SC.esc(row.id) + "</a>" : "—",
      SC.esc(row.customer || "—"), SC.esc(row.owner || "Unassigned"), SC.esc(row.age || "—"),
      SC.statusChip(row.status || ""), SC.esc(row.reason || "—")
    ]};
  }));
};

SC.supportEscalations = function (data, tickets, viewer, kpi) {
  var rows = tickets.filter(function (row) { return SC.supportBucket(row, "escalations", viewer); });
  if (kpi === "at_risk" || kpi === "breached") {
    rows = rows.filter(function (row) { return SC.supportBucket(row, kpi, viewer); });
  }
  return "<h3>Needs action</h3><p class=\"page-sub\">At risk, breached, and tickets already escalated. This list reads the existing SLA events. It does not start a second escalation process.</p>" +
    SC.supportQueueTable(rows) +
    "<h3>Recent escalation records</h3>" + SC.supportEscalationLog((data.operations && data.operations.recent_escalations) || []);
};

SC.supportCountTable = function (title, rows) {
  if (!rows || !rows.length) return "<h3>" + SC.esc(title) + '</h3><p class="page-sub">Not recorded.</p>';
  return "<h3>" + SC.esc(title) + "</h3>" + SC.table(["Name", "Tickets"], rows.map(function (row) {
    return { cells: [SC.esc(row.name), String(row.count || 0)] };
  }));
};

SC.supportAnalytics = function (data) {
  var a = (data.operations && data.operations.analytics) || {};
  var csat = a.csat || {};
  var shown = function (value) { return value == null || value === "" ? "Not recorded" : String(value); };
  var compliance = a.sla_compliance == null ? "Not recorded" : String(a.sla_compliance) + "%";
  var html = '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("Ticket volume", String(a.volume || 0)) +
    SC.kpi("Open", String(a.open || 0)) +
    SC.kpi("Resolved", String(a.resolved || 0)) +
    SC.kpi("Avg first response", shown(a.avg_first_response)) +
    SC.kpi("Avg resolution", shown(a.avg_resolution)) +
    SC.kpi("SLA compliance", compliance) +
    SC.kpi("CSAT", csat.average == null ? "Not recorded" : String(csat.average)) +
    "</div>";
  html += '<p class="page-sub">First response uses ' + Number(a.first_response_samples || 0) + " public staff replies. Resolution uses " + Number(a.resolution_samples || 0) + " recorded resolve times and includes any time the clock was paused. SLA compliance is met divided by met plus breached among resolved and closed tickets. " + SC.esc(csat.note || "") + "</p>";
  html += SC.supportCountTable("Volume by month", (a.by_month || []).map(function (row) { return { name: row.month, count: row.count }; }));
  html += SC.supportCountTable("Tickets by product", a.by_product || []);
  html += SC.supportCountTable("Tickets by category", a.by_category || []);
  html += SC.supportCountTable("Tickets by priority", a.by_priority || []);
  var agents = a.agents || [];
  html += "<h3>Agent performance</h3>" + (agents.length ? SC.table(["Agent", "Team", "Open", "Resolved", "Avg first response", "CSAT"], agents.map(function (row) {
    return { cells: [SC.esc(row.name), SC.esc(row.team || "—"), String(row.open || 0), String(row.resolved || 0), shown(row.avg_first_response), row.csat == null ? "Not recorded" : String(row.csat) + " (" + Number(row.csat_count || 0) + ")"] };
  })) : '<p class="page-sub">Not recorded.</p>');
  return html;
};

SC.supportQueryTable = function (rows) {
  if (!rows.length) return '<div class="card"><div class="card-b page-sub">No queries match this view.</div></div>';
  return SC.table(["Query", "Customer", "Contact", "Email / Phone", "Subject", "Source", "Received", "Related Order", "Product", "Status", "Assigned To", ""], rows.map(function (row) {
    return { id: row.id, cells: [
      '<a href="#sales/support?tab=query&ref=' + encodeURIComponent(row.id) + '">' + SC.esc(row.id) + "</a>",
      SC.esc(row.customer), SC.esc(row.contact || "—"), SC.esc((row.email || "—") + (row.phone ? " / " + row.phone : "")),
      SC.esc(row.subject), SC.esc(row.source), SC.esc(row.received), SC.esc(row.order || "—"), SC.esc(row.product || "—"),
      SC.statusChip(row.status), SC.esc(row.assigned_to || "Unassigned"),
      '<a class="btn btn-sm" href="#sales/support?tab=query&ref=' + encodeURIComponent(row.id) + '">View</a>'
    ]};
  }), { table: "sales.support_queries", keys: ["query", "customer", "contact", "email_phone", "subject", "source", "received", "order", "product", "status", "assigned", "actions"] });
};

SC.supportTicketTable = function (rows) {
  if (!rows.length) return '<div class="card"><div class="card-b page-sub">No Customer Support tickets match this view.</div></div>';
  return SC.table(["Ticket", "Subject", "Customer", "Product", "Order", "Priority", "Status", "Support Team", "Agent", "Created", "SLA Due", "Last Reply", ""], rows.map(function (row) {
    return { id: row.id, cells: [
      '<a href="#sales/support/' + encodeURIComponent(row.id) + '">' + SC.esc(row.id) + "</a>",
      SC.esc(row.subject), SC.esc(row.customer), SC.esc(row.product || "—"),
      row.order ? '<a href="#sales/orders/' + encodeURIComponent(row.order) + '?tab=support">' + SC.esc(row.order) + "</a>" : "—",
      SC.esc(row.priority || "Not set"), SC.statusChip(row.status), SC.esc(row.team || "Customer Support"), SC.esc(row.agent || "Unassigned"),
      SC.esc(row.created), SC.esc(row.sla_due || "Not configured"), SC.esc(row.updated || "—"),
      '<a class="btn btn-sm" href="#sales/support/' + encodeURIComponent(row.id) + '">View</a> <button type="button" class="btn btn-sm" data-action="ops-task-new" data-entity="support" data-id="' + SC.esc(String(row.numeric_id || row.id)) + '" data-label="' + SC.esc("Call customer regarding " + row.id) + '">Assign Task</button>'
    ]};
  }), { table: "sales.support_tickets", keys: ["ticket", "subject", "customer", "product", "order", "priority", "status", "team", "agent", "created", "sla_due", "last_reply", "actions"] });
};

SC.supportWarranty = function (rows) {
  if (!rows.length) return '<div class="card"><div class="card-b page-sub">No purchased products are linked yet.</div></div>';
  return SC.table(["Customer", "Product", "Order", "Purchase Date", "Warranty Start", "Warranty End", "Warranty Status", "Delivery", "Contract", ""], rows.map(function (row) {
    return { cells: [
      (row.account_no || row.account_id) ? '<a href="#sales/customers/' + encodeURIComponent(row.account_no || row.account_id) + '?tab=support">' + SC.esc(row.customer) + "</a>" : SC.esc(row.customer),
      SC.esc(row.product) + (row.qty ? " · Qty " + row.qty : ""),
      row.order ? '<a href="#sales/orders/' + encodeURIComponent(row.order) + '?tab=support">' + SC.esc(row.order) + "</a>" : "—",
      SC.esc(row.purchased || "—"), SC.esc(row.warranty_start), SC.esc(row.warranty_end), SC.esc(row.warranty_status),
      SC.esc(row.delivery || "—"), SC.esc(row.contract || "—"),
      '<button type="button" class="btn btn-sm" data-action="support-ticket-new" data-customer="' + SC.esc(row.customer) + '" data-account="' + SC.esc(String(row.account_id || "")) + '" data-order="' + SC.esc(row.order || "") + '" data-product="' + SC.esc(row.product) + '" data-type="Warranty Claim">Warranty Ticket</button> ' +
      '<button type="button" class="btn btn-sm" data-action="support-ticket-new" data-customer="' + SC.esc(row.customer) + '" data-account="' + SC.esc(String(row.account_id || "")) + '" data-order="' + SC.esc(row.order || "") + '" data-product="' + SC.esc(row.product) + '" data-type="Service Request">Service Ticket</button>'
    ]};
  }));
};

SC.supportFaq = function (data) {
  var rows = data.faqs || [];
  var add = data.can_manage ? '<button type="button" class="btn btn-primary btn-sm" data-action="support-faq-new">+ Add FAQ</button>' : "";
  if (!rows.length) return add + '<div class="card"><div class="card-b page-sub">No published FAQs.</div></div>';
  return add + rows.map(function (faq) {
    return '<div class="card" style="margin-top:10px"><div class="card-b"><div class="page-sub">' + SC.esc(faq.category) + "</div><h3 style=\"margin:4px 0\">" + SC.esc(faq.question) + "</h3><p>" + SC.esc(faq.answer) + "</p>" +
      (data.can_manage ? '<button type="button" class="btn btn-sm" data-action="support-faq-edit" data-id="' + faq.id + '">Edit</button> <button type="button" class="btn btn-sm" data-action="support-faq-pub" data-id="' + faq.id + '" data-published="' + (faq.published ? "0" : "1") + '">' + (faq.published ? "Unpublish" : "Publish") + "</button>" : "") +
      "</div></div>";
  }).join("");
};

SC.supportKnowledge = function () {
  return SC.supportFaq(SC.state.supportDesk || {});
};

SC.supportActivity = function (rows) {
  if (!rows.length) return '<div class="card"><div class="card-b page-sub">No support activity yet.</div></div>';
  return SC.table(["Date", "Customer", "Ticket", "Activity", "Performed By", "Status"], rows.map(function (row) {
    return { cells: [SC.esc(row.date), SC.esc(row.customer), SC.esc(row.ticket), SC.esc(row.activity), SC.esc(row.by), SC.statusChip(row.status)] };
  }));
};

SC.supportSettings = function (settings) {
  var on = String(settings.auto_create_ticket) === "1";
  return '<div class="card" style="margin-top:14px"><div class="card-h">Support intake settings</div><div class="card-b"><p class="page-sub">These controls decide how Sales captures a support email. SLA times are edited under Settings.</p>' +
    '<div class="form-grid">' +
    SC.field("Support email address", "support_email", settings.support_email || "") +
    '<div class="field"><label>Auto-create ticket from support email</label><select class="select" id="supportAuto" style="width:100%"><option value="0"' + (on ? "" : " selected") + '>Off</option><option value="1"' + (on ? " selected" : "") + ">On</option></select></div>" +
    '</div><button type="button" class="btn btn-sm" data-action="support-settings-save">Save settings</button></div></div>';
};

SC.supportDurationFields = function (kind, duration) {
  duration = duration || { value: 1, unit: "hours" };
  return '<input class="input" type="number" min="1" step="1" data-sla="' + kind + '" value="' + Number(duration.value || 1) + '" style="width:88px"> ' +
    '<select class="select" data-sla-unit="' + kind + '" style="width:110px"><option value="minutes"' + (duration.unit === "minutes" ? " selected" : "") + '>minutes</option><option value="hours"' + (duration.unit === "hours" ? " selected" : "") + ">hours</option></select>";
};

SC.supportSlaEditor = function (policies) {
  var rows = (policies || []).map(function (row) {
    return "<tr data-sla-row>" +
      '<td>' + SC.esc(row.priority) + '<input type="hidden" data-sla="priority" value="' + SC.esc(row.priority) + '"></td>' +
      "<td>" + SC.supportDurationFields("first", row.first_response) + "</td>" +
      "<td>" + SC.supportDurationFields("resolution", row.resolution) + "</td>" +
      "<td>" + SC.supportDurationFields("risk", row.at_risk) + "</td>" +
      '<td><select class="select" data-sla="enabled"><option value="1"' + (row.enabled ? " selected" : "") + '>Enabled</option><option value="0"' + (row.enabled ? "" : " selected") + ">Disabled</option></select></td>" +
      "</tr>";
  }).join("");
  if (!rows) return '<div class="card"><div class="card-b page-sub">No SLA policies are stored yet.</div></div>';
  return '<div class="card"><div class="card-h">SLA Policies</div><div class="card-b">' +
    '<p class="page-sub">New tickets use these times. Tickets already created keep the deadlines stored on them. A background job checks at-risk and breach every few minutes.</p>' +
    '<div style="overflow-x:auto"><table class="data sla-policies"><thead><tr><th>Priority</th><th>First response</th><th>Resolution</th><th>At-risk threshold</th><th>Status</th></tr></thead><tbody>' +
    rows + "</tbody></table></div>" +
    '<button type="button" class="btn btn-primary btn-sm" data-action="support-sla-save" style="margin-top:12px">Save SLA policies</button></div></div>';
};

SC.supportSettingsPage = function (data) {
  var html = "";
  if (data.can_manage) html += SC.supportSettings(data.settings || {});
  if (data.can_sla) html += SC.supportSlaEditor(data.sla_policies || []);
  else html += '<div class="card" style="margin-top:14px"><div class="card-b page-sub">SLA policies can be changed by a sales administrator, sales head, or sales manager.</div></div>';
  return html;
};

SC.supportQueryView = function (data, ref) {
  var row = (data.queries || []).find(function (item) { return String(item.id) === String(ref); });
  if (!row) return SC.empty("Query not found");
  var notes = (row.notes || []).map(function (note) {
    return "<div><strong>" + SC.esc(note.kind) + "</strong> · " + SC.esc(note.at) + "<div>" + SC.esc(note.body) + "</div></div>";
  }).join("");
  return SC.crumbs([{ href: "#sales/support", label: "After-Sales Support" }, { href: "#sales/support?tab=queries", label: "Queries" }, { href: "#sales/support?tab=query&ref=" + encodeURIComponent(ref), label: ref }]) +
    SC.pageHead(row.subject, row.id + " · " + row.source) +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(row.status) + "<span class=\"chip\">" + SC.esc(row.match_status) + "</span></div>" +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">' +
    (row.ticket ? "" : '<button type="button" class="btn btn-primary btn-sm" data-action="support-convert" data-id="' + SC.esc(row.id) + '">Create Ticket</button> ') +
    '<button type="button" class="btn btn-sm" data-action="support-link" data-id="' + SC.esc(row.id) + '">Link Existing Ticket</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-reply" data-id="' + SC.esc(row.id) + '" data-email="' + SC.esc(row.email || "") + '">Reply</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-assign" data-id="' + SC.esc(row.id) + '">Assign</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-note" data-id="' + SC.esc(row.id) + '">Add Internal Note</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-spam" data-id="' + SC.esc(row.id) + '">Mark Spam</button></div>' +
    '<div class="kv"><dt>Customer</dt><dd>' + SC.esc(row.customer) + "</dd><dt>Contact</dt><dd>" + SC.esc(row.contact || "—") + "</dd>" +
    "<dt>Sender email</dt><dd>" + SC.esc(row.email || "—") + "</dd><dt>Source</dt><dd>" + SC.esc(row.source) + "</dd>" +
    "<dt>Received</dt><dd>" + SC.esc(row.received) + "</dd><dt>Related order</dt><dd>" + (row.order ? '<a href="#sales/orders/' + encodeURIComponent(row.order) + '?tab=support">' + SC.esc(row.order) + "</a>" : "—") + "</dd>" +
    "<dt>Related product</dt><dd>" + SC.esc(row.product || "—") + "</dd><dt>Serial / asset</dt><dd>Not recorded</dd>" +
    "<dt>Linked ticket</dt><dd>" + (row.ticket ? '<a href="#sales/support/' + encodeURIComponent(row.ticket) + '">' + SC.esc(row.ticket) + "</a>" : "—") + "</dd>" +
    "<dt>Assigned</dt><dd>" + SC.esc(row.assigned_to) + "</dd></div>" +
    "<h3>Message</h3><div class=\"card\"><div class=\"card-b\">" + SC.esc(row.body || "—") + "</div></div>" +
    "<h3>Attachments</h3><p class=\"page-sub\">None on this query.</p>" +
    "<h3>Timeline</h3>" + (notes || '<p class="page-sub">No notes yet.</p>');
};

SC.supportTicketView = function (t) {
  if (!t || !t.id) return SC.empty("Ticket not found in Customer Support");
  var comments = (t.comments || []).map(function (comment) {
    return '<div class="card" style="margin-top:8px"><div class="card-b"><div class="page-sub">' + SC.esc(comment.by) + " · " + SC.esc(comment.at) + "</div>" + SC.esc(comment.body) + "</div></div>";
  }).join("");
  var files = (t.attachments || []);
  return SC.crumbs([{ href: "#sales/support", label: "After-Sales Support" }, { href: "#sales/support?tab=tickets", label: "Tickets" }, { href: "#sales/support/" + encodeURIComponent(t.id), label: t.id }]) +
    SC.pageHead(t.id, t.subject) +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(t.status) + "<span class=\"chip\">" + SC.esc(t.priority || "Not set") + "</span><span class=\"chip\">SLA " + SC.esc((t.sla && t.sla.status) || "Not configured") + "</span></div>" +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">' +
    '<button type="button" class="btn btn-primary btn-sm" data-action="support-ticket-reply" data-id="' + SC.esc(t.id) + '" data-email="' + SC.esc(t.email || "") + '">Reply</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-note" data-id="' + SC.esc(t.id) + '">Internal Note</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-assign" data-id="' + SC.esc(t.id) + '">Assign</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-status" data-id="' + SC.esc(t.id) + '" data-status="in_progress">In Progress</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-status" data-id="' + SC.esc(t.id) + '" data-status="pending_customer">Pending Customer</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-status" data-id="' + SC.esc(t.id) + '" data-status="resolved">Resolve</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-status" data-id="' + SC.esc(t.id) + '" data-status="closed">Close</button> ' +
    '<button type="button" class="btn btn-sm" data-action="support-ticket-status" data-id="' + SC.esc(t.id) + '" data-status="open">Reopen</button> ' +
    ((t.account_no || t.account_id) ? '<a class="btn btn-sm" href="#sales/customers/' + encodeURIComponent(t.account_no || t.account_id) + '?tab=support">View Customer</a> ' : "") +
    (t.order ? '<a class="btn btn-sm" href="#sales/orders/' + encodeURIComponent(t.order) + '?tab=support">View Order</a> ' : "") +
    '<button type="button" class="btn btn-sm" data-action="ops-task-new" data-entity="support" data-id="' + SC.esc(String(t.numeric_id || t.id)) + '" data-label="' + SC.esc("Call customer regarding " + t.id) + '">Assign Task</button></div>' +
    '<div class="kv"><dt>Subject</dt><dd>' + SC.esc(t.subject) + "</dd><dt>Customer</dt><dd>" + SC.esc(t.customer) + "</dd><dt>Contact</dt><dd>" + SC.esc(t.contact || "—") + "</dd>" +
    "<dt>Product</dt><dd>" + SC.esc(t.product || "—") + "</dd><dt>Order</dt><dd>" + SC.esc(t.order || "—") + "</dd>" +
    "<dt>Priority</dt><dd>" + SC.esc(t.priority || "Not set") + "</dd><dt>Status</dt><dd>" + SC.esc(t.status) + "</dd>" +
    "<dt>Support team</dt><dd>" + SC.esc(t.team || "Customer Support") + "</dd><dt>Assigned agent</dt><dd>" + SC.esc(t.agent || "Unassigned") + "</dd>" +
    "<dt>Created</dt><dd>" + SC.esc(t.created) + "</dd><dt>First response due</dt><dd>" + SC.esc((t.sla && t.sla.first_response_due) || "Not configured") + "</dd>" +
    "<dt>First response at</dt><dd>" + SC.esc((t.sla && t.sla.first_response_at) || "Not yet") + "</dd><dt>Resolution due</dt><dd>" + SC.esc((t.sla && t.sla.resolution_due) || "Not configured") + "</dd>" +
    "<dt>Resolved at</dt><dd>" + SC.esc((t.sla && t.sla.resolved_at) || "Not yet") + "</dd><dt>SLA</dt><dd>" + SC.esc((t.sla && (t.sla.remaining || t.sla.status)) || "Not configured") + "</dd></div>" +
    "<h3>Conversation</h3>" + (comments || '<p class="page-sub">No replies yet.</p>') +
    "<h3>Attachments</h3>" + (files.length ? SC.table(["File", "Received", "Visibility"], files.map(function (file) {
      var href = SC.apiBase() + "support/attachments/" + encodeURIComponent(file.id);
      return { cells: ['<a href="' + href + '">' + SC.esc(file.name) + "</a>", SC.esc(file.at), SC.esc(file.visibility)] };
    })) : '<p class="page-sub">No attachments.</p>') +
    "<h3>Timeline</h3>" + SC.table(["When", "Event", "Detail"], (t.timeline || []).map(function (event) {
      return { cells: [SC.esc(event.at), SC.esc(event.event), SC.esc(event.detail)] };
    }));
};

SC.supportPost = function (path, body, ok) {
  SC.api(path, { method: "POST", body: body || {} }).then(function (row) {
    SC.closeModal && SC.closeModal();
    SC.supportClear();
    var ticket = (row && row.ticket) || row;
    SC.toast((row && row.reply_notice) || (ticket && ticket.id ? (ok + " " + ticket.id) : ok) || "Saved");
    if (ticket && ticket.id && String(ticket.id).indexOf("CS-") === 0) location.hash = "#sales/support/" + encodeURIComponent(ticket.id);
    else SC.route();
  }).catch(function (err) { SC.toast((err && err.message) || "Request failed", true); });
};

(function () {
  var orig = SC.handleAction;
  SC.handleAction = function (act, el) {
    if (act === "postsale-reply" || act === "postsale-note") {
      SC.modal(act === "postsale-reply" ? "Reply to customer" : "Internal note",
        '<textarea class="textarea" id="psBody"></textarea>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="postsale-save" data-kind="' + (act === "postsale-reply" ? "reply" : "note") + '" data-id="' + SC.esc(el.getAttribute("data-id")) + '">Save</button>');
      return;
    }
    if (act === "postsale-save") {
      var text = document.getElementById("psBody");
      var kind = el.getAttribute("data-kind") === "reply" ? "reply" : "note";
      SC.api("post-sale/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/" + kind, { method: "POST", body: kind === "reply" ? { body: text ? text.value : "" } : { note: text ? text.value : "" } }).then(function () {
        SC.closeModal();
        SC.state.postSaleDesk = undefined;
        SC.toast("Saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Not saved", true); });
      return;
    }
    if (act === "postsale-settings") {
      var enabled = document.getElementById("psEnabled");
      var trigger = document.getElementById("psTrigger");
      SC.api("post-sale/settings", { method: "POST", body: { enabled: enabled ? enabled.value : "1", trigger: trigger ? trigger.value : "delivered" } }).then(function () {
        SC.state.postSaleDesk = undefined;
        SC.toast("After-sales settings saved.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Not saved", true); });
      return;
    }
    if (act === "support-refresh") { SC.supportClear(); SC.route(); return; }
    if (act === "support-search") {
      var box = document.getElementById("supportQ");
      SC.state.supportQ = box ? box.value : "";
      SC.route();
      return;
    }
    if (act === "support-export") {
      var desk = SC.state.supportDesk || {};
      var lines = ["Ticket,Subject,Customer,Status"].concat((desk.tickets || []).map(function (row) {
        return [row.id, row.subject, row.customer, row.status].map(function (v) { return '"' + String(v || "").replace(/"/g, '""') + '"'; }).join(",");
      }));
      var blob = new Blob([lines.join("\n")], { type: "text/csv" });
      var a = document.createElement("a");
      a.href = URL.createObjectURL(blob);
      a.download = "support-tickets.csv";
      a.click();
      return;
    }
    if (act === "support-ticket-new") {
      var types = ((SC.state.supportDesk || {}).types || []).map(function (t) { return t.title; });
      if (!types.length) types = ["Product Issue", "Warranty Claim", "Service Request", "Other"];
      SC.modal("Create Support Ticket",
        '<p class="page-sub">This creates the ticket in Sales after-sales support.</p><div class="form-grid">' +
        SC.field("Customer", "stCustomer", el.getAttribute("data-customer") || "") +
        SC.field("Contact", "stContact", "") +
        SC.field("Sales order", "stOrder", el.getAttribute("data-order") || "") +
        SC.field("Product", "stProduct", el.getAttribute("data-product") || "") +
        SC.field("Subject", "stSubject", "", true) +
        SC.selectF("Issue type", "stType", types, el.getAttribute("data-type") || types[0]) +
        SC.selectF("Priority", "stPriority", ["High", "Medium", "Low"], "Medium") +
        '<div class="field full"><label>Description</label><textarea class="textarea" id="stBody"></textarea></div>' +
        '<div class="field full"><label>Attachments</label><input type="file" id="stCreateFiles" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv"></div></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-ticket-save" data-account="' + SC.esc(el.getAttribute("data-account") || "") + '">Create ticket</button>');
      return;
    }
    if (act === "support-ticket-save") {
      var val = function (id) { var n = document.getElementById(id) || document.querySelector('[name="' + id + '"]'); return n ? n.value : ""; };
      var createFiles = document.getElementById("stCreateFiles");
      var createForm = new FormData();
      createForm.append("account_id", String(Number(el.getAttribute("data-account") || 0)));
      createForm.append("customer", val("stCustomer"));
      createForm.append("contact", val("stContact"));
      createForm.append("order_no", val("stOrder"));
      createForm.append("product", val("stProduct"));
      createForm.append("subject", val("stSubject"));
      createForm.append("issue_type", val("stType"));
      createForm.append("priority", val("stPriority"));
      createForm.append("description", val("stBody"));
      createForm.append("source", "desk");
      if (createFiles && createFiles.files) {
        for (var cfi = 0; cfi < createFiles.files.length; cfi++) createForm.append("attachments[]", createFiles.files[cfi]);
      }
      SC.supportPost("support", createForm, "Ticket created.");
      return;
    }
    if (act === "support-query-new") {
      SC.modal("New Query", '<div class="form-grid">' +
        SC.selectF("Source", "sqSource", ["Email", "WhatsApp", "Website", "Portal", "Phone", "Manual Entry"], "Manual Entry") +
        SC.field("Contact", "sqContact", "") + SC.field("Email", "sqEmail", "") + SC.field("Phone", "sqPhone", "") +
        SC.field("Subject", "sqSubject", "", true) + SC.field("Order", "sqOrder", "") + SC.field("Product", "sqProduct", "") +
        '<div class="field full"><label>Message</label><textarea class="textarea" id="sqBody"></textarea></div></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-query-save">Save query</button>');
      return;
    }
    if (act === "support-query-save") {
      var qv = function (id) { var n = document.getElementById(id) || document.querySelector('[name="' + id + '"]'); return n ? n.value : ""; };
      SC.supportPost("support/queries", {
        source: qv("sqSource"), contact: qv("sqContact"), email: qv("sqEmail"), phone: qv("sqPhone"),
        subject: qv("sqSubject"), order_no: qv("sqOrder"), product: qv("sqProduct"), body: qv("sqBody")
      }, "Query captured.");
      return;
    }
    if (act === "support-convert") { SC.supportPost("support/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/ticket", {}, "Ticket created."); return; }
    if (act === "support-spam") { SC.supportPost("support/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/spam", {}, "Marked as spam."); return; }
    if (act === "support-link") {
      SC.modal("Link existing ticket", SC.field("Ticket number", "linkTicket", "CS-OPS-001", true),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-link-save" data-id="' + SC.esc(el.getAttribute("data-id")) + '">Link</button>');
      return;
    }
    if (act === "support-link-save") {
      var ticketNo = document.getElementById("linkTicket") || document.querySelector('[name="linkTicket"]');
      SC.supportPost("support/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/link", { ticket: ticketNo ? ticketNo.value : "" }, "Linked.");
      return;
    }
    if (act === "support-reply" || act === "support-note") {
      var queryReply = act === "support-reply";
      var queryTo = el.getAttribute("data-email") || "";
      SC.modal(queryReply ? "Reply to customer" : "Internal note",
        '<p class="page-sub">' + (queryReply
          ? ("This is emailed to " + (queryTo || "the customer email on this query") + " and kept on the query.")
          : "Only your team sees an internal note. It is not emailed.") + '</p><textarea class="textarea" id="sqNote"></textarea>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-note-save" data-kind="' + (queryReply ? "reply" : "note") + '" data-id="' + SC.esc(el.getAttribute("data-id")) + '">' + (queryReply ? "Send" : "Save") + "</button>");
      return;
    }
    if (act === "support-note-save") {
      var note = document.getElementById("sqNote");
      var kind = el.getAttribute("data-kind") === "reply" ? "reply" : "note";
      SC.supportPost("support/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/" + kind, { body: note ? note.value : "" }, "Saved.");
      return;
    }
    if (act === "support-assign") {
      var people = SC.supportPeople();
      SC.modal("Assign query for triage",
        '<p class="page-sub">This assigns the query only. The ticket assignee is not changed.</p>' +
        (people.length
          ? '<select class="select" id="sqWho" style="width:100%">' + people.filter(function (p) { return Number(p.user_id) > 0; }).map(function (p) { return '<option value="' + Number(p.user_id) + '">' + SC.esc(p.name) + "</option>"; }).join("") + "</select>"
          : SC.field("User id", "sqWho", "")),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-assign-save" data-id="' + SC.esc(el.getAttribute("data-id")) + '">Assign</button>');
      return;
    }
    if (act === "support-ticket-reply" || act === "support-ticket-note") {
      var noteKind = act === "support-ticket-note";
      var ticketTo = el.getAttribute("data-email") || "";
      SC.modal(noteKind ? "Internal note" : "Reply to customer",
        '<p class="page-sub">' + (noteKind ? "Customers never see internal notes or files attached to them." : ("This reply is emailed to " + (ticketTo || "the customer email on this ticket") + " and kept on the ticket.")) + '</p><textarea class="textarea" id="stBody"></textarea><p><input type="file" id="stFiles" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv"></p>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-ticket-msg" data-kind="' + (noteKind ? "note" : "reply") + '" data-id="' + SC.esc(el.getAttribute("data-id")) + '">' + (noteKind ? "Save" : "Send") + "</button>");
      return;
    }
    if (act === "support-ticket-msg") {
      var stBody = document.getElementById("stBody");
      var stFiles = document.getElementById("stFiles");
      var stKind = el.getAttribute("data-kind") === "note" ? "note" : "reply";
      var stForm = new FormData();
      stForm.append("body", stBody ? stBody.value : "");
      if (stFiles && stFiles.files) {
        for (var sti = 0; sti < stFiles.files.length; sti++) stForm.append("attachments[]", stFiles.files[sti]);
      }
      SC.supportPost("support/" + encodeURIComponent(el.getAttribute("data-id")) + "/" + stKind, stForm, "Saved.");
      return;
    }
    if (act === "support-ticket-assign") {
      var desk = SC.state.supportDesk || {};
      var ops = desk.operations || {};
      var load = {};
      (ops.workload || []).forEach(function (row) { load[Number(row.user_id)] = row; });
      var agents = SC.supportPeople().filter(function (p) { return Number(p.user_id) > 0; });
      var people = agents.map(function (p) {
        var w = load[Number(p.user_id)] || {};
        var open = w.open == null ? "" : " · " + Number(w.open) + " open";
        return '<option value="' + Number(p.user_id) + '" data-team="' + Number(w.team_id || 0) + '">' + SC.esc(p.name) + open + (p.role ? " · " + SC.esc(p.role) : "") + "</option>";
      }).join("");
      var teams = (ops.teams || []).map(function (team) {
        return '<option value="' + Number(team.id) + '">' + SC.esc(team.name) + "</option>";
      }).join("");
      SC.modal("Assign ticket",
        (people
          ? '<label class="page-sub">Owner</label><select class="select" id="stWho" style="width:100%"><option value="0">Unassigned</option>' + people + "</select>"
          : SC.field("User id", "stWho", "")) +
        '<label class="page-sub">Team queue</label><select class="select" id="stTeam" style="width:100%"><option value="0">Keep the current team</option>' + teams + "</select>" +
        '<p class="page-sub">The open count is this person’s current support tickets. Leave the team unchanged to keep the ticket where it is. An owner assigned to a ticket with no team is placed on that person’s sales team.</p>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-ticket-assign-save" data-id="' + SC.esc(el.getAttribute("data-id")) + '">Assign</button>');
      return;
    }
    if (act === "support-ticket-assign-save") {
      var stWho = document.getElementById("stWho");
      var stTeam = document.getElementById("stTeam");
      var assignPayload = { assigned_user_id: stWho ? Number(stWho.value) : 0 };
      if (stTeam && Number(stTeam.value) > 0) assignPayload.team_id = Number(stTeam.value);
      SC.supportPost("support/" + encodeURIComponent(el.getAttribute("data-id")) + "/assign", assignPayload, "Assigned.");
      return;
    }
    if (act === "support-ticket-status") {
      SC.supportPost("support/" + encodeURIComponent(el.getAttribute("data-id")) + "/status", { status: el.getAttribute("data-status") }, "Status updated.");
      return;
    }
    if (act === "support-assign-save") {
      var who = document.getElementById("sqWho") || document.querySelector('[name="sqWho"]');
      SC.supportPost("support/queries/" + encodeURIComponent(el.getAttribute("data-id")) + "/assign", { assigned_user_id: who ? Number(who.value) : 0 }, "Query assigned.");
      return;
    }
    if (act === "support-sla-save") {
      var policies = [];
      document.querySelectorAll("[data-sla-row]").forEach(function (row) {
        var read = function (name) {
          var node = row.querySelector('[data-sla="' + name + '"]');
          return node ? node.value : "";
        };
        var unit = function (name) {
          var node = row.querySelector('[data-sla-unit="' + name + '"]');
          return node ? node.value : "minutes";
        };
        policies.push({
          priority: read("priority"),
          first_value: read("first"),
          first_unit: unit("first"),
          resolution_value: read("resolution"),
          resolution_unit: unit("resolution"),
          risk_value: read("risk"),
          risk_unit: unit("risk"),
          enabled: read("enabled") === "1" ? 1 : 0
        });
      });
      SC.supportPost("support/sla-policies", { policies: policies }, "SLA policies saved.");
      return;
    }
    if (act === "support-settings-save") {
      var email = document.getElementById("support_email") || document.querySelector('[name="support_email"]');
      var auto = document.getElementById("supportAuto");
      SC.supportPost("support/settings", { support_email: email ? email.value : "", auto_create_ticket: auto ? auto.value : "0" }, "Settings saved.");
      return;
    }
    if (act === "support-faq-new" || act === "support-faq-edit") {
      var current = null;
      if (act === "support-faq-edit") {
        current = ((SC.state.supportDesk || {}).faqs || []).find(function (f) { return String(f.id) === String(el.getAttribute("data-id")); });
      }
      current = current || { question: "", answer: "", category: "Getting Started", id: 0 };
      SC.modal(current.id ? "Edit FAQ" : "Add FAQ",
        SC.selectF("Category", "faqCat", ["Getting Started", "Installation", "Connectivity", "Configuration", "Warranty", "Returns", "Payments", "Account / Portal", "Troubleshooting"], current.category) +
        SC.field("Question", "faqQ", current.question, true) +
        '<div class="field full"><label>Answer</label><textarea class="textarea" id="faqA">' + SC.esc(current.answer) + "</textarea></div>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="support-faq-save" data-id="' + current.id + '">Save</button>');
      return;
    }
    if (act === "support-faq-save") {
      var fq = function (id) { var n = document.getElementById(id) || document.querySelector('[name="' + id + '"]'); return n ? n.value : ""; };
      var fid = Number(el.getAttribute("data-id") || 0);
      SC.supportPost(fid ? "support/faqs/" + fid : "support/faqs", { category: fq("faqCat"), question: fq("faqQ"), answer: fq("faqA"), published: 1 }, "FAQ saved.");
      return;
    }
    if (act === "support-faq-pub") {
      var existing = ((SC.state.supportDesk || {}).faqs || []).find(function (f) { return String(f.id) === String(el.getAttribute("data-id")); }) || {};
      SC.supportPost("support/faqs/" + encodeURIComponent(el.getAttribute("data-id")), {
        category: existing.category, question: existing.question, answer: existing.answer, published: el.getAttribute("data-published")
      }, "FAQ updated.");
      return;
    }
    if (act === "ops-assign") {
      SC.opsAssignOpen(el.getAttribute("data-entity") || "lead", [el.getAttribute("data-id")], el.getAttribute("data-owner-role") || "owner");
      return;
    }
    if (act === "ops-bulk") {
      SC.opsAssignOpen(el.getAttribute("data-entity") || "lead", SC.selectedCrmLeadIds());
      return;
    }
    if (act === "ops-do-assign") {
      var job = SC.state.opsAssign || {};
      var who = document.getElementById("opsAssignee");
      var reason = document.getElementById("opsAssignReason");
      var task = document.getElementById("opsAssignTask");
      SC.api("operations/assign", { method: "POST", body: {
        entity_type: job.entity, ids: job.ids, assigned_to: who ? Number(who.value) : 0,
        owner_role: job.owner_role || "owner", reason: reason ? reason.value : "", create_task: !!(task && task.checked)
      } }).then(function () {
        SC.closeModal();
        SC.state.opsBench = undefined;
        SC.state.opsQueue = undefined;
        SC.state.opsPending = undefined;
        SC.toast("Assigned. History and the employee notification were recorded.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Assign failed", true); });
      return;
    }
    if (act === "ops-task-new") {
      SC.opsTaskOpen(el.getAttribute("data-entity") || "general", el.getAttribute("data-id"), el.getAttribute("data-label") || "", el.getAttribute("data-user"));
      return;
    }
    if (act === "ops-row-assign") {
      var key = el.getAttribute("data-key");
      var picker = document.querySelector('.ops-who[data-key="' + key + '"]');
      var assignee = picker ? Number(picker.value) : 0;
      if (!assignee) { SC.toast("Select an employee", true); return; }
      var mode = el.getAttribute("data-mode") || "owner";
      var create = el.getAttribute("data-create") === "1";
      var done = function () {
        SC.state.opsPending = undefined;
        SC.state.opsBench = undefined;
        Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsTasks") === 0) SC.state[k] = undefined; });
        SC.toast("Assigned from pending work.");
        SC.route();
      };
      if (mode === "task" || create) {
        SC.api("operations/tasks", { method: "POST", body: {
          title: (el.getAttribute("data-label") || "Follow up"),
          assigned_to: assignee,
          priority: "Medium",
          related_entity_type: el.getAttribute("data-entity") || "general",
          related_entity_id: Number(el.getAttribute("data-num") || 0),
          related_label: el.getAttribute("data-label") || ""
        } }).then(function () {
          if (mode === "owner") {
            return SC.api("operations/assign", { method: "POST", body: {
              entity_type: el.getAttribute("data-entity"), ids: [el.getAttribute("data-id")], assigned_to: assignee, create_task: false, reason: "Assigned from pending work"
            } });
          }
        }).then(done).catch(function (err) { SC.toast((err && err.message) || "Assign failed", true); });
        return;
      }
      SC.api("operations/assign", { method: "POST", body: {
        entity_type: el.getAttribute("data-entity"), ids: [el.getAttribute("data-id")], assigned_to: assignee, reason: "Assigned from pending work"
      } }).then(done).catch(function (err) { SC.toast((err && err.message) || "Assign failed", true); });
      return;
    }
    if (act === "ops-do-task") {
      var taskJob = SC.state.opsTask || {};
      var date = document.getElementById("opsTaskDate");
      var time = document.getElementById("opsTaskTime");
      var rec = (document.getElementById("opsTaskRecord") || {}).value || "";
      var parts = rec ? String(rec).split("|") : [];
      var typeEl = document.getElementById("opsTaskType");
      var dueAt = date && date.value ? (date.value + " " + ((time && time.value) || "17:00")) : "";
      SC.api("operations/tasks", { method: "POST", body: {
        title: (document.getElementById("opsTaskTitle") || {}).value || "Follow up",
        assigned_to: Number((document.getElementById("opsTaskWho") || {}).value || 0),
        priority: (document.getElementById("opsTaskPriority") || {}).value || "Medium",
        due_at: dueAt,
        instructions: (document.getElementById("opsTaskNote") || {}).value || "",
        related_entity_type: (typeEl && typeEl.value) || taskJob.entity || "general",
        related_entity_id: parts[0] ? Number(parts[0]) : (taskJob.id || 0),
        related_label: parts[2] || parts[1] || taskJob.label || ""
      } }).then(function () {
        SC.closeModal();
        SC.state.opsPending = undefined;
        Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsTasks") === 0) SC.state[k] = undefined; });
        SC.toast("Task assigned. It appears under Assigned By Me and on the employee's My Tasks.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Task failed", true); });
      return;
    }
    if (act === "ops-task-manage") {
      var taskId = el.getAttribute("data-id");
      var taskAct = el.getAttribute("data-task-action");
      if (taskAct === "extend") {
        var due = window.prompt("New due date (YYYY-MM-DD HH:MM)");
        if (!due) return;
        SC.api("operations/tasks/" + taskId + "/extend", { method: "POST", body: { due_at: due } }).then(function () {
          Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsTask") === 0) SC.state[k] = undefined; });
          SC.toast("Due date updated");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Update failed", true); });
        return;
      }
      if (taskAct === "priority") {
        var pri = window.prompt("Priority: Low, Medium, High, or Urgent", "High");
        if (!pri) return;
        SC.api("operations/tasks/" + taskId + "/priority", { method: "POST", body: { priority: pri } }).then(function () {
          Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsTask") === 0) SC.state[k] = undefined; });
          SC.toast("Priority updated");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Update failed", true); });
        return;
      }
      SC.api("operations/assignees").then(function (data) {
        var options = (data.items || []).map(function (p) {
          return '<option value="' + p.user_id + '">' + SC.esc(p.name) + " · " + SC.esc(p.role || "") + "</option>";
        }).join("");
        SC.state.opsReassign = taskId;
        SC.modal("Reassign task", '<div class="field"><label>Assign to</label><select class="select" id="opsReassignWho" style="width:100%">' + options + "</select></div>",
          '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="ops-do-reassign">Reassign</button>');
      }).catch(function (err) { SC.toast((err && err.message) || "Employees could not be loaded", true); });
      return;
    }
    if (act === "ops-do-reassign") {
      var whoEl = document.getElementById("opsReassignWho");
      SC.api("operations/tasks/" + SC.state.opsReassign + "/reassign", { method: "POST", body: { assigned_to: whoEl ? Number(whoEl.value) : 0 } }).then(function () {
        SC.closeModal();
        Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsTask") === 0) SC.state[k] = undefined; });
        SC.toast("Task reassigned");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Reassign failed", true); });
      return;
    }
    if (act === "ops-po-new") {
      var via = el.getAttribute("data-via") || "Manual";
      SC.api("operations/related?type=customer").then(function (pack) {
        var customers = (pack.items || []).map(function (r) {
          return '<option value="' + SC.esc(r.ref) + '">' + SC.esc(r.label) + "</option>";
        }).join("");
        SC.modal(via === "Upload" ? "Upload customer PO" : "Add customer PO",
          '<div class="field"><label>PO number</label><input class="input" id="opsPoNo"></div>' +
          '<div class="field"><label>Customer</label><select class="select" id="opsPoCust" style="width:100%">' + customers + "</select></div>" +
          '<div class="field"><label>Amount</label><input class="input" id="opsPoAmt" type="number"></div>' +
          '<div class="field"><label>PO date</label><input class="input" id="opsPoDate" type="date"></div>' +
          '<div class="field"><label>Received via</label><select class="select" id="opsPoVia"><option' + (via === "Manual" ? " selected" : "") + '>Manual</option><option' + (via === "Upload" ? " selected" : "") + '>Upload</option><option>Email</option><option>Import</option></select></div>' +
          (via === "Upload" ? '<div class="field"><label>File name</label><input class="input" id="opsPoFile" placeholder="PO scan name"></div>' : "") +
          '<p class="page-sub">Email stays Pending until a mailbox is connected. This does not create a finance or inventory document.</p>',
          '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="ops-po-save">Save PO</button>');
      }).catch(function (err) { SC.toast((err && err.message) || "Customers could not be loaded", true); });
      return;
    }
    if (act === "ops-po-save") {
      SC.api("operations/purchase-orders", { method: "POST", body: {
        po_number: (document.getElementById("opsPoNo") || {}).value || "",
        account: (document.getElementById("opsPoCust") || {}).value || "",
        amount: Number((document.getElementById("opsPoAmt") || {}).value || 0),
        po_date: (document.getElementById("opsPoDate") || {}).value || "",
        received_via: (document.getElementById("opsPoVia") || {}).value || "Manual",
        attachment_note: (document.getElementById("opsPoFile") || {}).value || ""
      } }).then(function () {
        SC.closeModal();
        SC.state.opsPos = undefined;
        SC.state.opsPending = undefined;
        SC.toast("Customer PO saved.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "PO was not saved", true); });
      return;
    }
    if (act === "ops-contract-new") {
      SC.api("operations/related?type=customer").then(function (pack) {
        var customers = (pack.items || []).map(function (r) {
          return '<option value="' + SC.esc(r.ref) + '">' + SC.esc(r.label) + "</option>";
        }).join("");
        SC.modal("Add contract",
          '<div class="field"><label>Title</label><input class="input" id="opsCtTitle"></div>' +
          '<div class="field"><label>Customer</label><select class="select" id="opsCtCust" style="width:100%">' + customers + "</select></div>" +
          '<div class="field"><label>Type</label><select class="select" id="opsCtType"><option>AMC</option><option>Support</option><option>Warranty</option></select></div>' +
          '<div class="field"><label>Value</label><input class="input" id="opsCtVal" type="number"></div>' +
          '<div class="field"><label>End date</label><input class="input" id="opsCtEnd" type="date"></div>',
          '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="ops-contract-save">Save contract</button>');
      }).catch(function (err) { SC.toast((err && err.message) || "Customers could not be loaded", true); });
      return;
    }
    if (act === "ops-contract-save") {
      SC.api("operations/contracts", { method: "POST", body: {
        title: (document.getElementById("opsCtTitle") || {}).value || "",
        account: (document.getElementById("opsCtCust") || {}).value || "",
        contract_type: (document.getElementById("opsCtType") || {}).value || "AMC",
        contract_value: Number((document.getElementById("opsCtVal") || {}).value || 0),
        end_date: (document.getElementById("opsCtEnd") || {}).value || ""
      } }).then(function () {
        SC.closeModal();
        SC.state.opsContracts = undefined;
        SC.toast("Contract saved.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Contract was not saved", true); });
      return;
    }
    if (act === "save-delivery") {
      var delId = el.getAttribute("data-id") || "";
      var body = new FormData();
      body.append("status", (document.getElementById("delStatus") || {}).value || "Pending");
      body.append("transporter", (document.getElementById("delTransporter") || {}).value || "");
      body.append("tracking", (document.getElementById("delTracking") || {}).value || "");
      body.append("challan", (document.getElementById("delChallan") || {}).value || "");
      body.append("notes", (document.getElementById("delNotes") || {}).value || "");
      var podInput = document.getElementById("delPod");
      if (podInput && podInput.files && podInput.files[0]) body.append("pod", podInput.files[0]);
      SC.api("operations/deliveries/" + encodeURIComponent(delId), { method: "POST", body: body }).then(function (row) {
        SC.state["opsDel" + delId] = row || undefined;
        SC.state.opsFulfil = undefined;
        SC.toast("Delivery saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Delivery was not saved", true); });
      return;
    }
    if (act === "ops-refresh") {
      var refreshKey = el.getAttribute("data-key");
      if (refreshKey) SC.state[refreshKey] = undefined;
      SC.toast("Refreshed.");
      SC.route();
      return;
    }
    if (act === "ops-save-target") {
      SC.api("operations/targets", { method: "POST", body: {
        owner_user_id: Number((document.getElementById("opsTargetUser") || {}).value || 0),
        metric: (document.getElementById("opsTargetMetric") || {}).value || "revenue",
        target_value: Number((document.getElementById("opsTargetValue") || {}).value || 0)
      } }).then(function () {
        SC.state.opsTargetsTab = undefined;
        SC.toast("Target saved.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Target was not saved", true); });
      return;
    }
    if (act === "ops-save-setting") {
      var key = el.getAttribute("data-key");
      var input = document.querySelector('[data-setting-key="' + key + '"]');
      SC.api("operations/settings", { method: "POST", body: { setting_key: key, setting_value: input ? input.value : "" } }).then(function () {
        SC.state.opsSettings = undefined;
        SC.toast("Business rule saved. It applies to later transactions.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
      return;
    }
    if (act === "ops-add-setting") {
      var newKey = ((document.getElementById("ops_new_key") || {}).value || "").trim();
      var newVal = ((document.getElementById("ops_new_value") || {}).value || "").trim();
      if (!newKey) { SC.toast("Enter a rule key", true); return; }
      SC.api("operations/settings", { method: "POST", body: { setting_key: newKey, setting_value: newVal } }).then(function () {
        SC.state.opsSettings = undefined;
        SC.toast("Rule added. It applies to later transactions.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not add the rule", true); });
      return;
    }
    if (act === "ops-add-approval") {
      var ruleName = ((document.getElementById("ops_rule_name") || {}).value || "").trim();
      if (!ruleName) { SC.toast("Enter an approval rule name", true); return; }
      SC.api("operations/approval-rules", { method: "POST", body: {
        name: ruleName,
        metric: ((document.getElementById("ops_rule_metric") || {}).value || "discount_pct"),
        min_value: ((document.getElementById("ops_rule_min") || {}).value || 0),
        max_value: ((document.getElementById("ops_rule_max") || {}).value || 0),
        approver_role: ((document.getElementById("ops_rule_role") || {}).value || "sales_manager"),
        requires_approval: !!(document.getElementById("ops_rule_req") && document.getElementById("ops_rule_req").checked)
      } }).then(function () {
        SC.state.opsSettings = undefined;
        SC.toast("Approval rule added.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not add the approval rule", true); });
      return;
    }
    if (act === "ops-po" || act === "ops-contract") {
      var recId = el.getAttribute("data-id");
      var recAction = el.getAttribute("data-task-action");
      var path = act === "ops-po" ? "operations/purchase-orders/" : "operations/contracts/";
      SC.api(path + recId + "/" + recAction, { method: "POST", body: {} }).then(function () {
        SC.state["opsDossierpo" + recId] = undefined;
        SC.state["opsDossiercontract" + recId] = undefined;
        SC.state.opsPos = undefined;
        SC.state.opsContracts = undefined;
        SC.toast("Saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Action failed", true); });
      return;
    }
    if (act === "ops-stakeholder") {
      var form = el.closest ? el.closest("[data-stakeholder-form]") : null;
      if (!form) return;
      var body = {
        opportunity_id: form.getAttribute("data-opportunity-id"),
        contact_id: (form.querySelector("[name=contact_id]") || {}).value,
        role_name: (form.querySelector("[name=role_name]") || {}).value,
        influence: (form.querySelector("[name=influence]") || {}).value,
        notes: (form.querySelector("[name=notes]") || {}).value,
        is_primary: (form.querySelector("[name=is_primary]") || {}).checked ? 1 : 0
      };
      SC.api("operations/stakeholders", { method: "POST", body: body }).then(function () {
        Object.keys(SC.state).forEach(function (k) { if (k.indexOf("opsDossier") === 0) SC.state[k] = undefined; });
        SC.toast("Buying committee updated");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the contact", true); });
      return;
    }
    if (act === "ops-task") {
      var id = el.getAttribute("data-id");
      var action = el.getAttribute("data-task-action");
      SC.api("operations/tasks/" + id + "/" + action, { method: "POST", body: {} }).then(function () {
        SC.state["opsTask" + id] = undefined;
        SC.state.opsTasks = undefined;
        SC.toast("Task updated");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Task update failed", true); });
      return;
    }
    if (typeof orig === "function") return orig.call(SC, act, el);
  };
})();

function opsMoney(value) {
  if (typeof value === "number" && Math.abs(value) >= 1000) return SC.inr(value);
  return SC.esc(value == null || value === "" ? "—" : String(value));
}

SC.opsDossierHtml = function (kind, ref) {
  if (!ref) return "";
  var key = "opsDossier" + kind + ref;
  return opsLoad(key, "operations/dossier/" + encodeURIComponent(kind) + "/" + encodeURIComponent(ref), function (data) {
    if (!data || data.error) return "";
    var header = (data.header || []).map(function (p) {
      return "<dt>" + SC.esc(p.label) + "</dt><dd>" + opsMoney(p.value) + "</dd>";
    }).join("");
    var sections = (data.sections || []).map(function (sec) {
      var body = "";
      if (sec.rows) {
        var linkPo = sec.title === "Customer POs";
        body = sec.rows.length
          ? SC.table(sec.columns || [], sec.rows.map(function (r) {
              return { cells: r.map(function (cell, idx) {
                if (linkPo && idx === 0 && cell) return '<a href="#sales/purchase-orders/' + encodeURIComponent(cell) + '">' + SC.esc(String(cell)) + "</a>";
                return opsMoney(cell);
              }) };
            }))
          : '<p class="page-sub">Nothing linked here yet. Related records appear when they are connected to this ' + SC.esc(kind) + ".</p>";
      } else if (sec.pairs) {
        body = '<div class="kv">' + sec.pairs.map(function (p) {
          return "<dt>" + SC.esc(p.label) + "</dt><dd>" + opsMoney(p.value) + "</dd>";
        }).join("") + "</div>";
      }
      return '<div class="card" style="margin-top:14px"><div class="card-h">' + SC.esc(sec.title) + '</div><div class="card-b">' + body + "</div></div>";
    }).join("");
    var form = "";
    if (data.can_edit && data.contacts && data.contacts.length && kind === "opportunity") {
      form = '<div class="card" style="margin-top:14px" data-stakeholder-form data-opportunity-id="' + data.id + '"><div class="card-h">Add a buying-committee contact</div><div class="card-b"><div class="form-grid">' +
        '<div class="field"><label>Existing contact</label><select class="select" name="contact_id" style="width:100%">' +
        data.contacts.map(function (c) { return '<option value="' + c.id + '">' + SC.esc(c.name) + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Role</label><select class="select" name="role_name" style="width:100%">' +
        (data.roles || []).map(function (r) { return "<option>" + SC.esc(r) + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Influence</label><select class="select" name="influence" style="width:100%"><option>High</option><option>Medium</option><option>Low</option></select></div>' +
        '<div class="field full"><label>Notes</label><input class="input" name="notes"></div></div>' +
        '<label style="display:flex;gap:8px;align-items:center;margin-top:8px"><input type="checkbox" name="is_primary"> Primary contact</label>' +
        '<button type="button" class="btn btn-primary btn-sm" style="margin-top:10px" data-action="ops-stakeholder">Save stakeholder</button></div></div>';
    }
    var actions = "";
    if (kind === "po") {
      actions = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">' +
        '<button type="button" class="btn btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="verify">Verify PO</button>' +
        '<button type="button" class="btn btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="reject">Request correction</button>' +
        (data.can_order ? '<button type="button" class="btn btn-primary btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="order">Create order</button>' : "") +
        "</div>";
    }
    if (kind === "contract") {
      actions = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">' +
        '<button type="button" class="btn btn-sm" data-action="ops-contract" data-id="' + data.id + '" data-task-action="amend">Record amendment</button>' +
        '<button type="button" class="btn btn-primary btn-sm" data-action="ops-contract" data-id="' + data.id + '" data-task-action="renew">Start renewal</button></div>';
    }
    return '<div class="ops-dossier" style="margin-top:18px"><div class="page-sub">Commercial record · ' + SC.esc(data.ref || "") + "</div>" +
      '<div class="card"><div class="card-b"><div class="kv">' + header + "</div>" + actions + "</div></div>" + sections + form + "</div>";
  });
};

SC.pages.purchaseOrderDetail = function (id) {
  return SC.crumbs([{ href: "#sales/purchase-orders", label: "Customer PO" }, { href: "#sales/purchase-orders/" + id, label: "PO" }]) +
    SC.pageHead("Customer purchase order", "The customer’s purchase order. Verify it, then create one sales order.") +
    opsLoad("opsPoDoc" + id, "operations/dossier/po/" + encodeURIComponent(id), function (data) {
      var doc = data.document;
      var actions = '<div style="display:flex;gap:8px;flex-wrap:wrap;margin:12px 0">' +
        '<button type="button" class="btn btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="verify">Verify PO</button>' +
        '<button type="button" class="btn btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="reject">Request correction</button>' +
        (data.can_order ? '<button type="button" class="btn btn-primary btn-sm" data-action="ops-po" data-id="' + data.id + '" data-task-action="order">Create order</button>' : "") +
        "</div>";
      return actions + (doc ? SC.poPaper(doc) : SC.poPaper(null));
    });
};

SC.pages.contractDetail = function (id) {
  return SC.crumbs([{ href: "#sales/contracts", label: "Contracts" }, { href: "#sales/contracts/" + id, label: "Contract" }]) +
    SC.pageHead("Contract", "Amendments are kept. Renewal opens a CRM opportunity and does not erase the current agreement.") +
    SC.opsDossierHtml("contract", id);
};

SC.pages.commercialReports = function () {
  return SC.crumbs([{ href: "#sales/reports", label: "Reports" }, { href: "#sales/commercial-reports", label: "Operating reports" }]) +
    SC.pageHead("Operating reports", "Counts come from current leads, deals, quotes, handoffs and contracts.") +
    opsLoad("opsReports", "operations/reports", function (data) {
      var blocks = ["lead_funnel", "handoffs", "quotes", "approvals", "deals", "contracts", "competitors", "outstanding"];
      return blocks.map(function (key) {
        var rows = data[key] || [];
        return '<div class="card" style="margin-top:14px"><div class="card-h">' + SC.esc(key.replace(/_/g, " ")) + '</div><div class="card-b">' +
          (rows.length ? SC.table(["Item", "Value"], rows.map(function (r) {
            return { cells: [SC.esc(r.label), typeof r.value === "number" && r.value > 1000 ? SC.inr(r.value) : String(r.value)] };
          })) : '<p class="page-sub">No rows for this report.</p>') + "</div></div>";
      }).join("");
    });
};

(function () {
  function append(name, kindOf) {
    var orig = SC.pages[name];
    if (typeof orig !== "function" || orig._opsDossier) return;
    var wrapped = function () {
      var html = orig.apply(SC.pages, arguments);
      var ref = kindOf.apply(null, arguments);
      return html + (ref ? SC.opsDossierHtml(ref.kind, ref.id) : "");
    };
    wrapped._opsDossier = true;
    SC.pages[name] = wrapped;
  }
  append("crmOpportunityDetail", function (id) { return { kind: "opportunity", id: id }; });
  append("dealDetail", function (id) { return { kind: "deal", id: id }; });
  append("quoteDetail", function (id) { return { kind: "quote", id: id }; });
  append("salesCustomer", function (id) { return { kind: "account", id: id }; });
  var forecast = SC.pages.forecasts;
  if (typeof forecast === "function" && !forecast._opsForecast) {
    SC.pages.forecasts = function () {
      var html = forecast.apply(SC.pages, arguments);
      var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
      var period = (h.q && h.q.period) || "month";
      var extra = '<div class="tabs" style="margin-top:14px">' +
        [["month", "Month"], ["quarter", "Quarter"], ["year", "Year"]].map(function (p) {
          return '<a class="tab' + (period === p[0] ? " active" : "") + '" href="#sales/forecasts?period=' + p[0] + '">' + p[1] + "</a>";
        }).join("") + "</div>" +
        opsLoad("opsForecast" + period, "operations/forecast?period=" + period, function (data) {
          var blocks = [["by_salesperson", "Salesperson"], ["by_team", "Team"], ["by_territory", "Territory"], ["by_product", "Product"]];
          var kpis = '<div class="grid g-4" style="margin:14px 0">' +
            [["Pipeline", data.pipeline], ["Weighted", data.weighted], ["Best case", data.best_case], ["Commit", data.commit], ["Closed won", data.closed_won], ["Forecast", data.forecast]].map(function (k) {
              return SC.kpi(k[0], SC.inrL(k[1] || 0));
            }).join("") + "</div>";
          return kpis + blocks.map(function (b) {
            var rows = data[b[0]] || [];
            return '<div class="card" style="margin-top:14px"><div class="card-h">' + b[1] + '</div><div class="card-b">' +
              (rows.length ? SC.table(["Name", "Pipeline", "Weighted"], rows.map(function (r) {
                return { cells: [SC.esc(r.name), SC.inr(r.pipeline || 0), SC.inr(r.weighted || 0)] };
              })) : '<p class="page-sub">No open deals in this breakdown.</p>') + "</div></div>";
          }).join("") + '<p class="page-sub">Commit uses probability at or above ' + SC.esc(String(data.commit_probability || "")) + "% from Business Rules. Best case uses " + SC.esc(String(data.best_probability || "")) + "%.</p>";
        });
      return html + extra;
    };
    SC.pages.forecasts._opsForecast = true;
  }
  var targets = SC.pages.targets;
  if (typeof targets === "function" && !targets._opsTargets) {
    SC.pages.targets = function () {
      return targets.apply(SC.pages, arguments) +
        '<div style="margin-top:16px">' + opsLoad("opsTargets", "operations/targets", function (data) {
          var items = data.items || [];
          if (!items.length) return '<div class="card"><div class="card-b page-sub">No active targets for this period.</div></div>';
          return '<div class="card"><div class="card-h">Target hierarchy</div><div class="card-b">' +
            SC.table(["Level", "Owner", "Period", "Target", "Achieved", "Pipeline", "Forecast", "Remaining", "%", "Status"], items.map(function (t) {
              var pct = t.achievement_pct == null ? "—" : (t.achievement_pct + "%");
              var gap = t.gap == null ? "—" : SC.inr(t.gap);
              return { cells: [SC.esc(t.level), SC.esc(t.owner), SC.esc(t.period), t.target > 0 ? SC.inr(t.target) : "Not set", SC.inr(t.achieved), SC.inr(t.pipeline), SC.inr(t.forecast), gap, pct, SC.statusChip(t.status || (t.target > 0 ? "Active" : "Not Set"))] };
            })) + "</div></div>";
        }) + "</div>";
    };
    SC.pages.targets._opsTargets = true;
  }
  var orderPage = SC.pages.orderDetail;
  if (typeof orderPage === "function" && !orderPage._opsOrder) {
    SC.pages.orderDetail = function (id, tab) {
      tab = tab || "details";
      return orderPage.apply(SC.pages, arguments) +
        '<div style="margin-top:16px">' + opsLoad("opsOrder" + id, "operations/order-context/" + encodeURIComponent(id), function (data) {
          if (tab === "po") return data.purchase_order ? SC.poPaper(data.purchase_order) : SC.poPaper(null);
          if (tab === "invoices") {
            var invoices = data.invoices || [];
            if (!invoices.length) return '<div class="card"><div class="card-b page-sub">No invoice has been issued for this sales order.</div></div>';
            return invoices.map(function (inv) { return '<div style="margin-top:14px">' + SC.invoicePaper(inv) + "</div>"; }).join("");
          }
          if (tab === "documents") {
            var papers = data.purchase_order ? SC.poPaper(data.purchase_order) : "";
            (data.invoices || []).forEach(function (inv) { papers += '<div style="margin-top:14px">' + SC.invoicePaper(inv) + "</div>"; });
            return papers || '<div class="card"><div class="card-b page-sub">No customer PO or invoice is linked to this sales order. Delivery notes stay with Inventory.</div></div>';
          }
          var lines = (data.products || []).map(function (p) {
            return { cells: (p || []).map(function (c) { return SC.esc(String(c)); }) };
          });
          var poLink = data.customer_po ? '<a href="#sales/orders/' + encodeURIComponent(id) + '?tab=po">' + SC.esc(data.customer_po) + "</a>" : "—";
          var invLink = (data.invoices || []).length
            ? (data.invoices || []).map(function (inv) { return '<a href="#sales/orders/' + encodeURIComponent(id) + '?tab=invoices">' + SC.esc(inv.id) + "</a>"; }).join(", ")
            : "No invoice issued";
          return '<div class="card"><div class="card-h">Linked commercial context</div><div class="card-b">' +
            '<div class="kv"><dt>Customer</dt><dd>' + SC.esc(data.customer || "—") + "</dd>" +
            "<dt>Quote</dt><dd>" + SC.esc(data.quote_no || "—") + "</dd>" +
            "<dt>Deal</dt><dd>" + SC.esc(data.deal_no || "—") + "</dd>" +
            "<dt>Customer PO</dt><dd>" + poLink + "</dd>" +
            "<dt>Fulfilment</dt><dd><a href=\"#sales/deliveries/" + encodeURIComponent(id) + "\">" + SC.esc(data.fulfilment_status || "Pending") + "</a></dd>" +
            "<dt>Invoice</dt><dd>" + invLink + "</dd></div>" +
            (lines.length ? SC.table(["Product", "SKU", "Qty", "Price", "Total", "Delivered"], lines) : '<p class="page-sub">No product lines on this order.</p>') +
            '<p class="page-sub">' + SC.esc(data.note || "") + "</p></div></div>";
        }) + "</div>";
    };
    SC.pages.orderDetail._opsOrder = true;
  }
})();
