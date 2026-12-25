/* CRM & Sales Reports & Analytics — UI / mock only */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

/* ─── State ─────────────────────────────────────────────────────────────── */
SC.ensureReportState = function () {
  if (SC.state.reports) return SC.state.reports;
  var saved = null;
  try { saved = JSON.parse(localStorage.getItem("sc_reports_ui") || "null"); } catch (e) {}
  SC.state.reports = saved || {
    period: "This Month",
    compare: "Previous Period",
    favorites: ["crm-source", "crm-conversion", "sales-revenue", "sales-target"],
    recent: [],
    saved: [
      { id: "sv1", name: "My Monthly Sales", module: "sales", report: "sales-revenue", owner: "You", last: "Today" },
      { id: "sv2", name: "IndiaMART Lead Conversion", module: "crm", report: "crm-source", owner: "You", last: "Yesterday" },
      { id: "sv3", name: "South Territory Pipeline", module: "sales", report: "sales-pipeline", owner: "You", last: "3 days ago" },
      { id: "sv4", name: "Team Target Report", module: "sales", report: "sales-target", owner: "Anjali Mehta", last: "Last week" }
    ],
    filters: {},
    tableSearch: "",
    page: 1,
    pageSize: 10,
    view: "library",
    builderStep: 1,
    builder: {}
  };
  return SC.state.reports;
};

SC.saveReportState = function () {
  try { localStorage.setItem("sc_reports_ui", JSON.stringify(SC.state.reports)); } catch (e) {}
};

SC.reportFilters = function () {
  return SC.ensureReportState().filters || {};
};

SC.setReportFilter = function (key, val) {
  var st = SC.ensureReportState();
  st.filters = st.filters || {};
  if (!val || val === "All" || /^All /.test(val)) delete st.filters[key];
  else st.filters[key] = val;
  st.page = 1;
  SC.saveReportState();
};

SC.toggleReportFavorite = function (id) {
  var st = SC.ensureReportState();
  var i = st.favorites.indexOf(id);
  if (i >= 0) st.favorites.splice(i, 1);
  else st.favorites.push(id);
  SC.saveReportState();
};

SC.markReportViewed = function (id) {
  var st = SC.ensureReportState();
  st.recent = [id].concat((st.recent || []).filter(function (x) { return x !== id; })).slice(0, 8);
  SC.saveReportState();
};

/* ─── Catalog ───────────────────────────────────────────────────────────── */
SC.crmReportCatalog = function () {
  return [
    { id: "crm-dashboard", cat: "Overview", name: "CRM Reports Dashboard", desc: "Lead gen, response, qualification & handoff KPIs", module: "crm" },
    { id: "crm-register", cat: "Lead Reports", name: "Lead Register", desc: "Complete lead listing with stage and owner", module: "crm" },
    { id: "crm-source", cat: "Lead Reports", name: "Lead Source Report", desc: "Where leads come from and how they convert", module: "crm" },
    { id: "crm-status", cat: "Lead Reports", name: "Lead Status Report", desc: "Distribution across CRM stages", module: "crm" },
    { id: "crm-ageing", cat: "Lead Reports", name: "Lead Ageing Report", desc: "How long leads sit in the funnel", module: "crm" },
    { id: "crm-new", cat: "Lead Reports", name: "New Leads Report", desc: "Leads created in the selected period", module: "crm" },
    { id: "crm-unassigned", cat: "Lead Reports", name: "Unassigned Leads", desc: "Leads waiting for an owner", module: "crm" },
    { id: "crm-assigned", cat: "Lead Reports", name: "Assigned Leads", desc: "Leads with owner assignment", module: "crm" },
    { id: "crm-owner", cat: "Lead Reports", name: "Lead Owner Report", desc: "Workload and outcomes by owner", module: "crm" },
    { id: "crm-territory", cat: "Lead Reports", name: "Lead Territory Report", desc: "Lead volume by territory", module: "crm" },
    { id: "crm-product", cat: "Lead Reports", name: "Lead Product Interest Report", desc: "Interest by product / service", module: "crm" },
    { id: "crm-qualification", cat: "Qualification", name: "Lead Qualification Report", desc: "Scores, intent and qualification outcomes", module: "crm" },
    { id: "crm-conversion", cat: "Conversion", name: "CRM Conversion Report", desc: "Lead → Contacted → Qualified → Sent to Sales", module: "crm" },
    { id: "crm-response", cat: "SLA", name: "Lead Response Time Report", desc: "First response and SLA compliance", module: "crm" },
    { id: "crm-followups", cat: "Follow-ups", name: "Follow-up Reports", desc: "Today, upcoming, overdue, completed, missed", module: "crm" },
    { id: "crm-activity", cat: "Activities", name: "Activity Reports", desc: "Calls, meetings, demos, tasks by employee", module: "crm" },
    { id: "crm-demo", cat: "Activities", name: "Demo Report", desc: "Demo outcomes and interest after demo", module: "crm" },
    { id: "crm-campaign", cat: "Campaigns", name: "Campaign Report", desc: "Campaign lead quality and handoff", module: "crm" },
    { id: "crm-lost", cat: "Outcomes", name: "Lost / Disqualified Lead Report", desc: "Rejection reasons and volume", module: "crm" },
    { id: "crm-employee", cat: "Performance", name: "CRM Employee Performance", desc: "CRM effectiveness — not revenue", module: "crm" }
  ];
};

SC.salesReportCatalog = function () {
  return [
    { id: "sales-dashboard", cat: "Overview", name: "Sales Reports Dashboard", desc: "Revenue, pipeline, win rate and targets", module: "sales" },
    { id: "sales-revenue", cat: "Revenue Reports", name: "Sales Revenue Report", desc: "Revenue over time with growth", module: "sales" },
    { id: "sales-daily", cat: "Revenue Reports", name: "Daily Sales", desc: "Day-wise revenue", module: "sales" },
    { id: "sales-monthly", cat: "Revenue Reports", name: "Monthly Sales", desc: "Month-wise revenue", module: "sales" },
    { id: "sales-quarterly", cat: "Revenue Reports", name: "Quarterly Sales", desc: "Quarter-wise revenue", module: "sales" },
    { id: "sales-annual", cat: "Revenue Reports", name: "Annual Sales", desc: "Year-wise revenue", module: "sales" },
    { id: "sales-rev-person", cat: "Revenue Reports", name: "Revenue by Salesperson", desc: "Contribution by employee", module: "sales" },
    { id: "sales-rev-territory", cat: "Revenue Reports", name: "Revenue by Territory", desc: "Contribution by territory", module: "sales" },
    { id: "sales-rev-product", cat: "Revenue Reports", name: "Revenue by Product", desc: "Product revenue mix", module: "sales" },
    { id: "sales-rev-customer", cat: "Revenue Reports", name: "Revenue by Customer", desc: "Customer revenue ranking", module: "sales" },
    { id: "sales-rev-type", cat: "Revenue Reports", name: "Revenue by Sales Type", desc: "B2B, retail, enterprise and more", module: "sales" },
    { id: "sales-target", cat: "Targets", name: "Target vs Achievement", desc: "Target, achieved, remaining, status", module: "sales" },
    { id: "sales-pipeline", cat: "Pipeline", name: "Pipeline Report", desc: "Open pipeline by stage", module: "sales" },
    { id: "sales-pipe-age", cat: "Pipeline", name: "Pipeline Ageing Report", desc: "Deals stuck in stages", module: "sales" },
    { id: "sales-forecast", cat: "Forecast", name: "Sales Forecast Report", desc: "Commit, best case, weighted forecast", module: "sales" },
    { id: "sales-opps", cat: "Opportunities", name: "Opportunity Reports", desc: "Open, closing, high-value, at-risk, won, lost", module: "sales" },
    { id: "sales-wonlost", cat: "Win / Loss", name: "Won / Lost Report", desc: "Win rate and loss reasons", module: "sales" },
    { id: "sales-quotes", cat: "Quotations", name: "Quotation Report", desc: "Quotes by status and owner", module: "sales" },
    { id: "sales-quote-conv", cat: "Quotations", name: "Quotation Conversion Report", desc: "Quote → Order funnel", module: "sales" },
    { id: "sales-discount", cat: "Quotations", name: "Discount Report", desc: "Discount % vs win outcomes", module: "sales" },
    { id: "sales-orders", cat: "Orders", name: "Sales Order Report", desc: "Orders created to fulfilled", module: "sales" },
    { id: "sales-products", cat: "Products", name: "Product Sales Report", desc: "Top and low performing products", module: "sales" },
    { id: "sales-customers", cat: "Customers", name: "Customer Sales Report", desc: "New, repeat, high value, dormant", module: "sales" },
    { id: "sales-new-cust", cat: "Customers", name: "New Customer Acquisition", desc: "Customers created only after Deal Won", module: "sales" },
    { id: "sales-territory", cat: "Territory", name: "Territory Report", desc: "Region → Territory → Team → Employee", module: "sales" },
    { id: "sales-person", cat: "Performance", name: "Salesperson Performance", desc: "Leaderboard with cycle and win rate", module: "sales" },
    { id: "sales-type", cat: "Performance", name: "Sales Type Report", desc: "Compare sales motion types", module: "sales" },
    { id: "sales-cycle", cat: "Performance", name: "Sales Cycle Report", desc: "Days from opportunity to won", module: "sales" },
    { id: "sales-collection", cat: "Collections", name: "Collection Visibility", desc: "Invoice / outstanding visibility only", module: "sales" }
  ];
};

SC.reportById = function (id) {
  return SC.crmReportCatalog().concat(SC.salesReportCatalog()).find(function (r) { return r.id === id; }) || null;
};

/* ─── Mock datasets ─────────────────────────────────────────────────────── */
SC.reportMock = {
  sources: [
    { source: "Facebook", leads: 142, contacted: 118, qualified: 54, sent: 32, conv: 22.5 },
    { source: "Instagram", leads: 68, contacted: 51, qualified: 22, sent: 11, conv: 16.2 },
    { source: "WhatsApp", leads: 95, contacted: 88, qualified: 41, sent: 27, conv: 28.4 },
    { source: "Google Ads", leads: 110, contacted: 92, qualified: 48, sent: 29, conv: 26.4 },
    { source: "IndiaMART", leads: 126, contacted: 101, qualified: 39, sent: 21, conv: 16.7 },
    { source: "Justdial", leads: 44, contacted: 30, qualified: 9, sent: 4, conv: 9.1 },
    { source: "TradeIndia", leads: 37, contacted: 28, qualified: 11, sent: 6, conv: 16.2 },
    { source: "Website", leads: 88, contacted: 71, qualified: 35, sent: 22, conv: 25.0 },
    { source: "Referral", leads: 52, contacted: 49, qualified: 31, sent: 24, conv: 46.2 },
    { source: "Walk-in", leads: 29, contacted: 29, qualified: 14, sent: 8, conv: 27.6 },
    { source: "Manual", leads: 41, contacted: 36, qualified: 18, sent: 12, conv: 29.3 }
  ],
  ageing: [
    { bucket: "0–3 Days", count: 86 }, { bucket: "4–7 Days", count: 74 },
    { bucket: "8–15 Days", count: 58 }, { bucket: "16–30 Days", count: 41 },
    { bucket: "31–60 Days", count: 27 }, { bucket: "60+ Days", count: 19 }
  ],
  lostReasons: [
    { reason: "No Requirement", count: 34, pct: 22 },
    { reason: "Budget", count: 28, pct: 18 },
    { reason: "Not Interested", count: 24, pct: 15 },
    { reason: "Product Mismatch", count: 18, pct: 12 },
    { reason: "Timeline", count: 14, pct: 9 },
    { reason: "Unable to Contact", count: 16, pct: 10 },
    { reason: "Competitor", count: 12, pct: 8 },
    { reason: "Duplicate", count: 6, pct: 4 },
    { reason: "Other", count: 4, pct: 2 }
  ],
  crmEmployees: [
    { name: "Anjali Mehta", assigned: 84, contacted: 76, qualified: 38, sent: 24, conv: 28.6, resp: "1h 12m", overdue: 2 },
    { name: "Rohan Iyer", assigned: 71, contacted: 62, qualified: 29, sent: 18, conv: 25.4, resp: "2h 05m", overdue: 5 },
    { name: "Priya Nair", assigned: 58, contacted: 51, qualified: 22, sent: 14, conv: 24.1, resp: "1h 40m", overdue: 1 },
    { name: "Meera Kapoor", assigned: 49, contacted: 38, qualified: 14, sent: 7, conv: 14.3, resp: "4h 20m", overdue: 8 },
    { name: "Vikram Shah", assigned: 42, contacted: 39, qualified: 19, sent: 12, conv: 28.6, resp: "55m", overdue: 0 }
  ],
  response: [
    { name: "Anjali Mehta", leads: 84, avg: "1h 12m", within: 78, breach: 6, compliance: 92.9 },
    { name: "Rohan Iyer", leads: 71, avg: "2h 05m", within: 58, breach: 13, compliance: 81.7 },
    { name: "Priya Nair", leads: 58, avg: "1h 40m", within: 52, breach: 6, compliance: 89.7 },
    { name: "Meera Kapoor", leads: 49, avg: "4h 20m", within: 29, breach: 20, compliance: 59.2 },
    { name: "Vikram Shah", leads: 42, avg: "55m", within: 40, breach: 2, compliance: 95.2 }
  ],
  followups: [
    { lead: "Rahul Sharma", owner: "Anjali Mehta", type: "Call", due: "Today 16:30", status: "Due", outcome: "—", next: "Negotiate price" },
    { lead: "Sneha Kapoor", owner: "Rohan Iyer", type: "WhatsApp", due: "Today 17:00", status: "Due", outcome: "—", next: "Send brochure" },
    { lead: "Kabir Singh", owner: "Rohan Iyer", type: "Meeting", due: "Tomorrow 11:00", status: "Upcoming", outcome: "—", next: "Demo" },
    { lead: "Ravi Menon", owner: "Meera Kapoor", type: "Call", due: "Yesterday", status: "Overdue", outcome: "Missed", next: "Reschedule" },
    { lead: "Omar Farouk", owner: "Meera Kapoor", type: "Email", due: "18 Aug", status: "Completed", outcome: "No interest", next: "Nurture" },
    { lead: "Karan Joshi", owner: "Rohan Iyer", type: "Call", due: "Today 15:00", status: "Due", outcome: "—", next: "Confirm quote" }
  ],
  activities: [
    { name: "Anjali Mehta", calls: 42, meetings: 11, demos: 8, followups: 26, completed: 38, overdue: 2 },
    { name: "Rohan Iyer", calls: 36, meetings: 9, demos: 6, followups: 22, completed: 31, overdue: 5 },
    { name: "Priya Nair", calls: 28, meetings: 7, demos: 4, followups: 18, completed: 24, overdue: 1 },
    { name: "Meera Kapoor", calls: 19, meetings: 3, demos: 2, followups: 14, completed: 12, overdue: 8 },
    { name: "Vikram Shah", calls: 31, meetings: 10, demos: 5, followups: 16, completed: 29, overdue: 0 }
  ],
  demos: [
    { lead: "Rahul Sharma", company: "ABC Industries", date: "16 Aug 2026", person: "Anjali Mehta", outcome: "Completed", interest: "High", next: "Send quote" },
    { lead: "Sneha Kapoor", company: "GreenField Solar", date: "20 Aug 2026", person: "Rohan Iyer", outcome: "Completed", interest: "High", next: "Qualify" },
    { lead: "Kabir Singh", company: "Rays Technologies", date: "21 Aug 2026", person: "Rohan Iyer", outcome: "Scheduled", interest: "—", next: "Conduct demo" },
    { lead: "Ravi Menon", company: "Orbit Textiles", date: "12 Aug 2026", person: "Meera Kapoor", outcome: "Completed", interest: "Low", next: "Nurture" },
    { lead: "Karan Joshi", company: "Apex Castings", date: "12 Aug 2026", person: "Rohan Iyer", outcome: "Completed", interest: "Medium", next: "In Sales" }
  ],
  campaigns: [
    { name: "Industrial Automation Campaign", channel: "Facebook", leads: 42, qualified: 12, sent: 5, cost: 250000, conv: 11.9 },
    { name: "Solar IoT Push", channel: "Website", leads: 18, qualified: 4, sent: 1, cost: 80000, conv: 5.6 },
    { name: "IndiaMART Gateway Ads", channel: "IndiaMART", leads: 55, qualified: 9, sent: 3, cost: 120000, conv: 5.5 }
  ],
  revenuePeriods: [
    { period: "Apr 2026", revenue: 5200000, deals: 11, avg: 472727, growth: 4.2 },
    { period: "May 2026", revenue: 6100000, deals: 13, avg: 469230, growth: 17.3 },
    { period: "Jun 2026", revenue: 5800000, deals: 12, avg: 483333, growth: -4.9 },
    { period: "Jul 2026", revenue: 6520000, deals: 14, avg: 465714, growth: 12.4 },
    { period: "Aug 2026", revenue: 7250000, deals: 16, avg: 453125, growth: 11.2 }
  ],
  targets: [
    { name: "Anjali Mehta", target: 2500000, achieved: 1875000, remaining: 625000, pct: 75.0, status: "On Track" },
    { name: "Rohan Iyer", target: 2000000, achieved: 1240000, remaining: 760000, pct: 62.0, status: "At Risk" },
    { name: "Priya Nair", target: 1800000, achieved: 1620000, remaining: 180000, pct: 90.0, status: "Achieved" },
    { name: "Vikram Shah", target: 2200000, achieved: 2410000, remaining: 0, pct: 109.5, status: "Exceeded" },
    { name: "Meera Kapoor", target: 1500000, achieved: 710000, remaining: 790000, pct: 47.3, status: "Behind" }
  ],
  pipeline: [
    { stage: "Qualification", deals: 18, value: 4200000, weighted: 840000, days: 6 },
    { stage: "Requirement", deals: 14, value: 3800000, weighted: 1140000, days: 8 },
    { stage: "Quotation", deals: 22, value: 6100000, weighted: 2745000, days: 9 },
    { stage: "Negotiation", deals: 12, value: 4700000, weighted: 2820000, days: 11 },
    { stage: "Approval", deals: 6, value: 2100000, weighted: 1470000, days: 4 },
    { stage: "Commit", deals: 5, value: 1800000, weighted: 1620000, days: 5 },
    { stage: "Won", deals: 16, value: 7250000, weighted: 7250000, days: 21 },
    { stage: "Lost", deals: 9, value: 2400000, weighted: 0, days: 18 }
  ],
  lostSales: [
    { reason: "Price", count: 12, value: 980000 },
    { reason: "Competitor", count: 9, value: 720000 },
    { reason: "Budget", count: 7, value: 410000 },
    { reason: "Product Fit", count: 5, value: 280000 },
    { reason: "Delay", count: 4, value: 190000 },
    { reason: "Customer Unresponsive", count: 6, value: 250000 },
    { reason: "Management Decision", count: 3, value: 310000 },
    { reason: "Other", count: 2, value: 90000 }
  ],
  products: [
    { product: "IoT Controller", qty: 820, revenue: 4100000, avg: 5000, deals: 14, customers: 9 },
    { product: "Industrial Gateway", qty: 210, revenue: 2940000, avg: 14000, deals: 11, customers: 8 },
    { product: "Sensor Node", qty: 640, revenue: 1920000, avg: 3000, deals: 10, customers: 7 },
    { product: "Automation Panel", qty: 36, revenue: 2880000, avg: 80000, deals: 6, customers: 5 },
    { product: "Smart Plug", qty: 420, revenue: 630000, avg: 1500, deals: 8, customers: 6 }
  ],
  salesTypes: [
    { type: "B2B", deals: 28, revenue: 4200000, avg: 150000, win: 44, ach: 78 },
    { type: "Enterprise", deals: 12, revenue: 3100000, avg: 258333, win: 38, ach: 71 },
    { type: "Dealer", deals: 9, revenue: 890000, avg: 98889, win: 52, ach: 64 },
    { type: "Retail", deals: 18, revenue: 420000, avg: 23333, win: 61, ach: 55 },
    { type: "Project", deals: 6, revenue: 1800000, avg: 300000, win: 33, ach: 48 },
    { type: "Service", deals: 7, revenue: 540000, avg: 77143, win: 57, ach: 82 }
  ]
};

/* ─── Shared UI helpers ─────────────────────────────────────────────────── */
SC.rptModuleSwitch = function (active) {
  var crm = SC.moduleEnabled("crm");
  var sales = SC.moduleEnabled("sales");
  if (!crm || !sales) return "";
  return '<div class="rpt-switch">' +
    '<a class="rpt-switch-btn' + (active === "crm" ? " active" : "") + '" href="#crm/reports">CRM Reports</a>' +
    '<a class="rpt-switch-btn' + (active === "sales" ? " active" : "") + '" href="#sales/reports">Sales Reports</a>' +
    "</div>";
};

SC.rptExportMenu = function () {
  return '<div class="rpt-dd">' +
    '<button class="btn btn-sm" data-action="rpt-export-toggle">Export ▾</button>' +
    '<div class="rpt-dd-menu" id="rptExportMenu" hidden>' +
      '<button type="button" data-action="rpt-export" data-id="excel">Excel</button>' +
      '<button type="button" data-action="rpt-export" data-id="csv">CSV</button>' +
      '<button type="button" data-action="rpt-export" data-id="pdf">PDF</button>' +
      '<button type="button" data-action="rpt-export" data-id="print">Print</button>' +
    "</div></div>";
};

SC.rptActions = function (module, reportId) {
  var base = module === "crm" ? "#crm/reports" : "#sales/reports";
  return SC.rptExportMenu() +
    '<button class="btn btn-sm" data-action="rpt-save" data-id="' + (reportId || "") + '">Save</button>' +
    (String(reportId || "").indexOf("saved-") === 0
      ? '<button class="btn btn-sm" data-action="rpt-pin-dash" data-module="' + module + '" data-id="' + SC.esc(String(reportId).replace("saved-", "")) + '">Pin to dashboard</button>'
      : "") +
    '<button class="btn btn-sm" data-action="rpt-schedule">Schedule</button>' +
    '<button class="btn btn-sm" data-action="rpt-compare-toggle">Compare</button>' +
    '<a class="btn btn-sm" href="' + base + '/builder">Create Report</a>' +
    '<a class="btn btn-sm" href="' + base + '?view=saved">Saved Reports</a>';
};

SC.rptPeriodBar = function (module) {
  var st = SC.ensureReportState();
  var periods = ["Today", "Yesterday", "This Week", "This Month", "Last Month", "This Quarter", "This Year", "Custom Range"];
  var f = st.filters || {};
  var moreOpen = !!st.moreFilters;
  var primary = module === "crm"
    ? [
        ["territory", "Territory", ["All Territories", "West", "South", "North", "East"]],
        ["team", "Team", ["All Teams", "Team A", "Team B"]],
        ["owner", "Employee", ["All Employees"].concat((SC_DATA.owners || []).map(function (o) { return o.name; }))],
        ["source", "Lead Source", ["All Sources", "Facebook", "Instagram", "WhatsApp", "Google Ads", "IndiaMART", "Justdial", "TradeIndia", "Website", "Referral", "Walk-in", "Manual"]]
      ]
    : [
        ["territory", "Territory", ["All Territories", "West", "South", "North", "East"]],
        ["team", "Team", ["All Teams", "Team A", "Team B"]],
        ["owner", "Salesperson", ["All Salespeople"].concat((SC_DATA.owners || []).map(function (o) { return o.name; }))],
        ["salesType", "Sales Type", ["All Sales Types"].concat(SC_DATA.salesTypes || ["B2B Sales"])]
      ];
  var more = module === "crm"
    ? [
        ["branch", "Branch", ["All Branches", "Pune HQ", "Mumbai", "Chennai", "Delhi"]],
        ["campaign", "Campaign", ["All Campaigns", "Industrial Automation Campaign", "Solar IoT Push", "IndiaMART Gateway Ads"]],
        ["product", "Product", ["All Products"].concat((SC_DATA.products || []).map(function (p) { return p.name; }).slice(0, 8))],
        ["salesType", "Sales Type", ["All Sales Types", "B2B Sales", "Enterprise Sales", "Field Sales", "Retail Sales"]],
        ["status", "Lead Status", ["All Statuses", "New", "Contacted", "Qualified", "Unqualified", "Converted", "Lost"]],
        ["temp", "Lead Temperature", ["All Temperatures", "Hot", "Warm", "Cold", "Dead"]]
      ]
    : [
        ["branch", "Branch", ["All Branches", "Pune HQ", "Mumbai", "Chennai", "Delhi"]],
        ["region", "Region", ["All Regions", "West", "South", "North", "East"]],
        ["customer", "Customer", ["All Customers"].concat((SC_DATA.customers || []).map(function (c) { return c.name; }).slice(0, 8))],
        ["product", "Product", ["All Products"].concat((SC_DATA.products || []).map(function (p) { return p.name; }).slice(0, 8))],
        ["category", "Product Category", ["All Categories", "Controllers", "Gateways", "Sensors", "Panels"]],
        ["stage", "Opportunity Stage", ["All Stages", "Qualification", "Quotation", "Negotiation", "Won", "Lost"]],
        ["orderStatus", "Order Status", ["All Order Statuses", "Confirmed", "Processing", "Fulfilled", "Cancelled"]]
      ];

  function sel(key, label, opts) {
    var cur = f[key] || opts[0];
    return '<label class="rpt-filter"><span>' + label + "</span><select class=\"select\" data-rpt-filter=\"" + key + "\">" +
      opts.map(function (o) { return "<option" + (o === cur ? " selected" : "") + ">" + SC.esc(o) + "</option>"; }).join("") +
      "</select></label>";
  }

  return '<div class="rpt-filters">' +
    '<div class="rpt-filter-row">' +
      '<label class="rpt-filter"><span>Date</span><select class="select" data-rpt-period>' +
        periods.map(function (p) { return "<option" + (st.period === p ? " selected" : "") + ">" + p + "</option>"; }).join("") +
      "</select></label>" +
      primary.map(function (p) { return sel(p[0], p[1], p[2]); }).join("") +
      '<button class="btn btn-sm" data-action="rpt-more-filters">' + (moreOpen ? "Fewer Filters" : "More Filters") + "</button>" +
      '<button class="btn btn-sm" data-action="rpt-clear-filters">Clear All</button>' +
    "</div>" +
    (moreOpen ? '<div class="rpt-filter-row">' + more.map(function (p) { return sel(p[0], p[1], p[2]); }).join("") + "</div>" : "") +
    (st.compareOn
      ? '<div class="rpt-compare-strip">Compare with: <select class="select" data-rpt-compare>' +
        ["Previous Period", "Previous Month", "Previous Quarter", "Previous Year"].map(function (c) {
          return "<option" + (st.compare === c ? " selected" : "") + ">" + c + "</option>";
        }).join("") + "</select>" +
        '<span class="rpt-compare-pill">Current ₹72.5L · Prior ₹65.2L · <span class="ok">↑ 11.2%</span></span></div>'
      : "") +
  "</div>";
};

SC.rptKpi = function (label, value, delta, href) {
  var inner = '<div class="rpt-kpi-label">' + SC.esc(label) + "</div>" +
    '<div class="rpt-kpi-value">' + value + "</div>" +
    (delta ? '<div class="rpt-kpi-delta">' + delta + "</div>" : "");
  if (href) return '<a class="rpt-kpi" href="' + href + '">' + inner + "</a>";
  return '<div class="rpt-kpi">' + inner + "</div>";
};

SC.rptShell = function (opts) {
  opts = opts || {};
  var mod = opts.module || "crm";
  var meta = opts.meta || { name: "Report", desc: "" };
  var star = (SC.ensureReportState().favorites || []).indexOf(opts.id) >= 0;
  return SC.crumbs([
      { href: mod === "crm" ? "#crm/dashboard" : "#sales/dashboard", label: mod === "crm" ? "CRM" : "Sales" },
      { href: mod === "crm" ? "#crm/reports" : "#sales/reports", label: "Reports" },
      { href: "#", label: meta.name }
    ]) +
    SC.rptModuleSwitch(mod) +
    '<div class="rpt-head">' +
      "<div><h1>" + SC.esc(meta.name) +
      ' <button class="rpt-star' + (star ? " on" : "") + '" data-action="rpt-fav" data-id="' + SC.esc(opts.id || "") + '" title="Favorite">★</button></h1>' +
      '<div class="page-sub">' + SC.esc(meta.desc || "") + " · " + SC.esc(SC.ensureReportState().period) + "</div></div>" +
      '<div class="rpt-head-actions">' + SC.rptActions(mod, opts.id) + "</div>" +
    "</div>" +
    SC.rptPeriodBar(mod) +
    (opts.kpis || "") +
    (opts.charts || "") +
    (opts.table || "");
};

SC.currentReportKey = function () {
  var h = SC.parseHash ? SC.parseHash() : {};
  var segs = h.segs || [];
  return String(h.module || "sales") + "/reports/" + String(segs[2] || "list");
};

SC.rptVisibleColIdx = function (cols, reportKey) {
  var st = SC.ensureReportState();
  st.hiddenCols = st.hiddenCols || {};
  var hidden = st.hiddenCols[reportKey] || [];
  var hide = {};
  hidden.forEach(function (h) { hide[String(h).toLowerCase()] = true; });
  var vis = [];
  (cols || []).forEach(function (c, i) {
    if (!hide[String(c).toLowerCase()]) vis.push(i);
  });
  return vis.length ? vis : (cols || []).map(function (_, i) { return i; });
};

SC.rptTable = function (cols, rows, opts) {
  opts = opts || {};
  var st = SC.ensureReportState();
  var reportKey = opts.reportId || SC.currentReportKey();
  SC.state.rptColMeta = { reportId: reportKey, cols: cols.slice() };
  var visIdx = SC.rptVisibleColIdx(cols, reportKey);
  var visCols = visIdx.map(function (i) { return cols[i]; });
  var q = (st.tableSearch || "").toLowerCase();
  var filtered = rows;
  if (q) {
    filtered = rows.filter(function (r) {
      return visIdx.map(function (i) { return r.cells[i]; }).join(" ").replace(/<[^>]+>/g, "").toLowerCase().indexOf(q) >= 0;
    });
  }
  var page = st.page || 1;
  var size = st.pageSize || 10;
  var pages = Math.max(1, Math.ceil(filtered.length / size));
  if (page > pages) page = pages;
  var slice = filtered.slice((page - 1) * size, page * size);
  var totals = opts.totals;

  var html = '<div class="card rpt-table-card"><div class="rpt-table-tools">' +
    '<input class="input" placeholder="Search table…" data-rpt-table-search value="' + SC.esc(st.tableSearch || "") + '">' +
    '<span class="page-sub">' + filtered.length + " rows</span>" +
    '<button type="button" class="btn btn-sm" data-action="rpt-cols">Columns</button>' +
    "</div>" +
    '<div class="table-wrap rpt-table-wrap"><table class="data dense sticky-head"><thead><tr>';
  visCols.forEach(function (c) { html += "<th>" + SC.esc(c) + "</th>"; });
  html += "</tr></thead><tbody>";
  if (!slice.length) html += '<tr><td colspan="' + visCols.length + '"><div class="empty">No rows for current filters.</div></td></tr>';
  slice.forEach(function (r) {
    html += "<tr" + (r.cls ? ' class="' + r.cls + '"' : "") + ">";
    visIdx.forEach(function (i) { html += "<td>" + (r.cells[i] != null ? r.cells[i] : "") + "</td>"; });
    html += "</tr>";
  });
  if (totals) {
    html += '<tr class="rpt-total">';
    visIdx.forEach(function (i) { html += "<td>" + (totals[i] != null ? totals[i] : "") + "</td>"; });
    html += "</tr>";
  }
  html += "</tbody></table></div>" +
    '<div class="rpt-pager">' +
      '<button class="btn btn-sm" data-action="rpt-page" data-id="prev"' + (page <= 1 ? " disabled" : "") + ">Prev</button>" +
      "<span>Page " + page + " / " + pages + "</span>" +
      '<button class="btn btn-sm" data-action="rpt-page" data-id="next"' + (page >= pages ? " disabled" : "") + ">Next</button>" +
    "</div></div>";
  return html;
};

SC.rptHBar = function (items, key, labelKey) {
  var max = Math.max.apply(null, items.map(function (i) { return Number(i[key]) || 0; })) || 1;
  return '<div class="rpt-hbar">' + items.map(function (i) {
    var w = Math.max(4, (Number(i[key]) / max) * 100);
    return '<div class="rpt-hbar-row"><div class="rpt-hbar-label">' + SC.esc(i[labelKey]) +
      '</div><div class="rpt-hbar-track"><span style="width:' + w + '%"></span></div>' +
      '<div class="rpt-hbar-val">' + (typeof i.display !== "undefined" ? i.display : i[key]) + "</div></div>";
  }).join("") + "</div>";
};

SC.rptLine = function (items, key, labelKey) {
  var max = Math.max.apply(null, items.map(function (i) { return Number(i[key]) || 0; })) || 1;
  var pts = items.map(function (i, idx) {
    var x = items.length === 1 ? 50 : (idx / (items.length - 1)) * 100;
    var y = 100 - (Number(i[key]) / max) * 85 - 5;
    return x + "," + y;
  }).join(" ");
  return '<div class="rpt-line"><svg viewBox="0 0 100 100" preserveAspectRatio="none">' +
    '<polyline fill="none" stroke="var(--brand)" stroke-width="1.5" points="' + pts + '"/></svg>' +
    '<div class="rpt-line-labels">' + items.map(function (i) {
      return "<span>" + SC.esc(i[labelKey]) + "</span>";
    }).join("") + "</div></div>";
};

SC.rptSection = function (title, body) {
  return '<div class="card rpt-section"><div class="card-h">' + SC.esc(title) + '</div><div class="card-b">' + body + "</div></div>";
};

/* ─── Library home ──────────────────────────────────────────────────────── */
SC.rptLibrary = function (module) {
  var st = SC.ensureReportState();
  var catalog = module === "crm" ? SC.crmReportCatalog() : SC.salesReportCatalog();
  var view = (SC.parseHash().q && SC.parseHash().q.view) || st.libraryNav || "all";
  var side = [
    ["fav", "Favorites"], ["recent", "Recently Viewed"],
    [module === "crm" ? "crm" : "sales", module === "crm" ? "CRM Reports" : "Sales Reports"],
    ["mine", "My Reports"], ["shared", "Shared Reports"], ["custom", "Custom Reports"]
  ];
  var list = catalog.slice();
  if (view === "fav") list = catalog.filter(function (r) { return (st.favorites || []).indexOf(r.id) >= 0; });
  if (view === "recent") list = (st.recent || []).map(SC.reportById).filter(Boolean).filter(function (r) { return r.module === module; });
  if (view === "mine" || view === "shared" || view === "custom" || view === "saved") {
    var liveSaved = ((SC.state.savedReports && SC.state.savedReports[module]) || []).concat(SC.state.crmSavedReports && module === "crm" ? SC.state.crmSavedReports : []);
    var localSaved = (st.saved || []).filter(function (s) { return s.module === module; });
    var merged = liveSaved.length ? liveSaved : localSaved;
    list = merged.filter(function (s) {
      return (view !== "shared" || s.owner !== "You");
    }).map(function (s) {
      var key = s.report || s.report_key || s.dataset || ("saved-" + s.id);
      var r = SC.reportById(key) || { id: "saved-" + s.id, name: s.name, desc: s.description || "Saved report", module: s.module || module, cat: "Saved" };
      return Object.assign({}, r, { name: s.name, last: s.last || s.updated_at || "", owner: s.owner || "You", savedId: s.id, pinId: s.id });
    });
  }

  var cats = {};
  list.forEach(function (r) {
    var c = r.cat || "Other";
    (cats[c] = cats[c] || []).push(r);
  });

  var favs = catalog.filter(function (r) { return (st.favorites || []).indexOf(r.id) >= 0; }).slice(0, 6);

  var base = module === "crm" ? "#crm/reports" : "#sales/reports";
  return SC.crumbs([
      { href: module === "crm" ? "#crm/dashboard" : "#sales/dashboard", label: module === "crm" ? "CRM" : "Sales" },
      { href: base, label: "Reports" }
    ]) +
    SC.rptModuleSwitch(module) +
    SC.pageHead(
      module === "crm" ? "CRM Reports & Analytics" : "Sales Reports & Analytics",
      module === "crm"
        ? "Lead generation → response → qualification → Sent to Sales"
        : "Opportunity → pipeline → quote → win/loss → order → revenue → target → forecast",
      '<a class="btn btn-primary btn-sm" href="' + base + '/builder">Create Report</a> ' +
      '<a class="btn btn-sm" href="' + base + '?view=mine">Saved Reports</a> ' +
      '<button class="btn btn-sm" data-action="rpt-schedule">Schedule</button> ' +
      SC.rptExportMenu()
    ) +
    SC.rptPeriodBar(module) +
    (module === "crm" ? SC.pages.crmReportsDashboardKpis() : SC.pages.salesReportsDashboardKpis()) +
    (favs.length
      ? '<div class="rpt-fav-strip"><div class="rpt-fav-label">Favorite Reports</div><div class="rpt-fav-list">' +
        favs.map(function (r) {
          return '<a class="rpt-fav-chip" href="' + base + "/" + r.id + '">★ ' + SC.esc(r.name) + "</a>";
        }).join("") + "</div></div>"
      : "") +
    '<div class="rpt-library">' +
      '<aside class="rpt-lib-side">' +
        side.map(function (s) {
          var href = base + (s[0] === "crm" || s[0] === "sales" || s[0] === "all" ? "" : "?view=" + s[0]);
          var active = (view === s[0]) || ((view === "all" || !SC.parseHash().q || !SC.parseHash().q.view) && (s[0] === "crm" || s[0] === "sales"));
          return '<a class="rpt-lib-nav' + (active ? " active" : "") + '" href="' + href + '">' + SC.esc(s[1]) + "</a>";
        }).join("") +
      "</aside>" +
      '<div class="rpt-lib-main">' +
        Object.keys(cats).map(function (cat) {
          return '<div class="rpt-cat"><h3>' + SC.esc(cat) + "</h3>" +
            '<div class="rpt-list">' + cats[cat].map(function (r) {
              var star = (st.favorites || []).indexOf(r.id) >= 0;
              return '<a class="rpt-row" href="' + base + "/" + r.id + '">' +
                '<div class="rpt-row-main"><strong>' + SC.esc(r.name) + "</strong>" +
                '<span class="page-sub">' + SC.esc(r.desc) + "</span></div>" +
                '<div class="rpt-row-meta">' +
                  '<span class="chip">' + SC.esc((r.module || module).toUpperCase()) + "</span>" +
                  '<span class="page-sub">' + SC.esc(r.last || r.owner || "System") + "</span>" +
                  (r.pinId ? '<button type="button" class="btn btn-sm" data-action="rpt-pin-dash" data-module="' + module + '" data-id="' + r.pinId + '" data-name="' + SC.esc(r.name) + '">Pin</button>' : "") +
                  '<button type="button" class="rpt-star' + (star ? " on" : "") + '" data-action="rpt-fav" data-id="' + r.id + '">★</button>' +
                "</div></a>";
            }).join("") + "</div></div>";
        }).join("") +
      "</div>" +
    "</div>";
};

SC.pages.crmReportsDashboardKpis = function () {
  return '<div class="rpt-kpi-row">' +
    SC.rptKpi("Leads Generated", "832", "↑ 8.4%", "#crm/leads") +
    SC.rptKpi("Qualified Leads", "286", "↑ 5.1%", "#crm/leads") +
    SC.rptKpi("Sent to Sales", "180", "↑ 3.2%", "#sales/opportunities") +
    SC.rptKpi("Qualification %", "34.4%", "↑ 1.8%") +
    SC.rptKpi("Avg Response Time", "1h 48m", "↓ 12m") +
    SC.rptKpi("Follow-ups Due", "23", "", "#crm/activities") +
    SC.rptKpi("SLA Compliance", "84.6%", "↑ 2.4%") +
    SC.rptKpi("Lead Conversion %", "21.6%", "↑ 0.9%") +
  "</div>";
};

SC.pages.salesReportsDashboardKpis = function () {
  return '<div class="rpt-kpi-row">' +
    SC.rptKpi("Revenue", "₹72.5L", "↑ 11.2%", "#sales/reports/sales-revenue") +
    SC.rptKpi("Target", "₹1 Cr", "72.5%", "#sales/reports/sales-target") +
    SC.rptKpi("Win Rate", "42.8%", "↑ 3.1%", "#sales/reports/sales-wonlost") +
    SC.rptKpi("Pipeline", "₹1.82 Cr", "", "#sales/reports/sales-pipeline") +
    SC.rptKpi("Won Deals", "52", "↑ 4", "#sales/opportunities?view=won") +
    SC.rptKpi("Quotes → Orders", "41.3%", "", "#sales/reports/sales-quote-conv") +
    SC.rptKpi("Forecast", "₹84L", "Gap ₹16L", "#sales/reports/sales-forecast") +
    SC.rptKpi("New Customers", "14", "After Deal Won", "#sales/reports/sales-new-cust") +
  "</div>";
};

/* ─── Report pages: CRM ─────────────────────────────────────────────────── */
SC.pages.crmReportView = function (id) {
  SC.markReportViewed(id);
  var meta = SC.reportById(id) || { name: id, desc: "", module: "crm" };
  var m = SC.reportMock;

  if (id === "crm-dashboard" || id === "dashboard") {
    return SC.rptShell({
      id: "crm-dashboard", module: "crm", meta: meta,
      kpis: SC.pages.crmReportsDashboardKpis(),
      charts: '<div class="rpt-grid-2">' +
        SC.rptSection("Leads by Source", SC.rptHBar(m.sources.slice(0, 8), "leads", "source")) +
        SC.rptSection("CRM Conversion Funnel", SC.funnelChart([
          { stage: "Lead Created", value: 832 }, { stage: "Contacted", value: 620 },
          { stage: "Need Assessed", value: 410 }, { stage: "Demo", value: 320 },
          { stage: "Qualified", value: 280 }, { stage: "Sent to Sales", value: 180 }
        ])) + "</div>" +
        '<div class="rpt-bridge card"><div class="card-b">' +
        "<strong>CRM stops at Sent to Sales</strong> · 180 opportunities continue in " +
        '<a href="#sales/reports">Sales Reports</a></div></div>',
      table: SC.rptTable(["Report", "Focus"], [
        { cells: ['<a href="#crm/reports/crm-source">Lead Source</a>', "Origin & conversion"] },
        { cells: ['<a href="#crm/reports/crm-qualification">Qualification</a>', "Score & intent"] },
        { cells: ['<a href="#crm/reports/crm-response">Response Time</a>', "SLA"] },
        { cells: ['<a href="#crm/reports/crm-employee">Employee Performance</a>', "CRM effectiveness"] }
      ])
    });
  }

  if (id === "crm-source") {
    var rows = m.sources.map(function (s) {
      return { cells: [
        '<a href="#crm/leads">' + SC.esc(s.source) + " – " + s.leads + " Leads</a>",
        String(s.leads), String(s.contacted), String(s.qualified), String(s.sent), s.conv.toFixed(1) + "%"
      ]};
    });
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Total Leads", "832", "", "#crm/leads") +
        SC.rptKpi("Qualified", "286", "", "#crm/leads") +
        SC.rptKpi("Sent to Sales", "180", "", "#sales/opportunities") +
        SC.rptKpi("Best Source", "Referral", "46.2% conv") + "</div>",
      charts: '<div class="rpt-grid-3">' +
        SC.rptSection("Leads by Source", SC.barChart(m.sources.map(function (s) { return { label: s.source.slice(0, 6), value: s.leads }; }), "value", "label")) +
        SC.rptSection("Qualified by Source", SC.rptHBar(m.sources.map(function (s) { return { source: s.source, qualified: s.qualified }; }), "qualified", "source")) +
        SC.rptSection("Source Conversion %", SC.rptHBar(m.sources.map(function (s) { return { source: s.source, conv: s.conv, display: s.conv + "%" }; }), "conv", "source")) +
        "</div>",
      table: SC.rptTable(["Source", "Leads", "Contacted", "Qualified", "Sent to Sales", "Conversion %"], rows, {
        totals: ["Total", "832", "693", "322", "196", "21.6%"]
      })
    });
  }

  if (id === "crm-qualification") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Total Leads", "832") + SC.rptKpi("Qualification Started", "510") +
        SC.rptKpi("Qualified", "286", "", "#crm/leads") + SC.rptKpi("Disqualified", "94") +
        SC.rptKpi("Nurture", "72") + SC.rptKpi("Sent to Sales", "180") +
        SC.rptKpi("Avg Qual Score", "74%") + "</div>",
      charts: SC.rptSection("Qualification path", SC.funnelChart([
        { stage: "New Leads", value: 832 }, { stage: "Contacted", value: 620 },
        { stage: "Need Assessed", value: 410 }, { stage: "Demo", value: 320 },
        { stage: "Qualified", value: 280 }, { stage: "Sent to Sales", value: 180 }
      ])),
      table: SC.rptTable(["Lead", "Company", "Owner", "Score", "Qualification Status", "Buying Intent", "Result"], [
        { cells: ["Rahul Sharma", "ABC Industries", "Anjali Mehta", "88%", SC.statusChip("Qualified"), "Confirmed", "Converted"] },
        { cells: ["Sneha Kapoor", "GreenField Solar", "Rohan Iyer", "90%", SC.statusChip("Qualified"), "Confirmed", "Ready"] },
        { cells: ["Ravi Menon", "Orbit Textiles", "Meera Kapoor", "35%", SC.statusChip("Nurture"), "—", "Nurture"] },
        { cells: ["Kabir Singh", "Rays Technologies", "Rohan Iyer", "62%", SC.statusChip("In Progress"), "Warm", "Assessing"] },
        { cells: ["Omar Farouk", "Trade Desk East", "Meera Kapoor", "20%", SC.statusChip("Disqualified"), "—", "Lost"] }
      ])
    });
  }

  if (id === "crm-conversion") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Lead→Contact %", "74.5%", "↑ 2.1%") +
        SC.rptKpi("Contact→Qualified %", "45.2%", "↑ 1.4%") +
        SC.rptKpi("Qualified→Sales %", "64.3%", "↓ 0.8%") +
        SC.rptKpi("Overall CRM Conversion %", "21.6%", "↑ 0.9%") + "</div>" +
        '<div class="rpt-compare-strip">This Month vs Last Month · Conversion 21.6% vs 20.7% · <span class="ok">↑ 0.9 pts</span></div>',
      charts: SC.rptSection("CRM funnel", SC.funnelChart([
        { stage: "Lead Created", value: 832 }, { stage: "Contacted", value: 620 },
        { stage: "Qualified", value: 280 }, { stage: "Final Qualified", value: 210 },
        { stage: "Sent to Sales", value: 180 }
      ])),
      table: SC.rptTable(["Stage", "This Month", "Last Month", "Change"], [
        { cells: ["Lead Created", "832", "790", "↑ 5.3%"] },
        { cells: ["Contacted", "620", "580", "↑ 6.9%"] },
        { cells: ["Qualified", "280", "255", "↑ 9.8%"] },
        { cells: ["Sent to Sales", "180", "168", "↑ 7.1%"] }
      ])
    });
  }

  if (id === "crm-ageing" || id === "crm-register" || id === "crm-new" || id === "crm-unassigned" || id === "crm-assigned" || id === "crm-status" || id === "crm-owner" || id === "crm-territory" || id === "crm-product") {
    var leads = (SC_DATA.crmLeads || []).map(function (l) {
      var days = Math.floor(Math.random() * 45) + 1;
      return {
        cls: days > 30 ? "rpt-stale" : "",
        cells: [
          '<a href="#crm/leads/' + SC.esc(l.id) + '">' + SC.esc(l.contact || l.id) + "</a>",
          SC.esc(l.owner || "—"),
          SC.statusChip(typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(l) : l.status),
          days + "d",
          SC.esc(l.last_activity || "—"),
          SC.esc(l.next_follow_up || "—")
        ]
      };
    });
    var kpis = id === "crm-ageing"
      ? '<div class="rpt-kpi-row">' + m.ageing.map(function (b) {
          return SC.rptKpi(b.bucket, String(b.count));
        }).join("") + "</div>"
      : '<div class="rpt-kpi-row">' +
        SC.rptKpi("Leads in view", String(leads.length), "", "#crm/leads") +
        SC.rptKpi("Hot", "38") + SC.rptKpi("Warm", "54") + SC.rptKpi("Cold", "22") + "</div>";
    return SC.rptShell({
      id: id, module: "crm", meta: meta, kpis: kpis,
      charts: id === "crm-ageing" ? SC.rptSection("Ageing buckets", SC.barChart(m.ageing.map(function (b) {
        return { label: b.bucket, value: b.count };
      }), "value", "label")) : SC.rptSection("By status", SC.funnelChart([
        { stage: "New", value: 120 }, { stage: "Contacted", value: 210 }, { stage: "Qualified", value: 180 },
        { stage: "Converted", value: 90 }, { stage: "Lost / Nurture", value: 70 }
      ])),
      table: SC.rptTable(["Lead", "Owner", "Current Stage", "Days Open", "Last Activity", "Next Follow-up"], leads)
    });
  }

  if (id === "crm-response") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Avg First Response", "1h 48m", "↓ 12m") +
        SC.rptKpi("Best Response", "22m", "Vikram Shah") +
        SC.rptKpi("SLA Breaches", "47", "↑ 3") +
        SC.rptKpi("Not Contacted", "38", "", "#crm/leads") + "</div>",
      charts: SC.rptSection("Compliance by employee", SC.rptHBar(m.response.map(function (r) {
        return { name: r.name, compliance: r.compliance, display: r.compliance + "%" };
      }), "compliance", "name")),
      table: SC.rptTable(["Employee", "Leads Assigned", "Average Response Time", "Within SLA", "SLA Breached", "Compliance %"], m.response.map(function (r) {
        return { cells: [SC.esc(r.name), String(r.leads), r.avg, String(r.within), String(r.breach), r.compliance + "%"] };
      }))
    });
  }

  if (id === "crm-followups") {
    var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "today";
    var tabs = { today: "Today's", upcoming: "Upcoming", overdue: "Overdue", completed: "Completed", missed: "Missed" };
    var filtered = m.followups.filter(function (f) {
      if (tab === "today") return /Due|Today/i.test(f.status + f.due);
      if (tab === "upcoming") return /Upcoming|Tomorrow/i.test(f.status + f.due);
      if (tab === "overdue") return /Overdue/i.test(f.status);
      if (tab === "completed") return /Completed/i.test(f.status);
      if (tab === "missed") return /Missed|Overdue/i.test(f.status + f.outcome);
      return true;
    });
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Today", "12") + SC.rptKpi("Upcoming", "28") +
        SC.rptKpi("Overdue", "9", "⚠") + SC.rptKpi("Completed", "64") + SC.rptKpi("Missed", "7") + "</div>" +
        '<div class="tabs">' + Object.keys(tabs).map(function (t) {
          return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/reports/crm-followups?tab=' + t + '">' + tabs[t] + "</a>";
        }).join("") + "</div>",
      table: SC.rptTable(["Lead", "Owner", "Follow-up Type", "Due Date", "Status", "Outcome", "Next Action"], filtered.map(function (f) {
        return { cls: /Overdue/i.test(f.status) ? "rpt-stale" : "", cells: [
          SC.esc(f.lead), SC.esc(f.owner), SC.esc(f.type), SC.esc(f.due), SC.statusChip(f.status), SC.esc(f.outcome), SC.esc(f.next)
        ]};
      }))
    });
  }

  if (id === "crm-activity") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Calls", "156") + SC.rptKpi("Meetings", "40") + SC.rptKpi("Demos", "25") +
        SC.rptKpi("Site Visits", "8") + SC.rptKpi("WhatsApp", "210") + SC.rptKpi("Emails", "184") +
        SC.rptKpi("Tasks", "96") + SC.rptKpi("Follow-ups", "96") + "</div>",
      table: SC.rptTable(["Employee", "Calls", "Meetings", "Demos", "Follow-ups", "Completed Tasks", "Overdue Activities"], m.activities.map(function (a) {
        return { cells: [SC.esc(a.name), String(a.calls), String(a.meetings), String(a.demos), String(a.followups), String(a.completed), String(a.overdue)] };
      }))
    });
  }

  if (id === "crm-demo") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Scheduled", "18") + SC.rptKpi("Completed", "25") + SC.rptKpi("Cancelled", "4") +
        SC.rptKpi("Interested", "16") + SC.rptKpi("Not Interested", "5") + SC.rptKpi("Follow-up Required", "9") + "</div>",
      table: SC.rptTable(["Lead", "Company", "Demo Date", "Salesperson", "Outcome", "Interest Level", "Next Action"], m.demos.map(function (d) {
        return { cells: [SC.esc(d.lead), SC.esc(d.company), d.date, SC.esc(d.person), SC.statusChip(d.outcome), SC.esc(d.interest), SC.esc(d.next)] };
      }))
    });
  }

  if (id === "crm-campaign") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Campaigns", "3") + SC.rptKpi("Leads", "115") + SC.rptKpi("Qualified", "25") +
        SC.rptKpi("Sent to Sales", "9") + SC.rptKpi("Best Conv", "11.9%") + "</div>",
      charts: SC.rptSection("Campaign conversion", SC.rptHBar(m.campaigns.map(function (c) {
        return { name: c.name, conv: c.conv, display: c.conv + "%" };
      }), "conv", "name")),
      table: SC.rptTable(["Campaign", "Channel", "Leads", "Qualified", "Sent to Sales", "Cost", "Conversion %"], m.campaigns.map(function (c) {
        return { cells: [
          '<a href="#crm/campaigns/' + SC.esc(c.name) + '">' + SC.esc(c.name) + "</a>",
          SC.esc(c.channel), String(c.leads), String(c.qualified), String(c.sent), SC.inr(c.cost), c.conv + "%"
        ]};
      }))
    });
  }

  if (id === "crm-lost") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Disqualified / Lost", "156") + SC.rptKpi("Top Reason", "No Requirement", "22%") +
        SC.rptKpi("% of Leads", "18.8%") + "</div>",
      charts: '<div class="rpt-grid-2">' +
        SC.rptSection("Reasons", SC.rptHBar(m.lostReasons.map(function (r) {
          return { reason: r.reason, count: r.count, display: r.count + " (" + r.pct + "%)" };
        }), "count", "reason")) +
        SC.rptSection("Share", SC.barChart(m.lostReasons.slice(0, 6).map(function (r) {
          return { label: r.reason.slice(0, 8), value: r.count };
        }), "value", "label")) + "</div>",
      table: SC.rptTable(["Reason", "Lead Count", "Percentage"], m.lostReasons.map(function (r) {
        return { cells: [SC.esc(r.reason), String(r.count), r.pct + "%"] };
      }))
    });
  }

  if (id === "crm-employee") {
    return SC.rptShell({
      id: id, module: "crm", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Employees", "5") + SC.rptKpi("Avg Conversion", "24.2%") +
        SC.rptKpi("Avg Response", "1h 58m") + SC.rptKpi("Overdue Follow-ups", "16") + "</div>",
      charts: SC.rptSection("Sent to Sales by employee", SC.rptHBar(m.crmEmployees, "sent", "name")),
      table: SC.rptTable(["Employee", "Assigned Leads", "Contacted", "Qualified", "Sent to Sales", "Conversion %", "Avg Response", "Overdue Follow-ups"], m.crmEmployees.map(function (e) {
        return { cells: [SC.esc(e.name), String(e.assigned), String(e.contacted), String(e.qualified), String(e.sent), e.conv + "%", e.resp, String(e.overdue)] };
      }))
    });
  }

  return SC.rptShell({
    id: id, module: "crm", meta: meta,
    kpis: SC.pages.crmReportsDashboardKpis(),
    table: SC.rptTable(["Message"], [{ cells: ["Report layout ready — mock data for " + SC.esc(meta.name)] }])
  });
};

/* ─── Report pages: Sales ───────────────────────────────────────────────── */
SC.pages.salesReportView = function (id) {
  SC.markReportViewed(id);
  var meta = SC.reportById(id) || { name: id, desc: "", module: "sales" };
  var m = SC.reportMock;

  if (id === "sales-dashboard" || id === "dashboard") {
    return SC.rptShell({
      id: "sales-dashboard", module: "sales", meta: meta,
      kpis: SC.pages.salesReportsDashboardKpis(),
      charts: '<div class="rpt-grid-2">' +
        SC.rptSection("Revenue over time", SC.rptLine(m.revenuePeriods, "revenue", "period")) +
        SC.rptSection("Pipeline by stage", SC.funnelChart(m.pipeline.filter(function (p) {
          return p.stage !== "Lost";
        }).map(function (p) { return { stage: p.stage, value: p.deals }; }))) +
        "</div>" +
        '<div class="rpt-bridge card"><div class="card-b">' +
        "<strong>Sales begins at Opportunity Created</strong> · Upstream volume from " +
        '<a href="#crm/reports/crm-conversion">CRM Conversion</a> · 180 Sent to Sales → 180 Opportunities</div></div>',
      table: SC.rptTable(["Shortcut", "Opens"], [
        { cells: ['<a href="#sales/reports/sales-revenue">Revenue</a>', "Period revenue"] },
        { cells: ['<a href="#sales/reports/sales-target">Target vs Achievement</a>', "72.5%"] },
        { cells: ['<a href="#sales/reports/sales-forecast">Forecast</a>', "₹84L · Gap ₹16L"] },
        { cells: ['<a href="#sales/reports/sales-wonlost">Won / Lost</a>', "Win rate 42.8%"] }
      ])
    });
  }

  if (id === "sales-revenue" || id === "sales-daily" || id === "sales-monthly" || id === "sales-quarterly" || id === "sales-annual") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Total Revenue", "₹72.5L", "↑ 11.2%") +
        SC.rptKpi("Previous Period", "₹65.2L") +
        SC.rptKpi("Growth %", "11.2%", "↑") +
        SC.rptKpi("Won Deals", "52", "", "#sales/opportunities?view=won") +
        SC.rptKpi("Avg Deal Value", "₹1.39L") +
        SC.rptKpi("New Customers", "14", "", "#sales/reports/sales-new-cust") + "</div>",
      charts: SC.rptSection("Revenue over time", SC.rptLine(m.revenuePeriods, "revenue", "period")),
      table: SC.rptTable(["Period", "Revenue", "Deals Won", "Average Deal", "Growth %"], m.revenuePeriods.map(function (p) {
        return { cells: [p.period, SC.inr(p.revenue), String(p.deals), SC.inr(p.avg), (p.growth >= 0 ? "↑ " : "↓ ") + Math.abs(p.growth) + "%"] };
      }), { totals: ["Total", SC.inr(30870000), "66", "—", "—"] })
    });
  }

  if (id === "sales-target") {
    var view = (SC.parseHash().q && SC.parseHash().q.view) || "employee";
    var views = { employee: "Employee", team: "Team", territory: "Territory", branch: "Branch", product: "Product", company: "Company" };
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Target", "₹1,00,00,000") +
        SC.rptKpi("Achieved", "₹72,50,000", "↑ 11.2%") +
        SC.rptKpi("Remaining", "₹27,50,000") +
        SC.rptKpi("Achievement", "72.5%") + "</div>" +
        '<div class="tabs">' + Object.keys(views).map(function (v) {
          return '<a class="tab' + (view === v ? " active" : "") + '" href="#sales/reports/sales-target?view=' + v + '">' + views[v] + "</a>";
        }).join("") + "</div>",
      charts: SC.rptSection("Achievement %", SC.rptHBar(m.targets.map(function (t) {
        return { name: t.name, pct: t.pct, display: t.pct + "%" };
      }), "pct", "name")),
      table: SC.rptTable(["Employee", "Target", "Achieved", "Remaining", "Achievement %", "Status"], m.targets.map(function (t) {
        return { cells: [SC.esc(t.name), SC.inr(t.target), SC.inr(t.achieved), SC.inr(t.remaining), t.pct + "%", SC.statusChip(t.status)] };
      }))
    });
  }

  if (id === "sales-pipeline") {
    var open = m.pipeline.filter(function (p) { return p.stage !== "Won" && p.stage !== "Lost"; });
    var totalVal = open.reduce(function (s, p) { return s + p.value; }, 0);
    var weighted = open.reduce(function (s, p) { return s + p.weighted; }, 0);
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Total Pipeline", SC.inr(totalVal), "", "#sales/pipeline") +
        SC.rptKpi("Weighted Pipeline", SC.inr(weighted)) +
        SC.rptKpi("Opportunities", String(open.reduce(function (s, p) { return s + p.deals; }, 0))) +
        SC.rptKpi("Avg Deal Value", "₹2.84L") +
        SC.rptKpi("Avg Deal Age", "9.2 days") + "</div>",
      charts: SC.rptSection("Pipeline stages", SC.funnelChart(open.map(function (p) { return { stage: p.stage, value: p.deals }; }))),
      table: SC.rptTable(["Stage", "Deals", "Value", "Weighted Value", "Average Days"], m.pipeline.map(function (p) {
        return { cells: [SC.esc(p.stage), String(p.deals), SC.inr(p.value), SC.inr(p.weighted), String(p.days)] };
      }))
    });
  }

  if (id === "sales-pipe-age" || id === "sales-opps") {
    var opps = (SC_DATA.opportunities || []).map(function (o) {
      var days = Number(o.days) || Math.floor(Math.random() * 40) + 1;
      return {
        cls: days > 30 ? "rpt-stale" : "",
        cells: [
          '<a href="#sales/opportunities/' + SC.esc(o.id) + '">' + SC.esc(o.name) + "</a>",
          SC.esc(o.company), SC.statusChip(o.stage), SC.esc(o.owner),
          SC.inr(o.offer || o.amount), String(o.prob || 40) + "%",
          SC.esc(o.close || "—"), days + "d"
        ]
      };
    });
    var buckets = '<div class="rpt-kpi-row">' +
      SC.rptKpi("0–7", "18") + SC.rptKpi("8–15", "22") + SC.rptKpi("16–30", "14") +
      SC.rptKpi("31–60", "9") + SC.rptKpi("60+", "4") + "</div>";
    return SC.rptShell({
      id: id, module: "sales", meta: meta, kpis: buckets,
      table: SC.rptTable(["Opportunity", "Customer", "Stage", "Owner", "Value", "Probability", "Expected Close", "Days Open"], opps)
    });
  }

  if (id === "sales-forecast") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Target", "₹1 Cr") + SC.rptKpi("Closed Won", "₹42L") +
        SC.rptKpi("Commit", "₹24L") + SC.rptKpi("Best Case", "₹18L") +
        SC.rptKpi("Weighted Pipeline", "₹20L") + SC.rptKpi("Forecast", "₹84L") +
        SC.rptKpi("Gap to Target", "₹16L", "⚠") + "</div>",
      charts: SC.rptSection("Forecast stack", SC.rptHBar([
        { label: "Closed Won", v: 42, display: "₹42L" },
        { label: "Commit", v: 24, display: "₹24L" },
        { label: "Best Case", v: 18, display: "₹18L" },
        { label: "Weighted", v: 20, display: "₹20L" },
        { label: "Gap", v: 16, display: "₹16L" }
      ], "v", "label")),
      table: SC.rptTable(["View", "Target", "Forecast", "Gap"], [
        { cells: ["Company", "₹1 Cr", "₹84L", "₹16L"] },
        { cells: ["West", "₹40L", "₹36L", "₹4L"] },
        { cells: ["South", "₹25L", "₹21L", "₹4L"] },
        { cells: ["Team A", "₹55L", "₹48L", "₹7L"] },
        { cells: ["Anjali Mehta", "₹25L", "₹22L", "₹3L"] }
      ])
    });
  }

  if (id === "sales-wonlost") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Won Deals", "52", "", "#sales/opportunities?view=won") +
        SC.rptKpi("Lost Deals", "28", "", "#sales/opportunities?view=lost") +
        SC.rptKpi("Win Rate", "42.8%", "↑ 3.1%") +
        SC.rptKpi("Won Value", "₹72.5L") +
        SC.rptKpi("Lost Value", "₹24.0L") + "</div>",
      charts: '<div class="rpt-grid-2">' +
        SC.rptSection("Win vs Loss", SC.barChart([
          { label: "Won", value: 52 }, { label: "Lost", value: 28 }
        ], "value", "label")) +
        SC.rptSection("Lost reasons", SC.rptHBar(m.lostSales.map(function (r) {
          return { reason: r.reason, count: r.count };
        }), "count", "reason")) + "</div>",
      table: SC.rptTable(["Reason", "Count", "Lost Value"], m.lostSales.map(function (r) {
        return { cells: [SC.esc(r.reason), String(r.count), SC.inr(r.value)] };
      }))
    });
  }

  if (id === "sales-quotes" || id === "sales-quote-conv" || id === "sales-discount") {
    var quotes = (SC_DATA.quotes || []).map(function (q) {
      return { cells: [
        '<a href="#sales/quotations/' + SC.esc(q.id) + '">' + SC.esc(q.id) + "</a>",
        SC.esc(q.customer), SC.esc(q.oppId || "—"), SC.inr(q.total),
        (q.discount != null ? q.discount + "%" : "6%"), SC.statusChip(q.status),
        SC.esc(q.owner || "—"), SC.esc(q.date || q.created || "—"), SC.esc(q.valid || "30 days")
      ]};
    });
    if (!quotes.length) {
      quotes = [
        { cells: ["QT-7721", "ABC Industries", "OPP-2026-1024", SC.inr(1175000), "6%", SC.statusChip("Negotiation"), "Anjali Mehta", "18 Aug 2026", "30 days"] },
        { cells: ["QT-7730", "Helios Energy", "OPP-2048", SC.inr(346920), "4%", SC.statusChip("Sent"), "Anjali Mehta", "17 Aug 2026", "15 days"] },
        { cells: ["QT-7718", "SmartWorks Pvt Ltd", "OPP-2041", SC.inr(570000), "2%", SC.statusChip("Accepted"), "Priya Nair", "15 Aug 2026", "30 days"] }
      ];
    }
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Created", "48") + SC.rptKpi("Sent", "41") + SC.rptKpi("Accepted", "22") +
        SC.rptKpi("Rejected", "8") + SC.rptKpi("Expired", "5") + SC.rptKpi("Negotiation", "9") +
        SC.rptKpi("Quote→Order %", "41.3%") + "</div>" +
        (id === "sales-quote-conv"
          ? SC.rptSection("Quotation funnel", SC.funnelChart([
              { stage: "Created", value: 48 }, { stage: "Sent", value: 41 }, { stage: "Viewed", value: 33 },
              { stage: "Negotiated", value: 26 }, { stage: "Accepted", value: 22 }, { stage: "Order", value: 20 }
            ]))
          : ""),
      table: SC.rptTable(["Quote No", "Customer", "Opportunity", "Amount", "Discount", "Status", "Owner", "Created", "Validity"], quotes)
    });
  }

  if (id === "sales-orders") {
    var orders = (SC_DATA.orders || []).map(function (o) {
      return { cells: [
        '<a href="#sales/orders/' + SC.esc(o.id) + '">' + SC.esc(o.id) + "</a>",
        SC.esc(o.customer), SC.esc(o.oppId || "—"), SC.inr(o.value || o.amount),
        SC.esc(o.date || "—"), SC.esc(o.delivery || "—"), SC.statusChip(o.status), SC.esc(o.owner || "—")
      ]};
    });
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Created", "36") + SC.rptKpi("Confirmed", "28") + SC.rptKpi("Pending", "6") +
        SC.rptKpi("Fulfilled", "19") + SC.rptKpi("Cancelled", "3") + SC.rptKpi("Delayed", "4") + "</div>",
      table: SC.rptTable(["SO Number", "Customer", "Opportunity", "Amount", "Order Date", "Expected Delivery", "Status", "Salesperson"], orders.length ? orders : [
        { cells: ["SO-437", "Helios Energy", "—", SC.inr(346920), "18 Aug", "25 Aug", SC.statusChip("Confirmed"), "Anjali Mehta"] }
      ])
    });
  }

  if (id === "sales-products" || id === "sales-rev-product") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Top Product", "IoT Controller") + SC.rptKpi("Product Revenue", "₹1.25 Cr") +
        SC.rptKpi("SKUs Sold", "5") + "</div>",
      charts: '<div class="rpt-grid-2">' +
        SC.rptSection("Revenue by Product", SC.rptHBar(m.products.map(function (p) {
          return { product: p.product, revenue: p.revenue, display: SC.inr(p.revenue) };
        }), "revenue", "product")) +
        SC.rptSection("Quantity by Product", SC.barChart(m.products.map(function (p) {
          return { label: p.product.split(" ")[0], value: p.qty };
        }), "value", "label")) + "</div>",
      table: SC.rptTable(["Product", "Quantity Sold", "Revenue", "Average Price", "Deals", "Customers"], m.products.map(function (p) {
        return { cells: [SC.esc(p.product), String(p.qty), SC.inr(p.revenue), SC.inr(p.avg), String(p.deals), String(p.customers)] };
      }))
    });
  }

  if (id === "sales-customers" || id === "sales-rev-customer" || id === "sales-new-cust") {
    var custs = (SC_DATA.customers || []).map(function (c) {
      return { cells: [
        '<a href="#sales/customers/' + SC.esc(c.id) + '">' + SC.esc(c.name) + "</a>",
        String(c.orders || 2), SC.inr(c.revenue || c.lifetime || 500000),
        SC.inr(c.avgOrder || 250000), SC.esc(c.last || "Aug 2026"), SC.esc(c.owner || "—")
      ]};
    });
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("New Customers", "14", "After Deal Won only") +
        SC.rptKpi("Repeat", "31") + SC.rptKpi("High Value", "9") +
        SC.rptKpi("Dormant", "6") + SC.rptKpi("Growing", "11") + SC.rptKpi("Declining", "4") + "</div>",
      table: SC.rptTable(["Customer", "Orders", "Revenue", "Average Order", "Last Purchase", "Salesperson"], custs.length ? custs : [
        { cells: ["Nova Automation", "4", SC.inr(1140000), SC.inr(285000), "02 Aug 2026", "Vikram Shah"] }
      ])
    });
  }

  if (id === "sales-territory" || id === "sales-rev-territory") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("West", "78% of target") + SC.rptKpi("South", "71%") +
        SC.rptKpi("North", "84%") + SC.rptKpi("East", "52%") + "</div>",
      table: SC.rptTable(["Territory", "Target", "Revenue", "Achievement %", "Pipeline", "Customers", "Salespeople"], [
        { cells: ['<a href="#sales/reports/sales-person">West</a>', SC.inr(4000000), SC.inr(3120000), "78%", SC.inr(6200000), "42", "3"] },
        { cells: ["South", SC.inr(2500000), SC.inr(1775000), "71%", SC.inr(3100000), "28", "2"] },
        { cells: ["North", SC.inr(2200000), SC.inr(1848000), "84%", SC.inr(2900000), "24", "2"] },
        { cells: ["East", SC.inr(1300000), SC.inr(676000), "52%", SC.inr(1800000), "11", "1"] }
      ])
    });
  }

  if (id === "sales-person" || id === "sales-rev-person") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Leader", "Vikram Shah", "109.5%") +
        SC.rptKpi("Avg Win Rate", "42.8%") +
        SC.rptKpi("Avg Cycle", "21 days") + "</div>",
      charts: SC.rptSection("Leaderboard — Achievement %", SC.rptHBar(m.targets.map(function (t) {
        return { name: t.name, pct: t.pct, display: t.pct + "%" };
      }), "pct", "name")),
      table: SC.rptTable(["Employee", "Target", "Revenue", "Achievement %", "Pipeline", "Deals Won", "Win Rate", "Avg Deal", "Avg Cycle"], [
        { cells: ["Vikram Shah", SC.inr(2200000), SC.inr(2410000), "109.5%", SC.inr(1800000), "9", "48%", SC.inr(267777), "18d"] },
        { cells: ["Priya Nair", SC.inr(1800000), SC.inr(1620000), "90.0%", SC.inr(1400000), "7", "44%", SC.inr(231428), "20d"] },
        { cells: ["Anjali Mehta", SC.inr(2500000), SC.inr(1875000), "75.0%", SC.inr(3200000), "8", "46%", SC.inr(234375), "19d"] },
        { cells: ["Rohan Iyer", SC.inr(2000000), SC.inr(1240000), "62.0%", SC.inr(2100000), "5", "38%", SC.inr(248000), "24d"] },
        { cells: ["Meera Kapoor", SC.inr(1500000), SC.inr(710000), "47.3%", SC.inr(900000), "3", "31%", SC.inr(236666), "27d"] }
      ])
    });
  }

  if (id === "sales-type" || id === "sales-rev-type") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      table: SC.rptTable(["Sales Type", "Deals", "Revenue", "Average Deal", "Win Rate", "Target Achievement"], m.salesTypes.map(function (t) {
        return { cells: [SC.esc(t.type), String(t.deals), SC.inr(t.revenue), SC.inr(t.avg), t.win + "%", t.ach + "%"] };
      }))
    });
  }

  if (id === "sales-cycle") {
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Opp → Quote", "6.2 days") +
        SC.rptKpi("Quote → Negotiation", "5.4 days") +
        SC.rptKpi("Negotiation → Won", "9.1 days") +
        SC.rptKpi("Full Cycle", "20.7 days") + "</div>",
      table: SC.rptTable(["Dimension", "Value", "Avg Cycle (days)"], [
        { cells: ["Salesperson", "Anjali Mehta", "19"] },
        { cells: ["Product", "IoT Controller", "18"] },
        { cells: ["Customer Type", "Enterprise", "26"] },
        { cells: ["Territory", "West", "20"] },
        { cells: ["Sales Type", "B2B", "21"] }
      ])
    });
  }

  if (id === "sales-collection") {
    var inv = (SC_DATA.invoices || []).map(function (i) {
      return { cells: [
        SC.esc(i.customer), SC.esc(i.id), SC.inr(i.amount),
        SC.inr(Number(i.amount) - Number(i.outstanding || 0)), SC.inr(i.outstanding || 0),
        SC.esc(i.due || "—"), SC.esc(i.ageing || (Number(i.outstanding) > 0 ? "31–60" : "Current"))
      ]};
    });
    return SC.rptShell({
      id: id, module: "sales", meta: meta,
      kpis: '<div class="rpt-kpi-row">' +
        SC.rptKpi("Outstanding", "₹18.6L") + SC.rptKpi("Received (period)", "₹41.2L") +
        SC.rptKpi("Overdue Invoices", "7") + "</div>" +
        '<p class="page-sub">Visibility only — accounting remains in Finance.</p>',
      table: SC.rptTable(["Customer", "Invoice", "Invoice Amount", "Received", "Outstanding", "Due Date", "Ageing"], inv.length ? inv : [
        { cells: ["Nova Automation", "INV-2026-10031", SC.inr(285000), SC.inr(200000), SC.inr(85000), "10 Aug", "16–30"] }
      ])
    });
  }

  return SC.rptShell({
    id: id, module: "sales", meta: meta,
    kpis: SC.pages.salesReportsDashboardKpis(),
    table: SC.rptTable(["Message"], [{ cells: ["Report layout ready — mock data for " + SC.esc(meta.name)] }])
  });
};

/* ─── Custom report builder ─────────────────────────────────────────────── */
SC.pages.reportBuilder = function (module) {
  var st = SC.ensureReportState();
  var step = st.builderStep || 1;
  var b = st.builder || {};
  var base = module === "crm" ? "#crm/reports" : "#sales/reports";
  var steps = ["Module", "Dataset", "Columns", "Filters", "Group By", "Visualization", "Save"];
  var datasets = module === "crm"
    ? ["Leads", "Activities", "Campaigns", "Qualifications", "Opportunities"]
    : ["Opportunities", "Quotations", "Orders", "Targets"];
  var cols = module === "crm"
    ? ["Lead ID", "Name", "Company", "Source", "Owner", "Status", "Score", "Territory"]
    : ["Opportunity", "Customer", "Owner", "Stage", "Value", "Close Date", "Product", "Territory"];

  var body = "";
  if (step === 1) {
    body = '<div class="rpt-builder-opts">' +
      '<label class="rpt-opt"><input type="radio" name="bmod" value="crm"' + (module === "crm" ? " checked" : "") + '> CRM</label>' +
      '<label class="rpt-opt"><input type="radio" name="bmod" value="sales"' + (module === "sales" ? " checked" : "") + '> Sales</label></div>';
  } else if (step === 2) {
    body = '<div class="rpt-builder-opts">' + datasets.map(function (d) {
      return '<label class="rpt-opt"><input type="radio" name="bds" value="' + d + '"' + (b.dataset === d ? " checked" : "") + "> " + d + "</label>";
    }).join("") + "</div>";
  } else if (step === 3) {
    var chosen = b.columns && b.columns.length ? b.columns : cols;
    body = '<div class="rpt-builder-opts">' + cols.map(function (c) {
      return '<label class="rpt-opt"><input type="checkbox" data-bcol value="' + c + '"' + (chosen.indexOf(c) >= 0 ? " checked" : "") + "> " + c + "</label>";
    }).join("") + "</div>";
  } else if (step === 4) {
    body = '<div class="form-grid">' +
      SC.selectF("Owner", "bOwner", ["All"].concat((SC_DATA.owners || []).map(function (o) { return o.name; })), b.owner || "All") +
      SC.selectF("Territory", "bTerritory", ["All", "West", "South", "North", "East"], b.territory || "All") +
      SC.selectF("Period", "bPeriod", ["This Month", "This Quarter", "This Year"], b.period || "This Month") +
      "</div>";
  } else if (step === 5) {
    body = '<div class="rpt-builder-opts">' + ["None", "Owner", "Territory", "Source", "Stage", "Product"].map(function (g) {
      return '<label class="rpt-opt"><input type="radio" name="bgroup" value="' + g + '"' + ((b.group || "None") === g ? " checked" : "") + "> " + g + "</label>";
    }).join("") + "</div>";
  } else if (step === 6) {
    body = '<div class="rpt-builder-opts">' + ["Table", "Bar", "Line", "Pie/Donut", "Funnel"].map(function (v) {
      return '<label class="rpt-opt"><input type="radio" name="bviz" value="' + v + '"' + ((b.viz || "Table") === v ? " checked" : "") + "> " + v + "</label>";
    }).join("") + "</div>";
  } else {
    body = '<div class="form-grid">' +
      SC.field("Report Name", "bName", b.name || "My Custom Report", true) +
      SC.field("Description", "bDesc", "Custom " + module + " report") +
      "</div><p class=\"page-sub\">Save stores this report for your user in this company CRM. You can pin it on the dashboard after saving.</p>";
  }

  return SC.crumbs([
      { href: base, label: "Reports" },
      { href: base + "/builder", label: "Create Report" }
    ]) +
    SC.pageHead("Create Custom Report", "Saved to your account · " + module.toUpperCase()) +
    '<div class="rpt-steps">' + steps.map(function (s, i) {
      return '<div class="rpt-step' + (i + 1 === step ? " now" : i + 1 < step ? " done" : "") + '">' + (i + 1) + ". " + s + "</div>";
    }).join("") + "</div>" +
    '<div class="card"><div class="card-h">Step ' + step + " · " + steps[step - 1] + '</div><div class="card-b">' + body +
    '<div class="rpt-builder-actions">' +
      (step > 1 ? '<button type="button" class="btn" data-action="rpt-builder-prev">Back</button>' : '<a class="btn" href="' + base + '">Cancel</a>') +
      (step < 7
        ? '<button type="button" class="btn btn-primary" data-action="rpt-builder-next" data-module="' + module + '">Continue</button>'
        : '<button type="button" class="btn btn-primary" data-action="rpt-builder-save" data-module="' + module + '">Save Report</button>') +
    "</div></div></div>";
};

/* ─── Page entry points ─────────────────────────────────────────────────── */
SC.liveCrmReportsEnabled = function () {
  return !(SC.useMockJourney && SC.useMockJourney());
};

SC.crmLiveReportQs = function (extra) {
  var st = SC.ensureReportState();
  var f = Object.assign({}, st.liveFilters || {}, extra || {});
  var parts = [];
  Object.keys(f).forEach(function (k) {
    if (f[k] === undefined || f[k] === null || f[k] === "" || f[k] === "All") return;
    parts.push(encodeURIComponent(k) + "=" + encodeURIComponent(f[k]));
  });
  return parts.length ? ("?" + parts.join("&")) : "";
};

SC.pages.crmLiveReportLibrary = function () {
  var catalog = SC.state.crmReportCatalog;
  var saved = SC.state.crmSavedReports || [];
  var err = SC.state.crmReportCatalogError;
  var crumbs = SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/reports", label: "Reports" }]);
  if (err) {
    return crumbs + SC.pageHead("CRM Reports", "Live management reporting", '<a class="btn btn-primary btn-sm" href="#crm/reports/builder">Create Report</a>') +
      '<div class="card"><div class="card-b"><p class="page-sub" style="color:var(--danger)">' + SC.esc(err) + "</p></div></div>";
  }
  if (!catalog) {
    return SC.empty("Loading report catalog…");
  }
  var view = (SC.parseHash().q && SC.parseHash().q.view) || "";
  var cats = {};
  if (view === "saved" || view === "mine" || view === "custom") {
    cats = { "My Reports": saved.map(function (s) {
      var sid = s.id ? ("saved-" + s.id) : (s.report_key || "");
      return { id: sid, name: s.name, desc: (s.description || s.dataset || s.report_key || "Custom") + " · Private", pinId: s.id, report_key: s.report_key || s.dataset };
    }) };
  } else {
    (catalog.categories || []).forEach(function (cat) {
      var name = cat.name || "Reports";
      cats[name] = (cat.reports || []).map(function (r) {
        return { id: r.key, name: r.title, desc: r.description || "", cat: name };
      });
    });
  }
  var html = crumbs +
    SC.rptModuleSwitch("crm") +
    SC.pageHead(
      "CRM Reports & Analytics",
      "Live CRM reporting · create a custom report or open a catalog report",
      '<a class="btn btn-primary btn-sm" href="#crm/reports/builder">Create Report</a> ' +
      '<a class="btn btn-sm" href="#crm/reports?view=mine">Saved Reports</a>'
    ) +
    (saved.length && view !== "mine" && view !== "saved" && view !== "custom"
      ? '<div class="rpt-fav-strip"><div class="rpt-fav-label">Saved Reports</div><div class="rpt-fav-list">' +
        saved.slice(0, 8).map(function (s) {
          var hrefId = s.id ? ("saved-" + s.id) : s.report_key;
          return '<a class="rpt-fav-chip" href="#crm/reports/' + encodeURIComponent(hrefId) + '">★ ' + SC.esc(s.name) + "</a>";
        }).join("") + "</div></div>"
      : "") +
    '<div class="rpt-library">' +
      '<aside class="rpt-lib-side">' +
        [["crm", "CRM Reports"], ["mine", "My Reports"]].map(function (s) {
          var href = s[0] === "crm" ? "#crm/reports" : "#crm/reports?view=mine";
          var active = (s[0] === "crm" && (!view || view === "crm")) || view === s[0] || (s[0] === "mine" && (view === "saved" || view === "custom"));
          return '<a class="rpt-lib-nav' + (active ? " active" : "") + '" href="' + href + '">' + SC.esc(s[1]) + "</a>";
        }).join("") +
      "</aside>" +
      '<div class="rpt-lib-main">' +
        Object.keys(cats).map(function (cat) {
          if (!cats[cat].length) {
            return '<div class="rpt-cat"><h3>' + SC.esc(cat) + '</h3><div class="empty">No saved reports yet. Use Create Report.</div></div>';
          }
          return '<div class="rpt-cat"><h3>' + SC.esc(cat) + "</h3>" +
            '<div class="rpt-list">' + cats[cat].map(function (r) {
              return '<div class="rpt-row">' +
                '<a class="rpt-row-main" href="#crm/reports/' + encodeURIComponent(r.id) + '"><strong>' + SC.esc(r.name) + "</strong>" +
                '<span class="page-sub">' + SC.esc(r.desc || "") + "</span></a>" +
                '<div class="rpt-row-meta">' +
                  (r.pinId ? '<button type="button" class="btn btn-sm" data-action="rpt-pin-dash" data-module="crm" data-id="' + r.pinId + '" data-report-key="' + SC.esc(r.report_key || r.id) + '" data-name="' + SC.esc(r.name) + '">Pin</button>' : "") +
                  '<a class="btn btn-sm btn-primary" href="#crm/reports/' + encodeURIComponent(r.id) + '">Open</a>' +
                "</div></div>";
            }).join("") + "</div></div>";
        }).join("") +
      "</div></div>";
  return html;
};

SC.pages.crmLiveReportView = function (key) {
  var data = SC.state.crmReportRun;
  var err = SC.state.crmReportRunError;
  var loading = SC.state.crmReportRunKey === key && SC.state.crmReportRunPending;
  if (err && SC.state.crmReportRunKey === key) {
    return SC.crumbs([
        { href: "#crm/dashboard", label: "CRM" },
        { href: "#crm/reports", label: "Reports" },
        { href: "#crm/reports/" + encodeURIComponent(key), label: key }
      ]) +
      SC.pageHead(key, "Live report") +
      '<div class="card"><div class="card-b"><p style="color:var(--danger)">' + SC.esc(err) + "</p>" +
      "<p class=\"page-sub\">No mock fallback when demo_mode=false.</p></div></div>";
  }
  if (!data || data.report_key !== key || loading) {
    return SC.empty("Loading report…");
  }
  var st = SC.ensureReportState();
  var f = st.liveFilters || {};
  var summary = data.summary || {};
  var rows = data.rows || [];
  var pag = data.pagination || {};
  var periods = [
    ["", "All dates"], ["this_month", "This Month"], ["last_month", "Last Month"],
    ["this_quarter", "This Quarter"], ["this_year", "This Year"], ["today", "Today"]
  ];
  var kpiKeys = Object.keys(summary).filter(function (k) {
    return typeof summary[k] !== "object" || summary[k] === null;
  }).slice(0, 8);
  var kpiHtml = '<div class="grid g-4" style="margin-bottom:12px">' + kpiKeys.map(function (k) {
    var label = (summary.labels && summary.labels[k]) || k.replace(/_/g, " ");
    var val = summary[k];
    if (val === null || val === undefined) val = "—";
    else if (typeof val === "number" && /rate|pct|percent/i.test(k)) val = val + "%";
    else if (typeof val === "number" && /value|revenue|amount|pipeline/i.test(k)) val = (SC.money ? SC.money(val) : val);
    return '<div class="kpi"><div class="kpi-l">' + SC.esc(String(label)) + '</div><div class="kpi-v">' + SC.esc(String(val)) + "</div></div>";
  }).join("") + "</div>";

  var cols = rows.length ? Object.keys(rows[0]) : [];
  var tableHtml;
  if (!rows.length) {
    tableHtml = '<div class="empty">No rows match the selected filters.</div>';
  } else {
    tableHtml = '<div class="table-wrap"><table class="data"><thead><tr>' +
      cols.map(function (c) { return "<th>" + SC.esc(c.replace(/_/g, " ")) + "</th>"; }).join("") +
      "</tr></thead><tbody>" +
      rows.map(function (r) {
        return "<tr>" + cols.map(function (c) {
          var v = r[c];
          if (v === null || v === undefined || v === "") v = "—";
          else if (typeof v === "object") v = JSON.stringify(v);
          return "<td>" + SC.esc(String(v)) + "</td>";
        }).join("") + "</tr>";
      }).join("") + "</tbody></table></div>";
  }

  var page = pag.page || 1;
  var pages = pag.total_pages || 1;
  var chartHtml = "";
  if (data.charts) {
    var chart = data.charts.funnel || data.charts.aging || data.charts.by_stage || data.charts.by_type;
    if (chart && chart.length && SC.rptHBar) {
      chartHtml = SC.rptSection("Chart", SC.rptHBar(chart.map(function (i) {
        return { label: i.stage || i.label || "", value: i.value || 0, display: i.value };
      }), "value", "label"));
    }
  }

  return SC.crumbs([
      { href: "#crm/dashboard", label: "CRM" },
      { href: "#crm/reports", label: "Reports" },
      { href: "#crm/reports/" + encodeURIComponent(key), label: data.title || key }
    ]) +
    SC.rptModuleSwitch("crm") +
    SC.pageHead(
      data.title || key,
      data.description || "Live CRM report",
      '<a class="btn btn-sm" href="#crm/reports">Catalog</a> ' +
      '<a class="btn btn-primary btn-sm" href="#crm/reports/builder">Create Report</a> ' +
      '<button class="btn btn-sm" data-action="rpt-save" data-id="' + SC.esc(key) + '">Save</button> ' +
      '<button class="btn btn-sm" data-action="rpt-export" data-id="csv">Export CSV</button>'
    ) +
    '<div class="rpt-filters"><div class="rpt-filter-row form-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr));margin:0">' +
      '<label class="field"><span>Period</span><select data-live-rpt-filter="period">' +
        periods.map(function (p) {
          return '<option value="' + p[0] + '"' + ((f.period || "") === p[0] ? " selected" : "") + ">" + p[1] + "</option>";
        }).join("") +
      "</select></label>" +
      '<label class="field"><span>Source</span><input data-live-rpt-filter="source" value="' + SC.esc(f.source || "") + '" placeholder="Any"></label>' +
      '<label class="field"><span>Territory</span><input data-live-rpt-filter="territory" value="' + SC.esc(f.territory || "") + '" placeholder="Any"></label>' +
      (key.indexOf("lead-conversion") === 0 || key.indexOf("leads-by") === 0
        ? '<label class="field"><span>Group By</span><select data-live-rpt-filter="group_by">' +
          ["owner", "source", "campaign", "territory", "product"].map(function (g) {
            return '<option value="' + g + '"' + ((f.group_by || "owner") === g ? " selected" : "") + ">" + g + "</option>";
          }).join("") + "</select></label>"
        : "") +
      '<label class="field"><span>Per page</span><select data-live-rpt-filter="per_page">' +
        [25, 50, 100].map(function (n) {
          return '<option value="' + n + '"' + (String(f.per_page || pag.per_page || 50) === String(n) ? " selected" : "") + ">" + n + "</option>";
        }).join("") +
      "</select></label>" +
      '<div class="field" style="align-self:end"><button class="btn btn-primary btn-sm" data-action="live-rpt-apply">Apply</button> ' +
      '<button class="btn btn-sm" data-action="live-rpt-clear">Clear</button></div>' +
    "</div></div>" +
    kpiHtml + chartHtml +
    '<div class="card"><div class="card-h">Results <span class="page-sub">(' + (pag.total != null ? pag.total : rows.length) + ")</span></div><div class=\"card-b\">" +
    tableHtml +
    '<div class="rpt-pager">' +
      '<button class="btn btn-sm" data-action="live-rpt-page" data-id="prev"' + (page <= 1 ? " disabled" : "") + ">Prev</button>" +
      "<span>Page " + page + " / " + pages + "</span>" +
      '<button class="btn btn-sm" data-action="live-rpt-page" data-id="next"' + (page >= pages ? " disabled" : "") + ">Next</button>" +
    "</div></div></div>";
};

SC.pages.crmReports = function (id) {
  if (id && String(id).indexOf("saved-") === 0) {
    return SC.pages.salesCustomReportView(String(id).slice(6));
  }
  if (!SC.liveCrmReportsEnabled()) {
    if (id === "builder") return SC.pages.reportBuilder("crm");
    if (id) return SC.pages.crmReportView(id);
    return SC.rptLibrary("crm");
  }
  if (id === "builder") return SC.pages.reportBuilder("crm");
  if (id) return SC.pages.crmLiveReportView(id);
  return SC.pages.crmLiveReportLibrary();
};

SC.pages.salesCustomReportView = function (sid) {
  var run = SC.state.salesCustomRun;
  var err = SC.state.salesCustomRunError;
  var loading = SC.state.salesCustomRunPending && String(SC.state.salesCustomRunId) === String(sid);
  var mod = (run && run.module) || (SC.parseHash().module === "crm" ? "crm" : "sales");
  var dashHref = "#" + mod + "/dashboard";
  var listHref = "#" + mod + "/reports";
  var dashLabel = mod === "crm" ? "CRM" : "Sales";
  if (err && String(SC.state.salesCustomRunId) === String(sid)) {
    return SC.crumbs([{ href: dashHref, label: dashLabel }, { href: listHref, label: "Reports" }]) +
      SC.pageHead("Custom report", "") +
      '<div class="card"><div class="card-b"><p style="color:var(--danger)">' + SC.esc(err) + "</p></div></div>";
  }
  if (!run || String(run.id) !== String(sid) || loading) {
    return SC.empty("Loading report data…");
  }
  var rows = run.rows || [];
  var summary = run.summary || {};
  var grouped = run.grouped || [];
  var viz = String(run.viz || "Table").toLowerCase();
  var kpiHtml = '<div class="rpt-kpi-row">' +
    SC.rptKpi("Records", String(summary.records != null ? summary.records : rows.length)) +
    SC.rptKpi("Total value", SC.inrL ? SC.inrL(summary.total_value || 0) : String(summary.total_value || 0)) +
    (summary.groups ? SC.rptKpi("Groups", String(summary.groups)) : "") +
    "</div>";
  var chartHtml = "";
  if (grouped.length && viz !== "table") {
    chartHtml = SC.rptSection(
      "By " + (run.group_by || "group"),
      SC.rptHBar(grouped.map(function (g) {
        return { name: g.group, v: Number(g.value || g.count || 0), display: (g.count || 0) + " · " + (SC.inrL ? SC.inrL(g.value || 0) : g.value) };
      }), "v", "name")
    );
  }
  var cols = rows.length ? Object.keys(rows[0]).filter(function (c) { return c !== "numeric_id"; }) : [];
  var tableHtml;
  if (!rows.length) {
    tableHtml = '<div class="empty">No matching records for this report.</div>';
  } else {
    tableHtml = SC.rptTable(cols.map(function (c) { return c.replace(/_/g, " "); }), rows.map(function (r) {
      return { cells: cols.map(function (c) {
        var v = r[c];
        if (v === null || v === undefined || v === "") return "—";
        if (typeof v === "number" && /amount|value|total|offer/.test(c)) return SC.inr ? SC.inr(v) : v;
        if (typeof v === "object") return JSON.stringify(v);
        return SC.esc(String(v));
      }) };
    }), { reportId: "saved-" + sid });
  }
  return SC.rptShell({
    id: "saved-" + sid,
    module: mod,
    meta: { name: run.name || "Custom report", desc: (run.description || run.dataset || "Custom report") + (run.group_by && run.group_by !== "None" ? (" · grouped by " + run.group_by) : "") },
    kpis: kpiHtml,
    charts: chartHtml,
    table: tableHtml
  });
};

SC.pages.salesReports = function (id) {
  if (id && String(id).indexOf("saved-") === 0) {
    return SC.pages.salesCustomReportView(String(id).slice(6));
  }
  /* Map legacy short ids to new catalog */
  var map = {
    inquiry: "sales-opps", opportunity: "sales-opps", pipeline: "sales-pipeline",
    quotation: "sales-quotes", "quote-conv": "sales-quote-conv", "won-lost": "sales-wonlost",
    order: "sales-orders", invoice: "sales-collection", payment: "sales-collection",
    outstanding: "sales-collection", product: "sales-products", customer: "sales-customers",
    territory: "sales-territory", salesperson: "sales-person", target: "sales-target",
    forecast: "sales-forecast", return: "sales-orders"
  };
  if (id && map[id]) id = map[id];
  if (id === "builder") return SC.pages.reportBuilder("sales");
  if (id) return SC.pages.salesReportView(id);
  return SC.rptLibrary("sales");
};
