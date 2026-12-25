/* Universal CRM configuration UI — uses /api/v1/crm/settings/* without replacing Phase 3/5/6 pages. */
(function () {
  "use strict";
  window.SC = window.SC || {};

  SC.crmCatalog = SC.crmCatalog || null;

  SC.loadCrmCatalog = function (force) {
    if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) {
      return Promise.resolve(SC.crmCatalog || {});
    }
    if (SC.crmCatalog && !force) {
      return Promise.resolve(SC.crmCatalog);
    }
    return SC.crmApi("settings/catalog").then(function (data) {
      SC.crmCatalog = data || {};
      SC.applyCrmCatalogToRuntime(SC.crmCatalog);
      return SC.crmCatalog;
    }).catch(function () {
      return SC.crmCatalog || {};
    });
  };

  SC.applyCrmCatalogToRuntime = function (cat) {
    cat = cat || SC.crmCatalog || {};
    if (Array.isArray(cat.statuses) && cat.statuses.length) {
      var names = cat.statuses.filter(function (s) { return s.is_active != 0; }).map(function (s) { return s.name; });
      if (names.length) {
        SC.crmStages = names;
        SC.crmLeadStatuses = names;
      }
    }
    if (Array.isArray(cat.sources) && cat.sources.length) {
      SC.crmSourceNamesCache = cat.sources.filter(function (s) { return Number(s.is_active) !== 0; }).map(function (s) { return s.name; });
    }
    if (Array.isArray(cat.parameters) && cat.parameters.length) {
      var setup = typeof SC.ensureCrmSetup === "function" ? SC.ensureCrmSetup() : (SC.state.crmSetup = SC.state.crmSetup || {});
      setup.qualificationCriteria = cat.parameters.map(function (p) {
        return {
          key: p.param_key,
          label: p.label,
          weight: Number(p.weight || 10),
          mandatory: !!Number(p.required_for_qualification),
          question: p.question || p.label,
          type: p.param_type || "boolean"
        };
      });
      if (typeof SC.applyQualCriteriaToRuntime === "function") SC.applyQualCriteriaToRuntime();
    }
    if (Array.isArray(cat.scoring_bands) && cat.scoring_bands.length) {
      var setup2 = typeof SC.ensureCrmSetup === "function" ? SC.ensureCrmSetup() : {};
      setup2.scoring = setup2.scoring || {};
      cat.scoring_bands.forEach(function (b) {
        var k = String(b.band_key || "").toLowerCase();
        if (k === "hot") setup2.scoring.hot = Number(b.min_score || 81);
        if (k === "warm") setup2.scoring.warm = Number(b.min_score || 31);
        if (k === "cold") setup2.scoring.cold = Number(b.min_score || 0);
      });
    }
    var conv = cat.conversion || {};
    if (Array.isArray(conv.nurture_reasons) && conv.nurture_reasons.length) {
      SC.crmNurtureOutcomes = conv.nurture_reasons.slice();
    }
  };

  SC.crmSourceNames = function () {
    if (SC.crmSourceNamesCache && SC.crmSourceNamesCache.length) return SC.crmSourceNamesCache.slice();
    var src = ((SC.crmCatalog || {}).sources || []).filter(function (s) { return Number(s.is_active) !== 0; }).map(function (s) { return s.name; });
    return src.length ? src : ["Website", "LinkedIn", "WhatsApp", "Email", "Referral", "Existing Customer", "Trade Show", "Partner", "Manual Entry"];
  };

  SC.crmIndustryOptions = function () {
    var fields = ((SC.crmCatalog || {}).fields || []).filter(function (f) { return f.field_key === "industry"; });
    var opts = [];
    if (fields[0] && fields[0].options_json) {
      try { opts = typeof fields[0].options_json === "string" ? JSON.parse(fields[0].options_json) : fields[0].options_json; } catch (e) { opts = []; }
    }
    if (!Array.isArray(opts) || !opts.length) opts = ["Manufacturing", "Healthcare", "IT", "Retail", "Other"];
    return opts.map(function (o) { return typeof o === "string" ? o : (o.label || o.value); }).filter(Boolean);
  };

  SC.applySavedCrmView = function (name) {
    SC.state.crmSavedView = name || "All Leads";
    var views = ((SC.crmCatalog || {}).saved_views || []);
    var found = views.filter(function (v) { return v.name === name; })[0];
    if (!found) {
      SC.state.crmAdvFilter = null;
      SC.route();
      return;
    }
    var filters = found.filters_json || found.filters || {};
    if (typeof filters === "string") {
      try { filters = JSON.parse(filters || "{}"); } catch (e) { filters = {}; }
    }
    var cols = found.columns_json || found.columns;
    if (typeof cols === "string") {
      try { cols = JSON.parse(cols || "[]"); } catch (e) { cols = []; }
    }
    if (Array.isArray(cols) && cols.length) {
      try { localStorage.setItem("sc_crm_lead_cols", JSON.stringify(cols)); } catch (e) {}
    }
    SC.state.crmAdvFilter = filters;
    if (!filters || (!filters.conditions && !filters.groups) || (!SC.crmApi) || (SC.useMockJourney && SC.useMockJourney())) {
      SC.route();
      return;
    }
    SC.crmApi("leads/filter", { method: "POST", body: { filters: filters, sort: found.sort_json || {}, page_size: found.page_size || 200 } }).then(function (data) {
      window.SC_DATA.crmLeads = data.items || [];
      SC.state.loadedLists.crmLeads = true;
      SC.toast("View: " + name);
      SC.route();
    }).catch(function () { SC.route(); });
  };

  SC.crmCustomFields = function () {
    var fields = (SC.crmCatalog && SC.crmCatalog.fields) || [];
    return fields.filter(function (f) { return !Number(f.is_system) && Number(f.is_active) !== 0; });
  };

  SC.crmSystemFields = function () {
    var fields = (SC.crmCatalog && SC.crmCatalog.fields) || [];
    return fields.filter(function (f) { return Number(f.is_system) && Number(f.is_active) !== 0; });
  };

  SC.renderCrmFieldControl = function (field, value) {
    var key = SC.esc(field.field_key || field.param_key || field.key);
    var id = "cf_" + key;
    var type = String(field.field_type || field.param_type || "text");
    var label = field.label || key;
    var req = Number(field.is_required || field.required_for_qualification) ? " required" : "";
    var val = value == null ? "" : String(value);
    var opts = [];
    try { opts = typeof field.options_json === "string" ? JSON.parse(field.options_json || "[]") : (field.options || []); } catch (e) { opts = []; }
    if (!Array.isArray(opts)) opts = [];
    opts = opts.map(function (o) { return typeof o === "string" ? o : (o.label || o.value || ""); }).filter(Boolean);
    if (type === "textarea") {
      return '<div class="field full"><label>' + SC.esc(label) + "</label><textarea class=\"textarea\" id=\"" + id + "\" data-crm-field=\"" + key + "\" rows=\"3\"" + req + ">" + SC.esc(val) + "</textarea></div>";
    }
    if (type === "boolean") {
      return '<div class="field"><label><input type="checkbox" id="' + id + '" data-crm-field="' + key + '"' + (val && val !== "0" && val !== "false" ? " checked" : "") + "> " + SC.esc(label) + "</label></div>";
    }
    if (type === "dropdown") {
      var html = '<div class="field"><label>' + SC.esc(label) + '</label><select class="select" id="' + id + '" data-crm-field="' + key + '"' + req + ">";
      html += '<option value=""></option>';
      opts.forEach(function (o) {
        html += "<option" + (val === o ? " selected" : "") + ">" + SC.esc(o) + "</option>";
      });
      return html + "</select></div>";
    }
    if (type === "multi-select") {
      var selected = val ? val.split(",").map(function (s) { return s.trim(); }) : [];
      var html2 = '<div class="field full"><label>' + SC.esc(label) + "</label>";
      opts.forEach(function (o) {
        html2 += '<label style="display:block;margin:4px 0"><input type="checkbox" data-crm-field-multi="' + key + '" value="' + SC.esc(o) + '"' + (selected.indexOf(o) >= 0 ? " checked" : "") + "> " + SC.esc(o) + "</label>";
      });
      return html2 + "</div>";
    }
    var inputType = "text";
    if (type === "number" || type === "integer" || type === "currency" || type === "percentage") inputType = "number";
    if (type === "date") inputType = "date";
    if (type === "datetime") inputType = "datetime-local";
    if (type === "email") inputType = "email";
    if (type === "url") inputType = "url";
    if (type === "phone") inputType = "tel";
    return '<div class="field"><label>' + SC.esc(label) + '</label><input class="input" type="' + inputType + '" id="' + id + '" data-crm-field="' + key + '" value="' + SC.esc(val) + '"' + req + "></div>";
  };

  SC.collectCrmCustomFields = function () {
    var out = {};
    document.querySelectorAll("[data-crm-field]").forEach(function (el) {
      var k = el.getAttribute("data-crm-field");
      if (!k) return;
      out[k] = el.type === "checkbox" ? !!el.checked : (el.value || "");
    });
    var multis = {};
    document.querySelectorAll("[data-crm-field-multi]").forEach(function (el) {
      var k = el.getAttribute("data-crm-field-multi");
      if (!k) return;
      multis[k] = multis[k] || [];
      if (el.checked) multis[k].push(el.value);
    });
    Object.keys(multis).forEach(function (k) { out[k] = multis[k].join(", "); });
    return out;
  };

  SC.renderCrmCustomFieldSection = function (values) {
    var fields = SC.crmCustomFields();
    if (!fields.length) return "";
    values = values || {};
    return SC.sectionCard("Custom fields",
      fields.filter(function (f) { return Number(f.visible_detail) !== 0; }).map(function (f) {
        return SC.renderCrmFieldControl(f, values[f.field_key]);
      }).join("")
    );
  };

  function configTable(headers, rowsHtml, emptyText) {
    if (!rowsHtml) {
      return '<div class="empty-inline">' + SC.esc(emptyText || "No records yet. Defaults appear after the first save.") + "</div>";
    }
    return '<div class="table-wrap"><table class="data"><thead><tr>' +
      headers.map(function (h) { return "<th>" + h + "</th>"; }).join("") +
      "</tr></thead><tbody>" + rowsHtml + "</tbody></table></div>";
  }

  SC.pages.crmLeadManagementHub = function () {
    var items = [
      { id: "lead-fields", label: "Lead Fields", hint: "Field builder · types · visibility" },
      { id: "lead-parameters", label: "Lead Parameters", hint: "Budget, Authority, Need, Timeline, Fit…" },
      { id: "lead-statuses", label: "Lead Statuses", hint: "Names, colours, allowed next steps" },
      { id: "lead-sources", label: "Lead Sources", hint: "Add, disable, reorder (never delete in-use)" },
      { id: "qualification", label: "Qualification", hint: "Parameters, threshold, audit" },
      { id: "scoring-rules", label: "Lead Scoring", hint: "IF/THEN points and bands" },
      { id: "assignment", label: "Assignment Rules", hint: "Round robin, territory, workload" },
      { id: "duplicate-rules", label: "Duplicate Rules", hint: "Warn or block on email/phone/GST" },
      { id: "conversion-rules", label: "Conversion Rules", hint: "Lead → Account / Contact / Opportunity" },
      { id: "pipelines", label: "Pipelines", hint: "Stages, probability, transitions" },
      { id: "mandatory-fields", label: "Mandatory Fields", hint: "Required to enter a stage" },
      { id: "saved-views", label: "Saved Views", hint: "Filters, columns, visibility" }
    ];
    return SC.crumbs([{ href: "#crm/settings", label: "Setup" }, { href: "#crm/settings/lead-management", label: "Lead Management" }]) +
      SC.pageHead("Lead Management", "Configure how this company captures, qualifies and converts leads. Changes apply only to your company.") +
      '<div class="setup-grid"><div class="setup-col"><h3>Configure</h3>' +
      items.map(function (it) {
        return '<a class="setup-link" href="#crm/settings/' + it.id + '"><strong>' + SC.esc(it.label) + "</strong>" +
          '<span class="page-sub">' + SC.esc(it.hint) + "</span></a>";
      }).join("") + "</div></div>";
  };

  SC.pages.crmConfigEditor = function (resource, title, hint, columns, rowHtml, extraForm) {
    var cat = SC.crmCatalog;
    if (!cat && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.loadCrmCatalog().then(function () { SC.route(); });
      return SC.empty("Loading " + title + "…");
    }
    cat = cat || {};
    var map = {
      "lead-fields": "fields",
      "lead-parameters": "parameters",
      "lead-statuses": "statuses",
      "lead-sources": "sources",
      "scoring-rules": "scoring_rules",
      "scoring-bands": "scoring_bands",
      "duplicate-rules": "duplicate_rules",
      "conversion-rules": "conversion_rules",
      "mandatory-fields": "mandatory_fields",
      "saved-views": "saved_views"
    };
    var rows = cat[map[resource]] || [];
    var body = configTable(columns, rows.map(rowHtml).join(""), "No rows. Seeded defaults load on first visit to this page.");
    return SC.crumbs([
        { href: "#crm/settings", label: "Setup" },
        { href: "#crm/settings/lead-management", label: "Lead Management" },
        { href: "#crm/settings/" + resource, label: title }
      ]) +
      SC.pageHead(title, hint) +
      '<div class="card"><div class="card-b">' + (extraForm || "") + body +
      '<div style="margin-top:14px;display:flex;gap:8px">' +
      '<button class="btn btn-primary" data-action="crm-config-save" data-resource="' + resource + '">Save new</button>' +
      '<a class="btn" href="#crm/settings/lead-management">Back</a></div></div></div>';
  };

  SC.pages.crmSettingsLeadFields = function () {
    return SC.pages.crmConfigEditor(
      "lead-fields",
      "Lead Fields",
      "Create fields without code. System fields can be shown/hidden; custom fields appear on create, detail, filters and reports.",
      ["Key", "Label", "Type", "Required", "Filter", "List", "Active", ""],
      function (r) {
        return "<tr>" +
          "<td>" + SC.esc(r.field_key) + "</td><td>" + SC.esc(r.label) + "</td><td>" + SC.esc(r.field_type) + "</td>" +
          "<td>" + (Number(r.is_required) ? "Yes" : "") + "</td>" +
          "<td>" + (Number(r.is_filterable) ? "Yes" : "") + "</td>" +
          "<td>" + (Number(r.visible_list) ? "Yes" : "") + "</td>" +
          "<td>" + (Number(r.is_active) ? "Yes" : "No") + "</td>" +
          "<td>" + (Number(r.is_system) ? "" : '<button class="btn btn-sm" data-action="crm-config-disable" data-resource="lead-fields" data-id="' + r.id + '">Disable</button>') + "</td></tr>";
      },
      '<div class="form-grid">' +
        SC.field("Field Label", "cfgLabel", "") +
        SC.field("Field Key", "cfgKey", "") +
        SC.selectF("Type", "cfgType", ["text", "textarea", "number", "currency", "percentage", "date", "datetime", "boolean", "dropdown", "multi-select", "email", "phone", "url", "integer"], "text") +
        '<div class="field full"><label>Dropdown options (one per line)</label><textarea class="textarea" id="cfgOptions" rows="3"></textarea></div>' +
        '<div class="field"><label><input type="checkbox" id="cfgRequired"> Required</label></div>' +
        '<div class="field"><label><input type="checkbox" id="cfgFilterable" checked> Filterable</label></div>' +
        '<div class="field"><label><input type="checkbox" id="cfgList" checked> Visible in list</label></div>' +
        '<div class="field"><label><input type="checkbox" id="cfgSearch"> Searchable</label></div>' +
        SC.field("Display order", "cfgOrder", "10") +
      "</div>"
    );
  };

  SC.pages.crmSettingsLeadParameters = function () {
    return SC.pages.crmConfigEditor(
      "lead-parameters",
      "Lead Parameters",
      "Qualification dimensions for this company. They appear on the Qualify Lead form, scoring and reports.",
      ["Key", "Label", "Type", "Weight", "Required", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.param_key) + "</td><td>" + SC.esc(r.label) + "</td><td>" + SC.esc(r.param_type) + "</td><td>" + SC.esc(String(r.weight)) + "</td><td>" + (Number(r.required_for_qualification) ? "Yes" : "") + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="lead-parameters" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' +
        SC.field("Label", "cfgLabel", "") +
        SC.field("Key", "cfgKey", "") +
        SC.field("Question", "cfgQuestion", "") +
        SC.selectF("Type", "cfgType", ["boolean", "number", "dropdown", "text"], "boolean") +
        SC.field("Weight", "cfgWeight", "10") +
        '<div class="field"><label><input type="checkbox" id="cfgRequired"> Required for qualification</label></div>' +
      "</div>"
    );
  };

  SC.pages.crmSettingsLeadStatuses = function () {
    return SC.pages.crmConfigEditor(
      "lead-statuses",
      "Lead Statuses",
      "Do not hard-code transitions. Allowed next statuses are stored per status.",
      ["Key", "Name", "Terminal", "Next", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.status_key) + "</td><td>" + SC.esc(r.name) + "</td><td>" + (Number(r.is_terminal) ? "Yes" : "") + "</td><td>" + SC.esc(r.allowed_next_json || "") + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="lead-statuses" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Name", "cfgLabel", "") + SC.field("Key", "cfgKey", "") +
        '<div class="field"><label><input type="checkbox" id="cfgTerminal"> Terminal</label></div>' +
        SC.field("Allowed next (comma keys)", "cfgNext", "") + "</div>"
    );
  };

  SC.pages.crmSettingsLeadSources = function () {
    return SC.pages.crmConfigEditor(
      "lead-sources",
      "Lead Sources",
      "Sources already used by historical leads can only be disabled.",
      ["Code", "Name", "Group", "Active", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.code) + "</td><td>" + SC.esc(r.name) + "</td><td>" + SC.esc(r.channel_group || "") + "</td><td>" + (Number(r.is_active) ? "Yes" : "No") + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="lead-sources" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Name", "cfgLabel", "") + SC.field("Code", "cfgKey", "") + SC.field("Channel group", "cfgGroup", "") + "</div>"
    );
  };

  SC.pages.crmSettingsScoring = function () {
    var bands = ((SC.crmCatalog || {}).scoring_bands || []).map(function (b) {
      return SC.esc(b.label) + " " + b.min_score + "–" + b.max_score;
    }).join(" · ");
    return SC.pages.crmConfigEditor(
      "scoring-rules",
      "Lead Scoring",
      "Positive and negative points. History is append-only. Bands: " + (bands || "Cold 0–30 · Warm 31–60 · Qualified 61–80 · Hot 81–100"),
      ["Rule", "Points", "Active", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.name) + "</td><td>" + SC.esc(String(r.points)) + "</td><td>" + (Number(r.is_active) ? "Yes" : "") + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="scoring-rules" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Name", "cfgLabel", "") + SC.field("Points (use negative to subtract)", "cfgPoints", "10") +
        SC.field("Field", "cfgField", "qualification.budget") +
        SC.selectF("Operator", "cfgOp", ["is_true", "is_false", "equals", ">=", "older_than_days"], "is_true") +
        SC.field("Value", "cfgValue", "") + "</div>"
    );
  };

  SC.pages.crmSettingsDuplicates = function () {
    return SC.pages.crmConfigEditor(
      "duplicate-rules",
      "Duplicate Rules",
      "Actions: warn, block, allow with reason. Duplicates are never created silently.",
      ["Name", "Match on", "Action", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.name) + "</td><td>" + SC.esc(r.match_on) + "</td><td>" + SC.esc(r.action) + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="duplicate-rules" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Name", "cfgLabel", "") +
        SC.selectF("Match on", "cfgMatch", ["email", "phone", "company_contact", "domain", "gstin"], "email") +
        SC.selectF("Action", "cfgAction", ["warn", "block", "allow_with_reason", "open_existing", "merge"], "warn") + "</div>"
    );
  };

  SC.pages.crmSettingsConversion = function () {
    var rows = ((SC.crmCatalog || {}).conversion_rules) || [];
    var r = rows[0] || {};
    var s = (SC.crmCatalog && SC.crmCatalog.conversion) || {};
    try {
      var parsed = typeof r.settings_json === "string" ? JSON.parse(r.settings_json || "{}") : (r.settings || {});
      if (parsed && typeof parsed === "object") s = Object.assign({}, s, parsed);
    } catch (e) {}
    var lost = (s.lost_reasons || []).join("\n");
    var nurture = (s.nurture_reasons || []).join("\n");
    return SC.crumbs([
        { href: "#crm/settings", label: "Setup" },
        { href: "#crm/settings/lead-management", label: "Lead Management" },
        { href: "#crm/settings/conversion-rules", label: "Conversion" }
      ]) +
      SC.pageHead("Conversion Rules", "Qualified Lead → Account → Contact → Opportunity. The lead row is kept.") +
      '<div class="card"><div class="card-b"><div class="form-grid">' +
        '<div class="field full"><label><input type="checkbox" id="cfgRequireQual"' + (s.require_qualified !== false ? " checked" : "") + "> Require Qualified before creating an opportunity</label></div>" +
        '<div class="field full"><label><input type="checkbox" id="cfgDedupeAcct"' + (s.dedupe_account !== false ? " checked" : "") + "> Reuse existing account when matched</label></div>" +
        '<div class="field full"><label><input type="checkbox" id="cfgDedupeContact"' + (s.dedupe_contact !== false ? " checked" : "") + "> Reuse existing contact when matched</label></div>" +
        '<div class="field full"><label><input type="checkbox" id="cfgKeepLead" checked disabled> Keep lead history (always on)</label></div>' +
        '<div class="field full"><label>Lost reasons (one per line)</label><textarea class="textarea" id="cfgLostReasons" rows="4">' + SC.esc(lost) + "</textarea></div>" +
        '<div class="field full"><label>Nurture reasons (one per line)</label><textarea class="textarea" id="cfgNurtureReasons" rows="4">' + SC.esc(nurture) + "</textarea></div>" +
      '</div><div style="margin-top:14px"><button class="btn btn-primary" data-action="crm-config-save-conversion" data-id="' + (r.id || "") + '">Save</button> ' +
      '<a class="btn" href="#crm/settings/lead-management">Back</a></div></div></div>';
  };

  SC.pages.crmSettingsPipelines = function () {
    var pipes = ((SC.crmCatalog || {}).pipelines) || [];
    var html = pipes.map(function (p) {
      var stages = (p.stages || []).map(function (s) {
        return SC.esc(s.name) + " (" + s.probability + "%)";
      }).join(" → ");
      return '<div class="card" style="margin-bottom:12px"><div class="card-h">' + SC.esc(p.name) + (Number(p.is_default) ? " · Default" : "") + "</div>" +
        '<div class="card-b"><p class="page-sub">' + SC.esc(stages) + "</p></div></div>";
    }).join("");
    return SC.crumbs([
        { href: "#crm/settings", label: "Setup" },
        { href: "#crm/settings/lead-management", label: "Lead Management" },
        { href: "#crm/settings/pipelines", label: "Pipelines" }
      ]) +
      SC.pageHead("Pipelines", "Default pipeline matches existing CRM opportunity stages so current deals keep working. Add stages below to customise.") +
      html +
      '<div class="card"><div class="card-b"><div class="form-grid">' +
        SC.field("Pipeline name", "cfgLabel", "Default CRM Pipeline") +
        SC.field("Code", "cfgKey", "default_crm") +
        '<div class="field full"><label>Stages (one per line: Name | probability | readiness)</label>' +
        '<p class="page-sub" style="margin:4px 0 8px">Readiness is optional: in_progress, evaluating, or sales_ready. Decision should be sales_ready so Send to Sales appears only then.</p>' +
        '<textarea class="textarea" id="cfgStages" rows="10">Qualification | 20 | in_progress\nDiscovery | 30 | in_progress\nDemo | 40 | evaluating\nEvaluation | 50 | evaluating\nProposal Requested | 60 | evaluating\nNegotiation | 75 | evaluating\nDecision | 90 | sales_ready\nWon | 100\nLost | 0</textarea></div>' +
        '<div class="field"><label><input type="checkbox" id="cfgDefault" checked> Default pipeline</label></div>' +
      '</div><div style="margin-top:14px"><button class="btn btn-primary" data-action="crm-config-save-pipeline">Save pipeline</button> ' +
      '<a class="btn" href="#crm/settings/lead-management">Back</a></div></div></div>';
  };

  SC.pages.crmSettingsMandatory = function () {
    return SC.pages.crmConfigEditor(
      "mandatory-fields",
      "Mandatory Fields",
      "Block opportunity stage moves until these fields are filled.",
      ["Stage", "Field", "Label", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.stage_key) + "</td><td>" + SC.esc(r.field_key) + "</td><td>" + SC.esc(r.label || "") + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="mandatory-fields" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Stage key", "cfgStage", "proposal_requested") + SC.field("Field key", "cfgKey", "expected_value") + SC.field("Label", "cfgLabel", "Opportunity value") + "</div>"
    );
  };

  SC.pages.crmSettingsSavedViews = function () {
    return SC.pages.crmConfigEditor(
      "saved-views",
      "Saved Views",
      "Private / team / department / company visibility. Filters are reused on the Leads list.",
      ["Name", "Visibility", ""],
      function (r) {
        return "<tr><td>" + SC.esc(r.name) + "</td><td>" + SC.esc(r.visibility) + "</td>" +
          '<td><button class="btn btn-sm" data-action="crm-config-disable" data-resource="saved-views" data-id="' + r.id + '">Disable</button></td></tr>';
      },
      '<div class="form-grid">' + SC.field("Name", "cfgLabel", "") +
        SC.selectF("Visibility", "cfgVis", ["private", "team", "department", "company"], "private") + "</div>"
    );
  };

  SC.pages.crmAdvancedFilterDrawer = function () {
    var fields = ((SC.crmCatalog && SC.crmCatalog.fields) || []).filter(function (f) { return Number(f.is_filterable) && Number(f.is_active) !== 0; });
    if (!fields.length) {
      fields = [
        { field_key: "status", label: "Status", field_type: "dropdown" },
        { field_key: "source", label: "Source", field_type: "dropdown" },
        { field_key: "score", label: "Score", field_type: "integer" },
        { field_key: "estimated_value", label: "Budget", field_type: "currency" },
        { field_key: "industry", label: "Industry", field_type: "dropdown" }
      ];
    }
    var opsFor = function (type) {
      type = String(type || "text");
      if (type === "number" || type === "integer" || type === "currency" || type === "percentage") {
        return ["=", "!=", ">", ">=", "<", "<=", "between"];
      }
      if (type === "date" || type === "datetime") {
        return ["today", "yesterday", "this week", "this month", "before", "after", "between"];
      }
      if (type === "dropdown" || type === "multi-select") {
        return ["equals", "not equals", "in", "not in"];
      }
      if (type === "boolean") {
        return ["is true", "is false"];
      }
      return ["equals", "contains", "starts with", "ends with", "is empty", "is not empty"];
    };
    var ops = [];
    fields.forEach(function (f) {
      opsFor(f.field_type).forEach(function (o) { if (ops.indexOf(o) < 0) ops.push(o); });
    });
    var rows = "";
    for (var i = 0; i < 4; i++) {
      rows += '<div class="form-grid" data-filter-row style="margin-bottom:8px">' +
        '<div class="field"><label>Field</label><select class="select" data-ff-field>' +
        fields.map(function (f) { return "<option value=\"" + SC.esc(f.field_key) + "\">" + SC.esc(f.label) + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Operator</label><select class="select" data-ff-op>' +
        ops.map(function (o) { return "<option>" + o + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Value</label><input class="input" data-ff-value></div></div>';
    }
    return '<p class="page-sub">Combine conditions with AND or OR. Nested groups: same-field repeats are treated as an OR group when Logic is AND.</p>' + rows +
      '<div class="field"><label>Logic</label><select class="select" id="ffLogic"><option>AND</option><option>OR</option></select></div>' +
      SC.field("Save view as", "ffViewName", "") +
      '<div style="margin-top:12px;display:flex;gap:8px">' +
      '<button class="btn btn-primary" data-action="crm-apply-adv-filter">Apply</button>' +
      '<button class="btn" data-action="crm-save-adv-view">Save view</button></div>';
  };
})();
