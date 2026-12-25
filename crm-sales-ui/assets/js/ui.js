window.SC = window.SC || {};

SC.inr = function (n) {
  n = Number(n || 0);
  return "₹" + n.toLocaleString("en-IN");
};

SC.inrL = function (n) {
  n = Number(n || 0);
  if (n >= 10000000) return "₹" + (n / 10000000).toFixed(2) + " Cr";
  if (n >= 100000) return "₹" + (n / 100000).toFixed(1) + "L";
  return SC.inr(n);
};

SC.esc = function (s) {
  return String(s == null ? "" : s)
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
};

SC.pct = function (a, b) {
  if (!b) return "0%";
  return ((a / b) * 100).toFixed(1) + "%";
};

SC.statusChip = function (st) {
  var s = String(st || "");
  var cls = "chip";
  var map = {
    Active: "chip-ok", Won: "chip-ok", Accepted: "chip-ok", Confirmed: "chip-ok", Fulfilled: "chip-ok",
    Completed: "chip-ok", Approved: "chip-ok", Achieved: "chip-ok", Exceeded: "chip-ok", "On Track": "chip-ok",
    Issued: "chip-ok", Paid: "chip-ok", Collected: "chip-ok", Delivered: "chip-ok", Resolved: "chip-ok",
    Customer: "chip-ok", Converted: "chip-ok", "Converted to Opportunity": "chip-ok", "Converted to Order": "chip-ok",
    Lost: "chip-danger", Rejected: "chip-danger", Cancelled: "chip-danger", Overdue: "chip-danger", Behind: "chip-danger",
    "Not Interested": "chip-danger", Duplicate: "chip-dead", Closed: "chip-dead", Expired: "chip-dead",
    Negotiation: "chip-warm", "At Risk": "chip-warn", Pending: "chip-warn", Draft: "chip-dead",
    New: "chip-info", Assigned: "chip-info", Contacted: "chip-info", Sent: "chip-info", Viewed: "chip-info",
    Processing: "chip-info", Scheduled: "chip-info", Prospect: "chip-warn", Open: "chip-info",
    "Need Assessment": "chip-purple", "New Opportunity": "chip-info", Quotation: "chip-info",
    "Solution / Product Selection": "chip-purple", "Decision Pending": "chip-warn", "On Hold": "chip-warn",
    "Internal Approval": "chip-warn", "Approval Pending": "chip-warn", "Decision Pending": "chip-warn", Revised: "chip-info",
    Negotiation: "chip-info", "Under Negotiation": "chip-info", Quotation: "chip-info",
    "Partially Fulfilled": "chip-warn", "Partially Paid": "chip-warn", "Sent Back": "chip-warn",
    "In Transit": "chip-info", Signed: "chip-ok", High: "chip-danger", Medium: "chip-warn", Low: "chip-info",
    "Credit Note Issued": "chip-purple",
    "Under Review": "chip-warn",
    "Sent to Customer": "chip-info",
    "Customer Accepted": "chip-ok",
    "Customer Rejected": "chip-danger",
    "Replacement Dispatched": "chip-info",
    "Replacement Received": "chip-ok",
    "Credit Note Verified": "chip-ok",
    Scheduled: "chip-info",
    Connected: "chip-ok",
    Running: "chip-info",
    Failed: "chip-danger",
    Paused: "chip-warn",
    Disabled: "chip-dead",
    "Not Connected": "chip-warn",
    "Configuration Required": "chip-warn",
    "Yet to Contact": "chip-dead",
    Attempted: "chip-warn",
    Contacted: "chip-info",
    "Follow-up Due": "chip-warm",
    Unresponsive: "chip-danger",
    Qualification: "chip-info",
    Discovery: "chip-info",
    Demo: "chip-purple",
    Evaluation: "chip-purple",
    Decision: "chip-warn",
    "Sales Ready": "chip-ok",
    "In Progress": "chip-info",
    Evaluating: "chip-purple",
    "Sales Handoff": "chip-warn",
    "Handed to Sales": "chip-warn",
    "Pending Handoff": "chip-warn",
    "Handoff Pending": "chip-warn",
    "Quotation Sent": "chip-info",
    "Quote Sent": "chip-info"
  };
  if (map[s]) cls += " " + map[s];
  return '<span class="' + cls + '">' + SC.esc(s) + "</span>";
};

SC.toast = function (msg, err) {
  var wrap = document.getElementById("toasts");
  var el = document.createElement("div");
  el.className = "toast" + (err ? " err" : "");
  el.textContent = msg;
  wrap.appendChild(el);
  setTimeout(function () { el.remove(); }, 2800);
};

SC.modal = function (title, bodyHtml, footerHtml, wide) {
  var back = document.getElementById("modalBack");
  back.className = "modal-back open";
  back.innerHTML = '<div class="modal' + (wide ? " wide" : "") + '">' +
    '<div class="modal-h"><span>' + SC.esc(title) + '</span><button class="icon-btn" data-close-modal>' +
    '<i data-lucide="x"></i></button></div>' +
    '<div class="modal-b">' + bodyHtml + "</div>" +
    (footerHtml ? '<div class="modal-f">' + footerHtml + "</div>" : "") +
    "</div>";
  SC.icons();
};

SC.closeModal = function () {
  var back = document.getElementById("modalBack");
  back.className = "modal-back";
  back.innerHTML = "";
};

SC.drawer = function (title, html) {
  var back = document.getElementById("drawerBack");
  var dr = document.getElementById("drawer");
  back.classList.add("open");
  dr.classList.add("open");
  dr.innerHTML = '<div class="modal-h"><span>' + SC.esc(title) + '</span><button class="icon-btn" data-close-drawer>' +
    '<i data-lucide="x"></i></button></div><div class="modal-b">' + html + "</div>";
  SC.icons();
};

SC.closeDrawer = function () {
  document.getElementById("drawerBack").classList.remove("open");
  document.getElementById("drawer").classList.remove("open");
};

SC.icons = function () {
  if (window.lucide) lucide.createIcons({ attrs: { width: 16, height: 16, "stroke-width": 1.75 } });
};

SC.crumbs = function (parts) {
  return '<div class="crumbs">' + parts.map(function (p, i) {
    if (i === parts.length - 1) return "<span>" + SC.esc(p.label) + "</span>";
    return '<a href="' + p.href + '">' + SC.esc(p.label) + '</a><i data-lucide="chevron-right"></i>';
  }).join("") + "</div>";
};

SC.notifIconFor = function (n) {
  var t = String((n && (n.type || n.kind || n.level)) || "").toLowerCase();
  var title = String((n && (n.title || n.subject)) || "").toLowerCase();
  if (t === "danger" || /overdue|failed|reject/.test(title)) return { icon: "alert-triangle", cls: "is-danger" };
  if (t === "warn" || /approval|follow-up|risk|due/.test(title)) return { icon: "bell-ring", cls: "is-warn" };
  if (t === "ok" || /won|accepted|paid|success/.test(title)) return { icon: "check-circle-2", cls: "is-ok" };
  if (/quote|quotation/.test(title)) return { icon: "file-text", cls: "" };
  if (/inquiry|lead|assigned/.test(title)) return { icon: "inbox", cls: "" };
  if (/invoice|payment/.test(title)) return { icon: "receipt", cls: "" };
  return { icon: "bell", cls: "" };
};

SC.normalizeNotifications = function (items) {
  return (items || []).map(function (n, i) {
    var unread = true;
    if (n.unread === false || n.read === true || n.is_read === 1 || n.is_read === true) unread = false;
    else if (n.unread === true) unread = true;
    return {
      id: n.id || ("N-" + i),
      title: n.title || n.subject || "Notification",
      body: n.body || n.message || "",
      time: n.time || n.created_at || n.createdAt || "",
      type: n.type || n.kind || "info",
      unread: unread,
      href: n.href || n.link || ""
    };
  });
};

SC.updateBellBadge = function (items) {
  var badge = document.getElementById("bellBadge");
  if (!badge) return;
  var list = SC.normalizeNotifications(items || (window.SC_DATA && SC_DATA.notifications) || []);
  var count = list.filter(function (n) { return n.unread; }).length;
  badge.textContent = count > 9 ? "9+" : String(count);
  badge.classList.toggle("is-on", count > 0);
  badge.hidden = count === 0;
};

SC.renderNotifPanel = function (items) {
  var list = SC.normalizeNotifications(items);
  SC.updateBellBadge(list);
  if (!list.length) {
    return '<div class="notif-head"><strong>Notifications</strong></div>' +
      '<div class="notif-empty">You\'re all caught up. No new notifications.</div>';
  }
  var unread = list.filter(function (n) { return n.unread; }).length;
  var html = '<div class="notif-head"><strong>Notifications</strong><span class="page-sub">' +
    (unread ? unread + " unread" : "All read") + "</span></div><div class=\"notif-list\">";
  list.forEach(function (n) {
    var meta = SC.notifIconFor(n);
    html += '<div class="notif-item' + (n.unread ? " is-unread" : "") + '"' +
      (n.href ? ' data-go="' + SC.esc(n.href) + '"' : "") +
      ' data-notif-id="' + SC.esc(String(n.id)) + '">' +
      '<div class="notif-ico ' + meta.cls + '"><i data-lucide="' + meta.icon + '"></i></div>' +
      '<div class="notif-copy">' +
        '<p class="notif-title">' + SC.esc(n.title) + "</p>" +
        (n.body ? '<p class="notif-body">' + SC.esc(n.body) + "</p>" : "") +
        (n.time ? '<div class="notif-meta">' + SC.esc(n.time) + "</div>" : "") +
      "</div></div>";
  });
  html += '</div><div class="notif-foot">' +
    '<button type="button" class="btn btn-sm" data-action="notif-mark-all">Mark all read</button>' +
    '<a class="btn btn-sm" href="#sales/settings?tab=notify">Preferences</a>' +
    "</div>";
  return html;
};

SC.openNotifications = function () {
  var m = document.getElementById("notifMenu");
  if (!m) return;
  var show = function (items) {
    m.innerHTML = SC.renderNotifPanel(items);
    SC.icons();
    SC.toggleMenu("notifMenu");
  };
  if (window.SC.api) {
    SC.api("notifications").then(function (data) {
      var items = (data && data.items) ? data.items : (Array.isArray(data) ? data : []);
      if (!items.length && window.SC_DATA && SC_DATA.notifications) items = SC_DATA.notifications;
      show(items);
    }).catch(function () {
      show((window.SC_DATA && SC_DATA.notifications) || []);
    });
    return;
  }
  show((window.SC_DATA && SC_DATA.notifications) || []);
};

SC.pageHead = function (title, sub, actions) {
  return '<div class="page-head"><div><h1>' + SC.esc(title) + "</h1>" +
    (sub ? '<div class="page-sub">' + sub + "</div>" : "") + "</div>" +
    '<div style="display:flex;gap:8px;flex-wrap:wrap">' + (actions || "") + "</div></div>";
};

SC.kpi = function (label, value, href, delta) {
  return '<a class="card kpi clickable card-lift" href="' + (href || "#") + '"><div class="label">' + SC.esc(label) +
    '</div><div class="value">' + value + "</div>" +
    (delta ? '<div class="delta">' + delta + "</div>" : "") + "</a>";
};

SC.table = function (cols, rows, opts) {
  opts = opts || {};
  var html = '<div class="card"><div class="table-wrap"><table class="data"><thead><tr>';
  if (opts.check) html += '<th><input type="checkbox" data-check-all></th>';
  cols.forEach(function (c, i) {
    var label = c;
    var width = opts.widths && opts.widths[i];
    if (c && typeof c === "object") {
      label = c.label;
      width = c.width || width;
    }
    var style = width ? ' style="width:' + Number(width) + 'px"' : "";
    html += "<th" + style + ">" + SC.esc(String(label == null ? "" : label)) + "</th>";
  });
  html += "</tr></thead><tbody>";
  if (!rows.length) {
    html += '<tr><td colspan="' + (cols.length + (opts.check ? 1 : 0)) + '"><div class="empty">No records match the current filters.</div></td></tr>';
  }
  rows.forEach(function (r) {
    html += '<tr' + (r.cls ? ' class="' + r.cls + '"' : "") + (r.id ? ' data-row-id="' + SC.esc(String(r.id)) + '"' : "") + (r.owner ? ' data-owner="' + SC.esc(String(r.owner)) + '"' : "") + (r.created ? ' data-created="' + SC.esc(String(r.created)) + '"' : "") + ">";
    if (opts.check) html += '<td><input type="checkbox" class="row-check"' + (r.id ? ' data-id="' + SC.esc(String(r.id)) + '"' : "") + "></td>";
    r.cells.forEach(function (cell) { html += "<td>" + cell + "</td>"; });
    html += "</tr>";
  });
  return html + "</tbody></table></div></div>";
};

SC.scopeCollect = function (field) {
  var names = {};
  function add(value) {
    value = String(value || "").trim();
    if (!value || /^(unassigned|unmapped owner|employee|all teams|all territories|all sources|all salespeople)$/i.test(value) || /^user\s*#/i.test(value) || /^\d+$/.test(value)) return;
    names[value] = true;
  }
  ["crmLeads", "crmOpportunities", "crmAccounts", "crmContacts", "inquiries", "opportunities", "customers"].forEach(function (key) {
    (window.SC_DATA && SC_DATA[key] || []).forEach(function (row) { add(row[field]); });
  });
  if (field === "team" || field === "territory") {
    (window.SC_DATA && SC_DATA.owners || []).forEach(function (row) { add(row[field]); });
  }
  if (field === "owner") {
    (window.SC_DATA && SC_DATA.owners || []).forEach(function (row) { add(row.name); });
  }
  return Object.keys(names).sort();
};

SC.recordWhen = function (row) {
  var raw = row && (row.created || row.created_at || row.created_time || row.date || row.due_at || row.when || "");
  if (!raw) return null;
  var d = new Date(String(raw).replace(" ", "T"));
  return isNaN(d.getTime()) ? null : d;
};

SC.periodStart = function (period) {
  var now = new Date();
  if (!period || period === "All Time" || period === "Custom Range") return null;
  if (period === "Today") return new Date(now.getFullYear(), now.getMonth(), now.getDate());
  if (period === "This Week") {
    var start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    var day = start.getDay();
    start.setDate(start.getDate() - (day === 0 ? 6 : day - 1));
    return start;
  }
  if (period === "This Month") return new Date(now.getFullYear(), now.getMonth(), 1);
  if (period === "This Quarter") return new Date(now.getFullYear(), Math.floor(now.getMonth() / 3) * 3, 1);
  if (period === "This Year") return new Date(now.getFullYear(), 0, 1);
  return null;
};

SC.scopeMatch = function (row) {
  if (!row) return false;
  var st = SC.state || {};
  var owner = String(row.owner || row.owner_name || row.follower || "").trim();
  if (st.owner && st.owner !== "All Salespeople" && owner !== st.owner) {
    var wantedId = 0;
    ["crmLeads", "crmOpportunities", "crmAccounts", "inquiries", "opportunities"].forEach(function (key) {
      if (wantedId) return;
      var hit = (window.SC_DATA && SC_DATA[key] || []).find(function (item) {
        return String(item.owner || item.owner_name || "") === st.owner && Number(item.owner_user_id || 0) > 0;
      });
      if (hit) wantedId = Number(hit.owner_user_id);
    });
    var rowId = Number(row.owner_user_id || row.follower_user_id || 0);
    if (!wantedId || rowId !== wantedId) return false;
  }
  var team = String(row.team || "").trim();
  if (!team && st.team && st.team !== "All Teams") {
    var person = (window.SC_DATA && SC_DATA.owners || []).find(function (o) { return o.name === owner; });
    team = person ? String(person.team || "").trim() : "";
  }
  if (st.team && st.team !== "All Teams" && team !== st.team) return false;
  if (st.territory && st.territory !== "All Territories" && String(row.territory || "").trim() !== st.territory) return false;
  if (st.source && st.source !== "All Sources" && String(row.source || "").trim() !== st.source) return false;
  if (st.salesType && st.salesType !== "All Sales") {
    var type = String(row.type || row.salesType || row.sales_type || "").trim();
    if (type !== st.salesType) return false;
  }
  var start = (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser()) ? null : SC.periodStart(st.period);
  if (start) {
    var when = SC.recordWhen(row);
    if (when && when < start) return false;
  }
  return true;
};

SC.applyScope = function (list) {
  return (list || []).filter(function (row) { return SC.scopeMatch(row); });
};

SC.saveScope = function () {
  try {
    localStorage.setItem("sc_scope", JSON.stringify({
      period: SC.state.period,
      team: SC.state.team,
      owner: SC.state.owner,
      territory: SC.state.territory,
      source: SC.state.source,
      salesType: SC.state.salesType
    }));
  } catch (e) {}
};

SC.filtersBar = function (extra) {
  var d = SC.state;
  function pick(key, options) {
    if (options.indexOf(d[key]) < 0) {
      var loaded = (window.SC_DATA && ((SC_DATA.crmLeads && SC_DATA.crmLeads.length) || (SC_DATA.opportunities && SC_DATA.opportunities.length)));
      if (key !== "period" && !loaded) return;
      d[key] = options[0];
      if (typeof SC.saveScope === "function") SC.saveScope();
    }
  }
  var periods = ["All Time", "Today", "This Week", "This Month", "This Quarter", "This Year"];
  var teams = ["All Teams"].concat(SC.scopeCollect("team"));
  var people = ["All Salespeople"].concat(SC.scopeCollect("owner"));
  var territories = ["All Territories"].concat(SC.scopeCollect("territory"));
  pick("period", periods);
  pick("team", teams);
  pick("owner", people);
  pick("territory", territories);
  function sel(attr, current, options) {
    return '<select class="select" ' + attr + ">" + options.map(function (t) {
      return '<option' + (current === t ? " selected" : "") + ">" + SC.esc(t) + "</option>";
    }).join("") + "</select>";
  }
  return '<div class="toolbar">' +
    sel("data-period", d.period, periods) +
    sel("data-team", d.team, teams) +
    sel("data-owner", d.owner, people) +
    sel("data-territory", d.territory, territories) +
    (extra || "") +
    "</div>";
};

SC.pager = function (n, total) {
  return '<div class="toolbar"><span class="page-sub">' + n + " of " + (total || n) + " records</span></div>";
};

SC.noAccess = function () {
  return SC.empty("No permission", "This role cannot view this area. Switch role from the header to continue the demo.");
};

SC.field = function (label, name, val, req) {
  return '<div class="field"><label class="' + (req ? "req" : "") + '">' + label + '</label>' +
    '<input class="input" id="' + name + '" name="' + name + '" value="' + SC.esc(val || "") + '"' +
    (name === "emailTo" ? ' type="email" autocomplete="email"' : '') + '></div>';
};

SC.selectF = function (label, name, opts, val) {
  return '<div class="field"><label>' + label + '</label><select class="select" id="' + name + '" name="' + name + '" style="width:100%">' +
    opts.map(function (o) { return '<option' + (o == val ? " selected" : "") + ">" + SC.esc(o) + "</option>"; }).join("") +
    "</select></div>";
};

SC.allowedSalesTypes = function () {
  var role = SC.roleKey();
  var all = SC_DATA.salesTypes;
  if (role === "Field Sales Executive") return ["All Sales", "Field Sales"];
  if (role === "Finance Viewer" || role === "Support Executive") return ["All Sales"];
  return all;
};

SC.salesTypeSelect = function () {
  var types = SC.allowedSalesTypes();
  if (types.indexOf(SC.state.salesType) < 0) SC.state.salesType = types[0];
  return '<select class="select" data-sales-type>' + types.map(function (t) {
    return '<option' + (SC.state.salesType === t ? " selected" : "") + ">" + t + "</option>";
  }).join("") + "</select>";
};

SC.inputVal = function (name) {
  var el = document.getElementById(name) || document.querySelector(".page [name='" + name + "']") || document.querySelector("[name='" + name + "']");
  return el ? String(el.value || "").trim() : "";
};

SC.matchType = function (itemType) {
  if (SC.state.salesType === "All Sales") return true;
  return itemType === SC.state.salesType;
};

SC.erpMode = function () {
  return !!(window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user);
};

SC.demoMode = function () {
  if (window.SC_MOCK_JOURNEY) return true;
  var boot = window.SALES_BOOTSTRAP || {};
  return !!(boot.demo_mode || (boot.context && boot.context.demo_mode));
};

SC.moduleEnabled = function (name) {
  var boot = window.SALES_BOOTSTRAP || {};
  var m = boot.modules || (boot.context && boot.context.modules) || {};
  if (name === "home") return !!m.home;
  if (name === "crm") return !!m.crm;
  if (name === "sales") return !!m.sales;
  if (name === "settings") return true;
  return false;
};

SC.permissions = function () {
  if (window.SALES_BOOTSTRAP && Array.isArray(SALES_BOOTSTRAP.permissions)) return SALES_BOOTSTRAP.permissions;
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.context && Array.isArray(SALES_BOOTSTRAP.context.permissions)) {
    return SALES_BOOTSTRAP.context.permissions;
  }
  return SC.state.permissions || [];
};

SC.hasPerm = function (code) {
  var perms = SC.permissions().map(function (p) { return String(p).toLowerCase(); });
  // Only allow-all when explicit demo mode (never silent production allow)
  if (!perms.length) return !!SC.demoMode();
  code = String(code || "").toLowerCase();
  if (perms.indexOf("sales.*") >= 0 || perms.indexOf("*") >= 0) return true;
  if (perms.indexOf("crm.*") >= 0 && (code.indexOf("crm.") === 0 || code.indexOf("leads.") === 0)) return true;
  if (perms.indexOf(code) >= 0) return true;
  var parts = code.split(".");
  if (parts.length === 2 && perms.indexOf(parts[0] + ".*") >= 0) return true;
  // Seeded roles use lead.view / deal.view / quote.view / order.view / invoice.view / followup.manage.
  var granted = {
    "leads.view": ["lead.view", "crm.leads"],
    "leads.create": ["lead.create"],
    "leads.edit": ["lead.edit"],
    "crm.leads": ["lead.view", "leads.view"],
    "opportunities.view": ["deal.view"],
    "opportunities.create": ["deal.create"],
    "opportunities.edit": ["deal.edit"],
    "quotations.view": ["quote.view"],
    "quotations.create": ["quote.create"],
    "orders.view": ["order.view"],
    "invoices.view": ["invoice.view"],
    "activities.view": ["followup.manage"],
    "activities.create": ["followup.manage"]
  };
  var aliases = granted[code] || [];
  for (var i = 0; i < aliases.length; i++) {
    if (perms.indexOf(aliases[i]) >= 0) return true;
  }
  // Handoff aliases (avoid recursion)
  if (code === "leads.send_to_sales") {
    return perms.indexOf("leads.edit") >= 0 || perms.indexOf("lead.edit") >= 0
      || perms.indexOf("crm.handoff") >= 0 || perms.indexOf("leads.send_to_sales") >= 0;
  }
  return false;
};

SC.roleKey = function () {
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.role_key) return String(SALES_BOOTSTRAP.role_key);
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.role_key) {
    return String(SALES_BOOTSTRAP.user.role_key);
  }
  return SC.state.role || "Owner / Admin";
};

SC.roleLabel = function () {
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.role_name) return String(SALES_BOOTSTRAP.role_name);
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.role) {
    return String(SALES_BOOTSTRAP.user.role);
  }
  return SC.state.role || "Owner / Admin";
};

SC.roleBlob = function () {
  return (SC.roleKey() + " " + SC.roleLabel()).toLowerCase();
};

SC.isAdmin = function () {
  if (SC.hasPerm("sales.*") || SC.hasPerm("settings.manage")) return true;
  return /owner|admin|head|director/.test(SC.roleBlob());
};
SC.isFinance = function () {
  return /finance/.test(SC.roleBlob());
};
SC.isSupport = function () { return /support/.test(SC.roleBlob()); };
SC.isField = function () { return /field/.test(SC.roleBlob()); };
SC.isSalesExecutive = function () {
  var blob = SC.roleBlob();
  return /(?:^|[^a-z])(?:sales|crm)[_\s-]*executive(?:[^a-z]|$)/.test(blob)
    || /sales_executive|crm_executive/.test(blob);
};
SC.isExec = function () { return /executive|rep|representative/.test(SC.roleBlob()) || SC.isField(); };
SC.isLead = function () { return /lead|team lead/.test(SC.roleBlob()); };
SC.isManager = function () {
  return /manager|head/.test(SC.roleBlob()) || SC.hasPerm("quotations.approve");
};
SC.canManageFieldWork = function () {
  return !!(SC.isManager && SC.isManager()) || SC.hasPerm("leads.assign") || SC.hasPerm("crm.*");
};
SC.canUseOwnFieldWork = function () {
  if (SC.canManageFieldWork()) return true;
  if (SC.isField && SC.isField()) return true;
  return !!(SC.isSalesExecutive && SC.isSalesExecutive());
};

SC.matchOwner = function (owner) {
  if (SC.state.owner && SC.state.owner !== "All Salespeople") return String(owner || "") === SC.state.owner;
  if (SC.isAdmin() || SC.hasPerm("sales.*")) return true;
  var scope = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.access_scope) || "own";
  if (scope === "organisation" || scope === "company" || scope === "all" || scope === "admin") return true;
  if (scope === "team" && (SC.isManager() || SC.isLead())) return true;
  if (owner && /^\d+$/.test(String(owner))) {
    var uid = window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id;
    return !uid || String(owner) === String(uid);
  }
  // Demo-name matching only when not in ERP mode
  if (!SC.erpMode()) {
    var role = SC.roleKey();
    if (role === "Sales Executive") return owner === "Rohan Iyer" || owner === "Meera Kapoor";
    if (role === "Field Sales Executive") return owner === "Vikram Shah";
    if (role === "Team Lead") return owner === "Priya Nair" || owner === "Meera Kapoor";
    if (role === "Sales Manager") return owner === "Anjali Mehta" || owner === "Rohan Iyer" || owner === "Vikram Shah";
  }
  if (SC.state.owner !== "All Salespeople") return owner === SC.state.owner;
  return true;
};

SC.canSee = function (href) {
  href = String(href || "");
  if (/#home/.test(href) && !SC.moduleEnabled("home")) return false;
  if (/#crm\//.test(href) && !SC.moduleEnabled("crm")) return false;
  if (/#sales\//.test(href) && !SC.moduleEnabled("sales") && !/#sales\/settings/.test(href)) return false;

  if (SC.isAdmin()) return true;
  // Permission-aware nav when ERP permissions are present
  if (SC.erpMode() && SC.permissions().length) {
    if (/#home/.test(href)) return SC.moduleEnabled("home") && (SC.hasPerm("dashboard.view") || SC.hasPerm("crm.view") || SC.hasPerm("sales.*"));
    if (/#crm\/dashboard/.test(href)) return SC.hasPerm("crm.view") || SC.hasPerm("dashboard.view") || SC.hasPerm("leads.view");
    if (/#crm\/field-ops\/live\?session=[1-9][0-9]*$/.test(href)) return SC.canUseOwnFieldWork();
    if (/#crm\/field-ops\/(overview|work|live|claims|settings|reviews|records)$/.test(href) || /#crm\/field-tracking\/(overview|live)$/.test(href) || /#crm\/field-tracking$/.test(href)) {
      return SC.canManageFieldWork();
    }
    if (/#crm\/field-ops\/(my|my-claims)(?:\/|$)/.test(href) || /#crm\/field-tracking\/my(?:\/|$)/.test(href) || /#crm\/field-(?:ops|tracking)\/job\/[1-9][0-9]*$/.test(href)) {
      return SC.canUseOwnFieldWork();
    }
    if (/#crm\/field-ops/.test(href) || /#crm\/field-tracking/.test(href)) return SC.canManageFieldWork() || !!(SC.isField && SC.isField());
    if (/#crm\/field-reports/.test(href)) return !!(SC.isField && SC.isField()) || SC.hasPerm("reports.view") || SC.isManager();
    if (/#crm\/leads/.test(href)) return SC.hasPerm("crm.leads") || SC.hasPerm("leads.view");
    if (/#crm\/opportunities|#crm\/handoffs/.test(href)) return SC.hasPerm("crm.view") || SC.hasPerm("leads.view") || SC.hasPerm("opportunities.view");
    if (/#crm\/contacts/.test(href)) return SC.hasPerm("crm.contacts") || SC.hasPerm("leads.view") || SC.hasPerm("customers.view");
    if (/#crm\/accounts/.test(href)) return SC.hasPerm("crm.accounts") || SC.hasPerm("accounts.view") || SC.hasPerm("customers.view");
    if (/#crm\/users/.test(href)) return SC.hasPerm("crm.users") || SC.hasPerm("leads.assign") || SC.hasPerm("settings.manage") || SC.hasPerm("crm.*") || SC.hasPerm("sales.*");
    if (/#crm\/employees/.test(href)) return SC.hasPerm("employees.view") || SC.hasPerm("settings.manage") || SC.hasPerm("sales.*") || SC.hasPerm("crm.*");
    if (/#crm\/activities/.test(href)) return SC.hasPerm("activities.view") || SC.hasPerm("leads.view");
    if (/#crm\/(communications|campaigns|reports|integrations|sources|customer-360|settings)/.test(href)) {
      if (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser()) return false;
      return SC.hasPerm("crm.view") || SC.hasPerm("leads.view") || SC.hasPerm("settings.manage");
    }
    if (/#sales\/dashboard/.test(href)) return SC.hasPerm("dashboard.view") || SC.hasPerm("sales.*");
    if (/#sales\/inquiries|#sales\/leads/.test(href)) return SC.hasPerm("leads.view");
    if (/#sales\/opportunities|#sales\/pipeline/.test(href)) return SC.hasPerm("opportunities.view");
    if (/#sales\/quotations|#sales\/email|#sales\/proformas/.test(href)) return SC.hasPerm("quotations.view");
    if (/#sales\/customers/.test(href)) return SC.hasPerm("customers.view") || SC.hasPerm("accounts.view");
    if (/#sales\/orders/.test(href)) return SC.hasPerm("orders.view");
    if (/#sales\/invoices|#sales\/payments/.test(href)) return SC.hasPerm("invoices.view") || SC.hasPerm("collections.view");
    if (/#sales\/approvals/.test(href)) return SC.hasPerm("quotations.approve");
    if (/#sales\/reports/.test(href)) return SC.hasPerm("reports.view");
    if (/#sales\/operations-settings/.test(href)) return SC.hasPerm("settings.manage");
    if (/#sales\/settings$/.test(href)) return SC.hasPerm("settings.manage");
    if (/#sales\/employees/.test(href)) return SC.hasPerm("employees.view") || SC.hasPerm("settings.manage") || SC.hasPerm("sales.*");
    if (/#sales\/tasks/.test(href)) return SC.hasPerm("activities.view") || SC.hasPerm("opportunities.view");
    if (/#sales\/workbench/.test(href)) return SC.hasPerm("leads.assign") || SC.hasPerm("reports.view") || ["team", "territory", "organisation", "all", "company"].indexOf((window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.access_scope) || "") >= 0;
    if (/#sales\/purchase-orders/.test(href)) return SC.hasPerm("orders.view");
    if (/#sales\/contracts/.test(href)) return SC.hasPerm("customers.view") || SC.hasPerm("orders.view");
    if (/#sales\/commercial-reports/.test(href)) return SC.hasPerm("reports.view");
    if (/#settings\/appearance|#settings\/profile|#settings\/company|#settings/.test(href)) return true;
    if (/#sales\/targets|#sales\/forecasts|#sales\/performance/.test(href)) return SC.hasPerm("targets.view") || SC.hasPerm("dashboard.view");
    if (/#sales\/products|#sales\/price-books/.test(href)) return SC.hasPerm("products.view") || SC.hasPerm("quotations.view");
    if (/#sales\/activities/.test(href)) return SC.hasPerm("activities.view") || SC.hasPerm("opportunities.view");
    if (/#sales\/returns|#sales\/deliveries|#sales\/support/.test(href)) return SC.hasPerm("orders.view") || SC.hasPerm("returns.view");
    if (/#sales\/field-tracking/.test(href)) return SC.hasPerm("activities.view") || SC.hasPerm("leads.view") || SC.hasPerm("dashboard.view") || SC.hasPerm("sales.*");
  }
  // Demo mode: show nav for enabled modules only
  if (SC.demoMode()) return true;
  // ERP with empty permissions: deny (honest empty access)
  if (SC.erpMode()) return /#settings\//.test(href);
  return true;
};

SC.filterRec = function (list, pick) {
  return list.filter(function (x) {
    if (pick.type && !SC.matchType(x.type || x.salesType)) return false;
    if (pick.owner && !SC.matchOwner(x.owner)) return false;
    if (typeof SC.scopeMatch === "function" && !SC.scopeMatch(x)) return false;
    if (SC.state.product && SC.state.product !== "All Products" && x.product && x.product !== SC.state.product) return false;
    if (SC.state.customer && SC.state.customer !== "All Customers" && (x.company || x.customer) !== SC.state.customer) return false;
    if (SC.state.q) {
      var q = SC.state.q.toLowerCase();
      var blob = pick.search ? pick.search(x) : JSON.stringify(x);
      if (blob.toLowerCase().indexOf(q) < 0) return false;
    }
    return true;
  });
};

SC.filteredInquiries = function () {
  return SC.filterRec(SC_DATA.inquiries || [], { type: true, owner: true, search: function (i) { return i.id + i.company + i.contact + i.product; } });
};

SC.filteredOpps = function () {
  return SC.filterRec(SC_DATA.opportunities || [], { type: true, owner: true, search: function (o) { return o.name + o.company + o.id + o.product; } });
};

SC.barChart = function (items, key, labelKey) {
  items = Array.isArray(items) ? items : [];
  if (!items.length) {
    return '<div class="empty-inline">No data yet</div>';
  }
  var max = Math.max.apply(null, items.map(function (i) { return Number(i[key]) || 0; })) || 1;
  return '<div class="bar-chart">' + items.map(function (i) {
    var h = Math.max(6, ((Number(i[key]) || 0) / max) * 100);
    return '<div class="bar"><div class="col" style="height:' + h + '%"></div><small>' + SC.esc(i[labelKey]) + "</small></div>";
  }).join("") + "</div>";
};

SC.funnelChart = function (items) {
  var max = items[0] ? items[0].value : 1;
  var n = items.length || 1;
  return '<div class="funnel">' + items.map(function (i, idx) {
    var w = Math.max(12, (i.value / max) * 100);
    var fade = 1 - (idx / Math.max(1, n - 1)) * 0.45;
    return '<div class="funnel-row"><div>' + SC.esc(i.stage) + '</div><div class="funnel-bar"><span style="width:' + w + '%;opacity:' + fade.toFixed(2) + '"></span></div><div>' + i.value + "</div></div>";
  }).join("") + "</div>";
};

SC.empty = function (title, sub) {
  return '<div class="card"><div class="empty"><strong>' + SC.esc(title) + "</strong><div>" + SC.esc(sub || "") + "</div></div></div>";
};

SC.inqById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.inquiries || []).find(function (x) {
    return String(x.id) === id || String(x.numeric_id) === id;
  });
};
SC.oppById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.opportunities || []).find(function (o) {
    return String(o.id) === id || String(o.numeric_id) === id;
  });
};
SC.quoteById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.quotes || []).find(function (q) {
    return String(q.id) === id || String(q.numeric_id) === id;
  });
};
SC.orderById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.orders || []).find(function (o) {
    return String(o.id) === id || String(o.numeric_id) === id;
  });
};
SC.prodById = function (id) {
  id = String(id == null ? "" : id);
  try { id = decodeURIComponent(id); } catch (e) {}
  return (SC_DATA.products || []).find(function (p) {
    return String(p.id) === id || String(p.code) === id || String(p.numeric_id) === id;
  });
};
SC.custById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.customers || []).find(function (c) {
    return String(c.id) === id || String(c.numeric_id) === id;
  });
};
SC.invById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.invoices || []).find(function (x) {
    return String(x.id) === id || String(x.numeric_id) === id;
  });
};
SC.payById = function (id) { return SC_DATA.payments.find(function (x) { return x.id === id; }); };
SC.delById = function (id) { return SC_DATA.deliveries.find(function (x) { return x.id === id; }); };
SC.retById = function (id) {
  id = String(id == null ? "" : id);
  return (SC_DATA.returns || []).find(function (x) {
    return String(x.id) === id || String(x.numeric_id) === id;
  });
};
SC.tixById = function (id) { return SC_DATA.tickets.find(function (x) { return x.id === id; }); };

SC.quoteIdForAction = function (id) {
  if (id) {
    var byId = typeof SC.quoteById === "function" ? SC.quoteById(id) : null;
    return byId ? byId.id : String(id);
  }
  var rec = typeof SC.currentRecord === "function" ? SC.currentRecord() : null;
  if (rec && rec.kind === "quote") return rec.id;
  if (rec && rec.kind === "deal") {
    var match = (window.SC_DATA && SC_DATA.quotes || []).find(function (x) {
      return String(x.oppId) === String(rec.id);
    });
    return match ? match.id : "";
  }
  return "";
};

SC.currentRecord = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { segs: [] };
  var p = h.segs[1], id = h.segs[2];
  if (!id || id === "new") return null;
  if (p === "opportunities") {
    var o = SC.oppById(id);
    return o ? { kind: "deal", id: o.id, numeric_id: o.numeric_id, rec: o, email: o.email || "", name: o.company || o.name } : { kind: "deal", id: id };
  }
  if (p === "inquiries") {
    var i = SC.inqById(id);
    return i ? { kind: "lead", id: i.id, numeric_id: i.numeric_id, rec: i, email: i.email || "", name: i.company } : { kind: "lead", id: id };
  }
  if (p === "customers") {
    var c = SC.custById(id);
    return c ? { kind: "account", id: c.id, numeric_id: c.numeric_id, rec: c, email: c.email || "", name: c.name } : { kind: "account", id: id };
  }
  if (p === "quotations") {
    var q = SC.quoteById(id);
    return q ? { kind: "quote", id: q.id, numeric_id: q.numeric_id, rec: q, email: q.email || "", name: q.customer } : { kind: "quote", id: id };
  }
  return null;
};

SC.activitiesFor = function (relatedId) {
  relatedId = String(relatedId || "");
  return (SC_DATA.activities || []).filter(function (a) {
    return String(a.related || "") === relatedId || String(a.related_entity_id || "") === relatedId;
  });
};

SC.notesFor = function (relatedId) {
  relatedId = String(relatedId || "");
  return (SC_DATA.notes || []).filter(function (n) {
    return String(n.related || "") === relatedId || String(n.entity_id || "") === relatedId;
  });
};

SC.renderRelatedActivities = function (relatedId) {
  var acts = SC.activitiesFor(relatedId);
  if (!acts.length) return '<p class="page-sub">No calls, emails or meetings logged on this record yet.</p>';
  return SC.table(["Activity", "Type", "Due", "Status", "Notes"], acts.map(function (a) {
    return { cells: [SC.esc(a.name || a.subject || a.id), SC.esc(a.type || ""), SC.esc(a.due || a.when || ""), SC.statusChip(a.status), SC.esc(a.notes || a.outcome || "—")] };
  }));
};

SC.renderRelatedNotes = function (relatedId) {
  var notes = SC.notesFor(relatedId);
  if (!notes.length) return '<p class="page-sub">No notes yet. Logged calls and emails also appear here.</p>';
  return notes.map(function (n) {
    return '<div class="card" style="margin-bottom:8px"><div class="card-b"><strong>' + SC.esc(n.title || n.note_type || "Note") +
      '</strong><div class="page-sub">' + SC.esc(n.at || "") + "</div><div>" + SC.esc(n.body || n.notes || "") + "</div></div></div>";
  }).join("");
};

SC.openActivityModal = function (type, relatedId, relatedType) {
  var rec = SC.currentRecord() || {};
  relatedId = relatedId || rec.id || "";
  var name = rec.name || rec.company || relatedId || "";
  var email = rec.email || "";
  relatedType = relatedType || "";
  if (!relatedType && relatedId) {
    if (SC.crmLeadById && SC.crmLeadById(relatedId)) relatedType = "lead";
    else if ((SC_DATA.crmAccounts || []).some(function (a) { return String(a.id) === String(relatedId) || String(a.numeric_id) === String(relatedId); })) relatedType = "account";
    else if (SC.crmOppById && SC.crmOppById(relatedId)) relatedType = "crm_opportunity";
  }
  var relatedField = '<input type="hidden" name="actType" id="actType" value="' + SC.esc(type) + '">' +
    '<input type="hidden" name="actRelatedType" id="actRelatedType" value="' + SC.esc(relatedType) + '">';
  if (relatedId) {
    relatedField += '<input type="hidden" name="actRelated" id="actRelated" value="' + SC.esc(relatedId) + '">';
  } else {
    relatedField += '<div class="field"><label class="req">Opportunity / inquiry</label><select class="select" name="actRelated" id="actRelated" style="width:100%"><option value="">Select</option>' +
      (SC_DATA.opportunities || []).map(function (o) {
        return '<option value="' + SC.esc(o.id) + '">' + SC.esc(o.id + " · " + (o.company || o.name)) + "</option>";
      }).join("") +
      (SC_DATA.inquiries || []).map(function (i) {
        return '<option value="' + SC.esc(i.id) + '">' + SC.esc(i.id + " · " + (i.company || "")) + "</option>";
      }).join("") +
      (SC_DATA.crmLeads || []).map(function (l) {
        return '<option value="' + SC.esc(String(l.id)) + '">' + SC.esc((l.id || "") + " · " + (l.company || l.contact || "")) + "</option>";
      }).join("") +
      (SC_DATA.crmAccounts || []).map(function (a) {
        return '<option value="' + SC.esc(String(a.id || a.numeric_id)) + '">' + SC.esc((a.name || "") + " · company") + "</option>";
      }).join("") + "</select></div>";
  }
  var title = "Log activity";
  var body = relatedField;
  if (type === "call") {
    title = "Log call";
    body += SC.selectF("Outcome", "actOutcome", ["Connected", "No answer", "Busy", "Voicemail", "Not interested", "Callback"], "Connected") +
      SC.field("Duration (minutes)", "actDuration", "10") +
      '<div class="field full" style="margin-top:8px"><label>Discussion notes</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  } else if (type === "email") {
    title = "Log email";
    body += SC.field("To", "actTo", email) +
      SC.field("Subject", "actSubject", name ? ("Follow-up — " + name) : "") +
      '<div class="field full" style="margin-top:8px"><label>Message</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  } else if (type === "meeting") {
    title = "Schedule meeting";
    body += SC.field("Title", "actSubject", name ? ("Meeting — " + name) : "Discovery meeting") +
      '<div class="field"><label>When</label><input class="input" type="datetime-local" name="actWhen" id="actWhen"></div>' +
      '<div class="field full" style="margin-top:8px"><label>Agenda / notes</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  } else if (type === "follow_up") {
    title = "Schedule follow-up";
    body += SC.selectF("Follow-up Type", "actFollowType", ["Call", "Email", "Meeting", "Demo", "Task", "Site Visit", "Other"], "Call") +
      SC.field("Subject", "actSubject", name ? ("Follow-up — " + name) : "", true) +
      '<div class="field"><label class="req">Follow-up date & time</label><input class="input" type="datetime-local" name="actWhen" id="actWhen"></div>' +
      SC.selectF("Priority", "actPriority", ["High", "Medium", "Low"], "Medium") +
      SC.selectF("Status", "actStatus", ["Scheduled"], "Scheduled") +
      SC.field("Customer response", "actResponse", "") +
      SC.field("Objection", "actObjection", "") +
      SC.field("Next action", "actNextAction", "") +
      SC.field("Expected purchase date", "actPurchase", "") +
      '<div class="field full" style="margin-top:8px"><label>Notes</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  } else if (type === "task") {
    title = "Add task";
    body += SC.field("Task title", "actSubject", "", true) +
      '<div class="field"><label>Due</label><input class="input" type="datetime-local" name="actWhen" id="actWhen"></div>' +
      '<div class="field full" style="margin-top:8px"><label>Notes</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  } else {
    title = "Add note";
    body += '<div class="field full"><label class="req">Note</label><textarea class="textarea" name="actNotes" id="actNotes"></textarea></div>';
  }
  SC.modal(title, body,
    '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="save-activity" data-id="' + SC.esc(relatedId) + '">Save</button>');
};

SC.customerForCompany = function (name) {
  return (SC_DATA.customers || []).find(function (c) { return c.name === name; });
};

SC.partyLink = function (o) {
  if (o.customerId) {
    return '<a href="#sales/customers/' + o.customerId + '">' + o.customerId + " · " + SC.esc(o.customer || o.company) + "</a>";
  }
  return "<span>" + SC.esc(o.customer || o.company) + '</span> <span class="chip">Prospect</span>';
};

SC.isClosedWon = function (o) { return o && (o.stage === "Won" || o.stage === "Closed Won"); };
SC.isClosedLost = function (o) { return o && (o.stage === "Lost" || o.stage === "Closed Lost"); };
SC.isOpenStage = function (o) { return o && !SC.isClosedWon(o) && !SC.isClosedLost(o); };

SC.ensureCustomerFromWin = function (opp) {
  var existing = opp.customerId ? SC.custById(opp.customerId) : SC.customerForCompany(opp.customer || opp.company);
  if (existing) {
    opp.customerId = existing.id;
    opp.prospect = false;
    return existing;
  }
  var id = "CUS-2026-" + (5200 + SC_DATA.customers.length);
  var cust = {
    id: id, name: opp.customer || opp.company, type: "Enterprise", industry: "—",
    territory: opp.territory || "—", owner: opp.owner, team: opp.team || "Team A",
    since: "19 Aug 2026", revenue: opp.offer || opp.amount, contact: opp.contact,
    phone: opp.phone, email: opp.email, city: "—", gst: "—", terms: "Net 30",
    credit: 500000, priceBook: "Standard Price", billing: "—", shipping: "—"
  };
  SC_DATA.customers.push(cust);
  opp.customerId = id;
  opp.prospect = false;
  return cust;
};

SC.pipelineStages = function () {
  if (SC.state && Array.isArray(SC.state.dealPipelineStages) && SC.state.dealPipelineStages.length) {
    return SC.state.dealPipelineStages.slice();
  }
  var t = SC.state.salesType;
  return SC_DATA.pipelines[t] || SC_DATA.pipelines["All Sales"];
};

SC.workflowNextCard = function (info) {
  if (!info) return "";
  var btn = "";
  if (info.href) {
    btn = '<a class="btn btn-primary btn-sm" href="' + info.href + '">' + SC.esc(info.actionLabel || "Continue") + "</a>";
  } else if (info.action) {
    btn = '<button class="btn btn-primary btn-sm" data-action="' + SC.esc(info.action) + '"' +
      (info.id ? ' data-id="' + SC.esc(String(info.id)) + '"' : "") + ">" + SC.esc(info.actionLabel || "Continue") + "</button>";
  }
  return '<div class="card" style="margin:12px 0"><div class="card-h">Next Step</div><div class="card-b">' +
    '<div class="kv"><dt>Current</dt><dd>' + SC.statusChip(info.status || "—") + "</dd>" +
    "<dt>Next</dt><dd>" + SC.esc(info.next || "—") + "</dd></div>" +
    (btn ? '<div style="margin-top:10px">' + btn + "</div>" : "") +
    "</div></div>";
};

SC.leadNextStep = function (l) {
  if (!l) return null;
  var st = typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(l) : String(l.status || "New");
  var hasOpp = !!(l.crm_opportunity_id || l.crmOpportunityId);
  var id = l.id;
  if (hasOpp) {
    return { status: st, next: "Work the CRM Opportunity", href: "#crm/opportunities/" + encodeURIComponent(String(l.crm_opportunity_id || l.crmOpportunityId)), actionLabel: "Open Opportunity", id: id };
  }
  if (l.handed_to_sales && l.sales_opportunity_id) {
    return { status: st, next: "Continue in Sales", href: "#sales/opportunities/" + encodeURIComponent(String(l.sales_opportunity_id)), actionLabel: "Open Sales Deal", id: id };
  }
  if (/unqualified|nurture|not interested/i.test(st)) {
    return { status: st, next: "Stay in CRM — nurture or reopen later", id: id };
  }
  if (/converted/i.test(st)) {
    return { status: st, next: "Create or open the CRM Opportunity", action: "create-crm-opportunity", actionLabel: "Create Opportunity", id: id };
  }
  if ((l.is_available !== false && !l.contacted_by) || /^new$/i.test(st) || /^assigned$/i.test(st)) {
    return { status: st, next: "Contact this Lead", action: "contact-crm-lead", actionLabel: "Contact", id: id };
  }
  if (!(typeof SC.isFinalQualified === "function" && SC.isFinalQualified(l))) {
    return { status: st, next: "Qualify this Lead", action: "open-crm-qualify", actionLabel: "Qualify", id: id };
  }
  return { status: st, next: "Create a CRM Opportunity", action: "create-crm-opportunity", actionLabel: "Create Opportunity", id: id };
};

SC.dealNextStep = function (o) {
  if (!o) return null;
  var st = String(o.stage || o.status || "");
  var id = o.id;
  if (/^won$/i.test(st) || SC.isClosedWon && SC.isClosedWon(o)) {
    return { status: "Won", next: "Fulfilment continues from the Sales Order", href: "#sales/orders", actionLabel: "Open Orders", id: id };
  }
  if (/^lost$/i.test(st) || SC.isClosedLost && SC.isClosedLost(o)) {
    return { status: "Lost", next: "No further commercial step on this deal", id: id };
  }
  var req = String(o.req || o.requirement_text || "").trim();
  if (/new opportunity|requirement/i.test(st) || (/need assessment/i.test(st) && !req)) {
    return { status: st, next: "Save requirement confirmation", href: "#sales/opportunities/" + encodeURIComponent(id) + "?tab=need", actionLabel: "Open Requirements", id: id };
  }
  if (/need assessment|solution/i.test(st)) {
    return { status: st, next: "Create a quotation", href: "#sales/quotations/new?opp=" + encodeURIComponent(id), actionLabel: "Create quotation", id: id };
  }
  if (/quotation|negotiat|decision/i.test(st)) {
    var qs = typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : [];
    if (!qs.length) {
      return { status: st, next: "Create a quotation", href: "#sales/quotations/new?opp=" + encodeURIComponent(id), actionLabel: "Create quotation", id: id };
    }
    return { status: st, next: "Send or follow the quotation", href: "#sales/quotations/" + encodeURIComponent(qs[0].id), actionLabel: "Open quotation", id: id };
  }
  return { status: st, next: "Advance the deal stage", action: "change-stage", actionLabel: "Change stage", id: id };
};

SC.crmOppNextStep = function (o) {
  if (!o) return null;
  var st = String(o.crm_stage || o.stage || o.status || "Open");
  var id = o.id;
  var handoff = o.handoff || null;
  var deal = o.sales_deal || null;
  var dealRef = (deal && (deal.ref || deal.id)) || (handoff && handoff.sales_record_ref) || "";
  if (dealRef) {
    return { status: st, next: "Continue the Sales Deal", href: (handoff && handoff.open_in_sales) || ("#sales/opportunities/" + dealRef), actionLabel: "Open in Sales", id: id };
  }
  if (handoff && /pending/i.test(String(handoff.status || ""))) {
    return { status: st, next: "Sales must accept this handoff", action: "crm-handoff-accept", actionLabel: "Accept in Sales", id: handoff.id };
  }
  if (o.can_send_to_sales === true || o.can_send_to_sales === 1) {
    return { status: st, next: "Send this opportunity to Sales", action: "crm-opp-send-to-sales", actionLabel: "Send to Sales", id: id };
  }
  return { status: st, next: "Move the CRM Opportunity to Sales Ready", action: "crm-opp-stage", actionLabel: "Update Stage", id: id };
};

SC.choice = function (key, value, cls, inner) {
  var cur = (SC.state.appearance || {})[key];
  var sel = cur === value ? " selected" : "";
  return '<button type="button" class="' + cls + sel + '" data-action="appear" data-appear="' + key + '" data-value="' + value + '">' + inner + "</button>";
};

SC.appearancePanel = function () {
  var a = SC.state.appearance || SC.appearanceDefaults;
  var accents = [
    ["blue", "#1a73e8", "Blue"],
    ["indigo", "#3949ab", "Indigo"],
    ["teal", "#0d9488", "Teal"],
    ["emerald", "#0f9d58", "Emerald"],
    ["amber", "#e37400", "Amber"],
    ["rose", "#d93025", "Rose"],
    ["violet", "#7c3aed", "Violet"],
    ["slate", "#5f6368", "Slate"]
  ];
  return '<div class="appear-stack">' +
    '<section class="appear-section">' +
    "<h3>Theme</h3><p class=\"page-sub\">Light, dark, or follow the device. Applied instantly and saved on this browser.</p>" +
    '<div class="appear-themes">' +
    SC.choice("theme", "light", "theme-card", '<div class="theme-preview tp-light"><span class="tp-bar"></span><span class="tp-side"></span><span class="tp-card"></span></div><strong>Light</strong><span class="page-sub">Clean daylight workspace</span>') +
    SC.choice("theme", "dark", "theme-card", '<div class="theme-preview tp-dark"><span class="tp-bar"></span><span class="tp-side"></span><span class="tp-card"></span></div><strong>Dark</strong><span class="page-sub">Low-glare evening mode</span>') +
    SC.choice("theme", "system", "theme-card", '<div class="theme-preview tp-system"><span class="tp-half tp-light"><span class="tp-bar"></span></span><span class="tp-half tp-dark"><span class="tp-bar"></span></span></div><strong>System</strong><span class="page-sub">Match Windows / macOS</span>') +
    "</div></section>" +

    '<section class="appear-section">' +
    "<h3>Accent color</h3><p class=\"page-sub\">Brand color for buttons, links, active nav and highlights. Pick a preset or any custom color.</p>" +
    '<div class="swatch-row">' +
    accents.map(function (x) {
      var sel = a.accent === x[0] ? " selected" : "";
      return '<button type="button" class="swatch' + sel + '" data-action="appear" data-appear="accent" data-value="' + x[0] + '" title="' + x[2] + '" style="background:' + x[1] + '"></button>';
    }).join("") +
    '<label class="swatch swatch-custom' + (a.accent === "custom" ? " selected" : "") + '" title="Custom color" style="background:' + SC.esc(a.accentHex || "#1a73e8") + '">' +
    '<input type="color" id="accentCustom" value="' + SC.esc(a.accentHex || "#1a73e8") + '"></label>' +
    "</div></section>" +

    '<section class="appear-section">' +
    "<h3>Density</h3><p class=\"page-sub\">How tight the workspace feels. Compact for power users, spacious for presentations.</p>" +
    '<div class="seg">' +
    SC.choice("density", "compact", "seg-btn", "<strong>Compact</strong><span>More rows on screen</span>") +
    SC.choice("density", "comfortable", "seg-btn", "<strong>Comfortable</strong><span>Balanced default</span>") +
    SC.choice("density", "spacious", "seg-btn", "<strong>Spacious</strong><span>Airy and large</span>") +
    "</div></section>" +

    '<section class="appear-section">' +
    "<h3>Corners</h3><p class=\"page-sub\">Shape language for cards, buttons and fields.</p>" +
    '<div class="seg">' +
    SC.choice("radius", "sharp", "seg-btn", "<strong>Sharp</strong><span>Precise, technical</span>") +
    SC.choice("radius", "soft", "seg-btn", "<strong>Soft</strong><span>Google-like</span>") +
    SC.choice("radius", "round", "seg-btn", "<strong>Round</strong><span>Pills and softness</span>") +
    "</div></section>" +

    '<div class="grid g-2">' +
    '<section class="appear-section">' +
    "<h3>Motion</h3><p class=\"page-sub\">Hover lifts, page fades and menu animation.</p>" +
    '<div class="seg">' +
    SC.choice("motion", "full", "seg-btn", "<strong>Full</strong>") +
    SC.choice("motion", "reduced", "seg-btn", "<strong>Reduced</strong>") +
    "</div></section>" +
    '<section class="appear-section">' +
    "<h3>Top bar</h3><p class=\"page-sub\">Frosted glass or a solid surface.</p>" +
    '<div class="seg">' +
    SC.choice("header", "glass", "seg-btn", "<strong>Glass</strong>") +
    SC.choice("header", "solid", "seg-btn", "<strong>Solid</strong>") +
    "</div></section>" +
    "</div>" +

    '<section class="appear-section">' +
    "<h3>Contrast</h3><p class=\"page-sub\">Stronger borders and text for bright rooms or projectors.</p>" +
    '<div class="seg">' +
    SC.choice("contrast", "standard", "seg-btn", "<strong>Standard</strong>") +
    SC.choice("contrast", "high", "seg-btn", "<strong>High</strong>") +
    "</div></section>" +

    '<div class="appear-foot">' +
    '<button type="button" class="btn" data-action="appear-reset">Reset appearance</button>' +
    '<span class="page-sub">Changes save automatically on this device.</span>' +
    "</div></div>";
};

SC.pages = SC.pages || {};

SC.pages.appearance = function () {
  return SC.crumbs([
    { href: "#sales/dashboard", label: "Sales" },
    { href: "#settings/profile", label: "Settings" },
    { href: "#settings/appearance", label: "Appearance" }
  ]) +
    SC.pageHead("Appearance", "Theme, accent, density and motion for EFACTOR Sales. Live preview — no save required.") +
    SC.appearancePanel();
};

SC.loadProfileOverrides = function () {
  try {
    return JSON.parse(localStorage.getItem("sc_profile") || "null") || {};
  } catch (e) {
    return {};
  }
};

SC.saveProfileOverrides = function (data) {
  localStorage.setItem("sc_profile", JSON.stringify(data || {}));
};

SC.defaultCompany = function () {
  return {
    name: "EFACTOR",
    legal_name: "EFACTOR",
    brand: "EFACTOR",
    email: "info@efactor.in",
    phone: "+91 00000 00000",
    website: "www.efactor.in",
    address: "Registered office address",
    gstin: "",
    pan: "",
    city: "",
    state: "",
    pincode: "",
    country: "India",
    logo: ""
  };
};

SC.loadCompanyOverrides = function () {
  try {
    return JSON.parse(localStorage.getItem("sc_company") || "null") || {};
  } catch (e) {
    return {};
  }
};

SC.saveCompanyOverrides = function (data) {
  localStorage.setItem("sc_company", JSON.stringify(data || {}));
};

SC.getCompany = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  return Object.assign({}, SC.defaultCompany(), boot.company || {}, SC.loadCompanyOverrides());
};

SC.applyCompanyToChrome = function () {
  var co = SC.getCompany();
  var nameEl = document.getElementById("topCompanyName");
  if (nameEl) nameEl.textContent = co.name || "EFACTOR";
  var popName = document.getElementById("companyPopName");
  if (popName) popName.textContent = co.name || "EFACTOR";
  var mark = document.querySelector(".top-brand .mark");
  if (mark) {
    if (co.logo) {
      mark.classList.add("has-logo");
      mark.innerHTML = '<img src="' + SC.esc(co.logo) + '" alt="">';
    } else {
      mark.classList.remove("has-logo");
      mark.textContent = "E";
    }
  }
};

SC.renderCompanyDetailsHtml = function (co) {
  co = co || SC.getCompany();
  function row(icon, label, value) {
    return '<div class="company-detail-row"><i data-lucide="' + icon + '"></i><span>' + label + "</span><strong>" + SC.esc(value || "—") + "</strong></div>";
  }
  return row("badge-check", "Brand", co.brand || co.name) +
    row("building-2", "Legal name", co.legal_name || co.name) +
    row("mail", "Email", co.email) +
    row("phone", "Phone", co.phone) +
    row("globe-2", "Website", co.website) +
    row("percent", "GSTIN", co.gstin) +
    row("credit-card", "PAN", co.pan) +
    row("map-pin", "Address", co.address) +
    row("map", "City / State", [co.city, co.state].filter(Boolean).join(", ") || "—") +
    row("hash", "PIN / Country", [co.pincode, co.country].filter(Boolean).join(" · ") || "—");
};

SC.openCompanyPopover = function () {
  var pop = document.getElementById("companyPopover");
  var body = document.getElementById("companyPopBody");
  if (!pop || !body) {
    location.hash = "#settings/company";
    return;
  }
  var co = SC.getCompany();
  var popName = document.getElementById("companyPopName");
  if (popName) popName.textContent = co.name || "EFACTOR";
  body.innerHTML = SC.renderCompanyDetailsHtml(co);
  pop.hidden = false;
  SC.icons();
};

SC.applyProfileToChrome = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  var user = boot.user || {};
  var av = document.querySelector(".user-chip .avatar");
  if (av) {
    if (user.photo) {
      av.innerHTML = '<img src="' + SC.esc(user.photo) + '" alt="">';
    } else if (user.initials) {
      av.textContent = user.initials;
    }
  }
  var nameEl = document.querySelector(".user-chip-copy strong");
  if (nameEl && user.name) nameEl.textContent = user.name;
  var roleEl = document.querySelector(".user-chip-copy small");
  if (roleEl && (user.role || boot.role_name)) roleEl.textContent = user.role || boot.role_name;
  var chip = document.getElementById("userProfileBtn");
  if (chip && user.name) chip.title = "My Profile — " + user.name;
};

SC.mediaPreviewHtml = function (url, fallbackLetter, rounded) {
  var cls = "media-preview" + (rounded ? " is-round" : "");
  if (url) {
    return '<div class="' + cls + '"><img src="' + SC.esc(url) + '" alt=""></div>';
  }
  return '<div class="' + cls + ' is-fallback">' + SC.esc(fallbackLetter || "E") + "</div>";
};

SC.imagePickerHtml = function (opts) {
  opts = opts || {};
  var id = opts.id || "imagePick";
  var valueId = opts.valueId || (id + "Value");
  var url = opts.url || "";
  var label = opts.label || "Image";
  var hint = opts.hint || "JPG, PNG or WEBP · max 3 MB";
  var letter = opts.letter || "E";
  var rounded = !!opts.rounded;
  return '<div class="field full media-picker" data-media-picker="' + id + '">' +
    "<label>" + SC.esc(label) + "</label>" +
    '<div class="media-picker-row">' +
      SC.mediaPreviewHtml(url, letter, rounded) +
      '<div class="media-picker-actions">' +
        '<label class="btn btn-sm media-file-btn" for="' + id + 'File"><i data-lucide="image-plus"></i> Choose image</label>' +
        '<input type="file" class="media-file-input" id="' + id + 'File" accept="image/png,image/jpeg,image/webp,image/svg+xml" data-media-kind="' + SC.esc(opts.kind || "photo") + '" data-media-value="' + valueId + '" data-media-preview="' + id + 'Preview">' +
        '<button type="button" class="btn btn-sm" data-action="clear-media" data-media-value="' + valueId + '" data-media-preview="' + id + 'Preview" data-media-letter="' + SC.esc(letter) + '" data-media-round="' + (rounded ? "1" : "0") + '">Remove</button>' +
        '<span class="page-sub">' + SC.esc(hint) + "</span>" +
      "</div>" +
    "</div>" +
    '<input type="hidden" id="' + valueId + '" value="' + SC.esc(url) + '">' +
    '<div id="' + id + 'Preview" hidden></div>' +
  "</div>";
};

SC.setMediaPreview = function (pickerRoot, url, letter, rounded) {
  if (!pickerRoot) return;
  var box = pickerRoot.querySelector(".media-preview");
  if (!box) return;
  if (url) {
    box.className = "media-preview" + (rounded ? " is-round" : "");
    box.innerHTML = '<img src="' + SC.esc(url) + '" alt="">';
  } else {
    box.className = "media-preview is-fallback" + (rounded ? " is-round" : "");
    box.textContent = letter || "E";
  }
};

SC.readImageAsDataUrl = function (file, maxSide) {
  maxSide = maxSide || 512;
  return new Promise(function (resolve, reject) {
    if (!file) return reject(new Error("No file selected"));
    if (file.size > 3 * 1024 * 1024) return reject(new Error("Image must be 3 MB or smaller"));
    if (!/^image\//.test(file.type) && !/\.svg$/i.test(file.name || "")) {
      return reject(new Error("Please choose an image file"));
    }
    if (/svg/i.test(file.type) || /\.svg$/i.test(file.name || "")) {
      var fr = new FileReader();
      fr.onload = function () { resolve(String(fr.result || "")); };
      fr.onerror = function () { reject(new Error("Unable to read image")); };
      fr.readAsDataURL(file);
      return;
    }
    var reader = new FileReader();
    reader.onload = function () {
      var img = new Image();
      img.onload = function () {
        var w = img.width || maxSide;
        var h = img.height || maxSide;
        var scale = Math.min(1, maxSide / Math.max(w, h));
        var canvas = document.createElement("canvas");
        canvas.width = Math.max(1, Math.round(w * scale));
        canvas.height = Math.max(1, Math.round(h * scale));
        var ctx = canvas.getContext("2d");
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        resolve(canvas.toDataURL("image/jpeg", 0.88));
      };
      img.onerror = function () { reject(new Error("Unable to preview image")); };
      img.src = String(reader.result || "");
    };
    reader.onerror = function () { reject(new Error("Unable to read image")); };
    reader.readAsDataURL(file);
  });
};

SC.uploadMediaFile = function (file, kind) {
  var fd = new FormData();
  var path = kind === "logo" ? "media/company-logo" : "media/profile-photo";
  fd.append(kind === "logo" ? "company_logo" : "profile_photo", file);
  return SC.api(path, { method: "POST", body: fd }).then(function (data) {
    return (data && (data.url || data.path)) || "";
  });
};

SC.handleMediaFileChange = function (input) {
  if (!input || !input.files || !input.files[0]) return;
  var file = input.files[0];
  var kind = input.getAttribute("data-media-kind") || "photo";
  var valueId = input.getAttribute("data-media-value");
  var picker = input.closest(".media-picker");
  var letter = kind === "logo" ? "E" : "P";
  var rounded = kind !== "logo";
  var valueEl = valueId ? document.getElementById(valueId) : null;

  SC.toast("Uploading image…");
  var applyUrl = function (url) {
    if (!url) throw new Error("Upload did not return a URL");
    if (valueEl) valueEl.value = url;
    SC.setMediaPreview(picker, url, letter, rounded);
    if (kind === "photo") {
      var hero = document.querySelector(".profile-avatar");
      if (hero) hero.innerHTML = '<img src="' + SC.esc(url) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%">';
    }
    if (kind === "logo") {
      var logoHero = document.querySelector(".company-logo-preview");
      if (logoHero) logoHero.innerHTML = '<img src="' + SC.esc(url) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:12px">';
    }
    SC.toast("Image ready — click Save to keep it");
  };

  var fallbackLocal = function () {
    return SC.readImageAsDataUrl(file, kind === "logo" ? 512 : 384).then(applyUrl);
  };

  if (window.SC.api) {
    SC.uploadMediaFile(file, kind === "logo" ? "logo" : "photo").then(applyUrl).catch(function (err) {
      fallbackLocal().catch(function () {
        SC.toast((err && err.message) || "Unable to upload image", true);
      });
    });
  } else {
    fallbackLocal().catch(function (err) {
      SC.toast((err && err.message) || "Unable to read image", true);
    });
  }
  input.value = "";
};

SC.pages.myProfile = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  var user = Object.assign({}, boot.user || {});
  var ov = SC.loadProfileOverrides();
  if (ov.name) user.name = ov.name;
  if (ov.email) user.email = ov.email;
  if (ov.phone) user.phone = ov.phone;
  if (ov.photo) user.photo = ov.photo;
  var name = user.name || "User";
  var email = user.email || (boot.context && boot.context.email) || "—";
  var phone = user.phone || ov.phone || "—";
  var role = user.role || boot.role_name || "Sales User";
  var roleKey = user.role_key || boot.role_key || "";
  var initials = user.initials || "U";
  if (name && name !== "User") {
    var parts = String(name).trim().split(/\s+/);
    initials = (parts[0].charAt(0) + (parts[1] ? parts[1].charAt(0) : "")).toUpperCase();
  }
  var photo = user.photo || "";
  var scope = boot.access_scope || "own";
  var roles = boot.assigned_roles || [];
  var editing = !!(SC.state && SC.state.profileEditing);
  var avatarHtml = photo
    ? '<img src="' + SC.esc(photo) + '" alt="' + SC.esc(name) + '" style="width:100%;height:100%;object-fit:cover;border-radius:50%">'
    : SC.esc(initials);
  var rolesHtml = roles.length
    ? roles.map(function (r) {
        return '<span class="chip chip-info">' + SC.esc(r.role_name || r) + "</span>";
      }).join(" ")
    : '<span class="chip">' + SC.esc(role) + "</span>";

  var body;
  if (editing) {
    body =
      '<div class="form-grid" style="margin-top:8px">' +
        '<div class="field"><label class="req">Display name</label><input class="input" id="profileName" value="' + SC.esc(name === "—" ? "" : name) + '"></div>' +
        '<div class="field"><label class="req">Email</label><input class="input" id="profileEmail" type="email" value="' + SC.esc(email === "—" ? "" : email) + '"></div>' +
        '<div class="field"><label>Phone</label><input class="input" id="profilePhone" value="' + SC.esc(phone === "—" ? "" : phone) + '"></div>' +
        SC.imagePickerHtml({
          id: "profilePhotoPick",
          valueId: "profilePhoto",
          url: photo,
          label: "Profile photo",
          kind: "photo",
          letter: initials,
          rounded: true,
          hint: "Choose a photo from your device · JPG/PNG/WEBP · max 3 MB"
        }) +
      "</div>" +
      '<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">' +
        '<button type="button" class="btn btn-primary" data-action="save-profile"><i data-lucide="save"></i> Save profile</button>' +
        '<button type="button" class="btn" data-action="cancel-profile-edit">Cancel</button>' +
      "</div>";
  } else {
    body =
      '<div class="kv" style="margin-top:18px">' +
        "<dt>Display name</dt><dd>" + SC.esc(name) + "</dd>" +
        "<dt>Email</dt><dd>" + SC.esc(email) + "</dd>" +
        "<dt>Phone</dt><dd>" + SC.esc(phone) + "</dd>" +
        "<dt>Active role</dt><dd>" + SC.esc(role) + (roleKey ? " <span class=\"page-sub\">(" + SC.esc(roleKey) + ")</span>" : "") + "</dd>" +
        "<dt>Access scope</dt><dd>" + SC.esc(scope) + "</dd>" +
        "<dt>User ID</dt><dd>" + SC.esc(String(user.id || "—")) + "</dd>" +
      "</div>" +
      '<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">' +
        '<button type="button" class="btn btn-primary" data-action="edit-profile"><i data-lucide="pencil"></i> Edit profile</button>' +
        '<a class="btn" href="#settings/appearance"><i data-lucide="palette"></i> Appearance</a>' +
        '<a class="btn" href="#sales/settings"><i data-lucide="settings"></i> Sales Settings</a>' +
      "</div>";
  }

  return SC.crumbs([
    { href: "#sales/dashboard", label: "Sales" },
    { href: "#settings/profile", label: "Settings" },
    { href: "#settings/profile", label: "My Profile" }
  ]) +
    SC.pageHead("My Profile", "Your Sales account details from ERP.", editing
      ? ""
      : '<button type="button" class="btn btn-sm" data-action="edit-profile"><i data-lucide="pencil"></i> Edit</button>') +
    '<div class="card profile-card"><div class="card-b">' +
      '<div class="profile-hero">' +
        '<div class="avatar lg profile-avatar">' + avatarHtml + "</div>" +
        '<div class="profile-hero-copy">' +
          "<h2 style=\"margin:0 0 4px;font-size:20px\">" + SC.esc(name) + "</h2>" +
          '<p class="page-sub" style="margin:0">' + SC.esc(email) + "</p>" +
          '<div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:6px">' + rolesHtml + "</div>" +
        "</div>" +
      "</div>" +
      body +
    "</div></div>";
};

SC.pages.companySettings = function () {
  var co = SC.getCompany();
  var editing = !!(SC.state && SC.state.companyEditing);
  function field(id, label, value, full) {
    return '<div class="field' + (full ? " full" : "") + '"><label>' + label + '</label><input class="input" id="co_' + id + '" value="' + SC.esc(value || "") + '"></div>';
  }

  var body;
  if (editing) {
    body =
      SC.imagePickerHtml({
        id: "companyLogoPick",
        valueId: "co_logo",
        url: co.logo || "",
        label: "Company logo",
        kind: "logo",
        letter: (co.name || "E").charAt(0).toUpperCase(),
        rounded: false,
        hint: "Choose a logo from your device · JPG/PNG/WEBP/SVG · max 3 MB"
      }) +
      '<div class="form-grid">' +
        field("name", "Company name", co.name) +
        field("legal_name", "Legal name", co.legal_name || co.name) +
        field("email", "Email", co.email) +
        field("phone", "Phone", co.phone) +
        field("website", "Website", co.website) +
        field("gstin", "GSTIN", co.gstin) +
        field("pan", "PAN", co.pan) +
        field("city", "City", co.city) +
        field("state", "State", co.state) +
        field("pincode", "PIN code", co.pincode) +
        field("country", "Country", co.country) +
        field("address", "Address", co.address, true) +
      "</div>" +
      '<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">' +
        '<button type="button" class="btn btn-primary" data-action="save-company"><i data-lucide="save"></i> Save company</button>' +
        '<button type="button" class="btn" data-action="cancel-company-edit">Cancel</button>' +
      "</div>";
  } else {
    body =
      '<div class="company-details-panel">' + SC.renderCompanyDetailsHtml(co) + "</div>" +
      '<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">' +
        '<button type="button" class="btn btn-primary" data-action="edit-company"><i data-lucide="pencil"></i> Edit company</button>' +
        '<a class="btn" href="#settings/profile"><i data-lucide="user-circle"></i> My Profile</a>' +
      "</div>";
  }

  var logoHero = co.logo
    ? '<img src="' + SC.esc(co.logo) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:12px">'
    : SC.esc((co.name || "E").charAt(0).toUpperCase());

  return SC.crumbs([
    { href: "#sales/dashboard", label: "Sales" },
    { href: "#settings/company", label: "Settings" },
    { href: "#settings/company", label: "Company" }
  ]) +
    SC.pageHead("Company", "EFACTOR company profile used across Sales.", editing
      ? ""
      : '<button type="button" class="btn btn-sm" data-action="edit-company"><i data-lucide="pencil"></i> Edit</button>') +
    '<div class="card"><div class="card-b">' +
      '<div class="profile-hero" style="margin-bottom:14px">' +
        '<div class="avatar lg profile-avatar company-logo-preview" style="border-radius:12px">' + logoHero + "</div>" +
        '<div class="profile-hero-copy">' +
          "<h2 style=\"margin:0 0 4px;font-size:20px\">" + SC.esc(co.name || "EFACTOR") + "</h2>" +
          '<p class="page-sub" style="margin:0">' + SC.esc(co.email || "") + (co.gstin ? " · GSTIN " + SC.esc(co.gstin) : "") + "</p>" +
        "</div>" +
      "</div>" +
      body +
    "</div></div>";
};

/* —— CSV import / export for list pages —— */
SC.canImportModule = function (key) {
  key = SC.normalizeImportModule(key || SC.listModuleKey());
  var spec = SC.listIoSpec(key);
  if (!spec || spec.importable === false) return false;
  var boot = window.SALES_BOOTSTRAP || {};
  var admin = !!(boot.is_admin || (boot.user && boot.user.is_admin));
  if (admin || SC.hasPerm("sales.*") || SC.hasPerm("settings.manage")) return true;
  if (key === "products") return false;
  if (key === "inquiries" || key === "leads") return SC.hasPerm("leads.create");
  if (key === "opportunities") return SC.hasPerm("opportunities.create");
  if (key === "customers") return SC.hasPerm("customers.create") || SC.hasPerm("accounts.create");
  return false;
};

SC.ieButtons = function (opts) {
  opts = opts || {};
  var html = "";
  var key = SC.normalizeImportModule(opts.module || SC.listModuleKey());
  var spec = SC.listIoSpec(key);
  var showImport = opts.import !== false && spec && spec.importable && SC.canImportModule(key);
  if (showImport) html += '<button type="button" class="btn btn-sm" data-action="import"><i data-lucide="upload"></i> Import</button>';
  if (opts.export !== false) html += '<button type="button" class="btn btn-sm" data-action="export"><i data-lucide="download"></i> Export</button>';
  return html;
};

SC.normalizeImportModule = function (key) {
  key = String(key || "");
  if (key === "pipeline" || key === "deals") return "opportunities";
  if (key === "inquiry") return "inquiries";
  if (key === "accounts" || key === "customer") return "customers";
  if (key === "product" || key === "catalog") return "products";
  if (key === "crm-leads" || key === "lead") return "leads";
  return key;
};

SC.csvCell = function (v) {
  var s = String(v == null ? "" : v);
  if (/[",\n\r]/.test(s)) return '"' + s.replace(/"/g, '""') + '"';
  return s;
};

SC.downloadCsv = function (filename, headers, rows) {
  var lines = [headers.map(SC.csvCell).join(",")];
  (rows || []).forEach(function (row) {
    lines.push(headers.map(function (h, i) {
      return SC.csvCell(Array.isArray(row) ? row[i] : row[h]);
    }).join(","));
  });
  var blob = new Blob(["\ufeff" + lines.join("\r\n")], { type: "text/csv;charset=utf-8" });
  var a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = filename || "sales-export.csv";
  document.body.appendChild(a);
  a.click();
  setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 800);
};

SC.parseCsvText = function (text) {
  text = String(text || "").replace(/^\ufeff/, "");
  var rows = [];
  var row = [];
  var cur = "";
  var inQ = false;
  for (var i = 0; i < text.length; i++) {
    var ch = text.charAt(i);
    if (inQ) {
      if (ch === '"') {
        if (text.charAt(i + 1) === '"') { cur += '"'; i++; }
        else inQ = false;
      } else cur += ch;
    } else if (ch === '"') {
      inQ = true;
    } else if (ch === ",") {
      row.push(cur); cur = "";
    } else if (ch === "\n") {
      row.push(cur); cur = "";
      if (row.length > 1 || (row[0] || "").trim()) rows.push(row);
      row = [];
    } else if (ch !== "\r") {
      cur += ch;
    }
  }
  if (cur.length || row.length) {
    row.push(cur);
    if (row.length > 1 || (row[0] || "").trim()) rows.push(row);
  }
  if (!rows.length) return { headers: [], records: [] };
  var headers = rows[0].map(function (h) { return String(h || "").trim(); });
  var records = [];
  for (var r = 1; r < rows.length; r++) {
    var obj = {};
    headers.forEach(function (h, idx) {
      if (!h) return;
      obj[h] = rows[r][idx] != null ? String(rows[r][idx]).trim() : "";
    });
    records.push(obj);
  }
  return { headers: headers, records: records };
};

SC.listModuleKey = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { segs: [] };
  var segs = h.segs || [];
  if (segs[1] === "reports" && segs[2]) return "reports";
  if (segs[0] === "crm" && segs[1] === "leads") return "leads";
  if (segs[1] === "pipeline" || segs[1] === "deals") return "opportunities";
  return segs[1] || "";
};

SC.listIoSpec = function (key) {
  key = key || SC.listModuleKey();
  var cat = SC.listIoCatalog();
  if (key === "quotations") return cat.quotations;
  if (key === "price-books") return cat["price-books"];
  return cat[key] || null;
};

SC.listIoCatalog = function () {
  function pick(list, mapFn) { return (list || []).map(mapFn); }
  function num(v, d) { var n = Number(String(v == null ? "" : v).replace(/[^0-9.-]/g, "")); return isNaN(n) ? (d || 0) : n; }
  function genId(prefix) {
    return prefix + "-" + Date.now().toString().slice(-6) + "-" + Math.floor(Math.random() * 90 + 10);
  }
  return {
    leads: {
      label: "CRM Leads", filename: "crm-leads", importable: true, listKey: "crmLeads", apiPath: "leads",
      templateHeaders: ["name", "company", "phone", "email", "source", "product", "campaign", "territory"],
      importFields: [
        ["name", "Name / contact"], ["company", "Company"], ["phone", "Phone"], ["email", "Email"],
        ["source", "Source"], ["product", "Product"], ["campaign", "Campaign"], ["territory", "Territory"]
      ],
      headers: ["id", "contact", "company", "phone", "email", "source", "campaign", "product", "territory", "owner", "lead_score", "temperature", "status", "created"],
      getRows: function () {
        var list = typeof SC.filteredCrmLeads === "function" ? SC.filteredCrmLeads() : (SC_DATA.crmLeads || []);
        return pick(list, function (l) {
          return [l.id, l.contact, l.company, l.phone, l.email, l.source, l.campaign || "", l.product, l.territory, l.owner, l.lead_score, l.temperature, (typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(l) : l.status), l.created_time || l.created];
        });
      },
      fromCsv: function (o) {
        return {
          id: o.id || genId("L"),
          contact: o.contact || o.name || "",
          company: o.company || "",
          phone: o.phone || o.mobile || "",
          email: o.email || "",
          source: o.source || "Import",
          campaign: o.campaign || "",
          product: o.product || "",
          territory: o.territory || "West",
          owner: o.owner || ((SC_DATA.owners[0] || {}).name || ""),
          lead_score: num(o.lead_score, 0),
          temperature: o.temperature || "Warm",
          status: o.status || "New",
          created: o.created || new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }),
          origin_module: "crm",
          handed_to_sales: false
        };
      }
    },
    inquiries: {
      label: "Inquiries", filename: "sales-inquiries", importable: true, apiPath: "inquiries", listKey: "inquiries",
      templateHeaders: ["name", "phone", "email", "requirement", "source", "company", "product", "qty", "budget", "territory"],
      importFields: [
        ["name", "Name / contact"], ["phone", "Phone"], ["email", "Email"], ["requirement", "Requirement"],
        ["source", "Source"], ["company", "Company"], ["product", "Product"], ["qty", "Quantity"],
        ["budget", "Budget"], ["territory", "Territory"]
      ],
      headers: ["id", "company", "contact", "phone", "email", "type", "product", "qty", "budget", "territory", "source", "owner", "status"],
      getRows: function () {
        var list = typeof SC.filteredInquiries === "function" ? SC.filteredInquiries() : (SC_DATA.inquiries || []);
        return pick(list, function (i) {
          return [i.id, i.company, i.contact, i.phone, i.email, i.type, i.product, i.qty, i.budget, i.territory, i.source, i.owner, i.status];
        });
      },
      fromCsv: function (o) {
        return {
          id: o.id || genId("INQ"),
          company: o.company || o.buyer || "",
          contact: o.contact || "",
          phone: o.phone || "",
          email: o.email || "",
          type: o.type || "B2B Sales",
          product: o.product || "",
          qty: num(o.qty, 1),
          budget: num(o.budget, 0),
          territory: o.territory || "West",
          source: o.source || "Import",
          owner: o.owner || ((SC_DATA.owners[0] || {}).name || ""),
          status: o.status || "New",
          created: o.created || new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }),
          oppId: null
        };
      }
    },
    opportunities: {
      label: "Opportunities", filename: "sales-opportunities", importable: true, apiPath: "opportunities", listKey: "opportunities",
      templateHeaders: ["name", "company", "contact", "email", "phone", "product", "amount", "stage", "close", "source", "type"],
      importFields: [
        ["name", "Deal name"], ["company", "Company / buyer"], ["contact", "Contact"], ["email", "Email"],
        ["phone", "Phone"], ["product", "Product"], ["amount", "Amount"], ["stage", "Stage"],
        ["close", "Close date"], ["source", "Source"], ["type", "Sales type"]
      ],
      headers: ["id", "name", "company", "contact", "email", "product", "amount", "stage", "prob", "close", "owner", "territory", "source", "type"],
      getRows: function () {
        var list = typeof SC.filteredOpps === "function" ? SC.filteredOpps() : (SC_DATA.opportunities || []);
        return pick(list, function (o) {
          return [o.id, o.name, o.company, o.contact, o.email, o.product, o.amount, o.stage, o.prob, o.close, o.owner, o.territory, o.source, o.type];
        });
      },
      fromCsv: function (o) {
        return {
          id: o.id || genId("OPP"),
          name: o.name || (o.company ? o.company + " deal" : "Imported opportunity"),
          company: o.company || "",
          contact: o.contact || "",
          email: o.email || "",
          phone: o.phone || "",
          product: o.product || "",
          amount: num(o.amount, 0),
          offer: num(o.offer || o.amount, 0),
          stage: o.stage || "New Opportunity",
          prob: num(o.prob, 20),
          close: o.close || "",
          owner: o.owner || ((SC_DATA.owners[0] || {}).name || ""),
          territory: o.territory || "West",
          source: o.source || "Import",
          type: o.type || "B2B Sales",
          prospect: true,
          overdue: false
        };
      }
    },
    customers: {
      label: "Customers", filename: "sales-customers", importable: true, apiPath: "customers", listKey: "customers",
      templateHeaders: ["customer_name", "email", "phone", "company", "billing_address", "gst", "territory", "city"],
      importFields: [
        ["customer_name", "Customer name"], ["email", "Email"], ["phone", "Phone"], ["company", "Company"],
        ["billing_address", "Billing address"], ["gst", "GSTIN"], ["territory", "Territory"], ["city", "City"]
      ],
      headers: ["id", "name", "type", "industry", "territory", "owner", "email", "phone", "city", "gst", "terms", "revenue"],
      getRows: function () {
        return pick(SC_DATA.customers, function (c) {
          return [c.id, c.name, c.type, c.industry, c.territory, c.owner, c.email, c.phone, c.city, c.gst, c.terms, c.revenue];
        });
      },
      fromCsv: function (o) {
        return {
          id: o.id || genId("CUS"),
          name: o.name || o.company || "",
          type: o.type || "SMB",
          industry: o.industry || "",
          territory: o.territory || "West",
          owner: o.owner || ((SC_DATA.owners[0] || {}).name || ""),
          email: o.email || "",
          phone: o.phone || "",
          city: o.city || "",
          gst: o.gst || o.gstin || "",
          terms: o.terms || "Net 30",
          revenue: num(o.revenue, 0),
          contact: o.contact || "",
          since: o.since || new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" })
        };
      }
    },
    products: {
      label: "Products", filename: "sales-products", importable: true, apiPath: "products", listKey: "products",
      templateHeaders: ["sku", "product_name", "price", "tax", "category", "unit", "description"],
      importFields: [
        ["sku", "SKU"], ["product_name", "Product name"], ["price", "Price"], ["tax", "Tax %"],
        ["category", "Category"], ["unit", "Unit"], ["description", "Description"]
      ],
      headers: ["id", "code", "name", "category", "unit", "price", "tax", "status", "types"],
      getRows: function () {
        return pick(SC_DATA.products, function (p) {
          return [p.id, p.code, p.name, p.category, p.unit, p.price, p.tax, p.status, p.types];
        });
      },
      fromCsv: function (o) {
        return {
          id: o.id || genId("PR"),
          code: o.code || genId("SKU"),
          name: o.name || "",
          category: o.category || "General",
          unit: o.unit || "Nos",
          price: num(o.price, 0),
          tax: num(o.tax, 18),
          status: o.status || "Active",
          types: o.types || "B2B Sales",
          desc: o.desc || ""
        };
      }
    },
    quotations: {
      label: "Quotations", filename: "sales-quotations", importable: false, listKey: "quotes",
      headers: ["id", "customer", "oppId", "date", "valid", "amount", "discount", "tax", "total", "status", "owner"],
      getRows: function () {
        return pick(SC_DATA.quotes, function (q) {
          return [q.id, q.customer, q.oppId, q.date, q.valid, q.amount, q.discount, q.tax, q.total, q.status, q.owner];
        });
      }
    },
    orders: {
      label: "Sales Orders", filename: "sales-orders", importable: false, listKey: "orders",
      headers: ["id", "customer", "deal", "quote", "po", "date", "value", "delivery", "owner", "status"],
      getRows: function () {
        return pick(SC_DATA.orders, function (o) {
          return [o.id, o.customer, o.deal, o.quote, o.po, o.date, o.value, o.delivery, o.owner, o.status];
        });
      }
    },
    invoices: {
      label: "Invoices", filename: "sales-invoices", importable: false, listKey: "invoices",
      headers: ["id", "customer", "order", "date", "due", "amount", "paid", "outstanding", "status", "owner"],
      getRows: function () {
        return pick(SC_DATA.invoices, function (i) {
          return [i.id, i.customer, i.order, i.date, i.due, i.amount, i.paid, i.outstanding, i.status, i.owner];
        });
      }
    },
    payments: {
      label: "Payments", filename: "sales-payments", importable: false, listKey: "payments",
      headers: ["id", "invoice", "customer", "amount", "date", "mode", "txn", "by", "status"],
      getRows: function () {
        return pick(SC_DATA.payments, function (p) {
          return [p.id, p.invoice, p.customer, p.amount, p.date, p.mode, p.txn, p.by, p.status];
        });
      }
    },
    activities: {
      label: "Activities", filename: "sales-activities", importable: false, listKey: "activities",
      headers: ["id", "name", "type", "related", "owner", "due", "priority", "status"],
      getRows: function () {
        return pick(SC_DATA.activities, function (a) {
          return [a.id, a.name, a.type, a.related, a.owner, a.due, a.priority, a.status];
        });
      }
    },
    deliveries: {
      label: "Deliveries", filename: "sales-deliveries", importable: false, listKey: "deliveries",
      headers: ["id", "order", "customer", "items", "qty", "dispatch", "eta", "status", "tracking"],
      getRows: function () {
        return pick(SC_DATA.deliveries, function (d) {
          return [d.id, d.order, d.customer, d.items, d.qty, d.dispatch, d.eta, d.status, d.tracking];
        });
      }
    },
    returns: {
      label: "Returns", filename: "sales-returns", importable: false, listKey: "returns",
      headers: ["id", "customer", "order", "reason", "condition", "qty", "resolution", "status", "date"],
      getRows: function () {
        return pick(SC_DATA.returns, function (r) {
          return [r.id, r.customer, r.order || r.quote, r.reason, r.condition, r.qty, r.resolution, r.status, r.date];
        });
      }
    },
    support: {
      label: "Support", filename: "sales-support", importable: false, listKey: "tickets",
      headers: ["id", "customer", "product", "category", "priority", "owner", "sla", "status", "warranty"],
      getRows: function () {
        return pick(SC_DATA.tickets, function (t) {
          return [t.id, t.customer, t.product, t.category, t.priority, t.owner, t.sla, t.status, t.warranty];
        });
      }
    },
    approvals: {
      label: "Approvals", filename: "sales-approvals", importable: false, listKey: "approvals",
      headers: ["id", "request", "record", "customer", "by", "amount", "impact", "level", "date", "status"],
      getRows: function () {
        return pick(SC_DATA.approvals, function (a) {
          return [a.id, a.request || a.title, a.record || a.related || a.ref, a.customer, a.by || a.requestedBy, a.amount, a.impact, a.level, a.date, a.status];
        });
      }
    },
    "price-books": {
      label: "Price Books", filename: "sales-price-books", importable: false, listKey: "priceBooks",
      headers: ["id", "name", "currency", "skus", "from", "until", "status"],
      getRows: function () {
        return pick(SC_DATA.priceBooks, function (b) {
          return [b.id, b.name, b.currency, b.skus, b.from, b.until, b.status];
        });
      }
    },
    pipeline: {
      label: "Pipeline", filename: "sales-pipeline", importable: false, listKey: "opportunities",
      headers: ["id", "name", "company", "amount", "stage", "owner", "close"],
      getRows: function () {
        var list = typeof SC.filteredOpps === "function" ? SC.filteredOpps() : (SC_DATA.opportunities || []);
        return pick(list, function (o) {
          return [o.id, o.name, o.company, o.amount, o.stage, o.owner, o.close];
        });
      }
    }
  };
};

SC.exportCurrentList = function () {
  var key = SC.listModuleKey();
  if (key === "reports") {
    var h = SC.parseHash();
    var reportId = h.segs && h.segs[2];
    if (reportId && window.SC.api && typeof SC.reportApiType === "function") {
      window.open(SC.apiBase() + "reports/download/" + encodeURIComponent(SC.reportApiType(reportId)), "_blank");
      SC.toast("CSV download started");
      return;
    }
    SC.toast("Open a specific report to export", true);
    return;
  }
  var spec = SC.listIoSpec(key);
  if (!spec) {
    SC.toast("Export is not available on this page", true);
    return;
  }
  var rows = spec.getRows() || [];
  if (!rows.length) {
    SC.toast("No rows to export", true);
    return;
  }
  SC.downloadCsv(spec.filename + ".csv", spec.headers, rows);
  SC.toast("Exported " + rows.length + " " + (spec.label || "rows").toLowerCase());
};

SC.openImportModal = function () {
  var key = SC.normalizeImportModule(SC.listModuleKey());
  var spec = SC.listIoSpec(key);
  if (!spec || !spec.importable) {
    SC.toast("Import is available on Inquiries, Deals, Customers, Products, and CRM Leads", true);
    return;
  }
  if (!SC.canImportModule(key)) {
    SC.toast("You do not have permission to import " + spec.label.toLowerCase(), true);
    return;
  }
  SC._importDraft = { module: key, spec: spec, headers: [], rows: [], mapping: {}, file: null, result: null, step: "upload" };
  SC.renderImportWizard();
};

SC.importFieldOptions = function (spec, selected) {
  var html = '<option value="_skip"' + (!selected || selected === "_skip" ? " selected" : "") + ">Skip</option>";
  (spec.importFields || []).forEach(function (f) {
    html += '<option value="' + SC.esc(f[0]) + '"' + (selected === f[0] ? " selected" : "") + ">" + SC.esc(f[1]) + "</option>";
  });
  return html;
};

SC.guessImportField = function (spec, header) {
  var n = String(header || "").toLowerCase().replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "");
  var aliases = {
    name: ["name", "contact", "contact_name", "contact_person"],
    phone: ["phone", "mobile", "mobile_no", "mobile_number"],
    email: ["email", "e_mail", "email_id"],
    requirement: ["requirement", "need", "enquiry"],
    source: ["source", "lead_source"],
    company: ["company", "company_name", "account", "buyer"],
    customer_name: ["customer_name", "name", "account_name"],
    billing_address: ["billing_address", "address", "address_line1"],
    sku: ["sku", "code", "product_code"],
    product_name: ["product_name", "name", "product"],
    price: ["price", "list_price"],
    tax: ["tax", "tax_rate", "gst"],
    product: ["product", "product_name"]
  };
  var fields = spec.importFields || [];
  var i;
  for (i = 0; i < fields.length; i++) {
    if (fields[i][0] === n) return n;
  }
  for (i = 0; i < fields.length; i++) {
    var key = fields[i][0];
    var list = aliases[key] || [key];
    if (list.indexOf(n) >= 0) return key;
  }
  return "_skip";
};

SC.renderImportWizard = function () {
  var d = SC._importDraft;
  if (!d || !d.spec) return;
  var spec = d.spec;
  var body = '<p class="page-sub" style="margin-top:0">Download the ' + SC.esc(spec.label) +
    " template, fill it, then upload CSV or XLSX. Records are created only after validation.</p>" +
    '<div class="toolbar" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px">' +
    '<button type="button" class="btn btn-sm" data-action="import-download-template" data-template="' + SC.esc(d.module) +
    '"><i data-lucide="download"></i> Download template</button></div>' +
    '<input class="input" type="file" id="scImportFile" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">';
  if (d.rows && d.rows.length) {
    body += '<p class="page-sub">' + d.rows.length + " row(s) from " + SC.esc((d.file && d.file.name) || "file") + "</p>";
    body += '<div class="card" style="margin-top:12px"><div class="card-h">Map columns</div><div class="card-b">';
    body += '<table class="table" style="width:100%"><thead><tr><th>CSV column</th><th>CRM field</th></tr></thead><tbody>';
    (d.headers || []).forEach(function (h) {
      var sel = d.mapping[h] || SC.guessImportField(spec, h);
      d.mapping[h] = sel;
      body += "<tr><td>" + SC.esc(h) + '</td><td><select class="select" data-import-map="' + SC.esc(h) + '">' +
        SC.importFieldOptions(spec, sel) + "</select></td></tr>";
    });
    body += "</tbody></table></div></div>";
    var sample = d.rows.slice(0, 8);
    body += '<div class="card" style="margin-top:12px"><div class="card-h">Preview</div><div class="card-b" style="overflow:auto">';
    body += '<table class="table"><thead><tr>' + (d.headers || []).map(function (h) {
      return "<th>" + SC.esc(h) + "</th>";
    }).join("") + "</tr></thead><tbody>";
    sample.forEach(function (row) {
      body += "<tr>" + (d.headers || []).map(function (h) {
        return "<td>" + SC.esc(row[h] || "") + "</td>";
      }).join("") + "</tr>";
    });
    body += "</tbody></table></div></div>";
  }
  if (d.result && d.result.summary) {
    var s = d.result.summary;
    body += '<div class="grid g-4" style="margin-top:12px">' +
      SC.kpi("Total rows", s.total || 0) +
      SC.kpi("Valid", s.valid || 0) +
      SC.kpi("Errors", s.errors || 0) +
      SC.kpi("Duplicates", s.duplicates || 0) +
      "</div>";
    body += '<p class="page-sub">Skipped: ' + (s.skipped || 0) +
      (s.imported ? (" · Imported: " + s.imported) : "") + "</p>";
    if ((d.result.errors || []).length) {
      body += '<p><button type="button" class="btn btn-sm" data-action="import-error-report"><i data-lucide="download"></i> Download error report</button></p>';
      body += '<table class="table"><thead><tr><th>Line</th><th>Status</th><th>Message</th></tr></thead><tbody>';
      d.result.errors.slice(0, 12).forEach(function (e) {
        body += "<tr><td>" + SC.esc(String(e.line || "")) + "</td><td>" + SC.esc(e.status || "") +
          "</td><td>" + SC.esc(e.message || "") + "</td></tr>";
      });
      body += "</tbody></table>";
    }
  }
  var footer = "";
  if (d.result && d.result.summary && (d.result.summary.imported || 0) > 0) {
    footer = '<button type="button" class="btn btn-primary" data-action="import-done">Done</button>';
  } else {
    footer = '<button type="button" class="btn" data-close-modal>Close</button>';
    if (d.rows && d.rows.length) {
      footer += '<button type="button" class="btn" data-action="import-validate">Validate</button>';
      if (d.result && d.result.summary && (d.result.summary.valid || 0) > 0) {
        footer += '<button type="button" class="btn btn-primary" data-action="import-commit">Import</button>';
      }
    }
  }
  SC.modal("Import " + spec.label, body, footer, true);
  var input = document.getElementById("scImportFile");
  if (input) {
    input.addEventListener("change", function () {
      if (typeof SC.handleImportFile === "function") SC.handleImportFile(input.files && input.files[0]);
    });
  }
  SC.icons();
};

SC.collectImportMapping = function () {
  var d = SC._importDraft || {};
  d.mapping = d.mapping || {};
  document.querySelectorAll("[data-import-map]").forEach(function (el) {
    d.mapping[el.getAttribute("data-import-map")] = el.value;
  });
  return d.mapping;
};

SC.handleImportFile = function (file) {
  var d = SC._importDraft;
  if (!d) return;
  if (!file) {
    SC.toast("Choose a CSV or XLSX file first", true);
    return;
  }
  d.file = file;
  d.result = null;
  var name = String(file.name || "").toLowerCase();
  if (/\.xlsx$/.test(name)) {
    var fd = new FormData();
    fd.append("file", file);
    fd.append("module", d.module);
    SC.api("import/preview", { method: "POST", body: fd }).then(function (data) {
      d.headers = data.headers || [];
      d.mapping = data.mapping || {};
      var total = (data.summary && data.summary.total) || 0;
      d.rows = [];
      for (var i = 0; i < total; i++) d.rows.push({});
      d._xlsx = true;
      d.result = data;
      SC.renderImportWizard();
    }).catch(function (err) {
      SC.toast((err && err.message) || "Unable to read Excel file. Save as CSV and try again.", true);
    });
    return;
  }
  var reader = new FileReader();
  reader.onload = function () {
    var parsed = SC.parseCsvText(reader.result || "");
    if (!parsed.records.length) {
      SC.toast("File has no data rows", true);
      return;
    }
    d.headers = parsed.headers;
    d.rows = parsed.records;
    d.mapping = {};
    parsed.headers.forEach(function (h) { d.mapping[h] = SC.guessImportField(d.spec, h); });
    d._xlsx = false;
    SC.renderImportWizard();
  };
  reader.onerror = function () { SC.toast("Could not read file", true); };
  reader.readAsText(file);
};

SC.postImport = function (path) {
  var d = SC._importDraft;
  var mapping = SC.collectImportMapping();
  if (d._xlsx && d.file) {
    var fd = new FormData();
    fd.append("file", d.file);
    fd.append("module", d.module);
    fd.append("mapping", JSON.stringify(mapping || {}));
    return SC.api(path, { method: "POST", body: fd });
  }
  return SC.api(path, {
    method: "POST",
    body: { module: d.module, headers: d.headers, rows: d.rows, mapping: mapping }
  });
};

SC.validateImportDraft = function () {
  var d = SC._importDraft;
  if (!d || !d.rows || !d.rows.length) {
    SC.toast("Upload a file first", true);
    return;
  }
  SC.postImport("import/preview").then(function (data) {
    d.result = data;
    if (data.mapping) d.mapping = data.mapping;
    SC.renderImportWizard();
    var s = data.summary || {};
    if ((s.valid || 0) <= 0) SC.toast("No valid rows to import", true);
  }).catch(function (err) {
    SC.toast((err && err.message) || "Validation failed", true);
  });
};

SC.commitImportDraft = function () {
  var d = SC._importDraft;
  if (!d || !d.result || !d.result.summary || (d.result.summary.valid || 0) <= 0) {
    SC.toast("Validate the file first", true);
    return;
  }
  SC.postImport("import/commit").then(function (data) {
    d.result = data;
    var imported = (data.summary && data.summary.imported) || 0;
    SC.renderImportWizard();
    if (imported > 0) {
      (data.created || []).forEach(function (row) {
        if (d.spec.listKey) SC.mergeImportedRow(d.spec.listKey, row);
      });
      if (d.spec.listKey && typeof SC.invalidateList === "function") SC.invalidateList(d.spec.listKey);
      SC.toast("Imported " + imported + " " + d.spec.label.toLowerCase());
    } else {
      SC.toast("No rows were imported", true);
    }
  }).catch(function (err) {
    SC.toast((err && err.message) || "Import failed", true);
  });
};

SC.downloadImportErrorReport = function () {
  var d = SC._importDraft;
  var errors = (d && d.result && d.result.errors) || [];
  if (!errors.length) {
    SC.toast("No errors to download", true);
    return;
  }
  SC.downloadCsv((d.module || "import") + "-errors.csv", ["line", "status", "message"], errors.map(function (e) {
    return [e.line, e.status, e.message];
  }));
};

SC.downloadModuleImportTemplate = function (kind) {
  kind = SC.normalizeImportModule(kind || SC.listModuleKey());
  var spec = SC.listIoSpec(kind);
  var headers = (spec && spec.templateHeaders) || (spec && spec.headers) || ["name", "email", "phone"];
  SC.downloadCsv((spec && spec.filename ? spec.filename : "sales-" + kind) + "-template.csv", headers, []);
};

SC.mergeImportedRow = function (listKey, row) {
  if (!window.SC_DATA) return;
  var arr = SC_DATA[listKey];
  if (!Array.isArray(arr)) {
    SC_DATA[listKey] = [row];
    return;
  }
  var idx = -1;
  for (var i = 0; i < arr.length; i++) {
    if (String(arr[i].id) === String(row.id)) { idx = i; break; }
  }
  if (idx >= 0) arr[idx] = Object.assign({}, arr[idx], row);
  else arr.unshift(row);
  if (typeof SC.upsertItem === "function") SC.upsertItem(listKey, row);
};

SC.commitImportFile = function () {
  if (typeof SC.commitImportDraft === "function") SC.commitImportDraft();
};
