/* Mock CRM ↔ Sales journey (UI phase only — no backend).
   CRM qualifies → Send to Sales creates Opportunity → Deal Won creates Customer. */
window.SC = window.SC || {};

SC.useMockJourney = function () {
  if (typeof window.SC_MOCK_JOURNEY === "boolean") return window.SC_MOCK_JOURNEY;
  var boot = window.SALES_BOOTSTRAP || {};
  return !!(boot.demo_mode || (boot.context && boot.context.demo_mode));
};

SC.crmStages = [
  "New", "Assigned", "Contacted", "Needs Assessment", "Demo Scheduled", "Demo Completed",
  "Qualified", "Unqualified", "Converted"
];

SC.crmNurtureStatuses = [
  "Nurture", "Follow-up Later", "Cold", "Not Interested", "Disqualified", "Lost Lead"
];

SC.crmNurtureOutcomes = [
  "Not interested", "Demo unsuccessful", "Budget unavailable",
  "Requirement cancelled", "Purchase postponed", "Product not suitable"
];

SC.qualificationCriteria = [
  { key: "contact", label: "Valid Contact Information" },
  { key: "requirement", label: "Genuine Requirement" },
  { key: "fit", label: "Product Fit" },
  { key: "budget", label: "Budget Available" },
  { key: "decision_maker", label: "Decision Maker Identified" },
  { key: "timeline", label: "Purchase Timeline" },
  { key: "qty", label: "Quantity Confirmed" },
  { key: "demo", label: "Interested in Demo" },
  { key: "quotation", label: "Interested in Quotation" },
  { key: "no_disqualifier", label: "No Disqualifier" }
];

SC.pushTimeline = function (entity, event, detail) {
  if (!entity) return;
  entity.timeline = entity.timeline || [];
  entity.timeline.push({
    when: new Date().toLocaleString("en-IN", { day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit" }),
    event: event,
    detail: detail || ""
  });
};

SC.qualScore = function (lead) {
  if (typeof SC.weightedQualScore === "function") return SC.weightedQualScore(lead);
  var c = (lead && lead.qualification) || {};
  var keys = SC.qualificationCriteria.map(function (x) { return x.key; });
  var done = keys.filter(function (k) { return !!c[k]; }).length;
  return keys.length ? Math.round((done / keys.length) * 100) : 0;
};

SC.isFinalQualified = function (lead) {
  if (!lead) return false;
  var st = typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(lead) : String(lead.status || "");
  var thr = 70;
  try {
    if (typeof SC.minConversionScore === "function") thr = SC.minConversionScore();
    else if (typeof SC.ensureCrmSetup === "function") thr = SC.ensureCrmSetup().qualThreshold || 70;
  } catch (e) {}
  var score = SC.qualScore(lead);
  if (/^qualified$/i.test(st) || /final\s*qualified/i.test(String(lead.status || ""))) {
    return score >= thr || !!lead.buying_intent || /confirm/i.test(String(lead.buying_intent || "Confirmed"));
  }
  if (/final\s*qualified/i.test(String(lead.qualification_status || ""))) return true;
  return score >= thr && (!!lead.buying_intent || score >= thr);
};

SC.nextOppId = function () {
  var n = 1100 + (SC_DATA.opportunities || []).length;
  return "OPP-2026-" + n;
};

SC.nextCustomerId = function () {
  var n = 520 + (SC_DATA.customers || []).length;
  return "CUS-2026-0" + n;
};

SC.nextOrderId = function () {
  return "SO-" + (440 + (SC_DATA.orders || []).length);
};

SC.syncCrmFromOpp = function (opp) {
  if (!opp || !opp.crmLeadId) return;
  var lead = SC.crmLeadById(opp.crmLeadId);
  if (!lead) return;
  lead.sales_opportunity_id = opp.id;
  lead.sales_stage = opp.stage;
  lead.sales_owner = opp.owner;
  lead.sales_value = opp.offer || opp.amount;
  lead.handed_to_sales = true;
  if (SC.isClosedWon(opp)) {
    lead.status = "Converted / Sale Won";
    lead.sales_outcome = "Deal Won";
    lead.customer_id = opp.customerId;
    lead.customer_name = opp.company;
  } else if (SC.isClosedLost(opp)) {
    lead.sales_outcome = "Deal Lost";
    lead.lost_reason = opp.lostReason || "";
  } else {
    lead.sales_status = "Opportunity Created";
    lead.sales_outcome = lead.sales_outcome || "In Sales";
  }
  SC.upsertItem("crmLeads", lead);
};

/** Create Sales Opportunity from Final Qualified CRM lead (mock). */
SC.mockSendToSales = function (leadId) {
  var lead = SC.crmLeadById(leadId);
  if (!lead) return { error: "Lead not found" };
  if (lead.handed_to_sales && lead.sales_opportunity_id) {
    return { already: true, opportunity: SC.oppById(lead.sales_opportunity_id), lead: lead };
  }
  if (!SC.isFinalQualified(lead)) {
    return { error: "Only a Final Qualified lead with confirmed buying intent can enter Sales." };
  }
  if (SC.crmNurtureStatuses.indexOf(lead.status) >= 0 || /not interested|disqualif|lost lead|nurture|cold/i.test(lead.status || "")) {
    return { error: "This lead stayed in CRM (not interested / nurture). It cannot enter Sales." };
  }
  var oppId = SC.nextOppId();
  var opp = {
    id: oppId,
    name: (lead.qty ? lead.qty + " " : "") + (lead.product || "Opportunity"),
    company: lead.company,
    customerId: null,
    prospect: true,
    contact: lead.contact,
    phone: lead.phone,
    email: lead.email,
    product: lead.product,
    qty: lead.qty || 1,
    req: lead.requirement || lead.req || ((lead.qty || "") + " " + (lead.product || "")).trim(),
    amount: Number(lead.budget || lead.estimated_value || 0),
    offer: Number(lead.budget || lead.estimated_value || 0),
    stage: "Requirement Confirmation",
    prob: 40,
    close: lead.purchase || lead.expected_purchase || "30 Sep 2026",
    owner: lead.sales_owner_hint || "Anjali Mehta",
    team: "Team A",
    territory: lead.territory || "West",
    source: lead.source || "CRM",
    campaign: lead.campaign || "",
    last: "Just now",
    next: "Confirm requirement",
    type: "B2B Sales",
    days: 0,
    inquiryId: null,
    crmLeadId: lead.id,
    crmOwner: lead.owner || "Anjali Mehta",
    crmScore: SC.qualScore(lead),
    crmDemo: lead.demo_outcome || lead.demo || "—",
    crmLastActivity: lead.last_activity || lead.last || "—",
    competitor: "—",
    tags: "from-crm",
    overdue: false,
    timeline: []
  };
  SC.pushTimeline(opp, "Opportunity Created", "From CRM lead " + lead.id);
  SC_DATA.opportunities = SC_DATA.opportunities || [];
  SC.upsertItem("opportunities", opp);

  lead.handed_to_sales = true;
  lead.handed_to_sales_at = new Date().toISOString().slice(0, 10);
  lead.sales_opportunity_id = oppId;
  lead.sales_status = "Opportunity Created";
  lead.sales_stage = opp.stage;
  lead.sales_owner = opp.owner;
  lead.sales_value = opp.amount;
  lead.sales_outcome = "In Sales";
  lead.status = "Converted";
  SC.pushTimeline(lead, "Sent to Sales", "Created " + oppId);
  SC.upsertItem("crmLeads", lead);

  return { opportunity: opp, lead: lead };
};

SC.mockMarkWon = function (oppId, opts) {
  opts = opts || {};
  var o = SC.oppById(oppId);
  if (!o) return { error: "Opportunity not found" };
  if (SC.isClosedLost(o)) return { error: "Lost opportunities cannot be won." };
  var offer = Number(opts.final_value != null ? opts.final_value : (o.offer || o.amount));
  o.offer = offer;
  o.amount = o.amount || offer;
  o.stage = "Won";
  o.prob = 100;
  o.po = opts.po || o.po || "";
  o.delivery = opts.delivery || o.delivery || "";
  o.prospect = false;

  var cust = null;
  if (opts.customer_id && opts.customer_id !== "new") {
    cust = SC.custById(opts.customer_id);
  }
  if (!cust) {
    cust = SC.customerForCompany ? SC.customerForCompany(o.company) : null;
  }
  if (!cust) {
    cust = {
      id: SC.nextCustomerId(),
      name: o.company,
      type: "Enterprise",
      industry: "—",
      territory: o.territory || "West",
      owner: o.owner,
      team: o.team || "Team A",
      since: new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }),
      revenue: offer,
      contact: o.contact,
      phone: o.phone,
      email: o.email,
      city: "—",
      gst: "—",
      terms: opts.terms || "Net 30",
      credit: 500000,
      priceBook: "Standard Price",
      billing: "—",
      shipping: "—",
      crmLeadId: o.crmLeadId || null,
      sourceOpportunityId: o.id
    };
    SC_DATA.customers = SC_DATA.customers || [];
    SC.upsertItem("customers", cust);
  }
  o.customerId = cust.id;
  o.customer = cust.name;
  SC.pushTimeline(o, "Deal Won", "Customer " + cust.id + " · ₹" + offer.toLocaleString("en-IN"));
  SC.upsertItem("opportunities", o);
  SC.syncCrmFromOpp(o);

  var quotes = (SC_DATA.quotes || []).filter(function (q) { return q.oppId === o.id; });
  quotes.forEach(function (q) {
    q.customerId = cust.id;
    q.status = q.status === "Accepted" || q.status === "Converted to Order" ? q.status : "Accepted";
    SC.upsertItem("quotes", q);
  });

  return { opportunity: o, customer: cust };
};

SC.mockMarkLost = function (oppId, opts) {
  opts = opts || {};
  var o = SC.oppById(oppId);
  if (!o) return { error: "Opportunity not found" };
  if (SC.isClosedWon(o)) return { error: "Won opportunities cannot be marked lost." };
  o.stage = "Lost";
  o.prob = 0;
  o.lostReason = opts.reason || "Other";
  o.competitor = opts.competitor || o.competitor || "";
  o.customerId = null;
  o.prospect = true;
  SC.pushTimeline(o, "Deal Lost", o.lostReason);
  SC.upsertItem("opportunities", o);
  SC.syncCrmFromOpp(o);
  return { opportunity: o };
};

SC.renderJourneyTimeline = function (events) {
  events = events || [];
  if (!events.length) return '<p class="page-sub">No timeline events yet.</p>';
  return '<div class="timeline">' + events.map(function (e) {
    return '<div class="tl-item"><div class="when">' + SC.esc(e.when || "") + '</div><div><strong>' +
      SC.esc(e.event || "") + "</strong>" +
      (e.detail ? '<div class="page-sub">' + SC.esc(e.detail) + "</div>" : "") +
      "</div></div>";
  }).join("") + "</div>";
};

SC.mergedJourneyTimeline = function (lead, opp) {
  var events = [];
  function add(src) {
    (src && src.timeline || []).forEach(function (e) { events.push(e); });
  }
  add(lead);
  add(opp);
  if (lead) {
    if (lead.created) events.unshift({ when: lead.created, event: "Lead Created", detail: lead.id });
  }
  return events;
};
