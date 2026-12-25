window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.salesPeriodPresets = [
  ["this_month", "This Month"],
  ["last_month", "Last Month"],
  ["quarter", "Quarter"],
  ["year", "Year"]
];

SC.salesDashQuery = function () {
  var parts = ["period=" + encodeURIComponent((SC.state && SC.state.salesPeriod) || "this_month")];
  var t = (SC.state && SC.state.salesType) || "";
  if (t && t !== "All Sales") {
    parts.push("type=" + encodeURIComponent(t));
    parts.push("sales_type=" + encodeURIComponent(t));
  }
  return parts.join("&");
};

SC.loadSalesDashboard = function (preset) {
  if (!SC.api) return;
  preset = preset || (SC.state && SC.state.salesPeriod) || "this_month";
  SC.state.salesPeriod = preset;
  SC.state.loadedLists.dashboard = false;
  var jobs = [
    SC.api("dashboard?" + SC.salesDashQuery()),
    SC.api("dashboard/layout?module=sales").catch(function () { return null; }),
    SC.api("reports/saved?module=sales").catch(function () { return { items: [] }; })
  ];
  Promise.all(jobs).then(function (parts) {
    SC.state.dashboard = parts[0] || {};
    SC.applyDashPack("sales", parts[1], parts[2]);
    SC.state.loadedLists.dashboard = true;
    if (typeof SC.route === "function") SC.route();
  }).catch(function (err) {
    SC.state.dashboard = { error: (err && err.message) || "Dashboard failed" };
    SC.state.loadedLists.dashboard = true;
    if (typeof SC.route === "function") SC.route();
  });
};

SC.defaultDashLayout = {
  sales: { widgets: [
    { id: "kpi:open_inquiries", span: 1 }, { id: "kpi:open_deals", span: 1 },
    { id: "kpi:pipeline_value", span: 1 }, { id: "kpi:expected_value", span: 1 },
    { id: "kpi:open_quotations", span: 1 }, { id: "kpi:quotes_awaiting", span: 1 },
    { id: "kpi:orders_period", span: 1 }, { id: "kpi:order_value_period", span: 1 },
    { id: "kpi:outstanding", span: 1 }, { id: "kpi:collected_period", span: 1 },
    { id: "kpi:won_deals", span: 1 }, { id: "kpi:lost_deals", span: 1 },
    { id: "kpi:win_rate", span: 1 }, { id: "kpi:avg_cycle", span: 1 },
    { id: "kpi:crm_handoffs", span: 1 }, { id: "kpi:sales_target", span: 1 },
    { id: "todays_work", span: 4 }, { id: "target", span: 2 }, { id: "pipeline", span: 2 }, { id: "attention", span: 4 }
  ]},
  crm: { widgets: [
    { id: "kpi:total_leads", span: 1 }, { id: "kpi:new_leads", span: 1 },
    { id: "kpi:qualified", span: 1 }, { id: "kpi:open_opps", span: 1 },
    { id: "kpi:pipeline", span: 1 }, { id: "kpi:sales_ready", span: 1 },
    { id: "kpi:handed", span: 1 }, { id: "kpi:weighted", span: 1 },
    { id: "kpi:won_rev", span: 1 }, { id: "kpi:lost_rev", span: 1 },
    { id: "kpi:conversion", span: 1 }, { id: "kpi:followups", span: 1 },
    { id: "kpi:overdue_fu", span: 1 }, { id: "kpi:closing", span: 1 },
    { id: "source", span: 2 }, { id: "funnel", span: 2 },
    { id: "trend", span: 2 }, { id: "owners", span: 2 },
    { id: "recent", span: 2 }, { id: "activities", span: 2 }
  ]}
};

SC.applyDashPack = function (mod, pack, reports) {
  SC.state.dashLayouts = SC.state.dashLayouts || {};
  SC.state.dashCatalog = SC.state.dashCatalog || {};
  SC.state.savedReports = SC.state.savedReports || {};
  if (pack && pack.layout) SC.state.dashLayouts[mod] = pack.layout;
  else if (!SC.state.dashLayouts[mod]) SC.state.dashLayouts[mod] = JSON.parse(JSON.stringify(SC.defaultDashLayout[mod] || { widgets: [] }));
  if (pack && pack.catalog) SC.state.dashCatalog[mod] = pack.catalog;
  var items = (reports && reports.items) || (pack && pack.saved_reports) || [];
  if (items && items.length) SC.state.savedReports[mod] = items;
};

SC.expandDashWidgets = function (mod, widgets) {
  var defs = ((SC.defaultDashLayout[mod] || {}).widgets || []).filter(function (w) {
    return String(w.id || "").indexOf("kpi:") === 0;
  });
  var out = [];
  (widgets || []).forEach(function (w) {
    if ((w.id || "") === "kpis") {
      defs.forEach(function (d) { out.push({ id: d.id, span: 1 }); });
    } else {
      if (String(w.id || "").indexOf("kpi:") === 0) w = { id: w.id, span: 1 };
      out.push(w);
    }
  });
  return out;
};

SC.dashLayoutFor = function (mod) {
  var lay = SC.state.dashLayouts && SC.state.dashLayouts[mod];
  var widgets = lay && lay.widgets && lay.widgets.length
    ? lay.widgets
    : ((SC.defaultDashLayout[mod] || {}).widgets || []);
  return { widgets: SC.expandDashWidgets(mod, widgets) };
};

SC.dashEditing = function (mod) {
  return !!(SC.state.dashEdit && SC.state.dashEdit[mod]);
};

SC.dashToolbar = function (mod) {
  var editing = SC.dashEditing(mod);
  var catalog = (SC.state.dashCatalog && SC.state.dashCatalog[mod]) || [];
  var used = {};
  (SC.dashLayoutFor(mod).widgets || []).forEach(function (w) { used[w.id] = true; });
  var unused = catalog.filter(function (c) { return !used[c.id]; });
  var html = '<div class="dash-toolbar">';
  if (!editing) {
    html += '<button type="button" class="btn btn-sm btn-primary" data-action="dash-customize" data-module="' + mod + '">Customize dashboard</button>';
  } else {
    html += '<button type="button" class="btn btn-sm btn-primary" data-action="dash-save-layout" data-module="' + mod + '">Save layout</button>';
    html += '<button type="button" class="btn btn-sm" data-action="dash-reset-layout" data-module="' + mod + '">Reset default</button>';
    html += '<button type="button" class="btn btn-sm" data-action="dash-cancel-edit" data-module="' + mod + '">Done</button>';
    if (unused.length) {
      html += '<select class="select" data-dash-add="' + mod + '" style="max-width:280px">';
      html += '<option value="">Add KPI or widget…</option>';
      unused.forEach(function (c) {
        html += '<option value="' + SC.esc(c.id) + '">' + SC.esc(c.label) + "</option>";
      });
      html += "</select>";
      html += '<button type="button" class="btn btn-sm" data-action="dash-add-widget" data-module="' + mod + '">Add</button>';
    }
    html += '<span class="page-sub">Drag order with Up/Down. Changes save to your account.</span>';
  }
  html += "</div>";
  return html;
};

SC.dashWrap = function (mod, widget, inner) {
  var id = widget.id || "";
  var isKpi = String(id).indexOf("kpi:") === 0;
  var span = isKpi ? 1 : (widget.span === 4 ? 4 : (widget.span === 2 ? 2 : 1));
  var editing = SC.dashEditing(mod);
  var bar = "";
  var spanLabel = span === 4 ? "Full" : (span === 2 ? "Half" : "Quarter");
  if (editing) {
    bar = '<div class="dash-wid-bar">' +
      '<button type="button" class="dash-wid-btn" title="Move up" data-action="dash-move-widget" data-dir="up" data-module="' + mod + '" data-wid="' + SC.esc(id) + '">Up</button>' +
      '<button type="button" class="dash-wid-btn" title="Move down" data-action="dash-move-widget" data-dir="down" data-module="' + mod + '" data-wid="' + SC.esc(id) + '">Down</button>' +
      (isKpi ? "" : '<button type="button" class="dash-wid-btn" title="Resize widget" data-action="dash-span-widget" data-module="' + mod + '" data-wid="' + SC.esc(id) + '">' + spanLabel + "</button>") +
      '<button type="button" class="dash-wid-btn danger" title="Remove" data-action="dash-remove-widget" data-module="' + mod + '" data-wid="' + SC.esc(id) + '">Remove</button>' +
      "</div>";
  }
  return '<div class="dash-wid span-' + span + (editing ? " editing" : "") + (isKpi ? " is-kpi" : "") + '" data-wid="' + SC.esc(id) + '">' + bar + inner + "</div>";
};

SC.dashBoard = function (mod, parts) {
  return '<div class="dash-board">' + (parts || []).join("") + "</div>";
};

SC.reportWidgetHtml = function (mod, widget) {
  var rid = widget.report_id || "";
  var key = widget.report_key || (String(widget.id || "").indexOf("report:") === 0 ? String(widget.id).slice(7) : "");
  var items = ((SC.state.savedReports && SC.state.savedReports[mod]) || []).concat(mod === "crm" ? (SC.state.crmSavedReports || []) : []);
  var found = null;
  items.forEach(function (r) {
    if ((rid && String(r.id) === String(rid)) || (key && (r.report_key === key || r.dataset === key))) found = r;
  });
  var name = (found && found.name) || widget.name || key || ("Report #" + rid);
  var hrefKey = (found && found.report_key) || key;
  var href = "#" + mod + "/reports/" + (rid
    ? ("saved-" + rid)
    : encodeURIComponent(hrefKey || ""));
  return '<div class="card card-lift"><div class="card-h">Pinned report</div><div class="card-b">' +
    "<strong>" + SC.esc(name) + "</strong>" +
    '<p class="page-sub">' + SC.esc((found && (found.dataset || found.viz || found.report_key)) || "Saved report") + "</p>" +
    '<a class="btn btn-sm btn-primary" href="' + href + '">Open report</a></div></div>';
};

SC.dashApi = function (mod) {
  return mod === "crm" && typeof SC.crmApi === "function" ? SC.crmApi : SC.api;
};

SC.mutateDashLayout = function (mod, fn) {
  SC.state.dashLayouts = SC.state.dashLayouts || {};
  var lay = SC.dashLayoutFor(mod);
  var next = { widgets: (lay.widgets || []).map(function (w) { return Object.assign({}, w); }) };
  fn(next);
  SC.state.dashLayouts[mod] = next;
  if (typeof SC.route === "function") SC.route();
};

SC.persistDashLayout = function (mod, reset) {
  var api = SC.dashApi(mod);
  if (!api) return;
  var path = reset ? "dashboard/layout/reset" : "dashboard/layout";
  var body = reset ? { module: mod } : { module: mod, widgets: (SC.dashLayoutFor(mod).widgets || []) };
  api(path, { method: "POST", body: body }).then(function (pack) {
    SC.applyDashPack(mod, pack, { items: pack && pack.saved_reports });
    if (typeof SC.toast === "function") SC.toast(reset ? "Dashboard reset" : "Dashboard saved");
    if (typeof SC.route === "function") SC.route();
  }).catch(function (err) {
    if (typeof SC.toast === "function") SC.toast((err && err.message) || "Could not save dashboard", true);
  });
};

SC.dealProductHref = function (o) {
  var id = o && o.id ? o.id : "";
  var quotes = typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o || {}) : [];
  var open = (quotes || []).filter(function (q) {
    var st = String(q.status || "");
    return !q.locked && st !== "Accepted" && st !== "Rejected" && st !== "Cancelled" && st !== "Converted to Order";
  })[0];
  if (open && open.id) return "#sales/quotations/" + encodeURIComponent(open.id);
  return "#sales/quotations/new?opp=" + encodeURIComponent(id);
};

SC.quotePreviewHtml = function (q) {
  if (!q) return "<p>Open a quotation first.</p>";
  var lines = (q.items || []).map(function (line) {
    return "<tr><td>" + SC.esc(line.name || line.product || "Item") + "</td><td>" + SC.esc(String(line.qty || line.quantity || "")) + "</td><td>" + SC.inr(line.amount || line.line_total || 0) + "</td></tr>";
  }).join("");
  return "<p><strong>" + SC.esc(q.id || "") + "</strong> · " + SC.esc(q.customer || q.company || "") + "</p>" +
    (lines
      ? '<table class="data"><thead><tr><th>Product</th><th>Qty</th><th>Amount</th></tr></thead><tbody>' + lines + "</tbody></table>"
      : '<p class="page-sub">This quotation has no product lines yet.</p>') +
    "<p>Total " + SC.inr(q.total || 0) + "</p>" +
    '<p class="page-sub">The PDF file is created when this quotation is emailed. This preview uses the products saved on the quotation.</p>';
};

SC.quoteActionsHtml = function (q) {
  if (!q) return "";
  var st = String(q.status || "");
  var locked = q.locked || st === "Accepted" || st === "Converted to Order" || st === "Rejected" || st === "Cancelled";
  var parts = [];
  if (st === "Draft" || st === "Under Negotiation" || st === "Negotiation") {
    parts.push('<button class="btn btn-sm" data-action="submit-approval">Submit approval</button>');
  }
  if (!locked && (st === "Draft" || st === "Approved" || st === "Under Negotiation" || st === "Negotiation" || st === "Sent" || st === "Viewed")) {
    parts.push('<a class="btn btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId }) + '">Email</a>');
    parts.push('<button class="btn btn-sm" data-action="revise-quote">Revise</button>');
  }
  if (st === "Approved" || st === "Sent" || st === "Viewed" || st === "Under Negotiation" || st === "Negotiation") {
    parts.push('<button class="btn btn-sm btn-ok" data-action="accept-offer" data-id="' + q.id + '">Accept</button>');
    parts.push('<button class="btn btn-sm btn-danger" data-action="reject-offer" data-id="' + q.id + '">Reject</button>');
  }
  if (st === "Draft") {
    parts.push('<button class="btn btn-sm" data-action="preview-quote">Preview</button>');
  }
  if (q.pdf_path) {
    parts.push('<button class="btn btn-sm" data-action="pdf-quote">PDF</button>');
  }
  if (st === "Accepted" || st === "Converted to Order") {
    parts.push('<button class="btn btn-sm" data-action="create-proforma" data-id="' + SC.esc(q.id) + '">Create proforma</button>');
    parts.push('<a class="btn btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId, kind: "invoice" }) + '">Email invoice</a>');
    parts.push('<a class="btn btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId, kind: "follow_up" }) + '">Follow up</a>');
    parts.push(q.order_id
      ? '<a class="btn btn-primary btn-sm" href="#sales/orders/' + SC.esc(q.order_id) + '">Open Sales Order</a>'
      : '<a class="btn btn-primary btn-sm" href="#sales/orders/new?quote=' + encodeURIComponent(q.id) + '">Create Sales Order</a>');
  } else if (!locked) {
    parts.push('<a class="btn btn-sm" href="#sales/orders/new?quote=' + encodeURIComponent(q.id) + '">Convert to SO</a>');
  }
  if (q.oppId) parts.push('<a class="btn btn-sm" href="#sales/opportunities/' + q.oppId + '">View deal</a>');
  return parts.join(" ");
};

SC.orderActionsHtml = function (o) {
  if (!o) return "";
  var st = String(o.status || "");
  var parts = [];
  parts.push('<a class="btn btn-sm" href="' + SC.emailHref({ order: o.id }) + '">Email</a>');
  if (st === "Draft") parts.push('<button class="btn btn-primary btn-sm" data-action="confirm-order" data-id="' + o.id + '">Confirm order</button>');
  if (st !== "Cancelled" && st !== "Delivered" && st !== "Closed") {
    parts.push('<button class="btn btn-sm" data-action="order-stock" data-id="' + o.id + '">Stock request</button>');
    if (["Confirmed", "Ready to Pack", "Packed", "Dispatched", "In Transit", "Partially Delivered"].indexOf(st) >= 0) {
      parts.push('<button class="btn btn-sm" data-action="order-pack" data-id="' + o.id + '">Pack</button>');
      parts.push('<button class="btn btn-sm" data-action="order-dispatch" data-id="' + o.id + '">Dispatch</button>');
      parts.push('<button class="btn btn-sm btn-ok" data-action="order-deliver" data-id="' + o.id + '">Confirm delivery</button>');
    }
  }
  if (st !== "Cancelled") {
    parts.push('<button class="btn btn-sm" data-action="create-invoice" data-id="' + o.id + '">Invoice</button>');
    parts.push('<a class="btn btn-sm" href="#sales/returns/new?order=' + encodeURIComponent(o.id) + '">Raise return</a>');
  }
  return parts.join(" ");
};

SC.pages.salesDashboard = function () {
  if (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser() && typeof SC.salespersonDesk === "function") return SC.salespersonDesk();
  if (SC.isSupport() && !SC.isAdmin()) { /* support can still see dashboard */ }
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var dash = (SC.state && SC.state.dashboard) || {};
  var k = dash.kpis || dash || {};
  if (live && !SC.state.loadedLists.dashboard && !dash.kpis && Object.keys(k).length < 3) {
    return SC.empty("Loading Sales dashboard…");
  }
  var opps = SC.filteredOpps();
  var open = opps.filter(SC.isOpenStage);
  var won = opps.filter(SC.isClosedWon);
  var lost = opps.filter(SC.isClosedLost);
  var openVal = k.open_pipeline != null ? Number(k.open_pipeline) : (live ? 0 : open.reduce(function (s, o) { return s + o.amount; }, 0));
  var weighted = k.weighted_pipeline != null ? Number(k.weighted_pipeline) : (live ? 0 : open.reduce(function (s, o) { return s + o.amount * o.prob / 100; }, 0));
  var wonVal = k.won_revenue != null ? Number(k.won_revenue) : (live ? 0 : won.reduce(function (s, o) { return s + (o.offer || o.amount); }, 0));
  var lostVal = k.lost_revenue != null ? Number(k.lost_revenue) : (live ? 0 : lost.reduce(function (s, o) { return s + o.amount; }, 0));
  var pendingQ = k.pending_quotations != null ? Number(k.pending_quotations) : 0;
  var awaitQ = k.quotations_awaiting_response != null ? Number(k.quotations_awaiting_response) : 0;
  var pendingSO = k.pending_orders != null ? Number(k.pending_orders) : 0;
  var ordersMo = k.orders_this_month != null ? Number(k.orders_this_month) : 0;
  var orderValMo = k.order_value_this_month != null ? Number(k.order_value_this_month) : 0;
  var outstanding = k.outstanding_invoices != null ? Number(k.outstanding_invoices) : 0;
  var collectedMo = k.collected_this_month != null ? Number(k.collected_this_month) : (k.collected_payments != null ? Number(k.collected_payments) : 0);
  var target = k.sales_target != null ? Number(k.sales_target) : 0;
  var achieved = k.sales_achieved != null ? Number(k.sales_achieved) : 0;
  var pct = target > 0 ? Math.round(achieved / target * 1000) / 10 : 0;
  var preset = (SC.state && SC.state.salesPeriod) || "this_month";
  var periodBtns = SC.salesPeriodPresets.map(function (p) {
    return '<button type="button" class="btn btn-sm' + (preset === p[0] ? " btn-primary" : "") + '" data-action="sales-period" data-preset="' + p[0] + '">' + p[1] + "</button>";
  }).join("");
  var pipelineStages = (k.pipeline_by_stage || dash.pipeline_by_stage || []);
  var todaysWork = (k.todays_work || dash.todays_work || []);
  var openCount = k.open_opportunities != null ? Number(k.open_opportunities) : (live ? 0 : open.length);
  var wonCount = k.won_opportunities != null ? Number(k.won_opportunities) : (live ? 0 : won.length);
  var lostCount = k.lost_deals != null ? Number(k.lost_deals) : (live ? 0 : lost.length);
  var avgDeal = k.average_deal != null ? Number(k.average_deal) : 0;
  var winRate = k.win_rate != null ? Number(k.win_rate) : 0;
  var cycle = k.average_sales_cycle_days != null ? Number(k.average_sales_cycle_days) : 0;
  var openInq = k.open_inquiries != null ? Number(k.open_inquiries) : 0;
  var handoffs = k.crm_handoffs_pending != null ? Number(k.crm_handoffs_pending) : 0;
  var periodLabel = (k.period && k.period.label) || "";
  var ordersLabel = preset === "this_month" ? "Orders This Month" : ("Orders · " + (periodLabel || "period"));
  var orderValLabel = preset === "this_month" ? "Order Value (Month)" : ("Order Value · " + (periodLabel || "period"));
  var collectedLabel = preset === "this_month" ? "Collected This Month" : ("Collected · " + (periodLabel || "period"));
  var kpiCards = {
    "kpi:open_inquiries": SC.kpi("Open Inquiries", openInq, "#sales/inquiries"),
    "kpi:open_deals": SC.kpi("Open Deals", openCount, "#sales/opportunities"),
    "kpi:pipeline_value": SC.kpi("Pipeline Value", SC.inrL(openVal), "#sales/pipeline"),
    "kpi:expected_value": SC.kpi("Expected Value", SC.inrL(weighted), "#sales/pipeline"),
    "kpi:open_quotations": SC.kpi("Open Quotations", pendingQ, "#sales/quotations"),
    "kpi:quotes_awaiting": SC.kpi("Quotes Awaiting Response", awaitQ, "#sales/quotations"),
    "kpi:orders_period": SC.kpi(ordersLabel, ordersMo, "#sales/orders"),
    "kpi:order_value_period": SC.kpi(orderValLabel, SC.inrL(orderValMo), "#sales/orders"),
    "kpi:outstanding": SC.kpi("Outstanding Invoices", SC.inrL(outstanding), "#sales/invoices"),
    "kpi:collected_period": SC.kpi(collectedLabel, SC.inrL(collectedMo), "#sales/payments"),
    "kpi:won_deals": SC.kpi("Won Deals", wonCount, "#sales/opportunities?view=won"),
    "kpi:lost_deals": SC.kpi("Lost Deals", lostCount, "#sales/opportunities?view=lost"),
    "kpi:win_rate": SC.kpi("Win Rate", winRate + "%", "#sales/reports"),
    "kpi:avg_cycle": SC.kpi("Avg Sales Cycle", cycle ? (cycle + " d") : "—", "#sales/opportunities"),
    "kpi:crm_handoffs": SC.kpi("CRM Handoffs Pending", handoffs, "#crm/opportunities"),
    "kpi:sales_target": SC.kpi("Sales Target", SC.inrL(target), "#sales/targets")
  };
  var attention = (k.attention_required || dash.attention_required || []);
  var attentionHtml = attention.length
    ? '<div class="card card-lift attention-panel" style="margin-top:18px"><div class="card-h">Attention Required</div><div class="card-b attention-list">' +
      attention.map(function (a) {
        return '<a class="attention-row" href="' + SC.esc(a.href || "#sales/dashboard") + '">' +
          '<span class="attention-label">' + SC.esc(a.label || a.key) + "</span>" +
          '<span class="attention-count">' + SC.esc(String(a.count != null ? a.count : "")) + "</span></a>";
      }).join("") + "</div></div>"
    : "";
  var stages = SC.pipelineStages().filter(function (s) { return s !== "On Hold"; });
  var pipeFunnel = stages.map(function (st) {
    var items = opps.filter(function (o) { return o.stage === st; });
    return { stage: st, value: items.length || (st === "Won" ? won.length : 0) };
  });
  var extra = SC.salesTypeSelect() + '<div class="toolbar" style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap">' + periodBtns + "</div>" + SC.dashToolbar("sales");
  var chartsLiveNote = live ? "" : "";
  var pipelineTable = pipelineStages.length
    ? SC.table(["Stage", "Deals", "Value", "Expected"], pipelineStages.map(function (s) {
        return { cells: [SC.esc(s.stage), String(s.count || 0), SC.inrL(s.value || 0), SC.inrL(s.expected_value || 0)] };
      }))
    : (pipeFunnel.some(function (x) { return x.value > 0; }) ? SC.funnelChart(pipeFunnel) : '<p class="page-sub">No open deals in pipeline.</p>');
  var todaysHtml = todaysWork.length
    ? '<div class="card card-lift"><div class="card-h">Today&apos;s Work</div><div class="card-b attention-list">' +
      todaysWork.map(function (w) {
        return '<a class="attention-row" href="' + SC.esc(w.href || "#sales/activities") + '">' +
          '<span class="attention-label">' + SC.esc(w.subject || w.type) + "</span>" +
          '<span class="chip">' + SC.esc(w.type || "") + "</span></a>";
      }).join("") + "</div></div>"
    : '<div class="card card-lift"><div class="card-h">Today&apos;s Work</div><div class="card-b page-sub">No activities due today.</div></div>';
  var targetHtml = '<div class="card card-lift"><div class="card-h">Monthly sales target</div><div class="card-b">' +
    (target > 0 ? (
    '<div class="meter-lg">' + SC.inr(target) + "</div>" +
    (periodLabel ? '<div class="page-sub">' + SC.esc(periodLabel) + "</div>" : "") +
    '<div style="margin:12px 0 6px;display:flex;justify-content:space-between"><strong>Achieved ' + SC.inr(achieved) + "</strong><strong>" + pct + "%</strong></div>" +
    '<div class="progress ok"><span style="width:' + Math.min(100, pct) + '%"></span></div>' +
    '<div style="margin-top:8px;color:var(--text-3)">Remaining ' + SC.inr(Math.max(0, target - achieved)) + "</div>"
    ) : '<p class="page-sub">No active target configured. Set targets in Sales Settings.</p>') +
    "</div></div>";
  var pipelineHtml = '<div class="card card-lift"><div class="card-h">Pipeline by stage</div><div class="card-b">' + pipelineTable + "</div></div>";
  var collectionsHtml = '<div class="card card-lift"><div class="card-h">Collections snapshot</div><div class="card-b"><div class="kv">' +
    "<dt>Outstanding</dt><dd>" + SC.inrL(outstanding) + "</dd>" +
    "<dt>Collected this month</dt><dd>" + SC.inrL(collectedMo) + "</dd>" +
    "<dt>Orders this month</dt><dd>" + String(ordersMo) + "</dd></div></div></div>";
  var quotesHtml = '<div class="card card-lift"><div class="card-h">Quotations snapshot</div><div class="card-b"><div class="kv">' +
    "<dt>Open quotations</dt><dd>" + String(pendingQ) + "</dd>" +
    "<dt>Awaiting response</dt><dd>" + String(awaitQ) + "</dd>" +
    "<dt>Pending orders</dt><dd>" + String(pendingSO) + "</dd></div></div></div>";
  var map = Object.assign({}, kpiCards, {
    todays_work: todaysHtml,
    target: targetHtml,
    pipeline: pipelineHtml,
    attention: attentionHtml,
    collections: collectionsHtml,
    quotes: quotesHtml
  });
  var assembled = (SC.dashLayoutFor("sales").widgets || []).map(function (w) {
    var inner = String(w.id || "").indexOf("report:") === 0 ? SC.reportWidgetHtml("sales", w) : (map[w.id] || "");
    if (!inner) return "";
    return SC.dashWrap("sales", w, inner);
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Dashboard" }]) +
    SC.pageHead("Sales Dashboard", "Pipeline, collections and targets" + (periodLabel ? (" · " + periodLabel) : "") + ". Customize widgets for your role.", extra) +
    SC.dashBoard("sales", assembled) +
    chartsLiveNote +
    (live ? "" :
    '<div class="grid g-2" style="margin-top:14px">' +
    '<div class="card"><div class="card-h">Sales by product (demo)</div><div class="card-b">' + SC.barChart([{ name: "Controller", v: 22 }, { name: "Gateway", v: 18 }, { name: "Panel", v: 12 }, { name: "Plug", v: 9 }], "v", "name") + "</div></div>" +
    '<div class="card"><div class="card-h">Sales by territory (demo)</div><div class="card-b">' + SC.barChart([{ name: "West", v: 31 }, { name: "North", v: 24 }, { name: "South", v: 18 }, { name: "East", v: 9 }], "v", "name") + "</div></div></div>") +
    (typeof SC.roleWorkspaceHtml === "function" ? SC.roleWorkspaceHtml(k.role_workspace, false) : "");
};

function listShell(title, sub, actions, cols, rows, extra) {
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: location.hash.split("?")[0], label: title }]) +
    SC.pageHead(title, sub, (actions || "") + SC.salesTypeSelect()) +
    SC.filtersBar(extra || "") +
    SC.table(cols, rows, { check: true }) +
    SC.pager(rows.length, rows.length);
}

SC.pages.inquiries = function () {
  var rows = SC.filteredInquiries().map(function (i) {
    return { cells: [
      '<span class="linkish" data-go="#sales/inquiries/' + i.id + '">' + i.id + "</span>",
      SC.esc(i.company), SC.esc(i.contact), SC.esc(i.phone), SC.esc(i.product), String(i.qty),
      SC.inr(i.budget), SC.esc(i.territory), SC.esc(i.source), SC.esc(i.owner), SC.statusChip(i.status), i.created
    ]};
  });
  return listShell("Sales Inquiries", "Commercial inbound interest. Convert to an opportunity when you are ready to sell — no qualification score required.",
    '<a class="btn btn-primary btn-sm" href="#sales/inquiries/new">Create Inquiry</a>' + SC.ieButtons(),
    ["Inquiry", "Buyer / company", "Contact", "Phone", "Product", "Qty", "Budget", "Territory", "Source", "Owner", "Status", "Created"], rows);
};

SC.pages.inquiryNew = function () {
  return SC.crumbs([{ href: "#sales/inquiries", label: "Inquiries" }, { href: "#sales/inquiries/new", label: "New" }]) +
    SC.pageHead("Create inquiry", "Manual, import, or external source — all start here.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Buyer / company name", "company", "", true) +
    SC.field("Contact person", "contact", "", true) +
    SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    SC.selectF("Sales type", "type", SC_DATA.salesTypes.slice(1), "B2B Sales") +
    SC.selectF("Product / service", "product", SC_DATA.products.map(function (p) { return p.name; })) +
    SC.field("Quantity", "qty", "") + SC.field("Expected budget", "budget", "") +
    SC.field("Expected purchase date", "purchase", "2026-09-30") +
    SC.selectF("Territory", "territory", ["West", "South", "North", "East"]) +
    SC.selectF("Source", "source", ["Website", "IndiaMART", "Referral", "Walk-in", "Import", "External Source", "Repeat customer"]) +
    SC.selectF("Assigned salesperson", "owner", SC_DATA.owners.map(function (o) { return o.name; })) +
    '<div class="field full"><label>Inquiry details</label><textarea class="textarea"></textarea></div></div>' +
    '<div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end"><a class="btn" href="#sales/inquiries">Cancel</a>' +
    '<button class="btn btn-primary" data-action="save-inquiry">Save inquiry</button></div></div></div>';
};

SC.pages.inquiryDetail = function (id) {
  var i = SC.inqById(id);
  if (!i) return SC.empty("Inquiry not found");
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var tab = (h.q && h.q.tab) || "overview";
  var tabs = { overview: "Overview", activities: "Activities", timeline: "Timeline", deal: "Related Deal" };
  if (typeof SC.hydrateActivities === "function") SC.hydrateActivities(i.id);
  var acts = (SC_DATA.activities || []).filter(function (a) { return String(a.related || a.inquiry || "") === String(i.id); });
  var body = "";
  if (tab === "activities") {
    body = acts.length ? SC.table(["Activity", "Type", "Due", "Status"], acts.map(function (a) {
      return { cells: [SC.esc(a.subject || a.type), SC.esc(a.type), SC.esc(a.due || a.when || "—"), SC.statusChip(a.status || "Open")] };
    })) : '<p class="page-sub">No activities yet.</p>';
  } else if (tab === "timeline") {
    body = '<p class="page-sub">Created ' + SC.esc(i.created || "—") + (i.oppId ? " · Converted to " + i.oppId : "") + "</p>";
  } else if (tab === "deal") {
    body = i.oppId
      ? '<a class="btn btn-primary" href="#sales/opportunities/' + i.oppId + '">Open deal ' + i.oppId + "</a>"
      : '<p class="page-sub">Not converted yet.</p>';
  } else {
    body = '<div class="grid g-2"><div class="card"><div class="card-h">Customer / Prospect</div><div class="card-b"><div class="kv">' +
      "<dt>Company</dt><dd>" + SC.esc(i.company) + "</dd><dt>Contact</dt><dd>" + SC.esc(i.contact) + "</dd>" +
      "<dt>Phone</dt><dd>" + SC.esc(i.phone) + "</dd><dt>Email</dt><dd>" + SC.esc(i.email) + "</dd></div></div></div>" +
      '<div class="card"><div class="card-h">Requirement</div><div class="card-b"><div class="kv">' +
      "<dt>Product</dt><dd>" + SC.esc(i.product) + " × " + i.qty + "</dd><dt>Budget</dt><dd>" + SC.inr(i.budget) + "</dd>" +
      "<dt>Source</dt><dd>" + SC.esc(i.source) + "</dd><dt>Territory</dt><dd>" + SC.esc(i.territory) + "</dd></div></div></div></div>";
  }
  return SC.crumbs([{ href: "#sales/inquiries", label: "Inquiries" }, { href: "#sales/inquiries/" + id, label: id }]) +
    SC.pageHead(i.company, i.id + " · " + i.contact) +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(i.status) + '<span class="chip">' + SC.esc(i.type || "B2B") + "</span>" +
    '<span class="chip">Owner: ' + SC.esc(i.owner || "—") + '</span><span class="chip">Budget: ' + SC.inr(i.budget) + '</span></div>' +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">' +
    ((SC.canAssignWork && SC.canAssignWork()) ? '<button class="btn btn-sm" data-action="ops-assign" data-entity="lead" data-id="' + SC.esc(i.id) + '">Assign</button>' : "") +
    '<button class="btn btn-sm" data-action="log-call" data-id="' + i.id + '">Call</button>' +
    '<a class="btn btn-sm" href="' + SC.emailHref({ inquiry: i.id, kind: "general" }) + '">Email</a>' +
    '<button class="btn btn-sm" data-action="follow-up" data-id="' + i.id + '">Schedule follow-up</button>' +
    (i.status !== "Converted to Opportunity" ? '<button class="btn btn-primary btn-sm" data-action="inq-to-opp" data-id="' + i.id + '">Convert to Deal</button>' : '<a class="btn btn-sm" href="#sales/opportunities/' + i.oppId + '">Open deal</a>') +
    '<button class="btn btn-sm" data-action="inq-not" data-id="' + i.id + '">Mark not interested</button>' +
    '<button class="btn btn-sm" data-action="inq-close" data-id="' + i.id + '">Close</button></div>' +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#sales/inquiries/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.opportunities = function (params) {
  var view = (params && params.view) || "list";
  var opps = SC.filteredOpps();
  if (view === "won") opps = opps.filter(SC.isClosedWon);
  if (view === "lost") opps = opps.filter(SC.isClosedLost);
  if (view === "kanban") { return SC.renderDealKanban(); }
  var views = [["list", "List"], ["kanban", "Kanban"], ["won", "Won"], ["lost", "Lost"]];
  var rows = opps.map(function (o) {
    return { id: o.id, cells: [
      '<span class="linkish" data-go="#sales/opportunities/' + o.id + '">' + o.id + "</span>",
      '<span class="linkish" data-go="#sales/opportunities/' + o.id + '">' + SC.esc(o.name) + "</span>",
      SC.partyLink(o), SC.esc(o.contact), SC.esc(o.product), SC.inr(o.amount), SC.statusChip(o.stage),
      o.prob + "%", SC.esc(o.close), SC.esc(o.owner), SC.esc(o.source), o.overdue ? SC.statusChip("Overdue") : "—",
      (SC.canAssignWork && SC.canAssignWork())
        ? '<button class="btn btn-sm" data-action="ops-assign" data-entity="deal" data-id="' + SC.esc(String(o.id)) + '">Assign</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="deal" data-id="' + SC.esc(String(o.numeric_id || o.id)) + '" data-label="' + SC.esc(o.id) + '">Task</button>'
        : "—"
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/opportunities", label: "Deals" }]) +
    SC.pageHead("Deals", (SC.canAssignWork && SC.canAssignWork() ? "Team deals. Assign or reassign from this list. " : "Your deals. ") + opps.length + " records.",
      SC.salesTypeSelect() + '<a class="btn btn-primary btn-sm" href="#sales/opportunities/new">New Deal</a>' +
      ((SC.canAssignWork && SC.canAssignWork()) ? '<button class="btn btn-sm" data-action="ops-bulk" data-entity="deal">Bulk assign</button>' : "") + SC.ieButtons()) +
    '<div class="tabs">' + views.map(function (v) {
      return '<a class="tab' + (view === v[0] ? " active" : "") + '" href="#sales/opportunities?view=' + v[0] + '">' + v[1] + "</a>";
    }).join("") + "</div>" +
    SC.table(["ID", "Name", "Buyer", "Contact", "Product", "Value", "Stage", "Prob.", "Close", "Owner", "Source", "Follow-up", ""], rows, { check: true, table: "sales.opportunities", keys: ["id", "name", "buyer", "contact", "product", "value", "stage", "probability", "close", "owner", "source", "follow_up", "actions"] });
};

SC.pages.dealNew = function () {
  var inqs = SC_DATA.inquiries.filter(function (i) { return !i.oppId && i.status !== "Not Interested" && i.status !== "Closed"; });
  var custs = SC_DATA.customers;
  return SC.crumbs([{ href: "#sales/opportunities", label: "Deals" }, { href: "#sales/opportunities/new", label: "New" }]) +
    SC.pageHead("New deal", "Start from a sales inquiry, an existing customer, an import, or enter a new prospect.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.selectF("Create from", "from", ["Blank / manual", "Sales inquiry", "Existing customer", "Import / external source"], "Blank / manual") +
    '<div class="field full"><label>Link inquiry (optional)</label><select class="select" style="width:100%"><option>None</option>' +
    inqs.map(function (i) { return "<option>" + i.id + " · " + i.company + "</option>"; }).join("") + "</select></div>" +
    '<div class="field full"><label>Existing customer (optional)</label><select class="select" style="width:100%"><option>New prospect</option>' +
    custs.map(function (c) { return "<option>" + c.id + " · " + c.name + "</option>"; }).join("") + "</select></div>" +
    SC.field("Deal name", "name", "", true) +
    SC.field("Buyer / company", "company", "", true) +
    SC.field("Contact person", "contact", "") + SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    SC.selectF("Sales type", "type", SC_DATA.salesTypes.filter(function (t) { return t !== "All Sales"; }),
      (SC.state.salesSettings && SC.state.salesSettings.defaultType) || SC_DATA.salesTypes.filter(function (t) { return t !== "All Sales"; })[0] || "B2B Sales") +
    SC.selectF("Product / service", "product", SC_DATA.products.map(function (p) { return p.name; })) +
    SC.field("Estimated value", "amount", "") + SC.field("Probability %", "prob", String((SC.state.salesSettings && SC.state.salesSettings.opportunity && SC.state.salesSettings.opportunity.defaultProb) || 40)) +
    SC.field("Expected close", "close", "2026-09-30") +
    SC.selectF("Owner", "owner", SC_DATA.owners.map(function (o) { return o.name; })) +
    '<div class="field full"><label>Notes</label><textarea class="textarea"></textarea></div></div>' +
    '<div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end"><a class="btn" href="#sales/opportunities">Cancel</a>' +
    '<button class="btn btn-primary" data-action="save-opp">Save deal</button></div></div></div>';
};

SC.pages.dealDetail = function (id, tab) {
  var o = SC.oppById(id);
  if (!o) return SC.empty("Opportunity not found");
  tab = tab || "overview";
  var stages = SC.pipelineStages();
  var idx = stages.indexOf(o.stage);
  var crmLead = o.crmLeadId ? SC.crmLeadById(o.crmLeadId) : null;
  var tabs = {
    overview: "Overview",
    crm: "CRM Context",
    need: "Requirements",
    products: "Products",
    quotations: "Quotations",
    negotiation: "Negotiation",
    activities: "Activities",
    notes: "Notes",
    documents: "Documents",
    timeline: "Timeline"
  };
  var body = "";
  if (tab === "overview") {
    var reply = (typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : []).map(function (q) {
      return typeof SC.quoteReplyHtml === "function" ? SC.quoteReplyHtml(q) : "";
    }).join("");
    body = reply + '<div class="kv"><dt>Deal</dt><dd>' + o.id + "</dd>" +
      "<dt>Origin</dt><dd>" + SC.esc((o.origin || (o.crm_handoff_id || o.crmLeadId ? "crm" : "sales")).toUpperCase()) + "</dd>" +
      (o.crm_handoff_id ? "<dt>CRM Handoff</dt><dd>#" + o.crm_handoff_id + "</dd>" : "") +
      (o.crm_opportunity_id ? "<dt>CRM Opportunity</dt><dd><a href=\"#crm/opportunities/" + o.crm_opportunity_id + "\">#" + o.crm_opportunity_id + "</a></dd>" : "") +
      (o.crmLeadId ? "<dt>Source CRM Lead</dt><dd><a href=\"#crm/leads/" + SC.esc(o.crmLeadId) + "\">" + SC.esc(o.crmLeadId) + "</a></dd>" : "") +
      "<dt>Buyer</dt><dd>" + SC.partyLink(o) + "</dd>" +
      "<dt>Contact</dt><dd>" + SC.esc(o.contact) + " · " + SC.esc(o.phone) + " · " + SC.esc(o.email) + "</dd>" +
      "<dt>Inquiry</dt><dd>" + (o.inquiryId ? '<a href="#sales/inquiries/' + o.inquiryId + '">' + o.inquiryId + "</a>" : (o.origin === "crm" || o.crm_handoff_id ? "From CRM handoff" : "Created in Sales")) + "</dd>" +
      "<dt>Product</dt><dd>" + SC.esc(o.product) + " × " + (o.qty || "—") + "</dd>" +
      "<dt>Potential value</dt><dd>" + SC.inr(o.amount) + "</dd><dt>Current offer</dt><dd>" + SC.inr(o.offer || o.amount) + "</dd>" +
      "<dt>Probability</dt><dd>" + o.prob + "%</dd><dt>Expected close</dt><dd>" + SC.esc(o.close) + "</dd>" +
      "<dt>Competitor</dt><dd>" + SC.esc(o.competitor || "—") + "</dd><dt>Tags</dt><dd>" + SC.esc(o.tags || "—") + "</dd></div>" +
      (o.customerId
        ? '<div class="card" style="margin-top:12px;padding:12px;background:var(--ok-soft);border-color:transparent">Customer <a href="#sales/customers/' + o.customerId + '">' + o.customerId + "</a> linked. Same customer can start repeat Sales deals without CRM.</div>"
        : '<p class="page-sub" style="margin-top:12px">Prospect only — Customer is created at commercial confirmation / Deal Won, not at quotation.</p>');
  } else if (tab === "crm") {
    if (!(o.origin === "crm" || o.crm_handoff_id || o.crm_opportunity_id || o.crmLeadId)) {
      body = '<p class="page-sub">Standalone Sales deal — no CRM handoff. CRM Context applies only to CRM-origin deals.</p>';
    } else {
      var cl = crmLead || {};
      body = '<div class="kv">' +
        "<dt>Origin</dt><dd>CRM</dd>" +
        "<dt>CRM Handoff</dt><dd>" + (o.crm_handoff_id ? ("#" + o.crm_handoff_id) : "—") + "</dd>" +
        "<dt>CRM Opportunity</dt><dd>" + (o.crm_opportunity_id ? ('<a href="#crm/opportunities/' + o.crm_opportunity_id + '">#' + o.crm_opportunity_id + "</a>") : "—") + "</dd>" +
        "<dt>CRM Owner</dt><dd>" + SC.esc(cl.owner || o.crmOwner || o.crm_owner_user_id || "—") + "</dd>" +
        "<dt>Lead Source</dt><dd>" + SC.esc(cl.source || o.source || "—") + "</dd>" +
        "<dt>Campaign</dt><dd>" + SC.esc(cl.campaign || o.campaign || "—") + "</dd>" +
        "<dt>Requirement</dt><dd>" + SC.esc(cl.requirement || o.req || "—") + "</dd>" +
        "</div>" +
        '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' +
        (o.crm_opportunity_id ? '<a class="btn btn-primary btn-sm" href="#crm/opportunities/' + o.crm_opportunity_id + '">Open CRM Opportunity</a>' : "") +
        (o.crmLeadId ? '<a class="btn btn-sm" href="#crm/leads/' + SC.esc(o.crmLeadId) + '">Open CRM Lead</a>' : "") +
        "</div>";
    }
  } else if (tab === "products") {
    body = SC.table(["Product", "Qty", "Unit", "Total"], [{ cells: [o.product, String(o.qty || 1), SC.inr(Math.round((o.amount || 0) / (o.qty || 1))), SC.inr(o.amount)] }]) +
      '<a class="btn btn-sm" style="margin-top:10px" href="' + (typeof SC.dealProductHref === "function" ? SC.dealProductHref(o) : ("#sales/quotations/new?opp=" + encodeURIComponent(o.id))) + '">Add product</a>';
  } else if (tab === "quotations") {
    var qs = typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : SC_DATA.quotes.filter(function (q) { return q.oppId === o.id; });
    body = SC.table(["Quote", "Version", "Total", "Status"], qs.map(function (q) {
      return { cells: ['<a href="#sales/quotations/' + q.id + '">' + q.id + "</a>", q.version || "V1", SC.inr(q.total), SC.statusChip(q.status) + (q.customer_response ? '<div class="page-sub">' + SC.esc(q.customer_response) + (q.rejection_reason ? " · " + SC.esc(q.rejection_reason) : "") + "</div>" : "")] };
    })) + '<a class="btn btn-primary btn-sm" style="margin-top:10px" href="#sales/quotations/new?opp=' + o.id + '">Create quotation</a>' +
      '<p class="page-sub" style="margin-top:8px">Quotation does not create a Customer. Revisions: V1 · V2 · V3…</p>';
  } else if (tab === "need") {
    body = '<div class="form-grid"><div class="field full"><label class="req">Requirement</label><textarea class="textarea" id="deal_req" name="requirement">' + SC.esc(o.req || o.requirement_text || "") + "</textarea></div>" +
      SC.field("Quantity", "qty", o.qty) + SC.field("Budget", "budget", o.amount) +
      "</div><button class=\"btn btn-primary\" data-action=\"save-need\" data-id=\"" + SC.esc(String(o.id)) + "\" style=\"margin-top:10px\">Save requirement confirmation</button>";
  } else if (tab === "negotiation") {
    var q = SC_DATA.quotes.find(function (x) { return x.oppId === o.id; }) || {};
    var disc = o.amount ? Math.round((1 - (o.offer || o.amount) / o.amount) * 100) : 0;
    body = '<div class="grid g-4" style="margin-bottom:14px">' +
      SC.kpi("Original Quote", SC.inr(o.amount)) + SC.kpi("Customer Expected", SC.inr(q.requested != null ? q.requested : (o.offer || o.amount))) +
      SC.kpi("Current Offer", SC.inr(o.offer || o.amount)) + SC.kpi("Discount", disc + "%") +
      "</div><p class=\"page-sub\">Status: " + SC.statusChip(o.stage) + " · Negotiation does not create a Customer.</p>" +
      "<h3>Versions</h3>" + SC.table(["Version", "Amount", "Status", "Date"], (q.versions || []).map(function (v) {
        return { cells: [v.ver, SC.inr(v.amount), SC.statusChip(v.status), v.date] };
      })) +
      '<div class="field" style="margin-top:12px"><label>Negotiation notes</label><textarea class="textarea">Customer targeting lower price. Floor applies for approval.</textarea></div>' +
      '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">' +
      '<button class="btn" data-action="revise-quote">Revise Quote</button>' +
      '<button class="btn" data-action="req-approval">Request Approval</button>' +
      '<button class="btn" data-action="record-response">Record Customer Response</button>' +
      '<button class="btn btn-ok" data-action="accept-offer">Mark Accepted</button>' +
      '<button class="btn btn-danger" data-action="reject-offer">Mark Rejected</button></div>';
  } else if (tab === "activities") {
    body = SC.renderRelatedActivities(o.id) +
      '<button class="btn btn-sm" style="margin-top:10px" data-action="log-call" data-id="' + o.id + '">Log call</button> ' +
      '<a class="btn btn-sm" href="' + SC.emailHref({ opp: o.id }) + '">Email</a>';
  } else if (tab === "notes") {
    body = SC.renderRelatedNotes(o.id) +
      '<button class="btn btn-sm" style="margin-top:10px" data-action="add-note" data-id="' + o.id + '">Add note</button>';
  } else if (tab === "documents") {
    body = '<p class="page-sub">Attach quotation PDFs, customer POs, contracts and delivery docs via DMS when connected. No mock files in live mode.</p>' +
      '<div class="empty">No documents linked yet.</div>';
  } else if (tab === "timeline") {
    var merged = typeof SC.mergedJourneyTimeline === "function"
      ? SC.mergedJourneyTimeline(crmLead, o)
      : (o.timeline || []);
    body = typeof SC.renderJourneyTimeline === "function"
      ? SC.renderJourneyTimeline(merged)
      : '<p class="page-sub">No timeline.</p>';
  } else {
    body = '<div class="page-sub">Mock ' + tabs[tab] + ".</div>";
  }
  var wonLost = SC.isClosedWon(o)
    ? '<span class="chip chip-ok">Won</span>' + (o.customerId ? '<a class="btn btn-sm" href="#sales/customers/' + o.customerId + '">View Customer</a>' : "") +
      '<a class="btn btn-primary btn-sm" href="#sales/orders/new?opp=' + o.id + '">Create Sales Order</a>'
    : SC.isClosedLost(o)
      ? '<span class="chip chip-danger">Lost</span>' + (o.crmLeadId ? '<a class="btn btn-sm" href="#crm/leads/' + o.crmLeadId + '">View CRM Lead</a>' : "")
      : '<button class="btn btn-ok btn-sm" data-action="mark-won" data-id="' + o.id + '">Mark Deal Won</button>' +
        '<button class="btn btn-danger btn-sm" data-action="mark-lost" data-id="' + o.id + '">Mark Deal Lost</button>';
  return SC.crumbs([{ href: "#sales/opportunities", label: "Deals" }, { href: "#sales/opportunities/" + id, label: o.name }]) +
    '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
    "<h1 style=\"margin:0 0 4px;font-size:20px\">" + SC.esc(o.company) + "<br><span style=\"font-size:16px;font-weight:650\">" + SC.esc(o.name) + "</span></h1>" +
    '<div class="meta-row">' +
    '<span class="chip">Deal · ' + SC.esc(o.id) + "</span>" +
    (o.crmLeadId ? '<span class="chip">CRM Lead · <a href="#crm/leads/' + SC.esc(o.crmLeadId) + '">' + SC.esc(o.crmLeadId) + "</a></span>" : "") +
    '<span class="chip">Potential · ' + SC.inr(o.amount) + "</span>" +
    SC.statusChip(o.stage) +
    '<span class="chip">Probability ' + o.prob + '%</span>' +
    '<span class="chip">Close · ' + SC.esc(o.close) + '</span><span class="chip">Owner · ' + SC.esc(o.owner) + "</span>" +
    (o.overdue ? SC.statusChip("Overdue") : "") + "</div>" +
    '<div class="stage-rail">' + stages.map(function (s, i) {
      return '<div class="st' + (i < idx ? " done" : i === idx ? " now" : "") + '">' + s + "</div>";
    }).join("") + "</div>" +
    (typeof SC.workflowNextCard === "function" ? SC.workflowNextCard(SC.dealNextStep(o)) : "") +
    '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
    '<button class="btn btn-sm" data-action="log-call" data-id="' + o.id + '">Call</button>' +
    '<a class="btn btn-sm" href="' + SC.emailHref((function () {
      var accepted = (typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : []).filter(function (q) { return SC.quoteIsAccepted && SC.quoteIsAccepted(q); })[0];
      return accepted ? { opp: o.id, quote: accepted.id, kind: "invoice" } : { opp: o.id };
    })()) + '">Email</a>' +
    '<button class="btn btn-sm" data-action="sched-meet" data-id="' + o.id + '">Meeting</button>' +
    '<button class="btn btn-sm" data-action="follow-up" data-id="' + o.id + '">Follow-up</button>' +
    '<a class="btn btn-sm" href="' + (typeof SC.dealProductHref === "function" ? SC.dealProductHref(o) : ("#sales/quotations/new?opp=" + encodeURIComponent(o.id))) + '">Add product</a>' +
    ((typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : []).some(function (q) { return SC.quoteIsAccepted && SC.quoteIsAccepted(q); })
      ? ""
      : '<a class="btn btn-sm" href="#sales/quotations/new?opp=' + o.id + '">Create quote</a>') +
    (typeof SC.quotesForOpp === "function" && SC.quotesForOpp(o).length
      ? '<a class="btn btn-sm" href="#sales/quotations/' + SC.quotesForOpp(o)[0].id + '">Open latest quote</a>'
      : "") +
    '<button class="btn btn-sm" data-action="change-stage" data-id="' + o.id + '">Change stage</button>' +
    '<button class="btn btn-sm" data-action="dup-opp" data-id="' + o.id + '">Duplicate</button>' +
    wonLost + "</div></div></div>" +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#sales/opportunities/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + body;
};

SC.renderDealKanban = function () {
  var stages = SC.pipelineStages();
  var opps = SC.filteredOpps();
  var openVal = opps.filter(SC.isOpenStage).reduce(function (s, o) { return s + o.amount; }, 0);
  var weighted = opps.filter(SC.isOpenStage).reduce(function (s, o) { return s + o.amount * o.prob / 100; }, 0);
  var views = [["list", "List"], ["kanban", "Kanban"], ["won", "Won"], ["lost", "Lost"]];
  var cols = stages.map(function (st) {
    var items = opps.filter(function (o) { return o.stage === st; });
    var sum = items.reduce(function (s, o) { return s + o.amount; }, 0);
    var weightedCol = items.reduce(function (s, x) { return s + x.amount * x.prob / 100; }, 0);
    return '<div class="kanban-col" data-stage="' + SC.esc(st) + '"><h4>' + SC.esc(st) + ' <span class="chip">' + items.length + "</span></h4>" +
      '<div class="page-sub" style="margin-bottom:8px">' + SC.inrL(sum) + " · w " + SC.inrL(weightedCol) + "</div>" +
      items.map(function (o) {
        return '<div class="k-card' + (o.overdue ? " overdue" : "") + '" draggable="true" data-kanban-kind="deals" data-kanban-id="' + SC.esc(String(o.id)) + '">' +
          '<div class="linkish" data-go="#sales/opportunities/' + SC.esc(String(o.id)) + '">' + SC.esc(o.name) + "</div>" +
          '<div class="page-sub">' + SC.esc(o.company) + "</div>" +
          '<div class="amt">' + SC.inr(o.amount) + "</div>" +
          '<div class="k-meta"><span>' + o.prob + "% · " + SC.esc(o.product) + "</span><span>" + SC.esc(o.owner || "") + "</span></div>" +
          '<div class="page-sub">Close ' + SC.esc(o.close) + (o.overdue ? ' · <span class="chip chip-warn">Overdue</span>' : "") + "</div>" +
          '<div class="page-sub">' + SC.esc(o.next || "No follow-up") + "</div></div>";
      }).join("") + "</div>";
  }).join("");
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/opportunities", label: "Deals" }]) +
    SC.pageHead("Deals", SC.state.salesType + " · drag to change stage. Won and Lost require confirmation.", SC.salesTypeSelect() +
      '<a class="btn btn-primary btn-sm" href="#sales/opportunities/new">New Deal</a>' + SC.ieButtons()) +
    '<div class="tabs">' + views.map(function (v) {
      return '<a class="tab' + (v[0] === "kanban" ? " active" : "") + '" href="#sales/opportunities?view=' + v[0] + '">' + v[1] + "</a>";
    }).join("") + "</div>" +
    (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
    '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("Pipeline value", SC.inrL(openVal)) + SC.kpi("Weighted", SC.inrL(weighted)) +
    SC.kpi("Deals", opps.length) + SC.kpi("Open", opps.filter(SC.isOpenStage).length) +
    "</div><div class=\"kanban\" data-kanban=\"deals\">" + cols + "</div>";
};

SC.pages.pipeline = function () {
  return SC.renderDealKanban();
};

SC.pages.salesActivities = function (tab) {
  tab = tab || "list";
  var tabs = [["list", "List"], ["today", "Today"], ["upcoming", "Upcoming"], ["overdue", "Overdue"], ["completed", "Completed"], ["calendar", "Calendar"]];
  var acts = SC_DATA.activities.slice();
  if (tab === "today") acts = acts.filter(function (a) { return String(a.due || "").indexOf("Today") >= 0; });
  if (tab === "upcoming") acts = acts.filter(function (a) { return a.status === "Scheduled"; });
  if (tab === "overdue") acts = acts.filter(function (a) { return a.status === "Overdue"; });
  if (tab === "completed") acts = acts.filter(function (a) { return a.status === "Completed"; });
  var body = SC.table(["Activity", "Type", "Related", "Owner", "Due", "Priority", "Status", "Field"], acts.map(function (a) {
      return { cells: [a.name, a.type, a.related, a.owner, a.due, SC.statusChip(a.priority), SC.statusChip(a.status), a.checkin ? "In " + a.checkin : "—"] };
    }));
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/activities", label: "Activities" }]) +
    SC.pageHead("Activities", "Calls, meetings, demos, site visits, follow-ups. Field check-in is available for Field Sales.",
      '<button class="btn btn-sm" data-action="log-call">Log call</button>' +
      '<a class="btn btn-sm" href="#sales/email">Email</a>' +
      '<button class="btn btn-sm" data-action="sched-meet">Meeting</button>' +
      '<button class="btn btn-sm" data-action="add-task">Task</button>' +
      (SC.isField() || SC.isAdmin() ? '<button class="btn btn-primary btn-sm" data-action="checkin">Check in</button>' : "") +
      SC.ieButtons({ import: false })) +
    '<div class="tabs">' + tabs.map(function (t) {
      return '<a class="tab' + (tab === t[0] ? " active" : "") + '" href="#sales/activities?tab=' + t[0] + '">' + t[1] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.products = function () {
  var rows = (SC_DATA.products || []).filter(function (p) { return p.kind !== "Service"; }).map(function (p) {
    var selling = p.best_seller ? "Best selling" : (Number(p.sold_qty) > 0 ? ("Rank " + p.rank) : "No sales yet");
    return { id: p.id, cells: [
      '<span class="linkish" data-go="#sales/products/' + encodeURIComponent(p.id) + '">' + SC.esc(p.code || p.id) + "</span>",
      '<span class="linkish" data-go="#sales/products/' + encodeURIComponent(p.id) + '">' + SC.esc(p.name) + "</span>",
      SC.esc(p.category || "—"), SC.esc(p.unit || "Nos"), SC.inr(p.price), (Number(p.tax) || 0) + "%",
      SC.esc(String(Number(p.sold_qty) || 0)), SC.inr(p.revenue || 0), SC.inr(p.received || 0), selling
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/products", label: "Products" }]) +
    SC.pageHead("Products", "Goods for sale. Subscriptions, maintenance, warranty and installation stay off this list.",
      '<a class="btn btn-primary btn-sm" href="#sales/products/new">+ Add product</a>' + SC.ieButtons()) +
    SC.table(["Code", "Product", "Category", "Unit", "Price", "Tax", "Sold", "Sold value", "Cash received", "Selling"], rows, { table: "sales.products", keys: ["code", "product", "category", "unit", "price", "tax", "sold", "sold_value", "received", "selling"] });
};

SC.pages.productNew = function () {
  return SC.crumbs([{ href: "#sales/products", label: "Products" }, { href: "#sales/products/new", label: "Add" }]) +
    SC.pageHead("Add product", "Adds a goods item to the catalogue. Stock is updated when Inventory is connected.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Product name", "name", "", true) +
    SC.field("Code / SKU", "sku", "") +
    SC.field("Category", "category", "General") +
    SC.field("Unit", "unit", "Nos") +
    SC.field("Selling price", "price", "", true) +
    SC.field("Cost price", "cost", "0") +
    SC.field("Tax %", "tax", "18") +
    '<div class="field full"><label>Description</label><textarea class="textarea" id="description"></textarea></div></div>' +
    '<div style="margin-top:12px;text-align:right"><button class="btn btn-primary" data-action="save-product">Save product</button></div></div></div>';
};

SC.pages.productDetail = function (id) {
  var p = SC.prodById(id);
  if (!p) return SC.empty("Product not found");
  var qty = function (n) {
    var v = Number(n || 0);
    var text = Math.round(v) === v ? String(Math.round(v)) : v.toFixed(2);
    return text + " " + SC.esc(p.unit || "Nos");
  };
  var selling = p.best_seller ? "Yes — best selling" : (Number(p.sold_qty) > 0 ? ("No — rank " + p.rank) : "No sales yet");
  var seller = p.top_seller ? (SC.esc(p.top_seller) + " · " + qty(p.top_seller_qty)) : "No sales yet";
  var profit = p.profit == null ? "Cost not set" : SC.inr(p.profit);
  var orders = (p.orders || []).map(function (o) {
    return { cells: [
      '<span class="linkish" data-go="#sales/orders/' + encodeURIComponent(o.order) + '">' + SC.esc(o.order) + "</span>",
      qty(o.qty), SC.inr(o.amount), SC.inr(o.received || 0), SC.esc(o.owner || "—"), SC.esc(o.status || "—")
    ]};
  });
  return SC.crumbs([{ href: "#sales/products", label: "Products" }, { href: "#sales/products/" + encodeURIComponent(p.id), label: p.name }]) +
    SC.pageHead(p.name, (p.code || "") + (p.category ? " · " + p.category : "")) +
    '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("In stock", "Not recorded", "#sales/products/" + encodeURIComponent(p.id)) +
    SC.kpi("Sold", qty(p.sold_qty), "#sales/products/" + encodeURIComponent(p.id)) +
    SC.kpi("Yet to sell", "Not recorded", "#sales/products/" + encodeURIComponent(p.id)) +
    SC.kpi("Sold by", seller, "#sales/products/" + encodeURIComponent(p.id), "Most units") +
    SC.kpi("Sold value", SC.inr(p.revenue || 0), "#sales/products/" + encodeURIComponent(p.id), "Before tax") +
    SC.kpi("Cash received", SC.inr(p.received || 0), "#sales/products/" + encodeURIComponent(p.id), "Payments on those orders") +
    SC.kpi("Profit", profit, "#sales/products/" + encodeURIComponent(p.id), p.profit == null ? "Set a cost price" : "Sold value minus cost") +
    SC.kpi("Best selling", selling, "#sales/products/" + encodeURIComponent(p.id)) +
    "</div>" +
    '<div class="card" style="margin-top:12px"><div class="card-b"><div class="kv">' +
    "<dt>Price</dt><dd>" + SC.inr(p.price) + "</dd><dt>Cost</dt><dd>" + (Number(p.cost) > 0 ? SC.inr(p.cost) : "Not set") + "</dd>" +
    "<dt>Tax</dt><dd>" + (Number(p.tax) || 0) + "%</dd><dt>Status</dt><dd>" + SC.esc(p.status || "Active") + "</dd>" +
    "<dt>Description</dt><dd>" + SC.esc(p.desc || "—") + "</dd></div></div></div>" +
    SC.productDocTable("Sales orders", ["Order", "Qty", "Value", "Cash received", "Sold by", "Status"], orders, "No sales orders for this product.") +
    SC.productDocTable("Invoices", ["Invoice", "Order", "Date", "Amount", "Status"], (p.invoices || []).map(function (inv) {
      return { cells: [
        '<a href="#sales/invoices/' + encodeURIComponent(inv.id) + '">' + SC.esc(inv.id) + "</a>",
        inv.order ? '<a href="#sales/orders/' + encodeURIComponent(inv.order) + '">' + SC.esc(inv.order) + "</a>" : "—",
        SC.esc(inv.date || "—"), SC.inr(inv.amount || 0), SC.esc(inv.status || "—")
      ]};
    }), "No invoices for this product.") +
    SC.productDocTable("Fulfilments", ["Delivery", "Order", "Status", "Tracking", "POD"], (p.deliveries || []).map(function (d) {
      return { cells: [
        d.order ? '<a href="#sales/deliveries/' + encodeURIComponent(d.order) + '">' + SC.esc(d.id || d.order) + "</a>" : SC.esc(d.id || "—"),
        SC.esc(d.order || "—"), SC.esc(d.status || "Pending"), SC.esc(d.tracking || "—"), SC.esc(d.pod || "—")
      ]};
    }), "No deliveries for this product.") +
    SC.productDocTable("Returns", ["Return", "Asked on", "Order", "Resolution", "Goods back", "Credit note"], (p.returns || []).map(function (r) {
      return { cells: [
        '<a href="#sales/returns/' + encodeURIComponent(r.id) + '">' + SC.esc(r.id) + "</a>",
        SC.esc(r.asked_on || "—"), SC.esc(r.order || "—"), SC.esc(r.resolution || "—"), SC.esc(r.goods || "—"), SC.esc(r.credit_note || "Not sent")
      ]};
    }), "No returns for this product.");
};
SC.productDocTable = function (title, cols, rows, empty) {
  return '<h3 style="margin:16px 0 8px">' + SC.esc(title) + "</h3>" +
    (rows.length ? SC.table(cols, rows) : '<div class="card"><div class="empty">' + SC.esc(empty) + "</div></div>");
};

SC.pages.priceBooks = function () {
  var rows = SC_DATA.priceBooks.map(function (b) {
    return { cells: ['<span class="linkish" data-go="#sales/price-books/' + b.id + '">' + SC.esc(b.name) + "</span>", b.currency, String(b.skus), b.from, b.until, SC.statusChip(b.status)] };
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/price-books", label: "Price Books" }]) +
    SC.pageHead("Price Books", "Standard · Retail · Wholesale · Distributor · Customer-specific. Expired books cannot be selected on quotes.", SC.ieButtons({ import: false })) +
    SC.table(["Price book", "Currency", "SKUs", "Effective", "Expiry", "Status"], rows);
};

SC.pages.priceBookDetail = function (id) {
  var b = (SC_DATA.priceBooks || []).find(function (x) { return String(x.id) === String(id); });
  if (!b) return SC.empty("Not found");
  var priced = {};
  (b.items || []).forEach(function (item) { priced[String(item.product_id)] = item; });
  var rows = (SC_DATA.products || []).map(function (product) {
    var pid = product.numeric_id || product.id;
    var item = priced[String(pid)] || null;
    var inBook = !!item;
    item = item || {};
    return '<tr data-price-row data-product="' + SC.esc(String(pid)) + '" data-in-book="' + (inBook ? "1" : "0") + '" data-list="' + SC.esc(String(product.price || 0)) + '" data-tax="' + SC.esc(String(product.tax != null ? product.tax : 18)) + '">' +
      "<td>" + SC.esc(product.name) + "</td>" +
      '<td><input class="input pb-price" type="number" min="0" step="0.01" value="' + SC.esc(String(item.unit_price != null ? item.unit_price : (product.price || 0))) + '"></td>' +
      '<td><input class="input pb-min" type="number" min="1" step="1" value="' + SC.esc(String(item.min_quantity || 1)) + '"></td>' +
      '<td><input class="input pb-cap" type="number" min="0" max="100" step="0.01" value="' + SC.esc(inBook ? String(item.max_discount_pct) : "") + '" placeholder="Cap %"></td>' +
      '<td><input class="input pb-gst" type="number" min="0" step="0.01" value="' + SC.esc(String(item.gst != null ? item.gst : (product.tax != null ? product.tax : 18))) + '"></td></tr>';
  }).join("");
  return SC.crumbs([{ href: "#sales/price-books", label: "Price Books" }, { href: "#sales/price-books/" + id, label: b.name }]) +
    SC.pageHead(b.name, "Edit a list price, the discount cap, or GST. Add a product that is not listed by saving a price for it.") +
    '<div class="card"><div class="card-b"><div style="overflow-x:auto"><table class="data quote-prices"><thead><tr><th>Product</th><th>List price</th><th>Min qty</th><th>Discount cap %</th><th>GST %</th></tr></thead><tbody>' +
    rows + "</tbody></table></div>" +
    '<button type="button" class="btn btn-primary btn-sm" data-action="save-price-book" data-id="' + SC.esc(b.id) + '" style="margin-top:12px">Save prices</button></div></div>';
};

SC.pages.quotations = function () {
  var rows = SC_DATA.quotes.map(function (q) {
    return { id: q.id, cells: [
      '<span class="linkish" data-go="#sales/quotations/' + q.id + '">' + q.id + "</span>",
      SC.esc(q.customer), '<a href="#sales/opportunities/' + q.oppId + '">' + q.oppId + "</a>",
      q.date, q.valid, SC.inr(q.amount), SC.inr(q.discount), SC.inr(q.tax), SC.inr(q.total),
      SC.statusChip(q.status) + (q.customer_response ? '<div class="page-sub">' + SC.esc(q.customer_response) + "</div>" : ""),
      SC.esc(q.owner)
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/quotations", label: "Quotations" }]) +
    SC.pageHead("Quotations", "Draft → approval → send → negotiate → accept → order.", '<a class="btn btn-primary btn-sm" href="#sales/quotations/new">New Quote</a>' + SC.ieButtons({ import: false })) +
    SC.table(["Quote", "Buyer", "Opportunity", "Date", "Valid", "Amount", "Discount", "Tax", "Total", "Status", "Owner"], rows, { table: "sales.quotations", keys: ["quote", "buyer", "opportunity", "date", "valid", "amount", "discount", "tax", "total", "status", "owner"] });
};

SC.quoteReplyHtml = function (q) {
  if (!q || !q.customer_response) return "";
  var accepted = q.customer_response === "Lead accepted";
  var rejected = q.customer_response === "Lead rejected";
  var border = accepted ? "#16a34a" : (rejected ? "#dc2626" : "var(--line)");
  var detail = accepted
    ? "The customer accepted this quotation from the email. It is saved on this lead."
    : (rejected
      ? ("The customer rejected this quotation." + (q.rejection_reason ? " Reason: " + q.rejection_reason : ""))
      : (q.customer_response + (q.rejection_reason ? " — " + q.rejection_reason : "")));
  return '<div class="card" style="margin-bottom:12px;border-color:' + border + '"><div class="card-b"><strong>' + SC.esc(q.customer_response) + '</strong><div class="page-sub">' + SC.esc(detail) + "</div></div></div>";
};

SC.quoteEditable = function (q) {
  if (!q) return true;
  return ["Accepted", "Converted to Order", "Cancelled", "Rejected", "Expired"].indexOf(q.status || "") < 0;
};

SC.quoteBlankLine = function () {
  return { name: "", product_id: "", qty: "1", rate: "", discount_pct: "0", gst: "18", delivery_days: "", cap: "" };
};

SC.quoteSeedLines = function (q) {
  var items = (q && q.items) || [];
  if (!items.length) return [SC.quoteBlankLine()];
  return items.map(function (ln) {
    return {
      name: ln.product || ln.name || "",
      product_id: ln.product_id || "",
      qty: String(ln.qty || ln.quantity || 1),
      rate: String(ln.rate || ln.unit_price || 0),
      discount_pct: String(ln.discount_pct || 0),
      gst: String(ln.tax_rate != null ? ln.tax_rate : 18),
      delivery_days: ln.delivery_days != null && ln.delivery_days !== "" ? String(ln.delivery_days) : "",
      cap: ""
    };
  });
};

SC.ensureQuoteDraft = function (key, q) {
  SC.state.quoteDrafts = SC.state.quoteDrafts || {};
  if (!SC.state.quoteDrafts[key]) {
    SC.state.quoteDrafts[key] = { lines: SC.quoteSeedLines(q) };
  }
  return SC.state.quoteDrafts[key];
};

SC.quoteBookLine = function (product) {
  var pid = String(product.numeric_id || product.id);
  var found = null;
  (SC_DATA.priceBooks || []).forEach(function (book) {
    (book.items || []).forEach(function (item) {
      if (String(item.product_id) === pid) found = item;
    });
  });
  return found;
};

SC.captureQuoteDraft = function (key) {
  var root = document.querySelector('[data-quote-editor="' + key + '"]');
  if (!root) return (SC.state.quoteDrafts || {})[key] || null;
  var lines = [];
  root.querySelectorAll("[data-quote-line]").forEach(function (row) {
    var pick = row.querySelector(".ql-pick");
    var product = pick ? (SC_DATA.products || []).find(function (item) {
      return String(item.numeric_id || item.id) === String(pick.value);
    }) : null;
    lines.push({
      name: product ? (product.name || "") : "",
      product_id: product ? pick.value : "",
      qty: (row.querySelector(".ql-qty") || {}).value || "1",
      rate: (row.querySelector(".ql-rate") || {}).value || "0",
      discount_pct: (row.querySelector(".ql-disc") || {}).value || "0",
      gst: (row.querySelector(".ql-gst") || {}).value || "18",
      delivery_days: (row.querySelector(".ql-days") || {}).value || "",
      cap: (row.querySelector(".ql-disc") || {}).getAttribute ? row.querySelector(".ql-disc").getAttribute("data-cap") || "" : ""
    });
  });
  SC.state.quoteDrafts = SC.state.quoteDrafts || {};
  SC.state.quoteDrafts[key] = { lines: lines.length ? lines : [SC.quoteBlankLine()] };
  return SC.state.quoteDrafts[key];
};

SC.collectDocFields = function () {
  var out = {};
  document.querySelectorAll("[data-doc-field]").forEach(function (el) {
    var key = el.getAttribute("data-doc-field");
    if (!key) return;
    if (el.getAttribute("data-doc-multi") === "1") {
      out[key] = out[key] || [];
      if (el.checked) out[key].push(el.value);
      return;
    }
    if (el.type === "file") return;
    out[key] = el.type === "checkbox" ? (el.checked ? "1" : "0") : el.value;
  });
  return out;
};
SC.docFieldControl = function (field) {
  var key = SC.esc(field.field_key || "");
  var val = field.value == null ? "" : field.value;
  var picked = [];
  if (field.data_type === "multi-select") {
    if (Array.isArray(val)) picked = val;
    else if (typeof val === "string" && val.charAt(0) === "[") {
      try { picked = JSON.parse(val) || []; } catch (e) { picked = []; }
    }
  }
  if (field.data_type === "textarea") {
    return '<textarea class="textarea" data-doc-field="' + key + '">' + SC.esc(val) + "</textarea>";
  }
  if (field.data_type === "dropdown") {
    return '<select class="select" data-doc-field="' + key + '" style="width:100%"><option value=""></option>' +
      (field.options || []).map(function (o) {
        return '<option' + (String(o) === String(val) ? " selected" : "") + ">" + SC.esc(o) + "</option>";
      }).join("") + "</select>";
  }
  if (field.data_type === "multi-select") {
    return (field.options || []).map(function (o) {
      return '<label class="settings-check" style="display:block"><input type="checkbox" data-doc-field="' + key + '" data-doc-multi="1" value="' + SC.esc(o) + '"' + (picked.indexOf(o) >= 0 ? " checked" : "") + "> " + SC.esc(o) + "</label>";
    }).join("") || '<span class="page-sub">No options</span>';
  }
  if (field.data_type === "checkbox") {
    return '<label class="settings-check"><input type="checkbox" data-doc-field="' + key + '"' + (String(val) === "1" ? " checked" : "") + "> Yes</label>";
  }
  if (field.data_type === "photo" || field.data_type === "pdf") {
    var accept = field.data_type === "pdf" ? "application/pdf" : "image/*";
    var preview = "";
    if (val && field.data_type === "photo") preview = '<img src="' + SC.esc(val) + '" alt="" class="doc-file-thumb">';
    else if (val) preview = '<a href="' + SC.esc(val) + '" target="_blank" rel="noopener">Open PDF</a> ';
    return '<div class="doc-file-field">' + preview +
      '<input type="hidden" data-doc-field="' + key + '" value="' + SC.esc(val) + '">' +
      '<input class="input" type="file" accept="' + accept + '" data-doc-file="' + key + '" data-doc-file-kind="' + (field.data_type === "pdf" ? "pdf" : "photo") + '"></div>';
  }
  var inputType = field.data_type === "date" ? "date" : (field.data_type === "email" ? "email" : (field.data_type === "phone" ? "tel" : ((field.data_type === "number" || field.data_type === "currency" || field.data_type === "percentage") ? "number" : "text")));
  var step = (field.data_type === "currency" || field.data_type === "percentage" || field.data_type === "number") ? ' step="0.01"' : "";
  return '<input class="input" type="' + inputType + '" data-doc-field="' + key + '" value="' + SC.esc(val) + '"' + step + ">";
};
SC.docFieldForm = function (fields) {
  var shown = (fields || []).filter(function (f) { return f.show_on_form && f.active !== false; });
  if (!shown.length) return "";
  return '<h3 style="margin-top:16px">Additional fields</h3><div class="form-grid">' + shown.map(function (f) {
    return '<div class="field' + (f.data_type === "textarea" || f.data_type === "multi-select" ? " full" : "") + '"><label>' + SC.esc(f.label) + (f.required ? " *" : "") + "</label>" + SC.docFieldControl(f) + "</div>";
  }).join("") + "</div>";
};
SC.docFieldRead = function (fields) {
  var shown = (fields || []).filter(function (f) { return f.show_on_detail && f.active !== false; });
  if (!shown.length) return "";
  return '<div class="card" style="margin-top:12px"><div class="card-h">Additional fields</div><div class="card-b"><div class="kv">' + shown.map(function (f) {
    var text = f.data_type === "checkbox" ? (String(f.value) === "1" ? "Yes" : "No") : (Array.isArray(f.value) ? f.value.join(", ") : String(f.value || ""));
    if (f.data_type === "multi-select" && typeof f.value === "string" && f.value.charAt(0) === "[") {
      try { var parsed = JSON.parse(f.value); if (Array.isArray(parsed)) text = parsed.join(", "); } catch (e) {}
    }
    if (f.data_type === "photo" && f.value) text = '<img src="' + SC.esc(String(f.value)) + '" alt="" class="doc-file-thumb">';
    else if (f.data_type === "pdf" && f.value) text = '<a href="' + SC.esc(String(f.value)) + '" target="_blank" rel="noopener">Open PDF</a>';
    return "<dt>" + SC.esc(f.label) + "</dt><dd>" + (f.data_type === "photo" || f.data_type === "pdf" ? (text || "—") : SC.esc(text || "—")) + "</dd>";
  }).join("") + "</div></div></div>";
};
SC.ensureDocLayoutAdmin = function () {
  if (SC.state.docLayout || !SC.api) return;
  SC.state.docLayout = { loading: true, themes: [], templates: [] };
  Promise.all([
    SC.api("document-themes"),
    SC.api("document-templates")
  ]).then(function (parts) {
    SC.state.docLayout = {
      loading: false,
      themes: (parts[0] && parts[0].items) || [],
      templates: (parts[1] && parts[1].items) || []
    };
    SC.route();
    var entity = (typeof SC.parseHash === "function" && SC.parseHash().q && SC.parseHash().q.doc) || "quote";
    SC.loadDocPreview(entity);
  }).catch(function () {
    SC.state.docLayout = { loading: false, themes: [], templates: [] };
  });
};
SC.loadDocPreview = function (entity, templateId, themeId) {
  if (!SC.api) return;
  entity = entity || "quote";
  var body = { entity_type: entity };
  if (templateId) body.template_id = templateId;
  if (themeId) body.theme_id = themeId;
  SC.state.docPreviewEntity = entity;
  SC.api("document-preview", { method: "POST", body: body }).then(function (data) {
    SC.state.docPreviewHtml = (data && data.html) || "";
    SC.state.docPreviewMeta = data || {};
    var box = document.getElementById("doc-live-preview");
    if (box) box.innerHTML = SC.state.docPreviewHtml || '<p class="page-sub">Preview unavailable.</p>';
  }).catch(function () {
    var box = document.getElementById("doc-live-preview");
    if (box) box.innerHTML = '<p class="page-sub">Could not build the document preview.</p>';
  });
};
SC.docStyleCard = function (tpl, selected) {
  var key = tpl.layout_key || "classic";
  var entity = tpl.entity_type || "quote";
  var labels = { quote: "Quotation", proforma: "Proforma", invoice: "Invoice" };
  return '<div class="doc-style-card' + (selected ? " selected" : "") + '">' +
    '<div class="doc-mini doc-mini-' + SC.esc(key) + '"><span></span><span></span><span></span></div>' +
    '<strong>' + SC.esc(tpl.name || key) + "</strong>" +
    '<span class="page-sub">' + SC.esc(labels[entity] || entity) + (selected ? " · Default" : "") + "</span>" +
    '<div class="toolbar" style="margin-top:6px;gap:6px;flex-wrap:wrap">' +
    '<button type="button" class="btn btn-primary btn-sm" data-action="pick-doc-style" data-id="' + tpl.id + '" data-entity="' + SC.esc(entity) + '">Use template</button>' +
    '<button type="button" class="btn btn-sm" data-action="doc-preview-full">Preview</button>' +
    '<a class="btn btn-sm" href="#sales/settings?tab=studio&panel=fields&doc=' + SC.esc(entity) + '">Customize</a>' +
    "</div></div>";
};
SC.salesStudioHtml = function (panel) {
  var q = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  var layoutDoc = q.doc || "quote";
  panel = panel || q.panel || "gallery";
  SC.ensureDocLayoutAdmin();
  SC.ensureDocFieldAdmin();
  var labels = { quote: "Quotations", proforma: "Proforma invoice", invoice: "Invoices" };
  var sub = [["gallery", "Templates"], ["fields", "Fields"], ["styles", "Themes"], ["preview", "Preview"]];
  var bar = '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
    '<p class="page-sub" style="margin:0 0 10px">Document studio: pick a layout, colours and fields. Live preview uses the same renderer as the PDF. Bulk CSV import is on each module list (Inquiries, Deals, Customers, Products).</p>' +
    '<div class="tabs" style="flex-wrap:wrap;margin:0 0 10px">' + ["quote", "proforma", "invoice"].map(function (ent) {
      return '<a class="tab' + (ent === layoutDoc ? " active" : "") + '" href="#sales/settings?tab=studio&panel=' + panel + '&doc=' + ent + '">' + SC.esc(labels[ent]) + "</a>";
    }).join("") + "</div>" +
    '<div class="tabs" style="flex-wrap:wrap;margin:0">' + sub.map(function (s) {
      return '<a class="tab' + (panel === s[0] ? " active" : "") + '" href="#sales/settings?tab=studio&panel=' + s[0] + '&doc=' + layoutDoc + '">' + s[1] + "</a>";
    }).join("") + "</div></div></div>";
  if (panel === "fields") {
    return bar + SC.docFieldsPanel(layoutDoc);
  }
  var pack = SC.state.docLayout || { loading: true, themes: [], templates: [] };
  var tpls = (pack.templates || []).filter(function (t) { return t.entity_type === layoutDoc; });
  var currentTpl = tpls.filter(function (t) { return t.is_default; })[0] || tpls[0] || {};
  var currentTheme = (pack.themes || []).filter(function (t) { return t.is_default; })[0] || (pack.themes || [])[0] || {};
  var styleCards = tpls.length ? tpls.map(function (t) { return SC.docStyleCard(t, !!t.is_default); }).join("") : '<p class="page-sub">Styles appear after the first load.</p>';
  var colorCards = (pack.themes || []).map(function (t) {
    return '<button type="button" class="doc-color-card' + (t.is_default ? " selected" : "") + '" data-action="pick-doc-theme" data-id="' + t.id + '" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '">' +
      '<span class="doc-color-swatch" style="background:' + SC.esc(t.banner_color || t.primary_color) + '"></span>' +
      "<strong>" + SC.esc(t.name) + "</strong></button>";
  }).join("");
  var previewCol = '<div class="doc-studio-preview card"><div class="card-h">Live ' + SC.esc(labels[layoutDoc] || "document") + ' preview ' +
    '<button type="button" class="btn btn-sm" data-action="doc-preview-full" style="float:right">Full preview</button></div><div class="card-b">' +
    '<p class="page-sub" style="margin-top:0">Updates with layout, theme, logo and custom fields for this document type.</p>' +
    '<div id="doc-live-preview">' + ((SC.state.docPreviewEntity === layoutDoc && SC.state.docPreviewHtml) ? SC.state.docPreviewHtml : '<p class="page-sub">Building preview…</p>') + "</div></div></div>";
  if (!pack.loading && (SC.state.docPreviewEntity !== layoutDoc || !SC.state.docPreviewHtml)) {
    SC.loadDocPreview(layoutDoc, currentTpl.id, currentTheme.id);
  }
  if (panel === "styles") {
    return bar + '<div class="doc-studio"><div class="doc-studio-pick"><div class="card"><div class="card-h">Colours, logo, brochure</div><div class="card-b">' +
      (pack.loading ? '<p class="page-sub">Loading…</p>' : '<div class="doc-color-grid">' + colorCards + "</div>") +
      (currentTpl.logo_url ? '<img src="' + SC.esc(currentTpl.logo_url) + '" alt="Logo" class="doc-file-thumb">' : "") +
      '<div class="form-grid" style="margin-top:10px"><div class="field"><label>Logo photo</label><input class="input" type="file" accept="image/*" data-doc-asset="logo" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '"></div>' +
      '<div class="field"><label>Brochure PDF</label><input class="input" type="file" accept="application/pdf" data-doc-asset="pdf" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '"></div></div></div></div></div>' + previewCol + "</div>";
  }
  return bar + '<div class="doc-studio"><div class="doc-studio-pick"><div class="card"><div class="card-h">Prebuilt templates</div><div class="card-b">' +
    '<p class="page-sub" style="margin-top:0">Classic, Modern, Minimal, Compact, Premium and Banner are different layouts. Use Template applies it as the default for ' + SC.esc(labels[layoutDoc]) + ".</p>" +
    (pack.loading ? '<p class="page-sub">Loading…</p>' : '<div class="doc-style-grid">' + styleCards + "</div>") +
    "</div></div></div>" + previewCol + "</div>";
};
SC.docFieldsPanel = function (focus) {
  SC.ensureDocFieldAdmin();
  var packs = SC.state.docFieldAdmin || {};
  var labels = { quote: "Quotations", proforma: "Proforma invoice", invoice: "Invoices" };
  var types = ["text", "textarea", "number", "currency", "percentage", "date", "dropdown", "multi-select", "checkbox", "phone", "email", "photo", "pdf"];
  var docOrder = labels[focus] ? [focus] : ["quote", "proforma", "invoice"];
  return '<p class="page-sub">Type the name in <strong>Field name</strong>, then click <strong>Add field</strong>. The field then appears on that quotation, proforma, or invoice. Fill its value there and save. Print on document and Customer decide what the customer sees. Templates do not store these fields — they only show or hide them.</p>' +
    docOrder.map(function (entity) {
      var pack = packs[entity] || { loading: true, items: [] };
      var rows = (pack.items || []).map(function (f) {
        var flags = ["show_on_form", "show_on_detail", "show_on_pdf", "show_to_customer", "internal_only"].filter(function (k) { return f[k]; }).join(", ");
        return { cells: [SC.esc(f.label), SC.esc(f.field_key), SC.esc(f.data_type), f.required ? "Yes" : "No", f.active ? "Active" : "Off", SC.esc(flags || "—"), f.active ? '<button type="button" class="btn btn-sm" data-action="doc-field-off" data-entity="' + entity + '" data-id="' + f.id + '">Turn off</button>' : "—"] };
      });
      var typeOpts = types.map(function (t) { return '<option value="' + t + '">' + t + "</option>"; }).join("");
      return '<div class="card" style="margin-bottom:12px"><div class="card-h">' + labels[entity] + '</div><div class="card-b">' +
        (pack.loading ? '<p class="page-sub">Loading fields…</p>' : (rows.length ? SC.table(["Label", "Key", "Type", "Required", "State", "Visibility", ""], rows) : '<p class="page-sub">No fields yet. Type a field name below.</p>')) +
        '<div class="form-grid" style="margin-top:12px">' +
        '<div class="field"><label class="req">Field name</label><input class="input" id="df_label_' + entity + '" placeholder="Type the field name here, for example Warranty"></div>' +
        '<div class="field"><label>Key</label><input class="input" id="df_key_' + entity + '" placeholder="Optional"></div>' +
        '<div class="field"><label>Type</label><select class="select" id="df_type_' + entity + '" style="width:100%">' + typeOpts + "</select></div>" +
        '<div class="field"><label>Default</label><input class="input" id="df_default_' + entity + '"></div>' +
        '<div class="field"><label>Order</label><input class="input" id="df_sort_' + entity + '" type="number" value="0"></div>' +
        '<div class="field full"><label>Options (dropdown / multi-select)</label><textarea class="textarea" id="df_options_' + entity + '" rows="2" placeholder="One option per line, only for dropdown or multi-select"></textarea></div>' +
        '<div class="field full"><label class="settings-check"><input type="checkbox" id="df_req_' + entity + '"> Required</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_form_' + entity + '" checked> Form</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_detail_' + entity + '" checked> Detail</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_pdf_' + entity + '" checked> Print on document</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_customer_' + entity + '" checked> Customer</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_internal_' + entity + '"> Internal only</label></div></div>' +
        '<button type="button" class="btn btn-primary btn-sm" data-action="doc-field-save" data-entity="' + entity + '">Add field</button></div></div>';
    }).join("");
};
SC.emailStudioHtml = function () {
  var q = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  if (q.panel === "compose" || q.panel === "templates") return SC.emailComposeHtml();
  return SC.emailChannelHtml();
};
SC.emailChannelHtml = function () {
  if (!SC.state.emailChannel && SC.api && !SC.state.emailChannelLoading) {
    SC.state.emailChannelLoading = true;
    var q = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
    var qs = [];
    ["q", "status", "direction", "from", "to", "page", "per_page"].forEach(function (k) {
      if (q[k]) qs.push(encodeURIComponent(k) + "=" + encodeURIComponent(q[k]));
    });
    SC.api("email-channel" + (qs.length ? "?" + qs.join("&") : "")).then(function (data) {
      SC.state.emailChannel = data || {};
      SC.state.emailChannelLoading = false;
      SC.route();
    }).catch(function (err) {
      SC.state.emailChannel = { error: (err && err.message) || "Unable to load email settings." };
      SC.state.emailChannelLoading = false;
      SC.route();
    });
  }
  var pack = SC.state.emailChannel;
  if (!pack) return '<div class="card"><div class="card-b page-sub">Loading email channel…</div></div>';
  var stats = pack.stats || {};
  var boxes = pack.mailboxes || [];
  var def = null;
  boxes.forEach(function (m) { if (m.is_default && m.status === "Active") def = m; });
  if (!def && boxes[0]) def = boxes[0];
  var act = pack.activity || { items: [], total: 0, page: 1, pages: 1 };
  var tpls = ((pack.templates && pack.templates.items) || (SC.state.emailTemplates && SC.state.emailTemplates.items) || []).slice(0, 8);
  var events = (pack.templates && pack.templates.events) || {};
  var delivery = stats.delivery_success == null ? "No data yet" : (stats.delivery_success + "%");
  var kpi = function (cls, title, value, sub) {
    return '<article class="se-kpi"><span class="se-kpi-icon ' + cls + '"></span><div><span class="se-kpi-label">' + title + "</span><strong>" + SC.esc(String(value)) + "</strong><em>" + sub + "</em></div></article>";
  };
  var rows = boxes.map(function (m) {
    return { cells: [
      SC.esc(m.email_address) + (m.is_default ? ' <span class="chip">Default</span>' : ""),
      SC.esc(m.display_name || m.name),
      "Sales outbound",
      '<span class="chip ' + (m.status === "Active" ? "chip-ok" : "chip-warn") + '">' + SC.esc(m.status || "Active") + "</span>",
      SC.esc(m.last_tested_at || "Not tested"),
      '<button type="button" class="btn btn-sm" data-action="email-mb-edit" data-id="' + m.id + '">Edit</button> ' +
      '<button type="button" class="btn btn-sm" data-action="email-mb-test" data-id="' + m.id + '">Test</button>'
    ]};
  });
  var actRows = (act.items || []).map(function (r) {
    return { cells: [
      '<span class="chip">' + SC.esc(r.direction) + "</span>",
      SC.esc(r.ticket || "—"),
      SC.esc(r.direction === "Inbound" ? r.from_email : r.to_email),
      SC.esc(r.subject),
      '<span class="chip">' + SC.esc(r.status || "") + "</span>",
      SC.esc(r.created_at || "")
    ]};
  });
  var tplRows = tpls.map(function (t) {
    return '<div class="se-tpl-row"><div><strong>' + SC.esc(t.name) + "</strong><div class=\"page-sub\">" + SC.esc(events[t.event_key] || t.event_key) + "</div></div>" +
      '<a class="btn btn-sm" href="#sales/settings?tab=emails&panel=compose&event=' + SC.esc(t.event_key) + "&id=" + t.id + '">Edit</a></div>';
  }).join("") || '<p class="page-sub">No templates yet.</p>';
  var smtpBody = !def
    ? '<p class="page-sub">Not Configured. Add an email address to set the outgoing server.</p>'
    : '<div class="se-kv"><span>SMTP Server</span><strong>' + SC.esc(def.smtp_host || "") + "</strong>" +
      "<span>Port / Encryption</span><strong>" + SC.esc((def.smtp_port || "") + " / " + (def.smtp_encryption || "")) + "</strong>" +
      "<span>Authentication</span><strong>" + (def.credential_configured ? "Stored credential" : "Not configured") + "</strong>" +
      "<span>From Address</span><strong>" + SC.esc((def.display_name || "") + " <" + (def.email_address || "") + ">") + "</strong>" +
      "<span>Reply-To</span><strong>" + SC.esc(def.email_address || "") + "</strong>" +
      "<span>Connection Status</span><strong>" + SC.esc(def.last_test_status || "Not Tested") + "</strong>" +
      "<span>Last Tested</span><strong>" + SC.esc(def.last_tested_at || "Not recorded") + "</strong></div>" +
      (def.id ? '<p style="margin:12px 0 0"><button type="button" class="btn btn-sm" data-action="email-mb-edit" data-id="' + def.id + '">Edit Settings</button></p>' : "");
  return (pack.error ? '<div class="card" style="margin-bottom:12px"><div class="card-b" style="color:var(--danger)">' + SC.esc(pack.error) + "</div></div>" : "") +
    '<div class="se-email-head"><div><h2 class="se-email-title">Email</h2><p class="page-sub" style="margin:6px 0 0">Configure sales mailboxes and templates. Quotations, PI and invoices send from the default address.</p></div>' +
    '<div class="toolbar">' +
    '<button type="button" class="btn btn-sm" data-action="email-send-test"' + (def ? ' data-id="' + def.id + '"' : "") + '>Send Test Email</button>' +
    '<button type="button" class="btn btn-primary btn-sm" data-action="email-mb-add">+ Add Email Address</button></div></div>' +
    (pack.credential_encryption_ready === false ? '<div class="se-warn">Credential encryption unavailable. OpenSSL AES-256-GCM is required to store mailbox passwords.</div>' : "") +
    '<div class="se-kpis">' +
      kpi("green", "Email Addresses", stats.mailboxes || boxes.length, "Active mailboxes for this brand") +
      kpi("purple", "Incoming Emails", stats.inbound_7d || 0, "Sales is outbound. Incoming is not polled.") +
      kpi("blue", "Outgoing Emails", stats.outbound_7d || 0, "Outbound messages recorded in the last 7 days") +
      kpi("green", "Delivery Success", delivery, "SMTP acceptance, last 7 days. Queued mail is excluded.") +
    "</div>" +
    '<div class="card" style="margin-bottom:14px"><div class="card-h">Email Addresses</div><div class="card-b">' +
    (rows.length ? SC.table(["Email Address", "Name / Description", "Assigned team", "Status", "Last tested", ""], rows) : '<p class="page-sub">No sales email address configured. Add an email address to start sending quotations.</p>') +
    "</div></div>" +
    '<div class="se-split">' +
    '<div class="card"><div class="card-h">Outgoing Email / SMTP ' + (def ? '<button type="button" class="btn btn-sm" style="float:right" data-action="email-mb-test" data-id="' + def.id + '">Test SMTP Connection</button>' : "") + "</div><div class=\"card-b\">" + smtpBody + "</div></div>" +
    '<div class="card"><div class="card-h">Email Routing</div><div class="card-b">' +
    (boxes.length ? SC.table(["Mailbox", "Destination", "Assigned team", "Status"], boxes.map(function (m) {
      return { cells: [SC.esc(m.email_address), "Quotations · PI · Invoices", "Sales outbound", m.status || "Active"] };
    })) : '<p class="page-sub">No routing is configured.</p>') +
    "</div></div></div>" +
    '<div class="se-triple">' +
    '<div class="card"><div class="card-h">Email Templates</div><div class="card-b">' + tplRows +
      '<p class="page-sub" style="margin-top:10px"><a class="btn btn-sm" href="#sales/settings?tab=emails&panel=compose">Open template editor</a> ' +
      '<button type="button" class="btn btn-sm" data-action="import-email-templates">Import</button> ' +
      '<button type="button" class="btn btn-sm" data-action="export-email-templates">Export</button></p></div></div>' +
    '<div class="card"><div class="card-h">Connection &amp; Diagnostics</div><div class="card-b"><div class="se-kv">' +
      "<span>IMAP</span><strong>Not used for Sales</strong>" +
      "<span>SMTP</span><strong>" + SC.esc((def && def.last_test_status) || (def && def.smtp_host ? "Not Tested" : "Not Configured")) + "</strong>" +
      "<span>Email Processing</span><strong>Outbound on send</strong>" +
      "<span>Last incoming sync</span><strong>Never</strong></div>" +
      (def ? '<p style="margin-top:12px"><button type="button" class="btn btn-sm" data-action="email-mb-test" data-id="' + def.id + '">Test SMTP</button></p>' : "") +
      '<p class="page-sub" style="margin-top:8px">A success state is shown only after you run a test. Opening this page does not connect to the mail server.</p></div></div>' +
    '<div class="card"><div class="card-h">Email Delivery Monitoring</div><div class="card-b"><div class="se-kv">' +
      "<span>Recorded outbound</span><strong>" + (stats.outbound_7d || 0) + "</strong>" +
      "<span>Sent</span><strong>" + (stats.outbound_sent_7d || 0) + "</strong>" +
      "<span>Failed</span><strong>" + (stats.outbound_failed_7d || 0) + "</strong>" +
      "<span>Pending</span><strong>" + (stats.outbound_pending_7d || 0) + "</strong>" +
      "<span>Success</span><strong>" + SC.esc(delivery) + "</strong></div>" +
      '<p class="page-sub" style="margin-top:8px">Sent means the SMTP server accepted the message.</p></div></div></div>' +
    '<div class="card" style="margin-top:14px"><div class="card-h">Email Activity</div><div class="card-b">' +
    '<p class="page-sub" style="margin-top:0">Outbound delivery log for quotations, PI and invoices.</p>' +
    (actRows.length ? SC.table(["Direction", "Document", "From / To", "Subject", "Status", "Time"], actRows) : '<p class="page-sub">No email activity yet.</p>') +
    '<p class="page-sub">' + (act.total || 0) + " records · page " + (act.page || 1) + " of " + (act.pages || 1) + "</p></div></div>";
};
SC.openSalesMailboxModal = function (mailbox) {
  mailbox = mailbox || {};
  var editing = !!mailbox.id;
  var cred = !!mailbox.credential_configured;
  SC.modal(
    editing ? "Manage Support Mailbox" : "Connect Support Mailbox",
    '<p class="page-sub" style="margin-top:0">Brand-scoped SMTP identity. Passwords are encrypted and never shown again.</p>' +
    '<div class="form-grid" id="seMbForm">' +
    '<input type="hidden" id="se_mb_id" value="' + (mailbox.id || "") + '">' +
    '<div class="field"><label>Display Name</label><input class="input" id="se_mb_display" value="' + SC.esc(mailbox.display_name || "") + '" placeholder="ABC Company Sales"></div>' +
    '<div class="field"><label>Support / Sender Email</label><input class="input" id="se_mb_email" value="' + SC.esc(mailbox.email_address || "") + '" placeholder="sales@abccompany.com"></div>' +
    '<div class="field"><label>Provider</label><select class="select" id="se_mb_provider">' +
      ["gmail", "microsoft365", "custom"].map(function (p) {
        return '<option value="' + p + '"' + ((mailbox.provider || "gmail") === p ? " selected" : "") + ">" + (p === "gmail" ? "Gmail" : p === "microsoft365" ? "Microsoft 365" : "Custom SMTP") + "</option>";
      }).join("") + "</select><p class=\"page-sub\" id=\"se_mb_hint\">Use a Google App Password. Do not use the normal Gmail login password.</p></div>" +
    '<div class="field"><label>Mailbox Name</label><input class="input" id="se_mb_name" value="' + SC.esc(mailbox.name || "") + '" placeholder="Primary Sales"></div>' +
    '<div class="field full"><label class="settings-check"><input type="checkbox" id="se_mb_in"' + (mailbox.inbound_enabled ? " checked" : "") + "> Inbound Email</label> " +
    '<label class="settings-check"><input type="checkbox" id="se_mb_out"' + (mailbox.outbound_enabled !== false ? " checked" : "") + "> Outbound Email</label> " +
    '<label class="settings-check"><input type="checkbox" id="se_mb_ack"' + (mailbox.send_acknowledgement ? " checked" : "") + "> Acknowledgement</label> " +
    '<label class="settings-check"><input type="checkbox" id="se_mb_def"' + (mailbox.is_default || !editing ? " checked" : "") + "> Default for this brand</label></div>" +
    (cred ? '<div class="field full"><div class="page-sub"><strong>Credential configured</strong> — existing secret is kept unless you replace it below.</div></div>' : "") +
    '<div class="field full"><label>' + (cred ? "Replace credential (optional)" : "App Password / Mail Password") + '</label><input class="input" type="password" id="se_mb_pass" autocomplete="new-password" placeholder="' + (cred ? "Leave blank to keep the saved secret" : "") + '"></div>' +
    '<div class="field full"><p class="page-sub">Passwords are encrypted with AES-256-GCM and never returned to the browser.</p></div></div>',
    '<button type="button" class="btn" data-close-modal>Cancel</button><button type="button" class="btn btn-primary" data-action="email-mb-save">Save Mailbox</button>',
    true
  );
  var prov = document.getElementById("se_mb_provider");
  if (prov) prov.addEventListener("change", function () {
    var h = document.getElementById("se_mb_hint");
    if (!h) return;
    h.textContent = prov.value === "gmail"
      ? "Use a Google App Password. Do not use the normal Gmail login password."
      : (prov.value === "microsoft365" ? "Microsoft 365 may require an app password." : "Enter your SMTP host in Gmail/Microsoft mode, or use Custom.");
  });
};
SC.emailComposeHtml = function () {
  if (!SC.state.emailTemplates && SC.api && !SC.state.emailTemplatesLoading) {
    SC.state.emailTemplatesLoading = true;
    SC.api("email-templates").then(function (data) {
      SC.state.emailTemplates = data || { items: [], events: {} };
      SC.state.emailTemplatesLoading = false;
      SC.route();
    }).catch(function () {
      SC.state.emailTemplates = { items: [], events: {} };
      SC.state.emailTemplatesLoading = false;
      SC.route();
    });
  }
  var pack = SC.state.emailTemplates;
  if (!pack) return '<div class="card"><div class="card-b page-sub">Loading email templates…</div></div>';
  var q = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  var event = q.event || "quote_send";
  var events = pack.events || {};
  var items = (pack.items || []).filter(function (t) { return t.event_key === event; });
  var current = items.filter(function (t) { return t.id === Number(q.id); })[0] || items.filter(function (t) { return t.is_default; })[0] || items[0] || {};
  var tidKey = String(current.id || 0);
  if (SC.state.emailLayoutFor !== tidKey) {
    SC.state.emailLayout = SC.emailNormalizeLayout(current.layout || {});
    SC.state.emailLayoutFor = tidKey;
  }
  var eventTabs = Object.keys(events).map(function (k) {
    return '<a class="tab' + (k === event ? " active" : "") + '" href="#sales/settings?tab=emails&panel=compose&event=' + k + '">' + SC.esc(events[k]) + "</a>";
  }).join("");
  var cards = items.map(function (t) {
    return '<div class="doc-style-card' + (current.id === t.id ? " selected" : "") + '">' +
      "<strong>" + SC.esc(t.name) + "</strong>" +
      '<span class="page-sub">' + SC.esc(t.subject) + "</span>" +
      (t.is_default ? '<span class="chip">In use</span>' : "") +
      '<div class="toolbar" style="margin-top:8px;gap:6px;flex-wrap:wrap">' +
      '<button type="button" class="btn btn-primary btn-sm" data-action="use-email-template" data-id="' + t.id + '" data-event="' + SC.esc(event) + '">Use template</button>' +
      '<a class="btn btn-sm" href="#sales/settings?tab=emails&panel=compose&event=' + event + '&id=' + t.id + '">Edit</a>' +
      "</div></div>";
  }).join("");
  var preview = (SC.state.emailPreview && SC.state.emailPreview.html) ? SC.state.emailPreview.html : '<p class="page-sub">Click Preview to see this email with sample customer data.</p>';
  var fields = [
    ["customer_name", "Customer name"],
    ["quotation_number", "Quotation no."],
    ["quotation_amount", "Amount"],
    ["quotation_link", "Quotation link"],
    ["salesperson_name", "Your name"]
  ];
  var fieldBtns = fields.map(function (f) {
    return '<button type="button" class="btn btn-sm" data-action="email-fmt" data-cmd="field" data-field="' + f[0] + '">' + SC.esc(f[1]) + "</button>";
  }).join("");
  var html = '<p style="margin:0 0 12px"><a class="btn btn-sm" href="#sales/settings?tab=emails">← Email channel</a></p>' +
    '<div class="card" style="margin-bottom:12px"><div class="card-b"><p class="page-sub" style="margin:0 0 10px">Write the email in normal language, like Outlook or Gmail. Use the buttons to insert customer name or quotation number. Attach a brochure image or PDF below — it goes out with the mail. Quotation send still includes Accept / Reject.</p>' +
    '<div class="tabs" style="flex-wrap:wrap;margin:0">' + eventTabs + "</div></div></div>" +
    '<div class="doc-studio"><div class="doc-studio-pick"><div class="card" style="margin-bottom:12px"><div class="card-h">Prebuilt emails</div><div class="card-b"><div class="doc-style-grid">' + (cards || '<p class="page-sub">None yet.</p>') + "</div></div></div>" +
    '<div class="card"><div class="card-h">Edit ' + SC.esc(current.name || "template") + '</div><div class="card-b">' +
    '<div class="form-grid">' +
    '<div class="field"><label>Name</label><input class="input" id="em_name" value="' + SC.esc(current.name || "") + '"></div>' +
    '<div class="field"><label>Subject</label><input class="input" id="em_subject" value="' + SC.esc(current.subject || "") + '"></div>' +
    '<div class="field full"><label>Message</label>' +
    '<div class="email-toolbar">' +
    '<button type="button" class="btn btn-sm" data-action="email-fmt" data-cmd="bold"><b>B</b></button>' +
    '<button type="button" class="btn btn-sm" data-action="email-fmt" data-cmd="italic"><i>I</i></button>' +
    '<button type="button" class="btn btn-sm" data-action="email-fmt" data-cmd="underline"><u>U</u></button>' +
    '<button type="button" class="btn btn-sm" data-action="email-fmt" data-cmd="insertUnorderedList">List</button>' +
    fieldBtns +
    "</div>" +
    '<textarea id="em_body_src" hidden>' + SC.esc(current.body_html || "") + "</textarea>" +
    '<div class="email-editor" id="em_body" contenteditable="true" data-placeholder="Dear customer, write the email here…"></div>' +
    '<p class="page-sub" style="margin:8px 0 0">The customer sees normal text. Insert fields where a name or number should appear.</p></div>' +
    '<div class="field full" id="em_media_wrap">' + SC.emailMediaBoardHtml(current) + "</div>" +
    '<div class="field full"><label class="settings-check"><input type="checkbox" id="em_default"' + (current.is_default ? " checked" : "") + "> Default for this event</label> " +
    '<label class="settings-check"><input type="checkbox" id="em_attach"' + (current.attach_document ? " checked" : "") + "> Also attach generated quotation / PI / invoice PDF</label> " +
    '<label class="settings-check"><input type="checkbox" id="em_link"' + (current.include_link !== false ? " checked" : "") + "> Include public link</label></div></div>" +
    '<div class="toolbar" style="margin-top:10px;flex-wrap:wrap">' +
    '<button type="button" class="btn btn-primary" data-action="save-email-template" data-id="' + (current.id || "") + '" data-event="' + SC.esc(event) + '">Save template</button> ' +
    '<button type="button" class="btn btn-primary" data-action="use-email-template" data-id="' + (current.id || "") + '" data-event="' + SC.esc(event) + '">Use this template</button> ' +
    '<button type="button" class="btn" data-action="preview-email-template" data-id="' + (current.id || "") + '">Preview</button> ' +
    '<button type="button" class="btn" data-action="new-email-template" data-event="' + SC.esc(event) + '">New</button> ' +
    '<button type="button" class="btn" data-action="import-email-templates">Import</button> ' +
    '<button type="button" class="btn" data-action="export-email-templates">Export</button>' +
    '<input type="file" id="em_import_file" accept=".json,application/json" hidden></div></div></div></div>' +
    '<div class="doc-studio-preview card"><div class="card-h">Email preview</div><div class="card-b"><div id="email-live-preview" class="email-preview-body">' + preview + "</div>" +
    (SC.state.emailPreview && SC.state.emailPreview.subject ? '<p class="page-sub">Subject: ' + SC.esc(SC.state.emailPreview.subject) + "</p>" : "") +
    "</div></div></div>";
  setTimeout(function () { if (typeof SC.mountEmailEditor === "function") SC.mountEmailEditor(); }, 0);
  return html;
};
SC.emailNormalizeLayout = function (layout) {
  layout = layout && typeof layout === "object" ? layout : {};
  var nImg = parseInt(layout.image_slots, 10);
  var nDoc = parseInt(layout.doc_slots, 10);
  if (isNaN(nImg)) nImg = 3;
  if (isNaN(nDoc)) nDoc = 1;
  if (nImg < 0) nImg = 0;
  if (nImg > 8) nImg = 8;
  if (nDoc < 0) nDoc = 0;
  if (nDoc > 5) nDoc = 5;
  var images = Array.isArray(layout.images) ? layout.images.slice() : [];
  var docs = Array.isArray(layout.docs) ? layout.docs.slice() : [];
  while (images.length < nImg) images.push({});
  if (images.length > nImg) images = images.slice(0, nImg);
  while (docs.length < nDoc) docs.push({});
  if (docs.length > nDoc) docs = docs.slice(0, nDoc);
  return { image_slots: nImg, doc_slots: nDoc, images: images, docs: docs };
};
SC.emailMediaBoardHtml = function (current) {
  current = current || {};
  var layout = SC.emailNormalizeLayout(current.layout || SC.state.emailLayout || {});
  SC.state.emailLayout = layout;
  var tid = current.id || "";
  var imgFrames = "";
  for (var i = 0; i < layout.image_slots; i++) {
    imgFrames += SC.emailImageSlotHtml(tid, i, layout.images[i] || {});
  }
  var docFrames = "";
  for (var d = 0; d < layout.doc_slots; d++) {
    docFrames += SC.emailDocSlotHtml(tid, d, layout.docs[d] || {});
  }
  return '<label>Images and documents in this email</label>' +
    '<div class="email-slot-counts">' +
    '<label>How many images <input class="input" id="em_img_count" type="number" min="0" max="8" value="' + layout.image_slots + '" style="width:72px"></label>' +
    '<label>How many documents <input class="input" id="em_doc_count" type="number" min="0" max="5" value="' + layout.doc_slots + '" style="width:72px"></label>' +
    '<button type="button" class="btn btn-sm" data-action="email-slots-apply">Show frames</button></div>' +
    '<p class="page-sub">Click a frame to add a photo or PDF. The picture shows in the frame and in Email preview on the right.</p>' +
    (layout.image_slots ? '<div class="email-slot-grid" id="em_image_slots">' + imgFrames + "</div>" : "") +
    (layout.doc_slots ? '<div class="email-slot-grid email-doc-grid" id="em_doc_slots">' + docFrames + "</div>" : "") +
    '<div id="em_files"></div>';
};
SC.emailPublicUrl = function (url, path) {
  url = String(url || "");
  path = String(path || "").replace(/\\/g, "/");
  if (url.indexOf("blob:") === 0 || url.indexOf("data:") === 0) return url;
  url = url.replace(/\/index\.php(?=\/|$)/g, "");
  if (!url && path) url = "/" + path.replace(/^\/+/, "");
  if (url && url.indexOf("http") !== 0 && url.charAt(0) !== "/") url = "/" + url;
  return url;
};
SC.emailImageSlotHtml = function (templateId, index, slot) {
  slot = slot || {};
  var url = SC.emailPublicUrl(slot.url || "", slot.path || "");
  var size = slot.size || "md";
  var fit = slot.fit === "contain" ? "contain" : "cover";
  var zoom = Number(slot.zoom || 100);
  var has = !!url;
  return '<div class="email-slot email-slot-' + size + '" data-email-slot="image" data-index="' + index + '">' +
    '<div class="email-slot-frame-wrap">' +
    '<div class="email-slot-frame">' +
    (has
      ? '<img src="' + SC.esc(url) + '" alt="" style="object-fit:' + fit + ';transform:scale(' + (zoom / 100) + ')">'
      : '<span class="email-slot-empty">Image ' + (index + 1) + '<br><small>Click to add</small></span>') +
    "</div>" +
    '<input type="file" accept="image/png,image/jpeg,image/jpg,image/webp,.png,.jpg,.jpeg,.webp" class="email-slot-file" data-email-slot-file="image" data-index="' + index + '" data-id="' + (templateId || "") + '" title="Click to add image">' +
    "</div>" +
    (has
      ? '<div class="email-slot-tools">' +
        '<button type="button" class="btn btn-sm" data-action="email-slot-size" data-kind="image" data-index="' + index + '" data-size="sm">Smaller</button>' +
        '<button type="button" class="btn btn-sm" data-action="email-slot-size" data-kind="image" data-index="' + index + '" data-size="md">Medium</button>' +
        '<button type="button" class="btn btn-sm" data-action="email-slot-size" data-kind="image" data-index="' + index + '" data-size="lg">Larger</button>' +
        '<button type="button" class="btn btn-sm btn-primary" data-action="email-slot-crop" data-index="' + index + '">Crop</button>' +
        '<button type="button" class="btn btn-sm" data-action="email-slot-clear" data-kind="image" data-index="' + index + '">Remove</button></div>'
      : "") +
    "</div>";
};
SC.emailDocSlotHtml = function (templateId, index, slot) {
  slot = slot || {};
  var url = SC.emailPublicUrl(slot.url || "", slot.path || "");
  var name = slot.name || "PDF / document";
  var isPdf = /\.pdf($|\?)/i.test(url || name);
  return '<div class="email-slot email-slot-doc" data-email-slot="doc" data-index="' + index + '">' +
    '<div class="email-slot-frame-wrap">' +
    '<div class="email-slot-frame">' +
    (url
      ? (isPdf
        ? '<div class="email-slot-empty">PDF<br><small>' + SC.esc(name) + "</small></div>"
        : '<img src="' + SC.esc(url) + '" alt="">')
      : '<span class="email-slot-empty">Document ' + (index + 1) + '<br><small>Click to add PDF or image</small></span>') +
    "</div>" +
    '<input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*" class="email-slot-file" data-email-slot-file="doc" data-index="' + index + '" data-id="' + (templateId || "") + '" title="Click to add PDF or image">' +
    "</div>" +
    (url ? '<div class="email-slot-tools"><a class="btn btn-sm" href="' + SC.esc(url) + '" target="_blank" rel="noopener">Open</a> ' +
      '<button type="button" class="btn btn-sm" data-action="email-slot-clear" data-kind="doc" data-index="' + index + '">Remove</button></div>' : "") +
    "</div>";
};
SC.emailFilesHtml = function (templateId, files) {
  files = files || [];
  if (!files.length) return "";
  return '<ul class="email-file-list" style="margin-top:10px">' + files.map(function (f) {
    var name = SC.esc(f.file_name || "file");
    var url = SC.esc(f.url || "");
    var isImg = /\.(png|jpe?g|webp|gif)$/i.test(f.file_name || f.url || "");
    return '<li class="email-file-item">' +
      (isImg && url ? '<img src="' + url + '" alt="">' : '<span class="chip">File</span>') +
      (url ? '<a href="' + url + '" target="_blank" rel="noopener">' + name + "</a>" : "<span>" + name + "</span>") +
      '<button type="button" class="btn btn-sm" data-action="email-file-remove" data-id="' + templateId + '" data-file-id="' + (f.id || 0) + '">Remove</button></li>';
  }).join("") + "</ul>";
};
SC.redrawEmailMediaBoard = function () {
  var wrap = document.getElementById("em_media_wrap");
  if (!wrap) return;
  var current = { id: (document.querySelector("[data-action='save-email-template']") || {}).getAttribute ? document.querySelector("[data-action='save-email-template']").getAttribute("data-id") : "", layout: SC.state.emailLayout };
  wrap.innerHTML = SC.emailMediaBoardHtml(current);
  if (typeof SC.icons === "function") SC.icons();
  if (typeof SC.emailPaintPreview === "function") SC.emailPaintPreview();
};
SC.emailClientGalleryHtml = function (layout) {
  layout = SC.emailNormalizeLayout(layout || SC.state.emailLayout || {});
  var html = "";
  (layout.images || []).forEach(function (img) {
    var url = SC.emailPublicUrl((img && img.url) || "", (img && img.path) || "");
    if (!url) return;
    var size = (img && img.size) || "md";
    var fit = (img && img.fit) === "contain" ? "contain" : "cover";
    var zoom = Number((img && img.zoom) || 100);
    var height = size === "sm" ? "120px" : (size === "lg" ? "320px" : "200px");
    html += '<div class="email-live-shot"><img src="' + SC.esc(url) + '" alt="" style="width:100%;height:' + height + ';object-fit:' + fit + ';transform:scale(' + (zoom / 100) + ');display:block"></div>';
  });
  (layout.docs || []).forEach(function (doc) {
    var url = SC.emailPublicUrl((doc && doc.url) || "", (doc && doc.path) || "");
    if (!url) return;
    html += '<p class="page-sub" style="margin:8px 0 0">Document: <a href="' + SC.esc(url) + '" target="_blank" rel="noopener">' + SC.esc((doc && doc.name) || "Document") + "</a></p>";
  });
  return html ? '<div class="email-live-gallery">' + html + "</div>" : "";
};
SC.emailPaintPreview = function () {
  var box = document.getElementById("email-live-preview");
  if (!box) return;
  var body = typeof SC.emailBodyHtml === "function" ? SC.emailBodyHtml() : "";
  var gallery = SC.emailClientGalleryHtml(SC.state.emailLayout);
  if (!body && !gallery) {
    box.innerHTML = '<p class="page-sub">Add text or click a frame to add a picture. It shows here in the email.</p>';
    return;
  }
  box.innerHTML = (body || "") + gallery;
};
SC.emailQuickSaveLayout = function () {
  var btn = document.querySelector("[data-action='save-email-template']");
  var id = btn && btn.getAttribute("data-id");
  if (!id || !SC.api) return Promise.resolve();
  return SC.api("email-templates", { method: "POST", body: {
    id: id,
    event_key: (btn && btn.getAttribute("data-event")) || "quote_send",
    name: (document.getElementById("em_name") || {}).value || "Email template",
    subject: (document.getElementById("em_subject") || {}).value || "",
    body_html: typeof SC.emailBodyHtml === "function" ? SC.emailBodyHtml() : "",
    layout_json: typeof SC.emailCollectLayout === "function" ? SC.emailCollectLayout() : {},
    is_default: !!(document.getElementById("em_default") && document.getElementById("em_default").checked),
    attach_document: !!(document.getElementById("em_attach") && document.getElementById("em_attach").checked),
    include_link: !!(document.getElementById("em_link") && document.getElementById("em_link").checked)
  }});
};
SC.emailCollectLayout = function () {
  return SC.emailNormalizeLayout(SC.state.emailLayout || {});
};
SC.emailFlushPending = function (templateId) {
  var pending = SC.state.emailPending || {};
  var keys = Object.keys(pending);
  if (!templateId || !keys.length) return Promise.resolve();
  var chain = Promise.resolve();
  keys.forEach(function (key) {
    chain = chain.then(function () {
      var parts = key.split(":");
      var kind = parts[0] || "image";
      var index = parseInt(parts[1], 10) || 0;
      var file = pending[key];
      if (!file) return;
      var fd = new FormData();
      fd.append("file", file);
      return SC.api("email-templates/" + encodeURIComponent(templateId) + "/files", { method: "POST", body: fd }).then(function (data) {
        var files = (data && data.files) || [];
        var last = files.length ? files[files.length - 1] : null;
        var url = (last && last.url) || "";
        if (!url && last && last.file_path) url = "/" + String(last.file_path).replace(/^\/+/, "");
        var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
        var prev = (kind === "doc" ? layout.docs[index] : layout.images[index]) || {};
        var item = {
          url: url,
          path: (last && last.file_path) || "",
          name: (last && last.file_name) || file.name,
          file_id: (last && last.id) || 0,
          size: prev.size || "md",
          fit: prev.fit || "cover",
          zoom: prev.zoom || 100
        };
        if (kind === "doc") layout.docs[index] = item;
        else layout.images[index] = item;
        SC.state.emailLayout = layout;
      });
    });
  });
  return chain.then(function () { SC.state.emailPending = {}; });
};
SC.emailCropAspects = ["free", "1", "4:3", "16:9", "9:16"];
SC.openEmailCropEditor = function (index) {
  var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
  var slot = layout.images[index] || {};
  var url = SC.emailPublicUrl(slot.url || "", slot.path || "");
  if (!url) { SC.toast("Add an image first", true); return; }
  var source = SC.emailPublicUrl(slot.orig_url || url, slot.orig_path || slot.path || "");
  SC.emailCropState = {
    index: index,
    url: url,
    source: source,
    orig_path: slot.orig_path || slot.path || "",
    aspect: "free",
    rotation: 0,
    turn: 0,
    box: null,
    drag: null
  };
  var old = document.getElementById("em_crop");
  if (old) old.remove();
  var root = document.createElement("div");
  root.id = "em_crop";
  root.className = "em-crop";
  root.innerHTML =
    '<div class="em-crop-top"><button type="button" class="em-crop-back" data-action="email-crop-close">← Crop</button></div>' +
    '<div class="em-crop-stage" id="em_crop_stage">' +
      '<div class="em-crop-img-wrap" id="em_crop_img_wrap">' +
        '<img id="em_crop_img" alt="">' +
        '<div class="em-crop-box" id="em_crop_box">' +
          '<div class="em-crop-grid"></div>' +
          '<span class="em-crop-h nw" data-em-crop-h="nw"></span>' +
          '<span class="em-crop-h n" data-em-crop-h="n"></span>' +
          '<span class="em-crop-h ne" data-em-crop-h="ne"></span>' +
          '<span class="em-crop-h e" data-em-crop-h="e"></span>' +
          '<span class="em-crop-h se" data-em-crop-h="se"></span>' +
          '<span class="em-crop-h s" data-em-crop-h="s"></span>' +
          '<span class="em-crop-h sw" data-em-crop-h="sw"></span>' +
          '<span class="em-crop-h w" data-em-crop-h="w"></span>' +
        "</div>" +
      "</div>" +
    "</div>" +
    '<div class="em-crop-bottom">' +
      '<div class="em-crop-row">' +
        '<button type="button" class="em-crop-text" data-action="email-crop-reset">Reset</button>' +
        '<button type="button" class="em-crop-go" data-action="email-crop-apply" title="Apply crop">▣</button>' +
        '<button type="button" class="em-crop-icon" data-action="email-crop-rotate" title="Rotate">↻</button>' +
        '<button type="button" class="em-crop-ratio" data-action="email-crop-aspect" id="em_crop_aspect">Free</button>' +
      "</div>" +
      '<div class="em-crop-rot">' +
        '<span id="em_crop_rot_lbl">0°</span>' +
        '<input type="range" id="em_crop_rot" min="-45" max="45" value="0" step="1">' +
      "</div>" +
      '<div class="em-crop-apply-wrap"><button type="button" class="btn btn-primary em-crop-apply-btn" data-action="email-crop-apply">Apply crop</button></div>' +
    "</div>";
  document.body.appendChild(root);
  document.body.classList.add("em-crop-open");
  var img = document.getElementById("em_crop_img");
  img.onload = function () { SC.emailCropFitStage(); };
  img.onerror = function () {
    var stage = document.getElementById("em_crop_stage");
    if (stage) stage.innerHTML = '<p style="color:#fff;text-align:center;padding:24px">This picture could not be opened for crop. Save the template, then try Crop again.</p>';
  };
  fetch(source, { credentials: "same-origin" }).then(function (res) { return res.blob(); }).then(function (blob) {
    var local = URL.createObjectURL(blob);
    SC.emailCropState.localSrc = local;
    img.src = local;
  }).catch(function () { img.src = source; });
  SC.emailCropBind();
  root.addEventListener("click", function (e) {
    var actEl = e.target.closest("[data-action]");
    if (!actEl) { e.stopPropagation(); return; }
    e.preventDefault();
    e.stopPropagation();
    if (typeof SC.handleAction === "function") SC.handleAction(actEl.getAttribute("data-action"), actEl);
  });
};
SC.closeEmailCropEditor = function () {
  var el = document.getElementById("em_crop");
  if (el) el.remove();
  document.body.classList.remove("em-crop-open");
  SC.emailCropState = null;
};
SC.emailCropRatio = function (aspect, w, h) {
  if (aspect === "1") return 1;
  if (aspect === "4:3") return 4 / 3;
  if (aspect === "16:9") return 16 / 9;
  if (aspect === "9:16") return 9 / 16;
  return w / h;
};
SC.emailCropFitStage = function () {
  var st = SC.emailCropState;
  var img = document.getElementById("em_crop_img");
  var stage = document.getElementById("em_crop_stage");
  var wrap = document.getElementById("em_crop_img_wrap");
  if (!st || !img || !stage || !wrap || !img.naturalWidth) return;
  var maxW = Math.max(220, stage.clientWidth - 28);
  var maxH = Math.max(220, stage.clientHeight - 28);
  var nw = img.naturalWidth;
  var nh = img.naturalHeight;
  if (st.turn % 2) { var t = nw; nw = nh; nh = t; }
  var r = nw / nh;
  var w = maxW;
  var h = w / r;
  if (h > maxH) { h = maxH; w = h * r; }
  wrap.style.width = Math.round(w) + "px";
  wrap.style.height = Math.round(h) + "px";
  img.style.transform = "rotate(" + ((st.turn * 90) + st.rotation) + "deg)";
  if (!st.box) {
    var sideW = w * 0.86;
    var sideH = h * 0.86;
    if (st.aspect !== "free") {
      var ar = SC.emailCropRatio(st.aspect, sideW, sideH);
      if (sideW / sideH > ar) sideW = sideH * ar;
      else sideH = sideW / ar;
    }
    st.box = { x: (w - sideW) / 2, y: (h - sideH) / 2, w: sideW, h: sideH };
  }
  SC.emailCropPaintBox();
};
SC.emailCropPaintBox = function () {
  var st = SC.emailCropState;
  var box = document.getElementById("em_crop_box");
  var wrap = document.getElementById("em_crop_img_wrap");
  if (!st || !st.box || !box || !wrap) return;
  var maxW = wrap.clientWidth;
  var maxH = wrap.clientHeight;
  var b = st.box;
  if (b.w < 48) b.w = 48;
  if (b.h < 48) b.h = 48;
  if (b.w > maxW) b.w = maxW;
  if (b.h > maxH) b.h = maxH;
  if (b.x < 0) b.x = 0;
  if (b.y < 0) b.y = 0;
  if (b.x + b.w > maxW) b.x = maxW - b.w;
  if (b.y + b.h > maxH) b.y = maxH - b.h;
  box.style.left = b.x + "px";
  box.style.top = b.y + "px";
  box.style.width = b.w + "px";
  box.style.height = b.h + "px";
};
SC.emailCropBind = function () {
  var wrap = document.getElementById("em_crop_img_wrap");
  var box = document.getElementById("em_crop_box");
  var rot = document.getElementById("em_crop_rot");
  if (!wrap || !box) return;
  var onMove = function (e) {
    var st = SC.emailCropState;
    if (!st || !st.drag) return;
    e.preventDefault();
    var pt = e.touches ? e.touches[0] : e;
    var dx = pt.clientX - st.drag.x;
    var dy = pt.clientY - st.drag.y;
    var b = st.drag.start;
    var mode = st.drag.mode;
    var next = { x: b.x, y: b.y, w: b.w, h: b.h };
    if (mode === "move") {
      next.x = b.x + dx;
      next.y = b.y + dy;
    } else {
      if (mode.indexOf("w") >= 0) { next.x = b.x + dx; next.w = b.w - dx; }
      if (mode.indexOf("e") >= 0) { next.w = b.w + dx; }
      if (mode.indexOf("n") >= 0) { next.y = b.y + dy; next.h = b.h - dy; }
      if (mode.indexOf("s") >= 0) { next.h = b.h + dy; }
      if (st.aspect !== "free") {
        var ar = SC.emailCropRatio(st.aspect, next.w, next.h);
        if (mode === "n" || mode === "s") { next.w = next.h * ar; next.x = b.x + (b.w - next.w) / 2; }
        else if (mode === "e" || mode === "w") { next.h = next.w / ar; next.y = b.y + (b.h - next.h) / 2; }
        else { next.h = next.w / ar; if (mode.indexOf("n") >= 0) next.y = b.y + b.h - next.h; }
      }
    }
    st.box = next;
    SC.emailCropPaintBox();
  };
  var onUp = function () {
    if (SC.emailCropState) SC.emailCropState.drag = null;
    document.removeEventListener("mousemove", onMove);
    document.removeEventListener("mouseup", onUp);
    document.removeEventListener("touchmove", onMove);
    document.removeEventListener("touchend", onUp);
  };
  box.onmousedown = box.ontouchstart = function (e) {
    if (e.target && e.target.getAttribute("data-em-crop-h")) return;
    var st = SC.emailCropState;
    if (!st) return;
    var pt = e.touches ? e.touches[0] : e;
    st.drag = { mode: "move", x: pt.clientX, y: pt.clientY, start: { x: st.box.x, y: st.box.y, w: st.box.w, h: st.box.h } };
    document.addEventListener("mousemove", onMove);
    document.addEventListener("mouseup", onUp);
    document.addEventListener("touchmove", onMove, { passive: false });
    document.addEventListener("touchend", onUp);
    e.preventDefault();
  };
  box.querySelectorAll("[data-em-crop-h]").forEach(function (h) {
    h.onmousedown = h.ontouchstart = function (e) {
      var st = SC.emailCropState;
      if (!st) return;
      var pt = e.touches ? e.touches[0] : e;
      st.drag = { mode: h.getAttribute("data-em-crop-h"), x: pt.clientX, y: pt.clientY, start: { x: st.box.x, y: st.box.y, w: st.box.w, h: st.box.h } };
      document.addEventListener("mousemove", onMove);
      document.addEventListener("mouseup", onUp);
      document.addEventListener("touchmove", onMove, { passive: false });
      document.addEventListener("touchend", onUp);
      e.preventDefault();
      e.stopPropagation();
    };
  });
  if (rot) {
    rot.oninput = function () {
      var st = SC.emailCropState;
      if (!st) return;
      st.rotation = parseInt(rot.value, 10) || 0;
      var lbl = document.getElementById("em_crop_rot_lbl");
      if (lbl) lbl.textContent = st.rotation + "°";
      var img = document.getElementById("em_crop_img");
      if (img) img.style.transform = "rotate(" + ((st.turn * 90) + st.rotation) + "deg)";
    };
  }
};
SC.emailCropSetAspect = function () {
  var st = SC.emailCropState;
  if (!st) return;
  var list = SC.emailCropAspects;
  var i = list.indexOf(st.aspect);
  st.aspect = list[(i + 1) % list.length];
  var labels = { free: "Free", "1": "1:1", "4:3": "4:3", "16:9": "16:9", "9:16": "9:16" };
  var btn = document.getElementById("em_crop_aspect");
  if (btn) btn.textContent = labels[st.aspect] || "Free";
  var wrap = document.getElementById("em_crop_img_wrap");
  if (!wrap || !st.box) return;
  var cx = st.box.x + st.box.w / 2;
  var cy = st.box.y + st.box.h / 2;
  var w = st.box.w;
  var h = st.box.h;
  if (st.aspect !== "free") {
    var ar = SC.emailCropRatio(st.aspect, w, h);
    h = w / ar;
    if (h > wrap.clientHeight) { h = wrap.clientHeight; w = h * ar; }
    if (w > wrap.clientWidth) { w = wrap.clientWidth; h = w / ar; }
  }
  st.box = { x: cx - w / 2, y: cy - h / 2, w: w, h: h };
  SC.emailCropPaintBox();
};
SC.emailCropApply = function () {
  var st = SC.emailCropState;
  var img = document.getElementById("em_crop_img");
  var wrap = document.getElementById("em_crop_img_wrap");
  if (!st || !img || !wrap || !st.box) return;
  var angle = ((st.turn * 90) + st.rotation) * Math.PI / 180;
  var nw = img.naturalWidth;
  var nh = img.naturalHeight;
  var sin = Math.abs(Math.sin(angle));
  var cos = Math.abs(Math.cos(angle));
  var rw = Math.max(1, Math.round(nw * cos + nh * sin));
  var rh = Math.max(1, Math.round(nw * sin + nh * cos));
  var work = document.createElement("canvas");
  work.width = rw;
  work.height = rh;
  var wctx = work.getContext("2d");
  wctx.fillStyle = "#000";
  wctx.fillRect(0, 0, rw, rh);
  wctx.translate(rw / 2, rh / 2);
  wctx.rotate(angle);
  wctx.drawImage(img, -nw / 2, -nh / 2);
  var sx = Math.max(0, Math.round(st.box.x / wrap.clientWidth * rw));
  var sy = Math.max(0, Math.round(st.box.y / wrap.clientHeight * rh));
  var sw = Math.max(8, Math.round(st.box.w / wrap.clientWidth * rw));
  var sh = Math.max(8, Math.round(st.box.h / wrap.clientHeight * rh));
  if (sx + sw > rw) sw = rw - sx;
  if (sy + sh > rh) sh = rh - sy;
  var canvas = document.createElement("canvas");
  canvas.width = sw;
  canvas.height = sh;
  canvas.getContext("2d").drawImage(work, sx, sy, sw, sh, 0, 0, sw, sh);
  var finish = function (blob) {
    if (!blob) { SC.toast("Could not crop this picture", true); return; }
    var file = window.File ? new File([blob], "crop.jpg", { type: "image/jpeg" }) : blob;
    var localUrl = URL.createObjectURL(blob);
    var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
    var prev = layout.images[st.index] || {};
    var item = {
      url: localUrl,
      path: "",
      orig_url: st.source,
      orig_path: st.orig_path || "",
      name: prev.name || "crop.jpg",
      file_id: 0,
      size: prev.size || "md",
      fit: "cover",
      zoom: 100
    };
    layout.images[st.index] = item;
    SC.state.emailLayout = layout;
    var btn = document.querySelector("[data-action='save-email-template']");
    var tid = btn && btn.getAttribute("data-id");
    var done = function () {
      SC.closeEmailCropEditor();
      if (typeof SC.redrawEmailMediaBoard === "function") SC.redrawEmailMediaBoard();
      SC.toast("Crop applied");
    };
    if (!tid) {
      SC.state.emailPending = SC.state.emailPending || {};
      SC.state.emailPending["image:" + st.index] = file;
      done();
      return;
    }
    var fd = new FormData();
    fd.append("file", file, "crop.jpg");
    SC.api("email-templates/" + encodeURIComponent(tid) + "/files", { method: "POST", body: fd }).then(function (data) {
      var files = (data && data.files) || [];
      var last = files.length ? files[files.length - 1] : null;
      item.url = SC.emailPublicUrl((last && last.url) || "", (last && last.file_path) || "") || localUrl;
      item.path = (last && last.file_path) || "";
      item.file_id = (last && last.id) || 0;
      layout.images[st.index] = item;
      SC.state.emailLayout = layout;
      if (typeof SC.emailQuickSaveLayout === "function") SC.emailQuickSaveLayout();
      done();
    }).catch(function () {
      SC.state.emailPending = SC.state.emailPending || {};
      SC.state.emailPending["image:" + st.index] = file;
      done();
    });
  };
  if (canvas.toBlob) canvas.toBlob(finish, "image/jpeg", 0.92);
  else {
    var data = canvas.toDataURL("image/jpeg", 0.92);
    var bin = atob(data.split(",")[1]);
    var arr = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
    finish(new Blob([arr], { type: "image/jpeg" }));
  }
};
SC.mountEmailEditor = function () {
  var src = document.getElementById("em_body_src");
  var ed = document.getElementById("em_body");
  if (!ed || ed.getAttribute("data-ready") === "1") return;
  var html = src ? src.value : "";
  ed.innerHTML = html || "<p><br></p>";
  ed.setAttribute("data-ready", "1");
  if (typeof SC.icons === "function") SC.icons();
  if (typeof SC.emailPaintPreview === "function") SC.emailPaintPreview();
};
SC.emailBodyHtml = function () {
  var ed = document.getElementById("em_body");
  if (ed && ed.getAttribute("contenteditable") === "true") return ed.innerHTML || "";
  var src = document.getElementById("em_body_src");
  return src ? src.value : "";
};
SC.ensureDocFieldAdmin = function () {
  SC.state.docFieldAdmin = SC.state.docFieldAdmin || {};
  ["quote", "proforma", "invoice"].forEach(function (entity) {
    if (SC.state.docFieldAdmin[entity] || !SC.api) return;
    SC.state.docFieldAdmin[entity] = { loading: true, items: [] };
    SC.api("document-fields/" + entity + "?all=1").then(function (data) {
      SC.state.docFieldAdmin[entity] = { loading: false, items: (data && data.items) || [] };
      SC.route();
    }).catch(function () {
      SC.state.docFieldAdmin[entity] = { loading: false, items: [] };
    });
  });
};
SC.quoteCommercialPayload = function (key) {
  var draft = SC.captureQuoteDraft(key);
  if (!draft) return null;
  var lines = (draft.lines || []).filter(function (line) {
    return Number(line.product_id) > 0 && String(line.name || "").trim() !== "";
  });
  if (!lines.length) {
    SC.toast("Select a product before saving or sending. A product is not added automatically.", true);
    return null;
  }
  if (lines.some(function (line) { return !(Number(line.delivery_days) > 0); })) {
    SC.toast("Enter how many days delivery will take for each product.", true);
    return null;
  }
  var payload = {
    items: lines.map(function (line) {
      return {
        product_id: line.product_id || 0,
        product_name: String(line.name).trim(),
        quantity: Number(line.qty) || 1,
        unit_price: Number(line.rate) || 0,
        discount_pct: Number(line.discount_pct) || 0,
        tax_rate: Number(line.gst) || 0,
        delivery_days: Number(line.delivery_days) || 0,
        uom: "Nos"
      };
    })
  };
  var extra = typeof SC.collectDocFields === "function" ? SC.collectDocFields() : null;
  if (extra && Object.keys(extra).length) payload.custom_fields = extra;
  var desc = document.getElementById("quote_description");
  if (desc && String(desc.value || "").trim()) payload.document_description = desc.value;
  return payload;
};

SC.quotePickProduct = function (select) {
  var row = select.closest("[data-quote-line]");
  if (!row) return;
  var product = (SC_DATA.products || []).find(function (item) { return String(item.numeric_id || item.id) === String(select.value); });
  var book = product ? SC.quoteBookLine(product) : null;
  var name = row.querySelector(".ql-name");
  var rate = row.querySelector(".ql-rate");
  var gst = row.querySelector(".ql-gst");
  var disc = row.querySelector(".ql-disc");
  if (product && name) name.value = product.name || "";
  if (rate) rate.value = book ? book.unit_price : (product && product.price != null ? product.price : "");
  if (gst) gst.value = book && book.gst != null ? book.gst : (product && product.tax != null ? product.tax : 18);
  if (disc) disc.setAttribute("data-cap", book ? String(book.max_discount_pct) : "");
  var capNote = row.querySelector(".ql-cap");
  if (capNote) capNote.textContent = book ? "Cap " + book.max_discount_pct + "%" : "No price-book cap";
  SC.quoteRecalc(select);
};

SC.quoteRecalc = function (el) {
  var root = el && el.closest ? el.closest("[data-quote-editor]") : null;
  if (!root) root = document.querySelector("[data-quote-editor]");
  if (!root) return;
  var subtotal = 0;
  var discountTotal = 0;
  var taxTotal = 0;
  var over = false;
  root.querySelectorAll("[data-quote-line]").forEach(function (row) {
    var qty = Number((row.querySelector(".ql-qty") || {}).value || 0);
    var rate = Number((row.querySelector(".ql-rate") || {}).value || 0);
    var discPct = Number((row.querySelector(".ql-disc") || {}).value || 0);
    var gstPct = Number((row.querySelector(".ql-gst") || {}).value || 0);
    var capRaw = (row.querySelector(".ql-disc") || {}).getAttribute ? row.querySelector(".ql-disc").getAttribute("data-cap") : "";
    var cap = capRaw === "" || capRaw == null ? null : Number(capRaw);
    if (discPct < 0) discPct = 0;
    if (gstPct < 0) gstPct = 0;
    var gross = qty * rate;
    var discAmt = gross * discPct / 100;
    var taxable = Math.max(0, gross - discAmt);
    var tax = Math.round(taxable * gstPct) / 100;
    var lineFinal = taxable + tax;
    var picked = (row.querySelector(".ql-pick") || {}).value;
    var taxBox = row.querySelector(".ql-tax");
    var shown = row.querySelector(".ql-line");
    if (!picked) {
      if (taxBox) taxBox.textContent = "—";
      if (shown) shown.textContent = "—";
    } else {
      subtotal += gross;
      discountTotal += discAmt;
      taxTotal += tax;
      if (taxBox) taxBox.textContent = SC.inr(tax);
      if (shown) shown.textContent = SC.inr(lineFinal);
    }
    var warn = row.querySelector(".ql-warn");
    if (warn) {
      if (cap != null && discPct > cap) {
        over = true;
        warn.textContent = "Above the " + cap + "% cap";
      } else warn.textContent = "";
    }
  });
  var box = root.querySelector(".ql-totals");
  if (box) {
    box.innerHTML = "<dt>Subtotal</dt><dd>" + SC.inr(subtotal) + "</dd><dt>Discount</dt><dd>" + SC.inr(discountTotal) + "</dd><dt>GST / Tax</dt><dd>" + SC.inr(taxTotal) + "</dd><dt>Final amount</dt><dd><strong>" + SC.inr(subtotal - discountTotal + taxTotal) + "</strong></dd>";
  }
  var request = root.querySelector(".ql-request");
  if (request) request.style.display = over ? "" : "none";
};

SC.quoteEditorHtml = function (key, q) {
  var draft = SC.ensureQuoteDraft(key, q);
  var products = SC_DATA.products || [];
  var rows = (draft.lines || []).map(function (line, index) {
    var chosen = products.find(function (product) { return String(product.numeric_id || product.id) === String(line.product_id); });
    var book = chosen ? SC.quoteBookLine(chosen) : null;
    var cap = book ? String(book.max_discount_pct) : (line.cap || "");
    var options = '<option value="">Select product</option>' + products.map(function (product) {
      var pid = product.numeric_id || product.id;
      var selected = String(pid) === String(line.product_id) ? " selected" : "";
      return '<option value="' + SC.esc(String(pid)) + '"' + selected + ">" + SC.esc(product.name) + "</option>";
    }).join("");
    return '<tr data-quote-line="' + index + '">' +
      '<td><select class="select ql-pick" onchange="SC.quotePickProduct(this)">' + options + '</select><input type="hidden" class="ql-name" value="' + SC.esc(line.name || "") + '"></td>' +
      '<td><input class="input ql-qty" type="number" min="1" step="1" value="' + SC.esc(line.qty || "1") + '" oninput="SC.quoteRecalc(this)"></td>' +
      '<td><input class="input ql-rate" type="number" min="0" step="0.01" value="' + SC.esc(line.rate || "") + '" oninput="SC.quoteRecalc(this)"></td>' +
      '<td><input class="input ql-disc" type="number" min="0" step="0.01" data-cap="' + SC.esc(cap) + '" value="' + SC.esc(line.discount_pct || "0") + '" oninput="SC.quoteRecalc(this)"><div class="ql-cap">' + (book ? "Cap " + SC.esc(String(book.max_discount_pct)) + "%" : "No cap") + '</div><div class="ql-warn"></div></td>' +
      '<td><input class="input ql-gst" type="number" min="0" step="0.01" value="' + SC.esc(line.gst || "18") + '" oninput="SC.quoteRecalc(this)"></td>' +
      '<td class="ql-tax">—</td>' +
      '<td class="ql-line">—</td>' +
      '<td><input class="input ql-days" type="number" min="1" step="1" value="' + SC.esc(line.delivery_days || "") + '" placeholder="Days"></td>' +
      '<td><button type="button" class="btn btn-sm" data-action="quote-remove-line" data-key="' + SC.esc(key) + '" data-index="' + index + '">Remove</button></td></tr>';
  }).join("");
  return '<div class="quote-editor" data-quote-editor="' + SC.esc(key) + '">' +
    '<p class="page-sub">Choose a product on each row. Enter how many days delivery will take. That time is sent on the quotation. Tax and the final amount are calculated from the decided price, discount, and GST.</p>' +
    '<div class="table-wrap"><table class="data quote-lines"><thead><tr>' +
    "<th>Product</th><th>Qty</th><th>Decided price</th><th>Discount %</th><th>GST %</th><th>Tax</th><th>Amount</th><th>Delivery days</th><th></th>" +
    "</tr></thead><tbody>" + rows + "</tbody></table></div>" +
    '<button type="button" class="btn btn-sm" data-action="quote-add-line" data-key="' + SC.esc(key) + '" style="margin-top:8px">+ Add product</button>' +
    '<div class="ql-request" style="display:none;margin-top:12px"><p class="page-sub">This discount is above the price-book cap. Save the quotation, then send the request. It appears under Approvals for the sales manager or owner.</p>' +
    '<button type="button" class="btn btn-sm" data-action="quote-discount-request" data-key="' + SC.esc(key) + '"' + (q && q.id ? ' data-id="' + SC.esc(q.id) + '"' : "") + ">Request manager approval</button></div>" +
    '<div class="kv ql-totals" style="max-width:360px;margin-left:auto;margin-top:12px"></div>' +
    '<div class="field full" style="margin-top:12px"><label>Description / scope of work</label><textarea class="textarea" id="quote_description" rows="3" placeholder="Supply and implementation…">' + SC.esc((q && (q.document_description || q.description)) || "") + "</textarea></div>" +
    SC.docFieldForm((q && q.custom_fields) || []) +
    "</div>";
};

SC.pages.quoteNew = function () {
  if (!SC.state.docFieldNewQuote && SC.api && !SC.state.docFieldNewLoading) {
    SC.state.docFieldNewLoading = true;
    SC.api("document-fields/quote").then(function (data) {
      SC.state.docFieldNewQuote = (data && data.items) || [];
      SC.state.docFieldNewLoading = false;
      SC.route();
    }).catch(function () { SC.state.docFieldNewQuote = []; SC.state.docFieldNewLoading = false; });
  }
  var customers = SC_DATA.customers || [];
  var opps = SC_DATA.opportunities || [];
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var oppId = (h.q && h.q.opp) || "";
  SC.ensureQuoteDraft("new", null);
  return SC.crumbs([{ href: "#sales/quotations", label: "Quotations" }, { href: "#sales/quotations/new", label: "Create" }]) +
    SC.pageHead("Create quotation", "Add products, a discount, and the final price before this is sent to the customer.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    '<div class="field"><label>Find customer</label><input class="input" id="quoteCustomerQ" placeholder="Type a name such as smrishiva" oninput="SC.filterQuoteCustomers(this.value)"></div>' +
    '<div class="field"><label>Customer</label><select class="select" name="customer" id="quoteCustomer" style="width:100%">' +
    '<option value="">Select customer</option>' +
    customers.map(function (c) {
      return '<option value="' + SC.esc(c.id) + '" data-email="' + SC.esc(c.email || "") + '" data-name="' + SC.esc(c.name || "") + '">' + SC.esc(c.id + " · " + c.name) + "</option>";
    }).join("") + "</select><div class=\"page-sub\"><a href=\"#sales/customers/new\">Create customer</a> if the name is not in this list.</div></div>" +
    SC.field("Customer email", "email", "", true) +
    '<div class="field"><label>Opportunity</label><select class="select" name="opp" id="opp" style="width:100%">' +
    '<option value="">None</option>' +
    opps.map(function (o) { return '<option value="' + SC.esc(o.id) + '"' + (String(o.id) === String(oppId) ? " selected" : "") + ">" + SC.esc(o.id + " · " + (o.company || o.name || "")) + "</option>"; }).join("") +
    "</select></div>" +
    SC.field("Validity", "valid", "2026-10-15") +
    SC.selectF("Payment terms", "pay", SC_DATA.paymentTerms) +
    SC.selectF("Delivery terms", "del", SC_DATA.deliveryTerms) +
    "</div>" +
    "<h3 style=\"margin-top:16px\">Products, discount, and final price</h3>" +
    SC.quoteEditorHtml("new", { custom_fields: (SC.state.docFieldNewQuote || []) }) +
    '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:12px">' +
    '<button class="btn" data-action="save-draft">Save Draft</button>' +
    '<button class="btn btn-primary" data-action="send-quote">Save and email</button></div></div></div>';
};

SC.filterQuoteCustomers = function (q) {
  var sel = document.getElementById("quoteCustomer");
  if (!sel) return;
  var query = String(q || "").toLowerCase();
  var current = sel.value;
  var matches = (SC_DATA.customers || []).filter(function (c) {
    if (!query) return true;
    return (String(c.name || "") + " " + String(c.id || "") + " " + String(c.email || "")).toLowerCase().indexOf(query) >= 0;
  });
  sel.innerHTML = '<option value="">Select customer</option>' + matches.map(function (c) {
    return '<option value="' + SC.esc(c.id) + '" data-email="' + SC.esc(c.email || "") + '" data-name="' + SC.esc(c.name || "") + '"' + (String(c.id) === String(current) ? " selected" : "") + ">" + SC.esc(c.id + " · " + c.name) + "</option>";
  }).join("");
  if (!matches.length) sel.innerHTML = '<option value="">No customer matches this name</option>';
};

SC.quotesForOpp = function (o) {
  if (!o) return [];
  return (window.SC_DATA && SC_DATA.quotes || []).filter(function (q) {
    return String(q.oppId) === String(o.id) || String(q.oppId) === String(o.numeric_id);
  });
};

SC.emailGroupDefs = function (ctx) {
  if (typeof ctx === "string") ctx = { module: ctx };
  ctx = ctx || {};
  var module = ctx.module || "quotation";
  if (module === "inquiry") {
    return [["Inquiry", ["inquiry_ack", "inquiry_followup", "inquiry_clarify", "inquiry_info", "inquiry_status", "inquiry_close", "inquiry_greeting", "inquiry_availability"]]];
  }
  if (module === "crmlead") {
    return [["CRM lead", ["crm_lead_ack", "crm_lead_intro", "crm_lead_followup", "crm_lead_interest", "crm_lead_noresponse"]]];
  }
  if (module === "crmopp") {
    return [["CRM opportunity", ["crm_opp_followup", "crm_opp_meeting", "crm_opp_demo", "crm_opp_proposal", "crm_opp_negotiation", "crm_opp_reengage"]]];
  }
  if (module === "opportunity") {
    return [["Deal", ["lead_intro", "lead_followup", "lead_meeting", "lead_product", "lead_negotiation", "lead_awaiting", "lead_close"]]];
  }
  if (module === "customer") {
    return [["General communication", ["general_followup", "inquiry_greeting", "cust_meeting", "cust_meeting_followup", "cust_checkin", "cust_requirement", "cust_document", "cust_product", "cust_relationship", "cust_custom", "general_thankyou"]]];
  }
  if (module === "campaign") {
    return [["Promotional — consent required", ["camp_festival", "camp_announce", "camp_promo", "camp_newsletter", "camp_launch"]]];
  }
  if (module === "order") {
    var orderGroups = [["Order", ["order_confirm", "order_ack", "order_status", "order_modify", "order_cancel"]]];
    if (ctx.paid <= 0 && ctx.value > 0) orderGroups.push(["Advance on this order", ["pay_advance", "pay_advance_followup"]]);
    orderGroups.push(["Delivery coordination", ctx.delivered ? ["order_delivery", "order_delivered"] : ["order_delivery"]]);
    return orderGroups;
  }
  if (module === "shipment") {
    var ship = [["Shipment", ["ship_status"]]];
    if (ctx.dispatched) ship[0][1].push("ship_dispatch", "ship_delay");
    if (ctx.delivered && !ctx.pod) ship.push(["Proof of delivery", ["pod_request", "pod_followup", "pod_second"]]);
    else if (ctx.delivered && ctx.pod) ship.push(["Proof of delivery", ["pod_received"]]);
    return ship;
  }
  if (module === "proforma") {
    return [["Proforma invoice", ["pi_send", "pi_revised", "pi_confirm", "pi_followup", "pi_pending", "pi_advance", "pi_payment_reminder", "pi_thankyou"]]];
  }
  if (module === "invoice") {
    return [["Invoice", ["invoice_document", "invoice_corrected", "invoice_followup", "invoice_clarify", "invoice_due"]]];
  }
  if (module === "collection") {
    if (ctx.band === "paid") {
      var paidGroups = [["Paid", ["pay_received", "pay_thanks"]]];
      if (ctx.receipt) paidGroups.push(["Receipt", ["pay_receipt"]]);
      return paidGroups;
    }
    if (ctx.band === "partial") return [["Partially paid", ["pay_partial_ack", "pay_balance", "pay_partial", "pay_discrepancy"]]];
    if (ctx.band === "overdue") return [["Overdue", ["pay_overdue", "pay_overdue_second", "pay_commitment", "pay_escalate"]]];
    return [["Outstanding", ["pay_request", "pay_due", "pay_due_today", "pay_outstanding", "pay_status"]]];
  }
  if (module === "po") return [["Customer PO", ["po_ack", "po_clarify", "po_missing", "po_amend", "po_accept"]]];
  if (module === "contract") return [["Contract", ["contract_send", "contract_sign", "contract_followup", "contract_amend", "contract_renew", "contract_expiry"]]];
  if (module === "return") return [["Return", ["ret_ack", "ret_instructions", "ret_approve", "ret_reject", "ret_pickup", "ret_status", "ret_refund"]]];
  if (module === "support") return [["After-sales", ["support_thanks", "support_checkin", "support_ack", "support_status", "support_resolve", "support_feedback"]]];
  if (module === "accepted") {
    return [["Accepted quotation", ["invoice_send", "invoice_reminder", "quote_followup", "quote_thankyou"]]];
  }
  return [["Quotation", ["quote_send", "quote_followup", "quote_revised", "quote_expiry", "quote_accept", "quote_negotiation", "quote_thankyou"]]];
};
SC.emailEventsFor = function (module) {
  var flat = [];
  SC.emailGroupDefs(module).forEach(function (group) {
    group[1].forEach(function (event) { if (flat.indexOf(event) < 0) flat.push(event); });
  });
  return flat;
};
SC.emailKindForEvent = function (event) {
  var map = {
    general_followup: "general",
    general_thankyou: "thankyou",
    inquiry_greeting: "greeting",
    inquiry_availability: "availability",
    quote_send: "quotation",
    quote_followup: "follow_up",
    quote_thankyou: "follow_up",
    invoice_send: "invoice",
    invoice_reminder: "invoice",
    pi_send: "proforma",
    pi_revised: "proforma",
    pi_followup: "proforma",
    pi_confirm: "proforma",
    pi_advance: "proforma",
    pi_payment_reminder: "proforma",
    pi_pending: "proforma",
    pi_thankyou: "proforma"
  };
  return map[event] || event;
};
SC.emailEventForKind = function (module, kind, ctx) {
  if (module === "inquiry") {
    if (kind === "greeting") return "inquiry_greeting";
    if (kind === "availability") return "inquiry_availability";
    if (kind === "thankyou") return "general_thankyou";
    return "inquiry_ack";
  }
  if (module === "crmlead") return "crm_lead_ack";
  if (module === "crmopp") return "crm_opp_followup";
  if (module === "opportunity") return "lead_intro";
  if (module === "customer") return "general_followup";
  if (module === "campaign") return "camp_festival";
  if (module === "order") return "order_confirm";
  if (module === "shipment") return ctx && ctx.delivered && !ctx.pod ? "pod_request" : "ship_status";
  if (module === "invoice") return "invoice_document";
  if (module === "collection") {
    if (ctx && ctx.band === "paid") return "pay_received";
    if (ctx && ctx.band === "partial") return "pay_balance";
    if (ctx && ctx.band === "overdue") return "pay_overdue";
    return "pay_due";
  }
  if (module === "po") return "po_ack";
  if (module === "contract") return "contract_send";
  if (module === "return") return "ret_ack";
  if (module === "support") return "support_ack";
  if (module === "accepted") return kind === "follow_up" ? "quote_followup" : "invoice_send";
  if (module === "proforma") return "pi_send";
  return kind === "follow_up" ? "quote_followup" : "quote_send";
};
SC.emailTemplatesFor = function (ctx) {
  var events = [];
  SC.emailGroupDefs(ctx).forEach(function (group) {
    group[1].forEach(function (event) { if (events.indexOf(event) < 0) events.push(event); });
  });
  return ((SC.state.emailTemplates && SC.state.emailTemplates.items) || []).filter(function (t) {
    return t && events.indexOf(t.event_key) >= 0 && t.is_active !== false;
  });
};
SC.emailTemplatesGrouped = function (ctx) {
  var items = (SC.state.emailTemplates && SC.state.emailTemplates.items) || [];
  return SC.emailGroupDefs(ctx).map(function (group) {
    return {
      label: group[0],
      items: items.filter(function (t) { return t && group[1].indexOf(t.event_key) >= 0 && t.is_active !== false; })
    };
  }).filter(function (group) { return group.items.length; });
};
SC.pickEmailTemplate = function (module, kind, templateId, ctx) {
  var items = SC.emailTemplatesFor(ctx || module);
  var chosen = null;
  if (templateId) chosen = items.filter(function (t) { return String(t.id) === String(templateId); })[0] || null;
  if (!chosen) {
    var event = SC.emailEventForKind(module, kind, ctx);
    var group = items.filter(function (t) { return t.event_key === event; });
    chosen = group.filter(function (t) { return t.is_default; })[0] || group[0] || items[0] || null;
  }
  return chosen;
};
SC.fillEmailTemplate = function (text, ctx) {
  ctx = ctx || {};
  var user = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user) || {};
  var map = {
    customer_name: ctx.customer || "there",
    company_name: ctx.customer || "",
    quotation_number: ctx.quote || "",
    quotation_amount: ctx.amount || "",
    quotation_link: "",
    proforma_number: ctx.proforma || "",
    pi_number: ctx.proforma || "",
    proforma_amount: ctx.amount || "",
    sales_order_number: ctx.order || "",
    delivery_reference: ctx.delivery || ctx.order || "",
    outstanding_amount: ctx.outstanding || "",
    paid_amount: ctx.paid || "",
    recipient_name: ctx.customer || "there",
    company_name: ctx.customer || "",
    invoice_number: ctx.invoice || "",
    invoice_amount: ctx.amount || "",
    inquiry_number: ctx.inquiry || "",
    po_number: ctx.po || "",
    contract_number: ctx.contract || "",
    contact_name: ctx.contact || ctx.customer || "there",
    payment_due_date: ctx.due || "",
    shipment_reference: ctx.delivery || "",
    delivery_date: ctx.deliveredOn || "",
    salesperson_name: user.display_name || user.name || user.full_name || "Sales",
    salesperson_email: user.email || ""
  };
  return String(text || "").replace(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi, function (_, key) {
    return Object.prototype.hasOwnProperty.call(map, key) ? String(map[key]) : "";
  });
};
SC.emailKindChanged = function (sel) {
  var opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var q = Object.assign({}, h.q || {});
  var templateId = opt ? (opt.getAttribute("data-template") || "") : "";
  var kind = opt ? (opt.getAttribute("data-kind") || "") : "";
  if (templateId) q.template_id = templateId;
  else delete q.template_id;
  if (kind) q.kind = kind;
  if (SC.state) {
    SC.state.emailCompose = null;
    SC.state.emailComposeKey = "";
  }
  var parts = [];
  ["opp", "inquiry", "quote", "proforma", "order", "customer", "delivery", "invoice", "collection", "po", "contract", "return", "ticket", "lead", "contact", "account", "context", "kind", "to", "template_id"].forEach(function (key) {
    if (q[key]) parts.push(key + "=" + encodeURIComponent(q[key]));
  });
  location.hash = "#sales/email" + (parts.length ? "?" + parts.join("&") : "");
};
SC.emailRecordChanged = function (sel) {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var q = Object.assign({}, h.q || {});
  var key = sel ? (sel.getAttribute("data-param") || "") : "";
  if (key) {
    if (sel.value) q[key] = sel.value;
    else delete q[key];
  }
  if (SC.state) {
    SC.state.emailCompose = null;
    SC.state.emailComposeKey = "";
  }
  var parts = [];
  ["opp", "inquiry", "quote", "proforma", "order", "customer", "delivery", "invoice", "collection", "po", "contract", "return", "ticket", "lead", "contact", "account", "context", "kind", "to", "template_id"].forEach(function (keyName) {
    if (q[keyName]) parts.push(keyName + "=" + encodeURIComponent(q[keyName]));
  });
  location.hash = "#sales/email" + (parts.length ? "?" + parts.join("&") : "");
};

SC.quoteIsAccepted = function (q) {
  if (!q) return false;
  var st = String(q.status || "");
  return st === "Accepted" || st === "Converted to Order" || q.customer_response === "Lead accepted";
};

SC.emailHref = function (opts) {
  opts = opts || {};
  var parts = [];
  if (opts.opp) parts.push("opp=" + encodeURIComponent(opts.opp));
  if (opts.inquiry) parts.push("inquiry=" + encodeURIComponent(opts.inquiry));
  if (opts.quote) parts.push("quote=" + encodeURIComponent(opts.quote));
  if (opts.proforma) parts.push("proforma=" + encodeURIComponent(opts.proforma));
  if (opts.order) parts.push("order=" + encodeURIComponent(opts.order));
  if (opts.customer) parts.push("customer=" + encodeURIComponent(opts.customer));
  if (opts.delivery) parts.push("delivery=" + encodeURIComponent(opts.delivery));
  if (opts.invoice) parts.push("invoice=" + encodeURIComponent(opts.invoice));
  if (opts.collection) parts.push("collection=" + encodeURIComponent(opts.collection));
  if (opts.po) parts.push("po=" + encodeURIComponent(opts.po));
  if (opts.contract) parts.push("contract=" + encodeURIComponent(opts.contract));
  if (opts.return) parts.push("return=" + encodeURIComponent(opts.return));
  if (opts.ticket) parts.push("ticket=" + encodeURIComponent(opts.ticket));
  if (opts.lead) parts.push("lead=" + encodeURIComponent(opts.lead));
  if (opts.contact) parts.push("contact=" + encodeURIComponent(opts.contact));
  if (opts.account) parts.push("account=" + encodeURIComponent(opts.account));
  if (opts.context) parts.push("context=" + encodeURIComponent(opts.context));
  if (opts.to) parts.push("to=" + encodeURIComponent(opts.to));
  if (opts.kind) parts.push("kind=" + encodeURIComponent(opts.kind));
  return "#sales/email" + (parts.length ? "?" + parts.join("&") : "");
};

SC.pages.salesEmail = function (params) {
  params = params || {};
  if (!SC.state.emailTemplates && SC.api && !SC.state.emailTemplatesLoading) {
    SC.state.emailTemplatesLoading = true;
    SC.api("email-templates").then(function (data) {
      SC.state.emailTemplates = data || { items: [], events: {} };
      SC.state.emailTemplatesLoading = false;
      SC.route();
    }).catch(function () { SC.state.emailTemplates = { items: [] }; SC.state.emailTemplatesLoading = false; });
  }
  if ((params.proforma || params.kind === "proforma") && !params.order && !params.customer) return SC.pages.proformaEmail(params);
  var oppId = params.opp || "";
  var inquiryId = params.inquiry || "";
  var quoteId = params.quote || "";
  var fromInquiry = !!(inquiryId && !params.quote && !params.opp && !params.proforma);
  var kind = params.kind || (fromInquiry ? "general" : "quotation");
  var o = oppId && typeof SC.oppById === "function" ? SC.oppById(oppId) : null;
  var inq = inquiryId && typeof SC.inqById === "function" ? SC.inqById(inquiryId) : null;
  var quotes = o && typeof SC.quotesForOpp === "function" ? SC.quotesForOpp(o) : (window.SC_DATA && SC_DATA.quotes || []);
  var q = quoteId && typeof SC.quoteById === "function" ? SC.quoteById(quoteId) : (quotes[0] || null);
  if (!quoteId && q) quoteId = q.id;
  var to = (q && q.email) || (o && o.email) || (inq && inq.email) || "";
  if (!to && o && o.customerId && typeof SC.custById === "function") {
    var cust = SC.custById(o.customerId);
    if (cust && cust.email) to = cust.email;
  }
  if (!to && q && q.customerId && typeof SC.custById === "function") {
    var qCust = SC.custById(q.customerId);
    if (qCust && qCust.email) to = qCust.email;
  }
  var customer = (q && q.customer) || (o && (o.company || o.name)) || (inq && inq.company) || "";
  if (!to && customer && window.SC_DATA && SC_DATA.customers) {
    var named = SC_DATA.customers.find(function (c) { return c.name === customer || c.id === customer; });
    if (named && named.email) to = named.email;
  }
  var amount = (q && q.total) || (o && (o.offer || o.amount)) || (inq && inq.budget) || 0;
  var acceptedOnLead = !fromInquiry && ((q && SC.quoteIsAccepted(q)) || quotes.some(function (item) { return SC.quoteIsAccepted(item); }));
  var orderId = params.order || "";
  var customerOnly = params.customer || "";
  var salesOrder = orderId && typeof SC.orderById === "function" ? SC.orderById(orderId) : null;
  var fromOrder = !!orderId;
  var fromCustomer = !!(customerOnly && !fromOrder && !params.quote && !params.opp && !inquiryId);
  var fromOpp = !!(oppId && !params.quote && !fromOrder && !fromInquiry && !fromCustomer);
  if (fromOpp || fromOrder || fromCustomer) {
    q = null;
    quoteId = "";
    quotes = [];
    acceptedOnLead = false;
  }
  if (fromOrder && salesOrder) {
    customer = salesOrder.customer || customer;
    to = to || "";
    if (salesOrder.customerId && typeof SC.custById === "function") {
      var orderCust = SC.custById(salesOrder.customerId);
      if (orderCust && orderCust.email) to = orderCust.email;
    }
    amount = salesOrder.value || amount;
  }
  if (fromCustomer && typeof SC.custById === "function") {
    var onlyCust = SC.custById(customerOnly);
    if (onlyCust) {
      customer = onlyCust.name || customer;
      if (onlyCust.email) to = onlyCust.email;
    }
  }
  var linkedPis = (window.SC_DATA && SC_DATA.proformas || []).filter(function (p) {
    if (fromOrder && salesOrder) return String(p.quote || "") === String(salesOrder.quote || "");
    return false;
  });
  var selectedPi = params.proforma || (linkedPis[0] && linkedPis[0].id) || "";
  var delivered = !!(salesOrder && (salesOrder.status === "Delivered" || salesOrder.fulfilment === "Complete"));
  var podStored = function (d) {
    var pod = String((d && d.pod) || "");
    return pod.indexOf("uploads/sales/pod/") === 0 || pod === "Attached";
  };
  var orderDeliveries = (window.SC_DATA && SC_DATA.deliveries || []).filter(function (d) {
    return orderId && String(d.order || "") === String(orderId);
  });
  var podOnFile = orderDeliveries.some(podStored);
  var customerOrders = (!orderId && customerOnly) ? ((window.SC_DATA && SC_DATA.orders) || []).filter(function (row) {
    return String(row.customerId || "") === String(customerOnly);
  }) : [];
  var contextName = params.context || "";
  var invoiceId = params.invoice || "";
  var invoiceRow = invoiceId && typeof SC.invById === "function" ? SC.invById(invoiceId) : null;
  function collectionBand(row) {
    if (!row) return params.collection || "outstanding";
    var out = Number(row.outstanding || 0);
    var st = String(row.status || "").toLowerCase();
    if (out <= 0 || st === "paid") return "paid";
    if (st.indexOf("partial") >= 0 || Number(row.paid || 0) > 0) return "partial";
    if (Number(row.days_overdue || 0) > 0 || st === "overdue") return "overdue";
    return "outstanding";
  }
  var band = collectionBand(invoiceRow);
  if (invoiceRow) {
    customer = invoiceRow.customer || customer;
    amount = invoiceRow.amount || amount;
    if (!to && invoiceRow.email) to = invoiceRow.email;
  }
  var emailModuleName = acceptedOnLead ? "accepted" : "quotation";
  if (contextName === "shipment") emailModuleName = "shipment";
  else if (contextName === "campaign") emailModuleName = "campaign";
  else if (contextName === "general") emailModuleName = "customer";
  else if (params.po) emailModuleName = "po";
  else if (params.contract) emailModuleName = "contract";
  else if (params.return) emailModuleName = "return";
  else if (params.ticket) emailModuleName = "support";
  else if (params.lead) emailModuleName = "crmlead";
  else if (params.contact || params.account) emailModuleName = "customer";
  else if (invoiceId && params.collection) emailModuleName = "collection";
  else if (invoiceId && fromCustomer) emailModuleName = "collection";
  else if (invoiceId) emailModuleName = "invoice";
  else if (fromInquiry) emailModuleName = "inquiry";
  else if (fromOpp) emailModuleName = "opportunity";
  else if (fromCustomer) emailModuleName = "customer";
  else if (fromOrder) emailModuleName = "order";
  if (params.contact && window.SC_DATA && SC_DATA.crmContacts) {
    var crmContact = SC_DATA.crmContacts.filter(function (c) { return String(c.id) === String(params.contact); })[0];
    if (crmContact) {
      customer = crmContact.account || crmContact.name || customer;
      if (crmContact.email) to = crmContact.email;
    }
  }
  if (params.account && window.SC_DATA && SC_DATA.crmAccounts) {
    var crmAccount = SC_DATA.crmAccounts.filter(function (a) { return String(a.id) === String(params.account); })[0];
    if (crmAccount) {
      customer = crmAccount.name || customer;
      if (crmAccount.email) to = crmAccount.email;
    }
  }
  var emailCtx = {
    module: emailModuleName,
    proforma: !!selectedPi,
    balance: invoiceRow ? Number(invoiceRow.outstanding || 0) : (salesOrder ? Number(salesOrder.outstanding || 0) : 0),
    paid: invoiceRow ? Number(invoiceRow.paid || 0) : (salesOrder ? Number(salesOrder.paid || 0) : 0),
    value: salesOrder ? Number(salesOrder.value || 0) : 0,
    delivered: delivered || (contextName === "shipment" && params.delivered === "1"),
    dispatched: !!(salesOrder && ["Dispatched", "In Transit", "Delivered"].indexOf(salesOrder.status) >= 0) || orderDeliveries.some(function (d) { return ["Dispatched", "In Transit", "Delivered"].indexOf(d.status) >= 0; }),
    pod: podOnFile,
    band: band,
    receipt: !!(invoiceRow && (invoiceRow.payment_no || invoiceRow.payment_ref))
  };
  if (["crmlead", "crmopp", "campaign", "shipment", "invoice", "collection", "po", "contract", "return", "support", "customer"].indexOf(emailModuleName) >= 0) {
    q = null;
    quoteId = "";
    quotes = [];
    acceptedOnLead = false;
  }
  if (fromInquiry) {
    var inquiryKinds = { general: 1, greeting: 1, availability: 1, thankyou: 1 };
    var inquiryEvent = String(kind).indexOf("inquiry_") === 0;
    if (!inquiryKinds[kind] && !inquiryEvent) kind = "inquiry_ack";
    q = null;
    quoteId = "";
    quotes = [];
    acceptedOnLead = false;
    if (inq && inq.email) to = inq.email;
    if (inq) customer = inq.company || inq.contact || customer;
  } else if (acceptedOnLead && kind !== "follow_up" && kind !== "invoice") {
    kind = "invoice";
  }
  var emailModule = emailCtx.module;
  var chosen = typeof SC.pickEmailTemplate === "function" ? SC.pickEmailTemplate(emailModule, kind, params.template_id, emailCtx) : null;
  if (chosen && typeof SC.emailKindForEvent === "function") {
    kind = SC.emailKindForEvent(chosen.event_key);
  }
  if (fromInquiry) {
    var inquiryOk = kind === "general" || kind === "greeting" || kind === "availability" || kind === "thankyou" || String(kind).indexOf("inquiry_") === 0;
    if (!inquiryOk) kind = "inquiry_ack";
  }
  var back = fromOrder
    ? { href: "#sales/orders/" + orderId, label: orderId }
    : (fromCustomer
      ? { href: "#sales/customers/" + customerOnly, label: customer || customerOnly }
      : (o
    ? { href: "#sales/opportunities/" + o.id, label: o.name || o.id }
    : (inq ? { href: "#sales/inquiries/" + inq.id, label: inq.id } : (q ? { href: "#sales/quotations/" + q.id, label: q.id } : { href: "#sales/quotations", label: "Quotations" }))));
  var fillCtx = {
    customer: customer,
    quote: (q && q.id) || (salesOrder && salesOrder.quote) || "",
    amount: typeof SC.inr === "function" ? SC.inr(amount) : String(amount || ""),
    proforma: selectedPi,
    order: orderId,
    outstanding: salesOrder ? (typeof SC.inr === "function" ? SC.inr(salesOrder.outstanding || 0) : String(salesOrder.outstanding || 0)) : "",
    paid: salesOrder ? (typeof SC.inr === "function" ? SC.inr(salesOrder.paid || 0) : String(salesOrder.paid || 0)) : "",
    delivery: params.delivery || (orderDeliveries[0] && orderDeliveries[0].id) || orderId,
    invoice: invoiceId,
    po: params.po || "",
    contract: params.contract || "",
    inquiry: inquiryId,
    due: invoiceRow ? (invoiceRow.due || "") : "",
    contact: customer
  };
  var subject = chosen && typeof SC.fillEmailTemplate === "function"
    ? SC.fillEmailTemplate(chosen.subject, fillCtx)
    : (fromInquiry
    ? (kind === "greeting" ? ("Welcome, " + (customer || "")) : (kind === "availability" ? "When are you free to talk?" : (kind === "thankyou" ? "Thank you" : ("Hello from our team" + (customer ? " — " + customer : "")))))
    : (acceptedOnLead
    ? (kind === "follow_up" ? ("Follow-up: " + ((q && q.id) || "")) : ("Invoice for " + ((q && q.id) || "accepted quotation")))
    : (kind === "follow_up"
      ? ("Follow-up: Quotation " + (q && q.id ? q.id : "new"))
      : ("Quotation " + (q && q.id ? q.id : "new") + " — please review"))));
  var inquiryLetter = kind === "greeting"
    ? "Welcome, and thank you for getting in touch. We are glad to hear from you."
    : (kind === "availability"
      ? "I am following up on your inquiry. When are you free for a short call? Reply with a day and time that suits you."
      : (kind === "thankyou"
        ? "Thank you. We look forward to working with you."
        : "This is a general note about your inquiry. Reply to this email if you would like to continue the conversation."));
  var preview = chosen && typeof SC.fillEmailTemplate === "function"
    ? '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:#0f172a;padding:18px">' + SC.fillEmailTemplate(chosen.body_html, fillCtx) + "</div>"
    : (fromInquiry
    ? '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:#0f172a"><div style="background:#1f2a44;color:#fff;padding:16px 18px"><strong>' + SC.esc(kind === "greeting" ? "Greeting" : (kind === "availability" ? "Free time" : (kind === "thankyou" ? "Thank you" : "General"))) + "</strong></div><div style=\"padding:18px\"><p>Dear <strong>" + SC.esc(customer || "there") + "</strong>,</p><p>" + SC.esc(inquiryLetter) + "</p></div></div>"
    : (acceptedOnLead
    ? '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:#0f172a"><div style="background:#1f2a44;color:#fff;padding:16px 18px"><strong>' + SC.esc(kind === "follow_up" ? "Follow-up" : "Invoice") + "</strong></div><div style=\"padding:18px\"><p>Dear <strong>" + SC.esc(customer || "Customer") + "</strong>,</p><p>" + (kind === "follow_up" ? "Follow-up on the accepted quotation. Another quotation is not included." : "Invoice for the quotation this lead accepted.") + "</p></div></div>"
    : (kind === "follow_up"
      ? '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:#0f172a"><div style="background:#1f2a44;color:#fff;padding:16px 18px"><div class="page-sub" style="color:#dbeafe">Follow-up</div><strong>' + SC.esc((q && q.id) || "Quotation") + "</strong></div><div style=\"padding:18px\"><p>Dear <strong>" + SC.esc(customer || "Customer") + "</strong>,</p><p>This is a follow-up on quotation " + SC.esc((q && q.id) || "") + ". The quotation has not been replaced.</p><p>Final amount " + SC.inr(amount) + ".</p></div></div>"
      : '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff;color:#0f172a">' +
      '<div style="background:#1f2a44;color:#fff;padding:16px 18px"><div class="page-sub" style="color:#dbeafe">Sales quotation</div><strong>' + SC.esc((q && q.id) || "Quotation") + "</strong></div>" +
      '<div style="padding:18px"><p>Dear <strong>' + SC.esc(customer || "Customer") + "</strong>,</p>" +
      "<p>Please review this quotation. The final amount includes the decided price, discount, and GST.</p>" +
      '<div class="kv"><dt>Quotation</dt><dd>' + SC.esc((q && q.id) || "Will be created on send") + "</dd>" +
      "<dt>Final amount</dt><dd>" + SC.inr(amount) + "</dd>" +
      "<dt>Valid until</dt><dd>" + SC.esc((q && q.valid) || "—") + "</dd></div></div></div>")));
  var templateForCompose = chosen ? String(chosen.id) : (params.template_id || "");
  var contextMail = fromOrder || fromCustomer || fromOpp;

  if (window.SC.api) {
    var composeKey = [oppId, inquiryId, quoteId, orderId, customerOnly, selectedPi, kind, templateForCompose].join("|");
    if (SC.state.emailComposeKey !== composeKey) {
      SC.state.emailCompose = null;
      SC.state.emailComposeKey = composeKey;
      var qs = [];
      if (oppId) qs.push("opp=" + encodeURIComponent(oppId));
      if (inquiryId) qs.push("inquiry=" + encodeURIComponent(inquiryId));
      if (quoteId) qs.push("quote=" + encodeURIComponent(quoteId));
      if (orderId) qs.push("order=" + encodeURIComponent(orderId));
      if (customerOnly) qs.push("customer=" + encodeURIComponent(customerOnly));
      if (selectedPi && kind === "proforma") qs.push("proforma=" + encodeURIComponent(selectedPi));
      if (params.delivery) qs.push("delivery=" + encodeURIComponent(params.delivery));
      if (invoiceId) qs.push("invoice=" + encodeURIComponent(invoiceId));
      if (params.po) qs.push("po=" + encodeURIComponent(params.po));
      if (params.contract) qs.push("contract=" + encodeURIComponent(params.contract));
      if (params.return) qs.push("return=" + encodeURIComponent(params.return));
      if (kind) qs.push("kind=" + encodeURIComponent(kind));
      if (to) qs.push("to=" + encodeURIComponent(to));
      if (templateForCompose) qs.push("template_id=" + encodeURIComponent(templateForCompose));
      SC.api("email/compose?" + qs.join("&")).then(function (data) {
        if (SC.state.emailComposeKey !== composeKey) return;
        SC.state.emailCompose = data;
        if (typeof SC.route === "function") SC.route();
      }).catch(function () { SC.state.emailCompose = null; });
    }
  }
  var composed = SC.state.emailCompose;
  var composeMatches = composed && composed.html && (!chosen || String(composed.template_id || "") === String(chosen.id));
  if (composed && composeMatches) {
    if (composed.to) to = composed.to;
    if (composed.subject) subject = composed.subject;
    if (composed.quote && composed.quote.id && !fromInquiry) {
      quoteId = composed.quote.id;
      q = composed.quote;
    }
    preview = '<div style="border:1px solid var(--line);border-radius:12px;overflow:hidden">' + composed.html + "</div>";
  }

  return SC.crumbs([
    { href: "#sales/dashboard", label: "Sales" },
    back,
    { href: "#sales/email", label: "Email" }
  ]) +
    SC.pageHead(
      ({ inquiry: "Email this inquiry", order: "Email this sales order", customer: "Email this customer", opportunity: "Email this deal", crmlead: "Email this lead", shipment: "Email this shipment", invoice: "Email this invoice", collection: "Email about this collection", po: "Email about this purchase order", contract: "Email about this contract", return: "Email about this return", support: "Email about this case", campaign: "Promotional email", proforma: "Email this proforma" })[emailModuleName] || (acceptedOnLead ? "Email this lead" : (kind === "follow_up" ? "Send follow-up" : "Send email")),
      emailModuleName === "campaign" ? "Promotional letters go to one recipient and only after you confirm they agreed to receive them. This does not start a campaign blast." : (emailModuleName === "quotation" ? "Choose the letter from Email settings. Set products, discount, and the final price first." : "This list is only the letters for this record. A quotation is not created.")
    ) +
    '<div class="card"' + (acceptedOnLead ? ' data-quotation-locked="1"' : "") + '><div class="card-b"><div class="form-grid">' +
    '<input type="hidden" name="emailOpp" value="' + SC.esc(oppId) + '">' +
    '<input type="hidden" name="emailInquiry" value="' + SC.esc(inquiryId) + '">' +
    '<input type="hidden" name="emailOrder" id="emailOrder" value="' + SC.esc(orderId) + '">' +
    '<input type="hidden" name="emailCustomer" value="' + SC.esc(customer) + '">' +
    '<input type="hidden" name="emailCustomerId" id="emailCustomerId" value="' + SC.esc(customerOnly || (salesOrder && salesOrder.customerId) || "") + '">' +
    '<input type="hidden" name="emailProforma" id="emailProforma" value="' + SC.esc(kind === "proforma" ? selectedPi : "") + '">' +
    '<input type="hidden" name="emailInvoice" id="emailInvoice" value="' + SC.esc(invoiceId) + '">' +
    '<input type="hidden" name="emailPo" id="emailPo" value="' + SC.esc(params.po || "") + '">' +
    '<input type="hidden" name="emailContract" id="emailContract" value="' + SC.esc(params.contract || "") + '">' +
    '<input type="hidden" name="emailReturn" id="emailReturn" value="' + SC.esc(params.return || "") + '">' +
    '<input type="hidden" name="emailContext" id="emailContext" value="' + SC.esc(contextName) + '">' +
    '<input type="hidden" name="emailAmount" value="' + SC.esc(String(amount)) + '">' +
    '<input type="hidden" id="emailTemplateId" name="emailTemplateId" value="' + SC.esc(chosen ? chosen.id : "") + '">' +
    SC.field("To", "emailTo", to, true) +
    (function () {
      var groups = typeof SC.emailTemplatesGrouped === "function" ? SC.emailTemplatesGrouped(emailCtx) : [];
      var editEvent = chosen ? chosen.event_key : (fromInquiry ? "inquiry_ack" : (fromOrder ? "order_confirm" : (fromCustomer ? "general_followup" : (fromOpp ? "lead_intro" : (acceptedOnLead ? "invoice_send" : "quote_send")))));
      if (!groups.length) {
        return '<div class="field"><label>Email type</label><p class="page-sub" style="margin:0">Loading the letters from Email settings… <a href="#sales/settings?tab=emails&panel=compose&event=' + SC.esc(editEvent) + '">Open Email settings</a></p></div>';
      }
      return '<div class="field"><label>Email type</label><select class="select" id="emailKind" name="emailKind" style="width:100%" onchange="SC.emailKindChanged(this)">' +
        groups.map(function (group) {
          return '<optgroup label="' + SC.esc(group.label) + '">' + group.items.map(function (t) {
            var k = SC.emailKindForEvent(t.event_key);
            return '<option value="' + t.id + '" data-template="' + t.id + '" data-kind="' + SC.esc(k) + '"' + (chosen && String(chosen.id) === String(t.id) ? " selected" : "") + ">" + SC.esc(t.name) + "</option>";
          }).join("") + "</optgroup>";
        }).join("") +
        '</select><p class="page-sub" style="margin:6px 0 0"><a href="#sales/settings?tab=emails&panel=compose&event=' + SC.esc(editEvent) + (chosen ? "&id=" + chosen.id : "") + '">Edit this letter in Email settings</a></p></div>';
    })() +
    (customerOrders.length ? ('<div class="field"><label>Related sales order</label><select class="select" style="width:100%" onchange="SC.emailRecordChanged(this)" data-param="order"><option value="">General email — no order</option>' +
      customerOrders.map(function (row) {
        return '<option value="' + SC.esc(row.id) + '">' + SC.esc(row.id + " · " + (row.status || "")) + "</option>";
      }).join("") + "</select><p class=\"page-sub\" style=\"margin:6px 0 0\">PI, payment, and POD letters appear after you choose an order.</p></div>") : "") +
    (orderDeliveries.length > 1 && String(kind).indexOf("pod_") === 0 ? ('<div class="field"><label>Delivery</label><select class="select" style="width:100%" onchange="SC.emailRecordChanged(this)" data-param="delivery">' +
      orderDeliveries.map(function (d) {
        return '<option value="' + SC.esc(d.id) + '"' + (String(params.delivery || "") === String(d.id) ? " selected" : "") + ">" + SC.esc((d.id || "Delivery") + " · " + (d.status || "")) + "</option>";
      }).join("") + "</select></div>") : "") +
    (linkedPis.length > 1 && kind === "proforma" ? ('<div class="field"><label>Proforma invoice</label><select class="select" style="width:100%" onchange="SC.emailRecordChanged(this)" data-param="proforma">' +
      linkedPis.map(function (p) {
        return '<option value="' + SC.esc(p.id) + '"' + (String(p.id) === String(selectedPi) ? " selected" : "") + ">" + SC.esc(p.id) + "</option>";
      }).join("") + "</select></div>") : "") +
    (fromInquiry || contextMail ? "" : ('<div class="field"><label>Quotation</label><select class="select" name="emailQuote" style="width:100%">' +
    '<option value="' + SC.esc(q ? q.id : "") + '">' + (q ? SC.esc(q.id) + " · selected" : "Create from this record") + "</option>" +
    quotes.filter(function (item) { return !q || String(item.id) !== String(q.id); }).map(function (item) {
      return '<option value="' + SC.esc(item.id) + '"' + (item.id === quoteId ? " selected" : "") + ">" + SC.esc(item.id + " · " + SC.inr(item.total)) + "</option>";
    }).join("") +
    "</select></div>")) +
    SC.field("Subject", "emailSubject", subject) +
    '<div class="field full"><label>' + (fromInquiry || contextMail ? "Extra message (optional)" : (acceptedOnLead ? "Message to the lead (optional)" : "Internal note (optional)")) + '</label><textarea class="textarea" name="emailNote" id="emailNote"></textarea></div></div>' +
    (fromInquiry || contextMail || acceptedOnLead || kind === "follow_up" || kind === "proforma" || /^(quote_revised|quote_expiry|quote_accept|quote_negotiation)$/.test(String(kind)) ? "" : ("<h3 style=\"margin-top:16px\">Products, discount, and final price</h3>" +
    (q && SC.quoteEditable(q) ? SC.quoteEditorHtml("email:" + q.id, q) : '<p class="page-sub">Open the quotation to review products and price.</p>'))) +
    "<h3 style=\"margin-top:16px\">Email the customer will receive</h3>" +
    preview +
    (emailModuleName === "order" ? (function () {
      var links = [];
      if (selectedPi) links.push('<a href="' + SC.emailHref({ proforma: selectedPi, kind: "proforma" }) + '">Email this proforma</a>');
      var orderInvoice = (window.SC_DATA && SC_DATA.invoices || []).filter(function (row) { return String(row.order || "") === String(orderId); })[0];
      if (orderInvoice) {
        links.push('<a href="' + SC.emailHref({ invoice: orderInvoice.id }) + '">Email this invoice</a>');
        links.push('<a href="' + SC.emailHref({ invoice: orderInvoice.id, collection: collectionBand(orderInvoice) }) + '">Collection email</a>');
      }
      if (orderId) links.push('<a href="' + SC.emailHref({ order: orderId, delivery: params.delivery || "", context: "shipment" }) + '">Email this shipment</a>');
      return links.length ? '<p class="page-sub" style="margin-top:12px">Related records: ' + links.join(" · ") + "</p>" : "";
    })() : "") +
    (emailModuleName === "campaign" ? '<label class="settings-check" style="display:block;margin-top:12px"><input type="checkbox" id="campConsent"> This recipient has agreed to receive promotional email</label>' : "") +
    '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">' +
    '<a class="btn" href="' + back.href + '">Back</a>' +
    '<button class="btn btn-primary" data-action="send-system-email">Send email</button></div></div></div>';
};

SC.proformaDate = function (raw) {
  var s = String(raw || "");
  return s.length >= 10 ? s.slice(0, 10) : (s || "—");
};

SC.pages.proformas = function () {
  var q = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  var status = String(q.status || "all");
  var all = SC_DATA.proformas || [];
  var filtered = status === "all" ? all : all.filter(function (p) { return String(p.status || "") === status; });
  var countOf = function (st) { return all.filter(function (p) { return String(p.status || "") === st; }).length; };
  var tabs = [["all", "All", all.length], ["Draft", "Draft", countOf("Draft")], ["Sent", "Sent", countOf("Sent")], ["Viewed", "Viewed", countOf("Viewed")], ["Accepted", "Accepted", countOf("Accepted")], ["Rejected", "Rejected", countOf("Rejected")]];
  var rows = filtered.map(function (p) {
    var canSend = p.status === "Draft" || p.status === "Sent" || p.status === "Viewed";
    var subject = p.title && p.title !== p.customer ? '<div class="page-sub">' + SC.esc(p.title) + "</div>" : "";
    return { id: p.id, created: p.created_at || p.date, cells: [
      '<a href="#sales/proformas/' + encodeURIComponent(p.id) + '">' + SC.esc(p.id) + "</a>",
      SC.esc(p.customer || "—") + subject,
      p.quote ? '<a href="#sales/quotations/' + encodeURIComponent(p.quote) + '">' + SC.esc(p.quote) + "</a>" : "—",
      SC.esc(p.version || "—"),
      SC.proformaDate(p.date),
      p.valid ? SC.proformaDate(p.valid) : "—",
      SC.inr(p.total || 0),
      SC.statusChip(p.status),
      '<a class="btn btn-sm" href="#sales/proformas/' + encodeURIComponent(p.id) + '">Open</a>' +
        (canSend ? ' <a class="btn btn-sm" href="' + SC.emailHref({ proforma: p.id, kind: "proforma" }) + '">Email</a>' : "")
    ]};
  });
  var empty = all.length
    ? '<div class="card"><div class="card-b page-sub">No proforma invoices in this status.</div></div>'
    : '<div class="card"><div class="card-b"><p class="page-sub" style="margin-top:0">No proforma yet. Create one from an accepted quotation. This is not the tax invoice — dispatch still raises that.</p>' +
      '<button type="button" class="btn btn-primary btn-sm" data-action="pick-proforma-quote">From accepted quotation</button> ' +
      '<a class="btn btn-sm" href="#sales/settings?tab=layouts&doc=proforma">Proforma layout</a></div></div>';
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/proformas", label: "Proforma Invoices" }]) +
    SC.pageHead("Proforma Invoices", "Copied from the accepted quotation version. Not the tax invoice.",
      '<button type="button" class="btn btn-primary btn-sm" data-action="pick-proforma-quote">From accepted quotation</button>' +
      '<a class="btn btn-sm" href="#sales/settings?tab=layouts&doc=proforma">Layout</a>' +
      '<a class="btn btn-sm" href="#sales/settings?tab=documents&doc=proforma">Fields</a>') +
    '<div class="grid g-4" style="margin-bottom:14px">' +
      SC.kpi("Proformas", String(all.length), "#sales/proformas") +
      SC.kpi("Draft", String(countOf("Draft")), "#sales/proformas?status=Draft") +
      SC.kpi("With customer", String(countOf("Sent") + countOf("Viewed")), "#sales/proformas?status=Sent") +
      SC.kpi("Value", SC.inr(all.reduce(function (n, p) { return n + Number(p.total || 0); }, 0)), "#sales/proformas") +
    "</div>" +
    '<div class="tabs">' + tabs.map(function (t) {
      return '<a class="tab' + (status === t[0] ? " active" : "") + '" href="#sales/proformas' + (t[0] === "all" ? "" : "?status=" + encodeURIComponent(t[0])) + '">' + t[1] + " (" + t[2] + ")</a>";
    }).join("") + "</div>" +
    (rows.length
      ? SC.table(["Proforma", "Buyer", "Quotation", "Version", "Date", "Valid until", "Total", "Status", ""], rows, { table: "sales.proformas", keys: ["proforma", "buyer", "quotation", "version", "date", "valid", "total", "status", "actions"] })
      : empty);
};

SC.proformaById = function (id) {
  return (SC_DATA.proformas || []).find(function (x) { return String(x.id) === String(id) || String(x.numeric_id) === String(id); });
};

SC.loadProforma = function (id) {
  if (!SC.api) return;
  SC.state.proformaLoading = SC.state.proformaLoading || {};
  if (SC.state.proformaLoading[id]) return;
  SC.state.proformaLoading[id] = true;
  SC.api("proformas/" + encodeURIComponent(id)).then(function (row) {
    SC.state.proformaLoading[id] = false;
    if (row) SC.upsertItem("proformas", row);
    SC.route();
  }).catch(function () { SC.state.proformaLoading[id] = false; });
};

SC.pages.proformaDetail = function (id) {
  var p = SC.proformaById(id);
  if (!p || !p.loaded) {
    SC.loadProforma(id);
    return SC.empty("Loading proforma…");
  }
  var canEdit = p.status === "Draft" || p.status === "Sent" || p.status === "Viewed";
  var publicUrl = p.public_token ? (location.origin + "/index.php/sales/proforma/public/" + encodeURIComponent(p.public_token)) : "";
  var tplOpts = (p.templates || []).map(function (t) {
    return '<option value="' + t.id + '"' + (Number(t.id) === Number(p.template_id) || (!p.template_id && t.is_default) ? " selected" : "") + ">" + SC.esc(t.name) + "</option>";
  }).join("");
  var themeOpts = (p.themes || []).map(function (t) {
    return '<option value="' + t.id + '"' + (Number(t.id) === Number(p.theme_id) || (!p.theme_id && t.is_default) ? " selected" : "") + ">" + SC.esc(t.name) + "</option>";
  }).join("");
  var editor = canEdit
    ? '<div class="form-grid">' +
      SC.field("Customer email", "pi_email", p.email || "", true) +
      '<div class="field"><label>Valid until</label><input class="input" id="pi_valid" type="date" value="' + SC.esc(SC.proformaDate(p.valid) === "—" ? "" : SC.proformaDate(p.valid)) + '"></div>' +
      SC.field("Payment", "pi_payment", p.payment || "") +
      SC.field("Delivery", "pi_delivery", p.delivery || "") +
      '<div class="field"><label>Template</label><select class="select" id="pi_template" style="width:100%">' + (tplOpts || "<option value=\"\">Standard</option>") + "</select></div>" +
      '<div class="field"><label>Theme</label><select class="select" id="pi_theme" style="width:100%">' + (themeOpts || "<option value=\"\">Standard</option>") + "</select></div>" +
      '<div class="field full"><label>Internal note</label><textarea class="textarea" id="pi_notes">' + SC.esc(p.notes || "") + "</textarea></div></div>" +
      SC.docFieldForm(p.custom_fields) +
      '<div style="margin-top:10px"><button type="button" class="btn btn-primary btn-sm" data-action="save-proforma" data-id="' + SC.esc(p.id) + '">Save proforma</button> ' +
      '<a class="btn btn-sm" href="#sales/settings?tab=documents&doc=proforma">Manage fields</a> ' +
      '<a class="btn btn-sm" href="#sales/settings?tab=layouts&doc=proforma">Manage templates</a></div>'
    : '<div class="kv"><dt>Buyer</dt><dd>' + SC.esc(p.customer || "—") + "</dd><dt>Email</dt><dd>" + SC.esc(p.email || "—") + "</dd>" +
      "<dt>Valid until</dt><dd>" + SC.esc(p.valid ? SC.proformaDate(p.valid) : "—") + "</dd><dt>Payment</dt><dd>" + SC.esc(p.payment || "—") + "</dd></div>" +
      SC.docFieldRead(p.custom_fields);
  var lines = (p.items || []).length ? (p.items || []).map(function (ln) {
    return { cells: [SC.esc(ln.product || ln.name), String(ln.qty || ln.quantity || 1), SC.esc(ln.uom || "Nos"), SC.inr(ln.rate || 0), SC.inr(ln.amount || ln.total || 0)] };
  }) : [];
  return SC.crumbs([{ href: "#sales/proformas", label: "Proforma Invoices" }, { href: "#sales/proformas/" + p.id, label: p.id }]) +
    SC.pageHead(p.id, (p.customer || "") + " · " + SC.inr(p.total || 0),
      (canEdit ? '<a class="btn btn-primary btn-sm" href="' + SC.emailHref({ proforma: p.id, kind: "proforma" }) + '">Email proforma</a>' : "") +
      (publicUrl ? '<a class="btn btn-sm" href="' + publicUrl + '" target="_blank" rel="noopener">Customer view</a>' : "") +
      '<a class="btn btn-sm" href="#sales/settings?tab=layouts&doc=proforma">Templates</a>') +
    '<div class="meta-row" style="margin-bottom:14px">' + SC.statusChip(p.status) +
    (p.quote ? '<span class="chip">Quote · <a href="#sales/quotations/' + SC.esc(p.quote) + '">' + SC.esc(p.quote) + "</a></span>" : "") +
    (p.version ? '<span class="chip">' + SC.esc(p.version) + "</span>" : "") +
    (p.email && p.status !== "Draft" ? '<span class="chip">Sent to ' + SC.esc(p.email) + "</span>" : "") +
    "</div>" +
    '<div class="grid g-2"><div class="card"><div class="card-h">' + (canEdit ? "Edit like a quotation" : "Commercial") + '</div><div class="card-b">' + editor + "</div></div>" +
    '<div class="card"><div class="card-h">Totals</div><div class="card-b"><div class="kv">' +
    "<dt>Subtotal</dt><dd>" + SC.inr(p.amount || 0) + "</dd><dt>Discount</dt><dd>" + SC.inr(p.discount || 0) + "</dd>" +
    "<dt>Tax</dt><dd>" + SC.inr(p.tax || 0) + "</dd><dt>Grand total</dt><dd><strong>" + SC.inr(p.total || 0) + "</strong></dd></div>" +
    '<p class="page-sub" style="margin-bottom:0">Line amounts stay on the accepted quotation version. Dispatch still creates the tax invoice.</p></div></div></div>' +
    "<h3 style=\"margin-top:16px\">Lines from the accepted quotation version</h3>" +
    (lines.length ? SC.table(["Product", "Qty", "UOM", "Rate", "Amount"], lines) : '<div class="card"><div class="card-b page-sub">No product lines on this proforma.</div></div>') +
    "<h3 style=\"margin-top:16px\">Proforma the customer sees</h3>" +
    (p.preview_html ? p.preview_html : '<p class="page-sub">Save the proforma to refresh this preview.</p>') +
    '<p class="page-sub">Accepting this proforma does not create a sales order. The draft sales order was created when the quotation was accepted.</p>';
};

SC.pages.proformaEmail = function (params) {
  params = params || {};
  var id = params.proforma || "";
  var p = SC.proformaById(id);
  if (!p || !p.loaded) {
    if (id) SC.loadProforma(id);
    return SC.empty("Loading proforma…");
  }
  var pickedPi = typeof SC.pickEmailTemplate === "function" ? SC.pickEmailTemplate("proforma", "proforma", params.template_id) : null;
  var templateForCompose = pickedPi ? String(pickedPi.id) : (params.template_id || "");
  var composeKey = "pi|" + id + "|" + templateForCompose;
  if (window.SC.api && SC.state.emailComposeKey !== composeKey) {
    SC.state.emailCompose = null;
    SC.state.emailComposeKey = composeKey;
    SC.api("email/compose?kind=proforma&proforma=" + encodeURIComponent(id) + (p.email ? "&to=" + encodeURIComponent(p.email) : "") + (templateForCompose ? "&template_id=" + encodeURIComponent(templateForCompose) : "")).then(function (data) {
      if (SC.state.emailComposeKey !== composeKey) return;
      SC.state.emailCompose = data;
      SC.route();
    }).catch(function () { SC.state.emailCompose = null; });
  }
  var composed = SC.state.emailCompose || {};
  var piFill = { customer: p.customer || p.title || "", proforma: p.id, amount: typeof SC.inr === "function" ? SC.inr(p.total || 0) : String(p.total || "") };
  var to = composed.to || p.email || "";
  var subject = (pickedPi && typeof SC.fillEmailTemplate === "function") ? SC.fillEmailTemplate(pickedPi.subject, piFill) : ("Proforma invoice " + p.id);
  var preview = (pickedPi && typeof SC.fillEmailTemplate === "function") ? ('<div style="border:1px solid var(--line);border-radius:12px;background:#fff;padding:18px">' + SC.fillEmailTemplate(pickedPi.body_html, piFill) + "</div>") : (p.preview_html || "");
  if (composed.html && String(composed.template_id || "") === String(templateForCompose)) {
    if (composed.subject) subject = composed.subject;
    preview = composed.html;
  }
  return SC.crumbs([
    { href: "#sales/proformas", label: "Proforma Invoices" },
    { href: "#sales/proformas/" + p.id, label: p.id },
    { href: "#sales/email?proforma=" + encodeURIComponent(p.id) + "&kind=proforma", label: "Email" }
  ]) +
    SC.pageHead("Email proforma", "The customer receives this document. This is not the tax invoice.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    '<input type="hidden" name="emailProforma" id="emailProforma" value="' + SC.esc(p.id) + '">' +
    '<input type="hidden" id="emailTemplateId" name="emailTemplateId" value="' + SC.esc((function () {
      var picked = typeof SC.pickEmailTemplate === "function" ? SC.pickEmailTemplate("proforma", "proforma", params.template_id) : null;
      return picked ? picked.id : "";
    })()) + '">' +
    SC.field("To", "emailTo", to, true) +
    SC.field("Subject", "emailSubject", subject) +
    (function () {
      var picked = typeof SC.pickEmailTemplate === "function" ? SC.pickEmailTemplate("proforma", "proforma", params.template_id) : null;
      var items = typeof SC.emailTemplatesFor === "function" ? SC.emailTemplatesFor("proforma") : [];
      if (!items.length) {
        return '<div class="field full"><label>Email type</label><p class="page-sub" style="margin:0"><a href="#sales/settings?tab=emails&panel=compose&event=pi_send">Open PI letters in Email settings</a></p></div>';
      }
      return '<div class="field"><label>Email type</label><select class="select" id="emailKind" name="emailKind" style="width:100%" onchange="SC.emailKindChanged(this)">' +
        items.map(function (t) {
          return '<option value="' + t.id + '" data-template="' + t.id + '" data-kind="proforma"' + (picked && String(picked.id) === String(t.id) ? " selected" : "") + ">" + SC.esc(t.name) + "</option>";
        }).join("") +
        '</select><p class="page-sub" style="margin:6px 0 0"><a href="#sales/settings?tab=emails&panel=compose&event=' + SC.esc((picked && picked.event_key) || "pi_send") + '">Edit this letter in Email settings</a></p></div>';
    })() +
    '<div class="field full"><label>Message (optional)</label><textarea class="textarea" name="emailNote" id="emailNote"></textarea></div></div>' +
    "<h3 style=\"margin-top:16px\">Email the customer will receive</h3>" +
    (preview || '<p class="page-sub">The proforma preview loads with the compose request.</p>') +
    '<div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">' +
    '<a class="btn" href="#sales/proformas/' + encodeURIComponent(p.id) + '">Back</a>' +
    '<button class="btn btn-primary" data-action="send-system-email">Send email</button></div></div></div>';
};

SC.pages.quoteDetail = function (id) {
  var q = SC.quoteById(id);
  if (!q) return SC.empty("Quote not found");
  if (window.SC.api && !q.detail_loaded && !q._detailLoading) {
    q._detailLoading = true;
    SC.api("quotations/" + encodeURIComponent(q.id)).then(function (row) {
      if (row) {
        row.detail_loaded = true;
        SC.upsertQuote(row);
      } else {
        q.detail_loaded = true;
      }
      SC.route();
    }).catch(function () { q.detail_loaded = true; q._detailLoading = false; });
  }
  var next = "";
  if (q.status === "Draft") next = '<a class="btn btn-primary btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId }) + '">Next: Email customer</a>';
  else if (q.status === "Internal Approval") next = '<a class="btn btn-primary btn-sm" href="#sales/approvals">Next: Open Approvals</a>';
  else if (q.status === "Sent" || q.status === "Viewed") next = '<button class="btn btn-primary btn-sm" data-action="revise-quote" data-id="' + q.id + '">Next: Revise / negotiate</button> <button class="btn btn-ok btn-sm" data-action="accept-offer" data-id="' + q.id + '">Or Accept</button>';
  else if (q.status === "Negotiation") next = '<button class="btn btn-sm" data-action="req-approval" data-id="' + q.id + '">Next: Submit discount approval</button> <button class="btn btn-ok btn-sm" data-action="accept-offer" data-id="' + q.id + '">Accept & create SO</button>';
  else if (q.status === "Approved") next = '<a class="btn btn-primary btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId }) + '">Next: Email revised quote</a>';
    else if (q.status === "Accepted" || q.status === "Converted to Order") next = '<button class="btn btn-primary btn-sm" data-action="create-proforma" data-id="' + SC.esc(q.id) + '">Create proforma</button> <a class="btn btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId, kind: "invoice" }) + '">Email invoice</a> <a class="btn btn-sm" href="' + SC.emailHref({ quote: q.id, opp: q.oppId, kind: "follow_up" }) + '">Follow up</a> <a class="btn btn-sm" href="#sales/orders">Open Sales Orders</a>';
  var convertBtn = "";
  return SC.crumbs([{ href: "#sales/quotations", label: "Quotations" }, { href: "#sales/quotations/" + id, label: id }]) +
    SC.pageHead(id, q.customer + " · " + SC.inr(q.total)) +
    (typeof SC.quoteReplyHtml === "function" ? SC.quoteReplyHtml(q) : "") +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(q.status) + '<span class="chip">' + (q.version || "R0") + "</span>" +
    (q.approval_status ? '<span class="chip">Approval: ' + SC.esc(q.approval_status) + "</span>" : "") +
    (q.customer_response ? '<span class="chip">Response: ' + SC.esc(q.customer_response) + "</span>" : "") + "</div>" +
    (next ? '<div style="margin-bottom:12px">' + next + "</div>" : "") +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">' + SC.quoteActionsHtml(q) + "</div>" +
    '<div class="grid g-2"><div class="card"><div class="card-h">Commercial</div><div class="card-b"><div class="kv">' +
    '<dt>Buyer</dt><dd>' + SC.esc(q.customer) + (q.customerId ? ' · <a href="#sales/customers/' + q.customerId + '">' + q.customerId + "</a>" : "") + "</dd>" +
    "<dt>Deal</dt><dd>" + (q.oppId ? '<a href="#sales/opportunities/' + q.oppId + '">' + q.oppId + "</a>" : "—") + "</dd>" +
    "<dt>Valid until</dt><dd>" + q.valid + "</dd><dt>Payment</dt><dd>" + SC.esc(q.payment) + "</dd>" +
    (q.email ? "<dt>Email</dt><dd>" + SC.esc(q.email) + "</dd>" : "") + "</div></div></div>" +
    '<div class="card"><div class="card-h">Totals</div><div class="card-b"><div class="kv">' +
    "<dt>Subtotal</dt><dd>" + SC.inr(q.amount || 0) + "</dd><dt>Discount</dt><dd>" + SC.inr(q.discount || 0) + "</dd>" +
    "<dt>Tax</dt><dd>" + SC.inr(q.tax || 0) + "</dd><dt>Grand total</dt><dd><strong>" + SC.inr(q.total) + "</strong></dd></div></div></div></div>" +
    "<h3 style=\"margin-top:16px\">Products, discount, and final price</h3>" +
    (SC.quoteEditable(q)
      ? SC.quoteEditorHtml(q.id, q) + '<div style="margin-top:10px"><button type="button" class="btn btn-primary btn-sm" data-action="save-quote-commercial" data-id="' + SC.esc(q.id) + '">Save products and price</button></div>'
      : SC.docFieldRead(q.custom_fields) + SC.table(["Product", "Qty", "UOM", "Rate", "Discount", "Tax", "Amount"], (q.items || []).length
        ? (q.items || []).map(function (ln) {
            return { cells: [SC.esc(ln.product || ln.name), String(ln.qty || ln.quantity), SC.esc(ln.uom || "Nos"), SC.inr(ln.rate || ln.unit_price), SC.inr(ln.discount || 0), SC.inr(ln.tax || 0), SC.inr(ln.amount || ln.line_total)] };
          })
        : [{ cells: ["—", "—", "—", "—", "—", "—", SC.inr(q.total)] }]) +
      '<p class="page-sub">This quotation is already decided. Create a new quotation to change products, discount, or the final price.</p>') +
    "<h3 style=\"margin-top:16px\">Versions</h3>" +
    ((q.versions || []).length
      ? SC.table(["Version", "Amount", "Status", "Frozen", "Date"], (q.versions || []).map(function (v) {
          return { cells: [v.ver, SC.inr(v.amount), SC.statusChip(v.status), v.frozen ? "Yes" : "No", v.date] };
        }))
      : '<p class="page-sub">Version 1 is frozen when this quotation is emailed. Later revisions keep the sent versions.</p>');
};

SC.pages.customers = function () {
  var can = SC.canAssignWork && SC.canAssignWork();
  var query = String(SC.state.customerQ || "").toLowerCase();
  var customers = (SC_DATA.customers || []).filter(function (c) {
    if (!query) return true;
    return [c.name, c.id, c.email, c.contact, c.phone].join(" ").toLowerCase().indexOf(query) >= 0;
  });
  var rows = customers.map(function (c) {
    return { id: c.id, cells: [
      '<a href="#sales/customers/' + c.id + '">' + SC.esc(c.name) + "</a><div class=\"page-sub\">" + SC.esc(c.id) + "</div>",
      SC.esc(c.contact || "—"),
      SC.esc(c.crm_owner || "Unassigned"),
      SC.esc(c.owner || "Unassigned"),
      SC.esc(c.territory || "—"),
      SC.inr(c.outstanding || 0),
      SC.statusChip(c.status || "Active"),
      can
        ? '<button class="btn btn-sm" data-action="ops-assign" data-entity="account" data-id="' + SC.esc(String(c.id)) + '" data-owner-role="crm">CRM owner</button> <button class="btn btn-sm" data-action="ops-assign" data-entity="account" data-id="' + SC.esc(String(c.id)) + '">Sales owner</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="account" data-id="' + SC.esc(String(c.numeric_id || c.id)) + '" data-label="' + SC.esc(c.name || "") + '">Task</button> <a class="btn btn-sm" href="#sales/customers/' + c.id + '">360</a>'
        : '<a class="btn btn-sm" href="#sales/customers/' + c.id + '">Open</a>'
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/customers", label: "Customers" }]) +
    SC.pageHead("Customers", can ? "Team customers. Assign the CRM owner, the sales owner, or a follow-up task." : "Your customers.",
      (SC.isFinance() ? "" : '<a class="btn btn-primary btn-sm" href="#sales/customers/new">+ Add customer</a>') +
      (can ? '<button class="btn btn-sm" data-action="ops-bulk" data-entity="account">Bulk assign</button>' : "") + SC.ieButtons()) +
    '<div style="display:flex;gap:8px;margin-bottom:12px"><input class="input" id="customerQ" placeholder="Search customer name, email, or number" value="' + SC.esc(SC.state.customerQ || "") + '"><button class="btn btn-sm" data-action="customer-search">Search</button></div>' +
    (rows.length ? SC.table(["Customer", "Primary contact", "CRM owner", "Sales owner", "Team", "Outstanding", "Status", ""], rows, { check: !!can, table: "sales.customers", keys: ["customer", "contact", "crm_owner", "sales_owner", "team", "outstanding", "status", "actions"] }) : '<div class="card"><div class="card-b page-sub">' + (query ? "No customer matches “" + SC.esc(SC.state.customerQ) + "”. Create the customer, then choose that name on the quotation." : "No customers in this scope.") + ' <a href="#sales/customers/new">Create customer</a></div></div>');
};

SC.pages.customerNew = function () {
  return SC.crumbs([{ href: "#sales/customers", label: "Customers" }, { href: "#sales/customers/new", label: "New" }]) +
    SC.pageHead("New customer", "Authorized users can create a customer without a prior opportunity.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Company / customer name", "name", "", true) +
    SC.selectF("Customer type", "type", ["Enterprise", "SMB", "Retail", "Distributor"]) +
    SC.field("Contact", "contact", "") + SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    SC.field("GSTIN", "gst", "") + SC.selectF("Payment terms", "terms", SC_DATA.paymentTerms) +
    SC.field("Credit limit", "credit", "500000") +
    SC.selectF("Price book", "pb", SC_DATA.priceBooks.filter(function (b) { return b.status === "Active"; }).map(function (b) { return b.name; })) +
    SC.selectF("Owner", "owner", SC_DATA.owners.map(function (o) { return o.name; })) +
    '<div class="field full"><label>Billing address</label><textarea class="textarea"></textarea></div>' +
    '<div class="field full"><label>Shipping address</label><textarea class="textarea"></textarea></div></div>' +
    '<div style="margin-top:12px;text-align:right"><button class="btn btn-primary" data-action="save-customer">Save customer</button></div></div></div>';
};

SC.pages.salesCustomer = function (id, tab) {
  var c = SC.custById(id);
  if (!c) return SC.empty("Customer not found");
  tab = tab || "overview";
  var tabs = { overview: "Overview", deals: "Deals", quotations: "Quotations", orders: "Orders", invoices: "Invoices", payments: "Payments", returns: "Returns", activities: "Activities", support: "Support" };
  var c360 = (SC.state && SC.state.customer360 && SC.state.customer360[id]) || null;
  if (SC.api && !c360 && !(SC.state.customer360Loading && SC.state.customer360Loading[id])) {
    SC.state.customer360Loading = SC.state.customer360Loading || {};
    SC.state.customer360Loading[id] = true;
    SC.api("customers/" + encodeURIComponent(id) + "/360").then(function (data) {
      SC.state.customer360 = SC.state.customer360 || {};
      SC.state.customer360[id] = data || {};
      SC.state.customer360Loading[id] = false;
      if (typeof SC.route === "function") SC.route();
    }).catch(function () { SC.state.customer360Loading[id] = false; });
  }
  var d = c360 || {};
  var kpis = d.kpis || {};
  var body = "";
  if (tab === "deals") body = SC.table(["Deal", "Stage", "Value"], (d.deals || []).map(function (x) { return { cells: ['<a href="#sales/opportunities/' + x.id + '">' + x.id + "</a>", SC.statusChip(x.stage || x.status), SC.inr(x.value)] }; }));
  else if (tab === "quotations") body = SC.table(["Quote", "Status", "Value"], (d.quotations || []).map(function (x) { return { cells: ['<a href="#sales/quotations/' + x.id + '">' + x.id + "</a>", SC.statusChip(x.status), SC.inr(x.value)] }; }));
  else if (tab === "orders") {
    var orderRows = (d.orders || []).length ? d.orders : SC_DATA.orders.filter(function (o) { return o.customerId === c.id; }).map(function (o) { return { id: o.id, status: o.status, value: o.value }; });
    body = SC.table(["Order", "Status", "Value"], orderRows.map(function (x) { return { cells: ['<a href="#sales/orders/' + x.id + '">' + x.id + "</a>", SC.statusChip(x.status), SC.inr(x.value)] }; }));
  }
  else if (tab === "invoices") body = (typeof opsLoad === "function")
    ? opsLoad("custInvoices" + c.id, "invoices?account=" + encodeURIComponent(c.id), function (data) {
        var items = data.items || [];
        if (!items.length) return '<div class="card"><div class="card-b page-sub">No invoice has been issued for this customer.</div></div>';
        return items.map(function (inv) { return '<div style="margin-top:14px">' + SC.invoicePaper(inv) + "</div>"; }).join("");
      })
    : SC.table(["Invoice", "Outstanding", "Status"], (d.invoices || []).map(function (x) { return { cells: ['<a href="#sales/invoices/' + x.id + '">' + x.id + "</a>", SC.inr(x.outstanding || 0), SC.statusChip(x.status)] }; }));
  else if (tab === "payments") body = SC.table(["Payment", "Amount", "Date"], (d.payments || []).map(function (x) { return { cells: [x.id, SC.inr(x.amount), x.date] }; }));
  else if (tab === "returns") body = SC.table(["Return", "Reason", "Status"], (d.returns || []).map(function (x) { return { cells: [x.id, x.reason, SC.statusChip(x.status)] }; }));
  else if (tab === "support") {
    var ss = d.support_summary || {};
    body = '<div class="grid g-4" style="margin-bottom:14px">' +
      SC.kpi("Open Tickets", String(ss.open || 0), "#sales/support?tab=tickets&kpi=open") +
      SC.kpi("Resolved Tickets", String(ss.resolved || 0), "#sales/support?tab=tickets") +
      SC.kpi("Overdue Tickets", String(ss.overdue || 0)) +
      SC.kpi("Warranty Cases", String(ss.warranty || 0), "#sales/support?tab=warranty") +
      "</div>" +
      '<p class="page-sub">Last ticket ' + SC.esc(ss.last_ticket || "—") + " · Last support interaction " + SC.esc(ss.last_interaction || "—") + " · SLA " + SC.esc(ss.sla || "Not configured") + "</p>" +
      (d.support && d.support.length
        ? SC.table(["Ticket", "Subject", "Product", "Status", "Created", "Last Reply"], d.support.map(function (x) {
            return { cells: [
              '<a href="#sales/support/' + encodeURIComponent(x.id) + '">' + SC.esc(x.id) + "</a>",
              SC.esc(x.subject || x.issue || "—"),
              SC.esc(x.product || "—"),
              SC.statusChip(x.status),
              SC.esc(x.created || x.date || "—"),
              SC.esc(x.updated || "—")
            ]};
          }))
        : '<div class="card"><div class="card-b page-sub">No Customer Support tickets are linked to this customer.</div></div>') +
      '<div style="margin-top:12px"><a class="btn btn-primary btn-sm" href="#sales/support?tab=tickets&customer=' + encodeURIComponent(c.id) + '">View All Support</a> ' +
      '<button type="button" class="btn btn-sm" data-action="support-ticket-new" data-customer="' + SC.esc(c.name || "") + '" data-account="' + SC.esc(String(c.numeric_id || "")) + '">+ Create Support Ticket</button></div>';
  }
  else if (tab === "activities") body = SC.table(["Activity", "Type", "Due"], (d.activities || []).map(function (x) { return { cells: [x.subject, x.type, x.due_at || "—"] }; }));
  else body = '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("Lifetime sales", SC.inrL(kpis.lifetime_sales || c.revenue || 0)) +
    SC.kpi("Open orders", String(kpis.open_orders || 0), "#sales/orders") +
    SC.kpi("Outstanding", SC.inrL(kpis.outstanding || 0), "#sales/invoices") +
    SC.kpi("Open quotes", String(kpis.open_quotes || 0), "#sales/quotations") +
    SC.kpi("Open tickets", String((d.support_summary && d.support_summary.open) || 0), "#sales/customers/" + id + "?tab=support") + "</div>" +
    '<div class="kv"><dt>Customer ID</dt><dd>' + c.id + "</dd><dt>Type</dt><dd>" + c.type + "</dd>" +
    "<dt>Email</dt><dd>" + SC.esc(c.email || "—") + "</dd><dt>Phone</dt><dd>" + SC.esc(c.phone || "—") + "</dd>" +
    "<dt>GST</dt><dd>" + SC.esc(c.gst) + "</dd><dt>Payment terms</dt><dd>" + SC.esc(c.terms) + "</dd>" +
    "<dt>Credit limit</dt><dd>" + SC.inr(c.credit) + "</dd><dt>Owner</dt><dd>" + SC.esc(c.owner) + "</dd></div>" +
    ((d.post_sale && d.post_sale.length) ? "<h3 style=\"margin-top:16px\">After-sales timeline</h3>" + SC.table(["When", "Event", "Detail"], d.post_sale.map(function (e) {
      return { cells: [SC.esc(e.when || ""), SC.esc(e.event || ""), SC.esc(e.detail || "")] };
    })) : "") +
    "<h3 style=\"margin-top:16px\">Sales history</h3>" +
    SC.table(["Type", "Reference", "Value", "Status", "Date"], (d.sales_history || []).map(function (h) {
      return { cells: [h.type, h.ref, SC.inr(h.value), SC.statusChip(h.status), h.date] };
    }));
  return SC.crumbs([{ href: "#sales/customers", label: "Customers" }, { href: "#sales/customers/" + c.id, label: c.name }]) +
    SC.pageHead(c.name, c.id + " · since " + (c.since || "—")) +
    '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">' +
    '<a class="btn btn-primary" href="#sales/opportunities/new?customer=' + c.id + '">Repeat sale · New deal</a>' +
    '<a class="btn" href="' + SC.emailHref({ customer: c.id }) + '">Email</a>' +
    '<a class="btn" href="#sales/orders/new?customer=' + c.id + '">Direct sales order</a></div>' +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#sales/customers/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + (body || '<p class="page-sub">Loading customer 360…</p>');
};

SC.pages.orders = function () {
  var rows = SC_DATA.orders.map(function (o) {
    return { id: o.id, cells: [
      '<span class="linkish" data-go="#sales/orders/' + o.id + '">' + o.id + "</span>",
      '<a href="#sales/customers/' + o.customerId + '">' + SC.esc(o.customer) + "</a>",
      o.deal, o.quote, o.po ? '<a href="#sales/purchase-orders/' + encodeURIComponent(o.po) + '">' + SC.esc(o.po) + "</a>" : "—", o.date, SC.inr(o.value), o.delivery, o.owner, SC.statusChip(o.status), SC.statusChip(o.invoice === "—" ? "Draft" : "Invoiced")
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/orders", label: "Sales Orders" }]) +
    SC.pageHead("Sales Orders", "From accepted quotes or direct for existing customers.",
      (SC.isFinance() || SC.isSupport() ? "" : '<a class="btn btn-primary btn-sm" href="#sales/orders/new">New order</a>') + SC.ieButtons({ import: false })) +
    SC.table(["SO", "Customer", "Opportunity", "Quote", "PO", "Date", "Value", "Delivery", "Owner", "Status", "Invoice"], rows, { table: "sales.orders", keys: ["so", "customer", "opportunity", "quote", "po", "date", "value", "delivery", "owner", "status", "invoice"] });
};

SC.pages.orderNew = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var oppId = (h.q && h.q.opp) || "";
  var o = oppId ? SC.oppById(oppId) : null;
  var custId = o && o.customerId ? o.customerId : "";
  var quote = o ? ((SC_DATA.quotes || []).find(function (q) { return q.oppId === o.id; }) || null) : null;
  return SC.crumbs([{ href: "#sales/orders", label: "Orders" }, { href: "#sales/orders/new", label: "New" }]) +
    SC.pageHead("Create sales order", o
      ? "Pre-filled from won opportunity " + o.id + " · Customer " + (custId || "required")
      : "Accepted quotation or existing customer.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    '<div class="field"><label>Customer</label><select class="select" name="customer" style="width:100%">' +
      SC_DATA.customers.map(function (c) {
        return '<option value="' + SC.esc(c.id) + '"' + (c.id === custId ? " selected" : "") + ">" + c.id + " · " + c.name + "</option>";
      }).join("") + "</select></div>" +
    (o ? '<div class="field"><label>Opportunity</label><input class="input" value="' + SC.esc(o.id) + '" readonly></div>' : "") +
    '<div class="field"><label>Quotation</label><select class="select" name="quote" style="width:100%"><option value="">None · direct order</option>' +
      SC_DATA.quotes.map(function (q) {
        return '<option value="' + SC.esc(q.id) + '"' + (quote && q.id === quote.id ? " selected" : "") + ">" + q.id + "</option>";
      }).join("") + "</select></div>" +
    SC.field("Customer PO", "po", o && o.po ? o.po : "") +
    SC.field("Delivery date", "del", o && o.delivery ? o.delivery : "2026-10-15") +
    SC.field("Final price", "value", o ? (o.offer || o.amount) : "") +
    SC.selectF("Payment terms", "pay", SC_DATA.paymentTerms) +
    "</div><div style=\"margin-top:12px;text-align:right\"><button class=\"btn btn-primary\" data-action=\"save-order\">Save order</button></div></div></div>";
};

SC.pages.orderDetail = function (id, tab) {
  var o = SC.orderById(id);
  if (!o) return SC.empty("Order not found");
  tab = tab || "details";
  var tabs = { details: "Details", products: "Products", po: "Customer PO", payment: "Payment", fulfilment: "Fulfilment", invoices: "Invoices", documents: "Documents", support: "Support", timeline: "Timeline" };
  var body = tab === "payment"
    ? '<div class="grid g-3">' + SC.kpi("Order value", SC.inr(o.value)) + SC.kpi("Collected", SC.inr(o.paid)) + SC.kpi("Outstanding", SC.inr(o.outstanding)) + "</div>" +
      '<p class="page-sub" style="margin-top:12px">Terms ' + SC.esc(o.payment || o.terms || "—") + ".</p>"
    : tab === "fulfilment"
      ? '<div class="card"><div class="card-b"><p class="page-sub" style="margin-top:0">Delivery status and the POD are recorded on Fulfilment.</p>' +
        '<a class="btn btn-primary btn-sm" href="#sales/deliveries/' + encodeURIComponent(id) + '">Open delivery</a></div></div>'
    : tab === "products"
      ? '<p class="page-sub">Product lines for this order are listed below. Delivered quantity updates when the delivery is marked Delivered.</p>'
    : tab === "po" || tab === "invoices" || tab === "documents"
      ? ""
    : tab === "support"
      ? (typeof opsLoad === "function"
        ? opsLoad("orderSupport" + id, "support/orders/" + encodeURIComponent(id), function (data) {
            var tickets = (data && data.tickets) || [];
            var warranty = (data && data.warranty) || [];
            return '<div style="margin-bottom:12px"><button type="button" class="btn btn-primary btn-sm" data-action="support-ticket-new" data-order="' + SC.esc(id) + '" data-customer="' + SC.esc(o.customer || "") + '" data-product="' + SC.esc((warranty[0] && warranty[0].product) || "") + '">+ Create Support Ticket</button></div>' +
              "<h3>Related Tickets</h3>" +
              (tickets.length ? SC.table(["Ticket", "Subject", "Product", "Status", "SLA"], tickets.map(function (t) {
                return { cells: ['<a href="#sales/support/' + encodeURIComponent(t.id) + '">' + SC.esc(t.id) + "</a>", SC.esc(t.subject), SC.esc(t.product || "—"), SC.statusChip(t.status), SC.esc(t.sla || "Not configured")] };
              })) : '<p class="page-sub">No Customer Support ticket is linked to this order.</p>') +
              "<h3>Warranty / Installed Product</h3>" +
              (warranty.length ? SC.table(["Product", "Purchased", "Warranty", "Delivery", "Contract"], warranty.map(function (w) {
                return { cells: [SC.esc(w.product), SC.esc(w.purchased || "—"), SC.esc(w.warranty_status || "Not recorded"), SC.esc(w.delivery || "—"), SC.esc(w.contract || "—")] };
              })) : '<p class="page-sub">No purchased product is recorded on this order.</p>');
          })
        : '<p class="page-sub">Support is loading.</p>')
    : tab === "timeline"
      ? '<div class="kv"><dt>Order</dt><dd>' + SC.statusChip(o.status) + "</dd><dt>Delivery</dt><dd><a href=\"#sales/deliveries/" + encodeURIComponent(id) + "\">" + SC.esc(o.fulfilment || "Pending") + "</a></dd><dt>Payment</dt><dd>" + SC.statusChip(o.paymentStatus || "Unpaid") + "</dd></div>"
      : '<div class="kv"><dt>SO</dt><dd>' + o.id + "</dd><dt>PO</dt><dd>" + (o.po ? '<a href="#sales/orders/' + encodeURIComponent(id) + '?tab=po">' + SC.esc(o.po) + "</a>" : "—") + "</dd><dt>Customer</dt><dd><a href=\"#sales/customers/" + o.customerId + "\">" + SC.esc(o.customer) + "</a></dd>" +
        "<dt>Deal</dt><dd>" + SC.esc(o.deal || "—") + "</dd><dt>Quotation</dt><dd>" + SC.esc(o.quote || "—") + "</dd>" +
        "<dt>Value</dt><dd>" + SC.inr(o.value) + "</dd><dt>Delivery</dt><dd>" + SC.esc(o.delivery || "—") + "</dd><dt>Status</dt><dd>" + SC.statusChip(o.status) + "</dd>" +
        "<dt>Invoice</dt><dd><a href=\"#sales/orders/" + encodeURIComponent(id) + "?tab=invoices\">Open invoice</a></dd><dt>Payment terms</dt><dd>" + SC.esc(o.payment || o.terms || "—") + "</dd></div>";
  return SC.crumbs([{ href: "#sales/orders", label: "Sales Orders" }, { href: "#sales/orders/" + id, label: id }]) +
    SC.pageHead(id, o.customer + " · " + SC.inr(o.value)) +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(o.status) +
    (o.fulfilment ? '<span class="chip">Fulfilment: ' + SC.esc(o.fulfilment) + "</span>" : "") +
    (o.invoice && o.invoice !== "—" ? '<span class="chip">Invoiced</span>' : '<span class="chip">Not invoiced</span>') + "</div>" +
    '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">' + SC.orderActionsHtml(o) + "</div>" +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#sales/orders/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.invoices = function () {
  var rows = SC_DATA.invoices.map(function (i) {
    return { id: i.id, cells: [
      '<span class="linkish" data-go="#sales/invoices/' + i.id + '">' + i.id + "</span>",
      i.customer, i.order, i.date, i.due, SC.inr(i.amount), SC.inr(i.paid), SC.inr(i.outstanding), SC.statusChip(i.status)
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/invoices", label: "Invoices" }]) +
    SC.pageHead("Invoices", "Finance owns accounting invoices. Paid invoices show Payment Complete. Outstanding invoices can be assigned for collection.",
      '<button type="button" class="btn btn-sm" data-action="ops-refresh" data-key="loadedLists">Refresh finance sync</button>' + SC.ieButtons({ import: false })) +
    SC.table(["Invoice", "Customer", "Order", "Date", "Due", "Amount", "Paid", "Outstanding", "Status"], rows, { table: "sales.invoices", keys: ["invoice", "customer", "order", "date", "due", "amount", "paid", "outstanding", "status"] });
};

SC.invoiceQty = function (line) {
  var qty = Number(line.qty || 0);
  var text = qty % 1 === 0 ? String(qty) : String(qty);
  return line.uom ? (text + " " + line.uom) : text;
};
SC.partyBits = function (party) {
  party = party || {};
  return [party.address, party.phone, party.email].filter(Boolean).map(function (bit) {
    return "<div>" + SC.esc(bit) + "</div>";
  }).join("");
};
SC.invoicePaper = function (i) {
  var seller = i.seller || {};
  var buyer = i.buyer || {};
  var lines = i.lines || [];
  var outstanding = Number(i.outstanding || 0);
  var complete = outstanding <= 0 || String(i.status || "").toLowerCase() === "paid";
  var partial = !complete && Number(i.paid || 0) > 0;
  var showHsn = lines.some(function (ln) { return ln.hsn; });
  var headers = ["#", "Description"].concat(showHsn ? ["HSN"] : []).concat(["Qty", "Rate", "Tax", "Amount"]);
  var rows = lines.map(function (ln, n) {
    var tax = Number(ln.tax_rate || 0) > 0 ? (ln.tax_rate + "%") : "—";
    if (Number(ln.tax_amount || 0) > 0) tax += "<div class=\"page-sub\">" + SC.inr(ln.tax_amount) + "</div>";
    var cells = [String(n + 1), SC.esc(ln.product || "Item") + (ln.sku ? '<div class="page-sub">' + SC.esc(ln.sku) + "</div>" : "")];
    if (showHsn) cells.push(SC.esc(ln.hsn || "—"));
    cells.push(SC.esc(SC.invoiceQty(ln)), SC.inr(ln.rate || 0), tax, SC.inr(ln.amount || 0));
    return { cells: cells };
  });
  var refs = [];
  if (i.order) refs.push('<a href="#sales/orders/' + encodeURIComponent(i.order) + '?tab=invoices">Order ' + SC.esc(i.order) + "</a>");
  if (i.po) refs.push('<a href="#sales/purchase-orders/' + encodeURIComponent(i.po) + '">PO ' + SC.esc(i.po) + "</a>");
  if (i.deal) refs.push("Deal " + SC.esc(i.deal));
  var receipt = "";
  if (Number(i.paid || 0) > 0) {
    receipt = "<div style=\"margin-top:8px\">Received " + SC.inr(i.paid) +
      (i.payment_date ? " on " + SC.esc(i.payment_date) : "") +
      (i.payment_mode ? " by " + SC.esc(i.payment_mode) : "") +
      (i.payment_ref ? " · " + SC.esc(i.payment_ref) : "") +
      (i.payment_no ? " · " + SC.esc(i.payment_no) : "") + "</div>";
  }
  var follow = complete ? "" : '<div style="margin-top:14px"><button class="btn btn-sm" data-action="ops-task-new" data-entity="invoice" data-id="' + SC.esc(String(i.numeric_id || i.id)) + '" data-label="' + SC.esc(i.id) + '">' + (partial ? "Assign collection follow-up" : "Assign collection task") + "</button></div>";
  return '<div class="card"><div class="card-b">' +
    '<div style="display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap">' +
    "<div><div class=\"page-sub\">Tax invoice</div><h2 style=\"margin:0 0 6px\">" + SC.esc(seller.brand || seller.name || "Invoice") + "</h2>" +
    (seller.name && seller.name !== seller.brand ? "<div>" + SC.esc(seller.name) + "</div>" : "") + SC.partyBits(seller) + "</div>" +
    "<div style=\"text-align:right\"><div style=\"font-size:22px;font-weight:700\">" + SC.esc(i.id) + "</div>" +
    "<div>" + SC.statusChip(complete ? "Paid" : (partial ? "Partially Paid" : i.status)) + "</div>" +
    "<div style=\"margin-top:8px\">Date " + SC.esc(i.date || "—") + "</div>" +
    "<div>Due " + SC.esc(i.due || "—") + "</div>" +
    (refs.length ? "<div>" + refs.join(" · ") + "</div>" : "") +
    "</div></div>" +
    '<div style="margin-top:18px"><div class="page-sub">Bill to</div><strong>' + SC.esc(buyer.name || "Not recorded") + "</strong>" +
    (buyer.gstin ? "<div>GSTIN " + SC.esc(buyer.gstin) + "</div>" : "") + SC.partyBits(buyer) + "</div>" +
    '<div style="margin-top:16px">' + SC.table(headers, rows) + "</div>" +
    '<div style="display:flex;justify-content:flex-end;margin-top:12px"><div class="kv" style="min-width:260px">' +
    "<dt>Taxable value</dt><dd>" + SC.inr(i.subtotal || 0) + "</dd>" +
    (Number(i.discount || 0) > 0 ? "<dt>Discount</dt><dd>" + SC.inr(i.discount) + "</dd>" : "") +
    "<dt>Tax</dt><dd>" + SC.inr(i.tax || 0) + "</dd>" +
    (Number(i.shipping || 0) > 0 ? "<dt>Shipping</dt><dd>" + SC.inr(i.shipping) + "</dd>" : "") +
    "<dt>Invoice total</dt><dd><strong>" + SC.inr(i.amount || 0) + "</strong></dd>" +
    "<dt>Amount received</dt><dd>" + SC.inr(i.paid || 0) + "</dd>" +
    "<dt>Balance due</dt><dd>" + SC.inr(outstanding) + "</dd></div></div>" +
    receipt +
    ((i.custom_fields || []).some(function (f) { return f.show_on_form; }) && (SC.hasPerm("orders.edit") || SC.hasPerm("sales.*"))
      ? '<div style="margin-top:12px">' + SC.docFieldForm(i.custom_fields) +
        '<button type="button" class="btn btn-sm btn-primary" data-action="save-invoice-fields" data-id="' + SC.esc(i.id) + '">Save invoice fields</button></div>'
      : SC.docFieldRead(i.custom_fields)) +
    "</div></div>" + follow;
};
SC.invoiceDocument = function (i) {
  return SC.crumbs([{ href: "#sales/invoices", label: "Invoices" }, { href: "#sales/invoices/" + i.id, label: i.id }]) +
    SC.pageHead(i.id, "Tax invoice", '<a class="btn btn-sm" href="' + SC.emailHref({ invoice: i.id }) + '">Email</a>') + SC.invoicePaper(i);
};
SC.poPaper = function (p) {
  if (!p) return '<div class="card"><div class="card-b page-sub">No customer purchase order is linked.</div></div>';
  var buyer = p.buyer || {};
  var supplier = p.supplier || {};
  var lines = p.lines || [];
  var rows = lines.map(function (ln, n) {
    return { cells: [
      String(n + 1),
      SC.esc(ln.product || "Item") + (ln.sku ? '<div class="page-sub">' + SC.esc(ln.sku) + "</div>" : ""),
      SC.esc(SC.invoiceQty(ln)),
      SC.inr(ln.rate || 0),
      SC.inr(ln.amount || 0)
    ]};
  });
  var refs = [];
  if (p.quote) refs.push('<a href="#sales/quotations/' + encodeURIComponent(p.quote) + '">Quote ' + SC.esc(p.quote) + "</a>");
  if (p.deal) refs.push("Deal " + SC.esc(p.deal));
  if (p.order) refs.push('<a href="#sales/orders/' + encodeURIComponent(p.order) + '">Order ' + SC.esc(p.order) + "</a>");
  var extra = "";
  if (p.payment_terms) extra += "<div>Payment terms: " + SC.esc(p.payment_terms) + "</div>";
  if (p.delivery_terms) extra += "<div>Delivery terms: " + SC.esc(p.delivery_terms) + "</div>";
  if (p.shipping_address) extra += "<div>Ship to: " + SC.esc(p.shipping_address) + "</div>";
  if (p.notes) extra += "<div style=\"margin-top:8px\">" + SC.esc(p.notes) + "</div>";
  var via = p.received_via ? ("Received via " + p.received_via) : "";
  if (p.integration_status && p.integration_status !== "Not required") via += (via ? " · " : "") + p.integration_status;
  return '<div class="card"><div class="card-b">' +
    '<div style="display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap">' +
    "<div><div class=\"page-sub\">Purchase order</div><h2 style=\"margin:0 0 6px\">" + SC.esc(buyer.name || "Customer") + "</h2>" +
    (buyer.gstin ? "<div>GSTIN " + SC.esc(buyer.gstin) + "</div>" : "") + SC.partyBits(buyer) + "</div>" +
    "<div style=\"text-align:right\"><div style=\"font-size:22px;font-weight:700\">" + SC.esc(p.po_number || "PO") + "</div>" +
    "<div>" + SC.statusChip(p.verification_status || "Received") + "</div>" +
    "<div style=\"margin-top:8px\">Date " + SC.esc(p.po_date || "—") + "</div>" +
    (via ? "<div>" + SC.esc(via) + "</div>" : "") +
    (refs.length ? "<div>" + refs.join(" · ") + "</div>" : "") +
    "</div></div>" +
    '<div style="margin-top:18px"><div class="page-sub">Supplier</div><strong>' + SC.esc(supplier.brand || supplier.name || "—") + "</strong>" +
    (supplier.name && supplier.name !== supplier.brand ? "<div>" + SC.esc(supplier.name) + "</div>" : "") + SC.partyBits(supplier) + "</div>" +
    '<div style="margin-top:16px">' + SC.table(["#", "Description", "Qty", "Rate", "Amount"], rows) + "</div>" +
    '<div style="display:flex;justify-content:flex-end;margin-top:12px"><div class="kv" style="min-width:260px">' +
    "<dt>PO total</dt><dd><strong>" + SC.inr(p.amount || 0) + "</strong></dd></div></div>" +
    extra + "</div></div>";
};
SC.pages.invoiceDetail = function (id) {
  var i = SC.invById(id);
  if (!i) return SC.empty("Invoice not found");
  if (!i.lines) return SC.crumbs([{ href: "#sales/invoices", label: "Invoices" }, { href: "#sales/invoices/" + id, label: id }]) + SC.empty("Loading invoice…");
  return SC.invoiceDocument(i);
};

SC.pages.payments = function () {
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var bucket = (h.q && h.q.bucket) || "outstanding";
  var invoices = SC_DATA.invoices || [];
  function band(i) {
    var out = Number(i.outstanding || 0);
    var st = String(i.status || "").toLowerCase();
    if (out <= 0 || st === "paid") return "paid";
    if (st.indexOf("partial") >= 0) return "partial";
    if (Number(i.days_overdue || 0) > 0 || st === "overdue") return "overdue";
    return "outstanding";
  }
  var tabs = [["all", "All"], ["outstanding", "Outstanding"], ["overdue", "Overdue"], ["partial", "Partially Paid"], ["paid", "Paid"]];
  var shown = invoices.filter(function (i) { return bucket === "all" || band(i) === bucket || (bucket === "outstanding" && band(i) !== "paid"); });
  if (bucket === "outstanding") shown = invoices.filter(function (i) { var b = band(i); return b === "outstanding" || b === "overdue" || b === "partial"; });
  var rows = shown.map(function (i) {
    var b = band(i);
    var action = '<a class="btn btn-sm" href="' + SC.emailHref({ invoice: i.id, collection: b }) + '">Email</a> ' + (b === "paid" ? "Payment complete" : '<button class="btn btn-sm" data-action="ops-task-new" data-entity="invoice" data-id="' + SC.esc(String(i.numeric_id || i.id)) + '" data-label="' + SC.esc(i.id) + '">Assign collection task</button>');
    return { cells: [
      SC.esc(i.customer || "—"),
      '<a href="#sales/invoices/' + SC.esc(i.id) + '">' + SC.esc(i.id) + "</a>",
      i.order ? '<a href="#sales/orders/' + SC.esc(i.order) + '">' + SC.esc(i.order) + "</a>" : "—",
      SC.esc(i.owner || "—"),
      SC.inr(i.amount || 0), SC.inr(i.paid || 0), SC.inr(i.outstanding || 0),
      SC.esc(i.due || "—"),
      b === "overdue" ? String(i.days_overdue || "") : "—",
      SC.esc(i.finance_status && i.finance_status !== "Sync Pending" ? i.finance_status : "—"),
      action
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/payments", label: "Payments" }]) +
    SC.pageHead("Payments / Collections", "Only outstanding invoices offer a collection task. Paid invoices stay on the Paid tab.",
      '<button class="btn btn-sm" data-action="ops-refresh" data-key="opsCollect">Refresh finance sync</button>' + SC.ieButtons({ import: false })) +
    '<div class="tabs">' + tabs.map(function (t) {
      return '<a class="tab' + (bucket === t[0] ? " active" : "") + '" href="#sales/payments?bucket=' + t[0] + '">' + t[1] + "</a>";
    }).join("") + "</div>" +
    (rows.length ? SC.table(["Customer", "Invoice", "Order", "Owner", "Invoice amount", "Paid", "Outstanding", "Due date", "Days overdue", "Finance status", ""], rows)
      : '<div class="card"><div class="card-b page-sub">No invoices in this collection view.</div></div>');
};

SC.pages.paymentDetail = function (id) {
  var p = SC.payById(id);
  if (!p) return SC.empty("Payment not found");
  return SC.crumbs([{ href: "#sales/payments", label: "Payments" }, { href: "#sales/payments/" + id, label: id }]) +
    SC.pageHead(id, SC.inr(p.amount) + " · " + p.customer) +
    '<div class="kv"><dt>Invoice</dt><dd><a href="#sales/invoices/' + p.invoice + '">' + p.invoice + "</a></dd><dt>Mode</dt><dd>" + p.mode + "</dd><dt>Txn</dt><dd>" + p.txn + "</dd><dt>Collected by</dt><dd>" + p.by + "</dd></div>" +
    '<button class="btn" style="margin-top:12px" data-action="receipt">Download receipt</button>';
};

SC.pages.deliveries = function () {
  var head = SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/deliveries", label: "Package tracking" }]) +
    SC.pageHead("Package tracking", "Track each customer package from the sales order: status, transporter, tracking number and proof of delivery.",
      '<button class="btn btn-sm" data-action="ops-refresh" data-key="opsFulfil">Refresh</button>' + SC.ieButtons({ import: false }));
  if (typeof opsLoad === "function" && SC.api) {
    return head + opsLoad("opsFulfil", "operations/fulfilment-board", function (data) {
      var items = data.items || [];
      if (!items.length) {
        var empty = (typeof SC.isOwnScopeUser === "function" && SC.isOwnScopeUser())
          ? "No package is on an order owned by you."
          : "No sales orders to deliver.";
        return '<div class="card"><div class="card-b page-sub">' + empty + "</div></div>";
      }
      return SC.table(["Order", "Customer", "Products", "Qty", "Delivery status", "Transporter", "Tracking", "POD", ""], items.map(function (d) {
        var href = "#sales/deliveries/" + encodeURIComponent(d.order || d.id);
        return { cells: [
          '<a href="' + href + '">' + SC.esc(d.order || d.id) + "</a>",
          SC.esc(d.customer || "—"), SC.esc(d.products || "—"), String(d.qty || 0),
          SC.statusChip(d.status || "Pending"), SC.esc(d.transporter || "—"), SC.esc(d.tracking || "—"),
          SC.esc(d.pod || "—"),
          '<a class="btn btn-sm" href="' + href + '">Update</a> <a class="btn btn-sm" href="' + SC.emailHref({ order: d.order || d.id, context: "shipment" }) + '">Email</a>'
        ]};
      }));
    });
  }
  return head + '<div class="card"><div class="card-b page-sub">Fulfilment loads with the sales API.</div></div>';
};

SC.pages.deliveryDetail = function (id) {
  var head = SC.crumbs([{ href: "#sales/deliveries", label: "Deliveries" }, { href: "#sales/deliveries/" + encodeURIComponent(id), label: id }]) +
    SC.pageHead("Delivery", "Status and proof of delivery for this order.");
  if (typeof opsLoad !== "function") return head + SC.empty("Delivery could not be loaded.");
  return head + opsLoad("opsDel" + id, "operations/deliveries/" + encodeURIComponent(id), function (d) {
    var statuses = ["Pending", "Packed", "Dispatched", "In Transit", "Delivered"];
    var options = statuses.map(function (s) {
      return '<option' + (d.status === s ? " selected" : "") + ">" + s + "</option>";
    }).join("");
    var lines = (d.lines || []).map(function (ln) {
      var qty = Number(ln.qty || 0);
      var text = (Math.round(qty) === qty ? String(qty) : String(qty)) + (ln.uom ? " " + ln.uom : "");
      return { cells: [SC.esc(ln.product || "Item"), SC.esc(text)] };
    });
    var pod = d.pod_file
      ? '<a href="' + SC.apiBase() + "operations/deliveries/" + encodeURIComponent(id) + '/pod" target="_blank" rel="noopener">' + SC.esc(d.pod_name || "Open POD") + "</a>"
      : SC.esc(d.pod || "No POD attached");
    return '<div class="card"><div class="card-b">' +
      '<div class="kv"><dt>Order</dt><dd>' + SC.esc(d.order || id) + "</dd><dt>Customer</dt><dd>" + SC.esc(d.customer || "—") + "</dd>" +
      "<dt>Delivery no</dt><dd>" + SC.esc(d.delivery_no || "Assigned when you save") + "</dd><dt>Current POD</dt><dd>" + pod + "</dd></div>" +
      (lines.length ? '<div style="margin-top:12px">' + SC.table(["Product", "Qty"], lines) + "</div>" : "") +
      '<div class="form-grid" style="margin-top:16px">' +
      '<div class="field"><label>Delivery status</label><select class="select" id="delStatus" style="width:100%">' + options + "</select></div>" +
      '<div class="field"><label>Transporter</label><input class="input" id="delTransporter" value="' + SC.esc(d.transporter || "") + '"></div>' +
      '<div class="field"><label>Tracking</label><input class="input" id="delTracking" value="' + SC.esc(d.tracking || "") + '"></div>' +
      '<div class="field"><label>Challan</label><input class="input" id="delChallan" value="' + SC.esc(d.challan || "") + '"></div>' +
      '<div class="field"><label>POD document</label><input class="input" id="delPod" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,image/*,application/pdf"></div>' +
      '<div class="field full"><label>Notes</label><textarea class="textarea" id="delNotes">' + SC.esc(d.notes || "") + "</textarea></div></div>" +
      '<div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end"><a class="btn" href="' + SC.emailHref({ order: d.order || id, delivery: d.delivery_no || "", context: "shipment" }) + '">Email</a><button class="btn btn-primary" data-action="save-delivery" data-id="' + SC.esc(id) + '">Save delivery</button></div></div></div>';
  });
};

SC.canRaiseReturnFromQuote = function (q) {
  if (!q) return false;
  var st = String(q.status || "");
  return st === "Accepted" || st === "Converted to Order" || st === "Converted";
};

SC.returnableQuotes = function () {
  return (SC_DATA.quotes || []).filter(SC.canRaiseReturnFromQuote);
};

SC.pages.returns = function () {
  var rows = (SC_DATA.returns || []).map(function (r) {
    var credit = r.credit_note_sent ? ("Sent " + (r.credit_note_no || "")) : "Not sent";
    return { cells: [
      '<span class="linkish" data-go="#sales/returns/' + r.id + '">' + r.id + "</span>",
      SC.esc(r.customer || "—"),
      SC.esc(r.asked_on || r.date || "—"),
      r.order ? '<a href="#sales/orders/' + encodeURIComponent(r.order) + '">' + SC.esc(r.order) + "</a>" : "—",
      r.replacement ? "Yes — replacement" : "No",
      SC.esc(credit),
      SC.esc(r.goods_back || "Not received"),
      SC.esc(r.reason || "—"),
      SC.statusChip(r.status),
      '<a class="btn btn-sm" href="' + SC.emailHref({ return: r.id, order: r.order || "" }) + '">Email</a>'
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/returns", label: "Returns" }]) +
    SC.pageHead("Returns", "When the customer asked, whether they wanted a replacement, whether a credit note was sent, and whether the products came back.",
      '<a class="btn btn-primary btn-sm" href="#sales/returns/new">New return</a>' + SC.ieButtons({ import: false })) +
    SC.table(["Return", "Customer", "Asked on", "Order", "Replacement", "Credit note", "Goods back", "Reason", "Status", ""], rows);
};

SC.pages.returnNew = function (params) {
  params = params || {};
  var quotes = SC.returnableQuotes();
  if (!quotes.length) quotes = SC_DATA.quotes || [];
  var orders = SC_DATA.orders || [];
  var preQuote = params.quote || "";
  var preOrder = params.order || "";
  return SC.crumbs([{ href: "#sales/returns", label: "Returns" }, { href: "#sales/returns/new", label: "New" }]) +
    SC.pageHead("Raise return / replacement", "From an accepted quotation or its sales order — replacement, repair, credit note, or refund.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    '<div class="field"><label class="req">Quotation</label><select class="select" name="quote" id="retQuote" style="width:100%">' +
    '<option value="">Select accepted quotation</option>' +
    quotes.map(function (q) {
      return '<option value="' + SC.esc(q.id) + '"' + (preQuote === q.id ? " selected" : "") + ">" + SC.esc(q.id + " · " + (q.customer || "")) + "</option>";
    }).join("") + "</select></div>" +
    '<div class="field"><label>Sales order</label><select class="select" name="order" id="retOrder" style="width:100%">' +
    '<option value="">From quotation</option>' +
    orders.map(function (o) {
      return '<option value="' + SC.esc(o.id) + '"' + (preOrder === o.id ? " selected" : "") + ">" + SC.esc(o.id + " · " + (o.customer || "")) + "</option>";
    }).join("") + "</select></div>" +
    SC.selectF("Resolution", "resolution", ["Replacement", "Repair", "Credit Note", "Refund"], "Replacement") +
    SC.field("Quantity", "qty", "1", true) +
    '<div class="field full"><label class="req">Return reason</label><input class="input" name="reason" value=""></div>' +
    SC.field("Condition", "condition", "") +
    '<div class="field full"><label>Notes</label><textarea class="textarea" name="notes"></textarea></div></div>' +
    '<div id="retItemsHost" style="margin-top:12px"></div>' +
    '<div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end"><a class="btn" href="#sales/returns">Cancel</a>' +
    '<button class="btn btn-primary" data-action="save-return">Submit return</button></div></div></div>';
};

SC.pages.returnDetail = function (id) {
  var r = SC.retById(id);
  if (!r) return SC.empty("Return not found");
  var rid = r.numeric_id || r.id;
  var next = String(r.next_action || "");
  var st = String(r.status || "");
  var actions = "";
  if (st === "Under Review" || st === "Open" || next === "approve") {
    actions += '<button class="btn btn-ok" data-action="return-approve" data-id="' + rid + '">Approve</button>';
    actions += '<button class="btn btn-danger" data-action="return-reject" data-id="' + rid + '">Reject</button>';
  }
  if (st === "Approved" || st === "Sent to Customer" || st === "Customer Accepted" || next === "inspect" || next === "receive") {
    actions += '<button class="btn" data-action="return-goods-receive" data-id="' + rid + '">Receive returned goods</button>';
    actions += '<button class="btn" data-action="return-inspect" data-id="' + rid + '">Inspect</button>';
  }
  if (st === "Approved" || next === "send_to_customer") {
    actions += '<button class="btn btn-primary" data-action="return-send" data-id="' + rid + '">Send to customer</button>';
  }
  if (st === "Sent to Customer" || next === "customer_decision") {
    actions += '<button class="btn btn-ok" data-action="return-accept" data-id="' + rid + '">Customer accepted</button>';
    actions += '<button class="btn btn-danger" data-action="return-decline" data-id="' + rid + '">Customer rejected</button>';
  }
  if (next === "issue_credit_note" || st === "Customer Accepted" && (r.resolution === "Credit Note" || r.resolution === "Refund")) {
    actions += '<button class="btn btn-primary" data-action="return-credit" data-id="' + rid + '">Issue credit note</button>';
  }
  if (st === "Credit Note Issued" || next === "verify_credit_note") {
    actions += '<button class="btn" data-action="return-verify-cn" data-id="' + rid + '">Verify credit note</button>';
  }
  if (next === "dispatch_replacement" || (st === "Customer Accepted" && (r.resolution === "Replacement" || r.resolution === "Repair"))) {
    actions += '<button class="btn btn-primary" data-action="return-dispatch" data-id="' + rid + '">Dispatch replacement</button>';
  }
  if (st === "Replacement Dispatched" || next === "receive_replacement") {
    actions += '<button class="btn" data-action="return-receive" data-id="' + rid + '">Mark replacement received</button>';
  }
  if (st === "Credit Note Verified" || st === "Replacement Received" || st === "Customer Rejected" || next === "close") {
    actions += '<button class="btn btn-ok" data-action="return-close" data-id="' + rid + '">Close</button>';
  }
  var eventsHtml = "";
  if (r.events && r.events.length) {
    eventsHtml = "<h3 style=\"margin-top:16px\">Timeline</h3>" +
      SC.table(["Event", "From", "To", "Note", "When"], r.events.map(function (ev) {
        return { cells: [SC.esc(ev.type), SC.esc(ev.from || "—"), SC.esc(ev.to || "—"), SC.esc(ev.note || "—"), SC.esc(ev.at || "")] };
      }));
  }
  var itemsHtml = "";
  if (r.items && r.items.length) {
    itemsHtml = "<h3 style=\"margin-top:16px\">Products on this return</h3>" +
      SC.table(["Product", "Sold", "Asked back", "Replacement qty", "Amount"], r.items.map(function (it) {
        var all = Number(it.sold_qty || 0) > 0 && Number(it.qty || 0) + 0.001 >= Number(it.sold_qty || 0);
        return { cells: [SC.esc(it.product), String(it.sold_qty), String(it.qty) + (all ? " · all" : " · partial"), String(it.replacement_qty || 0), SC.inr(it.amount)] };
      }));
  }
  return SC.crumbs([{ href: "#sales/returns", label: "Returns" }, { href: "#sales/returns/" + id, label: id }]) +
    SC.pageHead(id, r.customer) +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(r.status) + '<span class="chip">' + SC.esc(r.resolution || "") + "</span></div>" +
    '<div class="kv"><dt>Asked on</dt><dd>' + SC.esc(r.asked_on || r.date || "—") + "</dd>" +
    "<dt>Replacement</dt><dd>" + (r.replacement ? "Yes — customer asked for a replacement" : "No") + "</dd>" +
    "<dt>Credit note</dt><dd>" + (r.credit_note_sent ? ("Sent " + SC.esc(r.credit_note_no) + (r.credit_note_amount ? " · " + SC.inr(r.credit_note_amount) : "")) : "Not sent") + "</dd>" +
    "<dt>Goods back</dt><dd>" + SC.esc(r.goods_back || "Not received") + "</dd>" +
    "<dt>Reason</dt><dd>" + SC.esc(r.reason || "—") + "</dd><dt>Condition</dt><dd>" + SC.esc(r.condition || "—") + "</dd>" +
    (r.order ? "<dt>Order</dt><dd><a href=\"#sales/orders/" + SC.esc(r.order) + "\">" + SC.esc(r.order) + "</a></dd>" : "") +
    (r.invoice ? "<dt>Invoice</dt><dd><a href=\"#sales/invoices/" + encodeURIComponent(r.invoice) + "\">" + SC.esc(r.invoice) + "</a></dd>" : "") +
    "</div>" +
    (actions ? '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' + actions + "</div>" : "") +
    itemsHtml + eventsHtml;
};

SC.bindReturnNew = function () {
  var quoteEl = document.getElementById("retQuote");
  var orderEl = document.getElementById("retOrder");
  if (!quoteEl) return;
  function loadSource() {
    var quote = quoteEl.value || "";
    var order = orderEl && orderEl.value ? orderEl.value : "";
    var host = document.getElementById("retItemsHost");
    if (!host) return;
    if (!quote && !order) { host.innerHTML = ""; return; }
    if (!window.SC.api) return;
    var qs = [];
    if (quote) qs.push("quote=" + encodeURIComponent(quote));
    if (order) qs.push("order=" + encodeURIComponent(order));
    SC.api("returns/source?" + qs.join("&")).then(function (data) {
      var items = (data && data.items) || [];
      if (!items.length) {
        host.innerHTML = "";
        return;
      }
      host.innerHTML = "<h3>Items</h3>" + SC.table(["Product", "Sold", "Already returned", "Available", "Return qty"], items.map(function (it) {
        return { cells: [
          SC.esc(it.product),
          String(it.sold_qty),
          String(it.returned_qty),
          String(it.available_qty),
          '<input class="input ret-item-qty" data-key="' + SC.esc(it.key) + '" value="' + (it.available_qty > 0 ? it.available_qty : 0) + '">'
        ]};
      }));
    }).catch(function () {
      host.innerHTML = "";
    });
  }
  quoteEl.addEventListener("change", loadSource);
  if (orderEl) orderEl.addEventListener("change", loadSource);
  loadSource();
};

SC.pages.support = function () {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var tickets = live ? (SC_DATA.tickets || []) : (SC_DATA.tickets || []);
  if (live && !SC.state.loadedLists.tickets && SC.api) {
    return SC.empty("Loading support cases…");
  }
  var rows = tickets.map(function (t) {
    return { cells: [
      '<span class="linkish" data-go="#sales/support/' + t.id + '">' + t.id + "</span>",
      SC.esc(t.customer || "—"), SC.esc(t.issue || t.subject || "—"), SC.statusChip(t.priority || "Medium"),
      SC.esc(t.owner || "—"), SC.statusChip(t.status || "Open"), SC.esc(t.opened || t.date || "—")
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/support", label: "After-Sales Support" }]) +
    SC.pageHead("After-Sales Support", "Post-sale cases linked to customers and orders.", SC.ieButtons({ import: false })) +
    (rows.length ? SC.table(["Case", "Customer", "Issue", "Priority", "Owner", "Status", "Opened"], rows)
      : '<div class="card"><div class="card-b page-sub">No support cases yet.</div></div>');
};

SC.pages.supportDetail = function (id) {
  var t = SC.tixById(id) || (SC_DATA.tickets || []).find(function (x) { return String(x.id) === String(id); });
  if (!t) return SC.empty("Case not found");
  return SC.crumbs([{ href: "#sales/support", label: "Support" }, { href: "#sales/support/" + id, label: id }]) +
    SC.pageHead(id, t.customer || "Support case", '<a class="btn btn-sm" href="' + SC.emailHref({ ticket: t.id, order: t.order || "", customer: t.customerId || "" }) + '">Email</a>') +
    '<div class="meta-row" style="margin-bottom:12px">' + SC.statusChip(t.status) + '<span class="chip">' + SC.esc(t.priority || "Medium") + "</span></div>" +
    '<div class="kv"><dt>Issue</dt><dd>' + SC.esc(t.issue || t.subject) + "</dd><dt>Customer</dt><dd>" + SC.esc(t.customer || "—") +
    (t.customerId ? ' · <a href="#sales/customers/' + t.customerId + '">' + t.customerId + "</a>" : "") + "</dd>" +
    "<dt>Order</dt><dd>" + (t.order ? '<a href="#sales/orders/' + t.order + '">' + t.order + "</a>" : "—") + "</dd>" +
    "<dt>Opened</dt><dd>" + SC.esc(t.opened || "—") + "</dd><dt>Last update</dt><dd>" + SC.esc(t.updated || "—") + "</dd></div>" +
    (t.status !== "Resolved" && t.status !== "Closed"
      ? '<button class="btn btn-primary" style="margin-top:12px" data-action="resolve-tix" data-id="' + t.id + '">Mark resolved</button>'
      : "");
};

SC.measure = function (value, unit) {
  if (value == null || value === "") return "—";
  if (unit === "count") return String(Math.round(Number(value)));
  return SC.inr(value);
};
SC.targetRemaining = function (t) {
  var target = Number(t.target || 0);
  if (target <= 0) return "—";
  var remaining = t.remaining != null ? Number(t.remaining) : Math.max(0, target - Number(t.achieved || 0));
  return SC.measure(remaining, t.unit);
};
SC.targetPct = function (t) {
  var target = Number(t.target || 0);
  if (target <= 0 || t.achievement_pct == null) return "—";
  return String(t.achievement_pct) + "%";
};
SC.pages.targets = function () {
  var rows = SC_DATA.targets.map(function (t) {
    var money = t.unit !== "count";
    return { cells: [t.scope, SC.esc(t.name || "—"), t.period, t.type, SC.measure(t.target, t.unit), SC.measure(t.achieved, t.unit), money ? SC.inr(t.collection || 0) : "—", SC.targetRemaining(t), SC.targetPct(t), SC.statusChip(t.status)] };
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/targets", label: "Targets" }]) +
    SC.pageHead("Targets", "Company · team · individual · territory · product. Won revenue and collections are tracked separately.") +
    SC.table(["Scope", "Name", "Period", "Type", "Target", "Achieved", "Collected", "Remaining", "%", "Status"], rows);
};

SC.pages.forecasts = function () {
  var fc = (SC.state && SC.state.forecasts) || {};
  var row = (fc.items && fc.items[0]) || {};
  var dash = (SC.state && SC.state.dashboard) || {};
  var k = dash.kpis || dash || {};
  var target = row.target != null ? Number(row.target) : (k.sales_target != null ? Number(k.sales_target) : 0);
  var closed = row.closed_won != null ? Number(row.closed_won) : (k.won_revenue != null ? Number(k.won_revenue) : 0);
  var pipeline = row.pipeline != null ? Number(row.pipeline) : (k.open_pipeline != null ? Number(k.open_pipeline) : 0);
  var weighted = row.weighted != null ? Number(row.weighted) : (k.weighted_pipeline != null ? Number(k.weighted_pipeline) : 0);
  var commit = row.commit != null ? Number(row.commit) : weighted;
  var bestCase = row.best_case != null ? Number(row.best_case) : pipeline;
  var bars = [
    { name: "Pipeline", v: pipeline }, { name: "Weighted", v: weighted }, { name: "Best case", v: bestCase },
    { name: "Commit", v: commit }, { name: "Closed won", v: closed }, { name: "Target", v: target }
  ];
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/forecasts", label: "Forecasts" }]) +
    SC.pageHead("Sales Forecast", "Pipeline · best case · commit · closed · weighted") +
    '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("Target", SC.inrL(target)) + SC.kpi("Pipeline", SC.inrL(pipeline)) + SC.kpi("Weighted", SC.inrL(weighted)) + SC.kpi("Closed", SC.inrL(closed)) +
    "</div><div class=\"card\"><div class=\"card-b\">" + SC.barChart(bars, "v", "name") + "</div></div>";
};

SC.pages.performance = function () {
  var perf = (SC.state && SC.state.performance) || {};
  var items = perf.items || [];
  var summary = perf.summary || {};
  if (SC.api && !SC.state.loadedLists.performance) {
    return SC.empty("Loading performance metrics…");
  }
  if (!items.length) {
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/performance", label: "Performance" }]) +
      SC.pageHead("Sales Performance", "Operational metrics by owner") +
      '<div class="card"><div class="card-b page-sub">No performance data yet. Won deals and pipeline activity will appear here.</div></div>';
  }
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/performance", label: "Performance" }]) +
    SC.pageHead("Sales Performance", "Leaderboard · pipeline · collections") +
    '<div class="grid g-4" style="margin-bottom:14px">' +
    SC.kpi("Top performer", summary.top_performer || "—") + SC.kpi("Highest revenue", SC.inrL(summary.highest_revenue || 0)) +
    SC.kpi("Highest win rate", (summary.highest_win_rate != null ? summary.highest_win_rate + "%" : "—")) +
    SC.kpi("Fastest cycle", summary.fastest_cycle ? (summary.fastest_cycle + " d") : "—") + "</div>" +
    SC.table(["Employee", "Role", "Team", "Target", "Won revenue", "Won", "Open pipeline", "Win rate", "Avg deal", "Cycle", "Orders", "Collected", "Customer feedback", "Achievement", "Rank"], items.map(function (r) {
      var ach = r.achievement_pct == null ? "—" : (r.achievement_pct + "%");
      var feedback = r.customer_feedback == null ? "—" : (r.customer_feedback + "/5");
      return { cells: [SC.esc(r.name || "—"), SC.esc(r.role || "—"), SC.esc(r.team || "—"), r.target > 0 ? SC.inr(r.target) : "Not set", SC.inr(r.won_value || 0), String(r.won_deals || 0), SC.inr(r.open_pipeline || 0),
        (r.win_rate != null ? r.win_rate + "%" : "—"), SC.inr(r.avg_deal || 0), (r.avg_cycle_days ? r.avg_cycle_days + " d" : "—"),
        String(r.orders || 0), SC.inr(r.collected || 0), feedback, ach, String(r.rank || "—")] };
    }));
};

SC.pages.approvals = function () {
  if (SC.isExec() && !SC.isAdmin() && !SC.isManager() && !SC.isLead()) return SC.noAccess();
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
  var tab = (h.q && h.q.tab) || "Pending";
  var tabs = ["Pending", "Approved", "Rejected", "Changes Requested"];
  var rows = (SC_DATA.approvals || []).filter(function (a) {
    var st = String(a.status || "");
    if (tab === "Changes Requested") return /change|return|sent back/i.test(st);
    return st.toLowerCase() === tab.toLowerCase();
  }).map(function (a) {
    var pending = String(a.status) === "Pending";
    return { cells: [
      SC.esc(a.request || a.title || "Approval"),
      SC.esc(a.title || a.request || "—"),
      SC.esc(a.customer || "—"),
      a.record ? '<a href="#sales/quotations/' + SC.esc(a.record) + '">' + SC.esc(a.record) + "</a>" : "—",
      SC.esc(a.by || "—"),
      SC.esc(a.level || "—"),
      SC.esc(a.date || "—"),
      SC.statusChip(a.status),
      (pending
        ? '<button class="btn btn-sm btn-ok" data-action="approve" data-id="' + a.id + '">Approve</button> <button class="btn btn-sm btn-danger" data-action="reject" data-id="' + a.id + '">Reject</button> <button class="btn btn-sm" data-action="send-back" data-id="' + a.id + '">Request changes</button> '
        : "") +
      '<button class="btn btn-sm" data-action="ops-task-new" data-entity="quotation" data-id="' + SC.esc(String(a.entity_id || a.numeric_id || "")) + '" data-label="' + SC.esc(a.record || a.title || "") + '">Assign task</button>'
    ]};
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/approvals", label: "Approvals" }]) +
    SC.pageHead("Approvals", "Quote discount, margin, credit, contract and special terms.", SC.ieButtons({ import: false })) +
    '<div class="tabs">' + tabs.map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#sales/approvals?tab=' + encodeURIComponent(t) + '">' + t + "</a>";
    }).join("") + "</div>" +
    (rows.length ? SC.table(["Type", "Request", "Customer", "Quote / deal", "Requested by", "Step", "Requested", "Status", ""], rows)
      : '<div class="card"><div class="card-b page-sub">No ' + SC.esc(tab.toLowerCase()) + " approval requests.</div></div>");
};

SC.reportApiType = function (id) {
  var map = {
    inquiry: "inquiries", opportunity: "pipeline", pipeline: "pipeline", "won-lost": "pipeline",
    quotation: "quotations", "quote-conv": "quotations", order: "orders",
    invoice: "collections", outstanding: "collections", payment: "collections",
    customer: "performance", target: "performance", forecast: "performance",
    salesperson: "performance", product: "orders", territory: "pipeline", return: "orders"
  };
  return map[id] || "pipeline";
};

SC.pages.salesReports = function (id) {
  var list = [
    ["inquiry", "Sales Inquiry Report"], ["opportunity", "Opportunity Report"], ["pipeline", "Pipeline Report"],
    ["quotation", "Quotation Report"], ["quote-conv", "Quotation Conversion Report"], ["won-lost", "Won/Lost Report"],
    ["order", "Sales Order Report"], ["invoice", "Invoice Report"], ["payment", "Payment Collection Report"],
    ["outstanding", "Outstanding Payment Report"], ["product", "Product Sales Report"], ["customer", "Customer Sales Report"],
    ["territory", "Territory Sales Report"], ["salesperson", "Salesperson Performance Report"],
    ["target", "Target vs Achievement Report"], ["forecast", "Forecast Report"], ["return", "Return Report"]
  ];
  if (!id) {
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/reports", label: "Reports" }]) +
      SC.pageHead("Reports", "Live Sales data from the database. Export uses the Sales reports API.") +
      '<div class="grid g-3">' + list.map(function (r) {
        return '<a class="card clickable" href="#sales/reports/' + r[0] + '" style="padding:14px"><strong>' + r[1] + "</strong></a>";
      }).join("") + "</div>";
  }
  var title = (list.find(function (r) { return r[0] === id; }) || [id, id])[1];
  if (window.SC.api && SC.state.reportKey !== id) {
    SC.state.reportKey = id;
    SC.state.reportBundle = null;
    SC.api("reports").then(function (data) {
      SC.state.reportBundle = data || {};
      if (typeof SC.route === "function") SC.route();
    }).catch(function () { SC.state.reportBundle = {}; });
  }
  var live = typeof SC.reportTable === "function" ? SC.reportTable(id) : null;
  return SC.crumbs([{ href: "#sales/reports", label: "Reports" }, { href: "#sales/reports/" + id, label: title }]) +
    SC.pageHead(title, "Filtered from live Sales records · CSV export via API") +
    SC.filtersBar() +
    '<div class="toolbar">' +
    '<button class="btn btn-sm" data-action="export">Export CSV</button></div>' +
    (live && live.rows && live.rows.length
      ? SC.table(live.cols, live.rows) + SC.pager(live.rows.length, live.rows.length)
      : '<div class="card"><div class="card-b"><p class="page-sub" style="margin:0 0 8px">No records yet for this report.</p>' +
        '<p class="page-sub" style="margin:0">Data appears after opportunities, quotations, orders or invoices are created in Sales.</p></div></div>');
};

SC.reportTable = function (id) {
  if (id === "inquiry") {
    return { cols: ["Inquiry", "Company", "Contact", "Email", "Status"], rows: (SC_DATA.inquiries || []).map(function (i) {
      return { cells: [i.id, SC.esc(i.company), SC.esc(i.contact), SC.esc(i.email || ""), SC.statusChip(i.status)] };
    }) };
  }
  if (id === "opportunity" || id === "pipeline" || id === "won-lost") {
    var opps = SC_DATA.opportunities || [];
    if (id === "won-lost") opps = opps.filter(function (o) { return o.stage === "Won" || o.stage === "Lost"; });
    return { cols: ["Opportunity", "Buyer", "Value", "Stage", "Owner"], rows: opps.map(function (o) {
      return { cells: [o.id, SC.esc(o.company || o.customer), SC.inr(o.amount), SC.statusChip(o.stage), SC.esc(o.owner)] };
    }) };
  }
  if (id === "quotation" || id === "quote-conv") {
    return { cols: ["Quote", "Customer", "Total", "Status", "Email"], rows: (SC_DATA.quotes || []).map(function (q) {
      return { cells: [q.id, SC.esc(q.customer), SC.inr(q.total), SC.statusChip(q.status), SC.esc(q.email || "")] };
    }) };
  }
  if (id === "order") {
    return { cols: ["Order", "Customer", "Value", "Status"], rows: (SC_DATA.orders || []).map(function (o) {
      return { cells: [o.id, SC.esc(o.customer), SC.inr(o.value), SC.statusChip(o.status)] };
    }) };
  }
  if (id === "invoice" || id === "outstanding") {
    var inv = SC_DATA.invoices || [];
    if (id === "outstanding") inv = inv.filter(function (i) { return Number(i.outstanding) > 0; });
    return { cols: ["Invoice", "Customer", "Amount", "Outstanding", "Status"], rows: inv.map(function (i) {
      return { cells: [i.id, SC.esc(i.customer), SC.inr(i.amount), SC.inr(i.outstanding), SC.statusChip(i.status)] };
    }) };
  }
  if (id === "payment") {
    return { cols: ["Payment", "Customer", "Amount", "Date"], rows: (SC_DATA.payments || []).map(function (p) {
      return { cells: [p.id, SC.esc(p.customer), SC.inr(p.amount), p.date] };
    }) };
  }
  if (id === "customer") {
    return { cols: ["Customer", "Email", "Phone", "Owner"], rows: (SC_DATA.customers || []).map(function (c) {
      return { cells: [SC.esc(c.name), SC.esc(c.email || ""), SC.esc(c.phone || ""), SC.esc(c.owner)] };
    }) };
  }
  if (id === "target" || id === "forecast") {
    return { cols: ["Scope", "Name", "Target", "Achieved", "Status"], rows: (SC_DATA.targets || []).map(function (t) {
      return { cells: [t.scope, SC.esc(t.name), SC.inr(t.target), SC.inr(t.achieved), SC.statusChip(t.status)] };
    }) };
  }
  return { cols: ["Record"], rows: [] };
};

SC.defaultSalesSettings = function () {
  var types = (SC_DATA.salesTypes || []).slice();
  var enabled = {};
  types.forEach(function (t) { enabled[t] = true; });
  var taxes = (SC_DATA.taxes || []).map(function (t) {
    var m = String(t).match(/(\d+(?:\.\d+)?)/);
    return { name: t, rate: m ? Number(m[1]) : 0, enabled: true };
  });
  return {
    enabledTypes: enabled,
    customTypes: [],
    pipelines: JSON.parse(JSON.stringify(SC_DATA.pipelines || {})),
    opportunity: {
      requireProduct: true,
      requireCloseDate: true,
      requireSource: false,
      defaultProb: 20,
      autoCreateCustomerOnWon: true,
      allowLostReopen: true,
      staleDays: 14
    },
    numbering: {
      inquiry: { prefix: "INQ", year: true, digits: 4 },
      opportunity: { prefix: "OPP", year: true, digits: 4 },
      quote: { prefix: "QT", year: true, digits: 4 },
      order: { prefix: "SO", year: true, digits: 3 },
      invoice: { prefix: "INV", year: true, digits: 5 },
      payment: { prefix: "PAY", year: true, digits: 4 },
      return: { prefix: "CN", year: true, digits: 4 }
    },
    taxes: taxes,
    currencies: (SC_DATA.currencies || ["INR"]).slice(),
    baseCurrency: "INR",
    priceBooks: JSON.parse(JSON.stringify(SC_DATA.priceBooks || [])),
    discounts: {
      maxWithoutApproval: 10,
      maxWithApproval: 25,
      stackable: false,
      rules: [
        { name: "Standard max", maxPct: 10, needsApproval: false },
        { name: "Manager override", maxPct: 20, needsApproval: true },
        { name: "Director override", maxPct: 25, needsApproval: true }
      ]
    },
    approvals: {
      quoteDiscountAbove: 10,
      orderValueAbove: 500000,
      requireManager: true,
      autoEscalateHours: 24,
      rules: [
        { name: "Quote discount > 10%", trigger: "discount_pct", threshold: 10, approver: "Sales Manager" },
        { name: "Order value > ₹5L", trigger: "order_value", threshold: 500000, approver: "Sales Head" }
      ]
    },
    paymentTerms: (SC_DATA.paymentTerms || []).slice(),
    deliveryTerms: (SC_DATA.deliveryTerms || []).slice(),
    territories: ["West", "North", "South", "East", "Central", "Export"],
    teams: ["Team A", "Team B", "Enterprise", "Support"],
    targets: JSON.parse(JSON.stringify(SC_DATA.targets || [])),
    notify: {
      emailQuoteSent: true,
      emailQuoteAccepted: true,
      emailOrderConfirmed: true,
      emailPaymentReceived: true,
      bellApprovals: true,
      bellOverdueActivities: true,
      dailyDigest: false
    },
    fieldTracking: {
      display: {
        refreshMs: 30000,
        gapSeconds: 300,
        showEmployeeMarkers: true,
        showRoutes: true,
        showCustomerVisits: true,
        showFreshness: true,
        showTrackingStatus: true,
        showStopMarkers: false
      },
      stationary: {
        desired: "enabled",
        monitoring: "inactive",
        thresholdMinutes: 10,
        radiusMeters: 100,
        maxAccuracyMeters: 50,
        gpsFreshnessSeconds: 120,
        minimumValidSamples: 3,
        cooldownMinutes: 30,
        notifyManager: true,
        excludeApprovedVisits: false,
        excludeApprovedBreaks: false,
        excludeOffDuty: false,
        staleIsNotStationary: true,
        acknowledgementDesired: true
      }
    }
  };
};

SC.loadSalesSettings = function () {
  var base = SC.defaultSalesSettings();
  var saved = (SC.state && SC.state.salesSettingsDb) || null;
  if (saved && typeof saved === "object") {
    Object.keys(saved).forEach(function (k) {
      if (saved[k] !== undefined) base[k] = saved[k];
    });
  }
  var snapshot;
  try {
    snapshot = JSON.parse(JSON.stringify(base));
  } catch (e) {
    snapshot = base;
  }
  if (Array.isArray(snapshot.targets)) {
    snapshot.targets.forEach(function (t) {
      if (t && String(t.scope).toLowerCase() === "company") t.target = 10000000;
    });
  }
  return snapshot;
};

SC.persistSalesSettings = function (cfg, tab) {
  cfg = cfg || SC.loadSalesSettings();
  if (!tab || !window.SC.api) {
    return Promise.reject(new Error("Open Sales from eFactor to save settings."));
  }
  return SC.api("settings", { method: "POST", body: { tab: tab, settings: cfg } }).then(function (data) {
    var saved = data || cfg;
    SC.state.salesSettingsDb = saved;
    SC.state.salesSettingsLoaded = true;
    SC.applySalesSettings(saved);
    return saved;
  });
};

SC.applySalesSettings = function (cfg) {
  cfg = cfg || SC.loadSalesSettings();
  var enabled = cfg.enabledTypes || {};
  var list = Object.keys(enabled).filter(function (k) { return enabled[k] && k !== "All Sales"; });
  (cfg.customTypes || []).forEach(function (t) {
    if (t && list.indexOf(t) < 0) list.push(t);
  });
  list = ["All Sales"].concat(list);
  if (list.length === 1 && Array.isArray(SC_DATA.salesTypes) && SC_DATA.salesTypes.length) {
    list = SC_DATA.salesTypes.slice();
    if (list.indexOf("All Sales") < 0) list.unshift("All Sales");
  }
  SC_DATA.salesTypes = list;
  if (cfg.pipelines) SC_DATA.pipelines = cfg.pipelines;
  if (cfg.taxes) SC_DATA.taxes = cfg.taxes.filter(function (t) { return t.enabled !== false; }).map(function (t) { return t.name || (t.rate + "%"); });
  if (cfg.currencies) SC_DATA.currencies = cfg.currencies.slice();
  if (cfg.paymentTerms) SC_DATA.paymentTerms = cfg.paymentTerms.slice();
  if (cfg.deliveryTerms) SC_DATA.deliveryTerms = cfg.deliveryTerms.slice();
  if (cfg.priceBooks && cfg.priceBooks.length) SC_DATA.priceBooks = cfg.priceBooks.slice();
  if (cfg.targets && cfg.targets.length) SC_DATA.targets = cfg.targets.slice();
  SC.state.salesSettings = cfg;
  var pipeKey = SC.state.salesType;
  if (!pipeKey || pipeKey === "All Sales") pipeKey = cfg.defaultType || "B2B Sales";
  if (cfg.pipelines && cfg.pipelines[pipeKey] && cfg.pipelines[pipeKey].length) {
    SC.state.dealPipelineStages = cfg.pipelines[pipeKey].slice();
  }
};

SC.settingsListEditor = function (items, opts) {
  opts = opts || {};
  var key = opts.key || "item";
  var placeholder = opts.placeholder || "New item";
  var html = '<div class="settings-list" data-settings-list="' + key + '">';
  (items || []).forEach(function (item, idx) {
    var val = typeof item === "string" ? item : (item.name || "");
    html += '<div class="settings-row" data-idx="' + idx + '">' +
      '<input class="input grow" data-settings-field="name" value="' + SC.esc(val) + '" placeholder="' + SC.esc(placeholder) + '">' +
      '<button type="button" class="btn btn-sm" data-action="settings-remove-row" title="Remove"><i data-lucide="trash-2"></i></button>' +
      "</div>";
  });
  html += "</div>" +
    '<div class="toolbar" style="margin-top:10px">' +
    '<button type="button" class="btn btn-sm" data-action="settings-add-row" data-list="' + key + '" data-placeholder="' + SC.esc(placeholder) + '"><i data-lucide="plus"></i> Add</button>' +
    "</div>";
  return html;
};

SC.settingsTypeToggles = function (cfg) {
  var all = (SC_DATA.salesTypes || []).slice();
  (cfg.customTypes || []).forEach(function (t) { if (all.indexOf(t) < 0) all.push(t); });
  Object.keys(cfg.enabledTypes || {}).forEach(function (t) { if (all.indexOf(t) < 0) all.push(t); });
  var html = '<div class="settings-type-grid">';
  all.forEach(function (t) {
    var on = cfg.enabledTypes[t] !== false;
    html += '<label class="settings-check">' +
      '<input type="checkbox" data-settings-type="' + SC.esc(t) + '"' + (on ? " checked" : "") + ">" +
      "<span>" + SC.esc(t) + "</span></label>";
  });
  html += "</div>" +
    '<div class="toolbar" style="margin-top:12px;gap:8px;display:flex;flex-wrap:wrap;align-items:center">' +
    '<input class="input grow" id="newSalesType" placeholder="Add custom sales type (e.g. Partner Sales)">' +
    '<button type="button" class="btn btn-sm" data-action="settings-add-type"><i data-lucide="plus"></i> Add type</button>' +
    "</div>";
  return html;
};

SC.settingsPipelineEditor = function (cfg) {
  var keys = Object.keys(cfg.pipelines || {});
  var active = SC.state.settingsPipelineKey || keys[0] || "All Sales";
  if (keys.indexOf(active) < 0) active = keys[0] || "All Sales";
  SC.state.settingsPipelineKey = active;
  var stages = (cfg.pipelines[active] || []).slice();
  var html = '<div class="toolbar" style="margin-bottom:12px">' +
    '<label class="page-sub" style="margin-right:8px">Sales type pipeline</label>' +
    '<select class="select" id="pipelineTypeSelect" data-action-change="settings-pipeline-type">' +
    keys.map(function (k) {
      return '<option value="' + SC.esc(k) + '"' + (k === active ? " selected" : "") + ">" + SC.esc(k) + "</option>";
    }).join("") + "</select></div>";
  html += '<div class="settings-list" data-settings-list="pipelineStages">';
  stages.forEach(function (s, idx) {
    html += '<div class="settings-row" data-idx="' + idx + '">' +
      '<span class="page-sub" style="min-width:24px">' + (idx + 1) + "</span>" +
      '<input class="input grow" data-settings-field="name" value="' + SC.esc(s) + '">' +
      '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>' +
      "</div>";
  });
  html += "</div>" +
    '<div class="toolbar" style="margin-top:10px">' +
    '<button type="button" class="btn btn-sm" data-action="settings-add-row" data-list="pipelineStages" data-placeholder="New stage"><i data-lucide="plus"></i> Add stage</button>' +
    "</div>";
  return html;
};

SC.settingsNumberingEditor = function (cfg) {
  var map = [
    ["inquiry", "Inquiry"], ["opportunity", "Opportunity"], ["quote", "Quotation"],
    ["order", "Sales Order"], ["invoice", "Invoice"], ["payment", "Payment"], ["return", "Return / CN"]
  ];
  var html = '<div class="settings-num-grid">';
  map.forEach(function (row) {
    var key = row[0];
    var n = cfg.numbering[key] || { prefix: key.toUpperCase(), year: true, digits: 4 };
    var sample = n.prefix + (n.year ? "-2026-" : "-") + Array(Math.max(1, Number(n.digits) || 4) + 1).join("0").slice(1);
    html += '<div class="card" style="padding:12px">' +
      "<strong>" + row[1] + "</strong>" +
      '<div class="form-grid" style="margin-top:8px">' +
      '<div class="field"><label>Prefix</label><input class="input" data-num-key="' + key + '" data-num-field="prefix" value="' + SC.esc(n.prefix) + '"></div>' +
      '<div class="field"><label>Digits</label><input class="input" type="number" min="2" max="8" data-num-key="' + key + '" data-num-field="digits" value="' + SC.esc(String(n.digits)) + '"></div>' +
      '<div class="field"><label>Include year</label><label class="settings-check"><input type="checkbox" data-num-key="' + key + '" data-num-field="year"' + (n.year ? " checked" : "") + "> Yes</label></div>" +
      '<div class="field"><label>Sample</label><div class="page-sub" data-num-sample="' + key + '">' + SC.esc(sample) + "</div></div>" +
      "</div></div>";
  });
  html += "</div>";
  return html;
};

SC.settingsTaxEditor = function (cfg) {
  var html = '<div class="settings-list" data-settings-list="taxes">';
  (cfg.taxes || []).forEach(function (t, idx) {
    html += '<div class="settings-row" data-idx="' + idx + '">' +
      '<label class="settings-check"><input type="checkbox" data-settings-field="enabled"' + (t.enabled !== false ? " checked" : "") + "></label>" +
      '<input class="input grow" data-settings-field="name" value="' + SC.esc(t.name || "") + '" placeholder="Tax name">' +
      '<input class="input" style="width:100px" type="number" step="0.01" data-settings-field="rate" value="' + SC.esc(String(t.rate || 0)) + '" placeholder="%">' +
      '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>' +
      "</div>";
  });
  html += "</div>" +
    '<div class="toolbar" style="margin-top:10px">' +
    '<button type="button" class="btn btn-sm" data-action="settings-add-tax"><i data-lucide="plus"></i> Add tax</button></div>' +
    '<div class="form-grid" style="margin-top:16px">' +
    '<div class="field"><label>Base currency</label><select class="select" id="baseCurrency" style="width:100%">' +
    (cfg.currencies || []).map(function (c) {
      return '<option' + (c === cfg.baseCurrency ? " selected" : "") + ">" + SC.esc(c) + "</option>";
    }).join("") + "</select></div>" +
    '<div class="field full"><label>Currencies</label>' + SC.settingsListEditor(cfg.currencies || [], { key: "currencies", placeholder: "Currency code" }) + "</div>" +
    "</div>";
  return html;
};

SC.settingsTargetsEditor = function (cfg) {
  var html = '<div class="settings-list" data-settings-list="targets">';
  (cfg.targets || []).forEach(function (t, idx) {
    html += '<div class="settings-row settings-row-wrap" data-idx="' + idx + '">' +
      '<select class="select" data-settings-field="scope">' +
      ["Company", "Team", "Employee", "Territory", "Product"].map(function (s) {
        return '<option' + (t.scope === s ? " selected" : "") + ">" + s + "</option>";
      }).join("") + "</select>" +
      '<input class="input grow" data-settings-field="name" value="' + SC.esc(t.name || "") + '" placeholder="Name">' +
      '<input class="input" style="width:130px" type="number" data-settings-field="target" value="' + SC.esc(String(t.target || 0)) + '" placeholder="Target">' +
      '<select class="select" data-settings-field="period">' +
      ["Monthly", "Quarterly", "Yearly"].map(function (p) {
        return '<option' + (t.period === p ? " selected" : "") + ">" + p + "</option>";
      }).join("") + "</select>" +
      '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>' +
      "</div>";
  });
  html += "</div>" +
    '<p class="page-sub" style="margin-top:8px">Company target is fixed at ₹1 Cr for the Sales dashboard KPI.</p>' +
    '<div class="toolbar" style="margin-top:10px">' +
    '<button type="button" class="btn btn-sm" data-action="settings-add-target"><i data-lucide="plus"></i> Add target</button></div>';
  return html;
};

SC.collectSalesSettingsFromDom = function (tab, cfg) {
  cfg = cfg || SC.loadSalesSettings();
  if (tab === "types") {
    cfg.enabledTypes = cfg.enabledTypes || {};
    document.querySelectorAll("[data-settings-type]").forEach(function (el) {
      cfg.enabledTypes[el.getAttribute("data-settings-type")] = !!el.checked;
    });
  }
  if (tab === "pipeline") {
    var key = SC.state.settingsPipelineKey || "All Sales";
    var stages = [];
    document.querySelectorAll('[data-settings-list="pipelineStages"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim();
      if (v) stages.push(v);
    });
    cfg.pipelines = cfg.pipelines || {};
    cfg.pipelines[key] = stages;
  }
  if (tab === "opportunity") {
    cfg.opportunity = cfg.opportunity || {};
    ["requireProduct", "requireCloseDate", "requireSource", "autoCreateCustomerOnWon", "allowLostReopen"].forEach(function (k) {
      var el = document.getElementById("opp_" + k);
      if (el) cfg.opportunity[k] = !!el.checked;
    });
    var prob = document.getElementById("opp_defaultProb");
    var stale = document.getElementById("opp_staleDays");
    if (prob) cfg.opportunity.defaultProb = Number(prob.value || 20);
    if (stale) cfg.opportunity.staleDays = Number(stale.value || 14);
  }
  if (tab === "numbering") {
    cfg.numbering = cfg.numbering || {};
    document.querySelectorAll("[data-num-key]").forEach(function (el) {
      var key = el.getAttribute("data-num-key");
      var field = el.getAttribute("data-num-field");
      cfg.numbering[key] = cfg.numbering[key] || {};
      if (field === "year") cfg.numbering[key].year = !!el.checked;
      else if (field === "digits") cfg.numbering[key].digits = Number(el.value || 4);
      else cfg.numbering[key][field] = String(el.value || "").trim();
    });
  }
  if (tab === "taxes") {
    cfg.taxes = [];
    document.querySelectorAll('[data-settings-list="taxes"] .settings-row').forEach(function (row) {
      var name = (row.querySelector('[data-settings-field="name"]') || {}).value || "";
      var rate = Number((row.querySelector('[data-settings-field="rate"]') || {}).value || 0);
      var enabled = !!(row.querySelector('[data-settings-field="enabled"]') || {}).checked;
      name = String(name).trim();
      if (name) cfg.taxes.push({ name: name, rate: rate, enabled: enabled });
    });
    cfg.currencies = [];
    document.querySelectorAll('[data-settings-list="currencies"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim().toUpperCase();
      if (v) cfg.currencies.push(v);
    });
    var base = document.getElementById("baseCurrency");
    if (base) cfg.baseCurrency = base.value;
  }
  if (tab === "price") {
    cfg.priceBooks = [];
    document.querySelectorAll('[data-settings-list="priceBooks"] .settings-row').forEach(function (row) {
      cfg.priceBooks.push({
        id: (row.querySelector('[data-settings-field="id"]') || {}).value || ("PB-" + (cfg.priceBooks.length + 1)),
        name: String((row.querySelector('[data-settings-field="name"]') || {}).value || "").trim(),
        currency: String((row.querySelector('[data-settings-field="currency"]') || {}).value || "INR").trim(),
        status: String((row.querySelector('[data-settings-field="status"]') || {}).value || "Active").trim(),
        from: String((row.querySelector('[data-settings-field="from"]') || {}).value || "").trim(),
        until: String((row.querySelector('[data-settings-field="until"]') || {}).value || "").trim(),
        skus: Number((row.querySelector('[data-settings-field="skus"]') || {}).value || 0)
      });
    });
    cfg.priceBooks = cfg.priceBooks.filter(function (p) { return p.name; });
  }
  if (tab === "discount") {
    cfg.discounts = cfg.discounts || {};
    cfg.discounts.maxWithoutApproval = Number((document.getElementById("disc_maxNoAppr") || {}).value || 10);
    cfg.discounts.maxWithApproval = Number((document.getElementById("disc_maxAppr") || {}).value || 25);
    cfg.discounts.stackable = !!(document.getElementById("disc_stackable") || {}).checked;
    cfg.discounts.rules = [];
    document.querySelectorAll('[data-settings-list="discountRules"] .settings-row').forEach(function (row) {
      var name = String((row.querySelector('[data-settings-field="name"]') || {}).value || "").trim();
      if (!name) return;
      cfg.discounts.rules.push({
        name: name,
        maxPct: Number((row.querySelector('[data-settings-field="maxPct"]') || {}).value || 0),
        needsApproval: !!(row.querySelector('[data-settings-field="needsApproval"]') || {}).checked
      });
    });
  }
  if (tab === "approval") {
    cfg.approvals = cfg.approvals || {};
    cfg.approvals.quoteDiscountAbove = Number((document.getElementById("appr_disc") || {}).value || 10);
    cfg.approvals.orderValueAbove = Number((document.getElementById("appr_order") || {}).value || 500000);
    cfg.approvals.requireManager = !!(document.getElementById("appr_manager") || {}).checked;
    cfg.approvals.autoEscalateHours = Number((document.getElementById("appr_escalate") || {}).value || 24);
    cfg.approvals.rules = [];
    document.querySelectorAll('[data-settings-list="approvalRules"] .settings-row').forEach(function (row) {
      var name = String((row.querySelector('[data-settings-field="name"]') || {}).value || "").trim();
      if (!name) return;
      cfg.approvals.rules.push({
        name: name,
        trigger: String((row.querySelector('[data-settings-field="trigger"]') || {}).value || "discount_pct"),
        threshold: Number((row.querySelector('[data-settings-field="threshold"]') || {}).value || 0),
        approver: String((row.querySelector('[data-settings-field="approver"]') || {}).value || "").trim()
      });
    });
  }
  if (tab === "terms") {
    cfg.paymentTerms = [];
    document.querySelectorAll('[data-settings-list="paymentTerms"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim();
      if (v) cfg.paymentTerms.push(v);
    });
    cfg.deliveryTerms = [];
    document.querySelectorAll('[data-settings-list="deliveryTerms"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim();
      if (v) cfg.deliveryTerms.push(v);
    });
  }
  if (tab === "org") {
    cfg.territories = [];
    document.querySelectorAll('[data-settings-list="territories"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim();
      if (v) cfg.territories.push(v);
    });
    cfg.teams = [];
    document.querySelectorAll('[data-settings-list="teams"] .settings-row [data-settings-field="name"]').forEach(function (el) {
      var v = String(el.value || "").trim();
      if (v) cfg.teams.push(v);
    });
  }
  if (tab === "targets") {
    cfg.targets = [];
    document.querySelectorAll('[data-settings-list="targets"] .settings-row').forEach(function (row) {
      var scope = String((row.querySelector('[data-settings-field="scope"]') || {}).value || "Team");
      var name = String((row.querySelector('[data-settings-field="name"]') || {}).value || "").trim();
      var target = Number((row.querySelector('[data-settings-field="target"]') || {}).value || 0);
      var period = String((row.querySelector('[data-settings-field="period"]') || {}).value || "Monthly");
      if (!name) return;
      if (scope === "Company") target = 10000000;
      cfg.targets.push({
        scope: scope, name: name, target: target, achieved: 0, collection: 0,
        period: period, type: "Revenue", status: "On Track"
      });
    });
  }
  if (tab === "notify") {
    cfg.notify = cfg.notify || {};
    document.querySelectorAll("[data-notify-key]").forEach(function (el) {
      cfg.notify[el.getAttribute("data-notify-key")] = !!el.checked;
    });
  }
  if (tab === "field-tracking") {
    var display = (cfg.fieldTracking && cfg.fieldTracking.display) || {};
    var draft = (cfg.fieldTracking && cfg.fieldTracking.stationary) || {};
    cfg.fieldTracking = {
      display: {
        refreshMs: Number((document.getElementById("ft_refresh") || {}).value || display.refreshMs || 30000),
        gapSeconds: Number((document.getElementById("ft_gap") || {}).value || display.gapSeconds || 300),
        showEmployeeMarkers: !!((document.getElementById("ft_markers") || {}).checked),
        showRoutes: !!((document.getElementById("ft_routes") || {}).checked),
        showCustomerVisits: !!((document.getElementById("ft_visits") || {}).checked),
        showFreshness: !!((document.getElementById("ft_fresh") || {}).checked),
        showTrackingStatus: !!((document.getElementById("ft_status") || {}).checked),
        showStopMarkers: false
      },
      stationary: {
        desired: ((document.getElementById("ft_desired") || {}).checked) ? "enabled" : "disabled",
        monitoring: "inactive",
        thresholdMinutes: Number((document.getElementById("ft_threshold") || {}).value || draft.thresholdMinutes || 10),
        radiusMeters: Number((document.getElementById("ft_radius") || {}).value || draft.radiusMeters || 100),
        maxAccuracyMeters: Number((document.getElementById("ft_accuracy") || {}).value || draft.maxAccuracyMeters || 50),
        gpsFreshnessSeconds: Number((document.getElementById("ft_freshness") || {}).value || draft.gpsFreshnessSeconds || 120),
        minimumValidSamples: Number((document.getElementById("ft_samples") || {}).value || draft.minimumValidSamples || 3),
        cooldownMinutes: Number((document.getElementById("ft_cooldown") || {}).value || draft.cooldownMinutes || 30),
        notifyManager: !!((document.getElementById("ft_notify") || {}).checked),
        excludeApprovedVisits: false,
        excludeApprovedBreaks: false,
        excludeOffDuty: false,
        staleIsNotStationary: true,
        acknowledgementDesired: !!((document.getElementById("ft_ack") || {}).checked)
      }
    };
  }
  return cfg;
};

SC.pages.salesSettings = function (tab) {
  tab = tab || "types";
  if (tab === "templates" || tab === "import" || tab === "data-import") {
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/settings", label: "Sales Settings" }]) +
      SC.pageHead("Bulk import moved", "CSV and Excel import is an operational action on each module, not a Settings tab.") +
      '<div class="card"><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Download the template and import from the module list:</p>' +
      '<div class="toolbar" style="display:flex;flex-wrap:wrap;gap:8px">' +
      '<a class="btn btn-primary" href="#sales/inquiries">Inquiries</a>' +
      '<a class="btn" href="#sales/opportunities">Deals</a>' +
      '<a class="btn" href="#sales/customers">Customers</a>' +
      '<a class="btn" href="#sales/products">Products</a>' +
      '<a class="btn" href="#sales/settings?tab=studio">Document studio</a>' +
      "</div></div></div>";
  }
  if (window.SC.api && !(SC.state && SC.state.salesSettingsLoaded) && !SC.state._salesSettingsLoading) {
    SC.state._salesSettingsLoading = true;
    SC.api("settings").then(function (data) {
      SC.state._salesSettingsLoading = false;
      SC.state.salesSettingsLoaded = true;
      SC.state.salesSettingsDb = data || {};
      if (typeof SC.applySalesSettings === "function") SC.applySalesSettings(data || {});
      if (typeof SC.route === "function") SC.route();
    }).catch(function (err) {
      SC.state._salesSettingsLoading = false;
      SC.state.salesSettingsLoaded = true;
      if (SC.toast) SC.toast((err && err.message) || "Unable to load Sales settings.", true);
    });
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/settings", label: "Sales Settings" }]) +
      SC.pageHead("Sales Settings", "Loading company settings…") +
      '<div class="card"><div class="card-b page-sub">Loading from the database.</div></div>';
  }
  SC.applySalesSettings(SC.loadSalesSettings());
  var cfg = SC.loadSalesSettings();
  SC.state.salesSettings = cfg;

  var tabs = [
    ["appearance", "Appearance"], ["types", "Sales types"], ["pipeline", "Pipeline stages"],
    ["opportunity", "Opportunities"], ["numbering", "Numbering"], ["taxes", "Taxes & currency"],
    ["price", "Price books"], ["discount", "Discount rules"], ["approval", "Approval rules"],
    ["terms", "Payment & delivery"], ["org", "Territories & teams"], ["targets", "Targets"],
    ["roles", "Roles"], ["notify", "Notifications"], ["field-tracking", "Field Tracking"],
    ["studio", "Document studio"], ["emails", "Email"], ["rules", "Business Rules"]
  ];

  var body = "";
  var saveBtn = '<div class="toolbar" style="margin-top:14px"><button type="button" class="btn btn-primary" data-action="save-settings" data-tab="' + tab + '"><i data-lucide="save"></i> Save ' + (tabs.find(function (t) { return t[0] === tab; }) || [tab, tab])[1] + "</button></div>";

  if (tab === "documents" || tab === "layouts" || tab === "studio") {
    var studioPanel = (typeof SC.parseHash === "function" && SC.parseHash().q && SC.parseHash().q.panel) || (tab === "documents" ? "fields" : (tab === "layouts" ? "gallery" : "gallery"));
    body = SC.salesStudioHtml(studioPanel);
    saveBtn = "";
  } else if (tab === "emails") {
    body = SC.emailStudioHtml();
    saveBtn = "";
  } else if (tab === "documents-legacy-unused") {
    var docFocus = (typeof SC.parseHash === "function" && SC.parseHash().q && SC.parseHash().q.doc) || "";
    SC.ensureDocFieldAdmin();
    var packs = SC.state.docFieldAdmin || {};
    var labels = { quote: "Quotations", proforma: "Proforma invoice", invoice: "Invoices" };
    var layoutNote = '<div class="card" style="margin-bottom:12px"><div class="card-h">Fields on the document</div><div class="card-b"><p class="page-sub" style="margin-top:0">Add extra quotation / proforma / invoice fields here. Use type Photo or PDF to let the team attach a file. Tick PDF if it should print. The wallpaper-style layouts and live preview are on <a href="#sales/settings?tab=layouts&doc=' + SC.esc(docFocus || "quote") + '">Document styles</a>.</p></div></div>';
    var types = ["text", "textarea", "number", "currency", "percentage", "date", "dropdown", "multi-select", "checkbox", "phone", "email", "photo", "pdf"];
    var docOrder = ["quote", "proforma", "invoice"];
    if (labels[docFocus]) docOrder = [docFocus].concat(docOrder.filter(function (entity) { return entity !== docFocus; }));
    body = layoutNote + docOrder.map(function (entity) {
      var pack = packs[entity] || { loading: true, items: [] };
      var rows = (pack.items || []).map(function (f) {
        var flags = ["show_on_form", "show_on_detail", "show_on_pdf", "show_to_customer", "internal_only"].filter(function (k) { return f[k]; }).join(", ");
        return { cells: [SC.esc(f.label), SC.esc(f.field_key), SC.esc(f.data_type), f.required ? "Yes" : "No", f.active ? "Active" : "Off", SC.esc(flags || "—"), f.active ? '<button type="button" class="btn btn-sm" data-action="doc-field-off" data-entity="' + entity + '" data-id="' + f.id + '">Turn off</button>' : "—"] };
      });
      var typeOpts = types.map(function (t) { return '<option value="' + t + '">' + t + "</option>"; }).join("");
      return '<div class="card" style="margin-bottom:12px"><div class="card-h">' + labels[entity] + '</div><div class="card-b">' +
        (pack.loading ? '<p class="page-sub">Loading fields…</p>' : (rows.length ? SC.table(["Label", "Key", "Type", "Required", "State", "Visibility", ""], rows) : '<p class="page-sub">No fields yet. Quotation, proforma and invoice each keep their own list.</p>')) +
        '<div class="form-grid" style="margin-top:12px">' +
        '<div class="field"><label>Label</label><input class="input" id="df_label_' + entity + '"></div>' +
        '<div class="field"><label>Key</label><input class="input" id="df_key_' + entity + '" placeholder="Optional"></div>' +
        '<div class="field"><label>Type</label><select class="select" id="df_type_' + entity + '" style="width:100%">' + typeOpts + "</select></div>" +
        '<div class="field"><label>Default</label><input class="input" id="df_default_' + entity + '"></div>' +
        '<div class="field"><label>Order</label><input class="input" id="df_sort_' + entity + '" type="number" value="0"></div>' +
        '<div class="field full"><label>Options for dropdown or multi-select, one per line. Photo and PDF fields let the team attach a file on the quotation form; tick PDF to print it on the document.</label><textarea class="textarea" id="df_options_' + entity + '" rows="2"></textarea></div>' +
        '<div class="field full"><label class="settings-check"><input type="checkbox" id="df_req_' + entity + '"> Required</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_form_' + entity + '" checked> Form</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_detail_' + entity + '" checked> Detail</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_pdf_' + entity + '" checked> Print on document</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_customer_' + entity + '"> Customer</label> ' +
        '<label class="settings-check"><input type="checkbox" id="df_internal_' + entity + '"> Internal only</label></div></div>' +
        '<button type="button" class="btn btn-primary btn-sm" data-action="doc-field-save" data-entity="' + entity + '">Add field</button></div></div>';
    }).join("");
    saveBtn = "";
  } else if (tab === "layouts") {
    var layoutDoc = (typeof SC.parseHash === "function" && SC.parseHash().q && SC.parseHash().q.doc) || "quote";
    SC.ensureDocLayoutAdmin();
    var pack = SC.state.docLayout || { loading: true, themes: [], templates: [] };
    var labels = { quote: "Quotations", proforma: "Proforma invoice", invoice: "Invoices" };
    var tpls = (pack.templates || []).filter(function (t) { return t.entity_type === layoutDoc; });
    var currentTpl = tpls.filter(function (t) { return t.is_default; })[0] || tpls[0] || {};
    var currentTheme = (pack.themes || []).filter(function (t) { return t.is_default; })[0] || (pack.themes || [])[0] || {};
    var styleCards = tpls.length
      ? tpls.map(function (t) { return SC.docStyleCard(t, !!t.is_default || String(t.id) === String(currentTpl.id)); }).join("")
      : '<p class="page-sub">Styles appear after the first load.</p>';
    var colorCards = (pack.themes || []).map(function (t) {
      return '<button type="button" class="doc-color-card' + (t.is_default ? " selected" : "") + '" data-action="pick-doc-theme" data-id="' + t.id + '" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '">' +
        '<span class="doc-color-swatch" style="background:' + SC.esc(t.banner_color || t.primary_color) + '"></span>' +
        '<strong>' + SC.esc(t.name) + "</strong></button>";
    }).join("");
    var docTabs = '<div class="card" style="margin-bottom:12px"><div class="card-b">' +
      '<p class="page-sub" style="margin:0 0 10px">Set a look for each document. Quotation, proforma invoice and tax invoice each keep their own layout, colours and fields.</p>' +
      '<div class="tabs" style="flex-wrap:wrap;margin:0">' + ["quote", "proforma", "invoice"].map(function (ent) {
        return '<a class="tab' + (ent === layoutDoc ? " active" : "") + '" href="#sales/settings?tab=layouts&doc=' + ent + '">' + SC.esc(labels[ent]) + "</a>";
      }).join("") + "</div></div></div>";
    body = docTabs + '<div class="doc-studio">' +
      '<div class="doc-studio-pick">' +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">1. Choose a layout for ' + SC.esc(labels[layoutDoc] || layoutDoc) + '</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Pick a ready-made look. It applies to new ' + SC.esc(labels[layoutDoc] || "documents") + '. Extra fields are added under Document fields for that same document type.</p>' +
      (pack.loading ? '<p class="page-sub">Loading styles…</p>' : '<div class="doc-style-grid">' + styleCards + "</div>") +
      "</div></div>" +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">2. Choose colours</div><div class="card-b">' +
      (pack.loading ? '<p class="page-sub">Loading colours…</p>' : '<div class="doc-color-grid">' + colorCards + "</div>") +
      "</div></div>" +
      '<div class="card"><div class="card-h">3. Logo and brochure</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Upload a company logo (photo) and an optional PDF brochure. They print on quotation, proforma and invoice.</p>' +
      (currentTpl.logo_url ? '<img src="' + SC.esc(currentTpl.logo_url) + '" alt="Logo" class="doc-file-thumb">' : "") +
      (currentTpl.pdf_url ? ' <a href="' + SC.esc(currentTpl.pdf_url) + '" target="_blank" rel="noopener">Current PDF</a>' : "") +
      '<div class="form-grid" style="margin-top:10px">' +
      '<div class="field"><label>Logo photo</label><input class="input" type="file" accept="image/*" data-doc-asset="logo" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '"></div>' +
      '<div class="field"><label>Brochure PDF</label><input class="input" type="file" accept="application/pdf" data-doc-asset="pdf" data-entity="' + SC.esc(layoutDoc) + '" data-template="' + (currentTpl.id || "") + '"></div>' +
      "</div></div></div></div>" +
      '<div class="doc-studio-preview card"><div class="card-h">Live ' + SC.esc(labels[layoutDoc] || "document") + ' preview</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Final look with the selected layout, colours, logo, brochure, and the custom fields for this document type.</p>' +
      '<div id="doc-live-preview">' + ((SC.state.docPreviewEntity === layoutDoc && SC.state.docPreviewHtml) ? SC.state.docPreviewHtml : '<p class="page-sub">Building preview…</p>') + "</div></div></div></div>";
    saveBtn = "";
    if (!pack.loading && (SC.state.docPreviewEntity !== layoutDoc || !SC.state.docPreviewHtml)) {
      SC.loadDocPreview(layoutDoc, currentTpl.id, currentTheme.id);
    }
  } else if (tab === "rules") {
    body = typeof SC.opsRulesHtml === "function"
      ? SC.opsRulesHtml()
      : '<div class="card"><div class="card-b page-sub">Business rules load with the operations script.</div></div>';
    saveBtn = "";
  } else if (tab === "appearance") {
    body = SC.appearancePanel();
  } else if (tab === "types") {
    body = '<div class="card"><div class="card-h">Sales types</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Enable the sales channels your team uses. Disabled types are hidden from Create menus and filters.</p>' +
      SC.settingsTypeToggles(cfg) + saveBtn + "</div></div>";
  } else if (tab === "pipeline") {
    body = '<div class="card"><div class="card-h">Pipeline stages</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Customize stage order per sales type. Won / Lost should remain at the end.</p>' +
      SC.settingsPipelineEditor(cfg) + saveBtn + "</div></div>";
  } else if (tab === "opportunity") {
    var o = cfg.opportunity || {};
    body = '<div class="card"><div class="card-h">Opportunity rules</div><div class="card-b">' +
      '<div class="form-grid">' +
      '<div class="field"><label>Default win probability %</label><input class="input" id="opp_defaultProb" type="number" min="0" max="100" value="' + SC.esc(String(o.defaultProb || 20)) + '"></div>' +
      '<div class="field"><label>Stale deal after (days)</label><input class="input" id="opp_staleDays" type="number" min="1" value="' + SC.esc(String(o.staleDays || 14)) + '"></div>' +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="opp_requireProduct"' + (o.requireProduct ? " checked" : "") + "> Require product on opportunity</label></div>" +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="opp_requireCloseDate"' + (o.requireCloseDate ? " checked" : "") + "> Require expected close date</label></div>" +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="opp_requireSource"' + (o.requireSource ? " checked" : "") + "> Require lead source</label></div>" +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="opp_autoCreateCustomerOnWon"' + (o.autoCreateCustomerOnWon ? " checked" : "") + "> Auto-create / link customer when Won</label></div>" +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="opp_allowLostReopen"' + (o.allowLostReopen ? " checked" : "") + "> Allow reopening Lost opportunities</label></div>" +
      "</div>" + saveBtn + "</div></div>";
  } else if (tab === "numbering") {
    body = '<div class="card"><div class="card-h">Document numbering</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Set prefixes and digit padding for each document series.</p>' +
      SC.settingsNumberingEditor(cfg) + saveBtn + "</div></div>";
  } else if (tab === "taxes") {
    body = '<div class="card"><div class="card-h">Taxes &amp; currency</div><div class="card-b">' +
      SC.settingsTaxEditor(cfg) + saveBtn + "</div></div>";
  } else if (tab === "price") {
    body = '<div class="card"><div class="card-h">Price books</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">A price book is a named selling-price list (Retail, Wholesale, Project, Export). Each book holds SKU rates for one currency and date range. Quotations pick a book so the same product can sell at different prices. This is not a quotation design — layouts and colours are under Document styles.</p>' +
      '<div class="settings-list" data-settings-list="priceBooks">';
    (cfg.priceBooks || []).forEach(function (p, idx) {
      body += '<div class="settings-row settings-row-wrap" data-idx="' + idx + '">' +
        '<input class="input" style="width:90px" data-settings-field="id" value="' + SC.esc(p.id || "") + '" placeholder="ID">' +
        '<input class="input grow" data-settings-field="name" value="' + SC.esc(p.name || "") + '" placeholder="Name">' +
        '<input class="input" style="width:80px" data-settings-field="currency" value="' + SC.esc(p.currency || "INR") + '">' +
        '<select class="select" data-settings-field="status"><option' + (p.status === "Active" ? " selected" : "") + '>Active</option><option' + (p.status === "Expired" ? " selected" : "") + '>Expired</option></select>' +
        '<input class="input" style="width:110px" data-settings-field="from" value="' + SC.esc(p.from || "") + '" placeholder="From">' +
        '<input class="input" style="width:110px" data-settings-field="until" value="' + SC.esc(p.until || "") + '" placeholder="Until">' +
        '<input class="input" style="width:70px" type="number" data-settings-field="skus" value="' + SC.esc(String(p.skus || 0)) + '" title="SKUs">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button></div>';
    });
    body += '</div><div class="toolbar" style="margin-top:10px"><button type="button" class="btn btn-sm" data-action="settings-add-pricebook"><i data-lucide="plus"></i> Add price book</button></div>' + saveBtn + "</div></div>";
  } else if (tab === "discount") {
    var d = cfg.discounts || {};
    body = '<div class="card"><div class="card-h">Discount rules</div><div class="card-b">' +
      '<div class="form-grid">' +
      '<div class="field"><label>Max % without approval</label><input class="input" id="disc_maxNoAppr" type="number" min="0" max="100" value="' + SC.esc(String(d.maxWithoutApproval || 10)) + '"></div>' +
      '<div class="field"><label>Max % with approval</label><input class="input" id="disc_maxAppr" type="number" min="0" max="100" value="' + SC.esc(String(d.maxWithApproval || 25)) + '"></div>' +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="disc_stackable"' + (d.stackable ? " checked" : "") + "> Allow stacking multiple discounts</label></div>" +
      "</div><h3 style=\"margin:16px 0 8px;font-size:13px\">Rule tiers</h3><div class=\"settings-list\" data-settings-list=\"discountRules\">";
    (d.rules || []).forEach(function (r, idx) {
      body += '<div class="settings-row" data-idx="' + idx + '">' +
        '<input class="input grow" data-settings-field="name" value="' + SC.esc(r.name || "") + '">' +
        '<input class="input" style="width:90px" type="number" data-settings-field="maxPct" value="' + SC.esc(String(r.maxPct || 0)) + '" title="Max %">' +
        '<label class="settings-check"><input type="checkbox" data-settings-field="needsApproval"' + (r.needsApproval ? " checked" : "") + "> Approval</label>" +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button></div>';
    });
    body += '</div><div class="toolbar" style="margin-top:10px"><button type="button" class="btn btn-sm" data-action="settings-add-discount"><i data-lucide="plus"></i> Add rule</button></div>' + saveBtn + "</div></div>";
  } else if (tab === "approval") {
    var a = cfg.approvals || {};
    body = '<div class="card"><div class="card-h">Approval rules</div><div class="card-b">' +
      '<div class="form-grid">' +
      '<div class="field"><label>Quote discount triggers approval above %</label><input class="input" id="appr_disc" type="number" value="' + SC.esc(String(a.quoteDiscountAbove || 10)) + '"></div>' +
      '<div class="field"><label>Order value triggers approval above ₹</label><input class="input" id="appr_order" type="number" value="' + SC.esc(String(a.orderValueAbove || 500000)) + '"></div>' +
      '<div class="field"><label>Auto-escalate after (hours)</label><input class="input" id="appr_escalate" type="number" value="' + SC.esc(String(a.autoEscalateHours || 24)) + '"></div>' +
      '<div class="field full"><label class="settings-check"><input type="checkbox" id="appr_manager"' + (a.requireManager ? " checked" : "") + "> Require Sales Manager for escalations</label></div>" +
      "</div><h3 style=\"margin:16px 0 8px;font-size:13px\">Approval matrix</h3><div class=\"settings-list\" data-settings-list=\"approvalRules\">";
    (a.rules || []).forEach(function (r, idx) {
      body += '<div class="settings-row settings-row-wrap" data-idx="' + idx + '">' +
        '<input class="input grow" data-settings-field="name" value="' + SC.esc(r.name || "") + '">' +
        '<select class="select" data-settings-field="trigger"><option value="discount_pct"' + (r.trigger === "discount_pct" ? " selected" : "") + '>Discount %</option><option value="order_value"' + (r.trigger === "order_value" ? " selected" : "") + '>Order value</option><option value="quote_value"' + (r.trigger === "quote_value" ? " selected" : "") + '>Quote value</option></select>' +
        '<input class="input" style="width:110px" type="number" data-settings-field="threshold" value="' + SC.esc(String(r.threshold || 0)) + '">' +
        '<input class="input" style="width:150px" data-settings-field="approver" value="' + SC.esc(r.approver || "") + '" placeholder="Approver role">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button></div>';
    });
    body += '</div><div class="toolbar" style="margin-top:10px"><button type="button" class="btn btn-sm" data-action="settings-add-approval"><i data-lucide="plus"></i> Add rule</button></div>' + saveBtn + "</div></div>";
  } else if (tab === "terms") {
    body = '<div class="grid g-2"><div class="card"><div class="card-h">Payment terms</div><div class="card-b">' +
      SC.settingsListEditor(cfg.paymentTerms || [], { key: "paymentTerms", placeholder: "e.g. Net 30" }) +
      "</div></div><div class=\"card\"><div class=\"card-h\">Delivery terms</div><div class=\"card-b\">" +
      SC.settingsListEditor(cfg.deliveryTerms || [], { key: "deliveryTerms", placeholder: "e.g. FOR destination" }) +
      "</div></div></div>" + saveBtn;
  } else if (tab === "org") {
    body = '<div class="grid g-2"><div class="card"><div class="card-h">Territories</div><div class="card-b">' +
      SC.settingsListEditor(cfg.territories || [], { key: "territories", placeholder: "Territory name" }) +
      "</div></div><div class=\"card\"><div class=\"card-h\">Teams</div><div class=\"card-b\">" +
      SC.settingsListEditor(cfg.teams || [], { key: "teams", placeholder: "Team name" }) +
      "</div></div></div>" + saveBtn;
  } else if (tab === "targets") {
    body = '<div class="card"><div class="card-h">Sales targets</div><div class="card-b">' +
      SC.settingsTargetsEditor(cfg) + saveBtn + "</div></div>";
  } else if (tab === "roles") {
    body = '<div class="card"><div class="card-h">Roles &amp; access</div><div class="card-b">' +
      '<p class="page-sub" style="margin-top:0">Roles are assigned in ERP and enforced by Sales APIs. You can only switch among roles assigned to your account.</p>' +
      (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.assigned_roles && SALES_BOOTSTRAP.assigned_roles.length
        ? SC.table(["Role", "Key"], SALES_BOOTSTRAP.assigned_roles.map(function (r) {
            return { cells: [SC.esc(r.role_name), SC.esc(r.role_key || "—")] };
          }))
        : SC.table(["Role", "Notes"], (SC_DATA.roles || []).map(function (r) {
            return { cells: [SC.esc(r), "Catalog label — open via /sales/admin for live ERP roles"] };
          }))) +
      '<p class="page-sub" style="margin-top:12px">Access scope: <strong>' + SC.esc((window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.access_scope) || "own") + "</strong></p>" +
      "</div></div>";
  } else if (tab === "notify") {
    var n = cfg.notify || {};
    var notes = [
      ["emailQuoteSent", "Email when quotation is sent"],
      ["emailQuoteAccepted", "Email when customer accepts quotation"],
      ["emailOrderConfirmed", "Email when sales order is confirmed"],
      ["emailPaymentReceived", "Email when payment is recorded"],
      ["bellApprovals", "Bell alert for pending approvals"],
      ["bellOverdueActivities", "Bell alert for overdue activities"],
      ["dailyDigest", "Daily digest summary"]
    ];
    body = '<div class="card"><div class="card-h">Notification preferences</div><div class="card-b">';
    notes.forEach(function (row) {
      body += '<label class="settings-check" style="display:flex;margin-bottom:10px"><input type="checkbox" data-notify-key="' + row[0] + '"' + (n[row[0]] ? " checked" : "") + "> <span>" + row[1] + "</span></label>";
    });
    body += saveBtn + "</div></div>";
  } else if (tab === "field-tracking") {
    var display = (cfg.fieldTracking && cfg.fieldTracking.display) || {};
    var draft = (cfg.fieldTracking && cfg.fieldTracking.stationary) || {};
    var locked = cfg.can_manage === false;
    var refreshMs = String(display.refreshMs != null ? display.refreshMs : 30000);
    var gapSeconds = String(display.gapSeconds != null ? display.gapSeconds : 300);
    var on = function (value) { return value !== false && value !== 0 && value !== "0" && value !== "false"; };
    var opt = function (value, current, label) {
      return '<option value="' + value + '"' + (String(current) === String(value) ? " selected" : "") + ">" + label + "</option>";
    };
    var check = function (id, checked, label, note, disabled) {
      return '<label class="settings-check" style="display:flex;align-items:flex-start;margin:0"><input type="checkbox" id="' + id + '"' +
        (checked ? " checked" : "") + ((disabled || locked) ? " disabled" : "") + '> <span><strong>' + label + "</strong>" +
        (note ? '<br><span class="page-sub">' + note + "</span>" : "") + "</span></label>";
    };
    var lockAttr = locked ? " disabled" : "";
    var saveRow = locked
      ? '<p class="page-sub">You can view these settings. Saving requires permission to manage Sales settings.</p>'
      : saveBtn;
    body = '<div class="ft-sections">' +
      '<div class="ft-banner"><strong>Stationary warning configuration is saved but monitoring is not active yet.</strong><p class="page-sub" style="margin:6px 0 0">Desired rules can be stored for a later release. This page does not watch GPS, create warnings, or notify managers.</p></div>' +
      (locked ? '<p class="page-sub">These Field Tracking settings are read-only for your account.</p>' : "") +
      '<div class="card"><div class="card-h">Map and display</div><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">These choices change how Live Tracking draws a route. Stored GPS points and Tracking distance stay as recorded.</p>' +
        '<div class="form-grid">' +
          '<div class="field"><label>Auto-refresh interval</label><select class="select" id="ft_refresh"' + lockAttr + '>' +
            opt(0, refreshMs, "Manual") + opt(15000, refreshMs, "15 seconds") + opt(30000, refreshMs, "30 seconds") + opt(60000, refreshMs, "60 seconds") +
          "</select></div>" +
          '<div class="field"><label>Route gap threshold</label><select class="select" id="ft_gap"' + lockAttr + '>' +
            opt(120, gapSeconds, "2 minutes") + opt(300, gapSeconds, "5 minutes") + opt(600, gapSeconds, "10 minutes") +
          "</select></div>" +
        "</div>" +
        '<div class="form-grid" style="margin-top:14px">' +
          check("ft_markers", on(display.showEmployeeMarkers), "Employee markers", "Start marker on the route.", false) +
          check("ft_routes", on(display.showRoutes), "Route polylines", "Connected GPS segments and gap markers.", false) +
          check("ft_visits", on(display.showCustomerVisits), "Customer visit markers", "Shown when the open Tracking session includes a destination.", false) +
          check("ft_fresh", on(display.showFreshness), "GPS freshness", "Fresh or stale label beside the last GPS time.", false) +
          check("ft_status", on(display.showTrackingStatus), "Tracking status", "Session status beside the employee name.", false) +
          check("ft_stops", false, "Stop markers", "Unavailable. The route does not include stop records.", true) +
        "</div>" +
      "</div></div>" +
      '<div class="card"><div class="card-h">Field monitoring</div><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">Live Tracking keeps the latest location, errors, and the GPS history table even when an optional layer is hidden.</p>' +
        '<p class="page-sub">Open <a href="#crm/field-ops/live">Live Tracking</a> to see the current map.</p>' +
      "</div></div>" +
      '<div class="card"><div class="card-h">Stationary warning rules</div><div class="card-b">' +
        '<p class="page-sub" style="margin-top:0">Desired configuration is saved separately from operational status. Operational status stays inactive.</p>' +
        check("ft_desired", String(draft.desired || "enabled") !== "disabled", "Desired stationary warnings", "Desired configuration only. Monitoring stays inactive.", false) +
        '<div class="form-grid" style="margin-top:14px">' +
          '<div class="field"><label>Stationary threshold</label><select class="select" id="ft_threshold"' + lockAttr + '>' +
            opt(5, draft.thresholdMinutes || 10, "5 minutes") + opt(10, draft.thresholdMinutes || 10, "10 minutes") + opt(15, draft.thresholdMinutes || 10, "15 minutes") + opt(30, draft.thresholdMinutes || 10, "30 minutes") +
          "</select></div>" +
          '<div class="field"><label>Movement radius</label><select class="select" id="ft_radius"' + lockAttr + '>' +
            opt(50, draft.radiusMeters || 100, "50 metres") + opt(100, draft.radiusMeters || 100, "100 metres") + opt(200, draft.radiusMeters || 100, "200 metres") +
          "</select></div>" +
          '<div class="field"><label>Maximum GPS accuracy</label><select class="select" id="ft_accuracy"' + lockAttr + '>' +
            opt(20, draft.maxAccuracyMeters || 50, "20 metres") + opt(50, draft.maxAccuracyMeters || 50, "50 metres") + opt(100, draft.maxAccuracyMeters || 50, "100 metres") +
          "</select></div>" +
          '<div class="field"><label>GPS freshness timeout</label><select class="select" id="ft_freshness"' + lockAttr + '>' +
            opt(60, draft.gpsFreshnessSeconds || 120, "1 minute") + opt(120, draft.gpsFreshnessSeconds || 120, "2 minutes") + opt(180, draft.gpsFreshnessSeconds || 120, "3 minutes") + opt(300, draft.gpsFreshnessSeconds || 120, "5 minutes") +
          "</select></div>" +
          '<div class="field"><label>Minimum valid GPS samples</label><select class="select" id="ft_samples"' + lockAttr + '>' +
            opt(3, draft.minimumValidSamples || 3, "3") + opt(4, draft.minimumValidSamples || 3, "4") + opt(5, draft.minimumValidSamples || 3, "5") +
          "</select></div>" +
          '<div class="field"><label>Warning cooldown</label><select class="select" id="ft_cooldown"' + lockAttr + '>' +
            opt(15, draft.cooldownMinutes || 30, "15 minutes") + opt(30, draft.cooldownMinutes || 30, "30 minutes") + opt(60, draft.cooldownMinutes || 30, "1 hour") +
          "</select></div>" +
        "</div>" +
        '<p class="page-sub">Operational status: Not active — awaiting a verified Sales warning evaluator.</p>' +
      "</div></div>" +
      '<div class="card"><div class="card-h">Notifications and exclusions</div><div class="card-b">' +
        '<div class="form-grid">' +
          check("ft_notify", on(draft.notifyManager), "Notify assigned sales manager", "Saved as a preference. No notification is sent.", false) +
          check("ft_ack", on(draft.acknowledgementDesired), "Employee acknowledgement", "Saved for a later release. Acknowledgement is not available yet.", false) +
          check("ft_visits_ex", false, "Exclude approved customer visits", "Unavailable. There is no approved-visit record to exclude.", true) +
          check("ft_breaks", false, "Exclude approved breaks", "Unavailable. There is no approved-break record.", true) +
          check("ft_offduty", false, "Exclude off-duty periods", "Unavailable. There is no work-hours record on the tracking session.", true) +
        "</div>" +
        '<p class="page-sub">A stale or offline GPS feed must not be treated as stationary. That rule is stored with the draft and is not running.</p>' +
        saveRow +
      "</div></div></div>";
  } else {
    body = '<div class="card"><div class="card-b"><p class="page-sub">Unknown settings tab.</p></div></div>';
  }

  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/settings", label: "Sales Settings" }]) +
    SC.pageHead("Sales Settings", "Customize sales types, pipeline, numbering, taxes, discounts, approvals and more.") +
    '<div class="tabs" style="flex-wrap:wrap">' + tabs.map(function (t) {
      return '<a class="tab' + (tab === t[0] ? " active" : "") + '" href="#sales/settings?tab=' + t[0] + '">' + t[1] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.salesIntegrations = function () {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var err = SC.state.salesIntegrationsError;
  var data = SC.state.salesIntegrations;
  if (!live) {
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/integrations", label: "Integrations" }]) +
      SC.pageHead("Sales Integrations", "Module connectivity") +
      '<div class="card"><div class="card-b"><p class="page-sub">Turn off demo_mode to see live connector status.</p></div></div>';
  }
  if (err && !data) {
    return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/integrations", label: "Integrations" }]) +
      SC.pageHead("Sales Integrations", "Module connectivity") +
      '<div class="card"><div class="card-b"><p style="color:var(--danger)">' + SC.esc(err) + "</p>" +
      "<p class=\"page-sub\">No fake Connected states are shown.</p></div></div>";
  }
  if (!data) return SC.empty("Loading integrations…");
  var items = data.items || [];
  var rows = items.map(function (it) {
    return {
      cells: [
        SC.esc(it.label || it.key),
        SC.statusChip(it.status || (it.connected ? "connected" : (it.available ? "available" : "unavailable"))),
        it.connected ? "Yes" : "No",
        it.available ? "Yes" : "No",
        SC.esc(it.last_sync || "—"),
        SC.esc(it.last_error || "—")
      ]
    };
  });
  return SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/integrations", label: "Integrations" }]) +
    SC.pageHead("Sales Integrations", "CRM, Inventory, Manufacturing, Finance and DMS — Sales continues when optional modules are offline.") +
    '<div class="card"><div class="card-b">' +
    (rows.length ? SC.table(["Module", "Status", "Connected", "Available", "Last Sync", "Note"], rows) : '<p class="page-sub">No connectors reported.</p>') +
    '<p class="page-sub" style="margin-top:10px">' + SC.esc(data.note || "") + "</p></div></div>";
};


SC.pages.salesEmployees = function () {
  return '<div id="scEdMount"></div>';
};
