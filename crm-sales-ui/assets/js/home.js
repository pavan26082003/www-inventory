/* Home module — combined CRM + Sales overview (live /api/v1/home/dashboard).
   Only shown when both CRM and Sales entitlements are active. */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.formatHomeKpiValue = function (kpi) {
  if (!kpi) return "—";
  if (kpi.money) return SC.inrL(Number(kpi.value || 0));
  var v = kpi.value;
  if (v == null) return "—";
  if (kpi.suffix) return String(v) + kpi.suffix;
  return String(v);
};

SC.pages.home = function () {
  if (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser() && typeof SC.salespersonDesk === "function") return SC.salespersonDesk();
  var hd = (SC.state && SC.state.homeDashboard) || null;
  var loading = !!(SC.state && SC.state.homeDashboardPending);
  var err = (SC.state && SC.state.homeDashboardError) || "";

  if (!hd && loading) {
    return SC.crumbs([{ href: "#home", label: "Home" }]) +
      SC.pageHead("Home Dashboard", "Loading live CRM and Sales metrics…") +
      '<div class="card"><div class="card-b page-sub">Fetching unified dashboard from the database…</div></div>';
  }

  if (!hd && err) {
    return SC.crumbs([{ href: "#home", label: "Home" }]) +
      SC.pageHead("Home Dashboard", "Unable to load the combined view.") +
      '<div class="card"><div class="card-b"><p class="page-sub">' + SC.esc(err) +
      '</p><button type="button" class="btn btn-sm btn-primary" data-action="refresh-route">Retry</button></div></div>';
  }

  hd = hd || {};
  var apiKpis = Array.isArray(hd.kpis) ? hd.kpis : [];
  var journey = Array.isArray(hd.journey_funnel) ? hd.journey_funnel : [];
  var pipeStages = Array.isArray(hd.pipeline_by_stage) ? hd.pipeline_by_stage : [];
  var target = hd.target || {};
  var sources = Array.isArray(hd.sources) ? hd.sources : [];
  var recentLeads = Array.isArray(hd.recent_leads) ? hd.recent_leads : [];
  var hotOpps = Array.isArray(hd.hot_opportunities) ? hd.hot_opportunities : [];
  var note = hd.note || "Qualified leads are not revenue — only Won deals count toward sales.";

  var targetAmt = Number(target.target || 0);
  var achieved = Number(target.achieved || 0);
  var achPct = Number(target.pct != null ? target.pct : (targetAmt > 0 ? Math.round(achieved / targetAmt * 1000) / 10 : 0));
  var remaining = Number(target.remaining != null ? target.remaining : Math.max(0, targetAmt - achieved));
  var openPipeline = 0;
  apiKpis.forEach(function (k) {
    if (k && k.key === "open_pipeline") openPipeline = Number(k.value || 0);
  });

  var kpiHtml = apiKpis.length
    ? apiKpis.map(function (k) {
        return SC.kpi(k.label || k.key, SC.formatHomeKpiValue(k), k.href || "#home");
      }).join("")
    : '<p class="page-sub">No KPI data yet. Create CRM leads and Sales deals to populate Home.</p>';

  var pipeFunnel = pipeStages.length
    ? pipeStages.map(function (s) {
        return { stage: s.stage || s.name || "—", value: Number(s.count != null ? s.count : (s.value || 0)) };
      })
    : journey.map(function (j) { return { stage: j.stage, value: Number(j.value || 0) }; });

  var sourceRows = sources.map(function (s) {
    return {
      name: s.name || s.source || "—",
      v: Number(s.v != null ? s.v : (s.leads != null ? s.leads : 0)) || 0
    };
  });

  return SC.crumbs([{ href: "#home", label: "Home" }]) +
    SC.pageHead(
      hd.title || "Home Dashboard",
      hd.subtitle || "One view across lead generation, qualification, pipeline, revenue and targets.",
      '<a class="btn btn-sm" href="#crm/leads">CRM Leads</a> <a class="btn btn-sm" href="#sales/pipeline">Sales Pipeline</a>'
    ) +
    '<div class="home-journey card" style="margin-bottom:12px"><div class="card-b">' +
      '<div class="home-journey-label">Business flow</div>' +
      '<div class="home-journey-steps">' +
        '<span>Lead capture</span><i data-lucide="chevron-right"></i>' +
        '<span>Qualify</span><i data-lucide="chevron-right"></i>' +
        '<span>CRM Opportunity</span><i data-lucide="chevron-right"></i>' +
        '<span>Won → Handoff</span><i data-lucide="chevron-right"></i>' +
        '<span>Quote / Order</span><i data-lucide="chevron-right"></i>' +
        '<span>Won revenue</span>' +
      "</div>" +
      '<div class="page-sub" style="margin-top:6px">' + SC.esc(note) + "</div>" +
    "</div></div>" +
    '<div class="grid g-4 home-kpi-grid" style="margin-bottom:14px">' + kpiHtml + "</div>" +
    '<div class="grid g-2" style="margin-bottom:14px">' +
      '<div class="card"><div class="card-h">End-to-end conversion</div><div class="card-b">' +
        (journey.length ? SC.funnelChart(journey) : '<p class="page-sub">No conversion data yet.</p>') +
      "</div></div>" +
      '<div class="card"><div class="card-h">Sales pipeline by stage</div><div class="card-b">' +
        (pipeFunnel.some(function (x) { return x.value > 0; })
          ? SC.funnelChart(pipeFunnel)
          : '<p class="page-sub">No open deals in pipeline.</p>') +
      "</div></div>" +
    "</div>" +
    '<div class="grid g-2" style="margin-bottom:14px">' +
      '<div class="card"><div class="card-h">Lead sources</div><div class="card-b">' +
        (sourceRows.length ? SC.barChart(sourceRows, "v", "name") : '<p class="page-sub">No source mix yet.</p>') +
      "</div></div>" +
      '<div class="card"><div class="card-h">Target progress</div><div class="card-b">' +
        (targetAmt > 0
          ? ('<div class="meter-lg">' + SC.inr(targetAmt) + "</div>" +
            '<div class="page-sub">Monthly sales target</div>' +
            '<div style="margin:12px 0 6px;display:flex;justify-content:space-between"><strong>Achieved ' + SC.inr(achieved) + "</strong><strong>" + achPct + "%</strong></div>" +
            '<div class="progress ok"><span style="width:' + Math.min(100, achPct) + '%"></span></div>' +
            '<div style="margin-top:8px;color:var(--text-3)">Remaining ' + SC.inr(remaining) +
            " · Pipeline " + SC.inrL(openPipeline) + "</div>")
          : '<p class="page-sub">No sales target configured for this period.</p>') +
      "</div></div>" +
    "</div>" +
    '<div class="grid g-2">' +
      '<div class="card"><div class="card-h">Recent leads</div><div class="card-b">' +
        (recentLeads.length
          ? SC.table(["Lead", "Company", "Status", "Owner"], recentLeads.map(function (l) {
              var status = typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(l) : (l.status || "—");
              return { cells: [
                '<a href="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.contact || l.name || l.id) + "</a>",
                SC.esc(l.company || l.company_name || "—"),
                SC.statusChip(status),
                SC.esc(l.owner || "—")
              ]};
            }))
          : '<p class="page-sub">No CRM leads yet.</p>') +
      "</div></div>" +
      '<div class="card"><div class="card-h">Top open opportunities</div><div class="card-b">' +
        (hotOpps.length
          ? SC.table(["Opportunity", "Buyer", "Stage", "Value"], hotOpps.map(function (o) {
              return { cells: [
                '<a href="#sales/opportunities/' + SC.esc(o.id) + '">' + SC.esc(o.name || o.id) + "</a>",
                SC.esc(o.company || "—"),
                SC.statusChip(o.stage || "—"),
                SC.inr(o.amount || 0)
              ]};
            }))
          : '<p class="page-sub">No open Sales opportunities.</p>') +
      "</div></div>" +
    "</div>" +
    (typeof SC.roleWorkspaceHtml === "function" ? SC.roleWorkspaceHtml(hd.role_workspace, true) : "");
};
