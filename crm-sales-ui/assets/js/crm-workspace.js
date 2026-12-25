/* Rich CRM workspace pages — Add Lead, Detail, Qualify, Convert, Contacts, Accounts,
   Customer 360, Activities, Omnichannel, Campaigns, Integrations (UI / mock only). */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.qualCriteriaMeta = [
  { key: "contact", label: "Valid Contact Information", mandatory: true, weight: 12 },
  { key: "requirement", label: "Genuine Requirement", mandatory: true, weight: 12 },
  { key: "fit", label: "Product Fit", mandatory: true, weight: 10 },
  { key: "budget", label: "Budget Available", mandatory: true, weight: 12 },
  { key: "decision_maker", label: "Decision Maker Identified", mandatory: true, weight: 10 },
  { key: "timeline", label: "Purchase Timeline", mandatory: false, weight: 8 },
  { key: "qty", label: "Quantity Confirmed", mandatory: false, weight: 8 },
  { key: "demo", label: "Interested in Demo", mandatory: false, weight: 8 },
  { key: "quotation", label: "Interested in Quotation", mandatory: false, weight: 10 },
  { key: "no_disqualifier", label: "No Disqualifier", mandatory: true, weight: 10 }
];

SC.minConversionScore = function () {
  try {
    if (typeof SC.ensureCrmSetup === "function") return Number(SC.ensureCrmSetup().qualThreshold || 70);
  } catch (e) {}
  return 70;
};

SC.qualOptionSets = {
  budget: [["Confirmed", 100], ["Likely", 70], ["Unknown", 30], ["No Budget", 0]],
  decision_maker: [["Decision Maker", 100], ["Influencer", 70], ["Evaluator", 50], ["Unknown", 20]],
  requirement: [["Critical", 100], ["Strong", 75], ["Moderate", 50], ["Weak", 20]],
  timeline: [["Within 30 days", 100], ["1–3 months", 75], ["3–6 months", 50], ["More than 6 months", 25], ["Unknown", 10]],
  fit: [["Excellent Fit", 100], ["Good Fit", 75], ["Partial Fit", 40], ["Poor Fit", 0]],
  no_disqualifier: [["Highly Engaged", 100], ["Engaged", 70], ["Low Engagement", 30], ["Unresponsive", 0]]
};

SC.qualChoiceScore = function (key, value) {
  if (value === true) return 100;
  if (value === false || value == null || value === "") return null;
  var set = SC.qualOptionSets[key] || [];
  for (var i = 0; i < set.length; i++) {
    if (set[i][0] === value) return set[i][1];
  }
  var n = Number(value);
  return isNaN(n) ? null : n;
};

SC.weightedQualScore = function (lead) {
  var q = (lead && lead.qualification) || {};
  var criteria = typeof SC.getQualCriteria === "function" ? SC.getQualCriteria() : SC.qualCriteriaMeta;
  var total = 0, got = 0;
  criteria.forEach(function (c) {
    var w = Number(c.weight) || 0;
    total += w;
    var pts = SC.qualChoiceScore(c.key, q[c.key]);
    if (pts != null) got += w * (pts / 100);
  });
  return total ? Math.round((got / total) * 100) : 0;
};

SC.missingMandatoryCriteria = function (lead) {
  var q = (lead && lead.qualification) || {};
  var criteria = typeof SC.getQualCriteria === "function" ? SC.getQualCriteria() : SC.qualCriteriaMeta;
  return criteria.filter(function (c) { return c.mandatory && SC.qualChoiceScore(c.key, q[c.key]) == null; });
};

SC.usableOwners = function () {
  return (SC_DATA.owners || []).filter(function (o) {
    var n = String(o.name || o.employee_name || "").trim();
    if (!n || n === "Employee" || /^unmapped/i.test(n) || /^user\s+\d+/i.test(n) || /^\d+$/.test(n)) return false;
    return Number(o.user_id) > 0;
  });
};

SC.ownerField = function (label, selectedUserId) {
  var me = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id) || 0;
  var owners = SC.usableOwners();
  if (!selectedUserId && me) selectedUserId = me;
  var opts = owners.map(function (o) {
    var bits = [o.name];
    if (o.role) bits.push(o.role);
    if (o.team) bits.push(o.team);
    var load = [];
    if (o.open_leads) load.push(o.open_leads + " leads");
    if (o.open_deals) load.push(o.open_deals + " deals");
    if (o.open_tasks) load.push(o.open_tasks + " tasks");
    var text = bits.join(" · ") + (load.length ? " · " + load.join(" · ") : "");
    var sel = String(o.user_id) === String(selectedUserId) ? " selected" : "";
    return '<option value="' + o.user_id + '"' + sel + ">" + SC.esc(text) + "</option>";
  }).join("");
  return '<div class="field"><label class="req">' + SC.esc(label) + '</label>' +
    '<select class="select" id="owner_user_id" style="width:100%">' +
    (opts || '<option value="">No assignable employees</option>') + "</select></div>";
};

SC.toggleOtherField = function (id) {
  var sel = document.getElementById(id);
  var wrap = document.getElementById(id + "OtherWrap");
  if (!sel || !wrap) return;
  wrap.style.display = String(sel.value) === "Other" ? "" : "none";
};

SC.otherSelect = function (label, id, opts, val, otherLabel) {
  var options = (opts || []).map(function (o) {
    return '<option' + (o === val ? " selected" : "") + ">" + SC.esc(o) + "</option>";
  }).join("");
  return '<div class="field"><label>' + SC.esc(label) + '</label>' +
    '<select class="select" id="' + id + '" style="width:100%" onchange="SC.toggleOtherField(\'' + id + '\')">' + options + "</select></div>" +
    '<div class="field" id="' + id + 'OtherWrap" style="display:none"><label>' + SC.esc(otherLabel || label) + '</label>' +
    '<input class="input" id="' + id + '_other" placeholder="Enter ' + SC.esc(otherLabel || label).toLowerCase() + '"></div>';
};

SC.sectionCard = function (title, inner) {
  return '<div class="card form-section" style="margin-bottom:12px"><div class="card-h">' + title +
    '</div><div class="card-b"><div class="form-grid">' + inner + "</div></div></div>";
};

SC.pages.crmLeadNew = function () {
  if (!(SC.isAdmin && SC.isAdmin()) && !(SC.canCreateCrmLead && SC.canCreateCrmLead())) {
    return SC.crumbs([{ href: "#crm/leads", label: "Leads" }]) +
      SC.pageHead("Create lead", "") +
      '<div class="card"><div class="card-b">CRM leads can only be created by field staff from <a href="#crm/field-tracking">Field Work</a>, with GPS and proof of visit.</div></div>';
  }
  var products = (SC_DATA.products || []).filter(function (p) { return p && (p.name || p.product_name); });
  var productOpts = '<option value="">Select product or service</option>' + products.map(function (p) {
    var name = p.name || p.product_name || "";
    var sku = p.sku || p.code || "";
    var cat = p.category || p.type || "";
    var label = name + (sku ? " · " + sku : "") + (cat ? " · " + cat : "");
    return '<option value="' + SC.esc(name) + '">' + SC.esc(label) + "</option>";
  }).join("");
  var sources = typeof SC.crmSourceNames === "function"
    ? SC.crmSourceNames()
    : ["Website", "Email", "WhatsApp", "Referral", "Campaign", "Trade Show", "Direct Enquiry", "Partner", "Cold Call", "Existing Customer", "Other"];
  var assignBtn = (SC.canAssignWork && SC.canAssignWork())
    ? '<button class="btn" data-action="save-crm-lead" data-mode="assign">Save &amp; Assign</button>'
    : "";
  return SC.crumbs([{ href: "#crm/leads", label: "Leads" }, { href: "#crm/leads/new", label: "Add Lead" }]) +
    SC.pageHead("Add Lead", "Identity, contact, requirement, and owner. Qualification can wait until the first conversation.") +
    SC.sectionCard("Lead identity",
      SC.field("Lead name", "contact", "", true) +
      SC.field("Company", "company", "", true) +
      SC.field("Contact person", "first_name", "") +
      SC.field("Designation", "designation", "") +
      SC.otherSelect("Industry", "industry", (function () {
        var list = typeof SC.crmIndustryOptions === "function" ? SC.crmIndustryOptions() : ["Manufacturing", "Healthcare", "IT", "Retail"];
        if (list.indexOf("Other") < 0) list = list.concat(["Other"]);
        return list;
      })(), "", "Industry type") +
      SC.otherSelect("Company type", "company_type", ["Private", "Public", "Partnership", "Proprietorship", "Other"], "Private", "Company type") +
      SC.field("GSTIN", "gstin", "") +
      SC.field("Website", "website", "")
    ) +
    SC.sectionCard("Contact",
      SC.field("Primary mobile", "phone", "", true) +
      SC.field("Alternate mobile", "phone2", "") +
      SC.field("Email", "email", "") +
      SC.field("Alternate email", "email2", "") +
      SC.selectF("Preferred channel", "channel", ["Call", "WhatsApp", "Email", "Meeting"], "Call")
    ) +
    SC.sectionCard("Location",
      '<div class="field full"><label>Address</label><textarea class="textarea" id="address" rows="2"></textarea></div>' +
      SC.field("City", "city", "") +
      SC.field("State", "state", "") +
      SC.field("Country", "country", "India") +
      SC.field("Postal code", "postal", "")
    ) +
    SC.sectionCard("Lead source",
      SC.selectF("Lead source", "source", sources, sources[0] || "Website") +
      SC.selectF("Source type", "source_type", ["Inbound", "Outbound", "Partner", "Campaign"], "Inbound") +
      SC.otherSelect("Campaign", "campaign", (function () {
        var names = (SC_DATA.crmCampaigns || []).map(function (c) { return c.name || c.campaign_no || ""; }).filter(Boolean);
        return ["None"].concat(names).concat(["Other"]);
      })(), "None", "Campaign name") +
      SC.field("Referral source", "referral", "")
    ) +
    SC.sectionCard("Requirement",
      '<div class="field"><label class="req">Product / service</label><select class="select" id="product" style="width:100%">' + productOpts + "</select></div>" +
      SC.field("Quantity", "qty", "1") +
      '<div class="field full"><label>Requirement</label><textarea class="textarea" id="requirement" rows="3"></textarea></div>' +
      SC.field("Use case", "use_case", "") +
      SC.field("Budget", "budget", "") +
      SC.field("Expected purchase date", "purchase", "") +
      SC.field("Expected close", "close_date", "")
    ) +
    SC.sectionCard("Ownership",
      SC.ownerField("Lead owner", 0) +
      SC.selectF("Territory", "territory", ["West", "South", "North", "East", "Hyderabad"], "West") +
      SC.selectF("Sales type", "sales_type", SC_DATA.salesTypes || ["B2B Sales"], "B2B Sales") +
      SC.selectF("Priority", "priority", ["Low", "Normal", "High"], "Normal")
    ) +
    SC.sectionCard("Follow-up",
      SC.field("Next follow-up", "next_follow_up", "") +
      SC.selectF("Follow-up channel", "follow_channel", ["Call", "WhatsApp", "Email", "Visit"], "Call")
    ) +
    SC.sectionCard("Additional",
      '<div class="field full"><label>Notes</label><textarea class="textarea" id="notes" rows="3"></textarea></div>' +
      SC.field("Tags", "tags", "") +
      (typeof SC.renderCrmCustomFieldSection === "function" ? SC.renderCrmCustomFieldSection({}) : "") +
      '<div class="field full"><label>Attachments</label>' +
      '<div class="attach-drop"><i data-lucide="paperclip"></i><div><strong>Drop files here</strong><div class="page-sub">PDF, images, docs</div></div>' +
      '<input type="file" multiple class="attach-input" id="leadFiles"></div></div>'
    ) +
    '<div class="form-actions">' +
      '<a class="btn" href="#crm/leads">Cancel</a>' +
      '<button class="btn" data-action="save-crm-lead" data-mode="new">Save &amp; New</button>' +
      '<button class="btn" data-action="save-crm-lead" data-mode="open">Save &amp; Open</button>' +
      assignBtn +
      '<button class="btn btn-primary" data-action="save-crm-lead" data-mode="view">Save</button>' +
    "</div>";
};

SC.pages.crmLeadDetail = function (id) {
  var l = SC.crmLeadById(id);
  if (!l) return SC.empty("Lead not found");
  var h = SC.parseHash();
  var tab = (h.q && h.q.tab) || "overview";
  var score = typeof SC.weightedQualScore === "function" ? SC.weightedQualScore(l) : (l.lead_score || 0);
  var st = typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(l) : l.status;
  var lid = SC.esc(String(l.id));
  var minScore = SC.minConversionScore();
  var canCreateOpp = score >= minScore && /qualified/i.test(st) && !l.crm_opportunity_id && !/converted/i.test(st);
  var hasOpp = !!(l.crm_opportunity_id || l.crmOpportunityId);

  var tabs = {
    overview: "Overview", qualify: "Qualification", requirements: "Requirements",
    timeline: "Timeline", activities: "Activities / Follow-ups",
    communication: "Communication", notes: "Notes", documents: "Documents",
    attribution: "Source & Attribution"
  };

  var body = "";
  if (tab === "overview") {
    var formCard = "";
    if (l.social_form && (l.social_form.name || l.social_form.message)) {
      var f = l.social_form;
      formCard = '<div class="card" style="margin-bottom:12px"><div class="card-h">Campaign form</div><div class="card-b"><div class="kv">' +
        "<dt>Submitted name</dt><dd>" + SC.esc(f.name || "—") + "</dd>" +
        "<dt>Email</dt><dd>" + SC.esc(f.email || "—") + "</dd>" +
        "<dt>Company</dt><dd>" + SC.esc(f.company || "—") + "</dd>" +
        "<dt>Requirement</dt><dd>" + SC.esc(f.message || "—") + "</dd>" +
        "<dt>Channel</dt><dd>" + SC.esc(f.source || l.latest_source || "—") + "</dd>" +
        "<dt>Campaign</dt><dd>" + SC.esc(f.campaign || l.campaign || "—") + "</dd>" +
        "</div>" +
        (f.name && l.contact && f.name !== l.contact
          ? "<p class=\"page-sub\">This mobile number already belonged to " + SC.esc(l.contact) + ". That lead was kept, and this form was added to it.</p>"
          : "") +
        "</div></div>";
    }
    body = formCard + '<div class="grid g-2"><div class="card"><div class="card-h">Profile</div><div class="card-b"><div class="kv">' +
      "<dt>Lead ID</dt><dd>" + SC.esc(l.id) + "</dd>" +
      "<dt>Name</dt><dd>" + SC.esc(l.contact) + "</dd>" +
      "<dt>Company</dt><dd>" + SC.esc(l.company) + "</dd>" +
      (l.industry ? "<dt>Industry</dt><dd>" + SC.esc(l.industry) + "</dd>" : "") +
      (l.gstin ? "<dt>GSTIN</dt><dd>" + SC.esc(l.gstin) + "</dd>" : "") +
      "<dt>Designation</dt><dd>" + SC.esc(l.designation || "—") + "</dd>" +
      "<dt>Mobile</dt><dd>" + SC.esc(l.phone) + (l.phone2 ? " · " + SC.esc(l.phone2) : "") + "</dd>" +
      "<dt>Email</dt><dd>" + SC.esc(l.email || "—") + "</dd>" +
      "<dt>Website</dt><dd>" + SC.esc(l.website || "—") + "</dd>" +
      "<dt>Address</dt><dd>" + SC.esc([l.address, l.city, l.state, l.country, l.postal].filter(Boolean).join(", ") || "—") + "</dd>" +
      "</div></div></div>" +
      '<div class="card"><div class="card-h">Requirement &amp; ownership</div><div class="card-b"><div class="kv">' +
      "<dt>Product Interest</dt><dd>" + SC.esc(l.product) + "</dd>" +
      "<dt>Quantity</dt><dd>" + SC.esc(String(l.qty || "—")) + "</dd>" +
      "<dt>Requirement</dt><dd>" + SC.esc(l.requirement || "—") + "</dd>" +
      "<dt>Budget</dt><dd>" + SC.inr(l.budget || l.estimated_value) + "</dd>" +
      "<dt>Purchase date</dt><dd>" + SC.esc(l.purchase || "—") + "</dd>" +
      "<dt>Sales Type</dt><dd>" + SC.esc(l.sales_type || "B2B Sales") + "</dd>" +
      "<dt>Territory / Team</dt><dd>" + SC.esc(l.territory) + " · " + SC.esc(l.team || "Team A") + "</dd>" +
      '<dt>Owner</dt><dd>' + SC.esc(l.owner) + "</dd>" +
      (l.contacted_by_name ? "<dt>Contacted By</dt><dd>" + SC.esc(l.contacted_by_name) + (l.contacted_at ? " · " + SC.esc(l.contacted_at) : "") + "</dd>" : "<dt>Contacted By</dt><dd>Available / Uncontacted</dd>") +
      "<dt>Tags</dt><dd>" + SC.esc(l.tags || "—") + "</dd>" +
      "</div></div></div>" +
      (function () {
        var cf = l.custom_fields || {};
        var keys = Object.keys(cf);
        var fields = typeof SC.crmCustomFields === "function" ? SC.crmCustomFields() : [];
        if (!keys.length && !fields.length) return "";
        var kv = fields.map(function (f) {
          return "<dt>" + SC.esc(f.label) + "</dt><dd>" + SC.esc(cf[f.field_key] != null && cf[f.field_key] !== "" ? String(cf[f.field_key]) : "—") + "</dd>";
        }).join("");
        if (!kv) {
          kv = keys.map(function (k) { return "<dt>" + SC.esc(k) + "</dt><dd>" + SC.esc(String(cf[k])) + "</dd>"; }).join("");
        }
        return '<div class="card"><div class="card-h">Custom fields</div><div class="card-b"><div class="kv">' + kv + "</div></div></div>";
      })() +
      (typeof SC.pages.crmLeadRequirementsCard === "function" ? SC.pages.crmLeadRequirementsCard(l) : "") +
      "</div>";
  } else if (tab === "requirements") {
    body = typeof SC.pages.crmLeadRequirementsCard === "function" ? SC.pages.crmLeadRequirementsCard(l) : '<p class="page-sub">Requirements</p>';
  } else if (tab === "timeline") {
    var tl = (l.timeline && l.timeline.length) ? l.timeline : [];
    if (!tl.length && !(SC.useMockJourney && SC.useMockJourney())) {
      body = '<div class="card"><div class="card-b page-sub">Loading timeline…</div></div>';
      if (SC.crmApi && !(SC.state && SC.state._leadTlLoading === id)) {
        SC.state = SC.state || {};
        SC.state._leadTlLoading = id;
        SC.crmApi("timeline/lead/" + encodeURIComponent(l.id || l.numeric_id || id)).then(function (data) {
          SC.state._leadTlLoading = null;
          var items = (data && data.items) ? data.items : (Array.isArray(data) ? data : []);
          l.timeline = items;
          SC.upsertItem("crmLeads", l);
          SC.route();
        }).catch(function () { SC.state._leadTlLoading = null; });
      }
    } else if (!tl.length) {
      tl = [
        { when: l.created || "", event: (l.source || "Lead") + " Lead Created", detail: l.id },
        { when: "", event: "Assigned to " + (l.owner || "—"), detail: "" },
        { when: "", event: st, detail: "Score " + score + "%" }
      ];
      body = '<div class="card"><div class="card-b">' + SC.renderJourneyTimeline(tl) + "</div></div>";
    } else {
      body = '<div class="card"><div class="card-b">' + SC.renderJourneyTimeline(tl) + "</div></div>";
    }
  } else if (tab === "activities") {
    body = '<div class="grid g-2">' +
      ["Calls", "Tasks", "Meetings", "Follow-ups"].map(function (t) {
        return '<div class="card"><div class="card-h">' + t + '</div><div class="card-b page-sub">No ' + t.toLowerCase() + ' logged yet. Use quick actions above.</div></div>';
      }).join("") + "</div>";
  } else if (tab === "communication") {
    var liveComms = !(SC.useMockJourney && SC.useMockJourney());
    if (liveComms) {
      var leadComms = SC.state.leadCommunications || null;
      var leadNum = l.numeric_id || l.id;
      var rows = (leadComms && leadComms.items) ? leadComms.items : [];
      body = '<div class="card"><div class="card-b">' +
        (SC.state.leadCommunicationsError
          ? '<p style="color:var(--danger)">' + SC.esc(SC.state.leadCommunicationsError) + "</p>"
          : (rows.length
            ? SC.table(["Thread", "Channel", "Last message", "Status"], rows.map(function (t) {
                return { cells: [
                  '<a href="#crm/communications?thread=' + t.id + '">' + SC.esc(t.thread_no || ("#" + t.id)) + "</a>",
                  SC.esc(t.channel || "—"),
                  SC.esc(t.last_message || "—"),
                  SC.statusChip(t.status || "Open")
                ]};
              }))
            : '<div class="empty">No conversations linked to this lead yet.</div>')) +
        '<p class="page-sub" style="margin-top:10px"><a class="btn btn-sm" href="#crm/communications?lead_id=' +
          encodeURIComponent(leadNum) + '">Open in Communications</a></p></div></div>';
    } else {
      body = '<div class="card"><div class="card-b">' +
        SC.table(["Channel", "Last message", "Status"], [
          { cells: ["Email", "Quote interest — yesterday", SC.statusChip("Open")] },
          { cells: ["WhatsApp", "Demo link shared", SC.statusChip("Replied")] }
        ]) +
        '<p class="page-sub" style="margin-top:10px">Demo communication preview.</p>' +
        '<a class="btn btn-sm" href="#crm/communications">Open Communications</a></div></div>';
    }
  } else if (tab === "notes") {
    body = '<div class="card"><div class="card-b">' +
      (typeof SC.renderRelatedNotes === "function" ? SC.renderRelatedNotes(l.id) : '<p class="page-sub">No notes yet.</p>') +
      '<button class="btn btn-sm" style="margin-top:10px" data-action="add-note" data-id="' + lid + '">Add Note</button></div></div>';
  } else if (tab === "documents") {
    body = '<div class="card"><div class="card-b">' +
      '<div class="attach-drop"><i data-lucide="folder-up"></i><div><strong>Upload documents</strong><div class="page-sub">Brochures, RFQs, visiting cards — UI only</div></div></div>' +
      SC.table(["Document", "Type", "Uploaded"], [
        { cells: ["Requirement brief.pdf", "PDF", l.created || "—"] },
        { cells: ["Visiting card.jpg", "Image", "—"] }
      ]) + "</div></div>";
  } else if (tab === "attribution") {
    var latest = (l.social_form && l.social_form.source) || l.latest_source || l.source;
    body = '<div class="card"><div class="card-b"><div class="kv">' +
      "<dt>First Source</dt><dd>" + SC.esc(l.first_source || l.source) + "</dd>" +
      "<dt>Latest Source</dt><dd>" + SC.esc(latest || "—") + "</dd>" +
      "<dt>Campaign</dt><dd>" + SC.esc((l.social_form && l.social_form.campaign) || l.campaign || "—") + "</dd>" +
      (l.social_form ? "" : "<dt>Ad</dt><dd>" + SC.esc(l.ad_name || "Lead Ad · Primary") + "</dd>") +
      "<dt>UTM Source</dt><dd>" + SC.esc(l.utm_source || (l.social_form ? latest : l.source) || "—") + "</dd>" +
      "<dt>UTM Medium</dt><dd>" + SC.esc(l.utm_medium || (l.social_form ? "social" : (l.source_type || "cpc"))) + "</dd>" +
      "<dt>UTM Campaign</dt><dd>" + SC.esc(l.utm_campaign || l.campaign || "—") + "</dd>" +
      (l.social_form ? "" : "<dt>Touchpoints</dt><dd>" + SC.esc(String(l.touchpoints || 3)) + "</dd>") +
      (l.social_form && l.social_form.message ? "<dt>Requirement</dt><dd>" + SC.esc(l.social_form.message) + "</dd>" : "") +
      "</div></div></div>";
  } else if (tab === "qualify") {
    body = SC.pages.crmLeadQualifyPanel(l);
  }

  var salesBanner = "";
  if (hasOpp) {
    var oid = l.crm_opportunity_id || l.crmOpportunityId;
    salesBanner = '<div class="card" style="margin-bottom:12px;border-color:color-mix(in srgb, var(--ok) 35%, var(--line))"><div class="card-b" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">' +
      "<div><strong>Converted</strong> · CRM Opportunity <a href=\"#crm/opportunities/" + SC.esc(String(oid)) + "\">" + SC.esc(String(oid)) + "</a></div>" +
      '<a class="btn btn-primary btn-sm" href="#crm/opportunities/' + SC.esc(String(oid)) + '">Open Opportunity</a></div></div>';
  } else if (l.handed_to_sales && l.sales_opportunity_id) {
    salesBanner = '<div class="card" style="margin-bottom:12px;border-color:color-mix(in srgb, var(--ok) 35%, var(--line))"><div class="card-b" style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center">' +
      "<div><strong>Legacy Sales link</strong> · <a href=\"#sales/opportunities/" + SC.esc(l.sales_opportunity_id) + "\">" + SC.esc(l.sales_opportunity_id) + "</a></div>" +
      '<a class="btn btn-primary btn-sm" href="#sales/opportunities/' + SC.esc(l.sales_opportunity_id) + '">Open in Sales</a></div></div>';
  }

  return SC.crumbs([{ href: "#crm/leads", label: "Leads" }, { href: "#crm/leads/" + id, label: l.contact || id }]) +
    '<div class="lead-hero card" style="margin-bottom:12px"><div class="card-b">' +
    "<h1 style=\"margin:0 0 4px;font-size:24px\">" + SC.esc(l.contact || "Lead") + "</h1>" +
    '<div class="page-sub">Company: <strong>' + SC.esc(l.company) + "</strong> · " + SC.esc(l.id) + "</div>" +
    '<div class="meta-row" style="margin-top:10px">' +
      SC.statusChip(st) + SC.tempChip(l.temperature) +
      SC.statusChip(l.contact_status_label || l.contact_status || "Yet to Contact") +
      '<span class="chip">Score ' + score + "%</span>" +
      '<span class="chip">Owner · ' + SC.esc(l.owner || "—") + "</span>" +
      '<span class="chip">Source · ' + SC.esc(l.source || "—") + "</span>" +
      '<span class="chip">Last contact · ' + SC.esc(l.last_activity || "—") + "</span>" +
      '<span class="chip">Next follow-up · ' + SC.esc(l.next_follow_up || "—") + "</span>" +
    "</div>" +
    (typeof SC.workflowNextCard === "function" ? SC.workflowNextCard(SC.leadNextStep(l)) : "") +
    '<div class="lead-actions">' +
      '<button class="btn btn-sm" data-action="log-call" data-id="' + lid + '">Call</button>' +
      '<a class="btn btn-sm" href="' + (typeof SC.emailHref === "function" ? SC.emailHref({ lead: l.id }) : "#crm/communications") + '">Email</a>' +
      '<button class="btn btn-sm" data-action="crm-whatsapp" data-id="' + lid + '">WhatsApp</button>' +
      '<button class="btn btn-sm" data-action="sched-meet" data-id="' + lid + '">Schedule Meeting</button>' +
      '<button class="btn btn-sm" data-action="add-task" data-id="' + lid + '">Add Task</button>' +
      '<button class="btn btn-sm" data-action="add-note" data-id="' + lid + '">Add Note</button>' +
      '<button class="btn btn-sm" data-action="follow-up" data-id="' + lid + '">Create Follow-up</button>' +
      '<button class="btn btn-sm" data-action="open-crm-qualify" data-id="' + lid + '">Qualify Lead</button>' +
      (hasOpp
        ? '<a class="btn btn-sm" href="#crm/opportunities/' + SC.esc(String(l.crm_opportunity_id || l.crmOpportunityId)) + '">View Opportunity</a>'
        : '<button class="btn btn-sm" data-action="create-crm-opportunity" data-id="' + lid + '">Create Opportunity</button>') +
    "</div></div></div>" +
    salesBanner +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/leads/' + encodeURIComponent(id) + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.crmLeadRequirementsCard = function (l) {
  var items = (l.requirements && l.requirements.items) ? l.requirements.items : (Array.isArray(l.requirements) ? l.requirements : []);
  var leadNum = l.numeric_id || l.id;
  SC.state = SC.state || {};
  SC.state.reqLoaded = SC.state.reqLoaded || {};
  var reqKey = String(leadNum);
  if (SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && !SC.state.reqLoaded[reqKey]) {
    SC.state.reqLoaded[reqKey] = "pending";
    SC.crmApi("requirements?lead_id=" + encodeURIComponent(leadNum)).then(function (data) {
      SC.state.reqLoaded[reqKey] = "done";
      var loaded = (data && data.items) ? data.items : [];
      l.requirements = { items: loaded };
      SC.upsertItem("crmLeads", l);
      if (loaded.length && typeof SC.route === "function") SC.route();
    }).catch(function () { SC.state.reqLoaded[reqKey] = "done"; });
  }
  var rows = (items || []).map(function (r) {
    return "<tr><td>" + SC.esc(r.summary || "—") + "</td><td>" + SC.esc(r.product_service || "—") + "</td><td>" +
      SC.esc(r.quantity != null && r.quantity !== "" ? String(r.quantity) : "—") + "</td><td>" +
      SC.esc(r.timeline || "—") + "</td><td>" + SC.esc(r.delivery_location || "—") + "</td></tr>";
  }).join("");
  var productNames = (SC_DATA.products || []).map(function (p) { return p.name || p.product_name || ""; }).filter(Boolean);
  var currentProduct = l.product || "";
  if (currentProduct && productNames.indexOf(currentProduct) < 0) productNames.unshift(currentProduct);
  productNames = ["Select product"].concat(productNames);
  if (productNames.indexOf("Other") < 0) productNames.push("Other");
  return '<div class="card"><div class="card-h">Requirements</div><div class="card-b">' +
    (rows
      ? '<div class="table-wrap" style="margin-bottom:12px"><table class="data req-list"><thead><tr><th>Summary</th><th>Product</th><th>Qty</th><th>Timeline</th><th>Delivery location</th></tr></thead><tbody>' + rows + "</tbody></table></div>"
      : '<p class="page-sub">No structured requirements yet. The lead requirement note is still kept.</p>') +
    '<div class="form-grid">' +
      SC.field("Summary", "reqSummary", "") +
      SC.otherSelect("Product / service", "reqProduct", productNames, currentProduct || "Select product", "Product or service") +
      SC.field("Quantity", "reqQty", l.qty || "1") +
      SC.field("Budget", "reqBudget", l.budget || "") +
      SC.otherSelect("Timeline", "reqTimeline", ["Select timeline", "Immediate", "This month", "1–3 months", "3–6 months", "6–12 months", "Not decided", "Other"], "Select timeline", "Timeline") +
      '<div class="field"><label>Expected purchase date</label><input class="input" id="reqPurchase" name="reqPurchase" type="date" value="' + SC.esc(l.purchase || "") + '"></div>' +
      SC.otherSelect("Delivery location", "reqLocation", ["Select location", "West", "South", "North", "East", "Hyderabad", "Customer site", "Other"], "Select location", "Delivery location") +
      '<div class="field full"><label>Technical requirements</label><textarea class="textarea" id="reqTech" rows="2"></textarea></div>' +
      '<div class="field full"><label>Business requirements</label><textarea class="textarea" id="reqBiz" rows="2"></textarea></div>' +
      '<div class="field full"><label>Use case</label><textarea class="textarea" id="reqUse" rows="2"></textarea></div>' +
    "</div>" +
    '<button class="btn btn-sm btn-primary" style="margin-top:8px" data-action="save-crm-requirement" data-lead-id="' + SC.esc(String(leadNum)) + '">Save requirement</button>' +
    "</div></div>";
};

SC.pages.crmLeadQualifyPanel = function (l) {
  var score = SC.weightedQualScore(l);
  var minScore = SC.minConversionScore();
  var q = l.qualification || {};
  var lid = SC.esc(String(l.id));
  var criteria = typeof SC.getQualCriteria === "function" ? SC.getQualCriteria() : SC.qualCriteriaMeta;
  var missing = typeof SC.missingMandatoryCriteria === "function" ? SC.missingMandatoryCriteria(l) : [];
  var setup = typeof SC.ensureCrmSetup === "function" ? SC.ensureCrmSetup() : {};
  var requireMand = setup.requireMandatoryCriteria !== false;
  var ok = score >= minScore && (!requireMand || !missing.length);
  var locked = !!(l.handed_to_sales || l.crm_opportunity_id || /converted/i.test(String(l.status || "")));
  var rows = criteria.map(function (c) {
    var choices = SC.qualOptionSets[c.key];
    var current = q[c.key];
    var pts = SC.qualChoiceScore(c.key, current);
    var controls;
    if (choices) {
      controls = choices.map(function (opt) {
        var on = current === opt[0] || current === true && opt[1] === 100;
        return '<label style="display:flex;gap:8px;align-items:center;margin:4px 0">' +
          '<input type="radio" name="qual_' + SC.esc(c.key) + '" data-qual-key="' + SC.esc(c.key) + '" data-lead-id="' + lid + '" value="' + SC.esc(opt[0]) + '"' +
          (on ? " checked" : "") + (locked ? " disabled" : "") + ' onchange="SC.paintQualLive && SC.paintQualLive()"> ' +
          SC.esc(opt[0]) + "</label>";
      }).join("");
    } else {
      controls = '<label style="display:flex;gap:8px;align-items:center;margin:0">' +
        '<input type="checkbox" data-qual-key="' + SC.esc(c.key) + '" data-lead-id="' + lid + '"' + (current ? " checked" : "") +
        (locked ? " disabled" : "") + ' onchange="SC.paintQualLive && SC.paintQualLive()"> ' + SC.esc(c.label) + "</label>";
    }
    return "<tr><td><strong>" + SC.esc(c.label) + "</strong><div>" + controls + "</div></td>" +
      "<td>" + (c.mandatory ? '<span class="chip chip-warn">Mandatory</span>' : '<span class="chip">Optional</span>') + "</td>" +
      "<td>" + c.weight + "</td>" +
      "<td>" + (pts == null ? 0 : Math.round(c.weight * pts / 100)) + "</td></tr>";
  }).join("");

  var statusLabel = /^Unqualified$/i.test(SC.leadStatusNorm(l)) ? "Unqualified"
    : (/^Qualified$/i.test(SC.leadStatusNorm(l)) || ok ? "Qualified" : (score ? "Needs Review" : "Not Qualified"));
  var completed = criteria.filter(function (c) { return q[c.key]; });
  var missingList = criteria.filter(function (c) { return !q[c.key]; });
  var bar = '<div style="height:10px;background:var(--line,#e5e7eb);border-radius:99px;overflow:hidden;margin:8px 0 12px">' +
    '<div style="height:100%;width:' + Math.min(100, score) + '%;background:var(--ok,#16a34a)"></div></div>' +
    '<p class="page-sub" style="margin:0 0 8px">Qualification Progress · ' + score + "%</p>" +
    (completed.length ? "<p style=\"margin:0 0 6px\"><strong>Completed:</strong> " + completed.map(function (c) { return "✓ " + SC.esc(c.label); }).join(" · ") + "</p>" : "") +
    (missingList.length ? "<p class=\"page-sub\" style=\"margin:0 0 10px\"><strong>Missing:</strong> " + missingList.map(function (c) { return "○ " + SC.esc(c.label); }).join(" · ") + "</p>" : "");

  return '<div class="grid g-2" style="margin-bottom:12px">' +
      SC.kpi("Qualification Score", score + "%") +
      SC.kpi("Status", statusLabel) +
      SC.kpi("Minimum score", minScore + "%") +
      SC.kpi("Buying Intent", l.buying_intent || "—") +
    "</div>" +
    '<div class="card" style="margin-bottom:12px"><div class="card-h">Qualification checklist</div><div class="card-b">' +
    bar +
    '<p class="page-sub">Choose one answer per criterion. Score <strong id="qualLiveScore">' + score + " / 100</strong>. Qualify when the score is at least " + minScore + " and mandatory answers are set.</p>" +
    '<div class="table-wrap"><table class="data"><thead><tr><th>Criterion</th><th>Type</th><th>Weight</th><th>Score</th></tr></thead><tbody>' +
    rows + "</tbody></table></div>" +
    (missing.length
      ? '<p class="page-sub" style="margin-top:8px;color:var(--warn)">Missing mandatory: ' + SC.esc(missing.map(function (m) { return m.label; }).join(", ")) + "</p>"
      : "") +
    (!locked
      ? '<div class="form-grid" style="margin-top:12px">' +
        SC.selectF("Buying intent", "qualBuyingIntent", ["", "Exploring", "Interested", "Confirmed", "Not interested"], l.buying_intent || "") +
        '<div class="field full"><label>Unqualified reason (required when marking Unqualified)</label>' +
        '<textarea class="textarea" id="qualUnqualReason" rows="2" placeholder="Budget unavailable, wrong product fit, not decision maker…">' +
        SC.esc(l.lost_notes || l.unqualified_reason || "") + "</textarea></div></div>" +
        '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' +
        '<button class="btn" data-action="save-crm-qualify" data-decision="needs_more_information" data-id="' + lid + '">Save qualification</button>' +
        '<button class="btn" data-action="save-crm-qualify" data-decision="needs_more_information" data-id="' + lid + '">Keep nurturing</button>' +
        '<button class="btn btn-primary" data-action="save-crm-qualify" data-decision="qualified" data-id="' + lid + '"' +
          (ok ? "" : ' title="Need score ≥ ' + minScore + ' and mandatory criteria"') + ">Qualify lead</button>" +
        '<button class="btn" data-action="save-crm-qualify" data-decision="unqualified" data-id="' + lid + '">Mark not qualified</button>' +
        (ok
          ? '<button class="btn btn-primary" data-action="create-crm-opportunity" data-id="' + lid + '">Create Opportunity</button>'
          : "") +
        '<a class="btn btn-sm" href="#crm/settings/qualification">Customise criteria</a>' +
        "</div>"
      : '<p class="page-sub" style="margin-top:12px">Qualification locked — opportunity already created or lead handed to Sales.</p>') +
    "</div></div>" +
    (function () {
      var hist = l.qualification_history || [];
      if (!hist.length) return "";
      return '<div class="card"><div class="card-h">Qualification history</div><div class="card-b">' +
        SC.table(["Date", "Score", "Status", "Changed by", "Comment"], hist.map(function (h) {
          return { cells: [SC.esc(h.when || ""), (h.score || 0) + " / 100", SC.esc(h.status || ""), SC.esc(h.changed_by || ""), SC.esc(h.comment || "")] };
        })) + "</div></div>";
    })();
};

SC.paintQualLive = function () {
  var lead = { qualification: {} };
  document.querySelectorAll("[data-qual-key]").forEach(function (el) {
    var key = el.getAttribute("data-qual-key");
    if (el.type === "radio") {
      if (el.checked) lead.qualification[key] = el.value;
    } else if (el.type === "checkbox") {
      lead.qualification[key] = !!el.checked;
    }
  });
  var score = SC.weightedQualScore(lead);
  var node = document.getElementById("qualLiveScore");
  if (node) node.textContent = score + " / 100";
};

SC.pages.crmContacts = function () {
  var rows = (SC_DATA.crmContacts || []).map(function (c) {
    return { id: c.id, cells: [
      '<a href="#crm/contacts/' + SC.esc(c.id) + '">' + SC.esc(c.id) + "</a>",
      SC.esc(c.name), SC.esc(c.account), SC.esc(c.phone), SC.esc(c.email),
      SC.esc(c.designation || "—"), SC.esc(c.owner || "—"),
      SC.esc(c.last_activity || "—"), SC.esc(c.created || "—")
    ]};
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/contacts", label: "Contacts" }]) +
    SC.pageHead("Contacts", "People linked to accounts — not Sales customers until Deal Won.") +
    (rows.length
      ? SC.table(["Contact ID", "Name", "Account", "Mobile", "Email", "Designation", "Owner", "Last Activity", "Created Date"], rows, { table: "crm.contacts", keys: ["id", "name", "account", "phone", "email", "designation", "owner", "last_activity", "created"] })
      : '<div class="card"><div class="card-b page-sub">No contacts yet.</div></div>');
};

SC.pages.crmContactDetail = function (id) {
  var c = (SC_DATA.crmContacts || []).find(function (x) { return String(x.id) === String(id); });
  if (!c) return SC.empty("Contact not found");
  var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "profile";
  var tabs = {
    profile: "Profile", account: "Account", opportunities: "Opportunities", activities: "Activities",
    communications: "Communications", quotations: "Quotations", orders: "Orders", notes: "Notes",
    documents: "Documents", timeline: "Timeline"
  };
  var body = tab === "profile"
    ? '<div class="kv"><dt>Contact ID</dt><dd>' + SC.esc(c.id) + "</dd><dt>Name</dt><dd>" + SC.esc(c.name) + "</dd>" +
      "<dt>Designation</dt><dd>" + SC.esc(c.designation || "—") + "</dd><dt>Mobile</dt><dd>" + SC.esc(c.phone) + "</dd>" +
      "<dt>Email</dt><dd>" + SC.esc(c.email) + "</dd><dt>Owner</dt><dd>" + SC.esc(c.owner || "—") + "</dd></div>"
    : tab === "account"
      ? '<p>Linked account: <a href="#crm/accounts/' + SC.esc(c.account_id || "") + '">' + SC.esc(c.account) + "</a></p>"
      : '<p class="page-sub">' + SC.esc(tabs[tab]) + " for this contact (mock). Related Sales records appear after Deal Won.</p>";
  return SC.crumbs([{ href: "#crm/contacts", label: "Contacts" }, { href: "#crm/contacts/" + id, label: c.name }]) +
    SC.pageHead(c.name, c.id + " · " + SC.esc(c.account || ""), '<a class="btn btn-sm" href="' + (typeof SC.emailHref === "function" ? SC.emailHref({ contact: c.id }) : "#crm/communications") + '">Email</a>') +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/contacts/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div><div class=\"card\"><div class=\"card-b\">" + body + "</div></div>";
};

SC.pages.crmAccounts = function () {
  var rows = (SC_DATA.crmAccounts || []).map(function (a) {
    return { id: a.id, cells: [
      '<a href="#crm/accounts/' + SC.esc(a.id) + '">' + SC.esc(a.id) + "</a>",
      SC.esc(a.name), SC.esc(a.industry || "—"), SC.esc(a.customer_type || a.type || "Prospect"),
      SC.esc(a.territory || "—"), SC.esc(a.owner || "—"),
      String(a.contacts_count || 0), String(a.open_opps || 0),
      SC.inr(a.lifetime_revenue || 0), SC.statusChip(a.status || "Active")
    ]};
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/accounts", label: "Accounts" }]) +
    SC.pageHead("Accounts", "Companies / business prospects. Sales Customers are created only after Deal Won.",
      '<a class="btn btn-primary btn-sm" href="#crm/accounts/new">New account</a>') +
    (rows.length
      ? SC.table(["Account ID", "Company Name", "Industry", "Customer Type", "Territory", "Account Owner", "Contacts", "Open Opportunities", "Lifetime Revenue", "Status"], rows, { table: "crm.accounts", keys: ["id", "company", "industry", "type", "territory", "owner", "contacts", "opportunities", "revenue", "status"] })
      : '<div class="card"><div class="card-b page-sub">No accounts yet.</div></div>');
};

SC.pages.crmAccountNew = function () {
  return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/new", label: "New" }]) +
    SC.pageHead("New Account", "CRM account only — not a Sales customer.") +
    '<div class="card"><div class="card-b"><div class="form-grid">' +
    SC.field("Company Name", "name", "", true) +
    SC.field("Industry", "industry", "") +
    SC.selectF("Customer Type", "customer_type", ["Prospect", "Partner", "Vendor", "Customer"], "Prospect") +
    SC.selectF("Territory", "territory", ["West", "South", "North", "East"], "West") +
    SC.field("Phone", "phone", "") + SC.field("Email", "email", "") +
    '</div><div class="form-actions"><a class="btn" href="#crm/accounts">Cancel</a> ' +
    '<button class="btn btn-primary" data-action="save-crm-account">Save</button></div></div></div>';
};

SC.pages.crmAccountDetail = function (id) {
  var a = (SC_DATA.crmAccounts || []).find(function (x) { return String(x.id) === String(id); });
  if (!a) return SC.empty("Account not found");
  var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "overview";
  var tabs = {
    overview: "Overview", contacts: "Contacts", opportunities: "Opportunities", quotations: "Quotations",
    orders: "Orders", activities: "Activities", communications: "Communications", documents: "Documents", timeline: "Timeline"
  };
  var contacts = (SC_DATA.crmContacts || []).filter(function (c) { return c.account_id === a.id || c.account === a.name; });
  var body = "";
  if (tab === "overview") {
    body = '<div class="grid g-4" style="margin-bottom:12px">' +
      SC.kpi("Contacts", String(contacts.length)) +
      SC.kpi("Open Opportunities", String(a.open_opps || 0)) +
      SC.kpi("Lifetime Revenue", SC.inr(a.lifetime_revenue || 0)) +
      SC.kpi("Status", a.status || "Active") +
      "</div><div class=\"kv\">" +
      "<dt>Industry</dt><dd>" + SC.esc(a.industry || "—") + "</dd>" +
      "<dt>Type</dt><dd>" + SC.esc(a.customer_type || a.type) + "</dd>" +
      "<dt>Territory</dt><dd>" + SC.esc(a.territory) + "</dd>" +
      "<dt>Owner</dt><dd>" + SC.esc(a.owner) + "</dd>" +
      "<dt>Phone / Email</dt><dd>" + SC.esc(a.phone) + " · " + SC.esc(a.email) + "</dd></div>";
  } else if (tab === "contacts") {
    body = contacts.length
      ? SC.table(["Contact", "Mobile", "Email"], contacts.map(function (c) {
          return { cells: ['<a href="#crm/contacts/' + c.id + '">' + SC.esc(c.name) + "</a>", SC.esc(c.phone), SC.esc(c.email)] };
        }))
      : '<p class="page-sub">No contacts linked.</p>';
  } else {
    body = '<p class="page-sub">' + SC.esc(tabs[tab]) + " — 360° mock panel for this account.</p>";
  }
  return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/" + id, label: a.name }]) +
    SC.pageHead(a.name, a.id + " · Account 360°", '<a class="btn btn-sm" href="' + (typeof SC.emailHref === "function" ? SC.emailHref({ account: a.id }) : "#crm/communications") + '">Email</a>') +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/accounts/' + id + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + "</div><div class=\"card\"><div class=\"card-b\">" + body + "</div></div>";
};

SC.pages.crmCustomer360 = function () {
  var h = SC.parseHash();
  var live = (SC.state && SC.state.customer360) || null;
  var accounts = SC_DATA.crmAccounts || [];
  if (live && live.items && !live.account && !live.lead) {
    accounts = live.items.map(function (a) {
      return { id: String(a.id), name: a.name, account_no: a.account_no, status: a.status };
    });
    live = null;
  }

  var pickId = (h.q && h.q.account) || "";
  var pickLead = (h.q && h.q.lead) || "";
  if (!pickId && !pickLead && accounts[0]) pickId = String(accounts[0].id || accounts[0].numeric_id || "");

  if (!live && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && (pickId || pickLead)) {
    var path = pickLead
      ? ("customer-360/lead/" + encodeURIComponent(pickLead))
      : ("customer-360/" + encodeURIComponent(pickId));
    if (!(SC.state && SC.state._c360Loading === path)) {
      SC.state = SC.state || {};
      SC.state._c360Loading = path;
      SC.crmApi(path).then(function (data) {
        SC.state._c360Loading = null;
        SC.state.customer360 = data;
        SC.route();
      }).catch(function () { SC.state._c360Loading = null; });
    }
  }

  if (live && (live.account || live.lead)) {
    var label = live.label || (live.is_customer ? "Customer 360" : "Prospect 360");
    var a = live.account || {};
    var sum = live.summary || {};
    var name = a.name || (live.lead && (live.lead.company || live.lead.contact)) || "Record";
    var oppRows = (live.opportunities || []).map(function (o) {
      return { cells: [
        '<a href="#crm/opportunities/' + encodeURIComponent(o.id) + '">' + SC.esc(o.id) + "</a>",
        SC.esc(o.name), SC.statusChip(o.stage || o.status), SC.inr(o.amount || 0),
        o.handoff ? SC.statusChip(o.handoff.status) : "—"
      ]};
    });
    var hoRows = (live.handoffs || []).map(function (hh) {
      return { cells: [
        SC.esc(hh.handoff_no || String(hh.id)),
        SC.statusChip(hh.status),
        SC.inr(hh.final_value || 0),
        hh.open_in_sales ? '<a class="btn btn-sm" href="' + SC.esc(hh.open_in_sales) + '">Open in Sales</a>' : (hh.sales_record_ref || "—")
      ]};
    });
    var tl = live.timeline || [];
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/customer-360", label: label }]) +
      '<div class="lead-hero card" style="margin-bottom:12px"><div class="card-b">' +
      "<h1 style=\"margin:0 0 4px\">" + SC.esc(name) + "</h1>" +
      '<div class="page-sub">' + SC.esc(label) + (a.account_no ? (" · " + SC.esc(a.account_no)) : "") +
        (live.lead ? (" · Lead " + SC.esc(live.lead.id)) : "") + "</div>" +
      (accounts.length
        ? '<select class="select" style="margin-top:10px;max-width:320px" onchange="location.hash=\'#crm/customer-360?account=\'+encodeURIComponent(this.value)">' +
          accounts.map(function (x) {
            var xid = String(x.id || x.numeric_id || "");
            return '<option value="' + SC.esc(xid) + '"' + (xid === String(pickId) ? " selected" : "") + ">" + SC.esc(x.name) + "</option>";
          }).join("") + "</select>"
        : "") +
      (sum.open_in_sales ? ' <a class="btn btn-primary btn-sm" style="margin-left:8px" href="' + SC.esc(sum.open_in_sales) + '">Open in Sales</a>' : "") +
      "</div></div>" +
      '<div class="grid g-4" style="margin-bottom:14px">' +
        SC.kpi("Contacts", String(sum.contacts || 0), "#crm/contacts") +
        SC.kpi("Open CRM Opps", String(sum.open_opps || 0), "#crm/opportunities?view=open") +
        SC.kpi("Won Opps", String(sum.won_opps || 0), "#crm/opportunities?view=won") +
        SC.kpi("Won Value", SC.inr(sum.won_value || 0)) +
        SC.kpi("Open Conversations", String((sum.communications && sum.communications.open_count) || 0), (sum.communications && sum.communications.href) || "#crm/communications") +
        SC.kpi("Unread Messages", String((sum.communications && sum.communications.unread_count) || 0), (sum.communications && sum.communications.href) || "#crm/communications") +
      "</div>" +
      (function () {
        var sup = live.support || {};
        var s = sup.summary || {};
        var items = sup.items || [];
        return '<div class="card" style="margin-bottom:12px"><div class="card-h">Support Summary</div><div class="card-b">' +
          '<div class="grid g-4" style="margin-bottom:12px">' +
          SC.kpi("Open Tickets", String(s.open || 0)) +
          SC.kpi("Resolved Tickets", String(s.resolved || 0)) +
          SC.kpi("Overdue Tickets", String(s.overdue || 0)) +
          SC.kpi("Warranty Cases", String(s.warranty || 0)) +
          "</div>" +
          '<p class="page-sub">Last ticket ' + SC.esc(s.last_ticket || "—") + " · Last interaction " + SC.esc(s.last_interaction || "—") + "</p>" +
          (items.length ? SC.table(["Ticket", "Subject", "Product", "Status", "Created", "Last Reply"], items.slice(0, 8).map(function (t) {
            var href = t.open_url || ("#sales/support/" + encodeURIComponent(t.id));
            return { cells: [
              '<a href="' + SC.esc(href) + '">' + SC.esc(t.id) + "</a>",
              SC.esc(t.subject || "—"), SC.esc(t.product || "—"), SC.statusChip(t.status), SC.esc(t.created || "—"), SC.esc(t.updated || "—")
            ]};
          })) : '<p class="page-sub">No Customer Support tickets are linked to this customer.</p>') +
          '<a class="btn btn-sm" href="#sales/support?tab=tickets">View Support</a> <a class="btn btn-sm" href="#sales/support?tab=tickets">Raise Ticket</a></div></div>';
      })() +
      ((sum.communications && sum.communications.items && sum.communications.items.length)
        ? '<div class="card" style="margin-bottom:12px"><div class="card-h">Recent Communications</div><div class="card-b">' +
          SC.table(["Participant", "Channel", "Preview", ""], sum.communications.items.slice(0, 5).map(function (t) {
            return { cells: [
              SC.esc(t.contact_name || "—"),
              SC.esc(t.channel || "—"),
              SC.esc(t.last_message || "—"),
              '<a class="btn btn-sm" href="#crm/communications?thread=' + t.id + '">Open</a>'
            ]};
          })) +
          '<p class="page-sub" style="margin-top:8px"><a href="' + SC.esc((sum.communications && sum.communications.href) || "#crm/communications") + '">View in Communications →</a></p>' +
          "</div></div>"
        : "") +
      '<div class="grid g-2"><div class="card"><div class="card-h">CRM Opportunities</div><div class="card-b">' +
        (oppRows.length ? SC.table(["ID", "Name", "Stage", "Value", "Handoff"], oppRows) : '<p class="page-sub">No CRM opportunities yet.</p>') +
      "</div></div>" +
      '<div class="card"><div class="card-h">Sales Handoffs</div><div class="card-b">' +
        (hoRows.length ? SC.table(["Handoff", "Status", "Value", "Sales"], hoRows) : '<p class="page-sub">No handoffs yet. Send an opportunity to Sales.</p>') +
      "</div></div></div>" +
      '<div class="card" style="margin-top:12px"><div class="card-h">Unified timeline</div><div class="card-b">' +
        (tl.length ? SC.renderJourneyTimeline(tl) : '<p class="page-sub">No timeline events yet.</p>') +
      "</div></div>";
  }

  if (!accounts.length) {
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/customer-360", label: "Customer 360°" }]) +
      SC.empty("Prospect / Customer 360°", "No accounts yet. Qualify a lead and Create Opportunity to build Account + Contact.");
  }

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/customer-360", label: "Customer 360°" }]) +
    SC.pageHead("Prospect / Customer 360°", "Select an account to load live CRM opportunities, handoffs, and timeline.") +
    '<div class="card"><div class="card-b">' +
    SC.table(["Account", "Status", "Open"], accounts.map(function (x) {
      var xid = String(x.id || x.numeric_id || "");
      return { cells: [
        '<a href="#crm/customer-360?account=' + encodeURIComponent(xid) + '">' + SC.esc(x.name) + "</a>",
        SC.statusChip(x.status || x.account_type || "Active"),
        '<a class="btn btn-sm" href="#crm/customer-360?account=' + encodeURIComponent(xid) + '">Open 360</a>'
      ]};
    })) + "</div></div>";
};

SC.pages.crmActivities = function () {
  var h = SC.parseHash();
  var tab = (h.q && h.q.tab) || "tasks";
  var view = (h.q && h.q.view) || "list";
  var tabs = { tasks: "Tasks", calls: "Calls", meetings: "Meetings", followups: "Follow-ups", calendar: "Calendar" };
  var acts = (SC_DATA.activities || []).slice();
  var filtered = acts.filter(function (a) {
    if (tab === "calls") return /call/i.test(a.type || "");
    if (tab === "meetings") return /meet/i.test(a.type || "");
    if (tab === "followups") return /follow/i.test(a.type || a.name || a.subject || "");
    if (tab === "calendar") return true;
    return true;
  });
  var body = view === "calendar"
    ? '<div class="card"><div class="card-b"><div class="page-sub">Week strip</div>' +
      '<div class="crm-cal-grid">' + ["Mon", "Tue", "Wed", "Thu", "Fri"].map(function (d, i) {
        return '<div class="crm-cal-day"><strong>' + d + "</strong>" +
          (filtered[i] ? '<div class="crm-cal-item">' + SC.esc(filtered[i].name || filtered[i].subject || "") + "</div>" : "") + "</div>";
      }).join("") + "</div></div></div>"
    : (filtered.length
      ? SC.table(["Activity", "Type", "Related", "Owner", "When", "Status"], filtered.map(function (a) {
          return { cells: [
            SC.esc(a.name || a.subject || a.id || "—"),
            SC.esc(a.type || "task"),
            SC.esc(a.related || a.related_no || a.relatedType || "—"),
            SC.esc(a.owner || "—"),
            SC.esc(a.due || a.when || a.start_at || "—"),
            SC.statusChip(a.status || "Scheduled")
          ]};
        }))
      : '<div class="card"><div class="card-b page-sub">No activities yet. Log a call or task from a Lead or CRM Opportunity.</div></div>');
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/activities", label: "Activities" }]) +
    SC.pageHead("Activities", "Tasks, calls, and meetings related to CRM leads and opportunities.",
      '<button class="btn btn-primary btn-sm" data-action="add-task">Add task</button>') +
    '<div class="toolbar"><div class="seg">' +
      '<a class="seg-btn' + (view === "list" ? " selected" : "") + '" href="#crm/activities?tab=' + tab + '&view=list"><strong>List</strong></a>' +
      '<a class="seg-btn' + (view === "calendar" ? " selected" : "") + '" href="#crm/activities?tab=' + tab + '&view=calendar"><strong>Calendar</strong></a>' +
    '</div></div>' +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/activities?tab=' + t + "&view=" + view + '">' + tabs[t] + "</a>";
    }).join("") + "</div>" + body;
};

SC.pages.crmCommunications = function () {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  if (!live) {
    return SC.pages.crmCommunicationsMock();
  }
  var err = SC.state.crmCommsError;
  if (err && !SC.state.crmCommsList) {
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/communications", label: "Communications" }]) +
      SC.pageHead("Communications", "Unified CRM inbox") +
      '<div class="card"><div class="card-b"><p style="color:var(--danger)">' + SC.esc(err) + "</p>" +
      "<p class=\"page-sub\">No mock conversations are shown when demo mode is off.</p></div></div>";
  }
  if (!SC.state.crmCommsList) {
    return SC.empty("Loading conversations…");
  }

  var q = (SC.parseHash().q) || {};
  var items = SC.state.crmCommsList.items || [];
  var providers = SC.state.crmCommsList.providers || [];
  var scope = q.scope || (SC.state.crmInbox && SC.state.crmInbox.scope) || "all";
  var channel = q.channel || (SC.state.crmInbox && SC.state.crmInbox.channel) || "all";
  var activeId = q.thread || (SC.state.crmInbox && SC.state.crmInbox.thread) || (items[0] && items[0].id) || null;
  if (channel && channel !== "all" && items.length) {
    var activeRow = items.filter(function (t) { return String(t.id) === String(activeId); })[0];
    if (!activeRow || (activeRow.channel && String(activeRow.channel).toLowerCase() !== String(channel).toLowerCase())) {
      activeId = items[0].id;
      if (SC.state.crmInbox) SC.state.crmInbox.thread = activeId;
    }
  }
  var detail = SC.state.crmCommsDetail;
  if (detail && String(detail.id) !== String(activeId)) detail = null;
  var filters = [
    { id: "all", label: "All" }, { id: "unread", label: "Unread" }, { id: "mine", label: "Assigned to Me" },
    { id: "unassigned", label: "Unassigned" }, { id: "open", label: "Open" },
    { id: "waiting", label: "Waiting" }, { id: "resolved", label: "Resolved" }, { id: "spam", label: "Spam" }
  ];
  var channels = [
    { id: "all", label: "All channels" }, { id: "manual", label: "Manual" }, { id: "email", label: "Email" },
    { id: "whatsapp", label: "WhatsApp" }, { id: "website", label: "Website" },
    { id: "facebook", label: "Facebook" }, { id: "instagram", label: "Instagram" }
  ];

  var manualOk = providers.some(function (p) { return p.key === "manual" && p.connected; });
  var activeProvider = providers.find(function (p) { return p.key === channel; });

  var listHtml = items.length
    ? items.map(function (t) {
        return '<button type="button" class="omni-thread' + (String(t.id) === String(activeId) ? " active" : "") + '" data-action="omni-thread" data-id="' + t.id + '">' +
          "<strong>" + SC.esc(t.contact_name || t.primary_participant_name || "Unknown") +
          (t.unread_count ? ' <span class="chip">' + t.unread_count + "</span>" : "") + "</strong>" +
          "<span>" + SC.esc(t.last_message || t.subject || "—") + "</span>" +
          "<small>" + SC.esc(t.channel) + " · " + SC.esc(t.status) + " · " + SC.esc(t.last_message_at || "") + "</small></button>";
      }).join("")
    : '<div class="empty" style="padding:16px">No conversations match these filters.</div>';

  var center = '<p class="page-sub">Select a conversation</p>';
  if (SC.state.crmCommsDetailError && String(SC.state.crmCommsDetailKey) === String(activeId)) {
    center = '<p style="color:var(--danger)">' + SC.esc(SC.state.crmCommsDetailError) + "</p>";
  } else if (activeId && !detail) {
    center = SC.empty("Loading messages…");
  } else if (detail) {
    var msgs = (detail.messages && detail.messages.items) ? detail.messages.items : (detail.messages || []);
    if (!Array.isArray(msgs)) msgs = [];
    var bubbles = msgs.map(function (m) {
      var cls = m.is_internal ? "omni-bubble internal" : (m.direction === "Outbound" ? "omni-bubble out" : "omni-bubble in");
      return '<div class="' + cls + '">' +
        (m.is_internal ? "<em>Internal note · " + SC.esc(m.sender_name || "") + "</em><br>" : "") +
        SC.esc(m.body_text || m.body || "") +
        '<div class="page-sub" style="margin-top:4px">' + SC.esc(m.sent_at || "") +
        (m.provider_status ? " · " + SC.esc(m.provider_status) : "") + "</div></div>";
    }).join("");
    var channelConnected = detail.channel === "manual" || !!detail.channel_connected || (activeProvider && activeProvider.connected) ||
      providers.some(function (p) { return p.key === detail.channel && p.connected; }) ||
      (detail.channel === "instagram" && providers.some(function (p) { return (p.key === "instagram" || p.key === "meta") && p.connected; }));
    center =
      '<div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;margin-bottom:8px">' +
        "<div><h3 style=\"margin:0 0 4px\">" + SC.esc(detail.contact_name || "Conversation") + "</h3>" +
        '<div class="page-sub">' + SC.esc(detail.channel) + " · " + SC.esc(detail.status) +
        (detail.thread_no ? " · " + SC.esc(detail.thread_no) : "") + "</div></div>" +
        '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
          '<button class="btn btn-sm" data-action="omni-status">Status</button>' +
          '<button class="btn btn-sm" data-action="omni-assign">Assign</button>' +
          '<a class="btn btn-sm" href="' + (typeof SC.emailHref === "function" ? SC.emailHref({ context: "general", to: detail.contact_email || "" }) : "#crm/communications") + '">Use a letter</a>' +
          '<button class="btn btn-sm" data-action="omni-note">Internal Note</button>' +
        "</div></div>" +
      '<div class="omni-msgs">' + (bubbles || '<div class="empty">No messages yet.</div>') + "</div>" +
      (channelConnected
        ? '<div class="omni-compose"><input class="input" id="omniReply" placeholder="Type a reply or log outbound message…">' +
          '<button class="btn btn-primary btn-sm" data-action="omni-send">Send / Log</button></div>'
        : '<div class="omni-compose"><p class="page-sub" style="margin:0;color:var(--danger)">Channel not connected — external send disabled. Use Manual / CRM Log or connect the provider under Integrations.</p></div>');
  }

  var ctx = (detail && detail.context) || { state: "unknown", actions: [] };
  var right = "";
  if (ctx.state === "lead" && ctx.lead) {
    var L = ctx.lead;
    right = "<h4 style=\"margin:0 0 8px\">Lead</h4><div class=\"kv\">" +
      "<dt>Name</dt><dd><a href=\"#crm/leads/" + encodeURIComponent(L.id || L.numeric_id) + "\">" + SC.esc(L.contact || L.name || "") + "</a></dd>" +
      "<dt>Company</dt><dd>" + SC.esc(L.company || "") + "</dd>" +
      "<dt>Stage</dt><dd>" + SC.statusChip(L.status || L.stage || "") + "</dd>" +
      "<dt>Owner</dt><dd>" + SC.esc(L.owner || "") + "</dd></div>";
  } else if (ctx.state === "contact" && ctx.contact) {
    right = "<h4 style=\"margin:0 0 8px\">Contact</h4><div class=\"kv\">" +
      "<dt>Name</dt><dd><a href=\"#crm/contacts/" + ctx.contact.id + "\">" + SC.esc(ctx.contact.name) + "</a></dd>" +
      "<dt>Email</dt><dd>" + SC.esc(ctx.contact.email || "") + "</dd></div>";
  } else if (ctx.state === "opportunity" && ctx.opportunity) {
    var O = ctx.opportunity;
    right = "<h4 style=\"margin:0 0 8px\">CRM Opportunity</h4><div class=\"kv\">" +
      "<dt>Name</dt><dd><a href=\"#crm/opportunities/" + encodeURIComponent(O.id || O.numeric_id) + "\">" + SC.esc(O.name || "") + "</a></dd>" +
      "<dt>Stage</dt><dd>" + SC.statusChip(O.stage || "") + "</dd>" +
      "<dt>Value</dt><dd>" + SC.inr(O.expected_value || O.value || 0) + "</dd></div>";
  } else if (ctx.state === "ambiguous") {
    right = "<h4 style=\"margin:0 0 8px\">Possible CRM matches</h4><p class=\"page-sub\">Choose a record — no silent auto-link.</p>" +
      (ctx.matches || []).map(function (m) {
        return '<button class="btn btn-sm" style="display:block;width:100%;margin-bottom:6px" data-action="omni-link" data-id="' +
          SC.esc(m.entity_type + ":" + m.entity_id) + '">' + SC.esc(m.label) + " (" + SC.esc(m.entity_type) + ")</button>";
      }).join("");
  } else {
    right = "<h4 style=\"margin:0 0 8px\">Unknown participant</h4><p class=\"page-sub\">No CRM record linked.</p>";
  }
  if (ctx.account) {
    right += '<p class="page-sub" style="margin-top:10px">Account: <a href="#crm/accounts/' + ctx.account.id + '">' + SC.esc(ctx.account.name) + "</a> · " + SC.esc(ctx.account.account_type || "") + "</p>";
  }
  right += '<div class="omni-quick">' +
    '<button class="btn btn-sm" data-action="omni-create-lead">Create Lead</button>' +
    '<button class="btn btn-sm" data-action="omni-link-prompt">Link Record</button>' +
    '<button class="btn btn-sm" data-action="omni-activity">Create Follow-up</button>' +
    '<button class="btn btn-sm" data-action="omni-new">New Manual Conversation</button>' +
    '<button class="btn btn-sm" data-action="omni-mark-spam">Mark Spam</button>' +
  "</div>";

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/communications", label: "Communications" }]) +
    SC.pageHead(
      "Communications",
      "Live unified inbox · Manual/CRM Log always available" + (manualOk ? "" : ""),
      '<a class="btn btn-sm" href="#crm/integrations">Integrations</a>'
    ) +
    '<div class="omni-layout">' +
      '<aside class="omni-left">' +
        '<div class="omni-channels">' + channels.map(function (c) {
          return '<button type="button" class="chip' + (channel === c.id ? " chip-ok" : "") + '" data-action="omni-channel" data-id="' + c.id + '">' + c.label + "</button>";
        }).join("") + "</div>" +
        '<div class="omni-channels" style="margin-top:6px">' + filters.map(function (c) {
          return '<button type="button" class="chip' + (scope === c.id ? " chip-ok" : "") + '" data-action="omni-scope" data-id="' + c.id + '">' + c.label + "</button>";
        }).join("") + "</div>" +
        '<div class="omni-threads">' + listHtml + "</div>" +
      "</aside>" +
      '<section class="omni-center">' + center + "</section>" +
      '<aside class="omni-right">' + right + "</aside>" +
    "</div>";
};

SC.pages.crmCommunicationsMock = function () {
  SC.state.crmInbox = SC.state.crmInbox || { channel: "whatsapp", thread: "t1" };
  var channels = [
    { id: "whatsapp", label: "WhatsApp" }, { id: "facebook", label: "Facebook" },
    { id: "instagram", label: "Instagram" }, { id: "email", label: "Email" }, { id: "chat", label: "Website Chat" }
  ];
  var threads = [
    { id: "t1", name: "Rahul Sharma", preview: "Can we schedule the demo?", time: "11:20", channel: "whatsapp", lead: "L-2026-0542" },
    { id: "t2", name: "Sneha Kapoor", preview: "Sharing plant layout…", time: "10:05", channel: "whatsapp", lead: "L-2026-0601" },
    { id: "t3", name: "Website visitor", preview: "Price for sensor nodes?", time: "Yesterday", channel: "chat", lead: null },
    { id: "t4", name: "Kabir Singh", preview: "Re: starter kit", time: "Yesterday", channel: "email", lead: "L-2026-0603" }
  ];
  var ch = SC.state.crmInbox.channel;
  var tid = SC.state.crmInbox.thread;
  var list = threads.filter(function (t) { return t.channel === ch || ch === "all"; });
  if (!list.length) list = threads;
  var active = list.find(function (t) { return t.id === tid; }) || list[0];
  var lead = active && active.lead ? SC.crmLeadById(active.lead) : null;

  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/communications", label: "Communications" }]) +
    SC.pageHead("Communications", "Unified omnichannel inbox — demo mode.") +
    '<div class="omni-layout">' +
      '<aside class="omni-left">' +
        '<div class="omni-channels">' + channels.map(function (c) {
          return '<button type="button" class="chip' + (ch === c.id ? " chip-ok" : "") + '" data-action="omni-channel" data-id="' + c.id + '">' + c.label + "</button>";
        }).join("") + "</div>" +
        '<div class="omni-threads">' + list.map(function (t) {
          return '<button type="button" class="omni-thread' + (active && t.id === active.id ? " active" : "") + '" data-action="omni-thread" data-id="' + t.id + '">' +
            "<strong>" + SC.esc(t.name) + "</strong><span>" + SC.esc(t.preview) + "</span><small>" + SC.esc(t.time) + "</small></button>";
        }).join("") + "</div>" +
      "</aside>" +
      '<section class="omni-center">' +
        (active
          ? "<h3 style=\"margin:0 0 8px\">" + SC.esc(active.name) + "</h3>" +
            '<div class="omni-msgs">' +
              '<div class="omni-bubble in">Hi — interested in a product demo.</div>' +
              '<div class="omni-bubble out">Thanks! We can schedule tomorrow 11:00.</div>' +
              '<div class="omni-bubble in">' + SC.esc(active.preview) + "</div>" +
            "</div>" +
            '<div class="omni-compose"><input class="input" placeholder="Type a reply… (demo)"><button class="btn btn-primary btn-sm" data-action="toast-ok">Send</button></div>'
          : '<p class="page-sub">Select a conversation</p>') +
      "</section>" +
      '<aside class="omni-right">' +
        (lead
          ? "<h4 style=\"margin:0 0 8px\">Lead</h4><div class=\"kv\">" +
            "<dt>Name</dt><dd><a href=\"#crm/leads/" + lead.id + "\">" + SC.esc(lead.contact) + "</a></dd>" +
            "<dt>Company</dt><dd>" + SC.esc(lead.company) + "</dd>" +
            "<dt>Status</dt><dd>" + SC.statusChip(SC.leadStatusNorm(lead)) + "</dd>" +
            "<dt>Owner</dt><dd>" + SC.esc(lead.owner) + "</dd></div>"
          : "<h4 style=\"margin:0 0 8px\">Unknown visitor</h4><p class=\"page-sub\">Create or link a lead/contact.</p>") +
        '<div class="omni-quick">' +
          '<button class="btn btn-sm" data-action="omni-create-lead">Create Lead</button>' +
          '<button class="btn btn-sm" data-action="toast-ok">Link Contact</button>' +
          '<button class="btn btn-sm" data-action="follow-up">Create Follow-up</button>' +
          '<button class="btn btn-sm" data-action="add-note">Add Note</button>' +
        "</div>" +
      "</aside>" +
    "</div>";
};

SC.pages.crmCampaigns = function () {
  var list = SC_DATA.crmCampaigns || [];
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var rows = list.map(function (c) {
    var href = "#crm/campaigns/" + encodeURIComponent(c.id || c.campaign_no || c.name);
    return { cells: [
      SC.esc(c.campaign_no || c.id || "—"),
      '<a href="' + href + '">' + SC.esc(c.name) + "</a>",
      SC.esc(c.campaign_type || "—"),
      SC.esc(c.channel || "—"),
      SC.esc(c.owner || "—"),
      SC.statusChip(c.status || "Draft"),
      SC.esc(c.start_date || c.start || "—"),
      SC.esc(c.end_date || c.end || "—"),
      SC.inr(c.budget || 0),
      SC.inr(c.actual_spend || 0),
      String(c.leads != null ? c.leads : (c.leads_count || 0)),
      String(c.qualified_leads != null ? c.qualified_leads : (c.qualified || 0)),
      String(c.crm_opportunities != null ? c.crm_opportunities : (c.opportunities || 0)),
      String(c.won_opportunities != null ? c.won_opportunities : (c.won || 0)),
      SC.inr(c.pipeline_value || 0),
      SC.inr(c.won_crm_value || c.revenue || 0),
      SC.inr(c.sales_deal_value || 0),
      (c.cpl != null ? SC.inr(c.cpl) : "—"),
      (c.conversion_pct != null ? c.conversion_pct + "%" : "—"),
      (c.roi_pct != null ? c.roi_pct + "%" : (c.crm_won_return_ratio != null ? c.crm_won_return_ratio + "%*" : "—")),
      SC.statusChip(c.status || "Draft")
    ]};
  });
  var head = SC.pageHead("Campaigns", live
    ? "Live campaign performance — pipeline vs CRM Won vs Sales Deal values are labeled separately."
    : "Demo campaign catalog.") +
    '<div style="margin-bottom:10px"><button class="btn btn-primary btn-sm" data-action="crm-campaign-new">New Campaign</button></div>';
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/campaigns", label: "Campaigns" }]) +
    head +
    (rows.length
      ? SC.table(["ID", "Name", "Type", "Channel", "Owner", "Status", "Start", "End", "Budget", "Spend", "Leads", "Qualified", "Opps", "Won", "Pipeline", "CRM Won", "Sales Deal", "CPL", "Lead→Won %", "ROI / Return*", "Status"], rows) +
        '<p class="page-sub" style="margin-top:8px">* ROI uses confirmed Sales revenue when available; otherwise CRM Won return ratio is shown and labeled.</p>'
      : '<div class="card"><div class="card-b page-sub">' + (live ? "No campaigns yet. Create a campaign to start attribution." : "No campaigns.") + "</div></div>");
};

SC.pages.crmCampaignDetail = function (id) {
  var live = !(SC.useMockJourney && SC.useMockJourney());
  var c = (SC.state && SC.state.campaignDetail && (String(SC.state.campaignDetail.id) === String(id) || SC.state.campaignDetail.campaign_no === id))
    ? SC.state.campaignDetail
    : (SC_DATA.crmCampaigns || []).find(function (x) { return String(x.id) === String(id) || x.campaign_no === id || x.name === id; });
  if (!c) {
    return SC.empty(live ? "Loading campaign…" : "Campaign not found");
  }
  var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "overview";
  var tabs = { overview: "Overview", leads: "Leads", funnel: "Conversion Funnel", revenue: "Revenue", attribution: "Attribution", performance: "Performance" };
  var k = (c.kpis || c.metrics || {});
  var tabData = (SC.state && SC.state.campaignTab) || {};
  var body = "";
  if (tab === "overview") {
    body = '<div class="grid g-4" style="margin-bottom:12px">' +
      [["Leads", k.leads], ["Qualified", k.qualified], ["Opportunities", k.crm_opportunities], ["Won", k.won],
       ["Open Pipeline", SC.inr(k.pipeline_value || 0)], ["CRM Won Value", SC.inr(k.won_crm_value || 0)],
       ["Sales Deal Value", SC.inr(k.sales_deal_value || 0)], ["CPL", k.cpl != null ? SC.inr(k.cpl) : "—"]].map(function (x) {
        return '<div class="card"><div class="card-b"><div class="page-sub">' + x[0] + '</div><strong>' + x[1] + "</strong></div></div>";
      }).join("") + "</div>" +
      '<div class="kv"><dt>Status</dt><dd>' + SC.statusChip(c.status) + "</dd>" +
      "<dt>Owner</dt><dd>" + SC.esc(c.owner || "—") + "</dd>" +
      "<dt>Type</dt><dd>" + SC.esc(c.campaign_type || "—") + "</dd>" +
      "<dt>Channel</dt><dd>" + SC.esc(c.channel || "—") + "</dd>" +
      "<dt>Start</dt><dd>" + SC.esc(c.start_date || "—") + "</dd>" +
      "<dt>End</dt><dd>" + SC.esc(c.end_date || "—") + "</dd>" +
      "<dt>Budget</dt><dd>" + SC.inr(c.budget || 0) + "</dd>" +
      "<dt>Actual Spend</dt><dd>" + SC.inr(c.actual_spend || 0) + "</dd>" +
      "<dt>Territory</dt><dd>" + SC.esc(c.territory || "—") + "</dd>" +
      "<dt>Product</dt><dd>" + SC.esc(c.product_group || "—") + "</dd>" +
      "<dt>Audience</dt><dd>" + SC.esc(c.target_audience || "—") + "</dd>" +
      "<dt>Description</dt><dd>" + SC.esc(c.description || "—") + "</dd></div>" +
      '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' +
      '<button class="btn btn-sm" data-action="crm-campaign-status" data-id="' + SC.esc(c.id) + '" data-status="Active">Activate</button>' +
      '<button class="btn btn-sm" data-action="crm-campaign-status" data-id="' + SC.esc(c.id) + '" data-status="Paused">Pause</button>' +
      '<button class="btn btn-sm" data-action="crm-campaign-status" data-id="' + SC.esc(c.id) + '" data-status="Completed">Complete</button>' +
      '<button class="btn btn-sm" data-action="crm-campaign-status" data-id="' + SC.esc(c.id) + '" data-status="Cancelled">Cancel</button>' +
      '<button class="btn btn-sm" data-action="crm-campaign-clone" data-id="' + SC.esc(c.id) + '">Clone</button></div>';
  } else if (tab === "leads") {
    var leads = (tabData.leads && tabData.leads.items) ? tabData.leads.items : [];
    body = leads.length
      ? SC.table(["Lead", "Company", "Source", "Stage", "Score", "Qualified", "Opportunity", "Won", "Handoff", "Sales"], leads.map(function (l) {
          return { cells: [
            '<a href="#crm/leads/' + encodeURIComponent(l.id) + '">' + SC.esc(l.id) + "</a>",
            SC.esc(l.company || "—"), SC.esc(l.source || "—"), SC.statusChip(l.status || "—"),
            String(l.lead_score != null ? l.lead_score : (l.score || 0)),
            l.qualified ? "Yes" : "No",
            l.crm_opportunity ? '<a href="#crm/opportunities/' + encodeURIComponent(l.crm_opportunity.id) + '">' + SC.esc(l.crm_opportunity.id) + "</a>" : "—",
            l.won ? "Yes" : "No",
            SC.esc(l.handoff_status || "—"),
            l.open_in_sales ? '<a href="' + SC.esc(l.open_in_sales) + '">' + SC.esc(l.sales_record_ref) + "</a>" : "—"
          ]};
        }))
      : '<p class="page-sub">No leads attributed to this campaign yet.</p>';
  } else if (tab === "funnel") {
    var f = tabData.funnel || {};
    var stages = f.stages || [
      { stage: "Leads", value: k.leads || 0 },
      { stage: "Qualified", value: k.qualified || 0 },
      { stage: "Opportunities", value: k.crm_opportunities || 0 },
      { stage: "Won", value: k.won || 0 }
    ];
    var chartStages = stages.map(function (s) { return { stage: s.label || s.stage || s.key, value: s.count != null ? s.count : s.value }; });
    body = SC.funnelChart(chartStages) +
      '<div class="kv" style="margin-top:12px">' +
      "<dt>Lead → Qualified</dt><dd>" + ((f.rates && f.rates.lead_to_qualified_rate) || k.lead_to_qualified_rate || 0) + "%</dd>" +
      "<dt>Qualified → Opportunity</dt><dd>" + ((f.rates && f.rates.qualified_to_opportunity_rate) || k.qualified_to_opportunity_rate || 0) + "%</dd>" +
      "<dt>Opportunity → Won</dt><dd>" + ((f.rates && f.rates.opportunity_to_won_rate) || k.opportunity_to_won_rate || 0) + "%</dd>" +
      "<dt>Lead → Won</dt><dd>" + ((f.rates && f.rates.lead_to_won_rate) || k.lead_to_won_rate || 0) + "%</dd></div>";
  } else if (tab === "revenue") {
    var r = tabData.revenue || {};
    var t = r.totals || {};
    body = '<div class="grid g-3" style="margin-bottom:12px">' +
      [["Open Pipeline", SC.inr(t.pipeline_value || k.pipeline_value || 0)],
       ["Expected Pipeline", SC.inr(t.expected_pipeline_value || 0)],
       ["CRM Won Value", SC.inr(t.won_crm_value || k.won_crm_value || 0)],
       ["Sales Deal Value", SC.inr(t.sales_deal_value || k.sales_deal_value || 0)],
       ["Confirmed Revenue", t.confirmed_sales_available ? SC.inr(t.confirmed_sales_value || 0) : "Not available"]].map(function (x) {
        return '<div class="card"><div class="card-b"><div class="page-sub">' + x[0] + '</div><strong>' + x[1] + "</strong></div></div>";
      }).join("") + "</div>" +
      (t.confirmed_sales_note ? '<p class="page-sub">' + SC.esc(t.confirmed_sales_note) + "</p>" : "") +
      (r.pipeline_by_opportunity && r.pipeline_by_opportunity.length
        ? "<h3>Open Pipeline</h3>" + SC.table(["Opportunity", "Stage", "Value"], r.pipeline_by_opportunity.map(function (o) {
            return { cells: ['<a href="#crm/opportunities/' + encodeURIComponent(o.id) + '">' + SC.esc(o.name || o.id) + "</a>", SC.esc(o.stage), SC.inr(o.value)] };
          }))
        : '<p class="page-sub">No open pipeline opportunities.</p>');
  } else if (tab === "attribution") {
    var a = tabData.attribution || {};
    var items = a.items || [];
    body = items.length
      ? SC.table(["Lead", "First Source", "First Campaign", "Last Source", "Last Campaign", "Opportunity", "Won", "Handoff", "Sales"], items.map(function (x) {
          return { cells: [
            x.lead_id ? '<a href="#crm/leads/' + encodeURIComponent(x.lead_id) + '">' + SC.esc(x.lead_id) + "</a>" : "—",
            SC.esc(x.first_source || "—"), SC.esc(x.first_campaign || "—"),
            SC.esc(x.last_source || "—"), SC.esc(x.last_campaign || "—"),
            SC.esc(x.crm_opportunity || "—"), x.won ? "Yes" : "No",
            SC.esc(x.handoff_status || "—"), SC.esc(x.sales_record_ref || "—")
          ]};
        }))
      : '<p class="page-sub">No attribution rows yet. Attribute leads to this campaign to populate first/last touch.</p>';
  } else if (tab === "performance") {
    var m = (tabData.performance && tabData.performance.metrics) || k;
    body = '<div class="kv">' +
      "<dt>CPL</dt><dd>" + (m.cpl != null ? SC.inr(m.cpl) : "—") + "</dd>" +
      "<dt>Cost / Qualified</dt><dd>" + (m.cost_per_qualified != null ? SC.inr(m.cost_per_qualified) : "—") + "</dd>" +
      "<dt>Cost / Opportunity</dt><dd>" + (m.cost_per_opportunity != null ? SC.inr(m.cost_per_opportunity) : "—") + "</dd>" +
      "<dt>Cost / Won</dt><dd>" + (m.cost_per_won != null ? SC.inr(m.cost_per_won) : "—") + "</dd>" +
      "<dt>Avg Lead Score</dt><dd>" + (m.average_lead_score != null ? m.average_lead_score : "—") + "</dd>" +
      "<dt>Avg Opportunity Value</dt><dd>" + SC.inr(m.average_opportunity_value || 0) + "</dd>" +
      "<dt>Avg CRM Cycle (days)</dt><dd>" + (m.average_crm_cycle_days != null ? m.average_crm_cycle_days : "—") + "</dd>" +
      "<dt>ROI % (confirmed)</dt><dd>" + (m.roi_pct != null ? m.roi_pct + "%" : "Not available") + "</dd>" +
      "<dt>CRM Won Return %</dt><dd>" + (m.crm_won_return_ratio != null ? m.crm_won_return_ratio + "%" : "—") + "</dd></div>";
  } else {
    body = '<p class="page-sub">' + SC.esc(tabs[tab] || tab) + "</p>";
  }
  var cid = c.id || c.campaign_no || id;
  return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }, { href: "#crm/campaigns/" + encodeURIComponent(cid), label: c.name }]) +
    SC.pageHead(c.name, (c.channel || "Campaign") + " · " + (c.campaign_no || "")) +
    '<div class="tabs">' + Object.keys(tabs).map(function (t) {
      return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/campaigns/' + encodeURIComponent(cid) + "?tab=" + t + '">' + tabs[t] + "</a>";
    }).join("") + '</div><div class="card"><div class="card-b">' + body + "</div></div>";
};

/* Integrations + Reports: keep pre-workspace marketplace / placeholder pages from crm.js */

SC.crmOppStages = [
  "Qualification", "Discovery", "Demo", "Evaluation", "Proposal Requested",
  "Negotiation", "Decision", "Sales Ready", "Handed to Sales", "Won", "Lost"
];

SC.crmOppById = function (id) {
  return (SC_DATA.crmOpportunities || []).find(function (o) {
    return String(o.id) === String(id) || String(o.numeric_id) === String(id);
  });
};

SC.oppOutcome = function (o) {
  if (!o) return "Pending";
  if (o.final_outcome) return String(o.final_outcome);
  if (o.commercial_status) return String(o.commercial_status);
  var st = String(o.status || "");
  if (/^(won|lost)$/i.test(st)) return st;
  var stage = String(o.stage || "");
  if (/^(won|lost)$/i.test(stage)) return stage;
  return "Pending";
};

SC.oppContactLabel = function (o) {
  return (o && (o.contact_status_label || o.contact_status)) || "—";
};

SC.oppReadinessLabel = function (o) {
  if (!o) return "—";
  if (o.sales_readiness_label) return o.sales_readiness_label;
  var k = String(o.sales_readiness || "");
  if (k === "sales_ready") return "Sales Ready";
  if (k === "evaluating") return "Evaluating";
  if (k === "in_progress") return "In Progress";
  return "—";
};

SC.oppSalesLabel = function (o) {
  return (o && o.sales_status_label) || "—";
};

SC.pages.crmOpportunities = function (params) {
  var view = (params && params.view) || "list";
  var opps = typeof SC.applyScope === "function" ? SC.applyScope(SC_DATA.crmOpportunities || []) : (SC_DATA.crmOpportunities || []).slice();
  if (view === "won") opps = opps.filter(function (o) { return /^won$/i.test(SC.oppOutcome(o)); });
  if (view === "lost") opps = opps.filter(function (o) { return /^lost$/i.test(SC.oppOutcome(o)); });
  if (view === "open") opps = opps.filter(function (o) { return !/^(won|lost)$/i.test(SC.oppOutcome(o)); });

  var pipelineStages = SC.crmOppStages.slice();
  opps.forEach(function (o) {
    var st = o.stage || o.crm_stage;
    if (st && pipelineStages.indexOf(st) < 0) pipelineStages.push(st);
  });

  if (view === "kanban") {
    var stages = pipelineStages.slice();
    if (stages.indexOf("Won") < 0) stages.push("Won");
    if (stages.indexOf("Lost") < 0) stages.push("Lost");
    var cols = stages.map(function (st) {
      var cards = opps.filter(function (o) { return (o.stage || o.crm_stage || "Qualification") === st; }).map(function (o) {
        var ready = SC.oppReadinessLabel(o);
        var sales = SC.oppSalesLabel(o);
        return '<div class="kanban-card k-card" draggable="true" data-kanban-id="' + SC.esc(String(o.id)) + '" data-kanban-kind="crm-opps">' +
          '<a href="#crm/opportunities/' + encodeURIComponent(o.id) + '"><strong>' + SC.esc(o.name) + "</strong></a>" +
          '<div class="page-sub">' + SC.esc(o.company || "") + " · " + SC.inr(o.amount || o.expected_revenue || 0) + "</div>" +
          '<div class="page-sub">' + SC.esc(o.owner || "") + " · " + (o.prob || o.probability || 0) + "%</div>" +
          '<div class="meta-row" style="margin-top:6px">' +
            (ready && ready !== "—" ? SC.statusChip(ready) : "") +
            (sales && sales !== "—" ? SC.statusChip(sales) : "") +
          "</div></div>";
      }).join("");
      var stageSum = opps.filter(function (o) { return (o.stage || o.crm_stage || "Qualification") === st; })
        .reduce(function (s, o) { return s + Number(o.amount || o.expected_revenue || 0); }, 0);
      return '<div class="kanban-col" data-stage="' + SC.esc(st) + '"><div class="kanban-h">' + SC.esc(st) +
        ' <span class="chip">' + opps.filter(function (o) { return (o.stage || o.crm_stage || "Qualification") === st; }).length +
        "</span></div><div class=\"page-sub\">" + SC.inr(stageSum) + "</div><div class=\"kanban-b\">" + (cards || '<p class="page-sub">Empty</p>') + "</div></div>";
    }).join("");
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/opportunities", label: "Opportunities" }]) +
      SC.pageHead("Opportunities", "Kanban is the CRM pipeline. Sales badges are commercial progress after handoff.") +
      (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
      '<div class="tabs">' +
        [["list", "List"], ["kanban", "Kanban"], ["open", "Open"], ["won", "Won"], ["lost", "Lost"]].map(function (v) {
          return '<a class="tab' + (view === v[0] ? " active" : "") + '" href="#crm/opportunities?view=' + v[0] + '">' + v[1] + "</a>";
        }).join("") + "</div>" +
      '<div class="kanban" data-kanban="crm-opps">' + cols + "</div>";
  }

  var rows = opps.map(function (o) {
    return { id: o.id, cells: [
      '<a href="#crm/opportunities/' + encodeURIComponent(o.id) + '">' + SC.esc(o.name || o.id) + "</a>" +
        '<div class="page-sub">' + SC.esc(o.company || o.contact || o.id) + "</div>",
      SC.statusChip(SC.oppContactLabel(o)),
      SC.statusChip(o.crm_stage || o.stage || "Qualification"),
      SC.statusChip(SC.oppReadinessLabel(o)),
      SC.statusChip(SC.oppSalesLabel(o)),
      SC.inr(o.amount || 0),
      SC.esc(o.owner || ""),
      (SC.canAssignWork && SC.canAssignWork())
        ? '<button class="btn btn-sm" data-action="ops-assign" data-entity="opportunity" data-id="' + SC.esc(String(o.id)) + '">Assign</button> <button class="btn btn-sm" data-action="ops-task-new" data-entity="opportunity" data-id="' + SC.esc(String(o.numeric_id || o.id)) + '" data-label="' + SC.esc(o.id) + '">Task</button>'
        : "—"
    ]};
  });
  var listCols = ["Opportunity", "Contact Status", "CRM Stage", "Readiness", "Sales Status", "Value", "Owner", ""];
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/opportunities", label: "Opportunities" }]) +
    SC.pageHead("Opportunities", (SC.canAssignWork && SC.canAssignWork() ? "Team opportunities. " : "Your opportunities. ") + opps.length + " records.",
      '<a class="btn btn-sm" href="#crm/leads">From Qualified Leads</a>') +
    (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
    '<div class="tabs">' +
      [["list", "List"], ["kanban", "Kanban"], ["open", "Open"], ["won", "Won"], ["lost", "Lost"]].map(function (v) {
        return '<a class="tab' + (view === v[0] ? " active" : "") + '" href="#crm/opportunities?view=' + v[0] + '">' + v[1] + "</a>";
      }).join("") + "</div>" +
    (rows.length
      ? SC.table(listCols, rows, { check: !!(SC.canAssignWork && SC.canAssignWork()), table: "crm.opportunities", keys: ["opportunity", "contact_status", "stage", "readiness", "sales_status", "value", "owner", "actions"] }) +
        ((SC.canAssignWork && SC.canAssignWork()) ? '<button class="btn btn-sm" data-action="ops-bulk" data-entity="opportunity">Bulk assign</button>' : "")
      : '<div class="card"><div class="card-b page-sub">No CRM opportunities yet. Qualify a lead, then Create Opportunity.</div></div>');
};

SC.pages.crmOpportunityDetail = function (id) {
  var o = SC.crmOppById(id);
  if (!o) return SC.empty("Opportunity not found", "Load from CRM Opportunities list or create from a qualified lead.");
  var stagesOpen = SC.crmOppStages.filter(function (s) { return s !== "Won" && s !== "Lost"; });
  if (o.stage && stagesOpen.indexOf(o.stage) < 0 && o.stage !== "Won" && o.stage !== "Lost") {
    stagesOpen.push(o.stage);
  }
  var salesOn = o.sales_enabled != null ? !!o.sales_enabled : (typeof SC.moduleEnabled === "function" && SC.moduleEnabled("sales"));
  var closed = /^(won|lost)$/i.test(SC.oppOutcome(o));
  var handoff = o.handoff || null;
  var canWin = o.can_mark_won === true || o.can_mark_won === 1;
  var canLost = o.can_mark_lost === true || o.can_mark_lost === 1;
  var canSend = o.can_send_to_sales === true || o.can_send_to_sales === 1;
  var canStage = o.can_update_stage != null ? !!o.can_update_stage : !closed;
  var deal = o.sales_deal || null;
  var quote = o.quotation || null;
  var salesLabel = SC.oppSalesLabel(o);
  var finalOut = SC.oppOutcome(o);
  var dealRef = (deal && (deal.ref || deal.id)) || (handoff && handoff.sales_record_ref) || "—";
  var quoteLabel = (quote && (quote.status || quote.ref || quote.id)) || "—";

  var nextHtml = typeof SC.workflowNextCard === "function" ? SC.workflowNextCard(SC.crmOppNextStep(o)) : "";
  var progressHtml = '<div class="card" style="margin-bottom:12px"><div class="card-h">Sales Progress</div><div class="card-b">' +
      '<div class="kv">' +
      "<dt>Contact Status</dt><dd>" + SC.statusChip(SC.oppContactLabel(o)) + "</dd>" +
      "<dt>CRM Stage</dt><dd>" + SC.statusChip(o.crm_stage || o.stage || "Open") + "</dd>" +
      "<dt>Sales Readiness</dt><dd>" + SC.statusChip(SC.oppReadinessLabel(o)) + "</dd>" +
      "<dt>Handoff</dt><dd>" + (handoff ? (SC.esc(handoff.handoff_no || ("#" + handoff.id)) + " · " + SC.statusChip(handoff.status || "Pending")) : "—") + "</dd>" +
      "<dt>Sales Deal</dt><dd>" + SC.esc(dealRef) + "</dd>" +
      "<dt>Sales Status</dt><dd>" + SC.statusChip(salesLabel) + "</dd>" +
      "<dt>Quotation</dt><dd>" + SC.esc(String(quoteLabel)) + "</dd>" +
      "<dt>Final Outcome</dt><dd>" + SC.statusChip(finalOut) + "</dd>" +
      "</div>" +
      '<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">' +
      (handoff && handoff.status === "Pending" && salesOn
        ? '<button class="btn btn-primary btn-sm" data-action="crm-handoff-accept" data-id="' + SC.esc(String(handoff.id)) + '">Accept in Sales</button>'
        : "") +
      ((handoff && (handoff.open_in_sales || handoff.sales_record_ref))
        ? '<a class="btn btn-sm" href="' + SC.esc(handoff.open_in_sales || ("#sales/opportunities/" + handoff.sales_record_ref)) + '">Open in Sales</a>'
        : "") +
      "</div><p class=\"page-sub\" style=\"margin-top:8px\">Send to Sales appears only when Sales Readiness is Sales Ready. Handoff Accepted is not a win.</p></div></div>";

  var actions = "";
  if (canStage || canWin || canLost || canSend) {
    var fields = "";
    if (canStage) {
      fields += '<div class="field"><label>Stage</label><select class="select" id="crmOppStage" style="width:100%">' +
        stagesOpen.map(function (s) {
          return "<option" + (s === o.stage ? " selected" : "") + ">" + s + "</option>";
        }).join("") + "</select></div>";
    }
    if (canWin) {
      fields += SC.field("Won value", "crmWonValue", String(o.offer || o.amount || ""));
    }
    if (canLost) {
      fields += SC.field("Lost reason", "crmLostReason", o.lost_reason || "");
    }
    actions = '<div class="form-grid" style="margin-top:12px">' + fields + "</div>" +
      '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' +
      (canStage ? '<button class="btn" data-action="crm-opp-stage" data-id="' + SC.esc(String(o.id)) + '">Update Stage</button>' : "") +
      (canSend ? '<button class="btn btn-primary" data-action="crm-opp-send-to-sales" data-id="' + SC.esc(String(o.id)) + '">Send to Sales</button>' : "") +
      (canWin ? '<button class="btn btn-primary" data-action="crm-opp-win" data-id="' + SC.esc(String(o.id)) + '">Mark Won</button>' : "") +
      (canLost ? '<button class="btn btn-danger" data-action="crm-opp-lose" data-id="' + SC.esc(String(o.id)) + '">Mark Lost</button>' : "") +
      "</div>";
  }

  var tl = (o.timeline || []).map(function (t) {
    return { when: t.when || "", event: t.event || "", detail: t.detail || "" };
  });

  return SC.crumbs([
      { href: "#crm/opportunities", label: "Opportunities" },
      { href: "#crm/opportunities/" + encodeURIComponent(o.id), label: o.name || o.id }
    ]) +
    SC.pageHead(o.name || o.id, SC.esc(o.company || "") + " · " + SC.statusChip(o.stage || o.status || "Open")) +
    nextHtml +
    progressHtml +
    '<div class="grid g-2"><div class="card"><div class="card-h">Overview</div><div class="card-b"><div class="kv">' +
      "<dt>Opportunity</dt><dd>" + SC.esc(o.id) + "</dd>" +
      (o.crmLeadId ? "<dt>CRM Lead</dt><dd><a href=\"#crm/leads/" + SC.esc(String(o.crmLeadId)) + "\">" + SC.esc(String(o.crmLeadId)) + "</a></dd>" : "") +
      "<dt>Account</dt><dd>" + SC.esc(o.company || "—") + "</dd>" +
      "<dt>Contact</dt><dd>" + SC.esc(o.contact || "—") + "</dd>" +
      "<dt>Product</dt><dd>" + SC.esc(o.product || "—") + "</dd>" +
      "<dt>Value</dt><dd>" + SC.inr(o.amount || 0) + "</dd>" +
      "<dt>Probability</dt><dd>" + (o.prob != null ? o.prob + "%" : "—") + "</dd>" +
      "<dt>Expected close</dt><dd>" + SC.esc(o.close || "—") + "</dd>" +
      "<dt>Owner</dt><dd>" + SC.esc(o.owner || "—") + "</dd>" +
      "<dt>Next step</dt><dd>" + SC.esc(o.next || "—") + "</dd>" +
      "</div>" + actions + "</div></div>" +
      '<div class="card"><div class="card-h">Timeline</div><div class="card-b">' +
      (tl.length ? SC.renderJourneyTimeline(tl) : '<p class="page-sub">No timeline events yet.</p>') +
      "</div></div></div>";
};

SC.pages.crmHandoffs = function () {
  var rows = (SC_DATA.crmHandoffs || []).map(function (h) {
    return { cells: [
      SC.esc(h.handoff_no || String(h.id)),
      h.opportunity_id ? ('<a href="#crm/opportunities/' + h.opportunity_id + '">' + h.opportunity_id + "</a>") : "—",
      SC.inr(h.final_value || 0),
      SC.statusChip(h.status || "Pending"),
      SC.esc(h.sales_record_ref || "—"),
      h.status === "Pending" && typeof SC.moduleEnabled === "function" && SC.moduleEnabled("sales")
        ? '<button class="btn btn-sm btn-primary" data-action="crm-handoff-accept" data-id="' + SC.esc(String(h.id)) + '">Accept</button>'
        : (h.open_in_sales ? '<a class="btn btn-sm" href="' + SC.esc(h.open_in_sales) + '">Open in Sales</a>' : "—")
    ]};
  });
  return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/handoffs", label: "Sales Handoffs" }]) +
    SC.pageHead("Sales Handoffs", "CRM opportunities waiting for Sales to accept. Accepted creates an Open Sales deal — not a win.") +
    (rows.length ? SC.table(["Handoff", "Opportunity", "Value", "Status", "Sales record", "Action"], rows)
      : '<div class="card"><div class="card-b page-sub">No handoffs yet.</div></div>');
};
