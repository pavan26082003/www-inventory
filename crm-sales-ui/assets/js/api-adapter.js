/* Connect approved Sales UI to /api/v1/sales without changing layout or theme. */
window.SC = window.SC || {};

SC.apiBase = function () {
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.apiBase) return String(SALES_BOOTSTRAP.apiBase).replace(/\/?$/, "/");
  return (document.querySelector("base") ? "" : "") + (window.location.pathname.indexOf("/sales") >= 0
    ? (window.location.origin + window.location.pathname.replace(/\/sales.*/, "/index.php/api/v1/sales/"))
    : "/index.php/api/v1/sales/");
};

SC.crmApiBase = function () {
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.crmApiBase) return String(SALES_BOOTSTRAP.crmApiBase).replace(/\/?$/, "/");
  return SC.apiBase().replace(/\/api\/v1\/sales\/?$/, "/api/v1/crm/");
};

SC.homeApiBase = function () {
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.homeApiBase) return String(SALES_BOOTSTRAP.homeApiBase).replace(/\/?$/, "/");
  return SC.apiBase().replace(/\/api\/v1\/sales\/?$/, "/api/v1/home/");
};

SC.homeApi = function (path, options) {
  options = options || {};
  var headers = Object.assign({ Accept: "application/json" }, options.headers || {});
  if (options.body && typeof options.body === "object" && !(options.body instanceof FormData)) {
    headers["Content-Type"] = "application/json";
    options.body = JSON.stringify(options.body);
  }
  return fetch(SC.homeApiBase() + String(path).replace(/^\//, ""), Object.assign({ credentials: "same-origin" }, options, { headers: headers }))
    .then(function (res) {
      return res.text().then(function (text) {
        var json = null;
        if (text) {
          try { json = JSON.parse(text); }
          catch (e) {
            if (res.status === 401) throw new Error("Please sign in via eFactor (/home or /sales/admin) to load live Home data.");
            throw new Error("Home API did not return a valid response.");
          }
        }
        if (!json) {
          if (res.status === 401) throw new Error("Please sign in via eFactor (/home or /sales/admin) to load live Home data.");
          throw new Error("Unable to reach Home. Open from eFactor and try again.");
        }
        if (res.status === 401) throw new Error(json.message || "Please sign in via eFactor to load live Home data.");
        if (res.status === 403) throw new Error(json.message || "Not allowed.");
        if (json.success === false) throw new Error(json.message || "Request failed.");
        return json.data;
      });
    });
};

SC.crmApi = function (path, options) {
  options = options || {};
  var headers = Object.assign({ Accept: "application/json" }, options.headers || {});
  if (options.body && typeof options.body === "object" && !(options.body instanceof FormData)) {
    headers["Content-Type"] = "application/json";
    options.body = JSON.stringify(options.body);
  }
  return fetch(SC.crmApiBase() + String(path).replace(/^\//, ""), Object.assign({ credentials: "same-origin" }, options, { headers: headers }))
    .then(function (res) {
      return res.text().then(function (text) {
        if (res.status === 404) {
          var missing = new Error("APIs not found");
          missing.status = 404;
          throw missing;
        }
        var json = null;
        if (text) {
          try { json = JSON.parse(text); }
          catch (e) {
            if (res.status === 401) throw new Error("Please sign in via eFactor (/sales/admin) to save and load live data.");
            throw new Error("CRM API did not return a valid response.");
          }
        }
        if (!json) {
          if (res.status === 401) throw new Error("Please sign in via eFactor (/sales/admin) to save and load live data.");
          throw new Error("Unable to reach CRM. Open from eFactor (/sales/admin) and try again.");
        }
        if (res.status === 401) throw new Error(json.message || "Please sign in via eFactor (/sales/admin) to save and load live data.");
        if (res.status === 403) throw new Error(json.message || "Not allowed.");
        if (json.success === false) {
          var crmFail = new Error(json.message || "Request failed.");
          crmFail.data = json.data || json;
          throw crmFail;
        }
        return json.data;
      });
    });
};

SC.api = function (path, options) {
  options = options || {};
  var headers = Object.assign({ Accept: "application/json" }, options.headers || {});
  if (options.body && typeof options.body === "object" && !(options.body instanceof FormData)) {
    headers["Content-Type"] = "application/json";
    options.body = JSON.stringify(options.body);
  }
  return fetch(SC.apiBase() + String(path).replace(/^\//, ""), Object.assign({ credentials: "same-origin" }, options, { headers: headers }))
    .then(function (res) {
      return res.text().then(function (text) {
        var json = null;
        if (text) {
          try { json = JSON.parse(text); }
          catch (e) {
            if (res.status === 401) throw new Error("Please sign in via eFactor (/sales/admin) to save and load live data.");
            throw new Error("Sales API did not return a valid response.");
          }
        }
        if (!json) {
          if (res.status === 401) throw new Error("Please sign in via eFactor (/sales/admin) to save and load live data.");
          throw new Error("Unable to reach Sales. Open Sales from eFactor (/sales/admin) and try again.");
        }
        if (res.status === 401) throw new Error(json.message || "Please sign in via eFactor (/sales/admin) to save and load live data.");
        if (res.status === 403) throw new Error(json.message || "Not allowed.");
        if (json.success === false) throw new Error(json.message || "Request failed.");
        return json.data;
      });
    });
};

SC.mergeCatalog = function (data) {
  if (!data || typeof data !== "object") return;
  ["owners", "products", "salesTypes", "priceBooks"].forEach(function (key) {
    if (Array.isArray(data[key]) && data[key].length) window.SC_DATA[key] = data[key];
  });
  if (data.settings && typeof data.settings === "object") {
    SC.state = SC.state || {};
    SC.state.salesSettingsDb = data.settings;
    SC.state.salesSettingsLoaded = true;
    if (typeof SC.applySalesSettings === "function") SC.applySalesSettings(data.settings);
  }
  // Never replace ERP-assigned roles with demo catalog roles in production shell.
  if (!(window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.assigned_roles && SALES_BOOTSTRAP.assigned_roles.length)
      && Array.isArray(data.roles) && data.roles.length) {
    window.SC_DATA.roles = data.roles;
  }
  if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user) {
    var u = SALES_BOOTSTRAP.user;
    var av = document.querySelector(".user-chip .avatar") || document.querySelector(".avatar");
    if (av) {
      if (u.photo) {
        av.innerHTML = '<img src="' + String(u.photo).replace(/"/g, "") + '" alt="">';
      } else if (u.initials) {
        av.textContent = u.initials;
      }
      av.setAttribute("title", u.name || "");
    }
    var nameEl = document.querySelector(".user-chip-copy strong");
    if (nameEl && u.name) nameEl.textContent = u.name;
    var roleEl = document.querySelector(".user-chip-copy small");
    if (roleEl && (u.role || SALES_BOOTSTRAP.role_name)) {
      roleEl.textContent = u.role || SALES_BOOTSTRAP.role_name;
    }
    var roleSel = document.getElementById("roleSelect");
    if (roleSel) {
      var assigned = SALES_BOOTSTRAP.assigned_roles || [];
      if (assigned.length) {
        roleSel.innerHTML = assigned.map(function (r) {
          var name = String(r.role_name || "").replace(/</g, "");
          var key = String(r.role_key || "").replace(/"/g, "");
          var sel = name === String(SALES_BOOTSTRAP.role_name || u.role || "") ? " selected" : "";
          return '<option value="' + name + '" data-role-key="' + key + '"' + sel + ">" + name + "</option>";
        }).join("");
        roleSel.disabled = assigned.length <= 1;
      } else if (u.role) {
        roleSel.innerHTML = "<option>" + String(u.role).replace(/</g, "") + "</option>";
        roleSel.disabled = true;
      }
      roleSel.title = "Assigned Sales role(s) from ERP";
      if (SC.state) SC.state.role = SALES_BOOTSTRAP.role_name || u.role;
      if (Array.isArray(SALES_BOOTSTRAP.permissions) && SC.state) SC.state.permissions = SALES_BOOTSTRAP.permissions;
    }
  }
};

SC.hydrateFromApi = function () {
  if (!window.SC_DATA) return Promise.resolve();
  return SC.api("bootstrap").then(function (data) {
    SC.mergeCatalog(data);
    if (data && data.hrms && data.hrms.available === false && window.SC.toast) {
      SC.toast(data.hrms.message || "HRMS directory is temporarily unavailable.");
    }
    return data;
  }).catch(function (err) {
    if (window.SC && SC.toast) SC.toast((err && err.message) ? err.message : "Sign in via /sales/admin to load Sales from the database.");
    return null;
  });
};

SC.extractItems = function (data) {
  if (Array.isArray(data)) return data;
  if (data && Array.isArray(data.items)) return data.items;
  return [];
};

/** CRM lists come from /api/v1/crm only. Missing APIs stay empty. */
SC.applyCrmDemoSeedsIfNeeded = function () {
  return;
};

SC.markApiResult = function (key, err) {
  SC.state = SC.state || {};
  SC.state.apiErrors = SC.state.apiErrors || {};
  if (!err) {
    delete SC.state.apiErrors[key];
    return;
  }
  var missing = !!(err.status === 404 || /not found/i.test(String(err.message || "")));
  var message = missing ? "APIs not found" : (err.message || "APIs not found");
  if (key && window.SC_DATA && Object.prototype.hasOwnProperty.call(window.SC_DATA, key)) window.SC_DATA[key] = [];
  SC.state.apiErrors[key] = message;
  if (SC.toast) SC.toast(message, true);
};

SC.upsertItem = function (key, row) {
  if (!row || !window.SC_DATA || !key) return;
  window.SC_DATA[key] = window.SC_DATA[key] || [];
  var i = window.SC_DATA[key].findIndex(function (x) {
    return String(x.id) === String(row.id) || (x.numeric_id != null && row.numeric_id != null && String(x.numeric_id) === String(row.numeric_id));
  });
  if (i >= 0) window.SC_DATA[key][i] = Object.assign({}, window.SC_DATA[key][i], row);
  else window.SC_DATA[key].unshift(row);
};

SC.invalidateList = function (key) {
  if (!SC.state) return;
  SC.state.loadedLists = SC.state.loadedLists || {};
  if (key) SC.state.loadedLists[key] = false;
};

SC.pageListMap = {
  inquiries: [{ key: "inquiries", path: "inquiries?per_page=200&origin_module=sales" }],
  leads: [{ key: "crmLeads", path: "leads?per_page=200&origin_module=crm" }],
  dashboard: [
    { key: "customers", path: "customers?per_page=200" },
    { key: "quotes", path: "quotations?per_page=200" },
    { key: "orders", path: "orders?per_page=200" },
    { key: "invoices", path: "invoices?per_page=200" },
    { key: "payments", path: "payments?per_page=200" }
  ],
  opportunities: [
    { key: "opportunities", path: "opportunities?per_page=200" },
    { key: "customers", path: "customers?per_page=200" }
  ],
  pipeline: [
    { key: "opportunities", path: "opportunities?per_page=200" },
    { key: "customers", path: "customers?per_page=200" }
  ],
  proformas: [
    { key: "proformas", path: "proformas?per_page=200" },
    { key: "quotes", path: "quotations?per_page=200" }
  ],
  quotations: [
    { key: "quotes", path: "quotations?per_page=200" },
    { key: "opportunities", path: "opportunities?per_page=200" },
    { key: "customers", path: "customers?per_page=200" },
    { key: "products", path: "products?per_page=200", keepIfEmpty: true },
    { key: "priceBooks", path: "price-books?per_page=200", keepIfEmpty: true }
  ],
  email: [
    { key: "quotes", path: "quotations?per_page=200" },
    { key: "opportunities", path: "opportunities?per_page=200" },
    { key: "customers", path: "customers?per_page=200" },
    { key: "products", path: "products?per_page=200", keepIfEmpty: true },
    { key: "priceBooks", path: "price-books?per_page=200", keepIfEmpty: true },
    { key: "inquiries", path: "inquiries?per_page=200" },
    { key: "orders", path: "orders?per_page=200" },
    { key: "proformas", path: "proformas?per_page=200" },
    { key: "deliveries", path: "deliveries?per_page=200" },
    { key: "invoices", path: "invoices?per_page=200" }
  ],
  customers: [{ key: "customers", path: "customers?per_page=200&origin_module=sales" }],
  orders: [
    { key: "orders", path: "orders?per_page=200" },
    { key: "customers", path: "customers?per_page=200" },
    { key: "quotes", path: "quotations?per_page=200" }
  ],
  invoices: [
    { key: "invoices", path: "invoices?per_page=200" },
    { key: "customers", path: "customers?per_page=200" }
  ],
  payments: [
    { key: "payments", path: "payments?per_page=200" },
    { key: "customers", path: "customers?per_page=200" }
  ],
  deliveries: [{ key: "deliveries", path: "deliveries?per_page=200" }],
  returns: [{ key: "returns", path: "returns?per_page=200" }],
  activities: [{ key: "activities", path: "activities?per_page=200" }],
  support: [{ key: "tickets", path: "support?per_page=200" }],
  products: [{ key: "products", path: "products?per_page=200", keepIfEmpty: true }],
  "price-books": [{ key: "priceBooks", path: "price-books?per_page=200", keepIfEmpty: true }],
  targets: [{ key: "targets", path: "targets?per_page=200", keepIfEmpty: true }],
  performance: [{ key: "performance", path: "performance?per_page=200", keepIfEmpty: true }],
  forecasts: [{ key: "forecasts", path: "forecasts?per_page=200", keepIfEmpty: true }],
  approvals: [{ key: "approvals", path: "approvals?per_page=200" }],
  reports: [
    { key: "inquiries", path: "inquiries?per_page=200" },
    { key: "opportunities", path: "opportunities?per_page=200" },
    { key: "quotes", path: "quotations?per_page=200" },
    { key: "customers", path: "customers?per_page=200" },
    { key: "orders", path: "orders?per_page=200" },
    { key: "invoices", path: "invoices?per_page=200" },
    { key: "payments", path: "payments?per_page=200" }
  ]
};

SC.pageRecordMap = {
  inquiries: { path: "inquiries", key: "inquiries" },
  opportunities: { path: "opportunities", key: "opportunities" },
  quotations: { path: "quotations", key: "quotes" },
  proformas: { path: "proformas", key: "proformas" },
  customers: { path: "customers", key: "customers" },
  orders: { path: "orders", key: "orders" },
  invoices: { path: "invoices", key: "invoices" },
  products: { path: "products", key: "products" },
  returns: { path: "returns", key: "returns" },
  support: { path: "support", key: "tickets" }
};

SC.ensurePageData = function (h) {
  if (!h || !window.SC_DATA || !SC.api) return;
  SC.state = SC.state || {};
  SC.state.loadedLists = SC.state.loadedLists || {};
  var mod = h.module || (h.segs && h.segs[0]) || "sales";
  var page = h.segs && h.segs[1] ? h.segs[1] : "dashboard";
  var id = h.segs && h.segs[2] ? h.segs[2] : "";
  var pending = [];

  function loadList(key, path, onErrEmpty) {
    if (key === "crmLeads" && SC.state.loadedLists[key]) {
      var held = window.SC_DATA.crmLeads || [];
      var sample = held[0];
      if (sample && sample.contact == null && (sample.name != null || sample.company_name != null)) {
        SC.state.loadedLists[key] = false;
      }
    }
    if (SC.state.loadedLists[key]) return;
    var useCrm = (key === "crmLeads" || key === "crmAccounts" || key === "crmContacts" || key === "activities") && typeof SC.crmApi === "function";
    if (!useCrm && SC.useMockJourney && SC.useMockJourney() && window.SC_DATA[key] && SC_DATA[key].length) {
      SC.state.loadedLists[key] = true;
      return;
    }
    var fetcher = useCrm ? SC.crmApi : SC.api;
    var crmPath = path;
    if (key === "crmLeads") crmPath = "leads";
    if (key === "crmAccounts") crmPath = "accounts";
    if (key === "crmContacts") crmPath = "contacts";
    if (key === "activities" && useCrm) crmPath = "activities";
    pending.push(fetcher(useCrm ? crmPath : path).then(function (data) {
      window.SC_DATA[key] = SC.extractItems(data);
      if (typeof SC.markApiResult === "function") SC.markApiResult(key, null);
      SC.state.loadedLists[key] = true;
    }).catch(function (err) {
      if (useCrm || onErrEmpty || (err && err.status === 404)) window.SC_DATA[key] = [];
      if (typeof SC.markApiResult === "function") SC.markApiResult(key, err || new Error("APIs not found"));
      SC.state.loadedLists[key] = true;
    }));
  }

  if (mod === "home") {
    // Live unified dashboard from /api/v1/home — do not reuse Sales dashboard state.
    if (!SC.state.loadedLists.homeDashboard) {
      SC.state.homeDashboardPending = true;
      SC.state.homeDashboardError = null;
      var homeFetcher = typeof SC.homeApi === "function" ? SC.homeApi : SC.api;
      pending.push(homeFetcher("dashboard").then(function (data) {
        SC.state.homeDashboard = data || {};
        SC.state.homeDashboardPending = false;
        SC.state.homeDashboardError = null;
        SC.state.loadedLists.homeDashboard = true;
        if (data && Array.isArray(data.sources) && data.sources.length) {
          window.SC_DATA.crmSources = data.sources;
        }
      }).catch(function (err) {
        SC.state.homeDashboardPending = false;
        SC.state.homeDashboardError = (err && err.message) || "Failed to load Home dashboard.";
        SC.state.loadedLists.homeDashboard = true;
        if (SC.toast && err && err.message) SC.toast(err.message, true);
      }));
    }
  }

  if (mod === "crm") {
    // Mock-off: drop catalog seed arrays before live hydrate (never show mock on API failure)
    if (!SC.state._crmLiveCleared && window.SC_DATA) {
      SC.state._crmLiveCleared = true;
      if (!SC.state.loadedLists.crmLeads) SC_DATA.crmLeads = [];
      if (!SC.state.loadedLists.crmAccounts) SC_DATA.crmAccounts = [];
      if (!SC.state.loadedLists.crmContacts) SC_DATA.crmContacts = [];
      if (!SC.state.loadedLists.crmOpportunities) SC_DATA.crmOpportunities = [];
      if (!SC.state.loadedLists.crmHandoffs) SC_DATA.crmHandoffs = [];
      if (!SC.state.loadedLists.activities) SC_DATA.activities = [];
      if (!SC.state.loadedLists.crmCampaigns) SC_DATA.crmCampaigns = [];
      if (!SC.state.loadedLists.crmSources) SC_DATA.crmSources = [];
    }
    if (page === "dashboard" || page === "leads" || page === "sources") {
      loadList("crmLeads", "leads?per_page=200&origin_module=crm", true);
    }
    if (page === "leads" && h.segs && h.segs[2] === "new") {
      loadList("products", "products?per_page=200", false);
    }
    if (page === "accounts" || (page === "dashboard" && typeof SC.hasPerm === "function" && (SC.hasPerm("crm.accounts") || SC.hasPerm("accounts.view")))) {
      loadList("crmAccounts", "accounts?per_page=200&origin_module=crm", true);
    }
    if (page === "contacts") loadList("crmContacts", "contacts?per_page=200", true);
    if (page === "activities") loadList("activities", "activities?per_page=200", true);
    if (page === "customer-360") {
      loadList("crmAccounts", "accounts?per_page=200&origin_module=crm", true);
      if (!SC.state.loadedLists.crmOpportunities && SC.crmApi) {
        pending.push(SC.crmApi("opportunities").then(function (data) {
          window.SC_DATA.crmOpportunities = SC.extractItems(data);
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmOpportunities", null);
          SC.state.loadedLists.crmOpportunities = true;
        }).catch(function (err) {
          window.SC_DATA.crmOpportunities = [];
          SC.state.loadedLists.crmOpportunities = true;
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmOpportunities", err || new Error("APIs not found"));
        }));
      }
      // Live 360 payload for selected account/lead
      var c360q = (h.q && (h.q.account || h.q.lead)) || "";
      if (SC.crmApi && (c360q || id)) {
        var c360Key = "c360:" + (c360q || id || "list");
        SC.state.hydratedRecords = SC.state.hydratedRecords || {};
        if (!SC.state.hydratedRecords[c360Key]) {
          SC.state.hydratedRecords[c360Key] = "pending";
          var c360Path = h.q && h.q.lead
            ? ("customer-360/lead/" + encodeURIComponent(h.q.lead))
            : (h.q && h.q.account
              ? ("customer-360/" + encodeURIComponent(h.q.account))
              : "customer-360");
          pending.push(SC.crmApi(c360Path).then(function (data) {
            SC.state.hydratedRecords[c360Key] = true;
            SC.state.customer360 = data || {};
          }).catch(function (err) {
            SC.state.hydratedRecords[c360Key] = true;
            SC.state.customer360 = null;
            if (typeof SC.markApiResult === "function") SC.markApiResult("customer360", err || new Error("APIs not found"));
          }));
        }
      }
    }
    if (page === "dashboard" || page === "opportunities" || page === "handoffs") {
      if (!SC.state.loadedLists.crmOpportunities) {
        if (SC.crmApi) {
          pending.push(SC.crmApi("opportunities").then(function (data) {
            window.SC_DATA.crmOpportunities = SC.extractItems(data);
            if (typeof SC.markApiResult === "function") SC.markApiResult("crmOpportunities", null);
            SC.state.loadedLists.crmOpportunities = true;
          }).catch(function (err) {
            window.SC_DATA.crmOpportunities = [];
            SC.state.loadedLists.crmOpportunities = true;
            if (typeof SC.markApiResult === "function") SC.markApiResult("crmOpportunities", err || new Error("APIs not found"));
          }));
        }
      }
      if (page === "handoffs" && !SC.state.loadedLists.crmHandoffs && SC.crmApi) {
        pending.push(SC.crmApi("handoffs").then(function (data) {
          window.SC_DATA.crmHandoffs = SC.extractItems(data);
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmHandoffs", null);
          SC.state.loadedLists.crmHandoffs = true;
        }).catch(function (err) {
          window.SC_DATA.crmHandoffs = [];
          SC.state.loadedLists.crmHandoffs = true;
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmHandoffs", err || new Error("APIs not found"));
        }));
      }
    }
    if (page === "campaigns" && SC.crmApi) {
      if (!SC.state.loadedLists.campaignSummary) {
        pending.push(SC.crmApi("campaigns/summary").then(function (data) {
          SC.state.campaignSummary = data || {};
          SC.state.loadedLists.campaignSummary = true;
        }).catch(function (err) {
          SC.state.campaignSummary = {};
          SC.state.loadedLists.campaignSummary = true;
          if (typeof SC.markApiResult === "function") SC.markApiResult("campaignSummary", err || new Error("APIs not found"));
        }));
      }
      var campaignWizard = true;
      if (campaignWizard && !SC.state.loadedLists.campaignChannels) {
        pending.push(SC.crmApi("campaigns/channels").then(function (data) {
          SC.state.campaignChannels = data || {};
          SC.state.loadedLists.campaignChannels = true;
        }).catch(function () { SC.state.loadedLists.campaignChannels = true; }));
        pending.push(SC.crmApi("campaigns/templates").then(function (data) {
          SC.state.campaignTemplates = (data && data.items) || [];
        }).catch(function () { SC.state.campaignTemplates = []; }));
        pending.push(SC.crmApi("campaigns/segments").then(function (data) {
          SC.state.campaignSegments = (data && data.items) || [];
        }).catch(function () { SC.state.campaignSegments = []; }));
      }
    }
    if (page === "campaigns" || page === "dashboard" || page === "leads") {
      if (!SC.state.loadedLists.crmCampaigns && SC.crmApi) {
        pending.push(SC.crmApi("campaigns?per_page=100").then(function (data) {
          window.SC_DATA.crmCampaigns = SC.extractItems(data);
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmCampaigns", null);
          SC.state.loadedLists.crmCampaigns = true;
        }).catch(function (err) {
          window.SC_DATA.crmCampaigns = [];
          SC.state.loadedLists.crmCampaigns = true;
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmCampaigns", err || new Error("APIs not found"));
        }));
      }
    }
    if (page === "sources" || page === "dashboard") {
      if (!SC.state.loadedLists.crmSources && SC.crmApi) {
        pending.push(SC.crmApi("lead-sources").then(function (data) {
          window.SC_DATA.crmSources = SC.extractItems(data);
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmSources", null);
          SC.state.loadedLists.crmSources = true;
        }).catch(function (err) {
          window.SC_DATA.crmSources = [];
          SC.state.loadedLists.crmSources = true;
          if (typeof SC.markApiResult === "function") SC.markApiResult("crmSources", err || new Error("APIs not found"));
        }));
      }
    }

    var trackingSettings = page === "settings" && id === "tracking";
    if ((page === "field-tracking" || page === "field-ops" || page === "field-reports" || trackingSettings) && SC.crmApi) {
      if (page === "field-tracking" || page === "field-ops" || trackingSettings) {
        var needWorkspace = !SC.state.fieldTrackCurrent || SC.state.fieldTrackRefresh;
        if (needWorkspace) {
          pending.push(SC.crmApi("field-tracking").then(function (data) {
            SC.state.fieldTrackCurrent = data || {};
            SC.state.fieldTrackRefresh = false;
            if (data && data.session) SC.state.fieldSession = data.session;
            else if (!(SC.state.fieldSession && SC.state.fieldSession.status === "active")) SC.state.fieldSession = null;
            SC.state.fieldTrackError = null;
          }).catch(function (err) {
            SC.state.fieldTrackCurrent = { session: null };
            SC.state.fieldTrackRefresh = false;
            var missing = err && (err.status === 404 || /not found/i.test(String(err.message || "")));
            SC.state.fieldTrackError = missing ? "APIs not found" : ((err && err.message) || "APIs not found");
            if (typeof SC.markApiResult === "function") SC.markApiResult("fieldTrack", err || new Error("APIs not found"));
          }));
        }
        if (id === "job" && h.segs && h.segs[3] && (!SC.state.fieldJobDetail || String(SC.state.fieldJobDetail.id) !== String(h.segs[3]) || SC.state.fieldTrackRefresh)) {
          pending.push(SC.crmApi("field-tracking/jobs/" + encodeURIComponent(h.segs[3])).then(function (data) {
            SC.state.fieldJobDetail = data || {};
            SC.state.fieldJobDenied = false;
            SC.state.fieldJobError = "";
          }).catch(function (err) {
            var message = (err && err.message) || "Could not load visit";
            SC.state.fieldJobDenied = /assigned to someone else|not allowed|forbidden|permission/i.test(message);
            SC.state.fieldJobDetail = SC.state.fieldJobDenied ? null : { id: h.segs[3] };
            SC.state.fieldJobError = message;
            if (!SC.state.fieldJobDenied && SC.toast) SC.toast(message, true);
          }));
        }
      }
      if (page === "field-reports" && id) {
        pending.push(SC.crmApi("field-tracking/sessions/" + encodeURIComponent(id)).then(function (data) {
          SC.state.fieldTrackDetail = data || {};
        }).catch(function (err) {
          SC.state.fieldTrackDetail = { id: id, proofs: [], events: [] };
          SC.toast((err && err.message) || "Could not load session", true);
        }));
      } else if (page === "field-reports") {
        var fq = SC.state.fieldReportFilters || {};
        var qs = [];
        if (fq.from) qs.push("from=" + encodeURIComponent(fq.from));
        if (fq.to) qs.push("to=" + encodeURIComponent(fq.to));
        pending.push(SC.crmApi("field-tracking/report" + (qs.length ? "?" + qs.join("&") : "")).then(function (data) {
          SC.state.fieldTrackReport = data || { items: [], summary: {} };
          SC.state.fieldTrackReportError = null;
        }).catch(function (err) {
          SC.state.fieldTrackReport = null;
          SC.state.fieldTrackReportError = (err && err.message) || "Could not load field reports.";
        }));
      }
    }

    if (page === "reports" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      if (!SC.state.crmReportCatalog && !SC.state.crmReportCatalogPending) {
        SC.state.crmReportCatalogPending = true;
        pending.push(SC.crmApi("reports/catalog").then(function (data) {
          SC.state.crmReportCatalog = data || { categories: [], total: 0 };
          SC.state.crmReportCatalogError = null;
          SC.state.crmReportCatalogPending = false;
        }).catch(function (err) {
          SC.state.crmReportCatalog = null;
          SC.state.crmReportCatalogError = (err && err.message) || "Failed to load report catalog.";
          SC.state.crmReportCatalogPending = false;
        }));
      }
      if (!SC.state.crmSavedReportsLoaded) {
        pending.push(Promise.all([
          SC.crmApi("reports/saved").catch(function () { return { items: [] }; }),
          SC.api ? SC.api("reports/saved?module=crm").catch(function () { return { items: [] }; }) : Promise.resolve({ items: [] })
        ]).then(function (packs) {
          var a = (packs[0] && packs[0].items) || [];
          var b = (packs[1] && packs[1].items) || [];
          var seen = {};
          var merged = [];
          b.concat(a).forEach(function (row) {
            var k = row && (row.id != null ? ("s" + row.id) : ("k" + (row.report_key || row.name || "")));
            if (seen[k]) return;
            seen[k] = true;
            merged.push(row);
          });
          SC.state.crmSavedReports = merged;
          SC.state.savedReports = SC.state.savedReports || {};
          SC.state.savedReports.crm = b;
          SC.state.crmSavedReportsLoaded = true;
        }).catch(function () {
          SC.state.crmSavedReports = [];
          SC.state.crmSavedReportsLoaded = true;
        }));
      }
      if (id && id !== "builder" && String(id).indexOf("saved-") !== 0) {
        var st = SC.ensureReportState ? SC.ensureReportState() : (SC.state.reports = SC.state.reports || {});
        var lf = (st.liveFilters = st.liveFilters || {});
        var q = SC.parseHash().q || {};
        ["period", "source", "territory", "group_by", "per_page", "page", "owner_user_id", "campaign_id"].forEach(function (k) {
          if (q[k] !== undefined && q[k] !== "") lf[k] = q[k];
        });
        var qsParts = [];
        Object.keys(lf).forEach(function (k) {
          if (lf[k] === undefined || lf[k] === null || lf[k] === "") return;
          qsParts.push(encodeURIComponent(k) + "=" + encodeURIComponent(lf[k]));
        });
        var runKey = "crmReport:" + id + ":" + qsParts.join("&");
        if (!SC.state.hydratedRecords[runKey]) {
          SC.state.hydratedRecords[runKey] = "pending";
          SC.state.crmReportRunPending = true;
          SC.state.crmReportRunKey = id;
          SC.state.crmReportRunError = null;
          pending.push(SC.crmApi("reports/" + encodeURIComponent(id) + (qsParts.length ? ("?" + qsParts.join("&")) : "")).then(function (data) {
            SC.state.hydratedRecords[runKey] = true;
            SC.state.crmReportRun = data;
            SC.state.crmReportRunKey = id;
            SC.state.crmReportRunPending = false;
            SC.state.crmReportRunError = null;
          }).catch(function (err) {
            SC.state.hydratedRecords[runKey] = true;
            SC.state.crmReportRun = null;
            SC.state.crmReportRunKey = id;
            SC.state.crmReportRunPending = false;
            SC.state.crmReportRunError = (err && err.message) || "Failed to load report.";
          }));
        }
      }
    }

    if (page === "communications" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      var cq = h.q || {};
      var listQs = [];
      if (cq.channel && cq.channel !== "all") listQs.push("channel=" + encodeURIComponent(cq.channel));
      if (cq.scope && cq.scope !== "all") listQs.push("scope=" + encodeURIComponent(cq.scope));
      if (cq.q) listQs.push("q=" + encodeURIComponent(cq.q));
      if (cq.lead_id) listQs.push("lead_id=" + encodeURIComponent(cq.lead_id));
      if (cq.account_id) listQs.push("account_id=" + encodeURIComponent(cq.account_id));
      if (cq.contact_id) listQs.push("contact_id=" + encodeURIComponent(cq.contact_id));
      if (cq.opportunity_id) listQs.push("opportunity_id=" + encodeURIComponent(cq.opportunity_id));
      listQs.push("per_page=50");
      var listKey = "crmCommsList:" + listQs.join("&");
      if (!SC.state.hydratedRecords[listKey]) {
        SC.state.hydratedRecords[listKey] = "pending";
        SC.state.crmCommsListKey = listKey;
        pending.push(SC.crmApi("communications?" + listQs.join("&")).then(function (data) {
          SC.state.hydratedRecords[listKey] = true;
          SC.state.crmCommsList = data || { items: [], total: 0 };
          SC.state.crmCommsError = null;
        }).catch(function (err) {
          SC.state.hydratedRecords[listKey] = true;
          SC.state.crmCommsList = null;
          SC.state.crmCommsError = (err && err.message) || "Failed to load conversations.";
        }));
      }
      var threadId = cq.thread || (SC.state.crmInbox && SC.state.crmInbox.thread) || null;
      if (!threadId && SC.state.crmCommsList && SC.state.crmCommsList.items && SC.state.crmCommsList.items[0]) {
        threadId = SC.state.crmCommsList.items[0].id;
      }
      if (threadId) {
        var detKey = "crmCommsDetail:" + threadId;
        if (!SC.state.hydratedRecords[detKey]) {
          SC.state.hydratedRecords[detKey] = "pending";
          SC.state.crmCommsDetailKey = threadId;
          pending.push(SC.crmApi("communications/" + encodeURIComponent(threadId)).then(function (row) {
            SC.state.hydratedRecords[detKey] = true;
            SC.state.crmCommsDetail = row;
            SC.state.crmCommsDetailError = null;
            SC.state.crmInbox = SC.state.crmInbox || {};
            SC.state.crmInbox.thread = row && row.id ? row.id : threadId;
            if (row && row.id) {
              SC.crmApi("communications/" + encodeURIComponent(row.id) + "/read", { method: "POST", body: {} }).catch(function () {});
            }
          }).catch(function (err) {
            SC.state.hydratedRecords[detKey] = true;
            SC.state.crmCommsDetail = null;
            SC.state.crmCommsDetailError = (err && err.message) || "Failed to load conversation.";
          }));
        }
      }
    }

    if (page === "campaigns" && id && id !== "new" && id !== "templates" && id !== "segments" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      var campKey = "crmCamp:" + id;
      if (!SC.state.hydratedRecords[campKey]) {
        SC.state.hydratedRecords[campKey] = "pending";
        pending.push(SC.crmApi("campaigns/" + encodeURIComponent(id)).then(function (row) {
          SC.state.hydratedRecords[campKey] = true;
          if (row) {
            SC.state.campaignDetail = row;
            SC.upsertItem("crmCampaigns", row);
          }
        }).catch(function (err) {
          SC.state.hydratedRecords[campKey] = true;
          SC.state.campaignDetail = null;
          if (SC.toast && err && err.message) SC.toast(err.message, true);
        }));
      }
      var recKey = campKey + ":recipients";
      if (!SC.state.hydratedRecords[recKey]) {
        SC.state.hydratedRecords[recKey] = "pending";
        pending.push(SC.crmApi("campaigns/" + encodeURIComponent(id) + "/recipients").then(function (data) {
          SC.state.hydratedRecords[recKey] = true;
          SC.state.campaignRecipientMap = SC.state.campaignRecipientMap || {};
          SC.state.campaignRecipientMap[String(id)] = data || { items: [] };
        }).catch(function () {
          SC.state.hydratedRecords[recKey] = true;
          SC.state.campaignRecipientMap = SC.state.campaignRecipientMap || {};
          SC.state.campaignRecipientMap[String(id)] = { items: [] };
        }));
      }
      var tab = (h.q && h.q.tab) || "delivery";
      var tabPath = { leads: "leads", funnel: "funnel", revenue: "revenue", attribution: "attribution", performance: "performance" }[tab];
      if (tabPath) {
        var tabKey = campKey + ":" + tabPath;
        if (!SC.state.hydratedRecords[tabKey]) {
          SC.state.hydratedRecords[tabKey] = "pending";
          pending.push(SC.crmApi("campaigns/" + encodeURIComponent(id) + "/" + tabPath).then(function (data) {
            SC.state.hydratedRecords[tabKey] = true;
            SC.state.campaignTab = SC.state.campaignTab || {};
            SC.state.campaignTab[tabPath] = data;
          }).catch(function () {
            SC.state.hydratedRecords[tabKey] = true;
            SC.state.campaignTab = SC.state.campaignTab || {};
            SC.state.campaignTab[tabPath] = null;
          }));
        }
      }
    }
    if (page === "sources" && id && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      var srcKey = "crmSrc:" + id;
      if (!SC.state.hydratedRecords[srcKey]) {
        SC.state.hydratedRecords[srcKey] = "pending";
        pending.push(SC.crmApi("lead-sources/" + encodeURIComponent(id)).then(function (row) {
          SC.state.hydratedRecords[srcKey] = true;
          SC.state.sourceDetail = row;
        }).catch(function (err) {
          SC.state.hydratedRecords[srcKey] = true;
          SC.state.sourceDetail = null;
          if (SC.toast && err && err.message) SC.toast(err.message, true);
        }));
      }
    }
    if (page === "dashboard" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && !SC.state.loadedLists.crmDashboard) {
      pending.push(Promise.all([
        SC.crmApi("dashboard"),
        SC.crmApi("dashboard/layout").catch(function () { return null; }),
        SC.crmApi("reports/saved").catch(function () { return { items: [] }; })
      ]).then(function (parts) {
        var data = parts[0] || {};
        SC.state.crmDashboard = data;
        if (typeof SC.applyDashPack === "function") SC.applyDashPack("crm", parts[1], parts[2]);
        SC.state.loadedLists.crmDashboard = true;
        if (data && data.top_campaigns) SC_DATA.crmCampaigns = data.top_campaigns;
        if (data && (data.top_lead_sources || data.sources)) {
          SC_DATA.crmSources = (data.top_lead_sources || data.sources || []).map(function (s) {
            return {
              name: s.name || s.source || "—",
              v: Number(s.v != null ? s.v : (s.leads != null ? s.leads : 0)) || 0,
              leads: Number(s.leads != null ? s.leads : (s.v != null ? s.v : 0)) || 0,
              id: s.id,
              code: s.code
            };
          });
        }
      }).catch(function () {
        SC.state.loadedLists.crmDashboard = true;
      }));
    }
    if (page === "opportunities" && id && id !== "new" && SC.crmApi) {
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      var crmOppKey = "crmOpp:" + id;
      if (!SC.state.hydratedRecords[crmOppKey]) {
        SC.state.hydratedRecords[crmOppKey] = "pending";
        pending.push(SC.crmApi("opportunities/" + encodeURIComponent(id)).then(function (row) {
          SC.state.hydratedRecords[crmOppKey] = true;
          if (row) {
            row._loaded = true;
            SC.upsertItem("crmOpportunities", row);
          }
        }).catch(function () { SC.state.hydratedRecords[crmOppKey] = true; }));
      }
    }
    if (page === "settings" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      var autoSec = id || "";
      if (autoSec === "assignment") {
        SC.state.crmAssignmentRules = null;
        SC.state.crmAssignmentRulesError = null;
        pending.push(SC.crmApi("assignment-rules").then(function (data) {
          SC.state.crmAssignmentRules = data || { items: [] };
        }).catch(function (err) {
          SC.state.crmAssignmentRules = null;
          SC.state.crmAssignmentRulesError = (err && err.message) || "Failed to load assignment rules";
        }));
      }
      if (autoSec === "workflow") {
        SC.state.crmAutomationRules = null;
        SC.state.crmAutomationRulesError = null;
        pending.push(SC.crmApi("automation-rules").then(function (data) {
          SC.state.crmAutomationRules = data || { items: [] };
        }).catch(function (err) {
          SC.state.crmAutomationRules = null;
          SC.state.crmAutomationRulesError = (err && err.message) || "Failed to load automation rules";
        }));
      }
      if (autoSec === "sla") {
        SC.state.crmSlaRules = null;
        SC.state.crmSlaRulesError = null;
        pending.push(SC.crmApi("sla-rules").then(function (data) {
          SC.state.crmSlaRules = data || { items: [] };
        }).catch(function (err) {
          SC.state.crmSlaRules = null;
          SC.state.crmSlaRulesError = (err && err.message) || "Failed to load SLA rules";
        }));
      }
      if (autoSec === "automation-logs") {
        SC.state.crmAutomationLogs = null;
        SC.state.crmAutomationLogsError = null;
        pending.push(SC.crmApi("automation-executions").then(function (data) {
          SC.state.crmAutomationLogs = data || { items: [] };
        }).catch(function (err) {
          SC.state.crmAutomationLogs = null;
          SC.state.crmAutomationLogsError = (err && err.message) || "Failed to load execution logs";
        }));
      }
    }
  }

  if (mod === "sales" && (page === "dashboard" || page === "forecasts" || page === "performance") && !SC.state.loadedLists.dashboard) {
    // Mock-off: clear seed transactional arrays once so live empty/error states are honest
    if (!(SC.useMockJourney && SC.useMockJourney()) && !SC.state._salesLiveCleared && window.SC_DATA) {
      SC.state._salesLiveCleared = true;
      ["inquiries", "opportunities", "quotes", "orders", "invoices", "payments", "deliveries", "returns", "customers", "activities"].forEach(function (key) {
        if (!SC.state.loadedLists[key]) SC_DATA[key] = [];
      });
    }
    pending.push(Promise.all([
      SC.api("dashboard?" + (typeof SC.salesDashQuery === "function" ? SC.salesDashQuery() : ("period=" + encodeURIComponent(SC.state.salesPeriod || "this_month")))),
      SC.api("dashboard/layout?module=sales").catch(function () { return null; }),
      SC.api("reports/saved?module=sales").catch(function () { return { items: [] }; })
    ]).then(function (parts) {
      var data = parts[0] || {};
      SC.state.dashboard = data;
      SC.state.loadedLists.dashboard = true;
      if (typeof SC.applyDashPack === "function") SC.applyDashPack("sales", parts[1], parts[2]);
      if (data && data.kpis) {
        SC.state.dashboard.kpis = data.kpis;
        if (data.kpis.pipeline_by_stage) SC.state.dashboard.pipeline_by_stage = data.kpis.pipeline_by_stage;
        if (data.kpis.todays_work) SC.state.dashboard.todays_work = data.kpis.todays_work;
      }
      if (data && Array.isArray(data.pipeline)) window.SC_DATA.opportunities = data.pipeline;
      if (data && Array.isArray(data.activities)) window.SC_DATA.activities = data.activities;
    }).catch(function (err) {
      SC.state.loadedLists.dashboard = true;
      SC.state.dashboard = { error: (err && err.message) || "Dashboard failed" };
      if (SC.toast && err && err.message) SC.toast(err.message, true);
    }));
  }
  if (mod === "sales" && page === "reports" && SC.api && !SC.state.salesSavedReportsLoaded) {
    pending.push(SC.api("reports/saved?module=sales").then(function (data) {
      SC.state.savedReports = SC.state.savedReports || {};
      SC.state.savedReports.sales = (data && data.items) || [];
      SC.state.salesSavedReportsLoaded = true;
    }).catch(function () {
      SC.state.salesSavedReportsLoaded = true;
    }));
  }
  if ((mod === "sales" || mod === "crm") && page === "reports" && id && String(id).indexOf("saved-") === 0 && SC.api) {
    var sid = String(id).slice(6);
    SC.state.hydratedRecords = SC.state.hydratedRecords || {};
    var runKey = "salesCustom:" + sid;
    if (!SC.state.hydratedRecords[runKey]) {
      SC.state.hydratedRecords[runKey] = "pending";
      SC.state.salesCustomRunPending = true;
      SC.state.salesCustomRunId = sid;
      SC.state.salesCustomRunError = null;
      pending.push(SC.api("reports/saved/" + encodeURIComponent(sid) + "/run").then(function (data) {
        SC.state.hydratedRecords[runKey] = true;
        SC.state.salesCustomRun = data || {};
        SC.state.salesCustomRunId = sid;
        SC.state.salesCustomRunPending = false;
      }).catch(function (err) {
        SC.state.hydratedRecords[runKey] = true;
        SC.state.salesCustomRun = null;
        SC.state.salesCustomRunId = sid;
        SC.state.salesCustomRunPending = false;
        SC.state.salesCustomRunError = (err && err.message) || "Could not run report.";
      }));
    }
  }
  if (mod === "sales" && page === "performance" && SC.api && !SC.state.loadedLists.performance) {
    pending.push(SC.api("performance").then(function (data) {
      SC.state.performance = data || {};
      SC.state.loadedLists.performance = true;
    }).catch(function () { SC.state.loadedLists.performance = true; SC.state.performance = { items: [] }; }));
  }
  if (mod === "sales" && page === "forecasts" && SC.api && !SC.state.loadedLists.forecasts) {
    pending.push(SC.api("forecasts").then(function (data) {
      SC.state.forecasts = data || {};
      SC.state.loadedLists.forecasts = true;
    }).catch(function () { SC.state.loadedLists.forecasts = true; SC.state.forecasts = { items: [] }; }));
  }
  if (mod === "sales" && page === "integrations" && SC.api && !(SC.useMockJourney && SC.useMockJourney())) {
    SC.state.salesIntegrations = null;
    SC.state.salesIntegrationsError = null;
    pending.push(SC.api("integrations").then(function (data) {
      SC.state.salesIntegrations = data || { items: [] };
    }).catch(function (err) {
      SC.state.salesIntegrations = null;
      SC.state.salesIntegrationsError = (err && err.message) || "Failed to load integrations";
    }));
  }
  var specs = (mod === "sales" || mod === "settings") ? (SC.pageListMap[page] || []) : [];
  if (mod === "sales" && !(SC.useMockJourney && SC.useMockJourney()) && !SC.state._salesLiveCleared && window.SC_DATA) {
    SC.state._salesLiveCleared = true;
    ["inquiries", "opportunities", "quotes", "orders", "invoices", "payments", "deliveries", "returns", "customers", "activities"].forEach(function (key) {
      if (!SC.state.loadedLists[key]) SC_DATA[key] = [];
    });
  }
  specs.forEach(function (spec) {
    if (SC.state.loadedLists[spec.key]) return;
    if (SC.useMockJourney && SC.useMockJourney() && window.SC_DATA[spec.key] && SC_DATA[spec.key].length) {
      SC.state.loadedLists[spec.key] = true;
      return;
    }
    pending.push(SC.api(spec.path).then(function (data) {
      var items = SC.extractItems(data);
      if (spec.key === "invoices") {
        items = items.map(function (row) {
          if (row.outstanding == null && row.balance_amount != null) row.outstanding = row.balance_amount;
          return row;
        });
      }
      // Live mode: never keep demo catalog when API returns empty (except salesTypes may stay config)
      if (spec.keepIfEmpty && !items.length && (SC.useMockJourney && SC.useMockJourney())) {
        SC.state.loadedLists[spec.key] = true;
        return;
      }
      window.SC_DATA[spec.key] = items;
      SC.state.loadedLists[spec.key] = true;
      if (spec.key === "opportunities" && data && Array.isArray(data.pipeline_stages) && data.pipeline_stages.length) {
        SC.state = SC.state || {};
        SC.state.dealPipelineStages = data.pipeline_stages;
      }
    }).catch(function (err) {
      if (!(SC.useMockJourney && SC.useMockJourney())) {
        window.SC_DATA[spec.key] = [];
      }
      SC.state.loadedLists[spec.key] = true;
      if (SC.toast && err && err.message) SC.toast(err.message, true);
    }));
  });
  var rec = SC.pageRecordMap[page];
  if (mod === "crm" && page === "leads") rec = { path: "leads", key: "crmLeads", crm: true };
  if (rec && id && id !== "new") {
    SC.state.hydratedRecords = SC.state.hydratedRecords || {};
    var recKey = rec.path + ":" + id;
    var current = (window.SC_DATA[rec.key] || []).find(function (x) {
      return String(x.id) === String(id) || String(x.numeric_id) === String(id);
    });
    if (!current || !current._loaded) {
      if (!SC.state.hydratedRecords[recKey]) {
        SC.state.hydratedRecords[recKey] = "pending";
        var fetchRec = (rec.crm && SC.crmApi) ? SC.crmApi : SC.api;
        pending.push(fetchRec(rec.path + "/" + encodeURIComponent(id)).then(function (row) {
          SC.state.hydratedRecords[recKey] = true;
          if (!row) return;
          row._loaded = true;
          SC.upsertItem(rec.key, row);
        }).catch(function () {
          SC.state.hydratedRecords[recKey] = true;
        }));
      }
    }
    if (mod === "crm" && page === "leads" && id && id !== "new" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
      var tabQ = (h.q && h.q.tab) || "";
      if (tabQ === "communication") {
        var leadRow = (window.SC_DATA.crmLeads || []).find(function (x) {
          return String(x.id) === String(id) || String(x.numeric_id) === String(id);
        });
        var leadNumeric = leadRow && (leadRow.numeric_id || leadRow.id);
        if (leadNumeric) {
          var lcKey = "leadComms:" + leadNumeric;
          if (!SC.state.hydratedRecords[lcKey]) {
            SC.state.hydratedRecords[lcKey] = "pending";
            pending.push(SC.crmApi("communications?lead_id=" + encodeURIComponent(leadNumeric) + "&per_page=50").then(function (data) {
              SC.state.hydratedRecords[lcKey] = true;
              SC.state.leadCommunications = data || { items: [] };
              SC.state.leadCommunicationsError = null;
            }).catch(function (err) {
              SC.state.hydratedRecords[lcKey] = true;
              SC.state.leadCommunications = { items: [] };
              SC.state.leadCommunicationsError = (err && err.message) || "Failed to load conversations.";
            }));
          }
        }
      }
    }
  }
  if (!pending.length) return;
  var gen = (SC.state._loadGen = (SC.state._loadGen || 0) + 1);
  Promise.all(pending).then(function () {
    if (gen !== SC.state._loadGen) return;
    if (typeof SC.route === "function") SC.route();
  }).catch(function (err) {
    if (gen !== SC.state._loadGen) return;
    if (SC.toast) SC.toast((err && err.message) || "Unable to load data", true);
  });
};

SC.saveAndGo = function (path, body, listKey, hashPrefix, okMsg) {
  if (!SC.api) {
    SC.toast("Open Sales from eFactor (/sales/admin) so data can be saved to the database.", true);
    return;
  }
  SC.api(path, { method: "POST", body: body || {} }).then(function (row) {
    if (listKey) {
      SC.invalidateList(listKey);
      if (row) SC.upsertItem(listKey, row);
    }
    SC.invalidateList("dashboard");
    SC.invalidateList("homeDashboard");
    SC.state.homeDashboard = null;
    SC.toast(okMsg || "Saved");
    if (hashPrefix && row && row.id) location.hash = hashPrefix + encodeURIComponent(row.id);
    else if (typeof SC.route === "function") SC.route();
  }).catch(function (err) {
    SC.toast((err && err.message) || "Unable to save. Sign in via /sales/admin.", true);
  });
};

SC.upsertReturn = function (row) {
  if (row) row._loaded = true;
  SC.upsertItem("returns", row);
};

SC.hydrateReturn = function (id) {
  if (!id || !SC.api) return;
  var current = typeof SC.retById === "function" ? SC.retById(id) : null;
  if (current && current._loaded) return;
  SC.api("returns/" + encodeURIComponent(id)).then(function (row) {
    SC.upsertReturn(row);
    if (typeof SC.route === "function") SC.route();
  }).catch(function () {});
};

SC.returnAction = function (id, action, body, okMsg) {
  if (!id) { SC.toast("Return not found", true); return; }
  if (!SC.api) { SC.toast("Sales API unavailable", true); return; }
  SC.api("returns/" + encodeURIComponent(id) + "/" + action, { method: "POST", body: body || {} }).then(function (row) {
    SC.upsertReturn(row);
    SC.toast(okMsg || "Updated");
    SC.route();
  }).catch(function (err) {
    SC.toast((err && err.message) || "Unable to update return", true);
  });
};

SC.upsertQuote = function (row) { SC.upsertItem("quotes", row); };
SC.upsertOrder = function (row) { SC.upsertItem("orders", row); };
SC.upsertActivity = function (row) { SC.upsertItem("activities", row); };

SC.quoteFormPayload = function (requireEmail) {
  var opp = SC.inputVal("opp");
  var customerId = SC.inputVal("customer");
  var email = SC.inputVal("email");
  var o = opp && typeof SC.oppById === "function" ? SC.oppById(opp) : null;
  var c = customerId && typeof SC.custById === "function" ? SC.custById(customerId) : null;
  if (!c && o && o.customerId && typeof SC.custById === "function") c = SC.custById(o.customerId);
  if (!email && c && c.email) email = c.email;
  if (!email && o && o.email) email = o.email;
  if (!customerId && c) customerId = c.id;
  var customer = (c && c.name) || (o && (o.company || o.customer || o.name)) || "Quotation";
  var commercial = typeof SC.quoteCommercialPayload === "function" ? SC.quoteCommercialPayload("new") : null;
  if (!commercial) return null;
  if (requireEmail && !email) {
    SC.toast("Customer email is required to send this quotation", true);
    return null;
  }
  var amount = 0;
  commercial.items.forEach(function (line) { amount += (Number(line.quantity) || 0) * (Number(line.unit_price) || 0); });
  return {
    opp: opp,
    customerId: customerId,
    customer: customer,
    valid: SC.inputVal("valid"),
    payment: SC.inputVal("pay"),
    delivery: SC.inputVal("del"),
    amount: amount,
    discount: commercial.discount,
    final_price: commercial.final_price,
    email: email,
    items: commercial.items,
    custom_fields: commercial.custom_fields || {}
  };
};

SC.bindQuoteNew = function () {
  var sel = document.getElementById("quoteCustomer");
  if (!sel || sel.getAttribute("data-bound") === "1") return;
  sel.setAttribute("data-bound", "1");
  var fill = function () {
    var opt = sel.options[sel.selectedIndex];
    var email = document.querySelector(".page [name='email']");
    if (!email) return;
    var fromOpt = opt ? (opt.getAttribute("data-email") || "") : "";
    var cust = typeof SC.custById === "function" ? SC.custById(sel.value) : null;
    email.value = fromOpt || (cust && cust.email) || email.value;
  };
  sel.addEventListener("change", fill);
  if (sel.value) fill();
  if (typeof SC.quoteRecalc === "function") SC.quoteRecalc(sel);
};

SC.hydrateActivities = function (relatedId) {
  if (!relatedId || !SC.api) return;
  SC.state.loadedActs = SC.state.loadedActs || {};
  if (SC.state.loadedActs[relatedId]) return;
  SC.state.loadedActs[relatedId] = true;
  Promise.all([
    SC.api("activities?related=" + encodeURIComponent(relatedId) + "&per_page=100"),
    SC.api("activities/notes?related=" + encodeURIComponent(relatedId) + "&per_page=100").catch(function () { return { items: [] }; })
  ]).then(function (parts) {
    var acts = (parts[0] && parts[0].items) ? parts[0].items : [];
    var notes = (parts[1] && parts[1].items) ? parts[1].items : [];
    acts.forEach(SC.upsertActivity);
    window.SC_DATA.notes = window.SC_DATA.notes || [];
    notes.forEach(function (n) {
      n.related = relatedId;
      window.SC_DATA.notes.unshift(n);
    });
    if (typeof SC.route === "function") SC.route();
  }).catch(function () {
    SC.state.loadedActs[relatedId] = false;
  });
};
