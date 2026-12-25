/* Native CRM workspace pages for the EFACTOR Sales shell.
   CRM leads are distinct from Sales inquiries until an explicit Send to Sales handoff.
   Accounts remain separate from Sales customers. */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.crmLeadsList = function () {
  return (SC_DATA.crmLeads || SC_DATA.leads || []).slice();
};

SC.crmLeadById = function (id) {
  return SC.crmLeadsList().find(function (l) {
    return String(l.id) === String(id) || String(l.numeric_id) === String(id);
  }) || null;
};

SC.pages.crmPlaceholder = function (title, message) {
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#", label: title }]) +
    SC.pageHead(title, "Configuration placeholder — not a live feature.") +
    '<div class="card"><div class="card-b">' +
    '<p class="page-sub" style="margin:0 0 8px">Status: <span class="chip chip-warn">Not configured</span></p>' +
    "<p>" + SC.esc(message || "This area is reserved for a future integration.") + "</p>" +
    '<p class="page-sub">No demo records are shown here.</p></div></div>';
};

SC.crmLeadStatuses = [
  "New", "Assigned", "Contacted", "Needs Assessment", "Demo Scheduled", "Demo Completed",
  "Qualified", "Unqualified", "Converted"
];
SC.crmTemperatures = ["Hot", "Warm", "Cold", "Dead"];

SC.crmLeadColumnsDefault = [
  "id", "name", "company", "mobile", "email", "industry", "source", "campaign", "product",
  "territory", "owner", "contacted", "contact_status", "score", "temperature", "status", "last", "next", "created", "action"
];

SC.crmLeadColumnLabels = {
  id: "Lead ID", name: "Lead Name", company: "Company", mobile: "Phone", phone: "Phone", email: "Email",
  qualification: "Qualification", opportunity_stage: "Opportunity Stage",
  industry: "Industry",
  source: "Source", campaign: "Campaign", product: "Product Interest", territory: "Territory",
  owner: "Owner", contacted: "Contacted By", contact_status: "Contact Status", score: "Lead Score", temperature: "Temperature", status: "Status",
  last: "Last Activity", next: "Next Follow-up", created: "Created Date", action: "Action"
};

SC.leadStatusNorm = function (l) {
  var s = String((l && l.status) || "");
  if (/sent\s*to\s*sales|converted/i.test(s)) return "Converted";
  if (/final\s*qualified|^qualified$/i.test(s)) return "Qualified";
  if (/nurture|not\s*interested|disqualif|unqualified/i.test(s)) return "Unqualified";
  if (/new\s*lead|^new$/i.test(s)) return "New";
  if (/need\s*assessment|needs\s*assessment/i.test(s)) return "Needs Assessment";
  if (/demo\s*sched/i.test(s)) return "Demo Scheduled";
  if (/demo\s*comp/i.test(s)) return "Demo Completed";
  if (/attempt/i.test(s)) return "Contacted";
  return s || "New";
};

SC.tempChip = function (t) {
  t = t || "Cold";
  var cls = /hot/i.test(t) ? "chip-danger" : /warm/i.test(t) ? "chip-warn" : /dead/i.test(t) ? "" : "chip";
  return '<span class="chip ' + cls + '">' + SC.esc(t) + "</span>";
};

SC.filteredCrmLeads = function () {
  var list = SC.crmLeadsList().slice();
  var q = String((SC.state && SC.state.q) || "").toLowerCase();
  var st = SC.state || {};
  var hashQ = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  var filterStatus = st.crmStatus || hashQ.status || "";
  var mode = (hashQ.mode || st.crmLeadMode || "all").toLowerCase();
  var savedView = st.crmSavedView || "All Leads";

  list = list.filter(function (l) {
    var norm = SC.leadStatusNorm(l);
    if (mode === "qualified") {
      if (!/^Qualified$/i.test(norm) && !/^Converted$/i.test(norm)) return false;
    } else if (mode === "unqualified") {
      if (!/^Unqualified$/i.test(norm) && (SC.crmNurtureStatuses || []).indexOf(l.status) < 0) return false;
    } else if (mode === "pipeline" || mode === "to_qualify") {
      if (/^Qualified$/i.test(norm) || /^Converted$/i.test(norm) || /^Unqualified$/i.test(norm)) return false;
      if ((SC.crmNurtureStatuses || []).indexOf(l.status) >= 0) return false;
    }
    if (savedView === "My Open Leads") {
      var me = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.name) || "";
      var meId = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id) || 0;
      if (me && l.owner && l.owner !== me && Number(l.contacted_by || 0) !== Number(meId)) return false;
      if (/^Qualified$/i.test(norm) || /^Converted$/i.test(norm) || /^Unqualified$/i.test(norm)) return false;
    }
    var queue = (hashQ.queue || st.crmLeadQueue || "").toLowerCase();
    if (!queue && typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser()) queue = "mine";
    if (queue === "available" && (l.contacted_by || l.is_available === false)) return false;
    if (queue === "mine") {
      var uid = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id) || 0;
      if (Number(l.contacted_by || 0) !== Number(uid) && Number(l.owner_user_id || 0) !== Number(uid)) return false;
    }
    if (savedView === "Hot Leads" && !/hot/i.test(String(l.temperature || ""))) return false;
    if (savedView === "Follow-ups Due" && !(l.follow_up_due || l.overdue_follow_up || l.next_follow_up)) return false;
    if (savedView === "Converted" && !/^Converted$/i.test(norm)) return false;
    if (typeof SC.scopeMatch === "function" && !SC.scopeMatch(l)) return false;
    if (filterStatus && norm !== filterStatus) return false;
    if (st.crmTemp && l.temperature !== st.crmTemp) return false;
    if (q) {
      var blob = [l.id, l.contact, l.company, l.phone, l.email, l.source, l.product, l.owner].join(" ").toLowerCase();
      if (blob.indexOf(q) < 0) return false;
    }
    return true;
  });
  var sort = st.crmSort || "created_desc";
  list.sort(function (a, b) {
    if (sort === "score_desc") return (b.lead_score || 0) - (a.lead_score || 0);
    if (sort === "name_asc") return String(a.contact || "").localeCompare(String(b.contact || ""));
    if (sort === "status") return SC.leadStatusNorm(a).localeCompare(SC.leadStatusNorm(b));
    return String(b.created_time || b.created || "").localeCompare(String(a.created_time || a.created || ""));
  });
  return list;
};

SC.visibleCrmLeadCols = function () {
  var extra = typeof SC.crmCustomFields === "function" ? SC.crmCustomFields() : [];
  extra.forEach(function (f) {
    SC.crmLeadColumnLabels[f.field_key] = f.label || f.field_key;
  });
  if (typeof SC.tableVisibleKeys === "function") {
    var keys = SC.tableVisibleKeys("crm.leads");
    if (keys && keys.length) return keys;
  }
  return ["name", "company", "source", "status", "owner", "last"];
};

SC.isOwnScopeUser = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  if (boot.is_admin || boot.actual_is_admin) return false;
  return String(boot.access_scope || "").toLowerCase() === "own";
};

SC.salespersonDesk = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  var dash = (SC.state && SC.state.crmDashboard) || {};
  var pack = dash.salesperson || null;
  if (!pack && !(SC.state && SC.state._spDeskLoading)) {
    SC.state = SC.state || {};
    SC.state._spDeskLoading = true;
    var loader = typeof SC.crmApi === "function" ? SC.crmApi : SC.api;
    if (loader) {
      loader("dashboard").then(function (data) {
        SC.state.crmDashboard = data || {};
        if (!SC.state.crmDashboard.salesperson) {
          SC.state.crmDashboard.salesperson = { error: "Your work list did not load." };
        }
        SC.state.loadedLists = SC.state.loadedLists || {};
        SC.state.loadedLists.crmDashboard = true;
        SC.state._spDeskLoading = false;
        SC.route();
      }).catch(function (err) {
        SC.state._spDeskLoading = false;
        SC.state.crmDashboard = { salesperson: { error: (err && err.message) || "Could not load your work." } };
        SC.route();
      });
    }
  }
  if (!pack) {
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/dashboard", label: "My work" }]) +
      SC.pageHead("My work", "Loading your leads, tasks and targets…") +
      '<div class="card"><div class="card-b page-sub">Fetching the records owned by you.</div></div>';
  }
  if (pack.error) {
    return SC.pageHead("My work", pack.error);
  }
  var metrics = pack.metrics || {};
  var k = pack.kpis || {};
  function kpiNum(key, fallback) {
    return k[key] != null ? Number(k[key]) : fallback;
  }
  function todayCard(label, block, href, money) {
    var actual = block ? Number(block.actual || 0) : 0;
    var target = block ? Number(block.target || 0) : 0;
    var shown = money ? SC.inr(actual) : String(actual);
    var delta = target > 0 ? ("Target " + (money ? SC.inr(target) : String(target))) : "";
    return SC.kpi(label, shown, href, delta);
  }
  var leads = pack.leads || [];
  var openLeads = pack.open_leads || [];
  var opps = pack.opportunities || [];
  var tasks = pack.tasks || [];
  var follow = pack.followups || {};
  var work = (follow.overdue || []).concat(follow.today || []).concat(follow.upcoming || []);
  function when(value) { return value ? SC.esc(String(value).replace("T", " ").slice(0, 16)) : "Not scheduled"; }
  var recordLinks = [
    ["#crm/leads?queue=mine", "Leads"],
    ["#crm/opportunities", "Opportunities"],
    ["#sales/inquiries", "Inquiries"],
    ["#sales/quotations", "Quotations"],
    ["#sales/invoices", "Invoices"],
    ["#sales/deliveries", "Package tracking"],
    ["#sales/tasks?view=mine", "Tasks from manager"]
  ];
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/dashboard", label: "My work" }]) +
    SC.pageHead("My work", (pack.role || "Sales Executive") + (pack.email ? " · " + pack.email : "") + " · only records owned by " + (pack.name || "you")) +
    '<div class="grid g-5 crm-kpi-grid" style="margin-bottom:14px">' +
      SC.kpi("My leads", String(kpiNum("leads", leads.length)), "#crm/leads?queue=mine") +
      SC.kpi("Open leads", String(kpiNum("open_leads", openLeads.length)), "#crm/leads?queue=mine") +
      SC.kpi("Qualified leads", String(kpiNum("qualified_leads", 0)), "#crm/leads?status=Qualified") +
      SC.kpi("Opportunities", String(kpiNum("opportunities", opps.length)), "#crm/opportunities") +
      SC.kpi("Open opportunities", String(kpiNum("open_opportunities", 0)), "#crm/opportunities") +
      SC.kpi("Pipeline value", SC.inr(kpiNum("pipeline_value", 0)), "#crm/opportunities") +
      SC.kpi("Won revenue", SC.inr(kpiNum("won_revenue", 0)), "#crm/opportunities") +
      SC.kpi("Lead conversion", kpiNum("conversion_pct", 0) + "%", "#crm/leads?status=Converted") +
      SC.kpi("Open inquiries", String(kpiNum("inquiries", 0)), "#sales/inquiries") +
      SC.kpi("Open quotations", String(kpiNum("open_quotations", 0)), "#sales/quotations") +
      SC.kpi("Sales orders", String(kpiNum("orders", 0)), "#sales/orders") +
      SC.kpi("Outstanding invoices", SC.inr(kpiNum("outstanding", 0)), "#sales/invoices") +
      SC.kpi("Packages in progress", String(kpiNum("packages", 0)), "#sales/deliveries") +
      SC.kpi("Tasks from manager", String(kpiNum("tasks", tasks.length)), "#sales/tasks?view=mine") +
      SC.kpi("Follow-ups due", String(kpiNum("followups_due", (follow.today || []).length)), "#crm/activities") +
      SC.kpi("Overdue follow-ups", String(kpiNum("followups_overdue", (follow.overdue || []).length)), "#crm/activities") +
      todayCard("Contacts today", metrics.lead_contacts, "#crm/leads?queue=mine", false) +
      todayCard("Follow-ups today", metrics.followups, "#crm/activities", false) +
      todayCard("Revenue today", metrics.revenue, "#sales/invoices", true) +
    "</div>" +
    '<div class="card" style="margin-bottom:12px"><div class="card-h">Your records</div><div class="card-b" style="display:flex;flex-wrap:wrap;gap:8px">' +
      recordLinks.map(function (p) { return '<a class="btn btn-sm" href="' + p[0] + '">' + p[1] + "</a>"; }).join("") +
    "</div></div>" +
    '<div class="grid g-2" style="margin-bottom:12px">' +
      '<div class="card"><div class="card-h">All leads you own <a class="btn btn-sm" href="#crm/leads?queue=mine">Leads page</a></div><div class="card-b">' +
        (openLeads.length
          ? SC.table(["Lead", "Company", "Status", "Next follow-up"], openLeads.map(function (l) {
              return { cells: [
                '<a href="#crm/leads/' + l.id + '">' + SC.esc(l.lead_no || l.name || ("#" + l.id)) + "</a>",
                SC.esc(l.company || l.name || "—"),
                SC.esc(l.status || "—"),
                when(l.next_follow_up_at)
              ]};
            }))
          : '<p class="page-sub">No open lead is waiting on you.</p>') +
        (work.length
          ? '<div style="margin-top:12px">' + SC.table(["Follow-up", "When", "Status"], work.slice(0, 12).map(function (a) {
              return { cells: [
                SC.esc(a.subject || a.title || a.related_label || "Follow-up"),
                when(a.due_at || a.followup_at || a.scheduled_at),
                SC.esc(a.status || "Open")
              ]};
            })) + "</div>"
          : "") +
      "</div></div>" +
      '<div class="card"><div class="card-h">Tasks assigned by a manager</div><div class="card-b">' +
        (tasks.length
          ? SC.table(["Task", "From", "Due", "Status"], tasks.map(function (t) {
              return { cells: [
                '<a href="#sales/tasks">' + SC.esc(t.title || t.task_no || ("Task " + t.id)) + "</a>",
                SC.esc(t.assigned_by_name || "Manager"),
                when(t.due_at),
                SC.esc(t.status_display || t.status || "Assigned")
              ]};
            }))
          : '<p class="page-sub">No manager has assigned a task to you yet. <a href="#sales/tasks?view=mine">Open tasks from your manager</a> to see them when they are assigned. Your open leads stay on the leads page.</p>') +
      "</div></div>" +
    "</div>" +
    '<div class="card" style="margin-bottom:12px"><div class="card-h">My leads <a class="btn btn-sm" href="#crm/leads">Open leads</a></div><div class="card-b">' +
      (leads.length
        ? SC.table(["Lead", "Name", "Company", "Status", "Last activity"], leads.map(function (l) {
            return { cells: [
              '<a href="#crm/leads/' + l.id + '">' + SC.esc(l.lead_no || ("#" + l.id)) + "</a>",
              SC.esc(l.name || "—"),
              SC.esc(l.company || "—"),
              SC.esc(l.status || "—"),
              when(l.last_activity_at)
            ]};
          }))
        : '<p class="page-sub">No lead is owned by you.</p>') +
    "</div></div>" +
    '<div class="card"><div class="card-h">My opportunities</div><div class="card-b">' +
      (opps.length
        ? SC.table(["Opportunity", "Status", "Value"], opps.map(function (o) {
            return { cells: [
              '<a href="#crm/opportunities/' + o.id + '">' + SC.esc(o.name || ("#" + o.id)) + "</a>",
              SC.esc(o.status || "—"),
              SC.inr(o.value || 0)
            ]};
          }))
        : '<p class="page-sub">No opportunity is owned by you.</p>') +
    "</div></div>";
};

SC.pages.crmDashboard = function () {
  if (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser()) return SC.salespersonDesk();
  var leads = typeof SC.applyScope === "function" ? SC.applyScope(SC.crmLeadsList()) : SC.crmLeadsList();
  if (SC.state && SC.state.source && SC.state.source !== "All Sources") {
    leads = leads.filter(function (l) { return String(l.source || "").trim() === String(SC.state.source).trim(); });
  }
  if (SC.state && SC.state.salesType && SC.state.salesType !== "All Sales") {
    leads = leads.filter(function (l) {
      var t = String(l.sales_type || l.type || l.salesType || "").trim();
      return t === SC.state.salesType;
    });
  }
  var mock = typeof SC.useMockJourney === "function" && SC.useMockJourney();
  var k = (mock && SC_DATA.crmKpis) ? SC_DATA.crmKpis : null;
  var trendMode = (SC.state && SC.state.crmTrendMode) || "daily";

  function countStatus(re) {
    return leads.filter(function (l) { return re.test(SC.leadStatusNorm(l)); }).length;
  }
  var total = k ? k.total : leads.length;
  var newN = k ? k.newLeads : countStatus(/^New$/i);
  var contactedN = k ? k.contacted : leads.filter(function (l) {
    return /Contacted|Needs Assessment|Need Assessment|Qualification|Qualified|Converted/i.test(SC.leadStatusNorm(l));
  }).length;
  var qualifiedN = k ? k.qualified : countStatus(/^Qualified$/i);
  var unqualN = k ? k.unqualified : countStatus(/Unqualified|Lost/i);
  var convertedN = k ? k.converted : countStatus(/^Converted$/i) || leads.filter(function (l) { return l.handed_to_sales; }).length;
  var convPct = k ? k.conversionPct : (total ? Math.round((convertedN / total) * 100) : 0);
  var followN = k ? k.followUps : leads.filter(function (l) { return l.follow_up_due; }).length;
  var overdueN = k ? k.overdue : leads.filter(function (l) { return l.overdue_follow_up; }).length;
  var responseN = k ? k.response : "1.8h";

  // Live mode: always derive sources from leads (or normalize API payload). Mock-only uses seed chart.
  function buildSourceRows() {
    var counts = {};
    leads.forEach(function (l) {
      var s = String(l.source || "").trim() || "Unknown";
      counts[s] = (counts[s] || 0) + 1;
    });
    var fromLeads = Object.keys(counts).map(function (name) {
      return { name: name, v: counts[name] };
    }).sort(function (a, b) { return b.v - a.v; }).slice(0, 12);
    if (fromLeads.length) return fromLeads;

    var api = [];
    if (SC.state && SC.state.crmDashboard) {
      api = SC.state.crmDashboard.top_lead_sources || SC.state.crmDashboard.sources || [];
    }
    if ((!api || !api.length) && SC_DATA.crmSources && SC_DATA.crmSources.length) {
      api = SC_DATA.crmSources;
    }
    return (api || []).map(function (s) {
      return {
        name: s.name || s.source || "—",
        v: Number(s.v != null ? s.v : (s.leads != null ? s.leads : 0)) || 0
      };
    }).filter(function (s) { return s.v > 0; }).slice(0, 12);
  }
  var sourceRows = mock && SC_DATA.crmSources && SC_DATA.crmSources.length && !leads.length
    ? SC_DATA.crmSources
    : buildSourceRows();
  var funnel = (mock && SC_DATA.crmFunnel && !leads.length) ? SC_DATA.crmFunnel : [
    { stage: "New", value: newN },
    { stage: "Assigned", value: countStatus(/Assigned/i) },
    { stage: "Contacted", value: countStatus(/Contacted/i) },
    { stage: "Needs Assessment", value: countStatus(/Needs? Assessment/i) },
    { stage: "Qualified", value: qualifiedN },
    { stage: "Converted", value: convertedN }
  ];
  var trend = ((SC_DATA.crmTrend || {})[trendMode]) || SC_DATA.trend || [];
  if (!mock && (!trend || !trend.length) && SC.state && SC.state.crmDashboard && SC.state.crmDashboard.trend) {
    trend = SC.state.crmDashboard.trend[trendMode] || SC.state.crmDashboard.trend || [];
  }

  var owners = {};
  leads.forEach(function (l) {
    var o = l.owner || "Unassigned";
    if (!owners[o]) owners[o] = { name: o, assigned: 0, contacted: 0, qualified: 0, converted: 0 };
    owners[o].assigned++;
    var st = SC.leadStatusNorm(l);
    if (/Contacted|Needs Assessment|Need Assessment|Qualification|Qualified|Converted/i.test(st)) owners[o].contacted++;
    if (/^Qualified$/i.test(st)) owners[o].qualified++;
    if (/^Converted$/i.test(st) || l.handed_to_sales) owners[o].converted++;
  });
  var ownerRows = Object.keys(owners).map(function (k) {
    var r = owners[k];
    var pct = r.assigned ? Math.round((r.converted / r.assigned) * 100) : 0;
    return { cells: [
      SC.esc(r.name), String(r.assigned), String(r.contacted), String(r.qualified),
      String(r.converted), pct + "%"
    ]};
  });

  var recent = leads.slice().sort(function (a, b) {
    return String(b.created_time || b.created || "").localeCompare(String(a.created_time || a.created || ""));
  }).slice(0, 8);

  var acts = (SC_DATA.activities || []).filter(function (a) {
    return /call|meeting|task|follow/i.test(String(a.type || a.name || ""));
  }).slice(0, 8);

  var sourceNames = typeof SC.scopeCollect === "function" ? SC.scopeCollect("source") : (typeof SC.crmSourceNames === "function" ? SC.crmSourceNames() : []);
  if (sourceNames.length && SC.state.source && SC.state.source !== "All Sources" && sourceNames.indexOf(SC.state.source) < 0) SC.state.source = "All Sources";
  var sourceFilter = '<select class="select" data-source><option' + (SC.state.source === "All Sources" ? " selected" : "") + ">All Sources</option>" +
    sourceNames.map(function (s) {
      return '<option' + (SC.state.source === s ? " selected" : "") + ">" + SC.esc(s) + "</option>";
    }).join("") + "</select>";
  var typeSel = '<div class="toolbar-spacer"></div>' + (typeof SC.salesTypeSelect === "function" ? SC.salesTypeSelect() : "");

  var dash = (SC.state && SC.state.crmDashboard) || {};
  var pipe = dash.pipeline || {};
  var oppsLoaded = SC.state && SC.state.loadedLists && SC.state.loadedLists.crmOpportunities;
  var opps = oppsLoaded ? (typeof SC.applyScope === "function" ? SC.applyScope(SC_DATA.crmOpportunities || []) : (SC_DATA.crmOpportunities || [])) : null;
  if (opps && SC.state && SC.state.salesType && SC.state.salesType !== "All Sales") {
    opps = opps.filter(function (o) {
      return String(o.sales_type || o.type || o.salesType || "").trim() === SC.state.salesType;
    });
  }
  var openList = opps ? opps.filter(function (o) { return !/won|lost/i.test(String(o.status || o.stage || "")); }) : [];
  var wonList = opps ? opps.filter(function (o) { return /won/i.test(String(o.status || o.stage || "")); }) : [];
  var lostList = opps ? opps.filter(function (o) { return /lost/i.test(String(o.status || o.stage || "")); }) : [];
  function oppAmount(o) { return Number(o.amount || o.expected_value || o.offer || 0) || 0; }
  var openOpps = opps ? openList.length : (pipe.open_opportunities || 0);
  var pipeVal = opps ? openList.reduce(function (s, o) { return s + oppAmount(o); }, 0) : (pipe.pipeline_value || 0);
  var weighted = opps ? openList.reduce(function (s, o) { return s + (oppAmount(o) * (Number(o.prob || o.probability || 0) / 100)); }, 0) : (pipe.weighted_pipeline || 0);
  var wonRev = opps ? wonList.reduce(function (s, o) { return s + oppAmount(o); }, 0) : (pipe.won_revenue || 0);
  var lostRev = opps ? lostList.reduce(function (s, o) { return s + oppAmount(o); }, 0) : (pipe.lost_revenue || 0);
  var nowMonth = new Date().getMonth();
  var closingN = opps ? openList.filter(function (o) {
    var d = SC.recordWhen ? SC.recordWhen({ created: o.close || o.expected_close || "" }) : null;
    return d && d.getMonth() === nowMonth;
  }).length : (pipe.closing_this_month || 0);
  var salesReady = opps ? openList.filter(function (o) { return /sales ready/i.test(String(o.readiness || o.sales_status || o.sales_status_label || "")); }).reduce(function (s, o) { return s + oppAmount(o); }, 0) : (pipe.sales_ready_value || 0);
  var handed = opps ? opps.filter(function (o) { return o.handoff || o.sales_handoff_id || /accepted|handed/i.test(String(o.sales_status || o.sales_status_label || "")); }).reduce(function (s, o) { return s + oppAmount(o); }, 0) : (pipe.handed_to_sales_value || 0);

  var kpiCards = {
    "kpi:total_leads": SC.kpi("Total Leads", String(total), "#crm/leads"),
    "kpi:new_leads": SC.kpi("New Leads", String(newN), "#crm/leads?status=New"),
    "kpi:qualified": SC.kpi("Qualified Leads", String(qualifiedN), "#crm/leads?status=Qualified"),
    "kpi:open_opps": SC.kpi("Open Opportunities", String(openOpps), "#crm/opportunities"),
    "kpi:pipeline": SC.kpi("CRM Pipeline", SC.inr(pipeVal), "#crm/opportunities"),
    "kpi:sales_ready": SC.kpi("Sales Ready", SC.inr(salesReady), "#crm/opportunities"),
    "kpi:handed": SC.kpi("Handed to Sales", SC.inr(handed), "#crm/handoffs"),
    "kpi:weighted": SC.kpi("Weighted Pipeline", SC.inr(Math.round(weighted)), "#crm/opportunities"),
    "kpi:won_rev": SC.kpi("Actual Won Revenue", SC.inr(opps ? wonRev : (pipe.actual_won_revenue != null ? pipe.actual_won_revenue : wonRev)), "#crm/opportunities"),
    "kpi:lost_rev": SC.kpi("Lost Revenue", SC.inr(lostRev), "#crm/opportunities"),
    "kpi:conversion": SC.kpi("Lead Conversion %", convPct + "%", "#crm/leads?status=Converted"),
    "kpi:followups": SC.kpi("Follow-ups Due", String(followN), "#crm/activities"),
    "kpi:overdue_fu": SC.kpi("Overdue Follow-ups", String(overdueN), "#crm/activities"),
    "kpi:closing": SC.kpi("Closing this month", String(closingN), "#crm/opportunities")
  };
  var sourceHtml = '<a class="card card-lift" href="#crm/sources"><div class="card-h">Leads by Source</div><div class="card-b">' +
        (sourceRows.length
          ? SC.barChart(sourceRows, "v", "name")
          : '<div class="empty-inline">No source data yet — leads will appear here by source.</div>') +
      "</div></a>";
  var funnelHtml = '<a class="card card-lift" href="#crm/leads"><div class="card-h">Lead Funnel</div><div class="card-b">' +
        SC.funnelChart(funnel) + "</div></a>";
  var trendHtml = '<div class="card card-lift"><div class="card-h">Lead Trend' +
        '<span style="display:flex;gap:4px">' +
        ["daily", "weekly", "monthly"].map(function (m) {
          return '<button type="button" class="btn btn-sm' + (trendMode === m ? " btn-primary" : "") +
            '" data-action="crm-trend-mode" data-mode="' + m + '">' + m.charAt(0).toUpperCase() + m.slice(1) + "</button>";
        }).join("") + "</span></div><div class=\"card-b\">" +
        (trend && trend.length ? SC.barChart(trend, "v", "label") : '<div class="empty-inline">Trend will populate as leads are created.</div>') +
      "</div></div>";
  var ownersHtml = '<div class="card card-lift"><div class="card-h">Lead Owner Performance <a class="btn btn-sm" href="#crm/leads">Open leads</a></div><div class="card-b">' +
        (ownerRows.length
          ? SC.table(["Employee", "Assigned", "Contacted", "Qualified", "Converted", "Conversion %"], ownerRows)
          : '<p class="page-sub">No owner data.</p>') +
      "</div></div>";
  var recentHtml = '<div class="card card-lift"><div class="card-h">Recent Leads <a class="btn btn-sm" href="#crm/leads">View all</a></div><div class="card-b">' +
        (recent.length
          ? SC.table(["Lead", "Company", "Phone", "Source", "Product Interest", "Owner", "Status", "Score", "Created"], recent.map(function (l) {
              return { cells: [
                '<a href="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.contact || l.id) + "</a>",
                SC.esc(l.company), SC.esc(l.phone), SC.esc(l.source), SC.esc(l.product),
                SC.esc(l.owner), SC.statusChip(SC.leadStatusNorm(l)), String(l.lead_score || "—"),
                SC.esc(l.created_time || l.created || "")
              ]};
            }))
          : '<div class="empty-inline">No recent leads.</div>') +
      "</div></div>";
  var actsHtml = '<div class="card card-lift"><div class="card-h">Upcoming Activities <a class="btn btn-sm" href="#crm/activities">View all</a></div><div class="card-b">' +
        (acts.length
          ? SC.table(["Activity", "Type", "Related", "Due", "Owner"], acts.map(function (a) {
              return { cells: [
                SC.esc(a.name || a.subject || "—"),
                SC.esc(a.type || "—"),
                SC.esc(a.related || a.related_name || "—"),
                SC.esc(a.due || a.due_at || "—"),
                SC.esc(a.owner || "—")
              ]};
            }))
          : (mock
            ? SC.table(["Activity", "Type", "Related", "Due", "Owner"], [
                { cells: ["Follow-up — BrightForge", "Follow-up", '<a href="#crm/leads/L-2026-0606">L-2026-0606</a>', "Today 15:30", "Vikram Shah"] },
                { cells: ["Call — Metro Pack", "Call", '<a href="#crm/leads/L-2026-0607">L-2026-0607</a>', "Overdue", "Anjali Mehta"] }
              ])
            : '<div class="empty-inline">No upcoming activities.</div>')) +
      "</div></div>";
  var map = Object.assign({}, kpiCards, { source: sourceHtml, funnel: funnelHtml, trend: trendHtml, owners: ownersHtml, recent: recentHtml, activities: actsHtml });
  var assembled = (SC.dashLayoutFor("crm").widgets || []).map(function (w) {
    var inner = String(w.id || "").indexOf("report:") === 0 ? SC.reportWidgetHtml("crm", w) : (map[w.id] || "");
    if (!inner) return "";
    return SC.dashWrap("crm", w, inner);
  });
  return SC.crumbs([
      { href: "#home", label: "Home" },
      { href: "#crm/dashboard", label: "CRM" },
      { href: "#crm/dashboard", label: "Dashboard" }
    ]) +
    SC.pageHead("CRM Dashboard", "Capture · qualify · convert. Customize widgets for your role. Figures come from your CRM database.", SC.dashToolbar("crm")) +
    SC.filtersBar(sourceFilter + typeSel) +
    SC.dashBoard("crm", assembled) +
    (typeof SC.roleWorkspaceHtml === "function" ? SC.roleWorkspaceHtml(dash.role_workspace, false) : "");
};

SC.pages.crmLeads = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  if (h.q && h.q.status) SC.state.crmStatus = h.q.status;
  var view = (h.q && h.q.view) || SC.state.crmLeadView || "list";
  SC.state.crmLeadView = view;
  var mode = ((h.q && h.q.mode) || SC.state.crmLeadMode || "all").toLowerCase();
  SC.state.crmLeadMode = mode;
  var leads = SC.filteredCrmLeads();
  var allLeads = SC.crmLeadsList();
  var cols = SC.visibleCrmLeadCols();
  var savedView = SC.state.crmSavedView || "All Leads";

  var nAll = allLeads.length;
  var nPipe = allLeads.filter(function (l) {
    var n = SC.leadStatusNorm(l);
    return !/^Qualified$/i.test(n) && !/^Converted$/i.test(n) && !/^Unqualified$/i.test(n)
      && (SC.crmNurtureStatuses || []).indexOf(l.status) < 0;
  }).length;
  var nQual = allLeads.filter(function (l) {
    var n = SC.leadStatusNorm(l);
    return /^Qualified$/i.test(n) || /^Converted$/i.test(n);
  }).length;
  var nUnqual = allLeads.filter(function (l) {
    var n = SC.leadStatusNorm(l);
    return /^Unqualified$/i.test(n) || (SC.crmNurtureStatuses || []).indexOf(l.status) >= 0;
  }).length;

  function modeHref(m) {
    var parts = ["view=" + encodeURIComponent(view)];
    if (m && m !== "all") parts.push("mode=" + encodeURIComponent(m));
    return "#crm/leads?" + parts.join("&");
  }

  var modeBar =
    (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
    '<div class="seg crm-lead-modes" style="margin-bottom:10px;flex-wrap:wrap">' +
      '<a class="seg-btn' + (mode === "all" ? " selected" : "") + '" href="' + modeHref("all") + '"><strong>All</strong> <span class="chip">' + nAll + "</span></a>" +
      '<a class="seg-btn' + (mode === "pipeline" || mode === "to_qualify" ? " selected" : "") + '" href="' + modeHref("pipeline") + '"><strong>To Qualify</strong> <span class="chip">' + nPipe + "</span></a>" +
      '<a class="seg-btn' + (mode === "qualified" ? " selected" : "") + '" href="' + modeHref("qualified") + '"><strong>Qualified</strong> <span class="chip">' + nQual + "</span></a>" +
      '<a class="seg-btn' + (mode === "unqualified" ? " selected" : "") + '" href="' + modeHref("unqualified") + '"><strong>Unqualified</strong> <span class="chip">' + nUnqual + "</span></a>" +
      '<a class="seg-btn' + ((h.q && h.q.queue === "available") ? " selected" : "") + '" href="#crm/leads?queue=available"><strong>Available</strong></a>' +
      '<a class="seg-btn' + ((h.q && h.q.queue === "mine") ? " selected" : "") + '" href="#crm/leads?queue=mine"><strong>My Leads</strong></a>' +
      '<a class="btn btn-sm" href="#crm/settings/qualification" style="margin-left:8px" title="Customise qualification criteria"><i data-lucide="sliders-horizontal"></i> Setup Lead Qualification</a>' +
    "</div>";

  var modeQs = mode !== "all" ? ("&mode=" + encodeURIComponent(mode)) : "";
  var toolbar =
    '<div class="toolbar crm-leads-toolbar">' +
      '<input class="input" data-list-q placeholder="Search leads…" value="' + SC.esc(SC.state.q || "") + '" style="min-width:180px">' +
      '<select class="select" data-crm-view-saved>' +
        (function () {
          var names = ["All Leads", "My Open Leads", "Hot Leads", "Follow-ups Due", "Converted"];
          var extra = ((SC.crmCatalog || {}).saved_views || []).map(function (v) { return v.name; });
          extra.forEach(function (n) { if (names.indexOf(n) < 0) names.push(n); });
          return names.map(function (v) {
            return '<option' + (savedView === v ? " selected" : "") + ">" + SC.esc(v) + "</option>";
          }).join("");
        })() + "</select>" +
      '<select class="select" data-crm-sort>' +
        [["created_desc", "Newest"], ["score_desc", "Score ↓"], ["name_asc", "Name A–Z"], ["status", "Status"]].map(function (o) {
          return '<option value="' + o[0] + '"' + (SC.state.crmSort === o[0] ? " selected" : "") + ">" + o[1] + "</option>";
        }).join("") + "</select>" +
      '<select class="select" data-crm-temp><option value="">All temperatures</option>' +
        SC.crmTemperatures.map(function (t) {
          return '<option' + (SC.state.crmTemp === t ? " selected" : "") + ">" + t + "</option>";
        }).join("") + "</select>" +
      '<button class="btn btn-sm" data-action="crm-adv-filters">Advanced Filters</button>' +
      '<button class="btn btn-sm" data-action="crm-col-chooser">Columns ⚙</button>' +
      '<div class="toolbar-spacer"></div>' +
      '<div class="seg">' +
        '<a class="seg-btn' + (view === "list" ? " selected" : "") + '" href="#crm/leads?view=list' + modeQs + '"><strong>List</strong></a>' +
        '<a class="seg-btn' + (view === "kanban" ? " selected" : "") + '" href="#crm/leads?view=kanban' + modeQs + '"><strong>Kanban</strong></a>' +
      "</div>" +
      ((SC.canCreateCrmLead && SC.canCreateCrmLead())
        ? '<a class="btn btn-primary btn-sm" href="#crm/leads/new">Create lead</a>'
        : '<span class="page-sub">Leads are created by field staff from Field Work.</span>') +
      SC.ieButtons({ import: true }) +
    "</div>" +
    '<div class="toolbar" style="margin-top:-6px">' +
      '<button class="btn btn-sm" data-action="crm-bulk-assign">Bulk assign</button>' +
      '<button class="btn btn-sm" data-action="crm-bulk-status">Change Status</button>' +
      '<span class="page-sub" id="crmBulkHint">Select rows for bulk actions · Showing ' + leads.length + " lead(s)</span>" +
    "</div>";

  var body = "";
  if (view === "kanban") {
    body = '<div class="kanban crm-kanban" data-kanban="crm-leads">' + SC.crmLeadStatuses.map(function (st) {
      var items = leads.filter(function (l) { return SC.leadStatusNorm(l) === st; });
      return '<div class="kanban-col crm-kanban-col" data-stage="' + SC.esc(st) + '"><h4>' + SC.esc(st) + ' <span class="chip">' + items.length + "</span></h4>" +
        items.map(function (l) {
          return '<div class="k-card" draggable="true" data-kanban-kind="crm-leads" data-kanban-id="' + SC.esc(String(l.id)) + '">' +
            '<div class="linkish" data-go="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.contact || l.name || l.id) + "</div>" +
            '<div class="page-sub">' + SC.esc(l.company || l.company_name || "") + "</div>" +
            '<div class="k-meta">' + SC.tempChip(l.temperature) + "<span>" + SC.esc(l.owner || "") + "</span></div>" +
            '<div class="page-sub">' + SC.esc(l.source) + " · Score " + (l.lead_score || "—") + "</div></div>";
        }).join("") + "</div>";
    }).join("") + "</div>";
  } else {
    var headers = cols.map(function (c) {
      return (typeof SC.tableColumnLabel === "function" && SC.tableColumnLabel("crm.leads", c)) || SC.crmLeadColumnLabels[c] || c;
    });
    var rows = leads.map(function (l) {
      var map = {
        id: '<a href="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.id) + "</a>",
        name: '<a href="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.contact || l.name || "—") + "</a>" +
          (l.social_form && (l.social_form.message || (l.social_form.name && l.social_form.name !== l.contact))
            ? '<div class="page-sub">' + SC.esc((l.latest_source || "Form") + (l.social_form.name && l.social_form.name !== l.contact ? " · " + l.social_form.name : "") + (l.social_form.message ? " · " + l.social_form.message : "")) + "</div>"
            : ""),
        company: SC.esc(l.company || l.company_name || "—"),
        industry: SC.esc(l.industry || "—"),
        mobile: SC.esc(l.phone),
        phone: SC.esc(l.phone),
        email: SC.esc(l.email),
        qualification: SC.esc(l.qualification_status || l.qualification || "—"),
        opportunity_stage: SC.esc(l.opportunity_stage || l.opp_stage || "—"),
        source: SC.esc(l.source) + (l.latest_source && l.latest_source !== l.source ? '<div class="page-sub">Latest ' + SC.esc(l.latest_source) + "</div>" : ""),
        campaign: SC.esc(l.campaign || "—"),
        product: SC.esc(l.product),
        territory: SC.esc(l.territory),
        owner: SC.esc(l.owner || (Number(l.owner_user_id || 0) > 0 ? "" : "Unassigned") || "—"),
        contacted: l.contacted_by_name
          ? (SC.esc(l.contacted_by_name) + (l.contacted_at ? "<div class=\"page-sub\">" + SC.esc(l.contacted_at) + "</div>" : ""))
          : (l.is_available === false ? "—" : "Available"),
        action: ((SC.canAssignWork && SC.canAssignWork()) ? '<button class="btn btn-sm" data-action="ops-assign" data-entity="lead" data-id="' + SC.esc(String(l.id)) + '">Assign</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="lead" data-id="' + SC.esc(String(l.numeric_id || l.id)) + '" data-label="' + SC.esc(String(l.id)) + '">Task</button> ' : '') +
          ((l.is_available !== false && !l.contacted_by)
          ? '<button class="btn btn-sm btn-primary" data-action="contact-crm-lead" data-id="' + SC.esc(String(l.id)) + '">Contact this Lead</button>'
          : '<a class="btn btn-sm" href="#crm/leads/' + SC.esc(l.id) + '">View</a>'),
        score: String(l.lead_score != null ? l.lead_score : "—"),
        temperature: SC.tempChip(l.temperature),
        status: SC.statusChip(SC.leadStatusNorm(l)),
        contact_status: SC.statusChip(l.contact_status_label || l.contact_status || "Yet to Contact"),
        last: SC.esc(l.last_activity || l.last_activity_at || "—"),
        next: SC.esc(l.next_follow_up || "—"),
        created: SC.esc(l.created_time || l.created || "")
      };
      return { cells: cols.map(function (c) {
        if (map[c] != null) return map[c];
        var added = typeof SC.customColumnMeta === "function" ? SC.customColumnMeta("crm.leads", c) : null;
        if (added && typeof SC.customColumnCell === "function") return SC.customColumnCell("crm.leads", l.id, added);
        var cf = (l.custom_fields || {})[c];
        return cf != null && cf !== "" ? SC.esc(String(cf)) : "—";
      }), id: l.id };
    });
    body = leads.length
      ? SC.table(headers, rows, { check: true, widths: typeof SC.tableColumnWidths === "function" ? SC.tableColumnWidths("crm.leads", cols) : null })
      : '<div class="card"><div class="card-b page-sub">No leads in this view. Field staff can create one from <a href="#crm/field-tracking">Field Work</a>.</div></div>';
  }

  var modeLabel = mode === "qualified" ? "Qualified leads"
    : mode === "unqualified" ? "Unqualified leads"
    : (mode === "pipeline" || mode === "to_qualify") ? "Leads to qualify"
    : "All leads";

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/leads", label: "Leads" }]) +
    SC.pageHead("Leads", (SC.canAssignWork && SC.canAssignWork() ? "Team leads, including unassigned leads you can give to an employee. " : "Your assigned leads. ") + modeLabel + ".") +
    modeBar + toolbar + body;
};

SC.pages.crmLeadNew = function () {
  if (!(SC.isAdmin && SC.isAdmin()) && !(SC.canCreateCrmLead && SC.canCreateCrmLead())) {
    return SC.crumbs([{ href: "#crm/leads", label: "Leads" }]) +
      SC.pageHead("Create lead", "") +
      '<div class="card"><div class="card-b">CRM leads can only be created by field staff from <a href="#crm/field-tracking">Field Work</a>, with GPS and proof of visit.</div></div>';
  }
  return SC.crumbs([{ href: "#crm/leads", label: "Leads" }, { href: "#crm/leads/new", label: "New" }]) +
    SC.pageHead("Create CRM lead", "Stored as a CRM lead until you explicitly send it to Sales.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Company", "company", "", true) +
    SC.selectF("Industry", "industry", (typeof SC.crmIndustryOptions === "function" ? SC.crmIndustryOptions() : ["Manufacturing", "Healthcare", "IT", "Retail", "Other"]), "") +
    SC.field("GST / Tax ID", "gstin", "") +
    SC.field("Contact", "contact", "", true) +
    SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    SC.field("Product interest", "product", "") +
    SC.field("Estimated value", "budget", "") +
    SC.selectF("Source", "source", (typeof SC.crmSourceNames === "function" ? SC.crmSourceNames() : ["Website", "Referral", "Walk-in", "Manual Entry"]), "Website") +
    SC.selectF("Territory", "territory", ["West", "South", "North", "East"], "West") +
    '</div><div style="margin-top:12px;text-align:right">' +
    '<a class="btn" href="#crm/leads">Cancel</a> ' +
    '<button class="btn btn-primary" data-action="save-crm-lead">Save lead</button></div></div></div>';
};

SC.pages.crmLeadDetail = function (id) {
  var l = SC.crmLeadById(id);
  if (!l) return SC.empty("Lead not found");
  var score = typeof SC.qualScore === "function" ? SC.qualScore(l) : 0;
  var finalOk = typeof SC.isFinalQualified === "function" ? SC.isFinalQualified(l) : false;
  var nurture = (SC.crmNurtureStatuses || []).indexOf(l.status) >= 0;
  var stages = SC.crmStages || [];
  var stageIdx = stages.indexOf(l.status);
  if (stageIdx < 0 && /final\s*qualified/i.test(l.status || "")) stageIdx = stages.length - 1;
  if (stageIdx < 0 && l.handed_to_sales) stageIdx = stages.length - 1;
  var qual = l.qualification || {};
  var lid = SC.esc(String(l.id));

  var salesSync = "";
  if (l.handed_to_sales && l.sales_opportunity_id) {
    salesSync = '<div class="card" style="margin-bottom:12px"><div class="card-h">Sales progression</div><div class="card-b">' +
      '<div class="kv">' +
      "<dt>Sales Status</dt><dd>" + SC.esc(l.sales_status || l.sales_outcome || "Opportunity Created") + "</dd>" +
      "<dt>Sales Stage</dt><dd>" + SC.statusChip(l.sales_stage || "—") + "</dd>" +
      "<dt>Opportunity</dt><dd><a href=\"#sales/opportunities/" + SC.esc(l.sales_opportunity_id) + "\">" + SC.esc(l.sales_opportunity_id) + "</a></dd>" +
      "<dt>Opportunity Value</dt><dd>" + SC.inr(l.sales_value || l.budget) + "</dd>" +
      "<dt>Sales Owner</dt><dd>" + SC.esc(l.sales_owner || "—") + "</dd>" +
      (l.sales_outcome === "Deal Won" || l.customer_id
        ? "<dt>Customer</dt><dd><a href=\"#sales/customers/" + SC.esc(l.customer_id) + "\">" + SC.esc(l.customer_id) + "</a> · " + SC.esc(l.customer_name || l.company) + "</dd>"
        : "") +
      (l.sales_outcome === "Deal Lost" ? "<dt>Sales Outcome</dt><dd>" + SC.statusChip("Deal Lost") + (l.lost_reason ? " · " + SC.esc(l.lost_reason) : "") + "</dd>" : "") +
      "</div>" +
      '<div style="margin-top:10px"><a class="btn btn-primary btn-sm" href="#sales/opportunities/' + SC.esc(l.sales_opportunity_id) + '">Open Opportunity</a>' +
      (l.customer_id ? ' <a class="btn btn-sm" href="#sales/customers/' + SC.esc(l.customer_id) + '">View Customer</a>' : "") +
      "</div></div></div>";
  }

  var actions = "";
  if (!nurture && !l.handed_to_sales) {
    actions += '<button class="btn btn-sm" data-action="advance-crm-stage" data-id="' + lid + '">Advance stage</button>';
    actions += '<button class="btn btn-sm" data-action="open-crm-qualify" data-id="' + lid + '">Qualification</button>';
    actions += '<button class="btn btn-sm" data-action="crm-nurture" data-id="' + lid + '">Not interested / Nurture</button>';
    if (finalOk) {
      actions += '<button class="btn btn-primary btn-sm" data-action="create-crm-opportunity" data-id="' + lid + '">Create Opportunity</button>';
    }
  } else if (l.handed_to_sales && l.sales_opportunity_id) {
    actions += '<a class="btn btn-primary btn-sm" href="#sales/opportunities/' + SC.esc(l.sales_opportunity_id) + '">Open in Sales</a>';
  }

  var criteriaHtml = (SC.qualificationCriteria || []).map(function (c) {
    var on = !!qual[c.key];
    return '<label style="display:flex;gap:8px;align-items:center;margin:4px 0">' +
      '<input type="checkbox" data-qual-key="' + c.key + '" data-lead-id="' + lid + '"' + (on ? " checked" : "") +
      (l.handed_to_sales || nurture ? " disabled" : "") + "> " + SC.esc(c.label) + "</label>";
  }).join("");

  return SC.crumbs([{ href: "#crm/leads", label: "Leads" }, { href: "#crm/leads/" + id, label: id }]) +
    '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
    "<h1 style=\"margin:0 0 4px;font-size:20px\">" + SC.esc(l.contact || l.company) + "</h1>" +
    '<div class="page-sub">' + SC.esc(l.company) + " · " + SC.esc(l.id) + "</div>" +
    '<div class="meta-row" style="margin-top:8px">' + SC.statusChip(l.status) +
      (l.temperature ? '<span class="chip">' + SC.esc(l.temperature) + "</span>" : "") +
      '<span class="chip">Score ' + (l.lead_score || score) + "</span>" +
      (l.buying_intent ? '<span class="chip">Buying intent · ' + SC.esc(l.buying_intent) + "</span>" : "") +
      (l.handed_to_sales ? SC.statusChip("Sent to Sales") : "") +
    "</div>" +
    (stages.length
      ? '<div class="stage-rail" style="margin-top:12px">' + stages.map(function (s, i) {
          return '<div class="st' + (i < stageIdx ? " done" : i === stageIdx ? " now" : "") + '">' + s + "</div>";
        }).join("") + "</div>"
      : "") +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:12px">' + actions + "</div>" +
    "</div></div>" +
    salesSync +
    '<div class="grid g-2" style="margin-bottom:14px">' +
      '<div class="card"><div class="card-h">Lead details</div><div class="card-b"><div class="kv">' +
        "<dt>Company</dt><dd>" + SC.esc(l.company) + "</dd>" +
        "<dt>Contact</dt><dd>" + SC.esc(l.contact) + " · " + SC.esc(l.phone) + " · " + SC.esc(l.email) + "</dd>" +
        "<dt>Requirement</dt><dd>" + SC.esc(l.requirement || l.req || "—") + "</dd>" +
        "<dt>Product</dt><dd>" + SC.esc(l.product) + " × " + SC.esc(String(l.qty || "—")) + "</dd>" +
        "<dt>Estimated value</dt><dd>" + SC.inr(l.budget || l.estimated_value) + "</dd>" +
        "<dt>Source</dt><dd>" + SC.esc(l.source) + (l.campaign ? " · " + SC.esc(l.campaign) : "") + "</dd>" +
        "<dt>Owner</dt><dd>" + SC.esc(l.owner || "—") + "</dd>" +
        "<dt>Demo</dt><dd>" + SC.esc(l.demo || "—") + (l.demo_outcome ? " · " + SC.esc(l.demo_outcome) : "") + "</dd>" +
        (nurture
          ? "<dt>Outcome</dt><dd>" + SC.esc(l.nurture_outcome || l.demo_outcome || "—") + "</dd>" +
            "<dt>Next follow-up</dt><dd>" + SC.esc(l.next_follow_up || "—") + "</dd>"
          : "") +
      "</div></div></div>" +
      '<div class="card"><div class="card-h">Qualification</div><div class="card-b">' +
        '<div class="grid g-2" style="margin-bottom:10px">' +
          SC.kpi("Qualification Score", score + "%") +
          SC.kpi("Lead Status", l.status || "—") +
          SC.kpi("Buying Intent", l.buying_intent || "—") +
          SC.kpi("CRM Stage", l.qualification_status || "—") +
        "</div>" +
        "<div class=\"page-sub\" style=\"margin-bottom:6px\">Criteria (mock — toggles update score)</div>" +
        criteriaHtml +
        (!l.handed_to_sales && !nurture
          ? '<button class="btn btn-primary btn-sm" style="margin-top:10px" data-action="save-crm-qualify" data-id="' + lid + '">Save &amp; mark Final Qualified</button>'
          : "") +
      "</div></div>" +
    "</div>" +
    '<div class="card"><div class="card-h">Timeline</div><div class="card-b">' +
      (typeof SC.renderJourneyTimeline === "function" ? SC.renderJourneyTimeline(l.timeline) : "") +
    "</div></div>";
};

SC.pages.crmContacts = function () {
  var rows = (typeof SC.applyScope === "function" ? SC.applyScope(SC_DATA.crmContacts || []) : (SC_DATA.crmContacts || [])).map(function (c) {
    return { cells: [SC.esc(c.name || c.contact), SC.esc(c.account || c.company), SC.esc(c.email), SC.esc(c.phone)] };
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/contacts", label: "Contacts" }]) +
    SC.pageHead("Contacts", "People linked to CRM accounts (separate from Sales customers).") +
    (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
    (rows.length ? SC.table(["Name", "Account", "Email", "Phone"], rows)
      : '<div class="card"><div class="card-b page-sub">No contacts loaded. Contacts API returned empty, or contacts are not configured.</div></div>');
};

SC.pages.crmContactDetail = function (id) {
  return SC.empty("Contact", "Open contacts from the list. Detail view uses live API when available.");
};

SC.pages.crmAccounts = function () {
  var rows = (SC_DATA.crmAccounts || []).map(function (a) {
    return { cells: [
      '<a href="#crm/accounts/' + SC.esc(a.id) + '">' + SC.esc(a.id) + "</a>",
      SC.esc(a.name), SC.esc(a.type || "Account"), SC.esc(a.phone), SC.esc(a.email),
      a.linked_customer_id ? SC.statusChip("Linked") : "—"
    ]};
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/accounts", label: "Accounts" }]) +
    SC.pageHead("Accounts", "CRM accounts are separate from Sales customers. Link or convert with controls — never auto-merge.",
      '<a class="btn btn-primary btn-sm" href="#crm/accounts/new">New account</a>') +
    (rows.length ? SC.table(["Account", "Name", "Type", "Phone", "Email", "Sales link"], rows)
      : '<div class="card"><div class="card-b page-sub">No CRM accounts yet.</div></div>');
};

SC.pages.crmAccountNew = function () {
  return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/new", label: "New" }]) +
    SC.pageHead("New CRM account", "Creates a CRM account only — not a Sales customer.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Account name", "name", "", true) +
    SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    SC.field("GSTIN", "gst", "") +
    '</div><div style="margin-top:12px;text-align:right"><button class="btn btn-primary" data-action="save-crm-account">Save account</button></div></div></div>';
};

SC.pages.crmAccountDetail = function (id) {
  var a = (SC_DATA.crmAccounts || []).find(function (x) { return String(x.id) === String(id); });
  if (!a) return SC.empty("Account not found");
  return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/" + id, label: id }]) +
    SC.pageHead(a.name, a.id + " · CRM account") +
    '<p class="page-sub">Sales customers are a separate entity. Controlled linking will appear here when configured.</p>' +
    '<div class="kv"><dt>Name</dt><dd>' + SC.esc(a.name) + "</dd><dt>Email</dt><dd>" + SC.esc(a.email) + "</dd>" +
    "<dt>Phone</dt><dd>" + SC.esc(a.phone) + "</dd><dt>GSTIN</dt><dd>" + SC.esc(a.gst || a.gstin || "—") + "</dd></div>";
};

SC.pages.crmActivities = function () {
  var acts = (SC_DATA.activities || []).slice(0, 50);
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/activities", label: "Activities" }]) +
    SC.pageHead("CRM Activities", "Follow-ups and tasks related to CRM work.") +
    (acts.length
      ? SC.table(["Activity", "Type", "Related", "Due", "Status"], acts.map(function (a) {
          return { cells: [SC.esc(a.name), SC.esc(a.type), SC.esc(a.related), SC.esc(a.due), SC.statusChip(a.status)] };
        }))
      : '<div class="card"><div class="card-b page-sub">No activities loaded.</div></div>');
};

SC.pages.crmCommunications = function () {
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/communications", label: "Communications" }]) +
    SC.pageHead("Communications", "Email / WhatsApp inbox for CRM follow-ups.") +
    '<div class="card"><div class="card-b">' +
    '<p class="page-sub" style="margin-top:0">Status: <span class="chip chip-warn">Not configured</span> — no live inbox provider is connected.</p>' +
    '<p>You can still send system emails from Sales quotations.</p>' +
    '<div style="margin-top:12px"><a class="btn btn-primary btn-sm" href="#sales/email">Open Sales email</a></div>' +
    "</div></div>";
};

SC.pages.crmCampaigns = function () {
  var rows = (SC_DATA.crmCampaigns || []).slice();
  if (!rows.length && typeof SC.demoMode === "function" && SC.demoMode()) {
    rows = [
      { name: "IoT Spring Push", channel: "Email", status: "Draft", leads: 0 },
      { name: "IndiaMART Gateway Ads", channel: "Ads", status: "Paused", leads: 0 }
    ];
  }
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/campaigns", label: "Campaigns" }]) +
    SC.pageHead("Campaigns", "Campaign catalog for planning. Live execution requires an integration.") +
    (rows.length
      ? SC.table(["Campaign", "Channel", "Status", "Leads"], rows.map(function (c) {
          return { cells: [SC.esc(c.name), SC.esc(c.channel), SC.statusChip(c.status), String(c.leads || 0)] };
        })) + '<p class="page-sub" style="margin-top:10px">Catalog only' + (SC.demoMode() ? " (demo mode)" : "") + " — not a live sender.</p>"
      : '<div class="card"><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">Status: <span class="chip chip-warn">Not configured</span></p>' +
        "<p>Campaign management is not configured. Connect a provider in Integrations when available.</p>" +
        '<p class="page-sub">No demo campaign rows are shown outside demo mode.</p></div></div>');
};

SC.pages.crmReports = function () {
  return SC.pages.crmPlaceholder(
    "CRM Reports",
    "CRM reporting is reserved for a later phase. Use Leads, Sources, and Sales reports for now."
  );
};

SC.pages.crmSources = function (params) {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var id = params && params.id;
  if (id) {
    var d = (SC.state && SC.state.sourceDetail) || null;
    if (!d && live) return SC.empty("Loading source…");
    if (!d) {
      var fromList = (SC_DATA.crmSources || []).find(function (s) {
        return String(s.id) === String(id) || s.code === id || s.name === id;
      });
      d = fromList || { name: id, leads: 0 };
    }
    var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "overview";
    var tabs = { overview: "Overview", leads: "Leads", campaigns: "Campaigns", conversion: "Conversion", value: "Revenue / Value", trend: "Trend" };
    var body = '<div class="grid g-4" style="margin-bottom:12px">' +
      [["Leads", d.leads || 0], ["Qualified", d.qualified || 0], ["Opportunities", d.crm_opportunities || 0], ["Won", d.won || 0],
       ["Pipeline", SC.inr(d.pipeline_value || 0)], ["CRM Won Value", SC.inr(d.won_crm_value || 0)],
       ["Sales Deal Value", SC.inr(d.sales_deal_value || 0)], ["Lead→Won %", (d.lead_to_won_rate || 0) + "%"]].map(function (x) {
        return '<div class="card"><div class="card-b"><div class="page-sub">' + x[0] + '</div><strong>' + x[1] + "</strong></div></div>";
      }).join("") + "</div>" +
      '<div class="kv"><dt>Status</dt><dd>' + SC.statusChip(d.status || "Active") + "</dd>" +
      "<dt>Channel group</dt><dd>" + SC.esc(d.channel_group || "—") + "</dd>" +
      "<dt>Avg lead score</dt><dd>" + (d.average_lead_score != null ? d.average_lead_score : "—") + "</dd>" +
      "<dt>Avg CRM cycle</dt><dd>" + (d.average_crm_cycle_days != null ? d.average_crm_cycle_days + " days" : "—") + "</dd>" +
      "<dt>Confirmed Revenue</dt><dd>Not available from current Sales integration</dd></div>";
    return SC.crumbs([{ href: "#crm/sources", label: "Lead Sources" }, { href: "#crm/sources/" + encodeURIComponent(id), label: d.name || id }]) +
      SC.pageHead(d.name || id, "Lead source analytics") +
      '<div class="tabs">' + Object.keys(tabs).map(function (t) {
        return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/sources/' + encodeURIComponent(id) + "?tab=" + t + '">' + tabs[t] + "</a>";
      }).join("") + '</div><div class="card"><div class="card-b">' + body + "</div></div>";
  }
  var list = SC_DATA.crmSources || [];
  var rows = list.map(function (s) {
    var sid = s.id || s.code || s.name;
    return { cells: [
      '<a href="#crm/sources/' + encodeURIComponent(sid) + '">' + SC.esc(s.name || s.code || "—") + "</a>",
      String(s.leads || s.v || 0),
      String(s.qualified || 0),
      String(s.crm_opportunities || 0),
      String(s.won || 0),
      (s.lead_to_qualified_rate != null ? s.lead_to_qualified_rate + "%" : "—"),
      (s.lead_to_won_rate != null ? s.lead_to_won_rate + "%" : "—"),
      SC.inr(s.pipeline_value || 0),
      SC.inr(s.won_crm_value || 0),
      (s.sales_deal_value != null ? SC.inr(s.sales_deal_value) : "—"),
      String(s.average_lead_score != null ? s.average_lead_score : "—"),
      SC.statusChip(s.status || (s.is_active === 0 ? "Inactive" : "Active"))
    ]};
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/sources", label: "Lead Sources" }]) +
    SC.pageHead("Lead Sources", live ? "Live source analytics from CRM leads and opportunities." : "Source mix (demo).") +
    (rows.length
      ? SC.table(["Source", "Leads", "Qualified", "Opps", "Won", "Lead→Qual %", "Lead→Won %", "Pipeline", "CRM Won", "Sales Deal", "Avg Score", "Status"], rows)
      : '<div class="card"><div class="card-b page-sub">' + (live ? "No source analytics yet." : "No source data.") + "</div></div>");
};

SC.pages.crmCustomer360 = function () {
  var leads = SC.crmLeadsList();
  var qLead = (SC.parseHash && SC.parseHash().q && SC.parseHash().q.lead) || "";
  var pick = (qLead && SC.crmLeadById(qLead)) ||
    leads.find(function (l) { return l.customer_id; }) ||
    leads.find(function (l) { return l.sales_opportunity_id; }) ||
    leads[0];
  var lead = pick;
  var opp = lead && lead.sales_opportunity_id ? SC.oppById(lead.sales_opportunity_id) : null;
  var cust = lead && lead.customer_id ? SC.custById(lead.customer_id) : (opp && opp.customerId ? SC.custById(opp.customerId) : null);
  var company = (cust && cust.name) || (lead && lead.company) || "—";
  var relatedOpps = cust
    ? (SC_DATA.opportunities || []).filter(function (o) { return o.customerId === cust.id; })
    : (opp ? [opp] : []);

  var picker = '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
    '<label class="page-sub">Select CRM lead / journey</label>' +
    '<select class="select" style="width:100%;max-width:420px" id="c360Pick" data-action-change="c360-pick">' +
    leads.map(function (l) {
      return '<option value="' + SC.esc(l.id) + '"' + (lead && l.id === lead.id ? " selected" : "") + ">" +
        SC.esc(l.id + " · " + l.company + " · " + l.status) + "</option>";
    }).join("") + "</select></div></div>";

  if (!lead) {
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/customer-360", label: "Customer 360°" }]) +
      SC.pageHead("Customer 360°", "Combined CRM + Sales journey after handoff / win.") +
      '<div class="card"><div class="card-b page-sub">No CRM leads in mock data.</div></div>';
  }

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/customer-360", label: "Customer 360°" }]) +
    SC.pageHead(company, (cust ? cust.id + " · Customer" : "Prospect — customer created only after Deal Won")) +
    picker +
    '<div class="grid g-2" style="margin-bottom:14px">' +
      '<div class="card"><div class="card-h">CRM history</div><div class="card-b"><div class="kv">' +
        "<dt>Lead</dt><dd><a href=\"#crm/leads/" + SC.esc(lead.id) + "\">" + SC.esc(lead.id) + "</a></dd>" +
        "<dt>Lead Source</dt><dd>" + SC.esc(lead.source) + "</dd>" +
        "<dt>Campaign</dt><dd>" + SC.esc(lead.campaign || "—") + "</dd>" +
        "<dt>Demo</dt><dd>" + SC.esc(lead.demo || "—") + " · " + SC.esc(lead.demo_outcome || "—") + "</dd>" +
        "<dt>Qualification</dt><dd>" + (typeof SC.qualScore === "function" ? SC.qualScore(lead) + "%" : "—") + "</dd>" +
        "<dt>Status</dt><dd>" + SC.statusChip(lead.status) + "</dd>" +
      "</div></div></div>" +
      '<div class="card"><div class="card-h">Sales history</div><div class="card-b">' +
        (relatedOpps.length
          ? SC.table(["Opportunity", "Product", "Value", "Stage"], relatedOpps.map(function (o) {
              return { cells: [
                '<a href="#sales/opportunities/' + o.id + '">' + o.id + "</a>",
                SC.esc(o.product), SC.inr(o.offer || o.amount), SC.statusChip(o.stage)
              ]};
            }))
          : '<p class="page-sub">No CRM opportunity yet. Qualify, then Create Opportunity.</p>') +
        (cust
          ? '<p style="margin-top:10px"><a class="btn btn-sm" href="#sales/customers/' + cust.id + '">View Customer</a></p>'
          : '<p class="page-sub" style="margin-top:10px">Customer record appears only after Deal Won.</p>') +
      "</div></div>" +
    "</div>" +
    '<div class="card"><div class="card-h">Continuous journey</div><div class="card-b">' +
      SC.renderJourneyTimeline(SC.mergedJourneyTimeline(lead, opp)) +
    "</div></div>";
};

SC.pages.crmIntegrations = function () {
  SC.ensureIntegrationState();
  var h = SC.parseHash();
  var focus = (h.q && h.q.app) || "facebook";
  var apps = SC.crmIntegrationCatalog();
  var app = apps.find(function (a) { return a.id === focus; }) || apps[0];
  var st = SC.integrationStatus(app.id);

  var nav = apps.map(function (a) {
    var s = SC.integrationStatus(a.id);
    return '<a class="integ-nav-item' + (a.id === app.id ? " active" : "") + '" href="#crm/integrations?app=' + a.id + '">' +
      '<span class="integ-nav-ico" style="background:' + a.color + '">' + SC.esc(a.short) + "</span>" +
      "<span>" + SC.esc(a.name) + "</span>" +
      (s.connected ? '<span class="chip chip-ok" style="margin-left:auto;font-size:10px">On</span>' : "") +
      "</a>";
  }).join("");

  var features = (app.features || []).map(function (f) {
    return '<div class="integ-feature">' +
      '<div class="integ-feature-ico" style="background:' + f.tint + '"><i data-lucide="' + f.icon + '"></i></div>' +
      "<strong>" + SC.esc(f.title) + "</strong>" +
      '<p class="page-sub">' + SC.esc(f.blurb) + "</p></div>";
  }).join("");

  var cta = st.connected
    ? '<div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap">' +
      '<a class="btn btn-primary" href="#crm/integrations/' + app.id + '">Manage connection</a>' +
      '<button class="btn" data-action="integ-disconnect" data-id="' + app.id + '">Disconnect</button></div>' +
      '<p class="page-sub" style="text-align:center;margin-top:10px">Connected' + (st.since ? " · " + SC.esc(st.since) : "") + "</p>"
    : '<div style="text-align:center"><a class="btn btn-ok btn-lg integ-get-started" href="#crm/integrations/' + app.id + '">Get Started</a>' +
      '<p class="page-sub" style="margin-top:10px">Opens a guided setup — mock UI for this phase (no live API).</p></div>';

  var socialHub = typeof SC.socialHub === "function" ? SC.socialHub() : "";
  return socialHub + SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/integrations", label: "Integrations" }]) +
    '<div class="integ-layout">' +
      '<aside class="integ-side">' +
        '<div class="integ-side-search"><input class="input" id="integSearch" placeholder="Search" data-integ-filter></div>' +
        '<div class="integ-side-label">Integrations</div>' +
        '<div class="integ-nav" id="integNav">' + nav + "</div>" +
        '<div class="integ-side-label" style="margin-top:14px">Marketplace</div>' +
        '<div class="integ-nav">' +
          '<a class="integ-nav-item active" href="#crm/integrations">All</a>' +
          '<a class="integ-nav-item" href="#crm/integrations?filter=installed">Installed</a>' +
          '<a class="integ-nav-item" href="#crm/integrations?filter=updates">Updates</a>' +
        "</div>" +
      "</aside>" +
      '<div class="integ-main">' +
        '<div class="integ-hero">' +
          '<h1>Welcome to ' + SC.esc(app.title) + "</h1>" +
          '<p class="page-sub">' + SC.esc(app.subtitle) + "</p>" +
          '<div class="integ-features">' + features + "</div>" +
          cta +
        "</div>" +
      "</div>" +
    "</div>";
};

SC.crmIntegrationCatalog = function () {
  return [
    {
      id: "facebook", name: "Facebook", short: "f", color: "#1877f2", title: "Facebook Lead Chain",
      subtitle: "Easily synchronize your lead ads using Facebook Lead Chain to bridge marketing and CRM.",
      features: [
        { icon: "activity", title: "Real-time leads", tint: "#fee2e2", blurb: "Pull Facebook Lead Ads into CRM the moment a form is submitted." },
        { icon: "bar-chart-3", title: "Boost ROI", tint: "#fef3c7", blurb: "Send sales signals back so ad spend focuses on qualified buyers." },
        { icon: "refresh-cw", title: "Event sync", tint: "#d1fae5", blurb: "Sync online and offline events for better attribution (when connected)." }
      ]
    },
    {
      id: "indiamart", name: "IndiaMART", short: "IM", color: "#2e7d32", title: "IndiaMART Lead Sync",
      subtitle: "Import buyer enquiries from IndiaMART into CRM leads for qualification.",
      features: [
        { icon: "inbox", title: "Enquiry inbox", tint: "#e8f5e9", blurb: "Map IndiaMART enquiries to CRM New Leads automatically." },
        { icon: "user-plus", title: "Owner assignment", tint: "#e3f2fd", blurb: "Route leads by territory or product interest." },
        { icon: "shield-check", title: "Deduplicate", tint: "#fff3e0", blurb: "Avoid creating duplicate leads for the same mobile / email." }
      ]
    },
    {
      id: "whatsapp", name: "WhatsApp", short: "W", color: "#25d366", title: "WhatsApp Business",
      subtitle: "Capture conversations and log outreach against CRM leads.",
      features: [
        { icon: "message-circle", title: "Conversation log", tint: "#e8f5e9", blurb: "Keep WhatsApp touchpoints on the lead timeline." },
        { icon: "bell", title: "Follow-up alerts", tint: "#e3f2fd", blurb: "Remind owners when a chat needs a reply." },
        { icon: "link", title: "Deep link", tint: "#fce7f3", blurb: "Open WhatsApp with the lead’s number from CRM." }
      ]
    },
    {
      id: "google", name: "Google", short: "G", color: "#ea4335", title: "Google Lead Forms & Ads",
      subtitle: "Bring Google lead form submissions into your CRM pipeline.",
      features: [
        { icon: "megaphone", title: "Lead forms", tint: "#fee2e2", blurb: "Map Google lead form fields to CRM lead fields." },
        { icon: "target", title: "Campaign tags", tint: "#fef3c7", blurb: "Preserve campaign / ad group as lead source metadata." },
        { icon: "zap", title: "Fast handoff", tint: "#e0e7ff", blurb: "Qualified Google leads can still use Send to Sales." }
      ]
    },
    {
      id: "linkedin", name: "LinkedIn", short: "in", color: "#0a66c2", title: "LinkedIn Lead Gen Forms",
      subtitle: "Sync LinkedIn Lead Gen Form responses into CRM.",
      features: [
        { icon: "briefcase", title: "B2B leads", tint: "#e3f2fd", blurb: "Ideal for industrial and enterprise campaigns." },
        { icon: "users", title: "Decision makers", tint: "#ede9fe", blurb: "Capture job title and company for qualification." },
        { icon: "radio", title: "Source tracking", tint: "#ecfdf5", blurb: "Attribute LinkedIn as the original lead source." }
      ]
    },
    {
      id: "website", name: "Website forms", short: "Web", color: "#5f6368", title: "Website Form Capture",
      subtitle: "Connect your website forms so submissions become CRM leads.",
      features: [
        { icon: "globe", title: "Webforms", tint: "#f1f5f9", blurb: "Embed or webhook forms into CRM lead capture." },
        { icon: "file-text", title: "Field mapping", tint: "#e0f2fe", blurb: "Map name, phone, product interest, and budget." },
        { icon: "lock", title: "Spam control", tint: "#fef3c7", blurb: "Optional captcha / honeypot settings in setup." }
      ]
    },
    {
      id: "handoff", name: "CRM → Sales", short: "→", color: "#0f766e", title: "CRM → Sales Handoff",
      subtitle: "Built-in bridge: Final Qualified leads become Sales Opportunities — no duplicate typing.",
      features: [
        { icon: "check-circle", title: "Qualified only", tint: "#d1fae5", blurb: "Only Final Qualified leads with buying intent enter Sales." },
        { icon: "git-branch", title: "Preserve IDs", tint: "#e0e7ff", blurb: "CRM Lead ID stays linked on the Opportunity." },
        { icon: "ban", title: "No auto-customer", tint: "#fee2e2", blurb: "Customer is created only after Deal Won in Sales." }
      ],
      builtIn: true
    },
    {
      id: "microsoft", name: "Microsoft", short: "M", color: "#00a4ef", title: "Microsoft 365",
      subtitle: "Optional calendar and mail touchpoints for CRM activities.",
      features: [
        { icon: "calendar", title: "Meetings", tint: "#e0f2fe", blurb: "Schedule demos from CRM activities." },
        { icon: "mail", title: "Outlook mail", tint: "#ede9fe", blurb: "Log outbound emails against leads." },
        { icon: "cloud", title: "OneDrive docs", tint: "#f1f5f9", blurb: "Attach proposal drafts to the lead timeline." }
      ]
    }
  ];
};

SC.ensureIntegrationState = function () {
  if (SC.state.integrations) return SC.state.integrations;
  var saved = null;
  try { saved = JSON.parse(localStorage.getItem("sc_crm_integrations") || "null"); } catch (e) {}
  SC.state.integrations = saved || { handoff: { connected: true, since: "Built-in" } };
  return SC.state.integrations;
};

SC.saveIntegrationState = function () {
  try { localStorage.setItem("sc_crm_integrations", JSON.stringify(SC.state.integrations || {})); } catch (e) {}
};

SC.integrationStatus = function (id) {
  SC.ensureIntegrationState();
  var row = SC.state.integrations[id] || {};
  if (id === "handoff") {
    return { connected: true, since: row.since || "Built-in", account: row.account || "Native", lastSync: "Live", leads: "—", health: "Healthy" };
  }
  return {
    connected: !!row.connected,
    since: row.since || "",
    account: row.account || "",
    key: row.key || "",
    owner: row.owner || "",
    territory: row.territory || "",
    lastSync: row.lastSync || (row.connected ? "Today 09:12" : ""),
    leads: row.leads != null ? row.leads : (row.connected ? 24 : 0),
    health: row.connected ? "Healthy" : "—"
  };
};

SC.pages.crmIntegrationDetail = function (id) {
  SC.ensureIntegrationState();
  var app = SC.crmIntegrationCatalog().find(function (a) { return a.id === id; });
  if (!app) return SC.empty("Integration not found");
  var st = SC.integrationStatus(id);
  var builtIn = !!app.builtIn;

  var body = builtIn
    ? '<div class="card"><div class="card-b">' +
      "<p>This bridge is always available inside EFACTOR. No third-party login required.</p>" +
      "<ul class=\"page-sub\"><li>Qualify → Create CRM Opportunity → Sales Ready → Send to Sales</li><li>Customer only after Deal Won in Sales</li></ul>" +
      '<a class="btn btn-primary" href="#crm/leads">Open CRM Leads</a> ' +
      '<a class="btn" href="#sales/opportunities">Open Sales Opportunities</a></div></div>'
    : '<div class="card"><div class="card-b">' +
      (st.connected
        ? '<p class="page-sub" style="margin-top:0">Status: ' + SC.statusChip("Connected") +
          (st.account ? " · " + SC.esc(st.account) : "") + "</p>"
        : '<p class="page-sub" style="margin-top:0">Status: <span class="chip chip-warn">Not connected</span> — complete setup to enable lead sync (mock).</p>') +
      '<div class="form-grid" style="margin-top:12px">' +
      SC.field("Display name / Page", "integAccount", st.account || app.name + " Business") +
      SC.field("API / Form ID (mock)", "integKey", st.key || "") +
      SC.selectF("Default lead owner", "integOwner", ["Anjali Mehta", "Rohan Iyer", "Priya Nair", "Meera Kapoor"], st.owner || "Anjali Mehta") +
      SC.selectF("Default territory", "integTerritory", ["West", "South", "North", "East"], st.territory || "West") +
      '<div class="field full"><label>Map product interest field</label><input class="input" id="integMapProduct" value="' + SC.esc(st.mapProduct || "product_interest") + '"></div>' +
      '<div class="field full"><label><input type="checkbox" id="integAutoAssign"' + (st.autoAssign !== false ? " checked" : "") + '> Auto-assign new leads to default owner</label></div>' +
      "</div>" +
      '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">' +
      (st.connected
        ? '<button class="btn btn-primary" data-action="integ-save" data-id="' + id + '">Save settings</button>' +
          '<button class="btn btn-danger" data-action="integ-disconnect" data-id="' + id + '">Disconnect</button>'
        : '<button class="btn btn-ok" data-action="integ-connect" data-id="' + id + '">Connect &amp; enable</button>') +
      '<a class="btn" href="#crm/integrations?app=' + id + '">Back</a></div>' +
      '<p class="page-sub" style="margin-top:12px">UI-only setup for this phase. No live credentials are sent to a server.</p>' +
      "</div></div>";

  return SC.crumbs([
      { href: "#crm/integrations", label: "Integrations" },
      { href: "#crm/integrations/" + id, label: app.name }
    ]) +
    SC.pageHead(app.title, app.subtitle) +
    body;
};

SC.ensureCrmSetup = function () {
  if (SC.state.crmSetup) return SC.state.crmSetup;
  var saved = null;
  try { saved = JSON.parse(localStorage.getItem("sc_crm_setup") || "null"); } catch (e) {}
  var defaults = {
    leadStages: (SC.crmStages || []).slice(),
    qualThreshold: 70,
    autoNurtureMonths: 3,
    requireBuyingIntent: true,
    requireMandatoryCriteria: true,
    defaultTerritory: "West",
    defaultOwner: "Anjali Mehta",
    sources: ["Facebook", "Instagram", "WhatsApp", "Google Ads", "IndiaMART", "Website", "Referral", "Walk-in", "Manual"],
    scoring: { hot: 80, warm: 50, cold: 0 },
    notifyOnNewLead: true,
    notifyOnHandoff: true,
    qualificationCriteria: null
  };
  SC.state.crmSetup = Object.assign({}, defaults, saved || {});
  if (!Array.isArray(SC.state.crmSetup.qualificationCriteria) || !SC.state.crmSetup.qualificationCriteria.length) {
    SC.state.crmSetup.qualificationCriteria = (SC.qualCriteriaMeta || SC.qualificationCriteria || []).map(function (c) {
      return {
        key: c.key,
        label: c.label,
        weight: Number(c.weight != null ? c.weight : 10) || 10,
        mandatory: c.mandatory !== false && c.mandatory !== 0
      };
    });
  }
  return SC.state.crmSetup;
};

SC.saveCrmSetup = function () {
  try { localStorage.setItem("sc_crm_setup", JSON.stringify(SC.state.crmSetup || {})); } catch (e) {}
};

SC.qualSetupRowHtml = function (c) {
  c = c || {};
  var key = c.key || ("custom_" + Date.now().toString(36).slice(-4));
  return '<div data-qual-row style="border:1px solid var(--line);border-radius:12px;padding:12px;margin-bottom:10px;background:var(--card,#fff)">' +
    '<div class="form-grid">' +
    '<div class="field"><label>Question</label><input class="input" data-qc-label value="' + SC.esc(c.label || "") + '" placeholder="Example: Do they have a budget?"></div>' +
    '<div class="field"><label>Points if yes</label><input class="input" type="number" min="1" max="100" data-qc-weight value="' + SC.esc(String(c.weight || 10)) + '" oninput="SC.paintQualSetupTotal && SC.paintQualSetupTotal()"></div>' +
    '<div class="field"><label style="display:flex;gap:8px;align-items:center;margin-top:26px"><input type="checkbox" data-qc-mandatory' + (c.mandatory ? " checked" : "") + '> Required</label></div>' +
    '<div class="field" style="display:flex;align-items:flex-end"><button type="button" class="btn btn-sm" data-action="qual-crit-remove">Remove</button></div>' +
    '<details class="field full"><summary class="page-sub">Internal code, only if you need to change it</summary>' +
    '<input class="input" data-qc-key value="' + SC.esc(key) + '" style="margin-top:8px">' +
    '<p class="page-sub" style="margin:4px 0 0">Leave this alone after the question has been used. A new code will not see the old answers.</p></details>' +
    "</div></div>";
};
SC.paintQualSetupTotal = function () {
  var total = 0;
  document.querySelectorAll("#setupQualCriteriaTable [data-qc-weight]").forEach(function (el) {
    total += Number(el.value) || 0;
  });
  var mark = Number((document.getElementById("setupQualThreshold") || {}).value || 0);
  var el = document.getElementById("qualPointsTotal");
  if (!el) return;
  el.textContent = "These questions are worth " + total + " points in total. A lead needs " + mark + " points to pass.";
};

/** Active qualification checklist (customisable in Setup). */
SC.getQualCriteria = function () {
  var setup = typeof SC.ensureCrmSetup === "function" ? SC.ensureCrmSetup() : {};
  var list = setup.qualificationCriteria;
  if (Array.isArray(list) && list.length) {
    return list.map(function (c) {
      return {
        key: String(c.key || "").trim() || ("c_" + Math.random().toString(36).slice(2, 7)),
        label: String(c.label || c.key || "Criterion"),
        weight: Math.max(1, Number(c.weight) || 10),
        mandatory: !!c.mandatory
      };
    });
  }
  return (SC.qualCriteriaMeta || []).slice();
};

SC.applyQualCriteriaToRuntime = function () {
  var list = SC.getQualCriteria();
  SC.qualCriteriaMeta = list;
  SC.qualificationCriteria = list.map(function (c) {
    return { key: c.key, label: c.label };
  });
};

SC.pages.crmSettings = function (section) {
  var setup = SC.ensureCrmSetup();
  section = section || "";

  if (section) {
    return SC.pages.crmSettingsSection(section, setup);
  }

  var groups = [
    {
      title: "Lead Management",
      items: [
        { id: "lead-management", label: "Lead Management", hint: "Fields, parameters, statuses, sources" },
        { id: "lead-fields", label: "Lead Fields", hint: "Field builder for this company" },
        { id: "lead-parameters", label: "Lead Parameters", hint: "Qualification dimensions" },
        { id: "lead-statuses", label: "Lead Statuses", hint: "Configurable lifecycle" },
        { id: "lead-sources", label: "Lead Sources", hint: "Add / disable / reorder" },
        { id: "qualification", label: "Qualification", hint: "Checklist & % threshold" },
        { id: "scoring-rules", label: "Lead Scoring", hint: "IF / THEN points + history" },
        { id: "duplicate-rules", label: "Duplicate Rules", hint: "Email, phone, GST" },
        { id: "conversion-rules", label: "Conversion Rules", hint: "Lead → Account / Opportunity" }
      ]
    },
    {
      title: "Sales Process",
      items: [
        { id: "pipelines", label: "Pipelines", hint: "Stages and probability" },
        { id: "mandatory-fields", label: "Mandatory Fields", hint: "Required to change stage" },
        { id: "conversion-rules", label: "Lost / Nurture Reasons", hint: "Configurable close reasons" },
        { id: "handoff", label: "Send to Sales Rules", hint: "When handoff is allowed" },
        { id: "saved-views", label: "Saved Views", hint: "Filters, columns, visibility" }
      ]
    },
    {
      title: "Field Operations",
      items: [
        { id: "tracking", label: "Tracking Settings", hint: "Work types, proof of work, and lead creation on visits" }
      ]
    },
    {
      title: "General",
      items: [
        { id: "personal", label: "Personal Settings", hint: "Language, timezone, notifications" },
        { id: "users", label: "Users", hint: "CRM owners and assignment pools" },
        { id: "company", label: "Company Settings", hint: "Org profile used on CRM pages" },
        { id: "calendar", label: "Calendar Booking", hint: "Demo / meeting slots" },
        { id: "motivator", label: "Motivator", hint: "Leaderboard & targets (CRM)" }
      ]
    },
    {
      title: "Security Control",
      items: [
        { id: "profiles", label: "Profiles", hint: "Who can qualify / send to Sales" },
        { id: "roles", label: "Roles and Sharing", hint: "Lead visibility by team" },
        { id: "compliance", label: "Compliance Settings", hint: "Consent & data retention" },
        { id: "territory", label: "Territory Management", hint: "West / South / North / East" },
        { id: "audit", label: "Audit Log", hint: "Handoff and qualification history" }
      ]
    },
    {
      title: "Channels",
      items: [
        { id: "email", label: "Email", hint: "CRM outbound templates" },
        { id: "telephony", label: "Telephony", hint: "Click-to-call preferences" },
        { id: "messaging", label: "Business Messaging", hint: "WhatsApp / SMS channels" },
        { id: "webforms", label: "Webforms", hint: "Website capture mapping" },
        { id: "social", label: "Social", hint: "Facebook / LinkedIn lead ads" }
      ]
    },
    {
      title: "Customization",
      items: [
        { id: "modules", label: "Modules and Fields", hint: "Lead fields & layouts" },
        { id: "tables", href: "#settings/tables", label: "Table & Column Settings", hint: "Columns available on each list" },
        { id: "pipelines", label: "Lead Stages", hint: "New → Final Qualified path" },
        { id: "home", label: "Customize Home page", hint: "KPI tiles on CRM dashboard" },
        { id: "templates", label: "Templates", hint: "Notes, email, WhatsApp snippets" },
        { id: "translations", label: "Translations", hint: "Labels & stage names" }
      ]
    },
    {
      title: "Automation",
      items: [
        { id: "workflow", label: "Automation Rules", hint: "Trigger · condition · action" },
        { id: "assignment", label: "Assignment Rules", hint: "Round-robin / territory / owner" },
        { id: "sla", label: "SLA Rules", hint: "First response & escalation" },
        { id: "automation-logs", label: "Execution Logs", hint: "Matched · failed · duration" },
        { id: "scoring", label: "Scoring Rules", hint: "Hot / Warm / Cold thresholds" },
        { id: "cadences", label: "Cadences", hint: "Follow-up sequences" }
      ]
    },
    {
      title: "Process & Data",
      items: [
        { id: "qualification", label: "Qualification Criteria", hint: "Checklist & % threshold" },
        { id: "handoff", label: "Send to Sales Rules", hint: "When handoff is allowed" },
        { id: "import", label: "Import / Export", hint: "CSV lead tools" },
        { id: "backup", label: "Data Backup", hint: "Export workspace snapshot" },
        { id: "developer", label: "Developer Hub", hint: "Webhooks & keys (mock)" }
      ]
    }
  ];

  var cols = groups.map(function (g) {
    return '<div class="setup-col">' +
      "<h3>" + SC.esc(g.title) + "</h3>" +
      g.items.map(function (it) {
        return '<a class="setup-link" href="' + (it.href || ("#crm/settings/" + it.id)) + '">' +
          "<strong>" + SC.esc(it.label) + "</strong>" +
          '<span class="page-sub">' + SC.esc(it.hint) + "</span></a>";
      }).join("") +
      "</div>";
  }).join("");

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/settings", label: "Setup" }]) +
    '<div class="setup-head">' +
      "<div><h1 style=\"margin:0\">Setup</h1>" +
      '<div class="page-sub">Customise CRM the way your team works — stages, channels, automation, and handoff rules.</div></div>' +
      '<div class="setup-head-actions">' +
        '<input class="input" id="setupSearch" placeholder="Search setup" style="min-width:200px" data-setup-filter>' +
        '<button class="btn" data-action="setup-customize-tiles">Customize Setup</button>' +
        '<a class="btn btn-primary" href="#crm/settings/qualification">Set up your CRM</a>' +
      "</div></div>" +
    '<div class="setup-grid" id="setupGrid">' + cols + "</div>" +
    '<p class="page-sub" style="margin-top:14px">Company-scoped settings save to the CRM database. Each company configures its own lead structure without code changes.</p>';
};

SC.templateTypes = [
  { id: "email", label: "Email", channel: "email", category: "General", hint: "General email sent from CRM or a campaign." },
  { id: "whatsapp", label: "WhatsApp", channel: "whatsapp", category: "General", hint: "A new WhatsApp template is saved as Pending until it is approved." },
  { id: "sms", label: "SMS", channel: "sms", category: "General", hint: "SMS text. A send stays blocked until an SMS connection exists." },
  { id: "quotation", label: "Quotation", channel: "email", category: "Quotation", hint: "Email used when a quotation is sent." },
  { id: "followup", label: "Follow-up", channel: "email", category: "Follow-up", hint: "Follow-up after a quotation or activity." },
  { id: "invoice", label: "Invoice", channel: "email", category: "Invoice", hint: "Email used when an invoice is sent." },
  { id: "notes", label: "Notes", channel: "email", category: "Notes", hint: "Internal note. This is not sent to the customer." }
];

SC.templateTypeOf = function (template) {
  var category = String((template && template.category) || "");
  var types = SC.templateTypes || [];
  for (var i = 0; i < types.length; i++) {
    if (types[i].id !== "email" && category.toLowerCase() === types[i].category.toLowerCase()) return types[i].id;
  }
  var channel = String((template && template.channel) || "email").toLowerCase();
  if (channel === "whatsapp" || channel === "sms") return channel;
  return "email";
};

SC.pages.crmTemplateLibrary = function () {
  var crumbs = SC.crumbs([{ href: "#crm/settings", label: "Setup" }, { href: "#crm/settings/templates", label: "Templates" }]);
  var head = SC.pageHead("Templates", "Email, WhatsApp, SMS, quotation, follow-up, invoice, and note templates for this company.");
  if (!(SC.state && Array.isArray(SC.state.crmMessageTemplates))) {
    if (!SC._tplLoading && typeof SC.crmApi === "function" && !(SC.useMockJourney && SC.useMockJourney())) {
      SC._tplLoading = true;
      SC.crmApi("campaigns/templates").then(function (data) {
        var items = data && data.items;
        SC.state.crmMessageTemplates = Array.isArray(items) ? items : [];
        SC._tplLoading = false;
        SC.route();
      }).catch(function (err) {
        SC.state.crmMessageTemplates = [];
        SC.state.crmTemplateError = (err && err.message) || "Templates could not be loaded.";
        SC._tplLoading = false;
        SC.route();
      });
    }
    return crumbs + head + '<div class="card"><div class="card-b page-sub">Loading templates…</div></div>';
  }
  var items = SC.state.crmMessageTemplates || [];
  var selected = SC.state.templateType || "email";
  var groups = (SC.templateTypes || []).map(function (type) {
    var rows = items.filter(function (template) { return SC.templateTypeOf(template) === type.id; });
    var list = rows.length ? rows.map(function (template) {
      var preview = String(template.body || template.preview || "").replace(/\s+/g, " ").slice(0, 140);
      return '<div style="padding:8px 0;border-top:1px solid var(--line)">' +
        "<strong>" + SC.esc(template.name || "Untitled") + "</strong> " +
        SC.statusChip(template.approval_status || template.status || "Active") +
        (template.subject ? '<div class="page-sub">' + SC.esc(template.subject) + "</div>" : "") +
        (preview ? '<div class="page-sub">' + SC.esc(preview) + "</div>" : "") +
        "</div>";
    }).join("") : '<p class="page-sub">No ' + SC.esc(type.label) + " templates yet.</p>";
    return '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
      "<h3 style=\"margin:0 0 4px\">" + SC.esc(type.label) + ' <span class="chip">' + rows.length + "</span></h3>" +
      '<p class="page-sub" style="margin-top:0">' + SC.esc(type.hint) + "</p>" + list +
      "</div></div>";
  }).join("");
  var typeOptions = (SC.templateTypes || []).map(function (type) {
    return '<option value="' + SC.esc(type.id) + '"' + (type.id === selected ? " selected" : "") + ">" + SC.esc(type.label) + "</option>";
  }).join("");
  var error = SC.state.crmTemplateError ? '<p style="color:var(--danger)">' + SC.esc(SC.state.crmTemplateError) + "</p>" : "";
  return crumbs + head + error +
    '<div class="card" style="margin-bottom:12px"><div class="card-b"><div class="form-grid">' +
    '<div class="field"><label>Template type</label><select class="select" id="tplType">' + typeOptions + "</select></div>" +
    '<div class="field"><label>Name</label><input class="input" id="tplSetupName"></div>' +
    '<div class="field" style="grid-column:1/-1"><label>Subject</label><input class="input" id="tplSetupSubject" placeholder="Used for email types"></div>' +
    '<div class="field" style="grid-column:1/-1"><label>Message</label><textarea class="textarea" id="tplSetupBody" rows="5" placeholder="Hello {{contact_name}}"></textarea></div>' +
    '<div class="field"><button type="button" class="btn btn-primary" data-action="setup-template-save">Save template</button></div>' +
    "</div></div></div>" + groups +
    '<a class="btn" href="#crm/settings">Back to Setup</a>';
};

SC.pages.crmSettingsSection = function (section, setup) {
  setup = setup || SC.ensureCrmSetup();
  var titleMap = {
    personal: "Personal Settings", users: "Users", company: "Company Settings", calendar: "Calendar Booking",
    motivator: "Motivator", profiles: "Profiles", roles: "Roles and Sharing", compliance: "Compliance Settings",
    territory: "Territory Management", audit: "Audit Log", email: "Email", telephony: "Telephony",
    messaging: "Business Messaging", webforms: "Webforms", social: "Social", modules: "Modules and Fields",
    pipelines: "Lead Stages", home: "Customize Home page", templates: "Templates", translations: "Translations",
    workflow: "Automation Rules", assignment: "Assignment Rules", sla: "SLA Rules",
    "automation-logs": "Execution Logs", scoring: "Scoring Rules", cadences: "Cadences",
    escalation: "Escalation Rules", qualification: "Qualification Criteria", handoff: "Send to Sales Rules",
    import: "Import / Export", backup: "Data Backup", developer: "Developer Hub"
  };
  var title = titleMap[section] || section;

  var configPages = {
    "lead-management": "crmLeadManagementHub",
    "lead-fields": "crmSettingsLeadFields",
    "lead-parameters": "crmSettingsLeadParameters",
    "lead-statuses": "crmSettingsLeadStatuses",
    "lead-sources": "crmSettingsLeadSources",
    "scoring-rules": "crmSettingsScoring",
    "duplicate-rules": "crmSettingsDuplicates",
    "conversion-rules": "crmSettingsConversion",
    "pipelines": "crmSettingsPipelines",
    "mandatory-fields": "crmSettingsMandatory",
    "saved-views": "crmSettingsSavedViews"
  };
  if (configPages[section] && typeof SC.pages[configPages[section]] === "function") {
    if (!SC.crmCatalog && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.loadCrmCatalog().then(function () { SC.route(); });
      return SC.empty("Loading CRM configuration…");
    }
    return SC.pages[configPages[section]]();
  }

  if (section === "workflow" || section === "assignment" || section === "sla" || section === "automation-logs") {
    return SC.pages.crmAutomationSettings(section, title);
  }
  if (section === "templates") {
    return SC.pages.crmTemplateLibrary();
  }
  if (section === "tracking") {
    return SC.pages.crmFieldSettings ? SC.pages.crmFieldSettings() : SC.empty("Tracking settings");
  }

  var form = "";
  if (section === "pipelines") {
    form = '<div class="field full"><label>Lead stages (one per line)</label>' +
      '<textarea class="textarea" id="setupStages" rows="8">' + SC.esc((setup.leadStages || []).join("\n")) + "</textarea></div>" +
      '<p class="page-sub">Used on CRM lead detail stage rail.</p>';
  } else if (section === "qualification") {
    var crit = (setup.qualificationCriteria && setup.qualificationCriteria.length)
      ? setup.qualificationCriteria
      : SC.getQualCriteria();
    var pointTotal = crit.reduce(function (sum, c) { return sum + (Number(c.weight) || 0); }, 0);
    var passMark = Number(setup.qualThreshold || 70);
    form = '<div class="field full"><p style="margin:0">Decide when a lead is ready for an opportunity. The salesperson answers these questions on the lead. Each yes answer adds its points. The lead can be marked ready when the points reach the pass mark.</p></div>' +
      '<div class="field"><label for="setupQualThreshold">Pass mark</label>' +
      '<input class="input" id="setupQualThreshold" name="setupQualThreshold" type="number" min="1" max="100" value="' + SC.esc(String(passMark)) + '" oninput="SC.paintQualSetupTotal && SC.paintQualSetupTotal()">' +
      '<p class="page-sub" style="margin:6px 0 0">Out of 100. A pass mark of ' + passMark + ' means the yes answers must be worth at least ' + passMark + ' points.</p></div>' +
      '<div class="field"><p class="page-sub" id="qualPointsTotal" style="margin:28px 0 0">These questions are worth ' + pointTotal + ' points in total.</p></div>' +
      '<div class="field full" style="border:1px solid var(--line);border-radius:12px;padding:12px">' +
      '<label style="display:flex;gap:8px;align-items:flex-start"><input type="checkbox" id="setupRequireIntent"' + (setup.requireBuyingIntent !== false ? " checked" : "") + '> <span><strong>Ask for a clear yes before creating an opportunity.</strong><br><span class="page-sub">The salesperson must set buying intent to Confirmed. Confirmed means the customer has said they want to buy.</span></span></label></div>' +
      '<div class="field full" style="border:1px solid var(--line);border-radius:12px;padding:12px">' +
      '<label style="display:flex;gap:8px;align-items:flex-start"><input type="checkbox" id="setupRequireMandatory"' + (setup.requireMandatoryCriteria !== false ? " checked" : "") + '> <span><strong>Required questions cannot be skipped.</strong><br><span class="page-sub">If a question is marked required, the lead cannot pass until that answer is yes, even when the points are already high enough.</span></span></label></div>' +
      '<div class="field full"><h3 style="margin:8px 0">Questions on the lead</h3>' +
      '<div id="setupQualCriteriaTable">' + crit.map(function (c) { return SC.qualSetupRowHtml(c); }).join("") + "</div>" +
      '<button type="button" class="btn btn-sm" data-action="qual-crit-add">Add a question</button></div>';
  } else if (section === "scoring") {
    form = SC.field("Hot ≥", "setupHot", (setup.scoring && setup.scoring.hot) || 80) +
      SC.field("Warm ≥", "setupWarm", (setup.scoring && setup.scoring.warm) || 50) +
      SC.field("Cold below", "setupCold", (setup.scoring && setup.scoring.cold) || 0);
  } else if (section === "handoff") {
    form = '<div class="field full"><label><input type="checkbox" id="setupRequireIntent"' + (setup.requireBuyingIntent !== false ? " checked" : "") + '> Only Final Qualified leads may enter Sales</label></div>' +
      SC.field("Default Sales owner hint", "setupDefaultOwner", setup.defaultOwner || "") +
      '<p class="page-sub">Handoff creates an Opportunity — never a Customer.</p>';
  } else if (section === "users") {
    form = SC.selectF("Default lead owner", "setupDefaultOwner", ["Anjali Mehta", "Rohan Iyer", "Priya Nair", "Meera Kapoor", "Vikram Shah"], setup.defaultOwner || "Anjali Mehta") +
      SC.selectF("Default territory", "setupDefaultTerritory", ["West", "South", "North", "East"], setup.defaultTerritory || "West") +
      '<div class="field full"><label><input type="checkbox" id="setupNotifyNew"' + (setup.notifyOnNewLead !== false ? " checked" : "") + '> Notify owner on new lead</label></div>';
  } else if (section === "territory") {
    form = '<div class="field full"><label>Active territories</label>' +
      ["West", "South", "North", "East"].map(function (t) {
        return '<label style="display:block;margin:4px 0"><input type="checkbox" checked disabled> ' + t + "</label>";
      }).join("") + "</div>";
  } else if (section === "social" || section === "webforms" || section === "messaging") {
    form = '<p>Connect channels from the Integrations marketplace.</p>' +
      '<a class="btn btn-primary" href="#crm/integrations">Open Integrations</a>';
  } else if (section === "company") {
    form = '<p class="page-sub">Company profile is managed in workspace settings.</p>' +
      '<a class="btn btn-primary" href="#settings/company">Open Company Settings</a>';
  } else if (section === "personal" || section === "home") {
    form = '<p class="page-sub">Appearance and personal preferences.</p>' +
      '<a class="btn btn-primary" href="#settings/appearance">Open Appearance</a> ' +
      '<a class="btn" href="#settings/profile">My Profile</a>';
  } else if (section === "import") {
    form = '<p class="page-sub">Use Import / Export on CRM Leads.</p>' +
      '<a class="btn btn-primary" href="#crm/leads">Open Leads</a>';
  } else {
    form = SC.field("Label override (mock)", "setupLabel", title) +
      '<div class="field full"><label>Notes</label><textarea class="textarea" id="setupNotes" rows="4" placeholder="Describe how your team wants this area to work…"></textarea></div>' +
      '<div class="field full"><label><input type="checkbox" id="setupEnabled" checked> Enabled for this company</label></div>';
  }

  var showSave = ["pipelines", "qualification", "scoring", "handoff", "users"].indexOf(section) >= 0;

  var pageTitle = section === "qualification" ? "When is a lead ready?" : title;
  var pageHint = section === "qualification"
    ? "These questions appear when someone qualifies a lead. Save, then open a lead and use Qualify."
    : "Customise this area for your company.";
  return SC.crumbs([
      { href: "#crm/settings", label: "Setup" },
      { href: "#crm/settings/" + section, label: title }
    ]) +
    SC.pageHead(pageTitle, pageHint) +
    '<div class="card"><div class="card-b"><div class="form-grid">' + form + "</div>" +
    '<div style="margin-top:14px;display:flex;gap:8px">' +
    (showSave ? '<button class="btn btn-primary" data-action="save-crm-setup" data-section="' + section + '">Save</button>' : "") +
    '<a class="btn" href="#crm/settings">Back to Setup</a></div></div></div>';
};

/** Phase 7 — live Assignment / Automation / SLA / Execution Logs (demo_mode=false). */
SC.pages.crmAutomationSettings = function (section, title) {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var crumbs = SC.crumbs([
    { href: "#crm/settings", label: "Setup" },
    { href: "#crm/settings/" + section, label: title }
  ]);
  if (!live) {
    return crumbs + SC.pageHead(title, "Configure in live mode with demo_mode off.") +
      '<div class="card"><div class="card-b"><p class="page-sub">Demo mode does not execute live automation rules. Turn off demo_mode to manage assignment, automation, and SLA from the API.</p>' +
      '<a class="btn" href="#crm/settings">Back</a></div></div>';
  }
  var errKey = section === "assignment" ? "crmAssignmentRulesError"
    : section === "workflow" ? "crmAutomationRulesError"
    : section === "sla" ? "crmSlaRulesError"
    : "crmAutomationLogsError";
  var listKey = section === "assignment" ? "crmAssignmentRules"
    : section === "workflow" ? "crmAutomationRules"
    : section === "sla" ? "crmSlaRules"
    : "crmAutomationLogs";
  var err = SC.state[errKey];
  var data = SC.state[listKey];
  if (err && !data) {
    return crumbs + SC.pageHead(title, "Live CRM automation") +
      '<div class="card"><div class="card-b"><p style="color:var(--danger)">' + SC.esc(err) + "</p>" +
      "<p class=\"page-sub\">No mock rules are shown when demo mode is off.</p>" +
      '<a class="btn" href="#crm/settings">Back</a></div></div>';
  }
  if (!data) {
    return crumbs + SC.empty("Loading " + title + "…");
  }
  var items = data.items || [];
  var tabs = [
    { id: "workflow", label: "Automation" },
    { id: "assignment", label: "Assignment" },
    { id: "sla", label: "SLA" },
    { id: "automation-logs", label: "Logs" }
  ].map(function (t) {
    return '<a class="btn btn-sm' + (t.id === section ? " btn-primary" : "") + '" href="#crm/settings/' + t.id + '">' + t.label + "</a>";
  }).join(" ");

  if (section === "automation-logs") {
    var rows = items.map(function (r) {
      return [
        SC.esc(r.created_at || ""),
        SC.esc(String(r.rule_id || "—")),
        SC.esc(r.event_type || ""),
        SC.esc((r.entity_type || "") + " #" + (r.entity_id || "")),
        r.condition_matched ? "Yes" : "No",
        SC.statusChip(r.status || ""),
        String((r.actions_succeeded || 0) + "/" + (r.actions_attempted || 0)),
        String(r.duration_ms || 0) + "ms",
        SC.esc(r.error_message || "")
      ];
    });
    return crumbs + SC.pageHead(title, "Recent rule executions") +
      '<div style="margin-bottom:10px;display:flex;gap:6px;flex-wrap:wrap">' + tabs + "</div>" +
      '<div class="card"><div class="card-b">' +
      (rows.length
        ? SC.table(["Time", "Rule", "Trigger", "Record", "Matched", "Status", "Actions", "Duration", "Error"], rows)
        : '<p class="page-sub">No executions yet. Create and enable a rule, then create a matching Lead.</p>') +
      "</div></div>";
  }

  var createAction = section === "assignment" ? "auto-asg-new"
    : section === "workflow" ? "auto-rule-new"
    : "auto-sla-new";
  var tableRows = items.map(function (r) {
    var cond = SC.autoCondSummary(r.conditions);
    var mid = section === "assignment"
      ? (SC.esc(r.strategy || "") + (r.target_user_id ? " → user " + r.target_user_id : "") + (r.pool && r.pool.length ? " pool[" + r.pool.join(",") + "]" : ""))
      : section === "workflow"
        ? (SC.esc(r.trigger || r.trigger_key || "") + " · " + ((r.actions || []).length) + " action(s)")
        : (SC.esc(r.sla_type || "") + " · " + (r.target_minutes || 0) + " min");
    var en = r.enabled ? '<span class="chip">Enabled</span>' : '<span class="chip">Disabled</span>';
    var acts = '<button class="btn btn-sm" data-action="auto-toggle" data-kind="' + section + '" data-id="' + r.id + '" data-on="' + (r.enabled ? "0" : "1") + '">' +
      (r.enabled ? "Disable" : "Enable") + "</button> " +
      '<button class="btn btn-sm" data-action="auto-test" data-kind="' + section + '" data-id="' + r.id + '">Test</button> ' +
      (section !== "sla" ? '<button class="btn btn-sm" data-action="auto-clone" data-kind="' + section + '" data-id="' + r.id + '">Clone</button> ' : "") +
      '<button class="btn btn-sm" data-action="auto-edit" data-kind="' + section + '" data-id="' + r.id + '">Edit</button>';
    return [
      SC.esc(r.name || r.rule_no || ("#" + r.id)),
      SC.esc(r.entity_type || "lead"),
      String(r.priority != null ? r.priority : "—"),
      SC.esc(cond),
      mid,
      en,
      acts
    ];
  });
  var cols = section === "sla"
    ? ["SLA", "Entity", "Priority", "Conditions", "Target", "Enabled", "Actions"]
    : ["Rule", "Entity", "Priority", "Conditions", "Detail", "Enabled", "Actions"];
  return crumbs + SC.pageHead(title, "Rules run on the server — never from the browser alone.") +
    '<div style="margin-bottom:10px;display:flex;gap:6px;flex-wrap:wrap;align-items:center">' + tabs +
    '<span style="flex:1"></span>' +
    '<button class="btn btn-primary btn-sm" data-action="' + createAction + '">Create Rule</button></div>' +
    '<div class="card"><div class="card-b">' +
    (tableRows.length ? SC.table(cols, tableRows) : '<p class="page-sub">No rules yet. Create one to route leads or run actions on CRM events.</p>') +
    "</div></div>";
};

SC.autoCondSummary = function (conditions) {
  if (!conditions || (!conditions.items && !conditions.conditions)) return "(always)";
  var items = conditions.items || conditions.conditions || [];
  return items.slice(0, 3).map(function (c) {
    if (c.items) return "(group)";
    return (c.field || "?") + " " + (c.op || c.operator || "=") + " " + (Array.isArray(c.value) ? c.value.join("|") : (c.value != null ? c.value : ""));
  }).join("; ") || "(always)";
};

SC.openAssignmentRuleModal = function (rule) {
  rule = rule || {};
  var cond = rule.conditions && rule.conditions.items && rule.conditions.items[0] ? rule.conditions.items[0] : {};
  SC.modal("Assignment Rule",
    '<div class="form-grid">' +
    SC.field("Rule name", "asgName", rule.name || "") +
    SC.selectF("Entity", "asgEntity", ["lead", "opportunity", "conversation"], rule.entity_type || "lead") +
    SC.field("Priority (lower first)", "asgPriority", rule.priority != null ? rule.priority : 100) +
    SC.selectF("Strategy", "asgStrategy", ["user", "team", "round_robin", "territory", "product", "source", "campaign", "inherit"], rule.strategy || "user") +
    SC.field("Target user id", "asgUser", rule.target_user_id || "") +
    SC.field("Target team id", "asgTeam", rule.target_team_id || "") +
    SC.field("Round-robin pool (comma user ids)", "asgPool", (rule.pool || []).join(",")) +
    SC.field("Fallback user id", "asgFallback", rule.fallback_user_id || "") +
    SC.selectF("Fallback mode", "asgFallbackMode", ["fallback_user", "leave_unassigned"], rule.fallback_mode || "fallback_user") +
    SC.field("Condition field", "asgField", cond.field || "territory") +
    SC.selectF("Operator", "asgOp", ["equals", "not_equals", "contains", "in", "gte", "lte", "is_empty", "is_not_empty"], cond.op || cond.operator || "equals") +
    SC.field("Condition value", "asgValue", cond.value != null ? cond.value : "") +
    '<div class="field full"><label><input type="checkbox" id="asgStop"' + (rule.stop_processing !== false ? " checked" : "") + '> Stop processing when matched</label></div>' +
    '<div class="field full"><label><input type="checkbox" id="asgEnabled"' + (rule.enabled ? " checked" : "") + '> Enabled</label></div>' +
    "</div>",
    '<button class="btn" data-close-modal>Cancel</button>' +
    '<button class="btn btn-primary" data-action="auto-asg-save" data-id="' + (rule.id || "") + '" data-close-modal>Save</button>'
  );
};

SC.openAutomationRuleModal = function (rule) {
  rule = rule || {};
  var cond = rule.conditions && rule.conditions.items && rule.conditions.items[0] ? rule.conditions.items[0] : {};
  var act = (rule.actions && rule.actions[0]) || {};
  SC.modal("Automation Rule",
    '<div class="form-grid">' +
    SC.field("Rule name", "autoName", rule.name || "") +
    SC.selectF("Entity", "autoEntity", ["lead", "opportunity", "conversation", "activity", "handoff"], rule.entity_type || "lead") +
    SC.selectF("Trigger", "autoTrigger", [
      "lead_created", "lead_updated", "lead_stage_changed", "opportunity_created", "opportunity_stage_changed",
      "opportunity_won", "activity_created", "activity_completed", "inbound_message", "opportunity_stale", "lead_no_contact"
    ], rule.trigger || rule.trigger_key || "lead_created") +
    SC.field("Priority", "autoPriority", rule.priority != null ? rule.priority : 100) +
    SC.field("Condition field", "autoField", cond.field || "source") +
    SC.selectF("Operator", "autoOp", ["equals", "not_equals", "contains", "in", "gte", "lte", "is_empty", "is_not_empty"], cond.op || "equals") +
    SC.field("Condition value", "autoValue", cond.value != null ? cond.value : "") +
    SC.selectF("Action type", "autoAction", [
      "create_followup", "create_task", "notify_owner", "notify_user", "assign_user",
      "change_lead_stage", "change_lead_temperature", "set_priority", "add_note", "notify_mark_won"
    ], act.type || act.action || "create_followup") +
    SC.field("Action subject / message", "autoSubject", act.subject || act.message || "Automated follow-up") +
    SC.field("Due minutes / user id (if needed)", "autoExtra", act.due_minutes || act.user_id || 30) +
    '<div class="field full"><label><input type="checkbox" id="autoStop"' + (rule.stop_processing ? " checked" : "") + '> Stop processing</label></div>' +
    '<div class="field full"><label><input type="checkbox" id="autoEnabled"' + (rule.enabled ? " checked" : "") + '> Enabled</label></div>' +
    '<p class="page-sub">Won/Lost and Sales handoffs are not forced by stage actions — use domain flows.</p>' +
    "</div>",
    '<button class="btn" data-close-modal>Cancel</button>' +
    '<button class="btn btn-primary" data-action="auto-rule-save" data-id="' + (rule.id || "") + '" data-close-modal>Save</button>'
  );
};

SC.openSlaRuleModal = function (rule) {
  rule = rule || {};
  SC.modal("SLA Rule",
    '<div class="form-grid">' +
    SC.field("Name", "slaName", rule.name || "") +
    SC.selectF("Entity", "slaEntity", ["lead", "opportunity", "conversation"], rule.entity_type || "lead") +
    SC.selectF("SLA type", "slaType", ["first_response", "follow_up", "next_action", "communication_response"], rule.sla_type || "first_response") +
    SC.field("Target minutes", "slaMinutes", rule.target_minutes || 60) +
    SC.field("Condition field (optional)", "slaField", "") +
    SC.field("Condition value", "slaValue", "") +
    '<div class="field full"><label><input type="checkbox" id="slaEnabled"' + (rule.enabled ? " checked" : "") + '> Enabled</label></div>' +
    '<p class="page-sub">Elapsed time (not business hours) in this phase.</p>' +
    "</div>",
    '<button class="btn" data-close-modal>Cancel</button>' +
    '<button class="btn btn-primary" data-action="auto-sla-save" data-id="' + (rule.id || "") + '" data-close-modal>Save</button>'
  );
};

