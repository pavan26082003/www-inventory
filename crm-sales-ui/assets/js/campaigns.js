/* Sales + CRM campaign workspace. Channel send logic stays on the server. */
(function () {
  var TYPES = ["Promotional", "Follow-up", "Announcement", "Product Update", "Renewal", "Reminder", "Customer Engagement", "Other"];
  var SOURCES = [
    ["leads", "Leads"],
    ["customers", "Customers"],
    ["opportunities", "Opportunities"],
    ["contacts", "Contacts"],
    ["all_contacts", "All Contacts"],
    ["segment", "Saved Segment"],
    ["manual", "Manual Selection"]
  ];
  var OPS = [["equals", "equals"], ["not_equals", "not equals"], ["contains", "contains"], ["older_than", "older than (days)"]];
  var FALLBACK_SOURCES = [
    ["first_name", "First Name"], ["last_name", "Last Name"], ["full_name", "Full Name"],
    ["company", "Company"], ["phone", "Phone"], ["email", "Email"],
    ["lead_source", "Lead Source"], ["lead_owner", "Lead Owner"], ["product", "Product"],
    ["opportunity", "Opportunity"], ["assigned_employee", "Assigned Employee"],
    ["custom", "Custom CRM Field"], ["static", "Static Value"]
  ];

  function esc(v) { return SC.esc(String(v == null ? "" : v)); }
  function channelLabel(v) {
    var map = { email: "Email", whatsapp: "WhatsApp", sms: "SMS", instagram: "Instagram", manual: "Email" };
    var key = String(v || "").toLowerCase();
    return map[key] || v || "—";
  }
  function codeOf(c) {
    if (c.status_code) return c.status_code;
    return c.status === "Running" ? "Active" : (c.status || "Draft");
  }
  function statusOf(c) {
    var s = c.status || "Draft";
    return s === "Active" ? "Running" : s;
  }
  function findCampaign(id) {
    if (SC.state && SC.state.campaignDetail && (String(SC.state.campaignDetail.id) === String(id) || SC.state.campaignDetail.campaign_no === id)) {
      return SC.state.campaignDetail;
    }
    return (SC_DATA.crmCampaigns || []).find(function (c) {
      return String(c.id) === String(id) || c.campaign_no === id;
    }) || null;
  }
  function val(id) {
    var el = document.getElementById(id);
    return el ? String(el.value || "") : "";
  }
  function channels() {
    return (SC.state.campaignChannels && SC.state.campaignChannels.channels) || [];
  }
  function channelInfo(key) {
    var found = channels().find(function (c) { return c.key === key; });
    return found || { key: key, label: key || "Channel", state: "Not Connected", can_send: false, note: "" };
  }
  function templates() { return SC.state.campaignTemplates || []; }
  function segments() { return SC.state.campaignSegments || []; }
  function variableSources() {
    var rows = SC.state.campaignChannels && SC.state.campaignChannels.variable_sources;
    if (rows && rows.length) return rows.map(function (r) { return [r.key, r.label]; });
    return FALLBACK_SOURCES;
  }
  function fieldOptions(source) {
    var fields = (SC.state.campaignChannels && SC.state.campaignChannels.fields) || {};
    var key = source === "all_contacts" ? "all_contacts" : source;
    return fields[key] || fields.leads || [];
  }
  function tokens(text) {
    var found = [];
    var re = /\{\{\s*([^{}]+?)\s*\}\}/g;
    var m;
    while ((m = re.exec(text || ""))) {
      if (found.indexOf(m[1]) < 0) found.push(m[1]);
    }
    return found;
  }
  function fillText(text, variables, sample) {
    var out = text || "";
    (variables || []).forEach(function (v) {
      var value = v.source === "static" ? (v.static || "") : ((sample && sample[v.source]) || "");
      if (v.source === "custom") value = "";
      out = out.split("{{" + v.key + "}}").join(value || ("{{" + v.key + "}}"));
    });
    return out;
  }
  function stepNo() {
    var q = SC.parseHash().q || {};
    var n = parseInt(q.step || "1", 10);
    return n >= 1 && n <= 5 ? n : 1;
  }
  function wizardHash(id, step) {
    if (!id) return "#crm/campaigns/new?step=" + step;
    return "#crm/campaigns/" + encodeURIComponent(id) + "?wizard=1&step=" + step;
  }
  function draftKey(id) { return String(id || "new"); }
  function blankDraft() {
    return {
      id: "", name: "", description: "", type: "Promotional", tags: "",
      channel: "email", template_id: "", language: "en",
      subject: "", header: "", body: "", footer: "", media_url: "", buttons: [], variables: [],
      source: "leads", segment_id: "", conditions: [], manual_ids: [], limit_selected: false,
      product: "", schedule_mode: "now", scheduled_at: ""
    };
  }
  function seedDraft(id) {
    SC.state.campaignDrafts = SC.state.campaignDrafts || {};
    var key = draftKey(id);
    if (SC.state.campaignDrafts[key]) return SC.state.campaignDrafts[key];
    if (key !== "new") {
      var row = findCampaign(id);
      if (!row) return null;
      var wf = row.workflow || {};
      var msg = wf.message || {};
      var aud = wf.audience || {};
      SC.state.campaignDrafts[key] = {
        id: row.id, name: row.name || "", description: row.description || "",
        type: row.campaign_type || "Promotional", tags: row.tags || wf.tags || "",
        channel: String(row.channel || "email").toLowerCase(),
        template_id: wf.template_id || "", language: wf.language || "en",
        subject: msg.subject || "", header: msg.header || "", body: msg.body || "",
        media_url: msg.media_url || "",
        footer: msg.footer || "", buttons: msg.buttons || [], variables: msg.variables || [],
        source: aud.source || "leads", segment_id: aud.segment_id || "",
        conditions: aud.conditions || [], manual_ids: aud.manual_ids || [], limit_selected: false,
        product: row.product_group || "",
        schedule_mode: row.scheduled_at ? "later" : "now",
        scheduled_at: row.scheduled_at ? String(row.scheduled_at).replace(" ", "T").slice(0, 16) : ""
      };
      return SC.state.campaignDrafts[key];
    }
    var d = blankDraft();
    var q = SC.parseHash().q || {};
    if (q.segment) {
      d.source = "segment";
      d.segment_id = q.segment;
    }
    SC.state.campaignDrafts[key] = d;
    return d;
  }
  function readDraft(d) {
    if (!d || !document.getElementById("cmpWizard")) return d;
    if (document.getElementById("cmpName")) {
      d.name = val("cmpName").trim();
      d.description = val("cmpDescription").trim();
      d.type = val("cmpType") || d.type;
      d.tags = val("cmpTags").trim();
    }
    if (document.getElementById("cmpChannel")) d.channel = val("cmpChannel") || d.channel;
    if (document.getElementById("cmpLanguage")) d.language = val("cmpLanguage") || "en";
    if (document.getElementById("cmpSubject")) d.subject = val("cmpSubject").trim();
    if (document.getElementById("cmpBody")) d.body = val("cmpBody");
    if (document.getElementById("cmpMediaUrl")) d.media_url = val("cmpMediaUrl").trim();
    if (document.getElementById("cmpHeader")) d.header = val("cmpHeader").trim();
    if (document.getElementById("cmpFooter")) d.footer = val("cmpFooter").trim();
    if (document.getElementById("cmpSource")) d.source = val("cmpSource") || d.source;
    if (document.getElementById("cmpSegment")) d.segment_id = val("cmpSegment");
    if (document.getElementById("cmpProduct")) d.product = val("cmpProduct").trim();
    if (document.getElementById("cmpWhen")) d.schedule_mode = val("cmpWhen") || "now";
    if (document.getElementById("cmpAt")) d.scheduled_at = val("cmpAt");
    if (document.getElementById("cmpLimit")) d.limit_selected = document.getElementById("cmpLimit").checked;
    if (document.querySelector("[data-cmp-condition]")) {
      d.conditions = [];
      document.querySelectorAll("[data-cmp-condition]").forEach(function (row) {
        d.conditions.push({
          field: (row.querySelector(".cmp-field") || {}).value || "",
          op: (row.querySelector(".cmp-op") || {}).value || "equals",
          value: (row.querySelector(".cmp-value") || {}).value || ""
        });
      });
    }
    if (document.querySelector("[data-cmp-var]")) {
      d.variables = [];
      document.querySelectorAll("[data-cmp-var]").forEach(function (row) {
        d.variables.push({
          key: row.getAttribute("data-key") || "",
          source: (row.querySelector(".cmp-var-source") || {}).value || "static",
          static: (row.querySelector(".cmp-var-static") || {}).value || "",
          custom_field: (row.querySelector(".cmp-var-custom") || {}).value || ""
        });
      });
    }
    if (document.querySelector("[data-cmp-person]")) {
      d.manual_ids = [];
      document.querySelectorAll("[data-cmp-person]:checked").forEach(function (box) {
        d.manual_ids.push(box.getAttribute("data-cmp-person"));
      });
    }
    return d;
  }
  function payloadOf(d) {
    var audience = {
      source: d.limit_selected ? "manual" : d.source,
      segment_id: d.segment_id ? Number(d.segment_id) : 0,
      conditions: d.conditions || [],
      manual_ids: d.manual_ids || []
    };
    return {
      name: d.name,
      description: d.description,
      campaign_type: d.type,
      channel: d.channel,
      product_group: d.product,
      workflow: {
        tags: d.tags,
        template_id: d.template_id ? Number(d.template_id) : 0,
        language: d.language || "en",
        message: {
          subject: d.subject, header: d.header, body: d.body, footer: d.footer,
          media_url: d.media_url || "",
          buttons: d.buttons || [], variables: d.variables || []
        },
        audience: audience
      }
    };
  }
  function forget(id) {
    SC.invalidateList && SC.invalidateList("crmCampaigns");
    SC.state.loadedLists = SC.state.loadedLists || {};
    SC.state.loadedLists.campaignSummary = false;
    SC.state.hydratedRecords = SC.state.hydratedRecords || {};
    if (id) {
      delete SC.state.hydratedRecords["crmCamp:" + id];
      delete SC.state.hydratedRecords["crmCamp:" + id + ":recipients"];
      if (SC.state.campaignRecipientMap) delete SC.state.campaignRecipientMap[String(id)];
    }
  }
  function saveDraft(d) {
    var body = payloadOf(d);
    if (!d.name) return Promise.reject(new Error("Campaign name is required."));
    if (d.id) {
      return SC.crmApi("campaigns/" + encodeURIComponent(d.id), { method: "POST", body: body });
    }
    body.status = "Draft";
    return SC.crmApi("campaigns", { method: "POST", body: body }).then(function (row) {
      d.id = row.id;
      SC.state.campaignDrafts[String(row.id)] = d;
      delete SC.state.campaignDrafts["new"];
      forget();
      return row;
    });
  }

  SC.pages.crmCampaigns = function () {
    var filters = SC.state.cmpFilters || (SC.state.cmpFilters = { q: "", channel: "", owner: "", from: "", to: "", audience: "", product: "" });
    var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "all";
    var list = (SC_DATA.crmCampaigns || []).filter(function (c) {
      var st = statusOf(c);
      if (tab === "draft" && st !== "Draft") return false;
      if (tab === "scheduled" && st !== "Scheduled") return false;
      if (tab === "running" && st !== "Running") return false;
      if (tab === "completed" && st !== "Completed") return false;
      if (tab === "failed" && st !== "Failed" && st !== "Cancelled" && st !== "Paused") return false;
      if (filters.q) {
        var blob = (c.name + " " + (c.campaign_no || "") + " " + (c.channel || "")).toLowerCase();
        if (blob.indexOf(filters.q.toLowerCase()) < 0) return false;
      }
      if (filters.channel && String(c.channel || "").toLowerCase() !== filters.channel.toLowerCase()) return false;
      if (filters.owner && String(c.created_by || c.owner || "") !== filters.owner) return false;
      if (filters.audience && String(c.audience_label || c.target_audience || "").toLowerCase().indexOf(filters.audience.toLowerCase()) < 0) return false;
      if (filters.product && String(c.product_group || "").toLowerCase().indexOf(filters.product.toLowerCase()) < 0) return false;
      if (filters.from && String(c.created_at || "").slice(0, 10) < filters.from) return false;
      if (filters.to && String(c.created_at || "").slice(0, 10) > filters.to) return false;
      return true;
    });
    var k = SC.state.campaignSummary || {};
    var kpi = function (label, key) {
      var value = k[key] == null ? "…" : String(k[key]);
      return '<div class="card"><div class="card-b"><div class="page-sub">' + esc(label) + '</div><strong>' + esc(value) + "</strong></div></div>";
    };
    var tabs = [
      ["all", "All"], ["draft", "Draft"], ["scheduled", "Scheduled"], ["running", "Running"],
      ["completed", "Completed"], ["failed", "Failed / Stopped"]
    ];
    var owners = {};
    (SC_DATA.crmCampaigns || []).forEach(function (c) {
      var name = c.created_by || c.owner;
      if (name) owners[name] = true;
    });
    var channelNames = { Email: true, WhatsApp: true, SMS: true, Instagram: true };
    (SC_DATA.crmCampaigns || []).forEach(function (c) { if (c.channel) channelNames[c.channel] = true; });
    var rows = list.map(function (c) {
      var id = c.id;
      var href = "#crm/campaigns/" + encodeURIComponent(id);
      return { id: id, cells: [
        '<a href="' + href + '">' + esc(c.name) + "</a>",
        esc(channelLabel(c.channel)),
        esc(c.audience_label || c.target_audience || "—"),
        String(c.recipients || 0),
        esc(c.scheduled_at || "—"),
        SC.statusChip(statusOf(c)),
        String(c.sent || 0),
        String(c.delivered || 0),
        String(c.read || 0),
        String(c.replied || 0),
        String(c.failed || 0),
        esc(c.created_by || c.owner || "—"),
        esc(c.created_at || "—"),
        '<div style="display:flex;gap:4px;flex-wrap:wrap">' + actionButtons(c) + "</div>"
      ]};
    });
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/campaigns", label: "Campaigns" }]) +
      SC.pageHead("Campaigns", "Create, schedule and track customer communication campaigns.",
        '<a class="btn btn-sm" href="#sales/email?context=campaign">One consented email</a>' +
        '<a class="btn btn-sm" href="#crm/campaigns/templates">Templates</a>' +
        '<a class="btn btn-sm" href="#crm/campaigns/segments">Audience / Segments</a>' +
        '<a class="btn btn-primary btn-sm" href="#crm/campaigns/new">+ New Campaign</a>') +
      '<div class="grid g-4" style="margin-bottom:14px">' +
        kpi("Total Campaigns", "total") + kpi("Scheduled", "scheduled") + kpi("Running", "running") + kpi("Completed", "completed") +
        kpi("Total Recipients", "recipients") + kpi("Delivered", "delivered") + kpi("Read/Open", "read") + kpi("Replied", "replied") + kpi("Failed", "failed") +
      "</div>" +
      '<p class="page-sub">Delivered, read, and replied update only when a channel reports them. A successful email is counted as sent.</p>' +
      '<div class="tabs">' + tabs.map(function (t) {
        return '<a class="tab' + (tab === t[0] ? " active" : "") + '" href="#crm/campaigns?tab=' + t[0] + '">' + t[1] + "</a>";
      }).join("") + "</div>" +
      '<div class="card" style="margin-bottom:12px"><div class="card-b"><div class="form-grid">' +
        '<div class="field"><label>Search Campaign</label><input class="input" id="cmpSearch" value="' + esc(filters.q) + '"></div>' +
        '<div class="field"><label>Channel</label><select class="select" id="cmpFilterChannel"><option value="">All</option>' +
          Object.keys(channelNames).map(function (name) {
            return '<option' + (filters.channel === name ? " selected" : "") + ">" + esc(name) + "</option>";
          }).join("") + "</select></div>" +
        '<div class="field"><label>Created By</label><select class="select" id="cmpFilterOwner"><option value="">All</option>' +
          Object.keys(owners).map(function (name) {
            return '<option' + (filters.owner === name ? " selected" : "") + ">" + esc(name) + "</option>";
          }).join("") + "</select></div>" +
        '<div class="field"><label>From</label><input class="input" type="date" id="cmpFilterFrom" value="' + esc(filters.from) + '"></div>' +
        '<div class="field"><label>To</label><input class="input" type="date" id="cmpFilterTo" value="' + esc(filters.to) + '"></div>' +
        '<div class="field"><label>Audience / Segment</label><input class="input" id="cmpFilterAudience" value="' + esc(filters.audience) + '"></div>' +
        '<div class="field"><label>Product</label><input class="input" id="cmpFilterProduct" value="' + esc(filters.product) + '"></div>' +
        '<div class="field"><label>&nbsp;</label><button class="btn btn-primary btn-sm" data-action="cmp-apply-filters">Apply</button></div>' +
      "</div></div></div>" +
      (rows.length
        ? SC.table(["Campaign Name", "Channel", "Audience", "Recipients", "Scheduled Time", "Status", "Sent", "Delivered", "Read/Open", "Replied", "Failed", "Created By", "Created At", "Actions"], rows, { table: "crm.campaigns", keys: ["name", "channel", "audience", "recipients", "scheduled", "status", "sent", "delivered", "read", "replied", "failed", "created_by", "created_at", "actions"] })
        : '<div class="card"><div class="card-b page-sub">No campaigns match these filters.</div></div>');
  };

  function actionButtons(c) {
    var id = esc(c.id);
    var st = codeOf(c);
    var view = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '">View</a>';
    var edit = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '?wizard=1">Edit</a>';
    var dup = '<button type="button" class="btn btn-sm" data-action="crm-campaign-clone" data-id="' + id + '">Duplicate</button>';
    var del = '<button type="button" class="btn btn-sm" data-action="cmp-delete" data-id="' + id + '">Delete</button>';
    var send = '<button type="button" class="btn btn-sm btn-primary" data-action="cmp-send" data-id="' + id + '">Send</button>';
    var schedule = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '?wizard=1&step=4">Schedule</a>';
    var reschedule = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '?wizard=1&step=4">Reschedule</a>';
    var cancel = '<button type="button" class="btn btn-sm" data-action="crm-campaign-status" data-id="' + id + '" data-status="Cancelled">Cancel</button>';
    var stop = '<button type="button" class="btn btn-sm" data-action="cmp-stop" data-id="' + id + '">Stop</button>';
    var retry = '<button type="button" class="btn btn-sm" data-action="cmp-retry" data-id="' + id + '">Retry Failed</button>';
    var report = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '">View Report</a>';
    var progress = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '">View Progress</a>';
    var failure = '<a class="btn btn-sm" href="#crm/campaigns/' + id + '?tab=recipients">View Failure</a>';
    if (st === "Draft") return edit + dup + del + send + schedule;
    if (st === "Scheduled") return view + reschedule + cancel;
    if (st === "Active") return progress + ((c.pending || 0) > 0 ? send : "") + stop;
    if (st === "Completed") return report + dup + ((c.failed || 0) > 0 ? retry : "");
    if (st === "Failed") return failure + retry + dup;
    return view;
  }

  SC.pages.crmCampaignDetail = function (id) {
    var c = findCampaign(id);
    if (!c) return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }]) + SC.empty("Loading campaign…");
    var tab = (SC.parseHash().q && SC.parseHash().q.tab) || "delivery";
    var tabs = { delivery: "Delivery", social: "Social post", recipients: "Recipients", responses: "Responses", results: "CRM Results" };
    var cid = encodeURIComponent(c.id || id);
    var rec = (SC.state.campaignRecipientMap && SC.state.campaignRecipientMap[String(c.id || id)]) || { items: [] };
    var items = rec.items || [];
    var body = "";
    if (tab === "recipients" || tab === "responses") {
      var shown = tab === "responses" ? items.filter(function (r) { return r.status === "replied"; }) : items;
      body = (c.last_error ? '<p class="page-sub">' + esc(c.last_error) + "</p>" : "") +
        (shown.length ? SC.table(["Name", "Company", "Email", "Phone", "Status", "Error", "Sent"], shown.map(function (r) {
          return { cells: [esc(r.name), esc(r.company_name || "—"), esc(r.email || "—"), esc(r.phone || "—"), SC.statusChip(r.status || "pending"), esc(r.error || "—"), esc(r.sent_at || "—")] };
        })) : '<p class="page-sub">' + (tab === "responses"
          ? "Customer replies appear here when a connected channel reports them."
          : "No recipients yet. Send or schedule the campaign to build this list from CRM records.") + "</p>");
    } else if (tab === "social") {
      body = typeof SC.socialCampaignPanel === "function" ? SC.socialCampaignPanel(c) : "";
    } else if (tab === "results") {
      var k = c.kpis || c.metrics || {};
      body = '<div class="grid g-4">' +
        [["Leads", k.leads || c.leads || 0], ["Qualified", k.qualified || 0], ["Opportunities", k.crm_opportunities || 0], ["Won", k.won || 0]].map(function (x) {
          return '<div class="card"><div class="card-b"><div class="page-sub">' + x[0] + "</div><strong>" + esc(x[1]) + "</strong></div></div>";
        }).join("") + "</div>" +
        '<p class="page-sub" style="margin-top:8px">These figures are CRM attribution, separate from message delivery.</p>';
    } else {
      var info = channelInfo(String(c.channel || "").toLowerCase());
      body = '<div class="grid g-4" style="margin-bottom:12px">' +
        [["Recipients", c.recipients || 0], ["Sent", c.sent || 0], ["Delivered", c.delivered || 0], ["Read/Open", c.read || 0], ["Replied", c.replied || 0], ["Failed", c.failed || 0]].map(function (x) {
          return '<div class="card"><div class="card-b"><div class="page-sub">' + x[0] + "</div><strong>" + esc(x[1]) + "</strong></div></div>";
        }).join("") + "</div>" +
        '<div class="kv"><dt>Status</dt><dd>' + SC.statusChip(statusOf(c)) + "</dd>" +
        "<dt>Channel</dt><dd>" + esc(channelLabel(c.channel)) + " · " + SC.statusChip(info.state || "Not Connected") + "</dd>" +
        "<dt>Audience</dt><dd>" + esc(c.audience_label || c.target_audience || "—") + "</dd>" +
        "<dt>Scheduled</dt><dd>" + esc(c.scheduled_at || "—") + "</dd>" +
        "<dt>Type</dt><dd>" + esc(c.campaign_type || "—") + "</dd>" +
        "<dt>Created By</dt><dd>" + esc(c.created_by || c.owner || "—") + "</dd>" +
        "<dt>Description</dt><dd>" + esc(c.description || "—") + "</dd></div>" +
        (c.last_error ? '<p class="page-sub" style="margin-top:8px">' + esc(c.last_error) + "</p>" : "") +
        '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' + actionButtons(c) + "</div>";
    }
    return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }, { href: "#crm/campaigns/" + cid, label: c.name }]) +
      SC.pageHead(c.name, (c.campaign_no || "") + (c.channel ? " · " + channelLabel(c.channel) : "")) +
      '<div class="tabs">' + Object.keys(tabs).map(function (t) {
        return '<a class="tab' + (tab === t ? " active" : "") + '" href="#crm/campaigns/' + cid + "?tab=" + t + '">' + tabs[t] + "</a>";
      }).join("") + "</div>" + body;
  };

  SC.pages.crmCampaignWizard = function (id) {
    var d = seedDraft(id === "new" ? "" : id);
    if (!d) return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }]) + SC.empty("Loading campaign…");
    var step = stepNo();
    var labels = ["Campaign Details", "Channel & Template", "Audience", "Configuration", "Review & Send"];
    var steps = labels.map(function (label, i) {
      var n = i + 1;
      return '<button type="button" class="cmp-step' + (step === n ? " on" : "") + '" data-action="cmp-goto" data-step="' + n + '">' + n + ". " + label + "</button>";
    }).join("");
    return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }, { href: "#crm/campaigns/new", label: d.id ? "Edit Campaign" : "New Campaign" }]) +
      SC.pageHead(d.id ? "Edit Campaign" : "New Campaign", "The campaign name stays internal and is not sent to customers.") +
      '<div class="cmp-steps">' + steps + "</div>" +
      '<div id="cmpWizard">' + wizardStep(d, step) + "</div>";
  };

  function wizardStep(d, step) {
    if (step === 1) return detailsStep(d);
    if (step === 2) return channelStep(d);
    if (step === 3) return audienceStep(d);
    if (step === 4) return configStep(d);
    return reviewStep(d);
  }
  function nav(step) {
    return '<div class="cmp-nav">' +
      (step > 1 ? '<button type="button" class="btn" data-action="cmp-back">Back</button>' : '<span></span>') +
      (step < 5 ? '<button type="button" class="btn btn-primary" data-action="cmp-next">Continue</button>' : "") +
      "</div>";
  }
  function detailsStep(d) {
    return '<div class="card"><div class="card-b form-grid">' +
      '<div class="field"><label>Campaign Name *</label><input class="input" id="cmpName" value="' + esc(d.name) + '"></div>' +
      '<div class="field"><label>Campaign Type</label><select class="select" id="cmpType">' + TYPES.map(function (t) {
        return '<option' + (d.type === t ? " selected" : "") + ">" + esc(t) + "</option>";
      }).join("") + "</select></div>" +
      '<div class="field" style="grid-column:1/-1"><label>Description / Internal Note</label><textarea class="input" id="cmpDescription" rows="3">' + esc(d.description) + "</textarea></div>" +
      '<div class="field"><label>Tags</label><input class="input" id="cmpTags" value="' + esc(d.tags) + '" placeholder="Optional"></div>' +
      "</div></div>" + nav(1);
  }
  function channelStep(d) {
    var info = channelInfo(d.channel);
    var list = templates().filter(function (t) {
      if (d.channel === "whatsapp") return t.channel === "whatsapp";
      if (d.channel === "email") return t.channel === "email" || t.channel === "manual";
      return t.channel === d.channel;
    });
    var cards = list.map(function (t) {
      var on = String(d.template_id) === String(t.id);
      return '<div class="card cmp-template' + (on ? " on" : "") + '"><div class="card-b">' +
        "<strong>" + esc(t.name) + "</strong>" +
        '<div class="page-sub">' + esc(t.category || "General") + " · " + esc(t.language || "en") + " · " + SC.statusChip(t.approval_status || t.status || "Pending") + "</div>" +
        '<div class="page-sub">' + esc(t.preview || "") + "</div>" +
        (t.selectable
          ? '<button type="button" class="btn btn-sm" data-action="cmp-use-template" data-id="' + esc(t.id) + '">Use Template</button>'
          : '<span class="page-sub">Not selectable until it is approved.</span>') +
        "</div></div>";
    }).join("");
    var locked = d.channel === "whatsapp";
    return '<div class="cmp-layout"><div>' +
      '<div class="card" style="margin-bottom:12px"><div class="card-b form-grid">' +
      '<div class="field"><label>Channel</label><select class="select" id="cmpChannel">' +
        ["email", "whatsapp", "sms", "instagram"].map(function (key) {
          var ch = channelInfo(key);
          return '<option value="' + key + '"' + (d.channel === key ? " selected" : "") + ">" + esc(ch.label) + "</option>";
        }).join("") + "</select></div>" +
      '<div class="field"><label>Channel State</label><div>' + SC.statusChip(info.state) + "</div><div class=\"page-sub\">" + esc(info.note || "") + "</div></div>" +
      "</div></div>" +
      (d.channel === "whatsapp" ? '<div class="card" style="margin-bottom:12px"><div class="card-b"><strong>WhatsApp Connection Required</strong><p class="page-sub">Templates can be prepared here. Messages are not sent until a WhatsApp Business API account is connected. Only an approved template can be used, and free-form promotional text is not sent.</p></div></div>' : "") +
      (cards || '<div class="card"><div class="card-b page-sub">No templates for this channel yet. <a href="#crm/campaigns/templates">Create a template</a>' + (d.channel === "email" ? ", or write the email below." : ".") + "</div></div>") +
      (d.channel === "instagram" ? '<div class="card" style="margin-bottom:12px"><div class="card-b"><p class="page-sub" style="margin:0">' + esc(info.note || "") + "</p></div></div>" : "") +
      (locked ? "" : '<div class="card" style="margin-top:12px"><div class="card-b">' +
        '<div class="field"><label>Subject</label><input class="input" id="cmpSubject" value="' + esc(d.subject) + '"></div>' +
        '<div class="field"><label>Message</label><textarea class="input" id="cmpBody" rows="6">' + esc(d.body) + "</textarea></div>" +
        (d.channel === "instagram" ? '<div class="field"><label>Image URL</label><input class="input" id="cmpMediaUrl" value="' + esc(d.media_url || "") + '" placeholder="https:// public image required to publish"></div>' : "") +
        "</div></div>") +
      variableEditor(d) + nav(2) +
      "</div>" + phonePreview(d) + "</div>";
  }
  function variableEditor(d) {
    var body = d.body || "";
    var tpl = templates().find(function (t) { return String(t.id) === String(d.template_id); });
    if (tpl) body = [tpl.header, tpl.body, tpl.footer].join("\n");
    var keys = tokens(body);
    if (!keys.length) return "";
    var known = {};
    (d.variables || []).forEach(function (v) { known[v.key] = v; });
    return '<div class="card" style="margin-top:12px"><div class="card-b"><h3 style="margin-top:0">Template Variables</h3>' +
      keys.map(function (key) {
        var v = known[key] || { source: "full_name", static: "", custom_field: "" };
        return '<div class="form-grid" data-cmp-var data-key="' + esc(key) + '">' +
          "<div class=\"field\"><label>{{" + esc(key) + "}}</label><select class=\"select cmp-var-source\">" +
          variableSources().map(function (s) {
            return '<option value="' + esc(s[0]) + '"' + (v.source === s[0] ? " selected" : "") + ">" + esc(s[1]) + "</option>";
          }).join("") + "</select></div>" +
          '<div class="field"><label>Static Value</label><input class="input cmp-var-static" value="' + esc(v.static || "") + '"></div>' +
          '<div class="field"><label>Custom CRM Field</label><input class="input cmp-var-custom" value="' + esc(v.custom_field || "") + '"></div></div>';
      }).join("") + "</div></div>";
  }
  function phonePreview(d) {
    var tpl = templates().find(function (t) { return String(t.id) === String(d.template_id); });
    var sample = (SC.state.campaignPreview && SC.state.campaignPreview.sample) || {};
    var header = tpl ? (tpl.header || "") : (d.header || "");
    var body = tpl ? (tpl.body || "") : (d.body || "");
    var footer = tpl ? (tpl.footer || "") : (d.footer || "");
    var buttons = (tpl && tpl.buttons) || d.buttons || [];
    var vars = d.variables || [];
    return '<aside class="phone-preview"><div class="phone-screen">' +
      (header ? '<div class="phone-head">' + esc(fillText(header, vars, sample)) + "</div>" : "") +
      '<div class="phone-body">' + esc(fillText(body || "Message preview", vars, sample)).replace(/\n/g, "<br>") + "</div>" +
      (footer ? '<div class="page-sub">' + esc(fillText(footer, vars, sample)) + "</div>" : "") +
      (buttons || []).map(function (b) {
        var label = typeof b === "string" ? b : (b.label || b.text || "");
        return label ? '<div class="phone-btn">' + esc(label) + "</div>" : "";
      }).join("") +
      "</div></aside>";
  }
  function audienceStep(d) {
    var fields = fieldOptions(d.source === "contacts" ? "contacts" : d.source);
    var preview = SC.state.campaignPreview;
    var rows = "";
    (d.conditions || []).forEach(function (c, i) {
      rows += conditionRow(fields, c, i);
    });
    var people = preview && preview.items ? preview.items : [];
    return '<div class="card"><div class="card-b form-grid">' +
      '<div class="field"><label>Audience</label><select class="select" id="cmpSource">' + SOURCES.map(function (s) {
        return '<option value="' + s[0] + '"' + (d.source === s[0] ? " selected" : "") + ">" + esc(s[1]) + "</option>";
      }).join("") + "</select></div>" +
      (d.source === "segment"
        ? '<div class="field"><label>Saved Segment</label><select class="select" id="cmpSegment"><option value="">Select…</option>' + segments().map(function (s) {
            return '<option value="' + esc(s.id) + '"' + (String(d.segment_id) === String(s.id) ? " selected" : "") + ">" + esc(s.name) + "</option>";
          }).join("") + "</select></div>"
        : "") +
      "</div>" +
      '<div id="cmpConditions">' + rows + "</div>" +
      '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">' +
        '<button type="button" class="btn btn-sm" data-action="cmp-add-condition">Add Condition</button>' +
        '<button type="button" class="btn btn-sm" data-action="cmp-preview">Review Recipients</button>' +
        '<button type="button" class="btn btn-sm" data-action="cmp-save-segment">Save Segment</button>' +
      "</div>" +
      (preview ? '<p class="page-sub" style="margin-top:8px">' + esc(preview.total) + " CRM records match. Showing the first " + people.length + ".</p>" : "") +
      (people.length ? '<label class="page-sub"><input type="checkbox" id="cmpLimit"' + (d.limit_selected ? " checked" : "") + "> Limit this campaign to the people checked below</label>" +
        SC.table(["", "Name", "Company", "Email", "Phone"], people.map(function (p) {
          var token = p.source_type + ":" + p.source_id;
          var checked = (d.manual_ids || []).indexOf(token) >= 0 ? " checked" : "";
          return { cells: [
            '<input type="checkbox" data-cmp-person="' + esc(token) + '"' + checked + ">",
            esc(p.name), esc(p.company_name || "—"), esc(p.email || "—"), esc(p.phone || "—")
          ]};
        })) : "") +
      "</div></div>" + nav(3);
  }
  function conditionRow(fields, c) {
    c = c || { field: "", op: "equals", value: "" };
    return '<div class="form-grid" data-cmp-condition>' +
      '<div class="field"><label>Condition</label><select class="select cmp-field"><option value="">Select…</option>' +
        fields.map(function (f) {
          return '<option value="' + esc(f.key) + '"' + (c.field === f.key ? " selected" : "") + ">" + esc(f.label) + "</option>";
        }).join("") + "</select></div>" +
      '<div class="field"><label>Operator</label><select class="select cmp-op">' + OPS.map(function (op) {
        return '<option value="' + op[0] + '"' + (c.op === op[0] ? " selected" : "") + ">" + esc(op[1]) + "</option>";
      }).join("") + "</select></div>" +
      '<div class="field"><label>Value</label><input class="input cmp-value" value="' + esc(c.value || "") + '"></div></div>';
  }
  function configStep(d) {
    var info = channelInfo(d.channel);
    return '<div class="card"><div class="card-b form-grid">' +
      (d.channel === "email" ? '<div class="field" style="grid-column:1/-1"><label>Email Subject *</label><input class="input" id="cmpSubject" value="' + esc(d.subject) + '"><div class="page-sub">This subject is what the customer sees. The campaign name is not used.</div></div>' : "") +
      '<div class="field"><label>When</label><select class="select" id="cmpWhen"><option value="now"' + (d.schedule_mode !== "later" ? " selected" : "") + '>Send now</option><option value="later"' + (d.schedule_mode === "later" ? " selected" : "") + ">Schedule</option></select></div>" +
      '<div class="field"><label>Schedule Time</label><input class="input" type="datetime-local" id="cmpAt" value="' + esc(d.scheduled_at) + '"></div>' +
      '<div class="field"><label>Product</label><input class="input" id="cmpProduct" value="' + esc(d.product) + '" placeholder="Optional, used for campaign filters"></div>' +
      '<div class="field" style="grid-column:1/-1"><div class="page-sub">' + SC.statusChip(info.state) + " " + esc(info.note || "") + "</div></div>" +
      "</div></div>" + nav(4);
  }
  function reviewStep(d) {
    var info = channelInfo(d.channel);
    var preview = SC.state.campaignPreview;
    var total = preview ? preview.total : "Review recipients to count them";
    var tpl = templates().find(function (t) { return String(t.id) === String(d.template_id); });
    return '<div class="cmp-layout"><div class="card"><div class="card-b kv">' +
      "<dt>Name</dt><dd>" + esc(d.name || "—") + "</dd>" +
      "<dt>Type</dt><dd>" + esc(d.type) + "</dd>" +
      "<dt>Channel</dt><dd>" + esc(info.label) + " · " + SC.statusChip(info.state) + "</dd>" +
      "<dt>Template</dt><dd>" + esc(tpl ? tpl.name : (d.body ? "Custom message" : "—")) + "</dd>" +
      "<dt>Audience</dt><dd>" + esc(d.source) + (d.conditions && d.conditions.length ? " · " + d.conditions.length + " filters" : "") + "</dd>" +
      "<dt>Recipients</dt><dd>" + esc(total) + "</dd>" +
      "<dt>Delivery</dt><dd>" + esc(d.schedule_mode === "later" ? (d.scheduled_at || "Choose a time") : "Send now") + "</dd>" +
      "</div><div style=\"display:flex;gap:8px;flex-wrap:wrap;margin-top:12px\">" +
      '<button type="button" class="btn" data-action="cmp-save">Save Draft</button>' +
      '<button type="button" class="btn" data-action="cmp-schedule"' + (info.can_send ? "" : " disabled") + ">Schedule</button>" +
      '<button type="button" class="btn btn-primary" data-action="cmp-launch"' + (info.can_send ? "" : " disabled") + ">Send Now</button>" +
      "</div><p class=\"page-sub\">Send is limited to 300 recipients. WhatsApp, SMS, and Instagram stay blocked until that channel is connected.</p></div>" +
      phonePreview(d) + "</div>";
  }

  SC.pages.crmCampaignTemplates = function () {
    var rows = templates();
    return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }, { href: "#crm/campaigns/templates", label: "Templates" }]) +
      SC.pageHead("Templates", "Approved WhatsApp templates are required before a WhatsApp campaign can send.") +
      '<div class="cmp-layout"><div>' + (rows.length ? rows.map(function (t) {
        return '<div class="card" style="margin-bottom:8px"><div class="card-b"><strong>' + esc(t.name) + "</strong> " +
          SC.statusChip(t.approval_status || "Pending") +
          '<div class="page-sub">' + esc(t.channel) + " · " + esc(t.category) + " · " + esc(t.language || "en") + "</div>" +
          '<div class="page-sub">' + esc(t.preview || "") + "</div></div></div>";
      }).join("") : '<div class="card"><div class="card-b page-sub">No templates yet.</div></div>') +
      "</div>" +
      '<form class="card" id="cmpTemplateForm"><div class="card-b form-grid">' +
        '<div class="field"><label>Template Name *</label><input class="input" id="tplName"></div>' +
        '<div class="field"><label>Channel</label><select class="select" id="tplChannel"><option value="email">Email</option><option value="whatsapp">WhatsApp</option></select></div>' +
        '<div class="field"><label>Category</label><input class="input" id="tplCategory" value="General"></div>' +
        '<div class="field"><label>Language</label><input class="input" id="tplLanguage" value="en"></div>' +
        '<div class="field" style="grid-column:1/-1"><label>Subject</label><input class="input" id="tplSubject"></div>' +
        '<div class="field"><label>Header</label><input class="input" id="tplHeader"></div>' +
        '<div class="field"><label>Footer</label><input class="input" id="tplFooter"></div>' +
        '<div class="field" style="grid-column:1/-1"><label>Body *</label><textarea class="input" id="tplBody" rows="5" placeholder="Hello {{1}}"></textarea></div>' +
        '<div class="field" style="grid-column:1/-1"><button type="button" class="btn btn-primary" data-action="cmp-template-save">Save Template</button></div>' +
        '<p class="page-sub">A new WhatsApp template is saved as Pending and cannot be selected for sending.</p>' +
      "</div></form></div>";
  };

  SC.pages.crmCampaignSegments = function () {
    var rows = segments();
    return SC.crumbs([{ href: "#crm/campaigns", label: "Campaigns" }, { href: "#crm/campaigns/segments", label: "Audience" }]) +
      SC.pageHead("Audience / Segments", "Segments filter existing CRM leads, customers, contacts, and opportunities.") +
      (rows.length ? SC.table(["Segment", "Source", ""], rows.map(function (s) {
        return { cells: [
          esc(s.name), esc(s.source || "—"),
          '<a class="btn btn-sm" href="#crm/campaigns/new?segment=' + esc(s.id) + '">Use</a>'
        ]};
      })) : '<div class="card"><div class="card-b page-sub">No saved segments yet. Build filters in a campaign and choose Save Segment.</div></div>');
  };

  function currentDraft() {
    var h = SC.parseHash();
    var id = h.segs[2] === "new" ? "" : h.segs[2];
    var d = seedDraft(id);
    return readDraft(d);
  }

  SC.campaignActions = {
    "cmp-apply-filters": function () {
      SC.state.cmpFilters = {
        q: val("cmpSearch").trim(),
        channel: val("cmpFilterChannel"),
        owner: val("cmpFilterOwner"),
        from: val("cmpFilterFrom"),
        to: val("cmpFilterTo"),
        audience: val("cmpFilterAudience").trim(),
        product: val("cmpFilterProduct").trim()
      };
      SC.route();
    },
    "cmp-delete": function (el) {
      var id = el.getAttribute("data-id");
      if (!id || !window.confirm("Delete this draft campaign?")) return;
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/delete", { method: "POST", body: {} }).then(function () {
        forget(id);
        SC.toast("Campaign deleted");
        location.hash = "#crm/campaigns";
      }).catch(function (err) { SC.toast((err && err.message) || "Delete failed", true); });
    },
    "cmp-send": function (el) {
      var id = el.getAttribute("data-id");
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/launch", { method: "POST", body: {} }).then(function () {
        forget(id);
        SC.toast("Campaign sent");
        location.hash = "#crm/campaigns/" + encodeURIComponent(id);
      }).catch(function (err) { SC.toast((err && err.message) || "Send failed", true); });
    },
    "cmp-retry": function (el) {
      var id = el.getAttribute("data-id");
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/retry", { method: "POST", body: {} }).then(function () {
        forget(id);
        SC.toast("Failed recipients retried");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Retry failed", true); });
    },
    "cmp-stop": function (el) {
      var id = el.getAttribute("data-id");
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/stop", { method: "POST", body: {} }).then(function () {
        forget(id);
        SC.toast("Campaign stopped");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Stop failed", true); });
    },
    "cmp-goto": function (el) {
      var d = currentDraft();
      if (!d) return;
      location.hash = wizardHash(d.id, el.getAttribute("data-step") || "1");
    },
    "cmp-back": function () {
      var d = currentDraft();
      if (!d) return;
      location.hash = wizardHash(d.id, String(Math.max(1, stepNo() - 1)));
    },
    "cmp-next": function () {
      var d = currentDraft();
      if (!d) return;
      if (stepNo() === 1 && !d.name) { SC.toast("Campaign name is required", true); return; }
      saveDraft(d).then(function () {
        forget(d.id);
        location.hash = wizardHash(d.id, String(Math.min(5, stepNo() + 1)));
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the draft", true); });
    },
    "cmp-channel": function () {
      var d = currentDraft();
      if (!d) return;
      d.template_id = "";
      SC.route();
    },
    "cmp-use-template": function (el) {
      var d = currentDraft();
      var tpl = templates().find(function (t) { return String(t.id) === String(el.getAttribute("data-id")); });
      if (!d || !tpl) return;
      d.template_id = tpl.id;
      d.language = tpl.language || "en";
      d.subject = tpl.subject || d.subject;
      d.header = tpl.header || "";
      d.body = tpl.body || "";
      d.footer = tpl.footer || "";
      d.buttons = tpl.buttons || [];
      SC.route();
    },
    "cmp-add-condition": function () {
      var d = currentDraft();
      if (!d) return;
      d.conditions = d.conditions || [];
      d.conditions.push({ field: "", op: "equals", value: "" });
      SC.route();
    },
    "cmp-preview": function () {
      var d = currentDraft();
      if (!d) return;
      var audience = payloadOf(d).workflow.audience;
      audience.source = d.source;
      SC.crmApi("campaigns/audience-preview", { method: "POST", body: { audience: audience } }).then(function (data) {
        SC.state.campaignPreview = data || { total: 0, items: [] };
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not review recipients", true); });
    },
    "cmp-save-segment": function () {
      var d = currentDraft();
      if (!d) return;
      var name = window.prompt("Segment name");
      if (!name) return;
      SC.crmApi("campaigns/segments", { method: "POST", body: { name: name, source: d.source, conditions: d.conditions || [] } }).then(function () {
        SC.state.loadedLists.campaignChannels = false;
        SC.toast("Segment saved");
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the segment", true); });
    },
    "cmp-save": function () {
      var d = currentDraft();
      if (!d) return;
      saveDraft(d).then(function () {
        forget(d.id);
        SC.toast("Draft saved");
        location.hash = "#crm/campaigns/" + encodeURIComponent(d.id);
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the draft", true); });
    },
    "cmp-schedule": function () {
      var d = currentDraft();
      if (!d) return;
      if (!d.scheduled_at) { SC.toast("Choose a schedule time", true); return; }
      saveDraft(d).then(function () {
        return SC.crmApi("campaigns/" + encodeURIComponent(d.id) + "/schedule", {
          method: "POST",
          body: Object.assign(payloadOf(d), { scheduled_at: d.scheduled_at.replace("T", " ") })
        });
      }).then(function () {
        forget(d.id);
        SC.toast("Campaign scheduled");
        location.hash = "#crm/campaigns/" + encodeURIComponent(d.id);
      }).catch(function (err) { SC.toast((err && err.message) || "Could not schedule", true); });
    },
    "cmp-launch": function () {
      var d = currentDraft();
      if (!d) return;
      saveDraft(d).then(function () {
        return SC.crmApi("campaigns/" + encodeURIComponent(d.id) + "/launch", { method: "POST", body: {} });
      }).then(function () {
        forget(d.id);
        SC.toast("Campaign sent");
        location.hash = "#crm/campaigns/" + encodeURIComponent(d.id);
      }).catch(function (err) { SC.toast((err && err.message) || "Send failed", true); });
    },
    "cmp-template-save": function () {
      var buttons = val("tplButtons");
      SC.crmApi("campaigns/templates", { method: "POST", body: {
        name: val("tplName").trim(),
        channel: val("tplChannel") || "email",
        category: val("tplCategory").trim() || "General",
        language: val("tplLanguage").trim() || "en",
        subject: val("tplSubject").trim(),
        header: val("tplHeader").trim(),
        footer: val("tplFooter").trim(),
        body: val("tplBody"),
        buttons: buttons ? buttons.split(",").map(function (x) { return { label: x.trim() }; }).filter(function (x) { return x.label; }) : []
      }}).then(function () {
        SC.state.campaignTemplates = null;
        SC.state.loadedLists.campaignChannels = false;
        SC.toast("Template saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the template", true); });
    },
    "social-prepare": function () { socialSave(false); },
    "social-publish": function () { socialSave(true); },
    "social-connect": function (el) {
      var key = el.getAttribute("data-provider");
      SC.crmApi("social/" + encodeURIComponent(key) + "/connect", { method: "POST", body: {} }).then(function (data) {
        if (data && data.mode === "redirect" && data.url) { location.href = data.url; return; }
        SC.state.socialGuide = data && data.guide ? data.guide : null;
        SC.state.socialGuideKey = key;
        SC.state.socialGuideMessage = (data && data.message) || (key === "instagram"
          ? "Meta will not save a localhost redirect URL. Use Advanced Setup with an Instagram user token from Generate access tokens. Connect needs an HTTPS URL Meta can reach."
          : "Paste the access token on this card.");
        if (SC.toast) SC.toast(SC.state.socialGuideMessage);
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not start connect", true); });
    },
    "social-save-token": function (el) {
      var key = el.getAttribute("data-provider");
      var token = ((document.getElementById("socialToken-" + key) || {}).value || "").trim();
      var pageId = ((document.getElementById("socialPage-" + key) || {}).value || "").trim();
      var igUser = ((document.getElementById("socialIgUser-" + key) || {}).value || "").trim();
      var username = ((document.getElementById("socialUser-" + key) || {}).value || "").trim();
      if (!token) { SC.toast("Paste the access token first.", true); return; }
      var body = { advanced: 1, access_token: token, account_username: username, account_name: username };
      if (key === "instagram") body.instagram_user_id = igUser;
      else body.page_id = pageId;
      SC.crmApi("social/" + encodeURIComponent(key) + "/connect", { method: "POST", body: body }).then(function (data) {
        SC.state.socialCatalog = null;
        SC.state.loadedLists = SC.state.loadedLists || {};
        SC.state.loadedLists.campaignChannels = false;
        if (key === "instagram" && data && data.granted_scopes && data.can_read_comments === false) {
          SC.toast("Token saved. Posts can load. Comments need instagram_business_manage_comments enabled in Meta before you generate the token.", true);
        } else {
          SC.toast("Token saved. Click Test. The token is not shown again.");
        }
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save", true); });
    },
    "social-test": function (el) {
      SC.crmApi("social/" + encodeURIComponent(el.getAttribute("data-provider")) + "/test", { method: "POST", body: {} }).then(function (data) {
        SC.state.socialCatalog = null;
        SC.state.loadedLists = SC.state.loadedLists || {};
        SC.state.loadedLists.campaignChannels = false;
        SC.toast((data && data.message) || "Test finished");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Test failed", true); });
    },
    "social-disconnect": function (el) {
      SC.crmApi("social/" + encodeURIComponent(el.getAttribute("data-provider")) + "/disconnect", { method: "POST", body: {} }).then(function () {
        SC.state.socialCatalog = null;
        SC.toast("Disconnected");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not disconnect", true); });
    },
    "social-advanced": function (el) {
      var key = el.getAttribute("data-provider");
      if (key === "instagram") {
        SC.crmApi("social/instagram/guide").then(function (data) {
          SC.state.socialGuide = data || null;
          SC.state.socialGuideKey = "instagram";
          SC.state.socialGuideMessage = "Paste the full Instagram user token into Access token, then click Save token. Do not use the browser prompt; it can cut the token short.";
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not open Instagram setup", true); });
        return;
      }
      var token = window.prompt("Access token. It is stored encrypted and will not be shown again.");
      if (!token) return;
      var extraId = window.prompt("Page id, if this provider uses one. Leave blank if you do not have it.") || "";
      var username = window.prompt("Account name shown on the card, for example @yourbrand.") || "";
      SC.crmApi("social/" + encodeURIComponent(key) + "/connect", { method: "POST", body: {
        advanced: 1, access_token: token, page_id: extraId, account_username: username, account_name: username
      }}).then(function () {
        SC.state.socialCatalog = null;
        SC.toast("Saved. Use Test connection. The token is not shown again.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save", true); });
    },
    "social-ig-media": function () {
      SC.state.instagramMediaLoading = true;
      SC.state.instagramMediaError = "";
      SC.route();
      SC.crmApi("social/instagram/media").then(function (data) {
        SC.state.instagramMediaLoading = false;
        SC.state.instagramMediaLoaded = true;
        SC.state.instagramMedia = (data && (data.items || data.data)) || [];
        SC.state.instagramAccount = (data && data.account) || {};
        SC.state.instagramMediaError = "";
        var n = SC.state.instagramMedia.length;
        SC.state.instagramComments = SC.state.instagramComments || {};
        SC.state.instagramMedia.forEach(function (m) {
          if (m && m.id && Array.isArray(m.comments)) {
            SC.state.instagramComments[m.id] = m.comments;
            if (m.comments.length && !SC.state.instagramCommentMedia) SC.state.instagramCommentMedia = m.id;
          }
        });
        var commentCount = 0;
        Object.keys(SC.state.instagramComments).forEach(function (key) {
          commentCount += (SC.state.instagramComments[key] || []).length;
        });
        var made = ((data && data.leads) || []).filter(function (row) { return row && row.created; }).length;
        SC.toast(n
          ? ("Loaded " + n + " post" + (n === 1 ? "" : "s") + (commentCount ? (", " + commentCount + " comment" + (commentCount === 1 ? "" : "s")) : "") + (made ? (", " + made + " new lead" + (made === 1 ? "" : "s")) : ""))
          : "Instagram has no posts to show for this account.");
        SC.route();
      }).catch(function (err) {
        SC.state.instagramMediaLoading = false;
        SC.state.instagramMediaLoaded = true;
        SC.state.instagramMedia = [];
        SC.state.instagramMediaError = (err && err.message) || "Instagram media could not be loaded";
        SC.toast(SC.state.instagramMediaError, true);
        SC.route();
      });
    },
    "social-ig-comments": function (el) {
      var id = el.getAttribute("data-id");
      SC.state.instagramCommentsLoading = id;
      SC.state.instagramCommentsError = "";
      SC.state.instagramCommentMedia = id;
      SC.route();
      SC.crmApi("social/instagram/media/" + encodeURIComponent(id) + "/comments").then(function (data) {
        SC.state.instagramCommentsLoading = "";
        SC.state.instagramComments = SC.state.instagramComments || {};
        SC.state.instagramComments[id] = (data && data.items) || [];
        SC.state.instagramCommentMedia = id;
        var n = SC.state.instagramComments[id].length;
        var leads = (data && data.leads) || [];
        var made = leads.filter(function (row) { return row && row.created; }).length;
        if (!n && data && data.error) {
          SC.state.instagramCommentsError = data.error;
          SC.toast(data.error, true);
        } else {
          SC.toast(n
            ? ("Loaded " + n + " comment" + (n === 1 ? "" : "s") + (made ? (". " + made + " new lead" + (made === 1 ? "" : "s")) : ""))
            : "No comments on this post.");
        }
        SC.route();
      }).catch(function (err) {
        SC.state.instagramCommentsLoading = "";
        SC.state.instagramCommentsError = (err && err.message) || "Comments could not be loaded";
        SC.toast(SC.state.instagramCommentsError, true);
        SC.route();
      });
    },
    "social-ig-reply": function (el) {
      var mediaId = el.getAttribute("data-media");
      var commentId = el.getAttribute("data-id");
      var message = window.prompt("Reply to this Instagram comment.");
      if (!message) return;
      SC.crmApi("social/instagram/media/" + encodeURIComponent(mediaId) + "/comments", {
        method: "POST",
        body: { comment_id: commentId, message: message }
      }).then(function () {
        SC.toast("Reply sent.");
      }).catch(function (err) { SC.toast((err && err.message) || "Reply failed", true); });
    },
    "social-ig-hide": function (el) {
      var id = el.getAttribute("data-id");
      SC.crmApi("social/instagram/comments/" + encodeURIComponent(id) + "/hide", { method: "POST", body: {} }).then(function () {
        SC.toast("Comment hidden.");
      }).catch(function (err) { SC.toast((err && err.message) || "Hide failed", true); });
    },
    "social-ig-message": function () {
      var recipient = window.prompt("Instagram-scoped user id to message.");
      if (!recipient) return;
      var message = window.prompt("Message text.");
      if (!message) return;
      SC.crmApi("social/instagram/messages", { method: "POST", body: { recipient_id: recipient, message: message } }).then(function () {
        SC.toast("Message sent.");
      }).catch(function (err) { SC.toast((err && err.message) || "Message failed", true); });
    }
  };

  function socialPayload() {
    var boxes = document.querySelectorAll("[data-social-channel]");
    var channels = [];
    boxes.forEach(function (box) { if (box.checked) channels.push(box.getAttribute("data-social-channel")); });
    var captions = {};
    document.querySelectorAll("[data-social-caption]").forEach(function (input) {
      captions[input.getAttribute("data-social-caption")] = input.value;
    });
    return {
      channels: channels,
      caption: (document.getElementById("socialCaption") || {}).value || "",
      theme: (document.getElementById("socialTheme") || {}).value || "",
      template_name: (document.getElementById("socialTemplate") || {}).value || "",
      media_url: (document.getElementById("socialMedia") || {}).value || "",
      content_mode: (document.getElementById("socialMode") || {}).value || "same",
      captions: captions
    };
  }
  function socialSave(publish) {
    var h = SC.parseHash();
    var id = h.segs && h.segs[2];
    if (!id) return;
    var body = socialPayload();
    if (!body.channels.length) { SC.toast("Select a channel", true); return; }
    var path = "campaigns/" + encodeURIComponent(id) + (publish ? "/social-publish" : "/social-prepare");
    SC.crmApi(path, { method: "POST", body: body }).then(function (data) {
      SC.state.socialSnap = SC.state.socialSnap || {};
      var prev = SC.state.socialSnap[String(id)] || {};
      if (!data.providers && prev.providers) data.providers = prev.providers;
      SC.state.socialSnap[String(id)] = data;
      SC.toast(publish ? ("Status: " + ((data && data.overall) || "checked")) : "Links ready. Not published.");
      SC.route();
    }).catch(function (err) { SC.toast((err && err.message) || "Could not prepare the post", true); });
  }
  SC.socialCampaignPanel = function (campaign) {
    var id = String(campaign.id || "");
    SC.state.socialSnap = SC.state.socialSnap || {};
    if (!SC.state.socialSnap[id] && !SC.state._socialSnapLoad) {
      SC.state._socialSnapLoad = true;
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/social").then(function (data) {
        SC.state.socialSnap[id] = data || {};
        SC.state._socialSnapLoad = false;
        SC.route();
      }).catch(function () { SC.state._socialSnapLoad = false; });
    }
    var snap = SC.state.socialSnap[id] || {};
    var providers = (snap.providers && snap.providers.items) || [];
    var chosen = {};
    (snap.channels || []).forEach(function (ch) { chosen[ch.provider] = ch; });
    var checks = providers.map(function (p) {
      var on = chosen[p.key] ? " checked" : "";
      return '<label class="page-sub" style="display:flex;gap:8px;align-items:center;margin:4px 0"><input type="checkbox" data-social-channel="' + esc(p.key) + '"' + on + "> " +
        esc(p.label) + " · " + esc(p.status) + "</label>";
    }).join("");
    var rows = (snap.channels || []).map(function (ch) {
      return '<div class="card" style="margin-top:8px"><div class="card-b"><strong>' + esc(ch.label) + "</strong> " + SC.statusChip(ch.status) +
        '<div class="page-sub">Clicks ' + esc(ch.clicks || 0) + " · Leads " + esc(ch.leads || 0) + "</div>" +
        (ch.url ? '<div class="page-sub">' + esc(ch.url) + "</div>" : "") +
        (ch.error ? '<div class="page-sub">' + esc(ch.error) + "</div>" : "") +
        (ch.external_post_id ? '<div class="page-sub">Provider post ' + esc(ch.external_post_id) + "</div>" : "") +
        "</div></div>";
    }).join("");
    return '<div class="card"><div class="card-b form-grid">' +
      '<div class="field"><label>Template name</label><input class="input" id="socialTemplate" placeholder="Optional"></div>' +
      '<div class="field"><label>Theme</label><input class="input" id="socialTheme" placeholder="Shown on the lead form"></div>' +
      '<div class="field" style="grid-column:1/-1"><label>Caption</label><textarea class="input" id="socialCaption" rows="4" placeholder="The words that go with the tracking link"></textarea></div>' +
      '<div class="field"><label>Image URL</label><input class="input" id="socialMedia" placeholder="Only if the provider needs an image"></div>' +
      '<div class="field"><label>Caption mode</label><select class="select" id="socialMode"><option value="same">Same caption for every channel</option><option value="custom">Customize per channel</option></select></div>' +
      '<div class="field" style="grid-column:1/-1"><label>Channels</label>' + (checks || '<div class="page-sub">Loading channels…</div>') + "</div>" +
      "</div><div style=\"display:flex;gap:8px;flex-wrap:wrap;margin-top:12px\">" +
      '<button type="button" class="btn" data-action="social-prepare">Prepare links</button>' +
      '<button type="button" class="btn btn-primary" data-action="social-publish">Post</button>' +
      "</div><p class=\"page-sub\">Prepare saves the links and does not mark anything published. Post talks to a connected provider. A channel without a connection stays Connection Required.</p></div>" +
      rows;
  };
  function instagramPanel(p) {
    var media = SC.state.instagramMedia || [];
    var openId = SC.state.instagramCommentMedia || "";
    var loading = !!SC.state.instagramMediaLoading;
    var loaded = !!SC.state.instagramMediaLoaded;
    var err = SC.state.instagramMediaError || "";
    var errComments = SC.state.instagramCommentsError || "";
    var list;
    if (loading) {
      list = '<div class="page-sub">Loading posts from Instagram…</div>';
    } else if (err) {
      list = '<div class="page-sub">' + esc(err) + "</div>";
    } else if (media.length) {
      list = media.map(function (m) {
        var preview = m.thumbnail_url || (m.media_type === "IMAGE" ? m.media_url : "");
        var img = preview
          ? '<img src="' + esc(preview) + '" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;vertical-align:middle;margin-right:8px">'
          : "";
        var isOpen = String(openId) === String(m.id);
        var comments = (SC.state.instagramComments && SC.state.instagramComments[m.id]) || m.comments || [];
        var cLoading = SC.state.instagramCommentsLoading && String(SC.state.instagramCommentsLoading) === String(m.id);
        var commentsBlock = "";
        if (isOpen || comments.length || m.comments_error) {
          if (cLoading) commentsBlock = '<div class="page-sub">Loading comments…</div>';
          else if (m.comments_error) commentsBlock = '<div class="page-sub">' + esc(m.comments_error) + "</div>";
          else if (errComments && String(openId) === String(m.id) && !comments.length) commentsBlock = '<div class="page-sub">' + esc(errComments) + "</div>";
          else if (comments.length) {
            commentsBlock = comments.map(function (c) {
              return '<div class="page-sub">' + esc(c.username || "User") + ": " + esc(c.text || "") +
                ' <button type="button" class="btn btn-sm" data-action="social-ig-reply" data-media="' + esc(m.id) + '" data-id="' + esc(c.id) + '">Reply</button>' +
                ' <button type="button" class="btn btn-sm" data-action="social-ig-hide" data-id="' + esc(c.id) + '">Hide</button></div>';
            }).join("");
          } else commentsBlock = '<div class="page-sub">' + esc(errComments || "Instagram returned no comment text. If a comment is visible on the post, enable instagram_business_manage_comments in Meta, generate a new token, then click Save token.") + "</div>";
        }
        return '<div style="margin:8px 0"><div class="page-sub" style="display:flex;gap:8px;align-items:center">' + img +
          "<div><strong>" + esc(m.media_type || "MEDIA") + "</strong> " +
          esc((m.caption || "").slice(0, 80) || m.id) +
          (m.permalink ? ' · <a href="' + esc(m.permalink) + '" target="_blank" rel="noopener">Open</a>' : "") +
          ' <button type="button" class="btn btn-sm" data-action="social-ig-comments" data-id="' + esc(m.id) + '">' + (cLoading ? "Loading…" : ("Comments" + (m.comments_count || comments.length ? " (" + esc(m.comments_count || comments.length) + ")" : ""))) + "</button></div></div>" +
          commentsBlock + "</div>";
      }).join("");
    } else if (loaded) {
      list = '<div class="page-sub">Instagram returned no posts for this account. Feed posts and Reels appear here; Stories do not.</div>';
    } else {
      list = '<div class="page-sub">Click Load recent media to fetch posts for @' + esc(p.account_username || p.account_name || "this account") + ".</div>";
    }
    var perm = "";
    if (p.granted_scopes) perm = '<div class="page-sub">Token permissions: ' + esc(p.granted_scopes) + "</div>";
    if (p.status === "Connected" && p.granted_scopes && p.can_read_comments === false) {
      perm += '<div class="page-sub">This token cannot read comments. In Meta, enable instagram_business_manage_comments, generate a new token, then click Save token. Generating a token without that permission keeps this message.</div>';
    }
    return '<div style="margin-top:10px">' + perm +
      '<button type="button" class="btn btn-sm" data-action="social-ig-media"' + (loading ? " disabled" : "") + ">" + (loading ? "Loading…" : "Load recent media") + "</button> " +
      '<button type="button" class="btn btn-sm" data-action="social-ig-message">Send Instagram message</button>' +
      list + "</div>";
  }

  SC.socialHub = function () {
    if (!SC.state.socialCatalog && !SC.state.socialCatalogLoading && SC.crmApi) {
      SC.state.socialCatalogLoading = true;
      SC.crmApi("social/providers").then(function (data) {
        SC.state.socialCatalog = (data && data.items) || [];
        SC.state.socialCatalogLoading = false;
        SC.route();
      }).catch(function () {
        SC.state.socialCatalog = [];
        SC.state.socialCatalogLoading = false;
      });
    }
    var items = SC.state.socialCatalog;
    if (!items) return '<div class="card" style="margin-bottom:12px"><div class="card-b page-sub">Loading social and messaging connections…</div></div>';
    var cards = items.map(function (p) {
      var guide = SC.state.socialGuideKey === p.key && SC.state.socialGuide;
      var isIg = p.key === "instagram";
      var steps = guide ? "<ol>" + (guide.steps || []).map(function (s) { return "<li>" + esc(s) + "</li>"; }).join("") + "</ol>" +
        '<p class="page-sub">' + esc(SC.state.socialGuideMessage || (isIg
          ? "Instagram Login needs INSTAGRAM_APP_ID and INSTAGRAM_APP_SECRET. Paste an Instagram user token if Connect cannot redirect yet."
          : "Facebook login needs a Meta app id on the server. Paste the Page access token here.")) + "</p>" +
        '<div class="form-grid" style="margin-top:8px">' +
          '<div class="field" style="grid-column:1/-1"><label>Access token</label><input class="input" type="password" id="socialToken-' + esc(p.key) + '" autocomplete="off" placeholder="' + (isIg ? "Paste the Instagram user access token" : "Paste the Page access token from Meta") + '"></div>' +
          (isIg
            ? '<div class="field"><label>Instagram user id</label><input class="input" id="socialIgUser-' + esc(p.key) + '" placeholder="Optional Instagram user id"></div>'
            : '<div class="field"><label>Page id</label><input class="input" id="socialPage-' + esc(p.key) + '" placeholder="Facebook Page id"></div>') +
          '<div class="field"><label>Account name</label><input class="input" id="socialUser-' + esc(p.key) + '" placeholder="@yourbrand"></div>' +
        "</div>" +
        '<button type="button" class="btn btn-sm btn-primary" data-action="social-save-token" data-provider="' + esc(p.key) + '">Save token</button>' +
        '<p class="page-sub">' + esc(guide.notice || "") + "</p>" : "";
      return '<div class="card"><div class="card-b"><strong>' + esc(p.label) + "</strong> " + SC.statusChip(p.status) +
        '<div class="page-sub">' + esc(p.category) + (p.account_username ? " · " + esc(p.account_username) : "") + "</div>" +
        '<div class="page-sub">' + (p.badges || []).map(function (b) { return esc(b); }).join(" · ") + "</div>" +
        (p.last_error ? '<div class="page-sub">' + esc(p.last_error) + "</div>" : "") +
        (p.auth_mode === "instagram_login" ? '<div class="page-sub">Instagram Login' + (p.oauth_configured ? " · App id is configured on the server" : " · Set INSTAGRAM_APP_ID and INSTAGRAM_APP_SECRET") + "</div>" : "") +
        (p.webhook_verify_token ? '<div class="page-sub">Webhook verify token ' + esc(p.webhook_verify_token) + "</div>" : "") +
        (p.webhook_url ? '<div class="page-sub">Webhook ' + esc(p.webhook_url) + "</div>" : "") +
        '<div class="page-sub">' + (p.key === "instagram" ? "OAuth redirect URI to paste in Instagram Login: " : "") + esc(p.callback_url || "") + "</div>" +
        (p.key === "instagram" && p.status === "Connected" ? instagramPanel(p) : "") +
        '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">' +
        '<button type="button" class="btn btn-sm btn-primary" data-action="social-connect" data-provider="' + esc(p.key) + '">Connect</button>' +
        '<button type="button" class="btn btn-sm" data-action="social-test" data-provider="' + esc(p.key) + '">Test</button>' +
        '<button type="button" class="btn btn-sm" data-action="social-advanced" data-provider="' + esc(p.key) + '">Advanced setup</button>' +
        '<button type="button" class="btn btn-sm" data-action="social-disconnect" data-provider="' + esc(p.key) + '">Disconnect</button>' +
        "</div>" + steps + "</div></div>";
    }).join("");
    return '<div class="card" style="margin-bottom:12px"><div class="card-h">Social and messaging</div><div class="card-b page-sub">These are free provider APIs, not packages you buy inside this CRM. A channel can publish only after its own connection succeeds. External charges, review, and rate limits still depend on that provider.</div></div>' +
      '<div class="grid g-3" style="margin-bottom:14px">' + cards + "</div>";
  };

  if (typeof SC.handleAction === "function" && !SC._campaignActionsInstalled) {
    var prevAction = SC.handleAction;
    SC.handleAction = function (act, el) {
      if (SC.campaignActions && SC.campaignActions[act]) return SC.campaignActions[act](el);
      return prevAction.apply(this, arguments);
    };
    var prevResolve = SC.resolve;
    SC.resolve = function (h) {
      var s = h.segs || [];
      if (s[0] === "crm" && s[1] === "campaigns") {
        if (s[2] === "new") return SC.pages.crmCampaignWizard("new");
        if (s[2] === "templates") return SC.pages.crmCampaignTemplates();
        if (s[2] === "segments") return SC.pages.crmCampaignSegments();
        if (s[2] && h.q && h.q.wizard) return SC.pages.crmCampaignWizard(s[2]);
      }
      return prevResolve(h);
    };
    SC._campaignActionsInstalled = true;
  }

  document.body.addEventListener("change", function (e) {
    if (!e.target) return;
    if (e.target.id === "cmpChannel" || e.target.id === "cmpSource") {
      var d = currentDraft();
      if (!d) return;
      if (e.target.id === "cmpChannel") d.template_id = "";
      if (e.target.id === "cmpSource") d.conditions = [];
      SC.route();
    }
  });

  if ((location.hash || "").indexOf("/campaigns") >= 0 && typeof SC.route === "function") SC.route();
})();
