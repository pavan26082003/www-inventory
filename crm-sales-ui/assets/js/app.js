window.SC = window.SC || {};

SC.appearanceDefaults = {
  theme: "light",
  accent: "blue",
  accentHex: "#1a73e8",
  density: "comfortable",
  radius: "soft",
  motion: "full",
  header: "glass",
  contrast: "standard"
};

SC.loadAppearance = function () {
  var a = Object.assign({}, SC.appearanceDefaults);
  try {
    var saved = JSON.parse(localStorage.getItem("sc_appearance") || "null");
    if (saved && typeof saved === "object") Object.assign(a, saved);
    else if (localStorage.getItem("sc_theme")) a.theme = localStorage.getItem("sc_theme");
  } catch (e) {}
  if (["light", "dark", "system"].indexOf(a.theme) < 0) a.theme = "light";
  return a;
};

SC.saveAppearance = function () {
  localStorage.setItem("sc_appearance", JSON.stringify(SC.state.appearance));
  localStorage.setItem("sc_theme", SC.state.theme);
};

SC.resolvedTheme = function () {
  var pref = (SC.state.appearance && SC.state.appearance.theme) || "light";
  if (pref === "system") {
    return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
  }
  return pref === "dark" ? "dark" : "light";
};

SC.applyAppearance = function () {
  var a = SC.state.appearance || SC.appearanceDefaults;
  var theme = SC.resolvedTheme();
  SC.state.theme = theme;
  var r = document.documentElement;
  r.setAttribute("data-theme", theme);
  r.setAttribute("data-theme-pref", a.theme);
  r.setAttribute("data-accent", a.accent || "blue");
  r.setAttribute("data-density", a.density || "comfortable");
  r.setAttribute("data-radius", a.radius || "soft");
  r.setAttribute("data-motion", a.motion || "full");
  r.setAttribute("data-header", a.header || "glass");
  r.setAttribute("data-contrast", a.contrast || "standard");
  r.style.setProperty("--brand-custom", a.accentHex || "#1a73e8");
};

SC.setAppearance = function (key, value) {
  if (!SC.state.appearance) SC.state.appearance = SC.loadAppearance();
  SC.state.appearance[key] = value;
  SC.saveAppearance();
  SC.applyAppearance();
  SC.syncThemeIcon();
  SC.icons();
  document.querySelectorAll("[data-appear='" + key + "']").forEach(function (el) {
    el.classList.toggle("selected", el.getAttribute("data-value") === value);
  });
  if (key === "accent") {
    document.querySelectorAll(".swatch-custom").forEach(function (el) {
      el.classList.toggle("selected", value === "custom");
    });
  }
};

SC.state = {
  theme: "light",
  appearance: null,
  role: (window.SALES_BOOTSTRAP && (SALES_BOOTSTRAP.role_name || (SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.role)))
    || localStorage.getItem("sc_role")
    || "Owner / Admin",
  permissions: (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.permissions) || [],
  salesType: "All Sales",
  period: "This Month",
  team: "All Teams",
  owner: "All Salespeople",
  territory: "All Territories",
  source: "All Sources",
  product: "All Products",
  customer: "All Customers",
  sidebarCollapsed: localStorage.getItem("sc_sidebar_collapsed") === "1",
  profileEditing: false,
  companyEditing: false,
  q: "",
  converted: {}
};
try {
  var savedScope = JSON.parse(localStorage.getItem("sc_scope") || "null");
  if (savedScope) {
    ["period", "team", "owner", "territory", "source", "salesType"].forEach(function (key) {
      if (savedScope[key]) SC.state[key] = savedScope[key];
    });
  }
} catch (eScope) {}
SC.state.appearance = SC.loadAppearance();
SC.state.theme = SC.resolvedTheme();
(function applySavedProfile() {
  try {
    var ov = JSON.parse(localStorage.getItem("sc_profile") || "null");
    if (!ov || !window.SALES_BOOTSTRAP) return;
    SALES_BOOTSTRAP.user = Object.assign({}, SALES_BOOTSTRAP.user || {}, ov);
    if (ov.email && SALES_BOOTSTRAP.context) SALES_BOOTSTRAP.context.email = ov.email;
  } catch (e) {}
})();
(function applySavedCompany() {
  try {
    var ov = JSON.parse(localStorage.getItem("sc_company") || "null");
    if (!ov || !window.SALES_BOOTSTRAP) return;
    SALES_BOOTSTRAP.company = Object.assign({}, SALES_BOOTSTRAP.company || {}, ov);
  } catch (e) {}
})();

SC.settingsNav = [
  { href: "#settings/profile", icon: "user-circle", label: "My Profile" },
  { href: "#settings/company", icon: "building-2", label: "Company" },
  { href: "#settings/appearance", icon: "palette", label: "Appearance" },
  { href: "#settings/tables", icon: "table", label: "Table & Column Settings" },
  { href: "#sales/settings", icon: "settings", label: "Sales Settings", module: "sales" }
];

SC.crmNavAll = [
  { href: "#crm/dashboard", icon: "layout-dashboard", label: "Dashboard", group: "Overview" },
  { href: "#crm/field-ops/my", icon: "map-pin", label: "My Field Work", group: "My Work" },
  { href: "#crm/field-ops/my-claims", icon: "wallet", label: "My Claims", group: "My Work" },
  { href: "#crm/field-ops/overview", icon: "layout-dashboard", label: "Overview", group: "Field Management" },
  { href: "#crm/field-ops/work", icon: "briefcase", label: "Field Work", group: "Field Management" },
  { href: "#crm/field-ops/live", icon: "radio-tower", label: "Live Tracking", group: "Field Management" },
  { href: "#crm/field-ops/claims", icon: "wallet-cards", label: "Expense Claims", group: "Field Management" },
  { href: "#crm/leads", icon: "user-plus", label: "Leads", group: "Pipeline" },
  { href: "#crm/opportunities", icon: "briefcase", label: "Opportunities", group: "Pipeline" },
  { href: "#crm/contacts", icon: "contact", label: "Contacts", group: "People & Accounts" },
  { href: "#crm/accounts", icon: "building-2", label: "Accounts", group: "People & Accounts" },
  { href: "#crm/activities", icon: "calendar-check", label: "Activities", group: "Engage" },
  { href: "#crm/communications", icon: "mail", label: "Communications", group: "Engage" },
  { href: "#crm/campaigns", icon: "megaphone", label: "Campaigns", group: "Engage" },
  { href: "#crm/sources", icon: "radio", label: "Lead Sources", group: "Engage" },
  { href: "#crm/customer-360", icon: "scan", label: "Customer 360°", group: "Insights" },
  { href: "#crm/reports", icon: "bar-chart-3", label: "Reports", group: "Insights" },
  { href: "#crm/field-reports", icon: "map", label: "Field reports", group: "Insights" },
  { href: "#crm/integrations", icon: "plug", label: "Integrations", group: "Setup" },
  { href: "#crm/employees", icon: "users", label: "Employee Directory", group: "Setup" },
  { href: "#crm/settings", icon: "settings", label: "CRM Settings", group: "Setup" }
];

SC.salesNavAll = [
  { href: "#sales/dashboard", icon: "layout-dashboard", label: "Dashboard", group: "Overview" },
  { href: "#sales/tasks", icon: "list-checks", label: "Assigned Work", group: "Overview" },
  { href: "#sales/workbench", icon: "users", label: "Team Workbench", group: "Overview" },
  { href: "#crm/leads", icon: "user-plus", label: "Leads", group: "Sales Pipeline" },
  { href: "#sales/inquiries", icon: "inbox", label: "Inquiries", group: "Sales Pipeline" },
  { href: "#sales/opportunities", icon: "briefcase", label: "Deals", group: "Sales Pipeline" },
  { href: "#sales/quotations", icon: "file-text", label: "Quotations", group: "Sales Pipeline" },
  { href: "#sales/proformas", icon: "file-text", label: "Proforma Invoices", group: "Sales Pipeline" },
  { href: "#sales/orders", icon: "shopping-cart", label: "Sales Orders", group: "Sales Pipeline" },
  { href: "#sales/customers", icon: "building", label: "Customers", group: "Customers" },
  { href: "#crm/accounts", icon: "building-2", label: "Accounts", group: "Customers" },
  { href: "#sales/activities", icon: "calendar-check", label: "Activities", group: "Execution" },
  { href: "#sales/deliveries", icon: "truck", label: "Package tracking", group: "Execution" },
  { href: "#sales/field-tracking", icon: "map-pin", label: "Field tracking", group: "Execution" },
  { href: "#sales/returns", icon: "undo-2", label: "Returns", group: "Execution" },
  { href: "#sales/invoices", icon: "receipt", label: "Invoices", group: "Commercial" },
  { href: "#sales/payments", icon: "banknote", label: "Payments / Collections", group: "Commercial" },
  { href: "#sales/approvals", icon: "shield-check", label: "Approvals", group: "Commercial" },
  { href: "#sales/reports", icon: "bar-chart-3", label: "Reports", group: "Insights" },
  { href: "#sales/commercial-reports", icon: "bar-chart-3", label: "Operating Reports", group: "Insights" },
  { href: "#sales/forecasts", icon: "line-chart", label: "Forecasts", group: "Insights" },
  { href: "#sales/products", icon: "package", label: "Products", group: "Configuration" },
  { href: "#sales/price-books", icon: "book-open", label: "Price Books", group: "Configuration" },
  { href: "#sales/integrations", icon: "plug", label: "Integrations", group: "Configuration" },
  { href: "#sales/employees", icon: "users", label: "Employee Directory", group: "Configuration" },
  { href: "#sales/settings", icon: "settings", label: "Sales Settings", group: "Configuration" },
  { href: "#sales/purchase-orders", icon: "file-badge", label: "Customer PO", group: "Commercial" },
  { href: "#sales/contracts", icon: "file-signature", label: "Contracts", group: "Commercial" },
  { href: "#sales/support", icon: "life-buoy", label: "After-Sales Support", group: "Execution" }
];

SC.modules = function () {
  var boot = window.SALES_BOOTSTRAP || {};
  var m = boot.modules || (boot.context && boot.context.modules) || {};
  return {
    home: !!m.home,
    crm: !!m.crm,
    sales: !!m.sales
  };
};

SC.moduleEnabled = function (name) {
  var m = SC.modules();
  if (name === "home") return !!m.home;
  if (name === "crm") return !!m.crm;
  if (name === "sales") return !!m.sales;
  if (name === "settings") return true;
  return false;
};

SC.demoMode = function () {
  if (window.SC_MOCK_JOURNEY) return true;
  var boot = window.SALES_BOOTSTRAP || {};
  return !!(boot.demo_mode || (boot.context && boot.context.demo_mode));
};

SC.parseHash = function () {
  var raw = (location.hash || (window.SC_DEFAULT_HASH || "#sales/dashboard")).replace(/^#/, "");
  var q = {};
  var parts = raw.split("?");
  var path = parts[0];
  if (parts[1]) {
    parts[1].split("&").forEach(function (p) {
      var kv = p.split("=");
      q[decodeURIComponent(kv[0])] = decodeURIComponent(kv[1] || "");
    });
  }
  var segs = path.split("/").filter(Boolean);
  return { path: path, segs: segs, q: q, module: segs[0] || "sales" };
};

SC.renderModuleTabs = function (mod) {
  var tabs = document.getElementById("moduleTabs");
  if (!tabs) return;
  var label = document.getElementById("topModuleLabel");
  var title = mod === "crm" ? "CRM" : mod === "home" ? "Home" : mod === "settings" ? "Settings" : "Sales";
  if (label) label.textContent = title;
  tabs.querySelectorAll(".module-tab").forEach(function (a) {
    var m = a.getAttribute("data-module");
    a.classList.toggle("active", m === mod || (mod === "settings" && m === "sales"));
    var enabled = SC.moduleEnabled(m);
    a.hidden = !enabled;
    a.setAttribute("aria-disabled", enabled ? "false" : "true");
  });
};

SC.renderSidebar = function (mod) {
  var items = [];
  if (mod === "crm") items = SC.crmNavAll || [];
  else if (mod === "settings") items = SC.settingsNav;
  else if (mod === "home") items = [];
  else items = SC.salesNavAll;

  items = items.filter(function (n) {
    if (n.module && !SC.moduleEnabled(n.module)) return false;
    return SC.canSee(n.href);
  });

  var el = document.getElementById("sidebar");
  if (!items.length) {
    el.style.display = "none";
    el.innerHTML = "";
    return;
  }
  el.style.display = "";
  el.classList.toggle("collapsed", !!SC.state.sidebarCollapsed);
  var hash = location.hash.split("?")[0];
  var collapsed = !!SC.state.sidebarCollapsed;
  var title = mod === "settings" ? "Settings" : mod === "crm" ? "CRM" : "Sales";
  el.innerHTML = '<div class="side-head side-head-tools">' +
    '<span class="side-title nav-label">' + title + "</span>" +
    '<button type="button" class="icon-btn collapse-btn" id="collapseSide" title="' +
      (collapsed ? "Expand menu" : "Collapse menu") + '" aria-label="' +
      (collapsed ? "Expand menu" : "Collapse menu") + '">' +
      '<i data-lucide="' + (collapsed ? "panel-left-open" : "panel-left-close") + '"></i></button></div>' +
    '<nav class="nav">' + (function () {
      var html = "";
      var lastGroup = null;
      var bestHref = "";
      items.forEach(function (n) {
        var hit = hash === n.href || hash.indexOf(n.href + "/") === 0
          || (n.href === "#sales/dashboard" && (hash === "#sales" || hash === ""))
          || (n.href === "#crm/dashboard" && hash === "#crm")
          || (n.href === "#crm/field-ops/my" && hash.indexOf("#crm/field-ops/job/") === 0)
          || (n.href === "#crm/field-ops/work" && (hash.indexOf("#crm/field-ops/job/") === 0 || hash.indexOf("#crm/field-tracking") === 0));
        if (hit && n.href.length > bestHref.length) bestHref = n.href;
      });
      items.forEach(function (n) {
        if (n.group && n.group !== lastGroup && !collapsed) {
          lastGroup = n.group;
          html += '<div class="nav-section">' + SC.esc(n.group) + "</div>";
        }
        var active = n.href === bestHref;
        html += '<a class="nav-item' + (active ? " active" : "") + '" href="' + n.href + '" data-tip="' + n.label + '">' +
          '<i data-lucide="' + n.icon + '"></i><span class="nav-label">' + n.label +
          (n.placeholder ? ' <span class="chip" style="font-size:10px">Soon</span>' : "") +
          "</span></a>";
      });
      return html;
    })() + "</nav>";
  SC.icons();
};

SC.toggleSidebarCollapse = function () {
  SC.state.sidebarCollapsed = !SC.state.sidebarCollapsed;
  try { localStorage.setItem("sc_sidebar_collapsed", SC.state.sidebarCollapsed ? "1" : "0"); } catch (e) {}
  var mod = "sales";
  try {
    var h = SC.parseHash();
    mod = h.module || "sales";
  } catch (e2) {}
  SC.renderSidebar(mod);
};

SC.renderErp = function () {
  /* Single top bar — no separate ERP module strip. */
};

SC.renderCreateMenu = function () {
  var el = document.getElementById("createMenu");
  if (!el) return;
  var items = [];
  function item(go, action, icon, label) {
    if (go) items.push('<div class="menu-item" data-go="' + go + '"><i data-lucide="' + icon + '"></i> ' + label + "</div>");
    else items.push('<div class="menu-item" data-action="' + action + '"><i data-lucide="' + icon + '"></i> ' + label + "</div>");
  }
  var h = typeof SC.parseHash === "function" ? SC.parseHash() : { module: "sales" };
  if (h.module === "crm" && SC.moduleEnabled("crm")) {
    if (SC.canCreateCrmLead && SC.canCreateCrmLead()) item("#crm/field-tracking", null, "user-plus", "Field lead");
    if (SC.canSee("#crm/opportunities")) item("#crm/opportunities", null, "briefcase", "Opportunity");
    if (SC.canSee("#crm/accounts")) item("#crm/accounts/new", null, "building-2", "Account");
    if (SC.canSee("#crm/activities")) item(null, "add-task", "check-square", "Task");
  } else if (h.module === "home") {
    if (SC.moduleEnabled("crm")) {
      if (SC.canCreateCrmLead && SC.canCreateCrmLead()) item("#crm/field-tracking", null, "user-plus", "Field lead");
      if (SC.canSee("#crm/opportunities")) item("#crm/opportunities", null, "briefcase", "CRM Opportunity");
    }
    if (SC.moduleEnabled("sales") && !SC.isFinance() && !SC.isSupport()) {
      item("#sales/inquiries/new", null, "inbox", "Sales Inquiry");
      item("#sales/opportunities/new", null, "briefcase", "Sales Deal");
      item("#sales/quotations/new", null, "file-text", "Quotation");
    }
  } else if (SC.isFinance()) {
    item("#sales/invoices", null, "receipt", "Invoices");
    item("#sales/payments", null, "banknote", "Payments");
    item("#sales/orders", null, "shopping-cart", "Sales Orders");
  } else if (SC.isSupport()) {
    item("#sales/support", null, "life-buoy", "Support request");
    item("#sales/customers", null, "building", "Customers");
    item(null, "add-task", "check-square", "Task");
  } else if (SC.moduleEnabled("sales")) {
    item("#sales/inquiries/new", null, "inbox", "Sales Inquiry");
    item("#sales/opportunities/new", null, "briefcase", "Deal");
    item("#sales/quotations/new", null, "file-text", "Quotation");
    item("#sales/customers/new", null, "building", "Customer");
    item("#sales/orders/new", null, "shopping-cart", "Sales Order");
    item("#sales/returns/new", null, "undo-2", "Return / Replacement");
    item(null, "add-task", "check-square", "Task");
    item(null, "sched-meet", "calendar", "Meeting");
  }
  el.innerHTML = items.join("") || '<div class="menu-item page-sub">No create actions for this module</div>';
};

SC.route = function () {
  var h = SC.parseHash();
  var mod = h.module;
  var fallback = window.SC_DEFAULT_HASH || "#sales/dashboard";

  if (!mod) {
    location.hash = fallback;
    return;
  }
  if (mod === "home" && !SC.moduleEnabled("home")) {
    location.hash = SC.moduleEnabled("sales") ? "#sales/dashboard" : (SC.moduleEnabled("crm") ? "#crm/dashboard" : fallback);
    return;
  }
  if (mod === "crm") {
    if (!SC.moduleEnabled("crm")) {
      SC.renderModuleTabs("crm");
      SC.renderSidebar("crm");
      document.getElementById("page").innerHTML = SC.empty("CRM not available", "CRM is not enabled for this company, or you do not have access.");
      return;
    }
    if (!h.segs[1]) { location.hash = "#crm/dashboard"; return; }
  }
  if (mod === "sales") {
    if (!SC.moduleEnabled("sales") && h.segs[1] !== "settings") {
      SC.renderModuleTabs("sales");
      document.getElementById("page").innerHTML = SC.empty("Sales not available", "Sales is not enabled for this company.");
      return;
    }
    if (!h.segs[1]) { location.hash = "#sales/dashboard"; return; }
  }

  document.documentElement.setAttribute("data-theme", SC.state.theme);
  SC.applyAppearance();
  var hashNow = location.hash || "";
  var samePage = SC.state._paintedHash === hashNow;
  if (!samePage) {
    SC.renderErp(mod);
    SC.renderModuleTabs(mod);
    SC.renderSidebar(mod);
    SC.renderCreateMenu();
    document.getElementById("sidebar").classList.remove("mobile-open");
    document.getElementById("navOverlay").classList.remove("open");
  }
  var html = "";
  try {
    html = SC.resolve(h);
  } catch (e) {
    html = SC.empty("Something went wrong", String(e.message || e));
  }
  if (mod === "crm" && SC.state && SC.state.apiErrors) {
    var pageKey = (h.segs && h.segs[1]) || "dashboard";
    var watched = {
      dashboard: ["crmLeads", "crmAccounts", "crmOpportunities", "crmCampaigns", "crmSources"],
      leads: ["crmLeads", "crmCampaigns", "products"],
      accounts: ["crmAccounts"],
      contacts: ["crmContacts"],
      activities: ["activities"],
      opportunities: ["crmOpportunities"],
      handoffs: ["crmOpportunities", "crmHandoffs"],
      campaigns: ["crmCampaigns", "campaignSummary"],
      sources: ["crmLeads", "crmSources"],
      "customer-360": ["crmAccounts", "crmOpportunities", "customer360"],
      "field-ops": ["fieldTrack"],
      "field-tracking": ["fieldTrack"],
      "field-reports": ["fieldTrack"]
    }[pageKey] || [];
    var apiNotes = [];
    watched.forEach(function (key) {
      var note = SC.state.apiErrors[key];
      if (note && apiNotes.indexOf(note) < 0) apiNotes.push(note);
    });
    if (apiNotes.length) {
      html = '<div class="card" style="margin-bottom:12px"><div class="card-b" style="color:var(--danger)"><strong>' +
        SC.esc(apiNotes.join(" · ")) + '</strong><p class="page-sub" style="margin:6px 0 0">This data is not shown because the CRM API did not respond.</p></div></div>' + html;
    }
  }
  var page = document.getElementById("page");
  var main = document.querySelector(".main");
  var keepMain = samePage && main ? main.scrollTop : 0;
  var keepPage = samePage ? page.scrollTop : 0;
  if (!samePage) page.classList.remove("page-enter");
  if (typeof SC.destroyFieldMaps === "function") SC.destroyFieldMaps();
  SC._trackMountGen = (SC._trackMountGen || 0) + 1;
  if (window.TrackingSalesUI && TrackingSalesUI.destroy) TrackingSalesUI.destroy();
  page.innerHTML = html;
  if (document.getElementById("scEdMount") && typeof SC.mountSalesEmployeeDirectory === "function") {
    SC.mountSalesEmployeeDirectory();
  }
  if (!samePage) {
    void page.offsetWidth;
    page.classList.add("page-enter");
  }
  SC.state._paintedHash = hashNow;
  document.querySelectorAll(".menu.open").forEach(function (m) { m.classList.remove("open"); });
  SC.syncThemeIcon();
  SC.icons();
  if (typeof SC.mountFieldWorkMaps === "function") {
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { SC.mountFieldWorkMaps(); });
    });
  }
  if (document.getElementById("salesTrackMount") || document.getElementById("crmTrackingHost")) SC.mountSharedTracking();
  if (h.module === "sales" && h.segs[1] === "returns" && h.segs[2] === "new" && typeof SC.bindReturnNew === "function") SC.bindReturnNew();
  if (h.module === "sales" && h.segs[1] === "returns" && h.segs[2] && h.segs[2] !== "new" && typeof SC.hydrateReturn === "function") SC.hydrateReturn(h.segs[2]);
  if (h.module === "sales" && (h.segs[1] === "opportunities" || h.segs[1] === "inquiries") && h.segs[2] && h.segs[2] !== "new" && typeof SC.hydrateActivities === "function") {
    SC.hydrateActivities(h.segs[2]);
  }
  if (typeof SC.ensurePageData === "function") SC.ensurePageData(h);
  if (h.module === "sales" && h.segs[1] === "quotations" && h.segs[2] === "new" && typeof SC.bindQuoteNew === "function") SC.bindQuoteNew();
  if (h.module === "sales" && (h.segs[1] === "quotations" || h.segs[1] === "email") && typeof SC.quoteRecalc === "function") {
    document.querySelectorAll("[data-quote-editor]").forEach(function (editor) { SC.quoteRecalc(editor); });
  }
  if (main) main.scrollTop = samePage ? keepMain : 0;
  page.scrollTop = samePage ? keepPage : 0;
};

SC.mountSharedTracking = function () {
  var host = document.getElementById("salesTrackMount") || document.getElementById("crmTrackingHost");
  if (!host || host.getAttribute("data-loaded") === "1") return;
  host.setAttribute("data-loaded", "1");
  var gen = SC._trackMountGen || 0;
  var root = (typeof SC.apiBase === "function" ? SC.apiBase() : "/index.php/api/v1/sales/").replace(/\/api\/v1\/sales\/?$/, "/");
  fetch(root + "sales/admin/page/field-tracking", { credentials: "same-origin" }).then(function (res) {
    return res.text();
  }).then(function (html) {
    if (gen !== SC._trackMountGen) return;
    host = document.getElementById("salesTrackMount") || document.getElementById("crmTrackingHost");
    if (!host) return;
    if (!html || html.indexOf("trackingSalesUI") < 0) {
      host.innerHTML = '<div class="card"><div class="card-b">Field tracking view did not load.</div></div>';
      return;
    }
    host.innerHTML = html;
    var el = host.querySelector("#trackingSalesUI");
    if (window.TrackingSalesUI && el) TrackingSalesUI.mount(el);
  }).catch(function () {
    if (gen !== SC._trackMountGen) return;
    var current = document.getElementById("salesTrackMount") || document.getElementById("crmTrackingHost");
    if (current) current.innerHTML = '<div class="card"><div class="card-b">Could not open the Sales tracking view.</div></div>';
  });
};
SC.mountSalesTrackingView = SC.mountSharedTracking;

SC.syncThemeIcon = function () {
  var btn = document.getElementById("themeBtn");
  if (!btn) return;
  var dark = SC.state.theme === "dark";
  btn.innerHTML = dark ? '<i data-lucide="sun"></i>' : '<i data-lucide="moon"></i>';
  btn.title = dark ? "Switch to light theme" : "Switch to dark theme";
};

SC.resolve = function (h) {
  var s = h.segs, q = h.q, m = s[0], p = s[1], id = s[2];

  if (m === "home") {
    if (!SC.moduleEnabled("home")) return SC.noAccess();
    return typeof SC.pages.home === "function" ? SC.pages.home() : SC.empty("Home", "Home dashboard is not loaded.");
  }

  if (m === "crm") {
    if (!SC.moduleEnabled("crm")) return SC.noAccess();
    var crmPath = "#" + (h.path || "crm/dashboard");
    if (h.q && /^[1-9][0-9]*$/.test(String(h.q.session || "")) && /crm\/field-ops\/live$/.test(h.path || "")) {
      crmPath += "?session=" + encodeURIComponent(h.q.session);
    }
    if (p && p !== "dashboard" && !SC.canSee(crmPath)) return SC.noAccess();
    if (p === "dashboard" || !p) return SC.pages.crmDashboard ? SC.pages.crmDashboard() : SC.empty("CRM Dashboard");
    if ((p === "field-ops" || p === "field-tracking") && (id === "overview" || (p === "field-tracking" && id === "overview"))) return SC.pages.crmFieldOverview ? SC.pages.crmFieldOverview() : SC.empty("Field Operations");
    if (p === "field-ops" && id === "live" || (p === "field-tracking" && id === "live")) return SC.pages.crmFieldLive ? SC.pages.crmFieldLive() : SC.empty("Live Tracking");
    if (p === "field-ops" && id === "my" || (p === "field-tracking" && id === "my")) return SC.pages.crmFieldMyWork ? SC.pages.crmFieldMyWork() : SC.empty("My Field Work");
    if (p === "field-ops" && id === "my-claims") return SC.pages.crmFieldMyClaims ? SC.pages.crmFieldMyClaims() : SC.empty("My Claims");
    if (p === "field-ops" && id === "claims") return SC.pages.crmFieldClaims ? SC.pages.crmFieldClaims() : SC.empty("Expense Claims");
    if (p === "field-ops" && id === "settings") {
      location.hash = "#sales/settings?tab=field-tracking";
      return SC.empty("Opening Sales Field Tracking settings…");
    }
    if (p === "field-ops" && id === "reviews") return SC.pages.crmFieldReviews ? SC.pages.crmFieldReviews() : SC.empty("Reviews");
    if (p === "field-ops" && id === "records") return SC.pages.crmFieldRecords ? SC.pages.crmFieldRecords() : SC.empty("Records");
    if ((p === "field-ops" || p === "field-tracking") && id === "job") return SC.pages.crmFieldJobDetail ? SC.pages.crmFieldJobDetail(s[3]) : SC.empty("Visit");
    if (p === "field-ops" && (id === "work" || !id)) return SC.pages.crmFieldTracking ? SC.pages.crmFieldTracking() : SC.empty("Field Work");
    if (p === "field-tracking") return SC.pages.crmFieldTracking ? SC.pages.crmFieldTracking() : SC.empty("Field Work");
    if (p === "field-reports" && id) return SC.pages.crmFieldReportDetail ? SC.pages.crmFieldReportDetail(id) : SC.empty("Session");
    if (p === "field-reports") return SC.pages.crmFieldReports ? SC.pages.crmFieldReports() : SC.empty("Field reports");
    if (p === "leads" && id === "new") return SC.pages.crmLeadNew();
    if (p === "leads" && id) return SC.pages.crmLeadDetail(id);
    if (p === "leads") return SC.pages.crmLeads();
    if (p === "opportunities" && id) return SC.pages.crmOpportunityDetail(id);
    if (p === "opportunities") return SC.pages.crmOpportunities(q);
    if (p === "handoffs") return SC.pages.crmHandoffs ? SC.pages.crmHandoffs() : SC.empty("Handoffs");
    if (p === "contacts" && id) return SC.pages.crmContactDetail(id);
    if (p === "contacts") return SC.pages.crmContacts();
    if (p === "accounts" && id === "new") return SC.pages.crmAccountNew();
    if (p === "accounts" && id) return SC.pages.crmAccountDetail(id);
    if (p === "accounts") return SC.pages.crmAccounts();
    if (p === "users") {
      location.hash = id ? ("#sales/workbench/" + encodeURIComponent(id)) : "#sales/workbench?tab=employees";
      return SC.empty("Opening Team Workbench…");
    }
    if (p === "employees") return SC.pages.salesEmployees ? SC.pages.salesEmployees("crm") : SC.empty("Employee Directory");
    if (p === "activities") return SC.pages.crmActivities();
    if (p === "communications") return SC.pages.crmCommunications();
    if (p === "campaigns" && id) return SC.pages.crmCampaignDetail(id);
    if (p === "campaigns") return SC.pages.crmCampaigns();
    if (p === "sources" && id) return SC.pages.crmSources({ id: id });
    if (p === "sources") return SC.pages.crmSources();
    if (p === "customer-360") return SC.pages.crmCustomer360();
    if (p === "reports" && id) return SC.pages.crmReports(id);
    if (p === "reports") return SC.pages.crmReports();
    if (p === "integrations" && id) return SC.pages.crmIntegrationDetail(id);
    if (p === "integrations") return SC.pages.crmIntegrations();
    if (p === "settings" && id) return SC.pages.crmSettings(id);
    if (p === "settings") return SC.pages.crmSettings();
    return SC.empty("CRM page not found", "#" + h.path);
  }

  if (m === "settings") {
    if (p === "profile") return SC.pages.myProfile();
    if (p === "company") return SC.pages.companySettings();
    if (p === "appearance" || !p) return SC.pages.appearance();
    return SC.pages.myProfile();
  }
  if (m === "sales") {
    if (!SC.moduleEnabled("sales") && p !== "settings") return SC.noAccess();
    if (!SC.canSee("#sales/" + (p || "dashboard")) && p && p !== "dashboard") return SC.noAccess();
    if (p === "dashboard") return typeof SC.pages.salesDashboard === "function" ? SC.pages.salesDashboard() : SC.empty("Sales Dashboard", "Sales pages failed to load. Hard-refresh (Ctrl+F5).");
    if (p === "tasks" && id) return SC.pages.workTaskDetail ? SC.pages.workTaskDetail(id) : SC.empty("Task");
    if (p === "tasks") return SC.pages.workTasks ? SC.pages.workTasks() : SC.empty("Assigned Work");
    if (p === "targets") return SC.pages.workbench ? SC.pages.workbench({ tab: "targets" }) : SC.empty("Targets");
    if (p === "performance") return SC.pages.workbench ? SC.pages.workbench({ tab: "performance" }) : SC.empty("Performance");
    if (p === "workbench" && id) return SC.pages.employeeWorkbench ? SC.pages.employeeWorkbench(id) : SC.empty("Employee");
    if (p === "workbench") return SC.pages.workbench ? SC.pages.workbench() : SC.empty("Team Workbench");
    if (p === "purchase-orders" && id) return SC.pages.purchaseOrderDetail ? SC.pages.purchaseOrderDetail(id) : SC.empty("Customer PO");
    if (p === "purchase-orders") return SC.pages.purchaseOrders ? SC.pages.purchaseOrders() : SC.empty("Customer PO");
    if (p === "contracts" && id) return SC.pages.contractDetail ? SC.pages.contractDetail(id) : SC.empty("Contract");
    if (p === "contracts") return SC.pages.contracts ? SC.pages.contracts() : SC.empty("Contracts");
    if (p === "commercial-reports") return SC.pages.commercialReports ? SC.pages.commercialReports() : SC.empty("Reports");
    if (p === "operations-settings") return SC.pages.opsSettings ? SC.pages.opsSettings() : SC.empty("Settings");
    if (p === "inquiries" && id === "new") return SC.pages.inquiryNew();
    if (p === "inquiries" && id) return SC.pages.inquiryDetail(id);
    if (p === "inquiries") return SC.pages.inquiries();
    if (p === "pipeline") return SC.pages.pipeline();
    if (p === "opportunities" && id === "new") return SC.pages.dealNew();
    if (p === "opportunities" && id) return SC.pages.dealDetail(id, q.tab);
    if (p === "opportunities") return SC.pages.opportunities(q);
    if (p === "quotations" && id === "new") return SC.pages.quoteNew();
    if (p === "quotations" && id) return SC.pages.quoteDetail(id);
    if (p === "quotations") return SC.pages.quotations();
    if (p === "proformas" && id) return SC.pages.proformaDetail(id);
    if (p === "proformas") return SC.pages.proformas();
    if (p === "email") return SC.pages.salesEmail(q);
    if (p === "price-books" && id) return SC.pages.priceBookDetail(id);
    if (p === "price-books") return SC.pages.priceBooks();
    if (p === "products" && id === "new") return SC.pages.productNew();
    if (p === "products" && id) return SC.pages.productDetail(id);
    if (p === "products") return SC.pages.products();
    if (p === "customers" && id === "new") return SC.pages.customerNew();
    if (p === "customers" && id) return SC.pages.salesCustomer(id, q.tab);
    if (p === "customers") return SC.pages.customers();
    if (p === "orders" && id === "new") return SC.pages.orderNew();
    if (p === "orders" && id) return SC.pages.orderDetail(id, q.tab);
    if (p === "orders") return SC.pages.orders();
    if (p === "invoices" && id) return SC.pages.invoiceDetail(id);
    if (p === "invoices") return SC.pages.invoices();
    if (p === "payments" && id) return SC.pages.paymentDetail(id);
    if (p === "payments") return SC.pages.payments();
    if (p === "deliveries" && id) return SC.pages.deliveryDetail(id);
    if (p === "deliveries") return SC.pages.deliveries();
    if (p === "field-tracking") return '<div id="salesTrackMount"><p class="page-sub">Loading field tracking…</p></div>';
    if (p === "returns" && id === "new") return SC.pages.returnNew(q);
    if (p === "returns" && id) return SC.pages.returnDetail(id);
    if (p === "returns") return SC.pages.returns();
    if (p === "support" && id) return SC.pages.supportDetail(id);
    if (p === "support") return SC.pages.support();
    if (p === "targets") return SC.pages.targets();
    if (p === "forecasts") return SC.pages.forecasts();
    if (p === "performance") return SC.pages.performance();
    if (p === "activities") return SC.pages.salesActivities(q.tab);
    if (p === "approvals") return SC.pages.approvals();
    if (p === "reports" && id) return SC.pages.salesReports(id);
    if (p === "reports") return SC.pages.salesReports();
    if (p === "integrations") return SC.pages.salesIntegrations();
    if (p === "settings") return SC.pages.salesSettings(q.tab);
    if (p === "employees") return SC.pages.salesEmployees ? SC.pages.salesEmployees("sales") : SC.empty("Employee Directory");
  }
  return SC.empty("Page not found", "#" + h.path);
};

SC.searchIndex = function (q) {
  q = (q || "").toLowerCase().trim();
  if (q.length < 2) return [];
  var groups = [];
  function add(label, items) { if (items.length) groups.push({ label: label, items: items }); }
  add("Inquiries", SC_DATA.inquiries.filter(function (i) { return (i.company + i.contact + i.id).toLowerCase().indexOf(q) >= 0; }).slice(0, 4).map(function (i) {
    return { title: i.company, sub: i.id + " · " + i.contact, href: "#sales/inquiries/" + i.id };
  }));
  add("Opportunities", SC_DATA.opportunities.filter(function (o) { return (o.name + o.company + o.id).toLowerCase().indexOf(q) >= 0; }).slice(0, 4).map(function (o) {
    return { title: o.name, sub: o.id + " · " + o.company, href: "#sales/opportunities/" + o.id };
  }));
  add("Customers", SC_DATA.customers.filter(function (c) { return (c.name + c.id).toLowerCase().indexOf(q) >= 0; }).slice(0, 4).map(function (c) {
    return { title: c.name, sub: c.id, href: "#sales/customers/" + c.id };
  }));
  add("Quotations", SC_DATA.quotes.filter(function (x) { return (x.id + x.customer).toLowerCase().indexOf(q) >= 0; }).slice(0, 3).map(function (x) {
    return { title: x.id, sub: x.customer, href: "#sales/quotations/" + x.id };
  }));
  add("Orders", SC_DATA.orders.filter(function (x) { return (x.id + x.customer).toLowerCase().indexOf(q) >= 0; }).slice(0, 3).map(function (x) {
    return { title: x.id, sub: x.customer, href: "#sales/orders/" + x.id };
  }));
  add("Invoices", SC_DATA.invoices.filter(function (x) { return (x.id + x.customer).toLowerCase().indexOf(q) >= 0; }).slice(0, 3).map(function (x) {
    return { title: x.id, sub: x.customer, href: "#sales/invoices/" + x.id };
  }));
  return groups;
};

SC.showSearch = function (q) {
  var box = document.getElementById("searchResults");
  var groups = SC.searchIndex(q);
  if (!groups.length) { box.classList.remove("open"); box.innerHTML = ""; return; }
  box.innerHTML = groups.map(function (g) {
    return '<div class="search-group">' + g.label + "</div>" + g.items.map(function (it) {
      return '<div class="search-item" data-go="' + it.href + '"><span>' + SC.esc(it.title) + "</span><small>" + SC.esc(it.sub) + "</small></div>";
    }).join("");
  }).join("");
  box.classList.add("open");
};

SC.wonModal = function (id) {
  var o = SC.oppById(id) || {};
  SC.modal("Mark Deal Won",
    '<div class="form-grid">' +
    '<div class="field"><label class="req">Final Deal Value</label><input class="input" id="wonValue" value="' + (o.offer || o.amount || "") + '"></div>' +
    '<div class="field"><label>Products</label><input class="input" id="wonProducts" value="' + SC.esc((o.qty ? o.qty + " " : "") + (o.product || "")) + '"></div>' +
    '<div class="field"><label>Customer PO</label><input class="input" id="wonPo" value="' + SC.esc(o.po || "PO-ABC-2256") + '"></div>' +
    '<div class="field"><label>Expected Delivery</label><input class="input" id="wonDelivery" type="date" value="2026-10-15"></div>' +
    '</div>' +
    "<p class=\"page-sub\" style=\"margin-top:10px\">Deal Won creates the Customer. Quotation / negotiation alone do not.</p>",
    '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-ok" data-action="do-won" data-id="' + id + '">Confirm Deal Won</button>'
  );
};

SC.lostModal = function (id) {
  var o = SC.oppById(id) || {};
  var reasons = ["", "Price", "Competitor", "No Budget", "Purchase Cancelled", "Product Mismatch", "Decision Delayed", "No Response", "Other"];
  SC.modal("Mark Lost",
    '<div class="form-grid">' +
    '<div class="field"><label class="req">Loss reason</label><select class="select" style="width:100%" id="lostReason">' +
    reasons.map(function (r) { return "<option" + (r ? "" : " value=\"\"") + ">" + (r || "Select a reason") + "</option>"; }).join("") + "</select></div>" +
    '<div class="field"><label>Competitor</label><input class="input" id="lostComp" value="' + SC.esc(o.competitor || "") + '"></div>' +
    '<div class="field"><label>Lost value</label><input class="input" id="lostValue" value="' + (o.amount || "") + '"></div>' +
    '<div class="field"><label>Revisit date</label><input class="input" id="lostRevisit" type="date" value="2026-11-01"></div>' +
    '<div class="field full"><label>Remarks</label><textarea class="textarea" id="lostNotes"></textarea></div></div>' +
    "<p class=\"page-sub\">A lost opportunity does not create a Customer.</p>",
    '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-danger" data-action="do-lost" data-id="' + id + '">Confirm Lost</button>'
  );
};

SC.bind = function () {
  document.addEventListener("click", function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var liveLink = e.target.closest && e.target.closest("a[href], [data-go]");
    if (!liveLink) return;
    var liveHref = liveLink.getAttribute("data-go") || liveLink.getAttribute("href") || "";
    if (liveHref !== "#crm/field-ops/live" && liveHref.indexOf("#crm/field-ops/live?") !== 0) return;
    e.preventDefault();
    if ((location.hash || "") !== liveHref) location.hash = liveHref;
    else if (typeof SC.route === "function") SC.route();
  }, true);
  document.body.addEventListener("click", function (e) {
    if (e.target.closest("#searchResults") && e.target.closest("[data-go]")) {
      e.preventDefault();
      location.hash = e.target.closest("[data-go]").getAttribute("data-go");
      document.getElementById("searchResults").classList.remove("open");
      return;
    }
    if (!e.target.closest(".dropdown")) {
      document.querySelectorAll(".menu.open").forEach(function (m) { m.classList.remove("open"); });
    }
    if (e.target.id === "modalBack") SC.closeModal();
    if (e.target.id === "drawerBack") SC.closeDrawer();
    if (e.target.closest("[data-close-drawer]")) { SC.closeDrawer(); return; }
    if (e.target.closest("[data-close-modal]")) {
      var actOnClose = e.target.closest("[data-action]");
      if (actOnClose) SC.handleAction(actOnClose.getAttribute("data-action"), actOnClose);
      SC.closeModal();
      return;
    }

    if (SC._kanbanDidDrag) {
      SC._kanbanDidDrag = false;
      if (e.target.closest("[data-kanban-id],.k-card,[data-go]")) {
        e.preventDefault();
        return;
      }
    }

    var go = e.target.closest("[data-go]");
    if (go) {
      e.preventDefault();
      location.hash = go.getAttribute("data-go");
      document.getElementById("searchResults").classList.remove("open");
      document.querySelectorAll(".menu.open").forEach(function (m) { m.classList.remove("open"); });
      return;
    }

    var actEl = e.target.closest("[data-action]");
    var act = actEl && actEl.getAttribute("data-action");
    if (act) {
      if (act === "rpt-fav" || act.indexOf("rpt-") === 0) {
        e.preventDefault();
        e.stopPropagation();
      }
      SC.handleAction(act, actEl);
      return;
    }
  });

  document.body.addEventListener("change", function (e) {
    var el = e.target;
    if (el.matches && el.matches("[data-doc-file]")) {
      var file = el.files && el.files[0];
      if (!file || !SC.api) return;
      var kind = el.getAttribute("data-doc-file-kind") || "photo";
      var key = el.getAttribute("data-doc-file");
      var fd = new FormData();
      fd.append("file", file);
      fd.append("kind", kind);
      SC.api("media/document-file", { method: "POST", body: fd }).then(function (data) {
        var hidden = el.parentNode && el.parentNode.querySelector('[data-doc-field="' + key + '"]');
        if (hidden) hidden.value = (data && data.url) || "";
        SC.toast("File attached. Save the quotation to keep it.");
      }).catch(function (err) { SC.toast((err && err.message) || "Upload failed", true); });
      return;
    }
    if (el.matches && el.matches("[data-email-attach]")) {
      var emFile = el.files && el.files[0];
      var emId = el.getAttribute("data-email-attach");
      if (!emFile || !emId || !SC.api) return;
      var emFd = new FormData();
      emFd.append("file", emFile);
      SC.api("email-templates/" + encodeURIComponent(emId) + "/files", { method: "POST", body: emFd }).then(function (data) {
        var box = document.getElementById("em_files");
        if (box) box.innerHTML = SC.emailFilesHtml(emId, (data && data.files) || []);
        if (typeof SC.icons === "function") SC.icons();
        el.value = "";
        SC.toast("File attached to this email template");
      }).catch(function (err) { SC.toast((err && err.message) || "Could not attach the file", true); });
      return;
    }
    if (el.matches && el.matches("[data-email-slot-file]")) {
      var slotFile = el.files && el.files[0];
      var slotKind = el.getAttribute("data-email-slot-file");
      var slotIndex = parseInt(el.getAttribute("data-index"), 10) || 0;
      var slotTid = el.getAttribute("data-id");
      if (!slotFile) return;
      var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
      var prev = (slotKind === "doc" ? layout.docs[slotIndex] : layout.images[slotIndex]) || {};
      var localUrl = (window.URL && URL.createObjectURL) ? URL.createObjectURL(slotFile) : "";
      var applySlot = function (item) {
        layout = SC.emailNormalizeLayout(SC.state.emailLayout || layout);
        if (slotKind === "doc") layout.docs[slotIndex] = item;
        else layout.images[slotIndex] = item;
        SC.state.emailLayout = layout;
        if (typeof SC.redrawEmailMediaBoard === "function") SC.redrawEmailMediaBoard();
      };
      var localItem = {
        url: localUrl,
        path: "",
        name: slotFile.name,
        file_id: 0,
        size: prev.size || "md",
        fit: prev.fit || "cover",
        zoom: prev.zoom || 100
      };
      applySlot(localItem);
      if (!slotTid) {
        SC.state.emailPending = SC.state.emailPending || {};
        SC.state.emailPending[(slotKind || "image") + ":" + slotIndex] = slotFile;
        SC.toast("Picture added. Save the template to keep it in the email.");
        return;
      }
      var slotFd = new FormData();
      slotFd.append("file", slotFile);
      SC.api("email-templates/" + encodeURIComponent(slotTid) + "/files", { method: "POST", body: slotFd }).then(function (data) {
        var files = (data && data.files) || [];
        var last = files.length ? files[files.length - 1] : null;
        var url = typeof SC.emailPublicUrl === "function"
          ? SC.emailPublicUrl((last && last.url) || "", (last && last.file_path) || "")
          : ((last && last.url) || "");
        applySlot({
          url: url || localUrl,
          path: (last && last.file_path) || "",
          name: (last && last.file_name) || slotFile.name,
          file_id: (last && last.id) || 0,
          size: localItem.size,
          fit: localItem.fit,
          zoom: localItem.zoom
        });
        if (typeof SC.emailQuickSaveLayout === "function") SC.emailQuickSaveLayout();
        SC.toast("Picture added in the email preview");
      }).catch(function (err) {
        SC.state.emailPending = SC.state.emailPending || {};
        SC.state.emailPending[(slotKind || "image") + ":" + slotIndex] = slotFile;
        SC.toast((err && err.message) || "Saved in the preview. Click Save template to keep the file.", true);
      });
      return;
    }
    if (el.id === "em_import_file") {
      var jsonFile = el.files && el.files[0];
      if (!jsonFile) return;
      var reader = new FileReader();
      reader.onload = function () {
        try {
          var parsed = JSON.parse(String(reader.result || "{}"));
          var items = Array.isArray(parsed.items) ? parsed.items : (Array.isArray(parsed) ? parsed : []);
          if (!items.length) { SC.toast("No templates in this file", true); return; }
          SC.api("email-templates/import", { method: "POST", body: { items: items } }).then(function (data) {
            SC.state.emailTemplates = null;
            SC.state.emailTemplatesLoading = false;
            SC.toast("Imported " + ((data && data.count) || items.length) + " email templates");
            SC.route();
          }).catch(function (err) { SC.toast((err && err.message) || "Import failed", true); });
        } catch (e) {
          SC.toast("This file is not valid JSON", true);
        }
      };
      reader.readAsText(jsonFile);
      return;
    }
    if (el.id === "em_img_count" || el.id === "em_doc_count") {
      if (typeof SC.handleAction === "function") SC.handleAction("email-slots-apply", el);
      return;
    }
    if (el.matches && el.matches("[data-email-inline]")) {
      var pic = el.files && el.files[0];
      if (!pic || !SC.api) return;
      var picFd = new FormData();
      picFd.append("file", pic);
      picFd.append("kind", "photo");
      SC.api("media/document-file", { method: "POST", body: picFd }).then(function (data) {
        var editor = document.getElementById("em_body");
        if (editor && data && data.url) {
          editor.focus();
          document.execCommand("insertImage", false, data.url);
        }
        el.value = "";
        SC.toast("Picture added in the message");
      }).catch(function (err) { SC.toast((err && err.message) || "Could not insert the picture", true); });
      return;
    }
    if (el.matches && el.matches("[data-doc-asset]")) {
      var asset = el.files && el.files[0];
      if (!asset || !SC.api) return;
      var assetKind = el.getAttribute("data-doc-asset");
      var fd2 = new FormData();
      fd2.append("file", asset);
      fd2.append("kind", assetKind === "pdf" ? "pdf" : "logo");
      SC.api("media/document-file", { method: "POST", body: fd2 }).then(function (data) {
        var body = { entity_type: el.getAttribute("data-entity") || "quote", template_id: el.getAttribute("data-template") || 0 };
        if (assetKind === "pdf") body.pdf_path = (data && data.url) || "";
        else body.logo_path = (data && data.url) || "";
        return SC.api("document-layout/apply", { method: "POST", body: body });
      }).then(function (data) {
        if (!data) return;
        SC.state.docLayout = null;
        SC.state.docPreviewHtml = data.html || "";
        SC.toast("File added to the document. Preview updated.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Upload failed", true); });
      return;
    }
    if (el.id === "c360Pick") {
      location.hash = "#crm/customer-360?lead=" + encodeURIComponent(el.value);
      return;
    }
    if (el.matches("[data-qual-key]")) {
      var lid = el.getAttribute("data-lead-id");
      var lead = SC.crmLeadById(lid);
      if (lead) {
        lead.qualification = lead.qualification || {};
        lead.qualification[el.getAttribute("data-qual-key")] = !!el.checked;
        lead.lead_score = typeof SC.weightedQualScore === "function" ? SC.weightedQualScore(lead) : SC.qualScore(lead);
        SC.upsertItem("crmLeads", lead);
        var hash = location.hash || "";
        if (hash.indexOf("tab=qualify") >= 0) SC.route();
      }
      return;
    }
    if (el.matches("[data-period]")) SC.state.period = el.value;
    if (el.matches("[data-team]")) SC.state.team = el.value;
    if (el.matches("[data-owner]")) SC.state.owner = el.value;
    if (el.matches("[data-territory]")) SC.state.territory = el.value;
    if (el.matches("[data-sales-type]")) {
      SC.state.salesType = el.value;
      var onDash = (location.hash || "").indexOf("/dashboard") >= 0;
      if (onDash && (location.hash || "").indexOf("#sales/") === 0 && typeof SC.loadSalesDashboard === "function") {
        SC.state.loadedLists.dashboard = false;
        if (typeof SC.saveScope === "function") SC.saveScope();
        SC.loadSalesDashboard(SC.state.salesPeriod);
        return;
      }
      if (onDash && (location.hash || "").indexOf("#crm/") === 0) {
        SC.state.loadedLists.crmDashboard = false;
      }
    }
    if (el.matches("[data-source]")) SC.state.source = el.value;
    if (el.matches("[data-period],[data-team],[data-owner],[data-territory],[data-sales-type],[data-source]") && typeof SC.saveScope === "function") SC.saveScope();
    if (el.matches("[data-product]")) SC.state.product = el.value;
    if (el.matches("[data-customer]")) SC.state.customer = el.value;
    if (el.matches("[data-crm-sort]")) { SC.state.crmSort = el.value; SC.route(); return; }
    if (el.matches("[data-crm-temp]")) { SC.state.crmTemp = el.value; SC.route(); return; }
    if (el.matches("[data-crm-view-saved]")) {
      if (typeof SC.applySavedCrmView === "function") {
        SC.applySavedCrmView(el.value);
        return;
      }
      SC.state.crmSavedView = el.value;
      if (el.value === "Hot Leads") SC.state.crmTemp = "Hot";
      else if (el.value === "Converted") SC.state.crmStatus = "Converted";
      else if (el.value === "Follow-ups Due") { SC.state.crmStatus = ""; SC.state.crmTemp = ""; }
      else { SC.state.crmStatus = ""; SC.state.crmTemp = ""; }
      SC.route();
      return;
    }
    if (el.matches("[data-period]") && el.value === "Custom Range") {
      SC.modal("Custom date range",
        '<div class="form-grid"><div class="field"><label>From</label><input class="input" type="date" id="fromD" value="2026-08-01"></div>' +
        '<div class="field"><label>To</label><input class="input" type="date" id="toD" value="2026-08-31"></div></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-close-modal data-action="toast-range">Apply</button>'
      );
    }
    if (el.matches("[data-role]")) {
      if (SC.erpMode && SC.erpMode()) {
        // Only allow switching among assigned ERP roles — never invent permissions.
        var opt = el.options[el.selectedIndex];
        var next = el.value;
        var allowed = (window.SALES_BOOTSTRAP.assigned_roles || []).some(function (r) {
          return String(r.role_name) === String(next);
        });
        if (!allowed || el.disabled) return;
        SC.state.role = next;
        if (opt && opt.getAttribute("data-role-key")) {
          SALES_BOOTSTRAP.role_key = opt.getAttribute("data-role-key");
          if (SALES_BOOTSTRAP.user) SALES_BOOTSTRAP.user.role_key = SALES_BOOTSTRAP.role_key;
        }
        SALES_BOOTSTRAP.role_name = next;
        if (SALES_BOOTSTRAP.user) SALES_BOOTSTRAP.user.role = next;
        SC.toast("Viewing as assigned role: " + next);
        SC.route();
        return;
      }
      SC.state.role = el.value;
      localStorage.setItem("sc_role", el.value);
      SC.toast("Role view: " + el.value);
    }
    if (el.matches("#accentCustom")) {
      SC.state.appearance.accent = "custom";
      SC.state.appearance.accentHex = el.value;
      SC.saveAppearance();
      SC.applyAppearance();
      document.querySelectorAll("[data-appear='accent']").forEach(function (x) { x.classList.remove("selected"); });
      var wrap = el.closest(".swatch-custom");
      if (wrap) wrap.classList.add("selected");
      return;
    }
    if (el.matches("[data-check-all]")) {
      document.querySelectorAll(".row-check").forEach(function (c) { c.checked = el.checked; });
    }
    if (el.closest(".toolbar") || el.matches("[data-sales-type],[data-role],[data-source],[data-owner],[data-period]")) SC.route();
  });

  document.body.addEventListener("input", function (e) {
    if (e.target.id === "globalSearch") SC.showSearch(e.target.value);
    if (e.target.matches("[data-integ-filter]")) {
      var q = String(e.target.value || "").toLowerCase();
      document.querySelectorAll("#integNav .integ-nav-item").forEach(function (item) {
        item.style.display = !q || item.textContent.toLowerCase().indexOf(q) >= 0 ? "" : "none";
      });
    }
    if (e.target.matches("[data-setup-filter]")) {
      var sq = String(e.target.value || "").toLowerCase();
      document.querySelectorAll("#setupGrid .setup-link").forEach(function (item) {
        item.style.display = !sq || item.textContent.toLowerCase().indexOf(sq) >= 0 ? "" : "none";
      });
      document.querySelectorAll("#setupGrid .setup-col").forEach(function (col) {
        var any = Array.prototype.some.call(col.querySelectorAll(".setup-link"), function (a) {
          return a.style.display !== "none";
        });
        col.style.display = any ? "" : "none";
      });
    }
    if (e.target.id === "accentCustom") {
      var wrap = e.target.closest(".swatch-custom");
      if (wrap) wrap.style.background = e.target.value;
      SC.state.appearance.accent = "custom";
      SC.state.appearance.accentHex = e.target.value;
      SC.saveAppearance();
      SC.applyAppearance();
      document.querySelectorAll("[data-appear='accent']").forEach(function (x) { x.classList.remove("selected"); });
      if (wrap) wrap.classList.add("selected");
    }
    if (e.target.matches("[data-list-q]")) {
      SC.state.q = e.target.value;
      clearTimeout(SC._qT);
      SC._qT = setTimeout(function () { SC.route(); }, 220);
    }
  });

  document.body.addEventListener("change", function (e) {
    if (e.target && e.target.matches && e.target.matches(".media-file-input")) {
      SC.handleMediaFileChange(e.target);
    }
    if (e.target && e.target.id === "pipelineTypeSelect") {
      var cfg = SC.collectSalesSettingsFromDom("pipeline", SC.loadSalesSettings());
      SC.state.salesSettingsDb = cfg;
      SC.applySalesSettings(cfg);
      SC.state.settingsPipelineKey = e.target.value;
      SC.route();
    }
    if (e.target && e.target.id === "c360Account") {
      location.hash = "#crm/customer-360?account=" + encodeURIComponent(e.target.value);
    }
    if (e.target && e.target.matches && e.target.matches("[data-rpt-period]")) {
      SC.ensureReportState().period = e.target.value;
      SC.saveReportState();
      if (e.target.value === "Custom Range") {
        var saved = SC.ensureReportState();
        SC.modal("Custom date range",
          '<div class="form-grid"><div class="field"><label>From</label><input class="input" type="date" id="fromD" value="' + SC.esc(saved.customFrom || "") + '"></div>' +
          '<div class="field"><label>To</label><input class="input" type="date" id="toD" value="' + SC.esc(saved.customTo || "") + '"></div></div>',
          '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-close-modal data-action="toast-range">Apply</button>'
        );
      }
      SC.route();
    }
    if (e.target && e.target.matches && e.target.matches("[data-rpt-filter]")) {
      SC.setReportFilter(e.target.getAttribute("data-rpt-filter"), e.target.value);
      SC.route();
    }
    if (e.target && e.target.matches && e.target.matches("[data-rpt-compare]")) {
      SC.ensureReportState().compare = e.target.value;
      SC.saveReportState();
      SC.route();
    }
    if (e.target && e.target.matches && e.target.matches("[data-rpt-table-search]")) {
      SC.ensureReportState().tableSearch = e.target.value;
      SC.ensureReportState().page = 1;
      SC.saveReportState();
      clearTimeout(SC._rptSearchT);
      SC._rptSearchT = setTimeout(function () { SC.route(); }, 200);
    }
  });

  document.getElementById("globalSearch").addEventListener("focus", function () {
    if (this.value.length >= 2) SC.showSearch(this.value);
  });
  document.addEventListener("click", function (e) {
    if (!e.target.closest(".search-wrap")) document.getElementById("searchResults").classList.remove("open");
  });

  window.addEventListener("hashchange", SC.route);
  SC.bindKanban();
};

SC.selectedCrmLeadIds = function () {
  var ids = [];
  document.querySelectorAll(".row-check:checked").forEach(function (c) {
    var id = c.getAttribute("data-id") || (c.closest("tr") && c.closest("tr").getAttribute("data-row-id"));
    if (id) ids.push(id);
  });
  return ids;
};

SC.deliveryConfirmBody = function () {
  return SC.field("POD / signed document ref", "pod", "") +
    '<div class="field"><label>Proof of delivery</label>' +
    '<input class="input" id="podFile" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif,.doc,.docx,image/*,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" onchange="var n=document.getElementById(\'podFileName\'); if(n) n.textContent=this.files&&this.files[0]?this.files[0].name:\'No file chosen\';">' +
    '<p class="page-sub" id="podFileName" style="margin:6px 0 0">No file chosen. Upload a photo, PDF, or document, up to 8 MB.</p></div>' +
    SC.field("Note", "delNote", "Customer confirmed delivery");
};

SC.handleAction = function (act, el) {
  var id = el && el.getAttribute("data-id");
  if (!id && typeof SC.currentRecord === "function") {
    var rec = SC.currentRecord();
    if (rec) id = rec.id;
  }
  var map = {
    "sales-emp-verify": function () { if (SC.verifySalesEmployee) SC.verifySalesEmployee(); },
    "sales-emp-save": function () { if (SC.saveSalesEmployee) SC.saveSalesEmployee(); },
    "sales-emp-reload": function () {
      SC.state = SC.state || {};
      SC.state.salesEmployeeDirectory = null;
      SC.state.salesEmployeeDirectoryError = "";
      SC.route();
    },
    "mark-won": function () { SC.wonModal(id); },
    "do-won": function () {
      var o = SC.oppById(id);
      if (!o) return;
      var val = document.getElementById("wonValue");
      var offer = val ? Number(val.value || o.offer || o.amount) : (o.offer || o.amount);
      if (SC.useMockJourney && SC.useMockJourney()) {
        var won = SC.mockMarkWon(id, {
          final_value: offer,
          po: SC.inputVal("wonPo"),
          delivery: SC.inputVal("wonDelivery")
        });
        if (won.error) { SC.toast(won.error, true); return; }
        SC.closeModal();
        SC.modal("DEAL WON",
          "<p>Customer Created Successfully</p>" +
          "<p><strong>Customer:</strong> " + SC.esc(won.customer.id) + "<br>" + SC.esc(won.customer.name) + "</p>" +
          (won.opportunity.crmLeadId
            ? "<p class=\"page-sub\">CRM Lead " + SC.esc(won.opportunity.crmLeadId) + " updated to Converted / Sale Won.</p>"
            : ""),
          '<a class="btn" href="#sales/customers/' + encodeURIComponent(won.customer.id) + '" data-close-modal>View Customer</a>' +
          '<a class="btn btn-primary" href="#sales/orders/new?opp=' + encodeURIComponent(won.opportunity.id) + '" data-close-modal>Create Sales Order</a>' +
          (won.opportunity.crmLeadId
            ? '<a class="btn" href="#crm/leads/' + encodeURIComponent(won.opportunity.crmLeadId) + '" data-close-modal>View CRM Lead</a>'
            : "")
        );
        return;
      }
      var pick = SC.inputVal("wonCust");
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("opportunities/" + encodeURIComponent(id) + "/win", { method: "POST", body: {
        final_value: offer,
        customer_id: pick && pick !== "new" ? pick : "",
        customer_name: o.customer || o.company,
        phone: o.phone,
        email: o.email
      }}).then(function (row) {
        var cust = row && row.customer && typeof row.customer === "object" ? row.customer : null;
        if (cust) {
          SC.invalidateList("customers");
          SC.upsertItem("customers", cust);
          row.customer = cust.name;
          row.customerId = cust.id;
          row.prospect = false;
        }
        SC.invalidateList("opportunities");
        SC.upsertItem("opportunities", row);
        SC.closeModal();
        SC.modal("Opportunity won",
          cust
            ? "<p>Linked to customer <strong>" + SC.esc(cust.id) + "</strong><br>" + SC.esc(cust.name) + "</p>"
            : "<p>Opportunity marked Won</p>",
          (cust ? '<a class="btn" href="#sales/customers/' + encodeURIComponent(cust.id) + '" data-close-modal>View Customer</a>' : "") +
          '<a class="btn btn-primary" href="#sales/orders/new?opp=' + encodeURIComponent(row.id || id) + '" data-close-modal>Create Sales Order</a>'
        );
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to mark won", true); });
    },
    "mark-lost": function () { SC.lostModal(id); },
    "do-lost": function () {
      var reason = SC.inputVal("lostReason");
      if (!reason || reason === "Select a reason") { SC.toast("Loss reason is required", true); return; }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var lost = SC.mockMarkLost(id, {
          reason: reason,
          competitor: SC.inputVal("lostComp")
        });
        if (lost.error) { SC.toast(lost.error, true); return; }
        SC.closeModal();
        SC.toast("Opportunity LOST · Customer not created · CRM updated");
        SC.route();
        return;
      }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("opportunities/" + encodeURIComponent(id) + "/lose", { method: "POST", body: {
        reason: reason,
        competitor: SC.inputVal("lostComp"),
        notes: SC.inputVal("lostNotes")
      }}).then(function (row) {
        SC.invalidateList("opportunities");
        SC.upsertItem("opportunities", row);
        SC.closeModal();
        SC.toast("Opportunity marked Lost · customer not created");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to mark lost", true); });
    },
    "save-inquiry": function () {
      var company = SC.inputVal("company");
      if (!company) { SC.toast("Buyer / company name is required", true); return; }
      SC.saveAndGo("inquiries", {
        company: company,
        contact: SC.inputVal("contact"),
        phone: SC.inputVal("phone"),
        email: SC.inputVal("email"),
        product: SC.inputVal("product"),
        qty: Number(SC.inputVal("qty") || 1),
        budget: Number(SC.inputVal("budget") || 0),
        purchase: SC.inputVal("purchase"),
        territory: SC.inputVal("territory") || "West",
        source: SC.inputVal("source") || "Website",
        origin_module: "sales"
      }, "inquiries", "#sales/inquiries/", "Inquiry saved");
    },
    "field-track-start": function () {
      if (!SC.crmApi) return;
      SC.crmApi("field-tracking/start", { method: "POST", body: { purpose: "field_work" } }).then(function (data) {
        SC.state.fieldSession = data;
        SC.state.fieldTrackCurrent = Object.assign({}, SC.state.fieldTrackCurrent || {}, { session: data });
        SC.fieldTrackStopWatch();
        if (data && data.id) SC.fieldTrackWatch(data.id);
        SC.toast("Field tracking started. Keep GPS on.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not start tracking", true); });
    },
    "field-job-start": function () {
      if (!SC.crmApi) return;
      var jid = el && el.getAttribute("data-id");
      SC.crmApi("field-tracking/start", { method: "POST", body: { purpose: "field_work", assignment_id: Number(jid || 0) } }).then(function (data) {
        SC.state.fieldSession = data;
        SC.state.fieldTrackCurrent = Object.assign({}, SC.state.fieldTrackCurrent || {}, { session: data });
        SC.fieldTrackStopWatch();
        if (data && data.id) SC.fieldTrackWatch(data.id);
        var dir = data && (data.maps_dir_url || (data.job && data.job.maps_dir_url));
        if (dir) window.open(dir, "_blank", "noopener");
        SC.toast("Visit started. Maps opened to the site.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not start this visit", true); });
    },
    "field-job-assign": function () {
      if (!SC.crmApi) return;
      var title = ((document.getElementById("fieldJobTitle") && document.getElementById("fieldJobTitle").value) || "").trim();
      var site = ((document.getElementById("fieldJobSite") && document.getElementById("fieldJobSite").value) || "").trim();
      var uid = (document.getElementById("fieldJobUser") && document.getElementById("fieldJobUser").value) || "";
      uid = String(uid).replace(/\D/g, "");
      if (!title) title = site;
      if (!title) { SC.toast("Enter a job title or site name.", true); return; }
      if (!uid) { SC.toast("Choose an employee.", true); return; }
      SC.crmApi("field-tracking/jobs", { method: "POST", body: {
        title: title,
        assigned_user_id: Number(uid),
        manager_user_id: Number((document.getElementById("fieldJobManager") && document.getElementById("fieldJobManager").value) || uid),
        work_type: (document.getElementById("fieldJobType") && document.getElementById("fieldJobType").value) || "General",
        site_name: (document.getElementById("fieldJobSite") && document.getElementById("fieldJobSite").value) || "",
        customer_name: (document.getElementById("fieldJobCustomer") && document.getElementById("fieldJobCustomer").value) || "",
        address: (document.getElementById("fieldJobAddress") && document.getElementById("fieldJobAddress").value) || "",
        dest_lat: (document.getElementById("fieldJobLat") && document.getElementById("fieldJobLat").value) || "",
        dest_lng: (document.getElementById("fieldJobLng") && document.getElementById("fieldJobLng").value) || "",
        planned_date: (document.getElementById("fieldJobDate") && document.getElementById("fieldJobDate").value) || "",
        trip_end_date: (document.getElementById("fieldJobEnd") && document.getElementById("fieldJobEnd").value) || "",
        notes: (document.getElementById("fieldJobNotes") && document.getElementById("fieldJobNotes").value) || ""
      } }).then(function () {
        SC.toast("Field work assigned.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not assign field work", true); });
    },
    "field-job-review": function () {
      if (!SC.crmApi) return;
      var jid = el && el.getAttribute("data-id");
      var decision = (el && el.getAttribute("data-decision")) || "approve";
      SC.crmApi("field-tracking/jobs/" + encodeURIComponent(jid) + "/review", { method: "POST", body: { decision: decision } }).then(function () {
        SC.toast(decision === "return" ? "Visit returned to the employee." : "Visit approved.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.state.fieldJobDetail = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not review the visit", true); });
    },
    "field-claim-refresh": function () {
      SC.state.fieldTrackRefresh = true;
      SC.state.fieldTrackCurrent = null;
      SC.route();
    },
    "field-claim-add": function () {
      SC.state.claimModal = true;
      SC.route();
    },
    "field-claim-cancel": function () {
      SC.state.claimModal = false;
      if (SC._attachFiles) SC._attachFiles.fieldClaimFiles = [];
      SC.route();
    },
    "field-claim-open": function () {
      SC.state.claimId = el && el.getAttribute("data-id");
      SC.state.claimPane = "overview";
      SC.route();
    },
    "field-claim-filter": function () {
      SC.state.claimTab = (el && el.getAttribute("data-id")) || "all";
      SC.route();
    },
    "field-claim-pane": function () {
      SC.state.claimPane = (el && el.getAttribute("data-id")) || "overview";
      SC.route();
    },
    "field-report-apply": function () {
      SC.state.fieldReportFilters = {
        from: (document.getElementById("frFrom") && document.getElementById("frFrom").value) || "",
        to: (document.getElementById("frTo") && document.getElementById("frTo").value) || ""
      };
      SC.state.fieldTrackReport = null;
      SC.route();
    },
    "open-live-tracking": function () {
      var raw = el && el.getAttribute("data-tracking-session");
      var hash = "#crm/field-ops/live";
      if (raw && /^[1-9][0-9]*$/.test(String(raw))) hash += "?session=" + raw;
      if ((location.hash || "") === hash) SC.route();
      else location.hash = hash;
    },
    "field-alert-ack": function () {
      var alertId = el && el.getAttribute("data-id");
      var note = ((document.getElementById("fieldAlertNote") || document.getElementById("ft_ack_" + alertId) || {}).value) || "";
      var call = SC.crmApi
        ? SC.crmApi("field-tracking/alerts/" + encodeURIComponent(alertId) + "/acknowledge", { method: "POST", body: { note: note } })
        : SC.api("field-tracking/alerts/" + encodeURIComponent(alertId) + "/acknowledge", { method: "POST", body: { note: note } });
      call.then(function () {
        SC.toast("Notice acknowledged. This is not a finding of misconduct.");
        SC.state.fieldPolicyAlertsLoaded = false;
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not acknowledge the notice", true); });
    },
    "field-alert-review": function () {
      var alertId = el && el.getAttribute("data-id");
      var note = ((document.getElementById("ft_review_" + alertId) || {}).value) || "";
      SC.api("field-tracking/alerts/" + encodeURIComponent(alertId) + "/review", { method: "POST", body: { note: note } }).then(function () {
        SC.toast("Notice reviewed. An alert is not proof of misconduct.");
        SC.state.fieldPolicyAlertsLoaded = false;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not review the notice", true); });
    },
    "field-claim-save": function () {
      if (!SC.crmApi) return;
      var jobEl = document.getElementById("fieldClaimJob");
      var title = (document.getElementById("fieldClaimTitle") && document.getElementById("fieldClaimTitle").value) || "";
      var files = (SC._attachFiles && SC._attachFiles.fieldClaimFiles) || [];
      if (!String(title).trim() || !(Number(SC.inputVal("fieldClaimAmount")) > 0)) {
        SC.toast("Enter the expense details and an amount.", true);
        return;
      }
      if (!files.length) {
        SC.toast("Add a bill or payment photo.", true);
        return;
      }
      var fd = new FormData();
      fd.append("title", title);
      fd.append("amount", SC.inputVal("fieldClaimAmount"));
      fd.append("category", SC.inputVal("fieldClaimCategory"));
      fd.append("notes", title);
      fd.append("expense_date", SC.inputVal("fieldClaimDate"));
      fd.append("assignment_id", jobEl ? jobEl.value : "");
      files.forEach(function (file) {
        fd.append("files[]", file);
      });
      SC.crmApi("field-tracking/claims", { method: "POST", body: fd }).then(function () {
        if (SC._attachFiles) SC._attachFiles.fieldClaimFiles = [];
        SC.state.claimModal = false;
        SC.state.claimTab = "submitted";
        SC.toast("Expense submitted to your manager.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not submit the claim", true); });
    },
    "field-claim-status": function () {
      if (!SC.crmApi) return;
      var cid = el && el.getAttribute("data-id");
      var status = (el && el.getAttribute("data-status")) || "done";
      SC.crmApi("field-tracking/claims/" + encodeURIComponent(cid), { method: "POST", body: { status: status } }).then(function () {
        SC.toast("Claim updated.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not update the claim", true); });
    },
    "field-job-done": function () {
      if (!SC.crmApi) return;
      var jid = el && el.getAttribute("data-id");
      SC.crmApi("field-tracking/jobs/" + encodeURIComponent(jid) + "/complete", { method: "POST", body: {} }).then(function () {
        SC.toast("Visit marked done.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not complete job", true); });
    },
    "field-job-geocode": function () {
      var addr = (document.getElementById("fieldJobAddress") && document.getElementById("fieldJobAddress").value) || "";
      if (!addr) { SC.toast("Enter a site address first.", true); return; }
      SC.crmApi("field-tracking/places?q=" + encodeURIComponent(addr)).then(function (data) {
        var rows = (data && data.results) || [];
        if (!rows[0]) { SC.toast("Could not find that address on the map.", true); return; }
        var latEl = document.getElementById("fieldJobLat");
        var lngEl = document.getElementById("fieldJobLng");
        if (latEl) latEl.value = rows[0].lat;
        if (lngEl) lngEl.value = rows[0].lng;
        if (SC._assignMarker && window.L) {
          var ll = window.L.latLng(rows[0].lat, rows[0].lng);
          SC._assignMarker.setLatLng(ll);
          if (SC._assignMap) SC._assignMap.setView(ll, 16);
        }
        SC.toast("Map pin set from the address.");
      }).catch(function () { SC.toast("Could not look up the address.", true); });
    },
    "field-fo-tab": function () {
      SC.state.fieldFoTab = (el && el.getAttribute("data-id")) || "all";
      SC.route();
    },
    "field-fo-refresh": function () {
      SC.state.fieldTrackRefresh = true;
      SC.state.fieldTrackCurrent = null;
      SC.route();
    },
    "field-assign-toggle": function () {
      var card = document.getElementById("fieldAssignCard");
      if (!card) return;
      var open = card.style.display === "none" || !card.style.display;
      card.style.display = open ? "block" : "none";
      if (open) {
        card.scrollIntoView({ behavior: "smooth", block: "start" });
        setTimeout(function () { if (typeof SC.fieldInitAssignMap === "function") SC.fieldInitAssignMap(); }, 60);
      }
    },
    "field-history-open": function () {
      var raw = (el && el.getAttribute("data-tracking-session")) || ((document.getElementById("fieldHistoryId") || {}).value);
      var id = typeof SC.fieldPositiveId === "function" ? SC.fieldPositiveId(raw) : 0;
      if (!id) {
        SC.toast("Enter a Tracking session id. A field-work record number is not a Tracking session.", true);
        return;
      }
      var hash = "#crm/field-ops/live?session=" + id;
      if ((location.hash || "") !== hash) location.hash = hash;
      else if (typeof SC.fieldOpenHistory === "function") SC.fieldOpenHistory(id);
    },
    "field-history-back": function () {
      if ((location.hash || "") !== "#crm/field-ops/live") location.hash = "#crm/field-ops/live";
    },
    "field-history-refresh": function () {
      var id = SC.state && SC.state.fieldHistoryView && SC.state.fieldHistoryView.sessionId;
      if (id && typeof SC.fieldOpenHistory === "function") SC.fieldOpenHistory(id, { refresh: true });
    },
    "field-history-fit": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("fit"); },
    "field-history-first": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("first"); },
    "field-history-last": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("last"); },
    "field-history-reset": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("reset"); },
    "field-history-points": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("points"); },
    "field-history-accuracy": function () { if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("accuracy"); },
    "field-history-page": function () {
      if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("page", el && el.getAttribute("data-page"));
    },
    "field-history-gap": function () {
      if (typeof SC.fieldHistoryCommand === "function") SC.fieldHistoryCommand("gap", el && el.getAttribute("data-gap"));
    },
    "field-history-point": function () {
      if (typeof SC.fieldHistorySelect === "function") SC.fieldHistorySelect(Number(el && el.getAttribute("data-index")));
    },
    "field-job-start-travel": function () {
      if (!SC.crmApi) return;
      var jid = el && el.getAttribute("data-id");
      var pack = SC.state.fieldTrackCurrent || {};
      var job = (pack.my_jobs || pack.jobs || []).filter(function (j) { return String(j.id) === String(jid); })[0] || SC.state.fieldJobDetail || {};
      if (typeof SC.fieldBeginSharedVisit === "function") SC.fieldBeginSharedVisit(job, jid);
    },
    "field-job-checkin": function () {
      if (!SC.crmApi) return;
      var jid = el && el.getAttribute("data-id");
      SC.crmApi("field-tracking/jobs/" + encodeURIComponent(jid) + "/check-in", { method: "POST", body: SC.state.fieldGps || {} }).then(function () {
        SC.toast("Checked in at site. Upload proof and create the lead here.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not check in", true); });
    },
    "field-track-stop": function () {
      if (!SC.crmApi) return;
      var sid = SC.state.fieldSession && SC.state.fieldSession.id;
      SC.fieldTrackStopWatch();
      SC.crmApi("field-tracking/stop", { method: "POST", body: { session_id: sid } }).then(function (data) {
        SC.state.fieldSession = data;
        SC.state.fieldTrackCurrent = Object.assign({}, SC.state.fieldTrackCurrent || {}, { session: data });
        SC.toast("Field tracking stopped.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not stop tracking", true); });
    },
    "attach-pick": function () {
      var input = document.getElementById(el && el.getAttribute("data-id"));
      if (input) { input.value = ""; input.click(); }
    },
    "attach-remove": function () {
      var id = el && el.getAttribute("data-id");
      var index = Number(el && el.getAttribute("data-index"));
      var list = (SC._attachFiles && SC._attachFiles[id]) || [];
      if (index >= 0) list.splice(index, 1);
      if (SC._attachFiles) SC._attachFiles[id] = list;
      if (typeof SC.attachRender === "function") SC.attachRender(id);
    },
    "field-proof-remove": function () {
      var id = el && el.getAttribute("data-id");
      var source = el && el.getAttribute("data-source");
      var done = function () {
        SC.toast("File removed.");
        if (source === "tracking" && typeof SC.loadTrackingProofs === "function") SC.loadTrackingProofs();
        else {
          SC.state.fieldTrackRefresh = true;
          SC.state.fieldTrackCurrent = null;
          SC.route();
        }
      };
      if (source === "tracking" && typeof SC.trackingApi === "function") {
        SC.trackingApi("proof.php", "delete", { proof_id: Number(id) }).then(done).catch(function (err) {
          SC.toast((err && err.message) || "Could not remove file", true);
        });
        return;
      }
      if (!SC.crmApi) return;
      SC.crmApi("field-tracking/proofs/" + encodeURIComponent(id) + "/delete", { method: "POST", body: {} }).then(done)
        .catch(function (err) { SC.toast((err && err.message) || "Could not remove file", true); });
    },
    "field-proof-upload": function () {
      var files = (SC._attachFiles && SC._attachFiles.fieldProofFile) || [];
      if (!files.length) { SC.toast("Add at least one file.", true); return; }
      var session = SC.state.fieldSession || (SC.state.fieldTrackCurrent && SC.state.fieldTrackCurrent.session) || {};
      var trackId = (SC.state.erpTrackClient && SC.state.erpTrackClient.state && SC.state.erpTrackClient.state.sessionId)
        || session.tracking_session_id
        || (SC.state.fieldJobDetail && SC.state.fieldJobDetail.tracking_session_id);
      var note = (document.getElementById("fieldProofNote") && document.getElementById("fieldProofNote").value) || "";
      var chain = Promise.resolve();
      if (trackId && typeof SC.trackingApi === "function") {
        files.forEach(function (file) {
          chain = chain.then(function () {
            var tfd = new FormData();
            tfd.append("proof_file", file);
            tfd.append("session_id", trackId);
            tfd.append("remarks", note);
            if (SC.state.fieldGps) {
              tfd.append("latitude", SC.state.fieldGps.latitude);
              tfd.append("longitude", SC.state.fieldGps.longitude);
            }
            return SC.trackingApi("proof.php", "upload", tfd);
          });
        });
        chain.then(function () {
          SC._attachFiles.fieldProofFile = [];
          if (typeof SC.attachRender === "function") SC.attachRender("fieldProofFile");
          SC.toast("Files uploaded.");
          if (typeof SC.loadTrackingProofs === "function") SC.loadTrackingProofs();
        }).catch(function (err) { SC.toast((err && err.message) || "Proof upload failed", true); });
        return;
      }
      if (!session || !session.id) { SC.toast("Start the visit first so tracking is on.", true); return; }
      files.forEach(function (file) {
        chain = chain.then(function () {
          var fd = new FormData();
          fd.append("proof", file);
          fd.append("session_id", session.id);
          fd.append("note", note);
          if (SC.state.fieldGps) {
            fd.append("latitude", SC.state.fieldGps.latitude);
            fd.append("longitude", SC.state.fieldGps.longitude);
          }
          return SC.crmApi("field-tracking/proof", { method: "POST", body: fd });
        });
      });
      chain.then(function () {
        SC._attachFiles.fieldProofFile = [];
        SC.toast("Files uploaded.");
        SC.state.fieldTrackRefresh = true;
        SC.state.fieldTrackCurrent = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Proof upload failed", true); });
    },
    "field-lead-save": function () {
      var session = SC.state.fieldSession || (SC.state.fieldTrackCurrent && SC.state.fieldTrackCurrent.session);
      if (!session || !session.id) { SC.toast("Start tracking first.", true); return; }
      var gps = SC.state.fieldGps || {};
      var name = SC.inputVal("fieldLeadName");
      var phone = SC.inputVal("fieldLeadPhone");
      if (!name || !phone) { SC.toast("Contact name and phone are required.", true); return; }
      var body = {
        session_id: session.id,
        contact: name,
        name: name,
        company: SC.inputVal("fieldLeadCompany"),
        phone: phone,
        email: SC.inputVal("fieldLeadEmail"),
        product: SC.inputVal("fieldLeadProduct"),
        notes: SC.inputVal("fieldLeadNotes"),
        latitude: gps.latitude || session.last_lat,
        longitude: gps.longitude || session.last_lng,
        from_field: 1
      };
      SC.crmApi("field-tracking/leads", { method: "POST", body: body }).then(function (row) {
        var files = (SC._attachFiles && SC._attachFiles.fieldLeadProof) || [];
        var go = function () {
          SC._attachFiles.fieldLeadProof = [];
          SC.toast("Field lead created");
          location.hash = "#crm/leads/" + encodeURIComponent(row.id || row.lead_no || "");
        };
        var chain = Promise.resolve();
        files.forEach(function (file) {
          chain = chain.then(function () {
            var fd = new FormData();
            fd.append("proof", file);
            fd.append("session_id", session.id);
            fd.append("lead_id", row.numeric_id || row.id || "");
            fd.append("note", "Lead visit file");
            if (body.latitude) fd.append("latitude", body.latitude);
            if (body.longitude) fd.append("longitude", body.longitude);
            return SC.crmApi("field-tracking/proof", { method: "POST", body: fd });
          });
        });
        chain.then(go).catch(go);
      }).catch(function (err) { SC.toast((err && err.message) || "Could not create field lead", true); });
    },
    "save-crm-lead": function () {
      if (!SC.moduleEnabled("crm")) { SC.toast("CRM is not enabled", true); return; }
      if (SC.canCreateCrmLead && !SC.canCreateCrmLead() && !(SC.isAdmin && SC.isAdmin())) {
        SC.toast("CRM leads are created from Field Work by field staff.", true);
        location.hash = "#crm/field-tracking";
        return;
      }
      var company = SC.inputVal("company");
      var first = SC.inputVal("first_name");
      var last = SC.inputVal("last_name");
      var contact = (first || last) ? (first + " " + last).trim() : SC.inputVal("contact");
      if (!company) { SC.toast("Company is required", true); return; }
      if (!contact) { SC.toast("Name is required", true); return; }
      var emailCheck = SC.inputVal("email");
      if (SC.inputVal("industry") === "Other" && !String(SC.inputVal("industry_other") || "").trim()) {
        SC.toast("Enter the industry type", true); return;
      }
      if (SC.inputVal("campaign") === "Other" && !String(SC.inputVal("campaign_other") || "").trim()) {
        SC.toast("Enter the campaign name", true); return;
      }
      if (emailCheck && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailCheck)) { SC.toast("Enter a valid email address", true); return; }
      var phoneCheck = String(SC.inputVal("phone") || "").replace(/\s/g, "");
      if (phoneCheck && !/^[0-9+\-]{8,16}$/.test(phoneCheck)) { SC.toast("Enter a valid mobile number", true); return; }
      var mode = (el && el.getAttribute("data-mode")) || "view";
      if (SC.useMockJourney && SC.useMockJourney()) {
        var nid = 700 + (SC_DATA.crmLeads || []).length;
        var row = {
          id: "L-2026-0" + nid, numeric_id: nid, company: company, contact: contact,
          designation: SC.inputVal("designation"), phone: SC.inputVal("phone"), phone2: SC.inputVal("phone2"),
          email: SC.inputVal("email"), website: SC.inputVal("website"),
          address: SC.inputVal("address"), country: SC.inputVal("country") || "India",
          state: SC.inputVal("state"), city: SC.inputVal("city"), postal: SC.inputVal("postal"),
          product: SC.inputVal("product"), qty: Number(SC.inputVal("qty") || 1),
          budget: Number(SC.inputVal("budget") || 0), estimated_value: Number(SC.inputVal("budget") || 0),
          requirement: SC.inputVal("requirement") || "", purchase: SC.inputVal("purchase"),
          source: SC.inputVal("source") || "Website", source_type: SC.inputVal("source_type") || "Inbound",
          campaign: SC.inputVal("campaign"), sales_type: SC.inputVal("sales_type") || "B2B Sales",
          territory: SC.inputVal("territory") || "West", team: SC.inputVal("team") || "Team A",
          owner: SC.inputVal("owner") || "Anjali Mehta", tags: SC.inputVal("tags"),
          notes: SC.inputVal("notes"), temperature: "Warm", lead_score: 0,
          status: "New", qualification_status: "Pending", buying_intent: "",
          origin_module: "crm", handed_to_sales: false, qualification: {},
          first_source: SC.inputVal("source") || "Website", touchpoints: 1,
          timeline: [
            { when: new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }), event: "Lead Created", detail: "Manual capture" }
          ], created: "Today", last_activity: "Just now", next_follow_up: "—"
        };
        SC_DATA.crmLeads = SC_DATA.crmLeads || [];
        SC.upsertItem("crmLeads", row);
        SC.toast("Lead saved");
        location.hash = mode === "new" ? "#crm/leads/new" : "#crm/leads/" + encodeURIComponent(row.id);
        return;
      }
      if (!SC.hasPerm("leads.create")) { SC.toast("Not allowed to create CRM leads", true); return; }
      if (!window.SC.api) { SC.toast("Open from eFactor (/sales/admin) to save.", true); return; }
      var leadBody = {
        origin_module: "crm", company: company, contact: contact,
        phone: SC.inputVal("phone"), email: SC.inputVal("email"),
        product: SC.inputVal("product"), budget: Number(SC.inputVal("budget") || 0),
        owner_user_id: Number(SC.inputVal("owner_user_id") || 0),
        source: SC.inputVal("source") || "CRM", territory: SC.inputVal("territory") || "West",
        designation: SC.inputVal("designation"),
        city: SC.inputVal("city"), state: SC.inputVal("state"), country: SC.inputVal("country"),
        address: SC.inputVal("address"), postal: SC.inputVal("postal"),
        website: SC.inputVal("website"), gstin: SC.inputVal("gstin"),
        purchase: SC.inputVal("purchase"),
        campaign: (function () {
          var c = SC.inputVal("campaign");
          if (c === "None") return "";
          if (c === "Other") return SC.inputVal("campaign_other") || "";
          return c;
        })(),
        industry: (function () {
          var ind = SC.inputVal("industry") || SC.inputVal("cf_industry");
          if (ind === "Other") return SC.inputVal("industry_other") || "";
          return ind;
        })(),
        company_type: (function () {
          var t = SC.inputVal("company_type");
          if (t === "Other") return SC.inputVal("company_type_other") || "";
          return t;
        })(),
        gstin: SC.inputVal("gstin") || SC.inputVal("cf_gstin"),
        website: SC.inputVal("website"),
        designation: SC.inputVal("designation"),
        city: SC.inputVal("city"), state: SC.inputVal("state"), country: SC.inputVal("country"),
        custom_fields: typeof SC.collectCrmCustomFields === "function" ? SC.collectCrmCustomFields() : {}
      };
      function postLead() {
        return SC.api("leads", { method: "POST", body: leadBody }).then(function (row) {
          SC_DATA.crmLeads = SC_DATA.crmLeads || [];
          SC.upsertItem("crmLeads", row);
          SC.invalidateList("crmLeads");
          SC.toast("CRM lead saved");
          if (mode === "new") location.hash = "#crm/leads/new";
          else location.hash = "#crm/leads/" + encodeURIComponent(row && row.id ? row.id : "") + (mode === "assign" ? "?assign=1" : "");
        });
      }
      if (SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
        SC.crmApi("leads/duplicates", { method: "POST", body: leadBody }).then(function (dup) {
          if (dup && dup.blocked) {
            SC.toast((dup.matches && dup.matches[0] && ("Duplicate blocked: " + (dup.matches[0].lead_no || ""))) || "Duplicate lead blocked", true);
            return;
          }
          if (dup && dup.matches && dup.matches.length && dup.action === "warn") {
            if (!confirm("Possible duplicate lead/contact found (" + (dup.matches[0].lead_no || dup.matches[0].name || "existing") + "). Continue anyway?")) return;
          }
          return postLead();
        }).catch(function () { return postLead(); }).catch(function (err) { SC.toast((err && err.message) || "Unable to save lead", true); });
        return;
      }
      postLead().catch(function (err) { SC.toast((err && err.message) || "Unable to save lead", true); });
    },
    "advance-crm-stage": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      var stages = SC.crmStages || [];
      var cur = typeof SC.leadStatusNorm === "function" ? SC.leadStatusNorm(lead) : lead.status;
      var i = stages.indexOf(cur);
      if (i < 0) i = stages.indexOf(lead.status);
      if (i < 0) i = 0;
      if (i >= stages.length - 1) { SC.toast("Already at Converted — use Qualify / Create Opportunity"); return; }
      var next = stages[i + 1];
      if (SC.useMockJourney && SC.useMockJourney()) {
        lead.status = next;
        SC.pushTimeline(lead, lead.status, "Stage advanced");
        SC.upsertItem("crmLeads", lead);
        SC.toast("Stage → " + lead.status);
        SC.route();
        return;
      }
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      SC.crmApi("leads/" + encodeURIComponent(id) + "/status", {
        method: "POST",
        body: { status: next }
      }).then(function (row) {
        if (row) SC.upsertItem("crmLeads", row);
        else { lead.status = next; SC.upsertItem("crmLeads", lead); }
        SC.toast("Stage → " + next);
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to update stage", true); });
    },
    "open-crm-qualify": function () {
      location.hash = "#crm/leads/" + encodeURIComponent(id) + "?tab=qualify";
    },
    "save-crm-qualify": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      lead.qualification = lead.qualification || {};
      document.querySelectorAll("[data-qual-key][data-lead-id=\"" + id + "\"]").forEach(function (cb) {
        var key = cb.getAttribute("data-qual-key");
        if (cb.type === "radio") {
          if (cb.checked) lead.qualification[key] = cb.value;
        } else {
          lead.qualification[key] = !!cb.checked;
        }
      });
      var score = typeof SC.weightedQualScore === "function" ? SC.weightedQualScore(lead) : SC.qualScore(lead);
      var minScore = typeof SC.minConversionScore === "function" ? SC.minConversionScore() : 70;
      lead.lead_score = score;
      var decision = (el && el.getAttribute("data-decision")) || "";
      if (!decision) {
        decision = score >= minScore ? "qualified" : "needs_more_information";
      }
      var intent = SC.inputVal("qualBuyingIntent") || lead.buying_intent || "";
      var unqualReason = (document.getElementById("qualUnqualReason") || {}).value || lead.lost_notes || "";
      var setup = typeof SC.ensureCrmSetup === "function" ? SC.ensureCrmSetup() : {};
      var missing = typeof SC.missingMandatoryCriteria === "function" ? SC.missingMandatoryCriteria(lead) : [];

      if (decision === "qualified") {
        if (score < minScore) {
          SC.toast("Score " + score + "% is below threshold " + minScore + "%. Tick more criteria.", true);
          return;
        }
        if (setup.requireMandatoryCriteria !== false && missing.length) {
          SC.toast("Complete mandatory criteria: " + missing.map(function (m) { return m.label; }).join(", "), true);
          return;
        }
        if (setup.requireBuyingIntent !== false && intent && /not\s*interested/i.test(intent)) {
          SC.toast("Buying intent cannot be Not interested for Qualified leads.", true);
          return;
        }
        if (setup.requireBuyingIntent !== false && !intent) intent = "Confirmed";
        lead.status = "Qualified";
        lead.qualification_status = "Qualified";
        lead.buying_intent = intent || "Confirmed";
      } else if (decision === "unqualified") {
        if (!String(unqualReason || "").trim()) {
          SC.toast("Enter an unqualified reason before marking Unqualified.", true);
          return;
        }
        lead.status = "Unqualified";
        lead.qualification_status = "Unqualified";
        lead.buying_intent = intent || "Not interested";
        lead.lost_notes = unqualReason;
        lead.unqualified_reason = unqualReason;
      } else {
        lead.qualification_status = "In Progress";
        if (intent) lead.buying_intent = intent;
      }
      SC.upsertItem("crmLeads", lead);

      if (SC.useMockJourney && SC.useMockJourney()) {
        SC.pushTimeline(lead, lead.qualification_status || "Qualification", "Score " + score + "%");
        SC.toast(decision === "qualified"
          ? ("Qualified · " + score + "% — ready to Create Opportunity")
          : (decision === "unqualified" ? "Marked Unqualified" : ("Progress saved · " + score + "%")));
        SC.route();
        return;
      }
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      SC.crmApi("leads/" + encodeURIComponent(id) + "/qualify", {
        method: "POST",
        body: {
          criteria: lead.qualification,
          score_pct: score,
          min_score: minScore,
          decision: decision,
          buying_intent: lead.buying_intent || "",
          unqualified_reason: unqualReason || ""
        }
      }).then(function (row) {
        if (row) {
          lead.lead_score = row.score_pct != null ? row.score_pct : score;
          lead.qualification_status = row.status || lead.qualification_status;
          if (row.criteria) lead.qualification = row.criteria;
          if (row.buying_intent) lead.buying_intent = row.buying_intent;
        }
        if (decision === "qualified") lead.status = "Qualified";
        if (decision === "unqualified") lead.status = "Unqualified";
        SC.upsertItem("crmLeads", lead);
        SC.invalidateList("crmLeads");
        SC.toast(decision === "qualified"
          ? ("Qualified · " + score + "%")
          : (decision === "unqualified" ? "Marked Unqualified" : ("Qualification saved · " + score + "%")));
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save qualification", true); });
    },
    "qual-crit-add": function () {
      var tb = document.getElementById("setupQualCriteriaTable");
      if (!tb || typeof SC.qualSetupRowHtml !== "function") return;
      tb.insertAdjacentHTML("beforeend", SC.qualSetupRowHtml({ label: "", weight: 10, mandatory: false }));
      if (typeof SC.paintQualSetupTotal === "function") SC.paintQualSetupTotal();
    },
    "qual-crit-remove": function () {
      var row = el && el.closest("[data-qual-row]");
      if (row && row.parentNode) row.parentNode.removeChild(row);
      if (typeof SC.paintQualSetupTotal === "function") SC.paintQualSetupTotal();
    },
    "convert-lead": function () {
      // Alias → Create Opportunity (CRM-owned)
      map["create-crm-opportunity"]();
    },
    "create-crm-opportunity": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      if (lead.crm_opportunity_id || lead.crmOpportunityId) {
        location.hash = "#crm/opportunities/" + encodeURIComponent(lead.crm_opportunity_id || lead.crmOpportunityId);
        return;
      }
      if (/converted/i.test(lead.status || "") && lead.sales_opportunity_id && !lead.crm_opportunity_id) {
        // legacy mock path
        location.hash = "#sales/opportunities/" + encodeURIComponent(lead.sales_opportunity_id);
        return;
      }
      var score = SC.qualScore(lead);
      var minScore = typeof SC.minConversionScore === "function" ? SC.minConversionScore() : 70;
      var qualified = score >= minScore || /qualified/i.test(lead.status || "") || /qualified/i.test(lead.qualification_status || "");
      if (!qualified) {
        SC.modal("Create Opportunity",
          "<p>Qualification Score: <strong>" + score + "%</strong></p>" +
          "<p>Minimum score: <strong>" + minScore + "%</strong></p>" +
          "<p class=\"page-sub\">Qualify the lead before creating a CRM opportunity.</p>",
          '<button class="btn" data-close-modal>Close</button>' +
          '<a class="btn btn-primary" href="#crm/leads/' + encodeURIComponent(id) + '?tab=qualify" data-close-modal>Qualify Lead</a>'
        );
        return;
      }
      SC.modal("Create Opportunity",
        "<p class=\"page-sub\" style=\"margin-top:0\">Creates Account, Contact, and a CRM Opportunity (pre-commercial). Sales handoff happens when the opportunity is Won.</p>" +
        '<div class="form-grid">' +
        SC.field("Account Name", "convAccount", lead.company || "", true) +
        SC.field("Contact Name", "convContact", lead.contact || "", true) +
        SC.field("Opportunity Name", "convOppName", (lead.qty ? lead.qty + " " : "") + (lead.product || "Opportunity"), true) +
        SC.field("Estimated Value", "convValue", String(lead.budget || lead.estimated_value || "")) +
        SC.field("Product", "convProduct", lead.product || "") +
        SC.field("Expected Closing Date", "convClose", lead.purchase || "") +
        "</div>",
        '<button class="btn" data-close-modal>Cancel</button>' +
        '<button class="btn btn-primary" data-action="confirm-create-crm-opportunity" data-id="' + SC.esc(lead.id) + '">Create Opportunity</button>'
      );
    },
    "confirm-convert-lead": function () {
      map["confirm-create-crm-opportunity"]();
    },
    "confirm-create-crm-opportunity": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      lead.company = SC.inputVal("convAccount") || lead.company;
      lead.contact = SC.inputVal("convContact") || lead.contact;
      lead.product = SC.inputVal("convProduct") || lead.product;
      lead.budget = Number(SC.inputVal("convValue") || lead.budget || 0);
      lead.purchase = SC.inputVal("convClose") || lead.purchase;
      var oppName = SC.inputVal("convOppName") || ((lead.product || "Opportunity") + " · " + (lead.company || ""));

      if (SC.useMockJourney && SC.useMockJourney()) {
        var accId = "ACC-CRM-" + String(100 + (SC_DATA.crmAccounts || []).length);
        SC_DATA.crmAccounts = SC_DATA.crmAccounts || [];
        SC.upsertItem("crmAccounts", {
          id: accId, name: lead.company, industry: "—", customer_type: "Prospect", type: "CRM Account",
          phone: lead.phone, email: lead.email, territory: lead.territory, owner: lead.owner,
          contacts_count: 1, open_opps: 1, lifetime_revenue: 0, status: "Active", since: "2026",
          origin_module: "crm", linkedLeadId: lead.id
        });
        var ctId = "CT-" + String(1100 + (SC_DATA.crmContacts || []).length);
        SC_DATA.crmContacts = SC_DATA.crmContacts || [];
        SC.upsertItem("crmContacts", {
          id: ctId, name: lead.contact, account: lead.company, account_id: accId,
          email: lead.email, phone: lead.phone, designation: lead.designation || "—",
          owner: lead.owner, last_activity: "Converted", created: "Today"
        });
        var oppId = "COPP-" + String(2000 + (SC_DATA.crmOpportunities || []).length);
        SC_DATA.crmOpportunities = SC_DATA.crmOpportunities || [];
        var opp = {
          id: oppId, name: oppName, company: lead.company, contact: lead.contact,
          product: lead.product, amount: lead.budget, stage: "Qualification", status: "Open",
          prob: 25, close: lead.purchase, owner: lead.owner, crmLeadId: lead.id,
          origin_module: "crm"
        };
        SC.upsertItem("crmOpportunities", opp);
        lead.status = "Converted";
        lead.crm_opportunity_id = oppId;
        SC.pushTimeline(lead, "Converted", "CRM Opportunity " + oppId);
        SC.upsertItem("crmLeads", lead);
        SC.closeModal && SC.closeModal();
        SC.modal("Opportunity Created",
          "<p><strong>CRM Opportunity</strong> " + SC.esc(oppId) + "</p>" +
          "<p class=\"page-sub\">Account and Contact linked. Advance the pipeline, then Mark Won or Send to Sales.</p>",
          '<a class="btn btn-primary" href="#crm/opportunities/' + encodeURIComponent(oppId) + '" data-close-modal>Open Opportunity</a>' +
          '<button class="btn" data-close-modal>Close</button>'
        );
        return;
      }

      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      SC.crmApi("leads/" + encodeURIComponent(id) + "/create-opportunity", {
        method: "POST",
        body: {
          name: oppName,
          account_name: lead.company,
          contact_name: lead.contact,
          product: lead.product,
          expected_value: lead.budget,
          expected_close: lead.purchase
        }
      }).then(function (opp) {
        lead.status = "Converted";
        lead.crm_opportunity_id = opp && (opp.id || opp.numeric_id);
        SC.upsertItem("crmLeads", lead);
        if (opp) SC.upsertItem("crmOpportunities", opp);
        SC.invalidateList("crmOpportunities");
        SC.closeModal && SC.closeModal();
        SC.toast("CRM opportunity created");
        location.hash = "#crm/opportunities/" + encodeURIComponent(opp && opp.id ? opp.id : "");
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to create opportunity", true); });
    },
    "crm-opp-stage": function () {
      var sel = document.getElementById("crmOppStage");
      if (!sel || !id) return;
      if (SC.useMockJourney && SC.useMockJourney()) {
        var o = (SC_DATA.crmOpportunities || []).find(function (x) { return String(x.id) === String(id); });
        if (o) { o.stage = sel.value; SC.upsertItem("crmOpportunities", o); SC.toast("Stage → " + sel.value); SC.route(); }
        return;
      }
      SC.crmApi("opportunities/" + encodeURIComponent(id) + "/stage", { method: "POST", body: { stage: sel.value } })
        .then(function (row) {
          SC.upsertItem("crmOpportunities", row);
          SC.toast("Stage updated");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to update stage", true); });
    },
    "crm-opp-win": function () {
      var val = Number(SC.inputVal("crmWonValue") || 0);
      if (val <= 0) { SC.toast("Won value is required", true); return; }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var o = (SC_DATA.crmOpportunities || []).find(function (x) { return String(x.id) === String(id); });
        if (o) {
          o.stage = "Won"; o.status = "Won"; o.offer = val; o.amount = val;
          o.commercial_status = "Won"; o.sales_status_label = "Won";
          SC.upsertItem("crmOpportunities", o);
          SC.toast("Opportunity Won");
          SC.route();
        }
        return;
      }
      SC.crmApi("opportunities/" + encodeURIComponent(id) + "/win", { method: "POST", body: { won_value: val } })
        .then(function (row) {
          SC.upsertItem("crmOpportunities", row);
          SC.toast("Opportunity Won");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to mark Won", true); });
    },
    "crm-opp-send-to-sales": function () {
      if (!id) return;
      if (typeof SC.moduleEnabled === "function" && !SC.moduleEnabled("sales")) {
        SC.toast("Sales is not enabled. Mark Won in CRM instead.", true);
        return;
      }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var so = (SC_DATA.crmOpportunities || []).find(function (x) { return String(x.id) === String(id); });
        if (so) {
          so.stage = "Handed to Sales"; so.status = "Open";
          so.handoff = { id: 1, handoff_no: "HO-DEMO", status: "Pending" };
          so.sales_status_label = "Handoff Pending";
          so.commercial_status = "Pending";
          SC.upsertItem("crmOpportunities", so);
          SC.toast("Sent to Sales · handoff Pending");
          SC.route();
        }
        return;
      }
      SC.crmApi("opportunities/" + encodeURIComponent(id) + "/send-to-sales", { method: "POST", body: {} })
        .then(function (row) {
          SC.upsertItem("crmOpportunities", row);
          SC.invalidateList("crmHandoffs");
          SC.toast("Sent to Sales · handoff Pending");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to send to Sales", true); });
    },
    "crm-opp-lose": function () {
      var reason = SC.inputVal("crmLostReason") || "";
      if (!reason) { SC.toast("Lost reason is required", true); return; }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var o = (SC_DATA.crmOpportunities || []).find(function (x) { return String(x.id) === String(id); });
        if (o) { o.stage = "Lost"; o.status = "Lost"; o.lost_reason = reason; SC.upsertItem("crmOpportunities", o); SC.toast("Marked Lost"); SC.route(); }
        return;
      }
      SC.crmApi("opportunities/" + encodeURIComponent(id) + "/lose", { method: "POST", body: { lost_reason: reason } })
        .then(function (row) {
          SC.upsertItem("crmOpportunities", row);
          SC.toast("Marked Lost");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to mark Lost", true); });
    },
    "crm-handoff-accept": function () {
      var hid = id;
      if (!hid) return;
      if (typeof SC.moduleEnabled === "function" && !SC.moduleEnabled("sales")) {
        SC.toast("Sales is not enabled for this company.", true);
        return;
      }
      if (SC.useMockJourney && SC.useMockJourney()) {
        SC.toast("Handoff accepted (demo)");
        return;
      }
      SC.crmApi("handoffs/" + encodeURIComponent(hid) + "/accept", { method: "POST", body: {} })
        .then(function (row) {
          SC.upsertItem("crmHandoffs", row);
          SC.toast("Handoff accepted · Sales deal linked");
          if (row && row.open_in_sales) location.hash = row.open_in_sales;
          else SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to accept handoff", true); });
    },
    "crm-whatsapp": function () {
      if (SC.liveCrmReportsEnabled && !(SC.useMockJourney && SC.useMockJourney())) {
        location.hash = "#crm/communications?channel=whatsapp";
        return;
      }
      SC.toast("Opening WhatsApp conversation (mock)");
      location.hash = "#crm/communications";
    },
    "omni-channel": function () {
      SC.state.crmInbox = SC.state.crmInbox || {};
      SC.state.crmInbox.channel = id;
      SC.state.crmInbox.thread = null;
      SC.state.crmCommsDetail = null;
      if (!(SC.useMockJourney && SC.useMockJourney())) {
        SC.state.crmCommsList = null;
        SC.state.crmCommsListKey = null;
        location.hash = "#crm/communications?channel=" + encodeURIComponent(id || "all") +
          (SC.state.crmInbox.scope ? ("&scope=" + encodeURIComponent(SC.state.crmInbox.scope)) : "");
        return;
      }
      SC.route();
    },
    "omni-scope": function () {
      SC.state.crmInbox = SC.state.crmInbox || {};
      SC.state.crmInbox.scope = id;
      SC.state.crmCommsList = null;
      SC.state.crmCommsListKey = null;
      location.hash = "#crm/communications?scope=" + encodeURIComponent(id || "all") +
        (SC.state.crmInbox.channel ? ("&channel=" + encodeURIComponent(SC.state.crmInbox.channel)) : "");
    },
    "omni-thread": function () {
      SC.state.crmInbox = SC.state.crmInbox || {};
      SC.state.crmInbox.thread = id;
      if (!(SC.useMockJourney && SC.useMockJourney())) {
        SC.state.crmCommsDetail = null;
        SC.state.hydratedRecords = SC.state.hydratedRecords || {};
        Object.keys(SC.state.hydratedRecords).forEach(function (k) {
          if (k.indexOf("crmCommsDetail:") === 0) delete SC.state.hydratedRecords[k];
        });
        var q = SC.parseHash().q || {};
        var parts = ["thread=" + encodeURIComponent(id)];
        if (q.channel) parts.push("channel=" + encodeURIComponent(q.channel));
        if (q.scope) parts.push("scope=" + encodeURIComponent(q.scope));
        location.hash = "#crm/communications?" + parts.join("&");
        return;
      }
      SC.route();
    },
    "omni-create-lead": function () {
      if (!(SC.useMockJourney && SC.useMockJourney()) && SC.crmApi) {
        var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
        if (!tid) { SC.toast("Select a conversation first", true); return; }
        SC.crmApi("communications/" + encodeURIComponent(tid) + "/create-lead", { method: "POST", body: {} })
          .then(function (res) {
            SC.toast(res.already_linked ? "Already linked to lead" : "Lead created and linked");
            SC.state.crmCommsDetail = null;
            SC.state.crmCommsList = null;
            SC.state.hydratedRecords = {};
            SC.invalidateList && SC.invalidateList("crmLeads");
            SC.route();
          }).catch(function (err) { SC.toast((err && err.message) || "Unable to create lead", true); });
        return;
      }
      location.hash = "#crm/leads/new";
    },
    "omni-send": function () {
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) { SC.toast("Saved (mock)"); return; }
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      var body = (document.getElementById("omniReply") && document.getElementById("omniReply").value) || "";
      if (!tid || !body.trim()) { SC.toast("Enter a message", true); return; }
      SC.crmApi("communications/" + encodeURIComponent(tid) + "/messages", {
        method: "POST",
        body: { direction: "Outbound", body: body, message_type: "Text" }
      }).then(function () {
        SC.toast("Message logged");
        SC.state.crmCommsDetail = null;
        SC.state.crmCommsList = null;
        SC.state.hydratedRecords = {};
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Send failed", true); });
    },
    "omni-note": function () {
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) return;
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      SC.modal("Internal Note", SC.field("Note", "omniNoteBody", "", true),
        '<button class="btn btn-primary" data-action="omni-note-save" data-id="' + SC.esc(String(tid || "")) + '">Save Note</button>');
    },
    "omni-note-save": function () {
      var body = SC.inputVal("omniNoteBody");
      if (!body) { SC.toast("Note required", true); return; }
      SC.crmApi("communications/" + encodeURIComponent(id) + "/internal-note", { method: "POST", body: { body: body } })
        .then(function () {
          SC.closeModal();
          SC.toast("Internal note saved");
          SC.state.crmCommsDetail = null;
          SC.state.hydratedRecords = {};
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to save note", true); });
    },
    "omni-status": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      SC.modal("Change Status",
        SC.selectF("Status", "omniStatus", ["Open", "Pending", "Waiting on Customer", "Resolved", "Closed", "Spam"], "Open"),
        '<button class="btn btn-primary" data-action="omni-status-save" data-id="' + SC.esc(String(tid || "")) + '">Update</button>');
    },
    "omni-status-save": function () {
      SC.crmApi("communications/" + encodeURIComponent(id) + "/status", {
        method: "POST", body: { status: SC.inputVal("omniStatus") }
      }).then(function () {
        SC.closeModal();
        SC.toast("Status updated");
        SC.state.crmCommsDetail = null;
        SC.state.crmCommsList = null;
        SC.state.hydratedRecords = {};
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to update status", true); });
    },
    "omni-assign": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      var uid = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id) || 0;
      SC.modal("Assign Conversation",
        SC.field("Owner User ID", "omniOwnerId", String(uid), true) +
        '<p class="page-sub">Uses existing CRM user ids. Leave blank to unassign.</p>',
        '<button class="btn btn-primary" data-action="omni-assign-save" data-id="' + SC.esc(String(tid || "")) + '">Assign</button>');
    },
    "omni-assign-save": function () {
      var owner = SC.inputVal("omniOwnerId");
      SC.crmApi("communications/" + encodeURIComponent(id) + "/assign", {
        method: "POST",
        body: { owner_user_id: owner === "" ? null : parseInt(owner, 10) || 0 }
      }).then(function () {
        SC.closeModal();
        SC.toast("Assignment saved");
        SC.state.crmCommsDetail = null;
        SC.state.crmCommsList = null;
        SC.state.hydratedRecords = {};
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to assign", true); });
    },
    "omni-link-prompt": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      SC.modal("Link CRM Record",
        SC.selectF("Type", "omniLinkType", ["lead", "contact", "account", "crm_opportunity"], "lead") +
        SC.field("Entity ID (numeric)", "omniLinkId", "", true),
        '<button class="btn btn-primary" data-action="omni-link-save" data-id="' + SC.esc(String(tid || "")) + '">Link</button>');
    },
    "omni-link-save": function () {
      SC.crmApi("communications/" + encodeURIComponent(id) + "/link", {
        method: "POST",
        body: { entity_type: SC.inputVal("omniLinkType"), entity_id: parseInt(SC.inputVal("omniLinkId"), 10) }
      }).then(function () {
        SC.closeModal();
        SC.toast("Linked");
        SC.state.crmCommsDetail = null;
        SC.state.hydratedRecords = {};
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to link", true); });
    },
    "omni-link": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      var parts = String(id || "").split(":");
      if (parts.length < 2 || !tid) return;
      SC.crmApi("communications/" + encodeURIComponent(tid) + "/link", {
        method: "POST",
        body: { entity_type: parts[0], entity_id: parseInt(parts[1], 10) }
      }).then(function () {
        SC.toast("Linked");
        SC.state.crmCommsDetail = null;
        SC.state.hydratedRecords = {};
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to link", true); });
    },
    "omni-activity": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      if (!tid || !SC.crmApi) { SC.toast("Select a linked conversation", true); return; }
      SC.crmApi("communications/" + encodeURIComponent(tid) + "/activities", {
        method: "POST",
        body: { type: "task", subject: "Follow-up from conversation", status: "Scheduled" }
      }).then(function () {
        SC.toast("Follow-up activity created");
        SC.invalidateList && SC.invalidateList("activities");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Link a CRM record first", true); });
    },
    "omni-new": function () {
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) return;
      SC.modal("New Manual Conversation",
        SC.field("Participant Name", "omniNewName", "", true) +
        SC.field("Email", "omniNewEmail", "") +
        SC.field("Phone", "omniNewPhone", "") +
        SC.field("Subject", "omniNewSubject", "") +
        SC.field("First Message", "omniNewBody", "Inbound enquiry logged in CRM", true) +
        SC.selectF("Direction", "omniNewDir", ["Inbound", "Outbound"], "Inbound"),
        '<button class="btn btn-primary" data-action="omni-new-save">Create</button>');
    },
    "omni-new-save": function () {
      SC.crmApi("communications", {
        method: "POST",
        body: {
          channel: "manual",
          contact_name: SC.inputVal("omniNewName"),
          contact_email: SC.inputVal("omniNewEmail"),
          contact_phone: SC.inputVal("omniNewPhone"),
          subject: SC.inputVal("omniNewSubject"),
          body: SC.inputVal("omniNewBody"),
          direction: SC.inputVal("omniNewDir") || "Inbound"
        }
      }).then(function (row) {
        SC.closeModal();
        SC.toast("Conversation created");
        SC.state.crmCommsList = null;
        SC.state.hydratedRecords = {};
        location.hash = "#crm/communications?thread=" + encodeURIComponent(row.id);
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to create", true); });
    },
    "omni-mark-spam": function () {
      var tid = (SC.parseHash().q && SC.parseHash().q.thread) || (SC.state.crmInbox && SC.state.crmInbox.thread);
      if (!tid || !SC.crmApi) return;
      SC.crmApi("communications/" + encodeURIComponent(tid) + "/status", { method: "POST", body: { status: "Spam" } })
        .then(function () {
          SC.toast("Marked as spam");
          SC.state.crmCommsList = null;
          SC.state.crmCommsDetail = null;
          SC.state.hydratedRecords = {};
          location.hash = "#crm/communications";
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to mark spam", true); });
    },
    "toast-ok": function () { SC.toast("Saved (mock)"); },
    "crm-campaign-new": function () {
      if (!SC.moduleEnabled("crm")) { SC.toast("CRM is not enabled", true); return; }
      location.hash = "#crm/campaigns/new";
    },
    "crm-campaign-create": function () {
      var name = SC.inputVal("cmpName");
      if (!name) { SC.toast("Name required", true); return; }
      var payload = {
        name: name,
        channel: SC.inputVal("cmpChannel"),
        campaign_type: SC.inputVal("cmpType"),
        budget: Number(SC.inputVal("cmpBudget") || 0),
        actual_spend: Number(SC.inputVal("cmpSpend") || 0),
        start_date: SC.inputVal("cmpStart"),
        status: SC.inputVal("cmpStatus") || "Draft"
      };
      if (SC.useMockJourney && SC.useMockJourney()) {
        payload.id = "CMP-" + Date.now();
        SC.upsertItem("crmCampaigns", payload);
        SC.closeModal();
        SC.toast("Campaign created (demo)");
        SC.route();
        return;
      }
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      SC.crmApi("campaigns", { method: "POST", body: payload }).then(function (row) {
        SC.closeModal();
        SC.invalidateList("crmCampaigns");
        SC.toast("Campaign created");
        location.hash = "#crm/campaigns/" + encodeURIComponent((row && (row.id || row.campaign_no)) || "");
      }).catch(function (err) { SC.toast((err && err.message) || "Create failed", true); });
    },
    "crm-campaign-status": function () {
      if (!id) return;
      var st = el && el.getAttribute("data-status");
      if (!st) { SC.toast("Status required", true); return; }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var c = (SC_DATA.crmCampaigns || []).find(function (x) { return String(x.id) === String(id); });
        if (c) c.status = st;
        SC.toast("Status → " + st + " (demo)");
        SC.route();
        return;
      }
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/status", { method: "POST", body: { status: st } }).then(function () {
        SC.state.hydratedRecords = {};
        SC.invalidateList("crmCampaigns");
        SC.toast("Status → " + st);
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Status update failed", true); });
    },
    "crm-campaign-clone": function () {
      if (!id) return;
      if (SC.useMockJourney && SC.useMockJourney()) { SC.toast("Cloned (demo)"); return; }
      SC.crmApi("campaigns/" + encodeURIComponent(id) + "/clone", { method: "POST", body: {} }).then(function (row) {
        SC.invalidateList("crmCampaigns");
        SC.toast("Campaign cloned");
        location.hash = "#crm/campaigns/" + encodeURIComponent((row && row.id) || "");
      }).catch(function (err) { SC.toast((err && err.message) || "Clone failed", true); });
    },
    "refresh-route": function () { SC.route(); },
    "crm-nurture": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      SC.modal("Keep in CRM — Not Interested / Nurture",
        '<div class="form-grid">' +
        '<div class="field"><label>Outcome</label><select class="select" style="width:100%" id="nurtureOutcome">' +
        (SC.crmNurtureOutcomes || []).map(function (o) { return "<option>" + o + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Status</label><select class="select" style="width:100%" id="nurtureStatus">' +
        (SC.crmNurtureStatuses || []).map(function (s) { return "<option>" + s + "</option>"; }).join("") +
        "</select></div>" +
        '<div class="field"><label>Next Follow-up</label><select class="select" style="width:100%" id="nurtureFollow">' +
        ["1 Month", "3 Months", "6 Months", "Next quarter"].map(function (x) { return "<option>" + x + "</option>"; }).join("") +
        "</select></div></div>" +
        "<p class=\"page-sub\">This lead will NOT appear in Sales.</p>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-danger" data-action="do-crm-nurture" data-id="' + id + '">Confirm</button>'
      );
    },
    "do-crm-nurture": function () {
      var lead = SC.crmLeadById(id);
      if (!lead) return;
      lead.nurture_outcome = SC.inputVal("nurtureOutcome");
      lead.status = SC.inputVal("nurtureStatus") || "Nurture";
      lead.next_follow_up = SC.inputVal("nurtureFollow");
      lead.buying_intent = "No";
      lead.qualification_status = "Not Qualified";
      lead.demo_outcome = lead.nurture_outcome;
      lead.temperature = "Cold";
      SC.pushTimeline(lead, lead.status, lead.nurture_outcome + " · Follow-up " + lead.next_follow_up);
      SC.upsertItem("crmLeads", lead);
      SC.closeModal();
      SC.toast("Kept in CRM · not sent to Sales");
      SC.route();
    },
    "qualify-crm-lead": function () {
      if (!id) { SC.toast("Open a lead first", true); return; }
      location.hash = "#crm/leads/" + encodeURIComponent(id) + "?tab=qualify";
    },
    "send-to-sales": function () {
      // Phase 1–2: commercial entry is Opportunity Won → Handoff, not direct lead send.
      SC.toast("Create a CRM Opportunity, then Send to Sales from the opportunity");
      map["create-crm-opportunity"]();
    },
    "confirm-send-to-sales": function () {
      SC.toast("Use Create Opportunity, then Send to Sales from the opportunity");
      map["create-crm-opportunity"]();
    },
    "save-crm-account": function () {
      if (!SC.moduleEnabled("crm")) { SC.toast("CRM is not enabled", true); return; }
      if (!SC.hasPerm("customers.create") && !SC.hasPerm("crm.accounts")) {
        SC.toast("Not allowed to create accounts", true);
        return;
      }
      var name = SC.inputVal("name");
      if (!name) { SC.toast("Account name is required", true); return; }
      if (SC.useMockJourney && SC.useMockJourney()) {
        var aid = "ACC-CRM-" + (10 + (SC_DATA.crmAccounts || []).length);
        var row = {
          id: aid, name: name, phone: SC.inputVal("phone"), email: SC.inputVal("email"),
          industry: SC.inputVal("industry"), customer_type: SC.inputVal("customer_type") || "Prospect",
          territory: SC.inputVal("territory") || "West", type: "CRM Account", origin_module: "crm",
          contacts_count: 0, open_opps: 0, lifetime_revenue: 0, status: "Active", since: "2026", owner: "Anjali Mehta"
        };
        SC_DATA.crmAccounts = SC_DATA.crmAccounts || [];
        SC.upsertItem("crmAccounts", row);
        SC.toast("CRM account saved");
        location.hash = "#crm/accounts/" + encodeURIComponent(aid);
        return;
      }
      SC.api("accounts", {
        method: "POST",
        body: {
          name: name,
          phone: SC.inputVal("phone"),
          email: SC.inputVal("email"),
          gst: SC.inputVal("gst"),
          type: "CRM Account",
          origin_module: "crm"
        }
      }).then(function (row) {
        SC_DATA.crmAccounts = SC_DATA.crmAccounts || [];
        SC.upsertItem("crmAccounts", row);
        SC.toast("CRM account saved");
        location.hash = "#crm/accounts/" + encodeURIComponent(row && row.id ? row.id : "");
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save account", true); });
    },
    "integ-connect": function () {
      SC.ensureIntegrationState();
      var account = SC.inputVal("integAccount") || id;
      SC.state.integrations[id] = {
        connected: true,
        since: new Date().toLocaleDateString("en-GB", { day: "2-digit", month: "short", year: "numeric" }),
        account: account,
        key: SC.inputVal("integKey"),
        owner: SC.inputVal("integOwner"),
        territory: SC.inputVal("integTerritory"),
        mapProduct: SC.inputVal("integMapProduct"),
        autoAssign: !!(document.getElementById("integAutoAssign") && document.getElementById("integAutoAssign").checked)
      };
      SC.saveIntegrationState();
      SC.toast(account + " connected (mock)");
      location.hash = "#crm/integrations?app=" + encodeURIComponent(id);
    },
    "integ-save": function () {
      SC.ensureIntegrationState();
      var cur = SC.state.integrations[id] || { connected: true };
      cur.account = SC.inputVal("integAccount") || cur.account;
      cur.key = SC.inputVal("integKey");
      cur.owner = SC.inputVal("integOwner");
      cur.territory = SC.inputVal("integTerritory");
      cur.mapProduct = SC.inputVal("integMapProduct");
      cur.autoAssign = !!(document.getElementById("integAutoAssign") && document.getElementById("integAutoAssign").checked);
      SC.state.integrations[id] = cur;
      SC.saveIntegrationState();
      SC.toast("Integration settings saved");
      SC.route();
    },
    "integ-disconnect": function () {
      if (id === "handoff") { SC.toast("Built-in CRM → Sales handoff cannot be disconnected", true); return; }
      SC.ensureIntegrationState();
      SC.state.integrations[id] = { connected: false };
      SC.saveIntegrationState();
      SC.toast("Disconnected");
      location.hash = "#crm/integrations?app=" + encodeURIComponent(id);
    },
    "save-crm-setup": function () {
      var setup = SC.ensureCrmSetup();
      var sec = el && el.getAttribute("data-section");
      if (sec === "pipelines") {
        var raw = (document.getElementById("setupStages") || {}).value || "";
        setup.leadStages = raw.split(/\n+/).map(function (s) { return s.trim(); }).filter(Boolean);
        if (setup.leadStages.length) SC.crmStages = setup.leadStages.slice();
      }
      if (sec === "qualification" || sec === "handoff") {
        var th = Number(SC.inputVal("setupQualThreshold") || setup.qualThreshold || 70);
        setup.qualThreshold = th;
        var req = document.getElementById("setupRequireIntent");
        setup.requireBuyingIntent = req ? !!req.checked : true;
        var reqM = document.getElementById("setupRequireMandatory");
        if (reqM) setup.requireMandatoryCriteria = !!reqM.checked;
        if (SC.inputVal("setupDefaultOwner")) setup.defaultOwner = SC.inputVal("setupDefaultOwner");
        if (sec === "qualification") {
          var criteria = [];
          document.querySelectorAll("#setupQualCriteriaTable [data-qual-row]").forEach(function (tr) {
            var key = ((tr.querySelector("[data-qc-key]") || {}).value || "").trim();
            var label = ((tr.querySelector("[data-qc-label]") || {}).value || "").trim();
            var weight = Number((tr.querySelector("[data-qc-weight]") || {}).value || 10);
            var mandatory = !!(tr.querySelector("[data-qc-mandatory]") || {}).checked;
            if (!key && !label) return;
            if (!key) key = label.toLowerCase().replace(/[^a-z0-9]+/g, "_").replace(/^_|_$/g, "");
            criteria.push({ key: key, label: label || key, weight: weight > 0 ? weight : 10, mandatory: mandatory });
          });
          if (criteria.length) setup.qualificationCriteria = criteria;
          if (typeof SC.applyQualCriteriaToRuntime === "function") SC.applyQualCriteriaToRuntime();
        }
      }
      if (sec === "scoring") {
        setup.scoring = {
          hot: Number(SC.inputVal("setupHot") || 80),
          warm: Number(SC.inputVal("setupWarm") || 50),
          cold: Number(SC.inputVal("setupCold") || 0)
        };
      }
      if (sec === "users") {
        setup.defaultOwner = SC.inputVal("setupDefaultOwner") || setup.defaultOwner;
        setup.defaultTerritory = SC.inputVal("setupDefaultTerritory") || setup.defaultTerritory;
        var n = document.getElementById("setupNotifyNew");
        if (n) setup.notifyOnNewLead = !!n.checked;
      }
      SC.saveCrmSetup();
      // Persist qualification rules to company CRM settings when live
      if (sec === "qualification" && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney())) {
        SC.crmApi("settings/qualification", {
          method: "POST",
          body: {
            qualThreshold: setup.qualThreshold,
            requireBuyingIntent: setup.requireBuyingIntent,
            requireMandatoryCriteria: setup.requireMandatoryCriteria,
            qualificationCriteria: setup.qualificationCriteria
          }
        }).then(function () {
          SC.toast("Lead qualification setup saved for this company");
          location.hash = "#crm/leads?mode=pipeline";
        }).catch(function (err) {
          SC.toast((err && err.message) || "Saved locally; company sync failed", true);
          location.hash = "#crm/settings";
        });
        return;
      }
      SC.toast("CRM setup saved");
      location.hash = sec === "qualification" ? "#crm/leads?mode=pipeline" : "#crm/settings";
    },
    "save-crm-requirement": function () {
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) { SC.toast("Open live CRM to save requirements", true); return; }
      var leadId = el.getAttribute("data-lead-id");
      var summary = SC.inputVal("reqSummary");
      if (!summary) { SC.toast("Requirement summary is required", true); return; }
      var picked = function (id) {
        var value = SC.inputVal(id);
        if (value === "Other") value = SC.inputVal(id + "_other");
        if (/^select /i.test(value)) value = "";
        return value;
      };
      var product = picked("reqProduct");
      if (SC.inputVal("reqProduct") === "Other" && !product) { SC.toast("Enter the product or service", true); return; }
      SC.crmApi("requirements", { method: "POST", body: {
        lead_id: leadId,
        summary: summary,
        product_service: product,
        quantity: SC.inputVal("reqQty"),
        budget: SC.inputVal("reqBudget"),
        timeline: picked("reqTimeline"),
        expected_purchase_date: SC.inputVal("reqPurchase"),
        delivery_location: picked("reqLocation"),
        technical_requirements: SC.inputVal("reqTech"),
        business_requirements: SC.inputVal("reqBiz"),
        use_case: SC.inputVal("reqUse")
      }}).then(function () {
        var lead = SC.crmLeadById(leadId);
        if (lead) {
          lead.requirements = null;
          if (SC.state && SC.state.reqLoaded) delete SC.state.reqLoaded[String(lead.numeric_id || leadId)];
        }
        SC.toast("Requirement saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save requirement", true); });
    },
    "crm-config-save": function () {
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) { SC.toast("Open live CRM to save configuration", true); return; }
      var resource = el.getAttribute("data-resource");
      var payload = {
        label: SC.inputVal("cfgLabel"),
        name: SC.inputVal("cfgLabel"),
        field_key: SC.inputVal("cfgKey"),
        param_key: SC.inputVal("cfgKey"),
        status_key: SC.inputVal("cfgKey"),
        code: SC.inputVal("cfgKey"),
        field_type: SC.inputVal("cfgType") || "text",
        param_type: SC.inputVal("cfgType") || "boolean",
        options: SC.inputVal("cfgOptions"),
        question: SC.inputVal("cfgQuestion"),
        weight: Number(SC.inputVal("cfgWeight") || 10),
        points: Number(SC.inputVal("cfgPoints") || 0),
        sort_order: Number(SC.inputVal("cfgOrder") || 10),
        is_required: !!(document.getElementById("cfgRequired") && document.getElementById("cfgRequired").checked),
        required_for_qualification: !!(document.getElementById("cfgRequired") && document.getElementById("cfgRequired").checked),
        is_filterable: !!(document.getElementById("cfgFilterable") && document.getElementById("cfgFilterable").checked),
        visible_list: !!(document.getElementById("cfgList") && document.getElementById("cfgList").checked),
        is_searchable: !!(document.getElementById("cfgSearch") && document.getElementById("cfgSearch").checked),
        is_terminal: !!(document.getElementById("cfgTerminal") && document.getElementById("cfgTerminal").checked),
        allowed_next: (SC.inputVal("cfgNext") || "").split(",").map(function (s) { return s.trim(); }).filter(Boolean),
        channel_group: SC.inputVal("cfgGroup"),
        match_on: SC.inputVal("cfgMatch") || "email",
        action: SC.inputVal("cfgAction") || "warn",
        visibility: SC.inputVal("cfgVis") || "private",
        stage_key: SC.inputVal("cfgStage"),
        field_key: SC.inputVal("cfgKey"),
        conditions: { field: SC.inputVal("cfgField") || "qualification.budget", op: SC.inputVal("cfgOp") || "is_true", value: SC.inputVal("cfgValue") }
      };
      if (!payload.label && !payload.name) { SC.toast("Label is required", true); return; }
      SC.crmApi("settings/" + resource, { method: "POST", body: payload }).then(function () {
        SC.crmCatalog = null;
        SC.loadCrmCatalog(true).then(function () { SC.toast("Saved"); SC.route(); });
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "crm-config-disable": function () {
      if (!SC.crmApi) return;
      var resource = el.getAttribute("data-resource");
      var id = el.getAttribute("data-id");
      SC.crmApi("settings/" + resource + "/" + encodeURIComponent(id) + "/disable", { method: "POST", body: {} }).then(function () {
        SC.crmCatalog = null;
        SC.loadCrmCatalog(true).then(function () { SC.toast("Disabled"); SC.route(); });
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to disable", true); });
    },
    "crm-config-save-conversion": function () {
      if (!SC.crmApi) return;
      var id = el.getAttribute("data-id");
      var body = {
        rule_key: "default",
        label: "Conversion rules",
        settings: {
          require_qualified: !!(document.getElementById("cfgRequireQual") && document.getElementById("cfgRequireQual").checked),
          dedupe_account: !!(document.getElementById("cfgDedupeAcct") && document.getElementById("cfgDedupeAcct").checked),
          dedupe_contact: !!(document.getElementById("cfgDedupeContact") && document.getElementById("cfgDedupeContact").checked),
          keep_lead: true,
          lost_reasons: (SC.inputVal("cfgLostReasons") || "").split(/\n+/).map(function (s) { return s.trim(); }).filter(Boolean),
          nurture_reasons: (SC.inputVal("cfgNurtureReasons") || "").split(/\n+/).map(function (s) { return s.trim(); }).filter(Boolean)
        }
      };
      var path = id ? ("settings/conversion-rules/" + id) : "settings/conversion-rules";
      SC.crmApi(path, { method: "POST", body: body }).then(function () {
        SC.crmCatalog = null;
        SC.loadCrmCatalog(true).then(function () { SC.toast("Conversion rules saved"); SC.route(); });
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "crm-config-save-pipeline": function () {
      if (!SC.crmApi) return;
      var lines = (SC.inputVal("cfgStages") || "").split(/\n+/);
        var stages = [];
        lines.forEach(function (line, i) {
          var parts = line.split("|");
          var name = (parts[0] || "").trim();
          if (!name) return;
          var prob = Number((parts[1] || "0").trim());
          var ready = (parts[2] || "").trim().toLowerCase().replace(/[\s-]+/g, "_");
          var term = /won|lost/i.test(name);
          var row = { name: name, probability: prob, sort_order: (i + 1) * 10, is_terminal: term, category: /won/i.test(name) ? "won" : (/lost/i.test(name) ? "lost" : "open") };
          if (ready) row.readiness_state = ready;
          stages.push(row);
        });
      SC.crmApi("settings/pipelines", { method: "POST", body: {
        name: SC.inputVal("cfgLabel") || "CRM Pipeline",
        code: SC.inputVal("cfgKey") || "crm_pipeline",
        is_default: !!(document.getElementById("cfgDefault") && document.getElementById("cfgDefault").checked),
        stages: stages
      }}).then(function () {
        SC.crmCatalog = null;
        SC.loadCrmCatalog(true).then(function () { SC.toast("Pipeline saved"); SC.route(); });
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "crm-apply-adv-filter": function () {
      var conditions = [];
      document.querySelectorAll("[data-filter-row]").forEach(function (row) {
        var field = (row.querySelector("[data-ff-field]") || {}).value;
        var op = (row.querySelector("[data-ff-op]") || {}).value;
        var value = (row.querySelector("[data-ff-value]") || {}).value;
        if (field && (value || /empty|today|yesterday|week|month|true|false/i.test(op || ""))) {
          conditions.push({ field: field, op: op, value: value });
        }
      });
      var logic = SC.inputVal("ffLogic") || "AND";
      var group = { op: logic, conditions: conditions, groups: [] };
      if (logic === "AND") {
        var byField = {};
        conditions.forEach(function (c) {
          byField[c.field] = byField[c.field] || [];
          byField[c.field].push(c);
        });
        var singles = [];
        var nested = [];
        Object.keys(byField).forEach(function (f) {
          if (byField[f].length > 1) nested.push({ op: "OR", conditions: byField[f] });
          else singles.push(byField[f][0]);
        });
        if (nested.length) group = { op: "AND", conditions: singles, groups: nested };
      }
      SC.state.crmAdvFilter = group;
      if (!SC.crmApi || (SC.useMockJourney && SC.useMockJourney())) {
        SC.closeModal();
        SC.toast("Filters stored");
        SC.route();
        return;
      }
      SC.crmApi("leads/filter", { method: "POST", body: { filters: group } }).then(function (data) {
        window.SC_DATA.crmLeads = data.items || [];
        SC.state.loadedLists.crmLeads = true;
        SC.closeModal();
        SC.toast("Filtered " + (data.total || 0) + " leads");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Filter failed", true); });
    },
    "crm-save-adv-view": function () {
      var name = SC.inputVal("ffViewName");
      if (!name) { SC.toast("Enter a view name", true); return; }
      var conditions = [];
      document.querySelectorAll("[data-filter-row]").forEach(function (row) {
        var field = (row.querySelector("[data-ff-field]") || {}).value;
        var op = (row.querySelector("[data-ff-op]") || {}).value;
        var value = (row.querySelector("[data-ff-value]") || {}).value;
        if (field && (value || op === "is_empty" || op === "today" || op === "this_month")) {
          conditions.push({ field: field, op: op, value: value });
        }
      });
      SC.crmApi("saved-views", { method: "POST", body: {
        name: name,
        visibility: "private",
        filters: { op: SC.inputVal("ffLogic") || "AND", conditions: conditions }
      }}).then(function () {
        SC.crmCatalog = null;
        SC.loadCrmCatalog(true);
        SC.toast("View saved");
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save view", true); });
    },
    "setup-customize-tiles": function () {
      SC.toast("Drag-to-reorder setup tiles coming soon — use Search setup for now");
    },
    "auto-asg-new": function () { SC.openAssignmentRuleModal({}); },
    "auto-rule-new": function () { SC.openAutomationRuleModal({}); },
    "auto-sla-new": function () { SC.openSlaRuleModal({}); },
    "auto-edit": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var kind = el.getAttribute("data-kind");
      var rid = el.getAttribute("data-id");
      var path = kind === "assignment" ? "assignment-rules/" : (kind === "sla" ? "sla-rules/" : "automation-rules/");
      if (kind === "sla") {
        var list = (SC.state.crmSlaRules && SC.state.crmSlaRules.items) || [];
        var found = list.filter(function (x) { return String(x.id) === String(rid); })[0];
        if (found) SC.openSlaRuleModal(found);
        return;
      }
      SC.crmApi(path + encodeURIComponent(rid)).then(function (row) {
        if (kind === "assignment") SC.openAssignmentRuleModal(row);
        else SC.openAutomationRuleModal(row);
      }).catch(function (err) { SC.toast((err && err.message) || "Load failed", true); });
    },
    "auto-asg-save": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var id = el.getAttribute("data-id");
      var field = SC.inputVal("asgField");
      var value = SC.inputVal("asgValue");
      var poolRaw = SC.inputVal("asgPool") || "";
      var body = {
        name: SC.inputVal("asgName"),
        entity_type: SC.inputVal("asgEntity") || "lead",
        priority: Number(SC.inputVal("asgPriority") || 100),
        strategy: SC.inputVal("asgStrategy") || "user",
        target_user_id: Number(SC.inputVal("asgUser") || 0) || null,
        target_team_id: Number(SC.inputVal("asgTeam") || 0) || null,
        pool: poolRaw.split(/[,\s]+/).map(function (x) { return parseInt(x, 10); }).filter(Boolean),
        fallback_user_id: Number(SC.inputVal("asgFallback") || 0) || null,
        fallback_mode: SC.inputVal("asgFallbackMode") || "fallback_user",
        stop_processing: !!(document.getElementById("asgStop") && document.getElementById("asgStop").checked),
        enabled: !!(document.getElementById("asgEnabled") && document.getElementById("asgEnabled").checked),
        conditions: field ? { logic: "AND", items: [{ field: field, op: SC.inputVal("asgOp") || "equals", value: value }] } : {}
      };
      var req = id
        ? SC.crmApi("assignment-rules/" + encodeURIComponent(id), { method: "POST", body: body })
        : SC.crmApi("assignment-rules", { method: "POST", body: body });
      req.then(function () {
        SC.toast("Assignment rule saved");
        SC.state.crmAssignmentRules = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "auto-rule-save": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var id = el.getAttribute("data-id");
      var field = SC.inputVal("autoField");
      var actionType = SC.inputVal("autoAction") || "create_followup";
      var extra = SC.inputVal("autoExtra");
      var action = { type: actionType, subject: SC.inputVal("autoSubject"), message: SC.inputVal("autoSubject") };
      if (actionType === "assign_user" || actionType === "notify_user") action.user_id = Number(extra) || 0;
      else action.due_minutes = Number(extra) || 30;
      var body = {
        name: SC.inputVal("autoName"),
        entity_type: SC.inputVal("autoEntity") || "lead",
        trigger: SC.inputVal("autoTrigger") || "lead_created",
        priority: Number(SC.inputVal("autoPriority") || 100),
        stop_processing: !!(document.getElementById("autoStop") && document.getElementById("autoStop").checked),
        enabled: !!(document.getElementById("autoEnabled") && document.getElementById("autoEnabled").checked),
        conditions: field ? { logic: "AND", items: [{ field: field, op: SC.inputVal("autoOp") || "equals", value: SC.inputVal("autoValue") }] } : {},
        actions: [action]
      };
      var req = id
        ? SC.crmApi("automation-rules/" + encodeURIComponent(id), { method: "POST", body: body })
        : SC.crmApi("automation-rules", { method: "POST", body: body });
      req.then(function () {
        SC.toast("Automation rule saved");
        SC.state.crmAutomationRules = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "auto-sla-save": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var id = el.getAttribute("data-id");
      var field = SC.inputVal("slaField");
      var body = {
        name: SC.inputVal("slaName"),
        entity_type: SC.inputVal("slaEntity") || "lead",
        sla_type: SC.inputVal("slaType") || "first_response",
        target_minutes: Number(SC.inputVal("slaMinutes") || 60),
        enabled: !!(document.getElementById("slaEnabled") && document.getElementById("slaEnabled").checked),
        conditions: field ? { logic: "AND", items: [{ field: field, op: "equals", value: SC.inputVal("slaValue") }] } : {},
        escalation_actions: [
          { type: "create_followup", subject: "SLA breached", due_minutes: 30 },
          { type: "notify_owner", title: "SLA breached", message: "Response SLA overdue." }
        ]
      };
      var req = id
        ? SC.crmApi("sla-rules/" + encodeURIComponent(id), { method: "POST", body: body })
        : SC.crmApi("sla-rules", { method: "POST", body: body });
      req.then(function () {
        SC.toast("SLA rule saved");
        SC.state.crmSlaRules = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Save failed", true); });
    },
    "auto-toggle": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var kind = el.getAttribute("data-kind");
      var rid = el.getAttribute("data-id");
      var on = el.getAttribute("data-on") === "1";
      var base = kind === "assignment" ? "assignment-rules/" : (kind === "sla" ? "sla-rules/" : "automation-rules/");
      SC.crmApi(base + encodeURIComponent(rid) + "/" + (on ? "enable" : "disable"), { method: "POST", body: {} }).then(function () {
        SC.toast(on ? "Enabled" : "Disabled");
        SC.state.crmAssignmentRules = null;
        SC.state.crmAutomationRules = null;
        SC.state.crmSlaRules = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Update failed", true); });
    },
    "auto-clone": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var kind = el.getAttribute("data-kind");
      var rid = el.getAttribute("data-id");
      var base = kind === "assignment" ? "assignment-rules/" : "automation-rules/";
      SC.crmApi(base + encodeURIComponent(rid) + "/clone", { method: "POST", body: {} }).then(function () {
        SC.toast("Cloned (disabled)");
        SC.state.crmAssignmentRules = null;
        SC.state.crmAutomationRules = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Clone failed", true); });
    },
    "auto-test": function () {
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var kind = el.getAttribute("data-kind");
      var rid = el.getAttribute("data-id");
      if (kind === "sla") { SC.toast("SLA test uses scheduled runner — enable and run php spark crm:automation-run"); return; }
      var sample = { territory: "West", source: "Website", status: "New", stage: "New", estimated_value: 100000 };
      var base = kind === "assignment" ? "assignment-rules/" : "automation-rules/";
      SC.crmApi(base + encodeURIComponent(rid) + "/test", { method: "POST", body: { record: sample } }).then(function (res) {
        SC.modal("Test Rule (no mutations)",
          "<pre style=\"white-space:pre-wrap;font-size:12px;max-height:360px;overflow:auto\">" + SC.esc(JSON.stringify(res, null, 2)) + "</pre>",
          '<button class="btn btn-primary" data-close-modal>Close</button>'
        );
      }).catch(function (err) { SC.toast((err && err.message) || "Test failed", true); });
    },
    "crm-trend-mode": function () {
      SC.state.crmTrendMode = (el && el.getAttribute("data-mode")) || "daily";
      SC.route();
    },
    "crm-adv-filters": function () {
      var extra = typeof SC.pages.crmAdvancedFilterDrawer === "function" ? SC.pages.crmAdvancedFilterDrawer() : "";
      SC.modal("Advanced Filters",
        extra +
        '<hr style="border:none;border-top:1px solid var(--border,#e5e7eb);margin:16px 0">' +
        '<div class="form-grid">' +
        SC.selectF("Status", "advStatus", [""].concat(SC.crmLeadStatuses || []), SC.state.crmStatus || "") +
        SC.selectF("Temperature", "advTemp", [""].concat(SC.crmTemperatures || []), SC.state.crmTemp || "") +
        SC.selectF("Owner", "advOwner", ["All Salespeople"].concat((SC_DATA.owners || []).map(function (o) { return o.name; })), SC.state.owner || "All Salespeople") +
        SC.selectF("Territory", "advTerritory", ["All Territories", "West", "South", "North", "East"], SC.state.territory || "All Territories") +
        SC.selectF("Source", "advSource", ["All Sources"].concat((((SC.crmCatalog || {}).sources) || []).map(function (s) { return s.name; })), SC.state.source || "All Sources") +
        "</div>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="crm-apply-adv" data-close-modal>Apply quick filters</button>'
      );
    },
    "crm-apply-adv": function () {
      var st = SC.inputVal("advStatus");
      SC.state.crmStatus = st || "";
      SC.state.crmTemp = SC.inputVal("advTemp") || "";
      var ow = SC.inputVal("advOwner");
      if (ow) SC.state.owner = ow;
      var ter = SC.inputVal("advTerritory");
      if (ter) SC.state.territory = ter;
      var src = SC.inputVal("advSource");
      if (src) SC.state.source = src;
      SC.toast("Filters applied");
      location.hash = "#crm/leads?view=" + (SC.state.crmLeadView || "list") + (st ? "&status=" + encodeURIComponent(st) : "");
    },
    "crm-col-chooser": function () {
      if (typeof SC.openColumnPicker === "function") SC.openColumnPicker("crm.leads");
    },
    "crm-save-cols": function () {
      var cols = [];
      document.querySelectorAll("[data-col]").forEach(function (cb) {
        if (cb.checked) cols.push(cb.getAttribute("data-col"));
      });
      if (!cols.length) cols = SC.crmLeadColumnsDefault.slice();
      try { localStorage.setItem("sc_crm_lead_cols", JSON.stringify(cols)); } catch (e) {}
      SC.toast("Columns saved");
      SC.route();
    },
    "crm-bulk-assign": function () {
      var ids = SC.selectedCrmLeadIds();
      if (!ids.length) { SC.toast("Select one or more leads", true); return; }
      if (typeof SC.opsAssignOpen === "function" && !(SC.useMockJourney && SC.useMockJourney())) {
        SC.opsAssignOpen("lead", ids);
        return;
      }
      SC.modal("Assign Owner",
        '<div class="field"><label>Owner</label><select class="select" style="width:100%" id="bulkOwner">' +
        (SC_DATA.owners || []).map(function (o) { return "<option>" + SC.esc(o.name) + "</option>"; }).join("") +
        "</select></div><p class=\"page-sub\">" + ids.length + " lead(s) selected</p>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="crm-do-bulk-assign" data-close-modal>Assign</button>'
      );
    },
    "crm-do-bulk-assign": function () {
      var ids = SC.selectedCrmLeadIds();
      var owner = SC.inputVal("bulkOwner");
      ids.forEach(function (id) {
        var l = SC.crmLeadById(id);
        if (l) { l.owner = owner; if (SC.leadStatusNorm(l) === "New") l.status = "Assigned"; SC.upsertItem("crmLeads", l); }
      });
      SC.toast("Assigned " + ids.length + " lead(s) to " + owner);
      SC.route();
    },
    "crm-bulk-status": function () {
      var ids = SC.selectedCrmLeadIds();
      if (!ids.length) { SC.toast("Select one or more leads", true); return; }
      SC.modal("Change Status",
        '<div class="field"><label>Status</label><select class="select" style="width:100%" id="bulkStatus">' +
        (SC.crmLeadStatuses || []).map(function (s) { return "<option>" + s + "</option>"; }).join("") +
        "</select></div>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="crm-do-bulk-status" data-close-modal>Update</button>'
      );
    },
    "crm-do-bulk-status": function () {
      var ids = SC.selectedCrmLeadIds();
      var status = SC.inputVal("bulkStatus");
      if (status === "Need Assessment") status = "Needs Assessment";
      if (SC.useMockJourney && SC.useMockJourney()) {
        ids.forEach(function (lid) {
          var l = SC.crmLeadById(lid);
          if (l) {
            l.status = status;
            if (status === "Qualified") { l.qualification_status = "Qualified"; l.buying_intent = l.buying_intent || "Confirmed"; }
            SC.upsertItem("crmLeads", l);
          }
        });
        SC.toast("Updated status for " + ids.length + " lead(s)");
        SC.route();
        return;
      }
      if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
      var pending = ids.map(function (lid) {
        return SC.crmApi("leads/" + encodeURIComponent(lid) + "/status", {
          method: "POST",
          body: { status: status, qualification_status: status === "Qualified" ? "Qualified" : undefined }
        }).then(function (row) { if (row) SC.upsertItem("crmLeads", row); });
      });
      Promise.all(pending).then(function () {
        SC.toast("Updated status for " + ids.length + " lead(s)");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to update status", true); });
    },
    "inq-to-opp": function () {
      var i = SC.inqById(id);
      if (!i) return;
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("inquiries/" + encodeURIComponent(i.id) + "/convert", { method: "POST", body: {} }).then(function (row) {
        SC.invalidateList("inquiries");
        SC.invalidateList("opportunities");
        if (row) SC.upsertItem("inquiries", row);
        var opp = row && row.opportunity ? row.opportunity : null;
        if (opp) SC.upsertItem("opportunities", opp);
        SC.toast("Converted to opportunity");
        location.hash = "#sales/opportunities/" + encodeURIComponent(opp && opp.id ? opp.id : "");
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to convert inquiry", true); });
    },
    "inq-not": function () {
      var i = SC.inqById(id);
      if (!i) return;
      SC.saveAndGo("inquiries/" + encodeURIComponent(i.id) + "/qualify", { status: "Not Interested" }, "inquiries", null, "Marked not interested");
    },
    "inq-close": function () {
      var i = SC.inqById(id);
      if (!i) return;
      SC.saveAndGo("inquiries/" + encodeURIComponent(i.id) + "/qualify", { status: "Closed" }, "inquiries", null, "Inquiry closed");
    },
    "save-opp": function () {
      var name = SC.inputVal("name");
      var company = SC.inputVal("company");
      if (!name || !company) { SC.toast("Opportunity name and buyer are required", true); return; }
      SC.saveAndGo("opportunities", {
        name: name,
        company: company,
        contact: SC.inputVal("contact"),
        phone: SC.inputVal("phone"),
        email: SC.inputVal("email"),
        product: SC.inputVal("product"),
        type: SC.inputVal("type"),
        amount: Number(SC.inputVal("amount") || 0),
        prob: Number(SC.inputVal("prob") || 40),
        close: SC.inputVal("close") || "30 Sep 2026",
        source: "Manual"
      }, "opportunities", "#sales/opportunities/", "Opportunity created");
    },
    "dup-opp": function () {
      var o = SC.oppById(id);
      if (!o) return;
      SC.saveAndGo("opportunities", {
        name: (o.name || "Opportunity") + " (copy)",
        company: o.company || o.customer,
        amount: o.amount,
        prob: 20,
        source: o.source || "Manual",
        stage: "New Opportunity"
      }, "opportunities", "#sales/opportunities/", "Opportunity duplicated");
    },
    "save-product": function () {
      var name = SC.inputVal("name");
      var price = SC.inputVal("price");
      if (!name || price === "") { SC.toast("Product name and selling price are required", true); return; }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("products", { method: "POST", body: {
        name: name,
        sku: SC.inputVal("sku"),
        category: SC.inputVal("category") || "General",
        unit: SC.inputVal("unit") || "Nos",
        price: Number(price),
        cost: Number(SC.inputVal("cost") || 0),
        tax: Number(SC.inputVal("tax") || 18),
        description: SC.inputVal("description")
      }}).then(function (row) {
        SC.invalidateList("products");
        if (row) SC.upsertItem("products", row);
        SC.toast("Product added");
        location.hash = row && row.id ? ("#sales/products/" + encodeURIComponent(row.id)) : "#sales/products";
      }).catch(function (err) {
        SC.toast((err && err.message) || "Unable to add product", true);
      });
    },
    "add-product": function () {
      var rec = typeof SC.currentRecord === "function" ? SC.currentRecord() : (id && typeof SC.oppById === "function" ? SC.oppById(id) : null);
      if (!rec || !rec.id) { SC.toast("Open a deal first.", true); return; }
      location.hash = typeof SC.dealProductHref === "function" ? SC.dealProductHref(rec) : ("#sales/quotations/new?opp=" + encodeURIComponent(rec.id));
    },
    "save-customer": function () {
      var name = SC.inputVal("name");
      if (!name) { SC.toast("Customer name is required", true); return; }
      SC.saveAndGo("customers", {
        name: name,
        type: SC.inputVal("type") || "SMB",
        phone: SC.inputVal("phone"),
        email: SC.inputVal("email"),
        gst: SC.inputVal("gst"),
        credit: Number(SC.inputVal("credit") || 0),
        territory: "West"
      }, "customers", "#sales/customers/", "Customer saved");
    },
    "save-order": function () {
      var customer = SC.inputVal("customer");
      var quote = SC.inputVal("quote");
      if (!customer && (!quote || /^none/i.test(quote))) {
        SC.toast("Select a customer or an accepted quotation", true);
        return;
      }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      var hash = location.hash || "";
      var opp = "";
      var m = hash.match(/[?&]opp=([^&]+)/);
      if (m) opp = decodeURIComponent(m[1]);
      SC.api("orders", { method: "POST", body: {
        customer: customer,
        quote: quote && !/^none/i.test(quote) ? quote : "",
        po: SC.inputVal("po"),
        del: SC.inputVal("del"),
        pay: SC.inputVal("pay"),
        opp: opp
      }}).then(function (row) {
        SC.invalidateList("orders");
        SC.invalidateList("quotes");
        if (row) SC.upsertItem("orders", row);
        SC.toast("Sales order saved as Draft");
        if (row && row.id) location.hash = "#sales/orders/" + encodeURIComponent(row.id);
        else location.hash = "#sales/orders";
      }).catch(function (err) {
        var msg = (err && err.message) || "Unable to save order";
        if (/already in sales order/i.test(msg)) {
          SC.modal("Already in Sales Order", "<p>" + SC.esc(msg) + "</p>",
            '<button class="btn" data-close-modal>Close</button><a class="btn btn-primary" href="#sales/orders" data-close-modal>Open Sales Orders</a>');
          return;
        }
        SC.toast(msg, true);
      });
    },
    "open-existing-so": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      var q = qid && typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      var existing = (SC_DATA.orders || []).find(function (o) {
        return q && (String(o.quote) === String(q.id) || String(o.quoteId) === String(q.id) || String(o.quote) === String(qid));
      });
      SC.modal("Already in Sales Order",
        "<p>This quotation is already converted" + (existing ? " to <strong>" + SC.esc(existing.id) + "</strong>" : "") + ". Duplicate sales orders are not created.</p>",
        '<button class="btn" data-close-modal>Close</button>' +
        (existing
          ? '<a class="btn btn-primary" href="#sales/orders/' + encodeURIComponent(existing.id) + '" data-close-modal>Open ' + SC.esc(existing.id) + "</a>"
          : '<a class="btn btn-primary" href="#sales/orders" data-close-modal>Open Sales Orders</a>'));
    },
    "record-pay": function () {
      SC.modal("Record payment",
        '<div class="form-grid"><div class="field"><label>Amount</label><input class="input" id="payAmt" value="50000"></div>' +
        '<div class="field"><label>Mode</label><select class="select" style="width:100%" id="payMode"><option>NEFT</option><option>UPI</option><option>Cheque</option><option>Cash</option></select></div>' +
        '<div class="field full"><label>Transaction reference</label><input class="input" id="payRef" value="TXN-DEMO"></div></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="do-pay" data-id="' + (id || "") + '">Save payment</button>');
    },
    "do-pay": function () {
      var amt = Number(SC.inputVal("payAmt") || 0);
      var inv = id ? SC.invById(id) : (SC_DATA.invoices || []).find(function (x) { return x.outstanding > 0; });
      if (!inv) { SC.toast("Invoice not found", true); return; }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("payments", { method: "POST", body: {
        invoice: inv.id,
        invoice_id: inv.numeric_id,
        amount: amt,
        mode: SC.inputVal("payMode") || "NEFT",
        reference: SC.inputVal("payRef")
      }}).then(function (row) {
        SC.invalidateList("payments");
        SC.invalidateList("invoices");
        if (row) SC.upsertItem("payments", row);
        SC.closeModal();
        SC.toast("Payment recorded");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to record payment", true); });
    },
    "remind-overdue": function () {
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("invoices/remind-overdue", { method: "POST", body: {} }).then(function (res) {
        SC.invalidateList("invoices");
        SC.toast("Reminders sent: " + ((res && res.sent) || 0));
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to send reminders", true); });
    },
    "receipt": function () { SC.toast("Receipt downloaded (demo)"); },
    "resolve-tix": function () {
      if (!id) { SC.toast("Select a support case", true); return; }
      if (window.SC.api) {
        SC.api("support/" + encodeURIComponent(id) + "/resolve", { method: "POST", body: {} }).then(function (row) {
          SC.invalidateList("tickets");
          if (row && typeof SC.upsertItem === "function") SC.upsertItem("tickets", row);
          SC.toast("Support case resolved");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to resolve case", true); });
        return;
      }
      var t = SC.tixById(id);
      if (t) t.status = "Resolved";
      SC.toast("Support request resolved");
      SC.route();
    },
    "sales-period": function (el) {
      var preset = el && el.getAttribute("data-preset");
      if (preset && typeof SC.loadSalesDashboard === "function") SC.loadSalesDashboard(preset);
    },
    "checkin": function () {
      SC.modal("Field check-in",
        '<div class="field"><label>Related opportunity</label><select class="select" style="width:100%" id="ciOpp">' +
        SC.filteredOpps().map(function (o) { return "<option>" + o.id + " · " + o.company + "</option>"; }).join("") + "</select></div>" +
        '<div class="field" style="margin-top:8px"><label>Notes</label><textarea class="textarea" id="ciNote">On site.</textarea></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="do-checkin">Check in</button>');
    },
    "do-checkin": function () {
      var note = SC.inputVal("ciNote") || "Field check-in";
      var label = SC.inputVal("ciOpp") || "";
      var opp = (SC_DATA.opportunities || []).find(function (o) {
        return label.indexOf(String(o.id)) === 0;
      });
      if (!window.SC.api) { SC.toast("Check-in could not be saved.", true); return; }
      SC.api("visits/check-in", { method: "POST", body: {
        notes: note,
        purpose: note,
        deal_id: opp && Number(opp.numeric_id || 0) > 0 ? Number(opp.numeric_id) : 0
      }}).then(function () {
        SC.closeModal();
        SC.toast("Checked in");
        if (typeof SC.invalidateList === "function") SC.invalidateList("activities");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Check-in was not saved", true); });
    },
    "pdf-quote": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      var q = qid && typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      if (!q) { SC.toast("Open a quotation first.", true); return; }
      SC.modal("Quotation", typeof SC.quotePreviewHtml === "function" ? SC.quotePreviewHtml(q) : "", '<button class="btn" data-close-modal>Close</button>');
    },
    "dup-quote": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      var q = qid && typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      location.hash = q && q.oppId ? ("#sales/quotations/new?opp=" + encodeURIComponent(q.oppId)) : "#sales/quotations/new";
    },
    "export-xlsx": function () {
      if (typeof SC.exportCurrentList === "function") SC.exportCurrentList();
      else SC.toast("Export unavailable", true);
    },
    "export": function () {
      if (typeof SC.exportCurrentList === "function") SC.exportCurrentList();
      else SC.toast("Export unavailable", true);
    },
    "import": function () {
      if (typeof SC.openImportModal === "function") SC.openImportModal();
      else SC.toast("Import unavailable", true);
    },
    "toast-import": function () {
      if (typeof SC.commitImportDraft === "function") SC.commitImportDraft();
    },
    "import-validate": function () {
      if (typeof SC.validateImportDraft === "function") SC.validateImportDraft();
    },
    "import-commit": function () {
      if (typeof SC.commitImportDraft === "function") SC.commitImportDraft();
    },
    "import-error-report": function () {
      if (typeof SC.downloadImportErrorReport === "function") SC.downloadImportErrorReport();
    },
    "import-download-template": function () {
      var kind = el.getAttribute("data-template") || (typeof SC.listModuleKey === "function" ? SC.listModuleKey() : "inquiries");
      if (typeof SC.downloadModuleImportTemplate === "function") SC.downloadModuleImportTemplate(kind);
    },
    "import-done": function () {
      SC.closeModal();
      if (typeof SC.route === "function") SC.route();
    },
    "save-view": function () { SC.toast("Report view saved for this session"); },
    "toast-page": function () { SC.toast("Page changed (demo)"); },
    "toast-range": function () {
      var from = SC.inputVal("fromD");
      var to = SC.inputVal("toD");
      if (!from || !to) { SC.toast("Choose a from date and a to date.", true); return; }
      var st = SC.ensureReportState();
      st.customFrom = from;
      st.customTo = to;
      st.period = from + " to " + to;
      SC.saveReportState();
      SC.toast("Date range set to " + from + " – " + to);
      SC.route();
    },
    "save-draft": function () {
      var body = typeof SC.quoteFormPayload === "function" ? SC.quoteFormPayload() : null;
      if (!body) return;
      SC.saveAndGo("quotations", body, "quotes", "#sales/quotations/", "Quote saved as draft");
    },
    "preview-quote": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      var q = qid && typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      if (!q) { SC.toast("Open a quotation first.", true); return; }
      SC.modal("Quote preview", typeof SC.quotePreviewHtml === "function" ? SC.quotePreviewHtml(q) : "", '<button class="btn" data-close-modal>Close</button>');
    },
    "submit-approval": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (!qid) { SC.toast("Open a quotation first", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("quotations/" + encodeURIComponent(qid) + "/submit", { method: "POST", body: {} }).then(function (row) {
        SC.invalidateList("quotes");
        SC.invalidateList("approvals");
        SC.invalidateList("opportunities");
        if (row) SC.upsertQuote(row);
        SC.toast(row && row.needs_approval ? "Sent to Approvals for discount review" : "Submitted for approval");
        location.hash = "#sales/approvals";
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to submit approval", true); });
    },
    "approve": function () {
      if (!id) { SC.toast("Select an approval request", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("approvals/" + encodeURIComponent(id) + "/approve", { method: "POST", body: { comments: "Approved" } }).then(function () {
        SC.invalidateList("approvals");
        SC.invalidateList("quotes");
        SC.invalidateList("opportunities");
        SC.toast("Approved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to approve", true); });
    },
    "reject": function () {
      if (!id) { SC.toast("Select an approval request", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("approvals/" + encodeURIComponent(id) + "/reject", { method: "POST", body: { comments: "Rejected" } }).then(function () {
        SC.invalidateList("approvals");
        SC.invalidateList("quotes");
        SC.invalidateList("opportunities");
        SC.toast("Rejected");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to reject", true); });
    },
    "send-back": function () {
      if (!id) { SC.toast("Select an approval request", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("approvals/" + encodeURIComponent(id) + "/reject", { method: "POST", body: { comments: "Returned for revision" } }).then(function () {
        SC.invalidateList("approvals");
        SC.invalidateList("quotes");
        SC.invalidateList("opportunities");
        SC.toast("Returned for revision");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to return", true); });
    },
    "columns": function () {
      var cols = ["ID", "Name", "Buyer", "Value", "Stage", "Owner", "Territory", "Close date"];
      SC.drawer("Column chooser", cols.map(function (c) {
        return '<label style="display:flex;gap:8px;padding:6px 0"><input type="checkbox" checked> ' + c + "</label>";
      }).join("") + '<button class="btn btn-primary btn-block" data-close-drawer style="margin-top:12px">Apply</button>');
    },
    "adv-filter": function () {
      SC.drawer("Advanced filters",
        '<div class="field"><label>Status</label><select class="select" style="width:100%"><option>Any</option><option>Open</option><option>Won</option></select></div>' +
        '<button class="btn btn-primary btn-block" data-close-drawer style="margin-top:12px">Apply filters</button>');
    },
    "assign": function () {
      var rec = typeof SC.currentRecord === "function" ? SC.currentRecord() : null;
      var rid = id || (rec && rec.id);
      if (!rid || typeof SC.opsAssignOpen !== "function") { SC.toast("Choose a record to assign.", true); return; }
      var entity = (location.hash || "").indexOf("#sales/inquiries") === 0 ? "lead" : "deal";
      SC.opsAssignOpen(entity, [rid], "owner");
    },
    "change-stage": function () {
      var stages = SC.pipelineStages();
      SC.modal("Change stage", '<select class="select" style="width:100%" id="stageSel">' + stages.map(function (s) { return "<option>" + s + "</option>"; }).join("") + "</select>",
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="do-stage" data-id="' + id + '">Update</button>');
    },
    "do-stage": function () {
      var sel = document.getElementById("stageSel");
      if (!sel) return;
      if (sel.value === "Won") { SC.closeModal(); SC.wonModal(id); return; }
      if (sel.value === "Lost") { SC.closeModal(); SC.lostModal(id); return; }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("opportunities/" + encodeURIComponent(id) + "/stage", { method: "POST", body: { stage: sel.value } }).then(function (row) {
        SC.invalidateList("opportunities");
        SC.upsertItem("opportunities", row);
        SC.closeModal();
        SC.toast("Stage updated");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to update stage", true); });
    },
    "confirm-crm-won": function () {
      var p = SC.pendingCrmClose;
      if (!p || !SC.crmApi) { SC.closeModal(); return; }
      var amount = Number(SC.inputVal("crmWonAmount") || 0);
      if (!amount) { SC.toast("Won amount is required", true); return; }
      SC.crmApi("opportunities/" + encodeURIComponent(p.id) + "/win", {
        method: "POST",
        body: { won_value: amount, close_date: SC.inputVal("crmWonDate"), win_reason: SC.inputVal("crmWonReason"), comment: SC.inputVal("crmWonComment") }
      }).then(function () {
        SC.pendingCrmClose = null;
        SC.closeModal();
        SC.toast("Opportunity marked Won.");
        SC.invalidateList("crmOpportunities");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Cannot mark Won", true); });
    },
    "confirm-crm-lost": function () {
      var p = SC.pendingCrmClose;
      if (!p || !SC.crmApi) { SC.closeModal(); return; }
      var reason = SC.inputVal("crmLostReason");
      if (!reason) { SC.toast("Lost reason is required", true); return; }
      SC.crmApi("opportunities/" + encodeURIComponent(p.id) + "/lose", {
        method: "POST",
        body: { lost_reason: reason, competitor: SC.inputVal("crmLostCompetitor"), comment: SC.inputVal("crmLostComment") }
      }).then(function () {
        SC.pendingCrmClose = null;
        SC.closeModal();
        SC.toast("Opportunity marked Lost.");
        SC.invalidateList("crmOpportunities");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Cannot mark Lost", true); });
    },
    "confirm-stage": function () {
      var p = SC.pendingStage;
      if (!p) { SC.closeModal(); return; }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); return; }
      SC.api("opportunities/" + encodeURIComponent(p.id) + "/stage", { method: "POST", body: { stage: p.stage } }).then(function (row) {
        SC.invalidateList("opportunities");
        SC.upsertItem("opportunities", row);
        SC.pendingStage = null;
        SC.closeModal();
        SC.toast("Stage updated");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to update stage", true); });
    },
    "log-call": function () { SC.openActivityModal("call", id); },
    "log-email": function () {
      var rec = typeof SC.currentRecord === "function" ? SC.currentRecord() : null;
      var related = id || (rec && rec.id) || "";
      var href = "#sales/email";
      if (rec && rec.kind === "lead") href = "#sales/email?inquiry=" + encodeURIComponent(related);
      else if (rec && rec.kind === "quote") href = "#sales/email?quote=" + encodeURIComponent(related);
      else if (related) href = "#sales/email?opp=" + encodeURIComponent(related);
      location.hash = href;
    },
    "send-quote": function () {
      var h = typeof SC.parseHash === "function" ? SC.parseHash() : { segs: [] };
      var onNew = h.segs && h.segs[1] === "quotations" && h.segs[2] === "new";
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (onNew || !qid) {
        var body = typeof SC.quoteFormPayload === "function" ? SC.quoteFormPayload(true) : null;
        if (!body) return;
        if (!body.email) { SC.toast("Customer email is required to send this quotation", true); return; }
        if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to send.", true); return; }
        SC.api("quotations", { method: "POST", body: body }).then(function (row) {
          if (typeof SC.upsertQuote === "function") SC.upsertQuote(row);
          SC.invalidateList("quotes");
          location.hash = "#sales/email?quote=" + encodeURIComponent(row && row.id ? row.id : "");
        }).catch(function (err) {
          SC.toast((err && err.message) || "Unable to save quotation", true);
        });
        return;
      }
      location.hash = "#sales/email?quote=" + encodeURIComponent(qid);
    },
    "send-system-email": function () {
      var to = SC.inputVal("emailTo");
      var kindSel = document.getElementById("emailKind");
      var kindOpt = kindSel && kindSel.options && kindSel.selectedIndex >= 0 ? kindSel.options[kindSel.selectedIndex] : null;
      var kind = (kindOpt && kindOpt.getAttribute("data-kind")) || SC.inputVal("emailKind") || "quotation";
      var proforma = SC.inputVal("emailProforma");
      var orderRef = SC.inputVal("emailOrder");
      var customerRef = SC.inputVal("emailCustomerId");
      var locked = !!document.querySelector("[data-quotation-locked]");
      var knownKind = { general: 1, greeting: 1, availability: 1, thankyou: 1, follow_up: 1, invoice: 1, proforma: 1, quotation: 1 };
      var contextKind = /^(inquiry_|lead_|cust_|order_|pay_|pod_|crm_|po_|contract_|ship_|ret_|support_|camp_|quote_revised$|quote_expiry$|quote_accept$|quote_negotiation$|invoice_document$|invoice_corrected$|invoice_followup$|invoice_clarify$|invoice_due$|pi_pending$)/.test(kind);
      var invoiceRef = SC.inputVal("emailInvoice");
      if (invoiceRef && kind === "invoice") {
        kind = "invoice_document";
        contextKind = true;
      }
      if (String(kind).indexOf("camp_") === 0) {
        var consent = document.getElementById("campConsent");
        if (!consent || !consent.checked) { SC.toast("Confirm that this recipient agreed to promotional email", true); return; }
      }
      if (!knownKind[kind] && !contextKind) {
        if (/free|avail/i.test(kind)) kind = "availability";
        else if (/greet/i.test(kind)) kind = "greeting";
        else if (/thank/i.test(kind)) kind = "thankyou";
        else if (/general/i.test(kind)) kind = "general";
        else if (/follow/i.test(kind)) kind = "follow_up";
        else if (/invoice/i.test(kind)) kind = "invoice";
        else if (/^proforma$/i.test(kind) || /^pi_/i.test(kind)) kind = "proforma";
        else kind = "quotation";
      }
      if (locked && kind === "quotation") {
        SC.toast("This quotation is accepted. Send an invoice or a follow-up. Another quotation is not sent.", true);
        return;
      }
      var quote = SC.inputVal("emailQuote");
      var opp = SC.inputVal("emailOpp");
      var inquiry = SC.inputVal("emailInquiry");
      if (!to) { SC.toast("Customer email is required", true); return; }
      // Catch common typos before SMTP (e.g. gamil.come).
      to = String(to).toLowerCase().trim()
        .replace(/@gamil\./g, "@gmail.").replace(/@gmial\./g, "@gmail.")
        .replace(/@gmaill\./g, "@gmail.").replace(/@gnail\./g, "@gmail.")
        .replace(/\.come$/g, ".com").replace(/\.con$/g, ".com");
      var toEl = document.getElementById("emailTo") || document.querySelector("[name='emailTo']");
      if (toEl) toEl.value = to;
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(to)) { SC.toast("Customer email looks invalid", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      var sendBtn = document.querySelector('[data-action="send-system-email"]');
      if (sendBtn && sendBtn.getAttribute("data-sending") === "1") return;
      var sendMail = function () {
      if (sendBtn) { sendBtn.setAttribute("data-sending", "1"); sendBtn.disabled = true; }
      var body = {
        to: to,
        kind: kind,
        quote: (contextKind && String(kind).indexOf("quote_") !== 0) ? "" : quote,
        opp: opp,
        inquiry: inquiry,
        order: orderRef,
        customer: customerRef || (contextKind ? "" : SC.inputVal("emailCustomer")),
        proforma: kind === "proforma" ? proforma : "",
        invoice: invoiceRef,
        po: SC.inputVal("emailPo"),
        contract: SC.inputVal("emailContract"),
        return: SC.inputVal("emailReturn"),
        consent: (document.getElementById("campConsent") && document.getElementById("campConsent").checked) ? "1" : "",
        note: SC.inputVal("emailNote"),
        subject: SC.inputVal("emailSubject"),
        amount: SC.inputVal("emailAmount"),
        template_id: SC.inputVal("emailTemplateId")
      };
      var path = kind === "proforma" && proforma ? ("proformas/" + encodeURIComponent(proforma) + "/send") : "email/send";
      SC.api(path, { method: "POST", body: body }).then(function (row) {
        if (sendBtn) { sendBtn.removeAttribute("data-sending"); sendBtn.disabled = false; }
        if (kind === "proforma") {
          SC.upsertItem("proformas", row);
          SC.invalidateList("proformas");
          var sentPi = (row && row.email) ? row.email : to;
          SC.toast("Proforma sent to " + sentPi + ". Check Inbox and Spam.");
          location.hash = "#sales/proformas/" + encodeURIComponent((row && row.id) || proforma);
          return;
        }
        if (contextKind || kind === "general" || kind === "greeting" || kind === "availability" || kind === "thankyou") {
          var sentNote = (row && row.sent_to) ? row.sent_to : to;
          SC.toast("Email sent to " + sentNote);
          if (invoiceRef) location.hash = "#sales/invoices/" + encodeURIComponent(invoiceRef);
          else if (orderRef) location.hash = "#sales/orders/" + encodeURIComponent(orderRef);
          else if (customerRef) location.hash = "#sales/customers/" + encodeURIComponent(customerRef);
          else if (inquiry) location.hash = "#sales/inquiries/" + encodeURIComponent(inquiry);
          else if (opp) location.hash = "#sales/opportunities/" + encodeURIComponent(opp);
          else SC.route();
          return;
        }
        if (typeof SC.upsertQuote === "function") SC.upsertQuote(row);
        SC.invalidateList("quotes");
        var sentTo = (row && row.sent_to) ? row.sent_to : to;
        SC.toast("Sent to " + sentTo + ". Check Inbox and Spam.");
        if (row && row.id) location.hash = "#sales/quotations/" + encodeURIComponent(row.id);
        else SC.route();
      }).catch(function (err) {
        if (sendBtn) { sendBtn.removeAttribute("data-sending"); sendBtn.disabled = false; }
        SC.toast((err && err.message) || "Unable to send email — SMTP failed", true);
      });
      };
      var editorKey = quote ? "email:" + quote : "";
      var editor = editorKey ? document.querySelector('[data-quote-editor="' + editorKey + '"]') : null;
      if (contextKind || kind === "general" || kind === "greeting" || kind === "availability" || kind === "thankyou" || kind === "proforma" || kind === "invoice" || (locked && kind === "follow_up")) {
        sendMail();
        return;
      }
      if (editor && typeof SC.quoteCommercialPayload === "function") {
        var commercial = SC.quoteCommercialPayload(editorKey);
        if (!commercial) return;
        SC.api("quotations/" + encodeURIComponent(quote) + "/commercial", { method: "POST", body: commercial }).then(function (saved) {
          if (saved && typeof SC.upsertQuote === "function") SC.upsertQuote(saved);
          if (SC.state && SC.state.quoteDrafts) delete SC.state.quoteDrafts[editorKey];
          sendMail();
        }).catch(function (err) { SC.toast((err && err.message) || "Save the products and price before sending", true); });
        return;
      }
      sendMail();
    },
    "sched-meet": function () { SC.openActivityModal("meeting", id); },
    "follow-up": function () { SC.openActivityModal("follow_up", id); },
    "add-task": function () { SC.openActivityModal("task", id); },
    "add-note": function () { SC.openActivityModal("note", id); },
    "save-activity": function () {
      var type = (document.getElementById("actType") && document.getElementById("actType").value) || "task";
      var related = (document.getElementById("actRelated") && document.getElementById("actRelated").value) || id || "";
      if (!related) { SC.toast("Select an opportunity or inquiry", true); return; }
      var notes = (document.getElementById("actNotes") && document.getElementById("actNotes").value) || "";
      var subject = SC.inputVal("actSubject");
      var when = (document.getElementById("actWhen") && document.getElementById("actWhen").value) || "";
      if (type === "follow_up" && !when) { SC.toast("Follow-up time is required", true); return; }
      if (type === "note" && !notes.trim()) { SC.toast("Note text is required", true); return; }
      if (type === "task" && !subject) { SC.toast("Task title is required", true); return; }
      if (!window.SC.api && !SC.crmApi) { SC.toast("Sales API unavailable", true); return; }
      var relatedType = (document.getElementById("actRelatedType") && document.getElementById("actRelatedType").value) || "";
      if (!relatedType) relatedType = "deal";
      if (related.indexOf("COPP") === 0) relatedType = "crm_opportunity";
      else if (related.indexOf("INQ") === 0 || related.indexOf("L-") === 0) relatedType = "lead";
      else if (related.indexOf("CUS") === 0 || related.indexOf("ACC") === 0) relatedType = "account";
      else if (SC.crmLeadById && SC.crmLeadById(related)) relatedType = "lead";
      else if (SC.crmOppById && SC.crmOppById(related)) relatedType = "crm_opportunity";
      else if ((SC_DATA.crmAccounts || []).some(function (a) { return String(a.id) === String(related) || String(a.numeric_id) === String(related); })) relatedType = "account";
      var payload = {
        type: type,
        related: related,
        related_entity_type: relatedType,
        subject: subject,
        notes: notes,
        when: when,
        outcome: SC.inputVal("actOutcome"),
        duration: SC.inputVal("actDuration"),
        to: SC.inputVal("actTo"),
        email_subject: subject,
        followup_type: SC.inputVal("actFollowType") || type,
        priority: SC.inputVal("actPriority") || "Medium",
        customer_response: SC.inputVal("actResponse"),
        objection: SC.inputVal("actObjection"),
        next_action: SC.inputVal("actNextAction"),
        expected_purchase_date: SC.inputVal("actPurchase")
      };
      var toAddr = SC.inputVal("actTo");
      var useCrm = relatedType === "lead" || relatedType === "crm_opportunity" || relatedType === "account" || relatedType === "contact";
      var path = type === "note" ? "activities/notes" : "activities";
      if (type === "note") payload.body = notes;
      var saver = (useCrm && SC.crmApi && type !== "note") ? SC.crmApi : SC.api;
      saver(path, { method: "POST", body: payload }).then(function (row) {
        if (type === "note") {
          window.SC_DATA.notes = window.SC_DATA.notes || [];
          row.related = related;
          window.SC_DATA.notes.unshift(row);
        } else if (typeof SC.upsertActivity === "function") {
          SC.upsertActivity(row);
          if (notes) {
            window.SC_DATA.notes = window.SC_DATA.notes || [];
            window.SC_DATA.notes.unshift({ title: subject || type, body: notes, related: related, at: row.when || "", note_type: type });
          }
        }
        SC.invalidateList("activities");
        SC.closeModal();
        var msg = type === "call" ? "Call logged" : (type === "email" ? "Email logged" : (type === "meeting" ? "Meeting scheduled" : (type === "note" ? "Note added" : "Activity saved")));
        SC.toast(msg);
        if (type === "email" && toAddr) {
          window.open("mailto:" + encodeURIComponent(toAddr) + "?subject=" + encodeURIComponent(subject || "Follow-up") + "&body=" + encodeURIComponent(notes || ""), "_blank");
        }
        if (SC.state && SC.state.loadedActs) SC.state.loadedActs[related] = false;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save activity", true); });
    },
    "save-need": function () {
      var rec = typeof SC.currentRecord === "function" ? SC.currentRecord() : SC.oppById(id);
      var rid = id || (rec && rec.id);
      if (!rid) { SC.toast("Deal not found.", true); return; }
      var reqEl = document.getElementById("deal_req");
      var requirement = reqEl ? String(reqEl.value || "").trim() : "";
      var qty = (document.getElementById("qty") && document.getElementById("qty").value) || "";
      var budget = (document.getElementById("budget") && document.getElementById("budget").value) || "";
      if (!requirement) { SC.toast("Requirement details are required.", true); return; }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor to save.", true); return; }
      SC.api("opportunities/" + encodeURIComponent(rid) + "/requirement", {
        method: "POST",
        body: { requirement: requirement, qty: qty, budget: budget }
      }).then(function (row) {
        SC.invalidateList("opportunities");
        if (row) SC.upsertItem("opportunities", row);
        SC.toast("Requirement saved.");
        SC.route();
      }).catch(function (err) {
        SC.toast((err && err.message) || "Unable to save requirement.", true);
      });
    },
    "customer-search": function () {
      SC.state.customerQ = SC.inputVal("customerQ");
      SC.route();
    },
    "quote-add-line": function () {
      var key = el.getAttribute("data-key") || "new";
      var draft = SC.captureQuoteDraft(key) || { lines: [] };
      draft.lines.push(typeof SC.quoteBlankLine === "function" ? SC.quoteBlankLine() : { name: "", product_id: "", qty: "1", rate: "", discount_pct: "0", gst: "18", cap: "" });
      SC.state.quoteDrafts[key] = draft;
      SC.route();
    },
    "quote-remove-line": function () {
      var key = el.getAttribute("data-key") || "new";
      var index = Number(el.getAttribute("data-index"));
      var draft = SC.captureQuoteDraft(key) || { lines: [] };
      draft.lines.splice(index, 1);
      if (!draft.lines.length) draft.lines.push(typeof SC.quoteBlankLine === "function" ? SC.quoteBlankLine() : { name: "", product_id: "", qty: "1", rate: "", discount_pct: "0", gst: "18", cap: "" });
      SC.state.quoteDrafts[key] = draft;
      SC.route();
    },
    "quote-discount-request": function () {
      var qid = id || SC.inputVal("emailQuote");
      var key = el.getAttribute("data-key") || qid;
      if (!qid) { SC.toast("Save the quotation first, then request approval", true); return; }
      var body = typeof SC.quoteCommercialPayload === "function" ? SC.quoteCommercialPayload(key) : null;
      if (!body) return;
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("quotations/" + encodeURIComponent(qid) + "/commercial", { method: "POST", body: body }).then(function () {
        return SC.api("quotations/" + encodeURIComponent(qid) + "/discount-request", { method: "POST", body: {} });
      }).then(function (row) {
        if (SC.state && SC.state.quoteDrafts) delete SC.state.quoteDrafts[key];
        SC.invalidateList("quotes");
        SC.invalidateList("approvals");
        if (row) SC.upsertQuote(row);
        SC.toast("Request sent. A sales manager or owner reviews it under Approvals.");
        location.hash = "#sales/approvals";
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to send the discount request", true); });
    },
    "save-price-book": function () {
      var bookId = id;
      if (!bookId) { SC.toast("Open a price book first", true); return; }
      var items = [];
      document.querySelectorAll("[data-price-row]").forEach(function (row) {
        var price = (row.querySelector(".pb-price") || {}).value || "0";
        var cap = (row.querySelector(".pb-cap") || {}).value || "";
        var gst = (row.querySelector(".pb-gst") || {}).value || "18";
        var inBook = row.getAttribute("data-in-book") === "1";
        var samePrice = String(price) === String(row.getAttribute("data-list") || "0");
        var sameGst = String(gst) === String(row.getAttribute("data-tax") || "18");
        if (!inBook && cap === "" && samePrice && sameGst) return;
        items.push({
          product_id: row.getAttribute("data-product"),
          unit_price: price,
          min_quantity: (row.querySelector(".pb-min") || {}).value || 1,
          max_discount_pct: cap === "" ? 0 : cap,
          gst: gst
        });
      });
      if (!items.length) { SC.toast("There are no prices to save", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("price-books/" + encodeURIComponent(bookId) + "/items", { method: "POST", body: { items: items } }).then(function (book) {
        if (book) SC.upsertItem("priceBooks", book);
        SC.invalidateList("priceBooks");
        SC.invalidateList("products");
        SC.toast("Prices saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save prices", true); });
    },
    "save-quote-commercial": function () {
      var qid = id;
      if (!qid) { SC.toast("Open a quotation first", true); return; }
      var body = SC.quoteCommercialPayload(qid);
      if (!body) return;
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("quotations/" + encodeURIComponent(qid) + "/commercial", { method: "POST", body: body }).then(function (row) {
        if (SC.state && SC.state.quoteDrafts) delete SC.state.quoteDrafts[qid];
        SC.invalidateList("quotes");
        if (row) SC.upsertQuote(row);
        SC.toast("Products, discount, and final price saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save the quotation", true); });
    },
    "revise-quote": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (!qid) { SC.toast("Open a quotation to revise", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      var q = typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      var desc = "";
      var descEl = document.getElementById("quote_description");
      if (descEl) desc = descEl.value || "";
      else if (q) desc = q.document_description || "";
      SC.modal("Revise quotation",
        '<p class="page-sub" style="margin-top:0">A revision can change terms, description, extra fields, products, or the price. Leave the amount boxes empty when the price is not changing.</p>' +
        '<div class="field"><label class="req">What changed</label><textarea class="textarea" id="revReason" rows="3" placeholder="For example: new delivery time, a replaced product, or updated payment terms"></textarea></div>' +
        SC.field("Valid until", "revValid", (q && q.valid) || "") +
        SC.field("Payment terms", "revPay", (q && (q.payment || q.terms)) || "") +
        SC.field("Delivery terms", "revDel", (q && q.delivery) || "") +
        '<div class="field"><label>Description / scope</label><textarea class="textarea" id="revDesc" rows="3">' + SC.esc(desc) + "</textarea></div>" +
        '<p class="page-sub">Extra fields on this quotation are saved with the revision. Edit products in the table on this page before you create the revision if the products changed.</p>' +
        '<h4 style="margin:14px 0 6px">Amount, only if it is changing</h4>' +
        '<p class="page-sub" style="margin-top:0">Leave these blank to keep the current price.</p>' +
        SC.field("Discount %", "revDiscPct", "") +
        SC.field("Discount amount", "revDisc", "") +
        SC.field("Revised total", "revTotal", ""),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="revise-quote-go" data-id="' + qid + '">Create revision</button>');
    },
    "revise-quote-go": function () {
      var qid = id;
      var reason = (document.getElementById("revReason") && document.getElementById("revReason").value || "").trim();
      if (!reason) { SC.toast("Describe what changed. It does not have to be the price.", true); return; }
      var body = {
        reason: reason,
        valid_until: SC.inputVal("revValid"),
        payment_terms: SC.inputVal("revPay"),
        delivery_terms: SC.inputVal("revDel"),
        document_description: (document.getElementById("revDesc") && document.getElementById("revDesc").value) || "",
        custom_fields: typeof SC.collectDocFields === "function" ? SC.collectDocFields() : {}
      };
      var pct = String(SC.inputVal("revDiscPct") || "").trim();
      var disc = String(SC.inputVal("revDisc") || "").trim();
      var total = String(SC.inputVal("revTotal") || "").trim();
      if (pct !== "") body.discount_pct = pct;
      if (disc !== "") body.discount = disc;
      if (total !== "") body.total = total;
      var q = typeof SC.quoteById === "function" ? SC.quoteById(qid) : null;
      if (q && typeof SC.captureQuoteDraft === "function" && document.querySelector('[data-quote-editor="' + qid + '"]')) {
        var draft = SC.captureQuoteDraft(qid);
        var lines = ((draft && draft.lines) || []).filter(function (line) {
          return Number(line.product_id) > 0 && String(line.name || "").trim() !== "";
        });
        var saved = (q.items || []).map(function (ln) {
          return [ln.product_id || "", ln.qty || ln.quantity || "", ln.rate || ln.unit_price || "", ln.discount_pct || "", ln.delivery_days || ""].join(":");
        }).join("|");
        var now = lines.map(function (line) {
          return [line.product_id || "", line.qty || "", line.rate || "", line.discount_pct || "", line.delivery_days || ""].join(":");
        }).join("|");
        if (lines.length && now !== saved) {
          body.items = lines.map(function (line) {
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
          });
        }
      }
      SC.api("quotations/" + encodeURIComponent(qid) + "/revise", { method: "POST", body: body }).then(function (row) {
        SC.invalidateList("quotes");
        SC.invalidateList("approvals");
        SC.invalidateList("opportunities");
        if (row) {
          row.detail_loaded = true;
          SC.upsertQuote(row);
        }
        SC.closeModal();
        if (row && row.needs_approval) {
          SC.toast("Revision " + (row.revision || "") + " — " + (row.discount_pct || "") + "% discount sent to Approvals");
          location.hash = "#sales/approvals";
        } else {
          SC.toast("Revision " + ((row && row.revision) || "") + " created — opportunity moved to Negotiation");
          if (row && row.id) location.hash = "#sales/quotations/" + encodeURIComponent(row.id);
          else SC.route();
        }
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to revise", true); });
    },
    "req-approval": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (qid && window.SC.api) {
        SC.api("quotations/" + encodeURIComponent(qid) + "/submit", { method: "POST", body: {} }).then(function (row) {
          SC.invalidateList("quotes");
          SC.invalidateList("approvals");
          SC.invalidateList("opportunities");
          if (row) SC.upsertQuote(row);
          SC.toast("Discount approval queued");
          location.hash = "#sales/approvals";
        }).catch(function (err) { SC.toast((err && err.message) || "Unable to request approval", true); });
        return;
      }
      location.hash = "#sales/approvals";
    },
    "accept-offer": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (!qid) { SC.toast("Open the quotation, or wait for the customer to accept from the email", true); return; }
      SC.modal("Record acceptance",
        SC.selectF("Acceptance mode", "accMode", ["Online link", "Customer email", "Signed quotation", "Customer PO"]) +
        SC.field("Evidence / PO / link", "accEvidence", ""),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-ok" data-action="accept-offer-go" data-id="' + qid + '">Accept & create order</button>');
    },
    "accept-offer-go": function () {
      var qid = id;
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      var modeMap = { "Online link": "online", "Customer email": "email", "Signed quotation": "signed", "Customer PO": "purchase_order" };
      var modeLabel = SC.inputVal("accMode") || "Online link";
      SC.api("quotations/" + encodeURIComponent(qid) + "/accept", { method: "POST", body: {
        mode: modeMap[modeLabel] || "online",
        evidence: SC.inputVal("accEvidence")
      }}).then(function (row) {
        if (typeof SC.upsertQuote === "function") SC.upsertQuote(row);
        if (row && row.order && typeof SC.upsertOrder === "function") SC.upsertOrder(row.order);
        SC.invalidateList("quotes");
        SC.invalidateList("orders");
        SC.invalidateList("opportunities");
        SC.invalidateList("approvals");
        SC.closeModal();
        if (row && row.already) {
          var so = row.order && row.order.id ? row.order.id : "";
          SC.modal("Already in Sales Order",
            "<p>" + SC.esc(row.already_message || ("This quotation is already in Sales Order" + (so ? " " + so : ""))) + "</p>",
            '<button class="btn" data-close-modal>Close</button>' +
            (so ? '<a class="btn btn-primary" href="#sales/orders/' + encodeURIComponent(so) + '" data-close-modal>Open order</a>' : '<a class="btn btn-primary" href="#sales/orders" data-close-modal>Open Sales Orders</a>'));
          return;
        }
        SC.toast("Quotation accepted and locked · Sales Order created");
        if (row && row.order && row.order.id) location.hash = "#sales/orders/" + encodeURIComponent(row.order.id);
        else SC.route();
      }).catch(function (err) {
        var msg = (err && err.message) || "Unable to accept quotation";
        if (/already in sales order/i.test(msg)) {
          SC.modal("Already in Sales Order", "<p>" + SC.esc(msg) + "</p>",
            '<button class="btn" data-close-modal>Close</button><a class="btn btn-primary" href="#sales/orders" data-close-modal>Open Sales Orders</a>');
          return;
        }
        SC.toast(msg, true);
      });
    },
    "confirm-order": function () {
      if (!id) return;
      SC.api("orders/" + encodeURIComponent(id) + "/confirm", { method: "POST", body: {} }).then(function (row) {
        SC.invalidateList("orders");
        if (row) SC.upsertOrder(row);
        SC.toast("Order confirmed · stock request sent");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to confirm", true); });
    },
    "order-stock": function () {
      SC.api("orders/" + encodeURIComponent(id) + "/stock-request", { method: "POST", body: {} }).then(function (row) {
        SC.toast("Stock request " + ((row && row.request_no) || "") + " · " + ((row && row.availability) || "sent"));
      }).catch(function (err) { SC.toast((err && err.message) || "Stock request failed", true); });
    },
    "order-pack": function () {
      if (!id) { SC.toast("Open the sales order first", true); return; }
      SC.api("orders/" + encodeURIComponent(id) + "/pack", { method: "POST", body: {} }).then(function (row) {
        if (row && typeof SC.upsertOrder === "function") SC.upsertOrder(row);
        SC.invalidateList("orders");
        SC.invalidateList("deliveries");
        SC.toast("Status saved: Packed");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Pack failed", true); });
    },
    "order-dispatch": function () {
      SC.modal("Dispatch",
        SC.field("Challan no.", "challan", "") + SC.field("Transporter", "transporter", "") + SC.field("Tracking no.", "tracking", ""),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="order-dispatch-go" data-id="' + id + '">Dispatch</button>');
    },
    "order-dispatch-go": function () {
      if (!id) { SC.toast("Open the sales order first", true); return; }
      SC.api("orders/" + encodeURIComponent(id) + "/dispatch", { method: "POST", body: {
        challan: SC.inputVal("challan"), transporter: SC.inputVal("transporter"), tracking: SC.inputVal("tracking")
      }}).then(function (row) {
        if (row && row.id && typeof SC.upsertOrder === "function") SC.upsertOrder(row);
        SC.closeModal();
        SC.invalidateList("orders");
        SC.invalidateList("deliveries");
        SC.invalidateList("invoices");
        SC.toast("Status saved: Dispatched");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Dispatch failed", true); });
    },
    "order-transit": function () {
      SC.api("orders/" + encodeURIComponent(id) + "/in-transit", { method: "POST", body: {} }).then(function () { SC.toast("In Transit"); SC.route(); })
        .catch(function (err) { SC.toast((err && err.message) || "Update failed", true); });
    },
    "order-deliver": function () {
      SC.modal("Delivery confirmation",
        SC.deliveryConfirmBody(),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-ok" data-action="order-deliver-go" data-id="' + id + '">Mark delivered</button>');
    },
    "order-deliver-go": function () {
      if (!id) { SC.toast("Open the sales order first", true); return; }
      var fileEl = document.getElementById("podFile");
      var file = fileEl && fileEl.files && fileEl.files[0];
      var body;
      if (file) {
        if (file.size > 8 * 1024 * 1024) { SC.toast("Proof file must be 8 MB or smaller", true); return; }
        body = new FormData();
        body.append("pod", SC.inputVal("pod"));
        body.append("note", SC.inputVal("delNote"));
        body.append("pod_file", file, file.name);
      } else {
        body = { pod: SC.inputVal("pod"), note: SC.inputVal("delNote") };
      }
      SC.api("orders/" + encodeURIComponent(id) + "/deliver", { method: "POST", body: body }).then(function (row) {
        if (row && row.id && typeof SC.upsertOrder === "function") SC.upsertOrder(row);
        SC.closeModal();
        SC.invalidateList("orders");
        SC.invalidateList("deliveries");
        SC.toast(file ? "Delivered. Proof saved." : "Delivered");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Delivery update failed", true); });
    },
    "create-invoice": function () {
      SC.api("orders/" + encodeURIComponent(id) + "/invoice", { method: "POST", body: { rule: "on_dispatch" } }).then(function (row) {
        SC.invalidateList("invoices");
        SC.toast("Invoice " + ((row && row.id) || "") + " generated");
        if (row && row.id) location.hash = "#sales/invoices/" + encodeURIComponent(row.id);
        else SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Invoice failed", true); });
    },
    "mark-delivered": function () {
      if (!id) { SC.toast("Open the sales order to confirm delivery"); return; }
      SC.modal("Delivery confirmation",
        SC.deliveryConfirmBody(),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-ok" data-action="order-deliver-go" data-id="' + id + '">Mark delivered</button>');
    },
    "return-goods-receive": function () { SC.returnAction(id, "receive", {}, "Returned goods received"); },
    "return-inspect": function () {
      SC.modal("Inspect returned goods",
        SC.selectF("Result", "inspResult", ["Restockable", "Repairable", "Damaged", "Scrap", "Supplier return"]),
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="return-inspect-go" data-id="' + id + '">Save</button>');
    },
    "return-inspect-go": function () {
      var map = { Restockable: "restockable", Repairable: "repairable", Damaged: "damaged", Scrap: "scrap", "Supplier return": "supplier_return" };
      SC.closeModal();
      SC.returnAction(id, "inspect", { result: map[SC.inputVal("inspResult")] || "restockable" }, "Inspection saved");
    },
    "reject-offer": function () {
      var qid = typeof SC.quoteIdForAction === "function" ? SC.quoteIdForAction(id) : id;
      if (!qid) { SC.toast("Open the quotation to reject it", true); return; }
      SC.modal("Reject quotation",
        '<div class="field"><label class="req">Why is this quotation rejected?</label><textarea class="textarea" id="rejReason" name="rejReason" placeholder="The customer, or you, should say why"></textarea></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-danger" data-action="reject-offer-go" data-id="' + qid + '">Reject</button>');
    },
    "reject-offer-go": function () {
      var qid = id;
      var reason = ((document.getElementById("rejReason") || {}).value || "").trim();
      if (!reason) { SC.toast("Say why this quotation is rejected", true); return; }
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("quotations/" + encodeURIComponent(qid) + "/reject", { method: "POST", body: { reason: reason } }).then(function (row) {
        if (typeof SC.upsertQuote === "function") SC.upsertQuote(row);
        SC.closeModal();
        SC.invalidateList("quotes");
        SC.invalidateList("opportunities");
        SC.toast("Quotation rejected");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to reject quotation", true); });
    },
    "save-return": function () {
      var quote = SC.inputVal("quote");
      var order = SC.inputVal("order");
      var reason = SC.inputVal("reason");
      var qty = Number(SC.inputVal("qty") || 0);
      if (!quote && !order) { SC.toast("Select an accepted quotation or sales order", true); return; }
      if (!reason) { SC.toast("Return reason is mandatory", true); return; }
      var resLabel = SC.inputVal("resolution") || "Replacement";
      var resMap = { Replacement: "replacement", Repair: "repair", "Credit Note": "credit_note", Refund: "refund" };
      var items = [];
      document.querySelectorAll(".ret-item-qty").forEach(function (el) {
        items.push({ key: el.getAttribute("data-key"), qty: Number(el.value || 0) });
      });
      if (!window.SC.api) { SC.toast("Sales API unavailable", true); return; }
      SC.api("returns", { method: "POST", body: {
        quote: quote, order: order, reason: reason, condition: SC.inputVal("condition"),
        notes: SC.inputVal("notes"), qty: qty, resolution: resMap[resLabel] || resLabel, items: items
      }}).then(function (row) {
        SC.upsertReturn(row);
        SC.toast("Return request created");
        location.hash = "#sales/returns/" + (row && row.id ? row.id : "");
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to create return", true); });
    },
    "return-approve": function () { SC.returnAction(id, "approve", {}, "Return approved"); },
    "return-reject": function () {
      SC.modal("Reject return",
        '<div class="field"><label class="req">Rejection reason</label><textarea class="textarea" name="note" id="retNote"></textarea></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-danger" data-action="return-reject-go" data-id="' + id + '">Reject</button>');
    },
    "return-reject-go": function () {
      var note = (document.getElementById("retNote") && document.getElementById("retNote").value) || "";
      if (!note.trim()) { SC.toast("Rejection reason is mandatory", true); return; }
      SC.closeModal();
      SC.returnAction(id, "reject", { note: note }, "Return rejected");
    },
    "return-send": function () { SC.returnAction(id, "send", {}, "Sent to customer"); },
    "return-accept": function () { SC.returnAction(id, "customer-decision", { decision: "accept" }, "Customer accepted"); },
    "return-decline": function () { SC.returnAction(id, "customer-decision", { decision: "reject" }, "Customer rejected"); },
    "return-credit": function () {
      SC.modal("Issue credit note",
        SC.field("Credit note no.", "cnNo", "") + SC.field("Amount", "cnAmt", "") +
        '<div class="field" style="margin-top:8px"><label>Note</label><textarea class="textarea" name="note" id="retNote"></textarea></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="return-credit-go" data-id="' + id + '">Issue</button>');
    },
    "return-credit-go": function () {
      var body = { credit_note_no: SC.inputVal("cnNo"), amount: SC.inputVal("cnAmt"), note: (document.getElementById("retNote") && document.getElementById("retNote").value) || "" };
      SC.closeModal();
      SC.returnAction(id, "credit-note", body, "Credit note issued");
    },
    "return-verify-cn": function () { SC.returnAction(id, "verify-credit-note", {}, "Credit note verified"); },
    "return-dispatch": function () {
      SC.modal("Dispatch replacement",
        '<div class="field"><label>Dispatch note / tracking</label><input class="input" name="note" id="retNote"></div>',
        '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="return-dispatch-go" data-id="' + id + '">Dispatch</button>');
    },
    "return-dispatch-go": function () {
      var note = (document.getElementById("retNote") && document.getElementById("retNote").value) || "";
      SC.closeModal();
      SC.returnAction(id, "dispatch-replacement", { note: note }, "Replacement dispatched");
    },
    "return-receive": function () { SC.returnAction(id, "receive-replacement", {}, "Replacement received"); },
    "return-close": function () { SC.returnAction(id, "close", {}, "Return closed"); },
    "record-response": function () { SC.toast("Customer response recorded"); },
    "save-settings": function () {
      var tab = (el && el.getAttribute("data-tab")) || "types";
      if (tab === "appearance") {
        SC.toast("Appearance saves automatically");
        return;
      }
      if (tab === "roles") {
        SC.toast("Nothing to save on this tab");
        return;
      }
      var cfg = SC.collectSalesSettingsFromDom(tab, SC.loadSalesSettings());
      if (!window.SC.api) { SC.toast("Open Sales from eFactor to save settings.", true); return; }
      SC.persistSalesSettings(cfg, tab).then(function () {
        SC.toast("Sales settings saved");
        SC.route();
      }).catch(function (err) {
        SC.toast((err && err.message) || "Unable to save Sales settings.", true);
      });
    },
    "doc-field-save": function () {
      var entity = el.getAttribute("data-entity");
      var card = (el && el.closest && el.closest(".card")) || document;
      var read = function (id) {
        var node = (card.querySelector && card.querySelector("#" + id)) || document.getElementById(id);
        return node || {};
      };
      var on = function (id) { return !!read(id).checked; };
      var body = {
        label: String(read("df_label_" + entity).value || "").trim(),
        field_key: read("df_key_" + entity).value || "",
        data_type: read("df_type_" + entity).value || "text",
        default_value: read("df_default_" + entity).value || "",
        options: read("df_options_" + entity).value || "",
        sort_order: read("df_sort_" + entity).value || 0,
        is_required: on("df_req_" + entity),
        show_on_form: on("df_form_" + entity),
        show_on_detail: on("df_detail_" + entity),
        show_on_pdf: on("df_pdf_" + entity),
        show_to_customer: on("df_customer_" + entity),
        internal_only: on("df_internal_" + entity),
        is_active: 1
      };
      if (!body.label) {
        var nameBox = read("df_label_" + entity);
        if (nameBox && nameBox.focus) {
          nameBox.focus();
          nameBox.style.outline = "2px solid #dc2626";
        }
        SC.toast("Type the field name in the Field name box, then click Add field.", true);
        return;
      }
      SC.api("document-fields/" + encodeURIComponent(entity), { method: "POST", body: body }).then(function () {
        if (SC.state.docFieldAdmin) delete SC.state.docFieldAdmin[entity];
        SC.state.docFieldNewQuote = null;
        SC.state.docPreviewHtml = "";
        SC.state.docPreviewEntity = null;
        SC.toast("Field saved. Open the quotation, fill this field, and save.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the field", true); });
    },
    "doc-field-off": function () {
      var entity = el.getAttribute("data-entity");
      var fid = el.getAttribute("data-id");
      SC.api("document-fields/" + encodeURIComponent(entity) + "/" + encodeURIComponent(fid) + "/deactivate", { method: "POST", body: {} }).then(function () {
        if (SC.state.docFieldAdmin) delete SC.state.docFieldAdmin[entity];
        SC.state.docFieldNewQuote = null;
        SC.state.docPreviewHtml = "";
        SC.state.docPreviewEntity = null;
        SC.toast("Field turned off");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not turn off the field", true); });
    },
    "pick-proforma-quote": function () {
      var show = function (quotes) {
        var accepted = (quotes || []).filter(function (row) {
          return row.status === "Accepted" || row.status === "Converted to Order";
        });
        if (!accepted.length) {
          SC.modal("Create proforma",
            '<p class="page-sub" style="margin-top:0">A proforma is created from an accepted quotation. Accept the quotation first. That still creates the draft sales order.</p>',
            '<button type="button" class="btn" data-close-modal>Close</button><a class="btn btn-primary" href="#sales/quotations" data-close-modal>Open quotations</a>');
          return;
        }
        var pis = SC_DATA.proformas || [];
        var rows = accepted.map(function (row) {
          var existing = pis.filter(function (p) { return String(p.quote) === String(row.id); })[0];
          var action = existing
            ? '<a class="btn btn-sm" href="#sales/proformas/' + encodeURIComponent(existing.id) + '" data-close-modal>Open ' + SC.esc(existing.id) + "</a>"
            : '<button type="button" class="btn btn-primary btn-sm" data-action="create-proforma" data-id="' + SC.esc(row.id) + '">Create</button>';
          return { cells: [
            '<a href="#sales/quotations/' + encodeURIComponent(row.id) + '">' + SC.esc(row.id) + "</a>",
            SC.esc(row.customer || "—"),
            SC.inr(row.total || 0),
            SC.statusChip(row.status),
            action
          ]};
        });
        SC.modal("Create proforma from quotation",
          '<p class="page-sub" style="margin-top:0">Copies the accepted quotation version. Does not create another sales order. Dispatch still creates the tax invoice.</p>' +
          SC.table(["Quotation", "Buyer", "Total", "Status", ""], rows),
          '<button type="button" class="btn" data-close-modal>Close</button>', true);
      };
      if ((SC_DATA.quotes || []).length) {
        show(SC_DATA.quotes);
        return;
      }
      if (!SC.api) { show([]); return; }
      SC.api("quotations?per_page=200").then(function (data) {
        var items = (data && data.items) ? data.items : (Array.isArray(data) ? data : []);
        SC_DATA.quotes = items;
        show(items);
      }).catch(function () { show([]); });
    },
    "create-proforma": function () {
      var qid = id || (el && el.getAttribute("data-id"));
      if (!qid) return;
      if (typeof SC.closeModal === "function") SC.closeModal();
      SC.api("proformas", { method: "POST", body: { quote: qid } }).then(function (row) {
        SC.upsertItem("proformas", row);
        SC.toast("Proforma created from the accepted quotation version");
        location.hash = "#sales/proformas/" + encodeURIComponent(row.id);
      }).catch(function (err) { SC.toast((err && err.message) || "Could not create the proforma", true); });
    },
    "send-proforma": function () {
      var pid = id || (el && el.getAttribute("data-id"));
      if (!pid) return;
      location.hash = "#sales/email?proforma=" + encodeURIComponent(pid) + "&kind=proforma";
    },
    "save-proforma": function () {
      var pid = id || (el && el.getAttribute("data-id"));
      if (!pid) return;
      var body = {
        email: SC.inputVal("pi_email"),
        valid_until: SC.inputVal("pi_valid"),
        payment: SC.inputVal("pi_payment"),
        delivery: SC.inputVal("pi_delivery"),
        notes: (document.getElementById("pi_notes") && document.getElementById("pi_notes").value) || "",
        template_id: SC.inputVal("pi_template"),
        theme_id: SC.inputVal("pi_theme"),
        custom_fields: SC.collectDocFields()
      };
      SC.api("proformas/" + encodeURIComponent(pid) + "/save", { method: "POST", body: body }).then(function (row) {
        SC.upsertItem("proformas", row);
        SC.toast("Proforma saved. Preview updated.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the proforma", true); });
    },
    "save-proforma-fields": function () {
      var pid = id || (el && el.getAttribute("data-id"));
      if (!pid) return;
      SC.api("proformas/" + encodeURIComponent(pid) + "/save", { method: "POST", body: { custom_fields: SC.collectDocFields() } }).then(function (row) {
        SC.upsertItem("proformas", row);
        SC.toast("Proforma fields saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save proforma fields", true); });
    },
    "doc-preview-full": function () {
      var html = (document.getElementById("doc-live-preview") || {}).innerHTML || SC.state.docPreviewHtml || "";
      SC.modal("Document preview", '<div style="max-height:70vh;overflow:auto;background:#fff;padding:8px">' + (html || "<p>Preview is not ready yet.</p>") + "</div>",
        '<button type="button" class="btn" data-close-modal>Close</button>', true);
    },
    "save-email-template": function () {
      var body = {
        id: el.getAttribute("data-id") || 0,
        event_key: el.getAttribute("data-event") || "quote_send",
        name: (document.getElementById("em_name") || {}).value || "Email template",
        subject: (document.getElementById("em_subject") || {}).value || "",
        body_html: typeof SC.emailBodyHtml === "function" ? SC.emailBodyHtml() : ((document.getElementById("em_body") || {}).value || ""),
        layout_json: typeof SC.emailCollectLayout === "function" ? SC.emailCollectLayout() : {},
        layout: typeof SC.emailCollectLayout === "function" ? SC.emailCollectLayout() : {},
        is_default: !!(document.getElementById("em_default") && document.getElementById("em_default").checked),
        attach_document: !!(document.getElementById("em_attach") && document.getElementById("em_attach").checked),
        include_link: !!(document.getElementById("em_link") && document.getElementById("em_link").checked)
      };
      var finishSave = function (row) {
        var savedId = (row && row.id) || body.id;
        SC.state.emailTemplates = null;
        SC.state.emailTemplatesLoading = false;
        SC.state.emailChannel = null;
        SC.toast("Email template saved.");
        location.hash = "#sales/settings?tab=emails&panel=compose&event=" + encodeURIComponent(body.event_key) + (savedId ? "&id=" + savedId : "");
        SC.route();
      };
      SC.api("email-templates", { method: "POST", body: body }).then(function (row) {
        var savedId = (row && row.id) || body.id;
        if (savedId && typeof SC.emailFlushPending === "function") {
          return SC.emailFlushPending(savedId).then(function () {
            body.id = savedId;
            body.layout_json = typeof SC.emailCollectLayout === "function" ? SC.emailCollectLayout() : body.layout_json;
            body.layout = body.layout_json;
            return SC.api("email-templates", { method: "POST", body: body }).then(finishSave).catch(function () { finishSave(row); });
          }).catch(function () { finishSave(row); });
        }
        finishSave(row);
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the email template", true); });
    },
    "use-email-template": function () {
      var id = el.getAttribute("data-id");
      var event = el.getAttribute("data-event") || "quote_send";
      if (!id) { SC.toast("Save the template first", true); return; }
      SC.api("email-templates/apply", { method: "POST", body: { id: id, template_id: id } }).then(function () {
        SC.state.emailTemplates = null;
        SC.state.emailTemplatesLoading = false;
        SC.state.emailCompose = null;
        SC.state.emailLayoutFor = "";
        SC.toast("This template is now used when you send this type of email.");
        location.hash = "#sales/settings?tab=emails&panel=compose&event=" + encodeURIComponent(event) + "&id=" + encodeURIComponent(id);
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not apply the template", true); });
    },
    "new-email-template": function () {
      var event = el.getAttribute("data-event") || "quote_send";
      SC.api("email-templates", { method: "POST", body: {
        event_key: event,
        name: "New email",
        subject: "",
        body_html: "<p>Dear {{customer_name}},</p><p></p><p>{{salesperson_name}}</p>",
        is_default: false,
        layout_json: { image_slots: 3, doc_slots: 1, images: [], docs: [] }
      } }).then(function (row) {
        SC.state.emailTemplates = null;
        SC.state.emailLayoutFor = "";
        location.hash = "#sales/settings?tab=emails&panel=compose&event=" + encodeURIComponent(event) + "&id=" + encodeURIComponent((row && row.id) || "");
        SC.toast("New template added. Edit it, then click Use template.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not add a template", true); });
    },
    "export-email-templates": function () {
      var run = function (pack) {
        var items = (pack && pack.items) || [];
        var blob = new Blob([JSON.stringify({ items: items, events: (pack && pack.events) || {} }, null, 2)], { type: "application/json" });
        var a = document.createElement("a");
        a.href = URL.createObjectURL(blob);
        a.download = "sales-email-templates.json";
        a.click();
        SC.toast("Exported " + items.length + " email templates");
      };
      if (SC.state.emailTemplates && SC.state.emailTemplates.items) run(SC.state.emailTemplates);
      else SC.api("email-templates").then(run).catch(function (err) { SC.toast((err && err.message) || "Export failed", true); });
    },
    "import-email-templates": function () {
      var input = document.getElementById("em_import_file");
      if (!input) {
        input = document.createElement("input");
        input.type = "file";
        input.id = "em_import_file";
        input.accept = ".json,application/json";
        input.hidden = true;
        document.body.appendChild(input);
      }
      input.value = "";
      input.click();
    },
    "apply-send-template": function () {
      var sel = document.getElementById("emailTemplateId");
      var id = sel ? sel.value : "";
      if (!id) { SC.toast("Choose a template", true); return; }
      SC.state.emailCompose = null;
      SC.state.emailComposeKey = "";
      var h = typeof SC.parseHash === "function" ? SC.parseHash() : { q: {} };
      var q = Object.assign({}, h.q || {});
      q.template_id = id;
      var parts = [];
      ["opp", "inquiry", "quote", "proforma", "kind", "to", "template_id"].forEach(function (key) {
        if (q[key]) parts.push(key + "=" + encodeURIComponent(q[key]));
      });
      location.hash = "#sales/email" + (parts.length ? "?" + parts.join("&") : "");
    },
    "preview-email-template": function () {
      SC.api("email-templates/preview", { method: "POST", body: {
        id: el.getAttribute("data-id") || 0,
        subject: (document.getElementById("em_subject") || {}).value || "",
        body_html: typeof SC.emailBodyHtml === "function" ? SC.emailBodyHtml() : ((document.getElementById("em_body") || {}).value || ""),
        layout: typeof SC.emailCollectLayout === "function" ? SC.emailCollectLayout() : {}
      } }).then(function (data) {
        SC.state.emailPreview = data || {};
        var box = document.getElementById("email-live-preview");
        if (box) box.innerHTML = (data && data.html) || "";
        if (typeof SC.emailPaintPreview === "function" && box && !(data && data.html)) SC.emailPaintPreview();
        SC.toast("Preview uses sample customer data.");
      }).catch(function (err) {
        if (typeof SC.emailPaintPreview === "function") SC.emailPaintPreview();
        SC.toast((err && err.message) || "Showing the local preview.", true);
      });
    },
    "email-fmt": function () {
      var editor = document.getElementById("em_body");
      if (!editor) return;
      editor.focus();
      var cmd = el.getAttribute("data-cmd") || "bold";
      if (cmd === "field") {
        document.execCommand("insertText", false, "{{" + (el.getAttribute("data-field") || "customer_name") + "}}");
        return;
      }
      document.execCommand(cmd, false, null);
    },
    "email-mb-add": function () {
      if (typeof SC.openSalesMailboxModal === "function") SC.openSalesMailboxModal({});
    },
    "email-mb-edit": function () {
      var id = el.getAttribute("data-id");
      var list = (SC.state.emailChannel && SC.state.emailChannel.mailboxes) || [];
      var found = list.filter(function (m) { return String(m.id) === String(id); })[0] || { id: id };
      if (typeof SC.openSalesMailboxModal === "function") SC.openSalesMailboxModal(found);
    },
    "email-mb-save": function () {
      var body = {
        id: (document.getElementById("se_mb_id") || {}).value || 0,
        display_name: (document.getElementById("se_mb_display") || {}).value || "",
        email_address: (document.getElementById("se_mb_email") || {}).value || "",
        provider: (document.getElementById("se_mb_provider") || {}).value || "gmail",
        name: (document.getElementById("se_mb_name") || {}).value || "",
        inbound_enabled: !!(document.getElementById("se_mb_in") && document.getElementById("se_mb_in").checked),
        outbound_enabled: !!(document.getElementById("se_mb_out") && document.getElementById("se_mb_out").checked),
        send_acknowledgement: !!(document.getElementById("se_mb_ack") && document.getElementById("se_mb_ack").checked),
        is_default: !!(document.getElementById("se_mb_def") && document.getElementById("se_mb_def").checked),
        mail_password: (document.getElementById("se_mb_pass") || {}).value || ""
      };
      SC.api("email-channel/mailboxes", { method: "POST", body: body }).then(function () {
        SC.state.emailChannel = null;
        SC.closeModal();
        SC.toast("Mailbox saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the mailbox", true); });
    },
    "email-mb-test": function () {
      var id = el.getAttribute("data-id");
      if (!id) { SC.toast("Add an email address first", true); return; }
      SC.api("email-channel/mailboxes/" + encodeURIComponent(id) + "/test", { method: "POST", body: {} }).then(function (data) {
        SC.state.emailChannel = null;
        SC.toast((data && data.message) || "SMTP test finished", !(data && data.success));
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "SMTP test failed", true); });
    },
    "email-send-test": function () {
      var id = el.getAttribute("data-id");
      if (!id) { SC.toast("Add an email address first", true); return; }
      SC.modal(
        "Send Test Email",
        '<p class="page-sub" style="margin-top:0">Uses the selected brand mailbox. Does not create a quotation.</p>' +
        '<div class="field"><label>To Email</label><input class="input" id="se_test_to" type="email" placeholder="you@company.com"></div>' +
        '<div class="field"><label>Subject</label><input class="input" id="se_test_subject" value="Sales SMTP Test"></div>',
        '<button type="button" class="btn" data-close-modal>Cancel</button><button type="button" class="btn btn-primary" data-action="email-send-test-go" data-id="' + id + '">Send Test Email</button>'
      );
    },
    "email-send-test-go": function () {
      var id = el.getAttribute("data-id");
      var to = (document.getElementById("se_test_to") || {}).value || "";
      SC.api("email-channel/mailboxes/" + encodeURIComponent(id) + "/test", { method: "POST", body: { to_email: to } }).then(function (data) {
        SC.state.emailChannel = null;
        SC.closeModal();
        SC.toast((data && data.message) || "Test sent", !(data && data.success));
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not send the test", true); });
    },
    "email-slots-apply": function () {
      var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
      var imgEl = document.getElementById("em_img_count");
      var docEl = document.getElementById("em_doc_count");
      if (imgEl) layout.image_slots = parseInt(imgEl.value, 10);
      if (docEl) layout.doc_slots = parseInt(docEl.value, 10);
      SC.state.emailLayout = SC.emailNormalizeLayout(layout);
      if (typeof SC.redrawEmailMediaBoard === "function") SC.redrawEmailMediaBoard();
    },
    "email-slot-pick": function () {
      var wrap = el.closest("[data-email-slot]");
      var input = wrap && wrap.querySelector("[data-email-slot-file]");
      if (input) input.click();
    },
    "email-slot-size": function () {
      var kind = el.getAttribute("data-kind") || "image";
      var index = parseInt(el.getAttribute("data-index"), 10) || 0;
      var size = el.getAttribute("data-size") || "md";
      var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
      var list = kind === "doc" ? layout.docs : layout.images;
      if (!list[index]) list[index] = {};
      list[index].size = size;
      SC.state.emailLayout = layout;
      SC.redrawEmailMediaBoard();
    },
    "email-slot-crop": function () {
      var index = parseInt(el.getAttribute("data-index"), 10) || 0;
      if (typeof SC.openEmailCropEditor === "function") SC.openEmailCropEditor(index);
    },
    "email-crop-close": function () {
      if (typeof SC.closeEmailCropEditor === "function") SC.closeEmailCropEditor();
    },
    "email-crop-reset": function () {
      var st = SC.emailCropState;
      if (!st) return;
      st.rotation = 0;
      st.turn = 0;
      st.box = null;
      st.aspect = "free";
      var rot = document.getElementById("em_crop_rot");
      var lbl = document.getElementById("em_crop_rot_lbl");
      var asp = document.getElementById("em_crop_aspect");
      if (rot) rot.value = "0";
      if (lbl) lbl.textContent = "0°";
      if (asp) asp.textContent = "Free";
      if (typeof SC.emailCropFitStage === "function") SC.emailCropFitStage();
    },
    "email-crop-apply": function () {
      if (typeof SC.emailCropApply === "function") SC.emailCropApply();
    },
    "email-crop-rotate": function () {
      var st = SC.emailCropState;
      if (!st) return;
      st.turn = (st.turn + 1) % 4;
      st.box = null;
      if (typeof SC.emailCropFitStage === "function") SC.emailCropFitStage();
    },
    "email-crop-aspect": function () {
      if (typeof SC.emailCropSetAspect === "function") SC.emailCropSetAspect();
    },
    "email-slot-clear": function () {
      var kind = el.getAttribute("data-kind") || "image";
      var index = parseInt(el.getAttribute("data-index"), 10) || 0;
      var layout = SC.emailNormalizeLayout(SC.state.emailLayout || {});
      if (kind === "doc") layout.docs[index] = {};
      else layout.images[index] = {};
      if (SC.state.emailPending) delete SC.state.emailPending[kind + ":" + index];
      SC.state.emailLayout = layout;
      SC.redrawEmailMediaBoard();
    },
    "email-file-remove": function () {
      var tid = el.getAttribute("data-id");
      var fid = el.getAttribute("data-file-id");
      if (!tid || !fid) return;
      SC.api("email-templates/" + encodeURIComponent(tid) + "/files/" + encodeURIComponent(fid) + "/remove", { method: "POST", body: {} }).then(function (data) {
        var box = document.getElementById("em_files");
        if (box) box.innerHTML = SC.emailFilesHtml(tid, (data && data.files) || []);
        if (typeof SC.icons === "function") SC.icons();
        SC.toast("Attachment removed");
      }).catch(function (err) { SC.toast((err && err.message) || "Could not remove the file", true); });
    },
    "pick-doc-style": function () {
      var tid = el.getAttribute("data-id");
      var entity = el.getAttribute("data-entity") || "quote";
      if (!tid) return;
      SC.api("document-layout/apply", { method: "POST", body: { template_id: tid, entity_type: entity } }).then(function (data) {
        SC.state.docLayout = null;
        SC.state.docPreviewHtml = (data && data.html) || "";
        SC.toast("Layout applied. Preview updated.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not apply the layout", true); });
    },
    "pick-doc-theme": function () {
      var themeId = el.getAttribute("data-id");
      var entity = el.getAttribute("data-entity") || "quote";
      var tid = el.getAttribute("data-template");
      SC.api("document-layout/apply", { method: "POST", body: { theme_id: themeId, template_id: tid, entity_type: entity } }).then(function (data) {
        SC.state.docLayout = null;
        SC.state.docPreviewHtml = (data && data.html) || "";
        SC.toast("Colours applied. Preview updated.");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not apply colours", true); });
    },
    "save-doc-theme": function () {
      var body = {
        name: (document.getElementById("theme_name") || {}).value || "Standard",
        primary_color: (document.getElementById("theme_primary") || {}).value || "#1f2a44",
        banner_color: (document.getElementById("theme_banner") || {}).value || "#1f2a44",
        accent_color: (document.getElementById("theme_accent") || {}).value || "#1d4ed8",
        text_color: (document.getElementById("theme_text") || {}).value || "#0f172a",
        is_default: !!(document.getElementById("theme_default") && document.getElementById("theme_default").checked)
      };
      SC.api("document-themes", { method: "POST", body: body }).then(function () {
        SC.state.docLayout = null;
        SC.toast("Theme saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the theme", true); });
    },
    "save-doc-template": function () {
      var entity = el.getAttribute("data-entity") || "quote";
      var on = function (k) { var n = document.getElementById("tpl_" + k); return !!(n && n.checked); };
      var body = {
        entity_type: entity,
        name: (document.getElementById("tpl_name") || {}).value || "Standard",
        theme_id: (document.getElementById("tpl_theme") || {}).value || 0,
        show_banner: on("banner"),
        show_buyer: on("buyer"),
        show_items: on("items"),
        show_totals: on("totals"),
        show_terms: on("terms"),
        show_custom_fields: on("custom_fields"),
        show_footer: on("footer"),
        footer_text: (document.getElementById("tpl_footer") || {}).value || "",
        is_default: !!(document.getElementById("tpl_default") && document.getElementById("tpl_default").checked)
      };
      SC.api("document-templates", { method: "POST", body: body }).then(function () {
        SC.state.docLayout = null;
        SC.toast("Template saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the template", true); });
    },
    "save-invoice-fields": function () {
      var inv = id || (el && el.getAttribute("data-id"));
      if (!inv) return;
      SC.api("invoices/" + encodeURIComponent(inv) + "/fields", { method: "POST", body: { custom_fields: SC.collectDocFields() } }).then(function (row) {
        SC.upsertItem("invoices", row);
        SC.toast("Invoice fields saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save invoice fields", true); });
    },
    "settings-add-type": function () {
      var input = document.getElementById("newSalesType");
      var name = input ? String(input.value || "").trim() : "";
      if (!name) { SC.toast("Enter a sales type name", true); return; }
      var cfg = SC.loadSalesSettings();
      cfg.enabledTypes = cfg.enabledTypes || {};
      cfg.customTypes = cfg.customTypes || [];
      cfg.enabledTypes[name] = true;
      if (cfg.customTypes.indexOf(name) < 0) cfg.customTypes.push(name);
      if (!cfg.pipelines[name]) {
        cfg.pipelines[name] = ["New Opportunity", "Need Assessment", "Quotation", "Negotiation", "Won", "Lost"];
      }
      if (!window.SC.api) { SC.toast("Open Sales from eFactor to save settings.", true); return; }
      SC.persistSalesSettings(cfg, "types").then(function () {
        return SC.persistSalesSettings(cfg, "pipeline");
      }).then(function () {
        SC.toast("Added " + name);
        SC.route();
      }).catch(function (err) {
        SC.toast((err && err.message) || "Unable to save sales type.", true);
      });
    },
    "settings-add-row": function () {
      var list = el.getAttribute("data-list");
      var ph = el.getAttribute("data-placeholder") || "New item";
      var wrap = document.querySelector('[data-settings-list="' + list + '"]');
      if (!wrap) return;
      var row = document.createElement("div");
      row.className = "settings-row";
      row.innerHTML = '<input class="input grow" data-settings-field="name" value="" placeholder="' + SC.esc(ph) + '">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
      var inp = row.querySelector("input");
      if (inp) inp.focus();
    },
    "settings-remove-row": function () {
      var row = el.closest(".settings-row");
      if (row) row.parentNode.removeChild(row);
    },
    "settings-add-tax": function () {
      var wrap = document.querySelector('[data-settings-list="taxes"]');
      if (!wrap) return;
      var row = document.createElement("div");
      row.className = "settings-row";
      row.innerHTML = '<label class="settings-check"><input type="checkbox" data-settings-field="enabled" checked></label>' +
        '<input class="input grow" data-settings-field="name" value="" placeholder="Tax name">' +
        '<input class="input" style="width:100px" type="number" step="0.01" data-settings-field="rate" value="18" placeholder="%">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
    },
    "settings-add-pricebook": function () {
      var wrap = document.querySelector('[data-settings-list="priceBooks"]');
      if (!wrap) return;
      var n = wrap.querySelectorAll(".settings-row").length + 1;
      var row = document.createElement("div");
      row.className = "settings-row settings-row-wrap";
      row.innerHTML = '<input class="input" style="width:90px" data-settings-field="id" value="PB-' + (n < 10 ? "0" + n : n) + '">' +
        '<input class="input grow" data-settings-field="name" placeholder="Name">' +
        '<input class="input" style="width:80px" data-settings-field="currency" value="INR">' +
        '<select class="select" data-settings-field="status"><option>Active</option><option>Expired</option></select>' +
        '<input class="input" style="width:110px" data-settings-field="from" placeholder="From">' +
        '<input class="input" style="width:110px" data-settings-field="until" placeholder="Until">' +
        '<input class="input" style="width:70px" type="number" data-settings-field="skus" value="0">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
    },
    "settings-add-discount": function () {
      var wrap = document.querySelector('[data-settings-list="discountRules"]');
      if (!wrap) return;
      var row = document.createElement("div");
      row.className = "settings-row";
      row.innerHTML = '<input class="input grow" data-settings-field="name" placeholder="Rule name">' +
        '<input class="input" style="width:90px" type="number" data-settings-field="maxPct" value="10">' +
        '<label class="settings-check"><input type="checkbox" data-settings-field="needsApproval"> Approval</label>' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
    },
    "settings-add-approval": function () {
      var wrap = document.querySelector('[data-settings-list="approvalRules"]');
      if (!wrap) return;
      var row = document.createElement("div");
      row.className = "settings-row settings-row-wrap";
      row.innerHTML = '<input class="input grow" data-settings-field="name" placeholder="Rule name">' +
        '<select class="select" data-settings-field="trigger"><option value="discount_pct">Discount %</option><option value="order_value">Order value</option><option value="quote_value">Quote value</option></select>' +
        '<input class="input" style="width:110px" type="number" data-settings-field="threshold" value="10">' +
        '<input class="input" style="width:150px" data-settings-field="approver" placeholder="Approver role" value="Sales Manager">' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
    },
    "settings-add-target": function () {
      var wrap = document.querySelector('[data-settings-list="targets"]');
      if (!wrap) return;
      var row = document.createElement("div");
      row.className = "settings-row settings-row-wrap";
      row.innerHTML = '<select class="select" data-settings-field="scope"><option>Company</option><option selected>Team</option><option>Employee</option><option>Territory</option><option>Product</option></select>' +
        '<input class="input grow" data-settings-field="name" placeholder="Name">' +
        '<input class="input" style="width:130px" type="number" data-settings-field="target" value="1000000">' +
        '<select class="select" data-settings-field="period"><option>Monthly</option><option>Quarterly</option><option>Yearly</option></select>' +
        '<button type="button" class="btn btn-sm" data-action="settings-remove-row"><i data-lucide="trash-2"></i></button>';
      wrap.appendChild(row);
      SC.icons();
    },
    "settings-template": function () {
      var kind = el.getAttribute("data-template") || "inquiries";
      if (typeof SC.downloadModuleImportTemplate === "function") SC.downloadModuleImportTemplate(kind);
    },
    "notif-mark-all": function () {
      if (window.SC_DATA && Array.isArray(SC_DATA.notifications)) {
        SC_DATA.notifications.forEach(function (n) { n.unread = false; n.read = true; });
      }
      if (window.SC.api) {
        SC.api("notifications/read-all", { method: "POST", body: {} }).catch(function () {});
      }
      var m = document.getElementById("notifMenu");
      if (m) {
        m.innerHTML = SC.renderNotifPanel((window.SC_DATA && SC_DATA.notifications) || []);
        SC.icons();
        m.classList.add("open");
      }
      SC.updateBellBadge();
      SC.toast("All notifications marked read");
    },
    "open-company": function () {
      if (typeof SC.openCompanyPopover === "function") SC.openCompanyPopover();
    },
    "close-company": function () {
      var pop = document.getElementById("companyPopover");
      if (pop) pop.hidden = true;
    },
    "edit-company": function () {
      var pop = document.getElementById("companyPopover");
      if (pop) pop.hidden = true;
      SC.state.companyEditing = true;
      if ((location.hash || "").indexOf("#settings/company") === 0) SC.route();
      else location.hash = "#settings/company";
    },
    "cancel-company-edit": function () {
      SC.state.companyEditing = false;
      SC.route();
    },
    "save-company": function () {
      var fields = ["name", "legal_name", "email", "phone", "website", "gstin", "pan", "address", "city", "state", "pincode", "country"];
      var data = {};
      fields.forEach(function (f) {
        var el = document.getElementById("co_" + f);
        data[f] = el ? String(el.value || "").trim() : "";
      });
      var logoEl = document.getElementById("co_logo");
      data.logo = logoEl ? String(logoEl.value || "").trim() : (SC.getCompany().logo || "");
      if (!data.name) { SC.toast("Company name is required", true); return; }
      data.brand = data.name;
      SC.saveCompanyOverrides(data);
      window.SALES_BOOTSTRAP = window.SALES_BOOTSTRAP || {};
      SALES_BOOTSTRAP.company = Object.assign({}, SALES_BOOTSTRAP.company || {}, data);
      SC.state.companyEditing = false;
      SC.applyCompanyToChrome();
      SC.toast("Company details saved");
      SC.route();
    },
    "clear-media": function () {
      var valueId = el.getAttribute("data-media-value");
      var letter = el.getAttribute("data-media-letter") || "E";
      var rounded = el.getAttribute("data-media-round") === "1";
      var valueEl = valueId ? document.getElementById(valueId) : null;
      if (valueEl) valueEl.value = "";
      var picker = el.closest(".media-picker");
      SC.setMediaPreview(picker, "", letter, rounded);
      if (valueId === "profilePhoto") {
        var hero = document.querySelector(".profile-avatar");
        if (hero) hero.textContent = letter;
      }
      if (valueId === "co_logo") {
        var logoHero = document.querySelector(".company-logo-preview");
        if (logoHero) logoHero.textContent = letter;
      }
    },
    "edit-profile": function () {
      SC.state.profileEditing = true;
      SC.route();
    },
    "cancel-profile-edit": function () {
      SC.state.profileEditing = false;
      SC.route();
    },
    "save-profile": function () {
      var name = ((document.getElementById("profileName") || {}).value || "").trim();
      var email = ((document.getElementById("profileEmail") || {}).value || "").trim();
      var phone = ((document.getElementById("profilePhone") || {}).value || "").trim();
      var photo = ((document.getElementById("profilePhoto") || {}).value || "").trim();
      if (!name) { SC.toast("Display name is required", true); return; }
      if (!email) { SC.toast("Email is required", true); return; }
      var parts = name.split(/\s+/);
      var initials = (parts[0].charAt(0) + (parts[1] ? parts[1].charAt(0) : "")).toUpperCase();
      var saved = { name: name, email: email, phone: phone, photo: photo, initials: initials };
      SC.saveProfileOverrides(saved);
      window.SALES_BOOTSTRAP = window.SALES_BOOTSTRAP || {};
      SALES_BOOTSTRAP.user = Object.assign({}, SALES_BOOTSTRAP.user || {}, saved);
      if (SALES_BOOTSTRAP.context) SALES_BOOTSTRAP.context.email = email;
      SC.state.profileEditing = false;
      SC.applyProfileToChrome();
      SC.toast("Profile updated");
      SC.route();
    },
    "appear": function () {
      var key = el.getAttribute("data-appear");
      var value = el.getAttribute("data-value");
      if (!key) return;
      SC.setAppearance(key, value);
      var labels = { light: "Light theme", dark: "Dark theme", system: "System theme" };
      SC.toast(labels[value] || (key.charAt(0).toUpperCase() + key.slice(1) + " · " + value));
    },
    "appear-reset": function () {
      SC.state.appearance = Object.assign({}, SC.appearanceDefaults);
      SC.saveAppearance();
      SC.applyAppearance();
      SC.toast("Appearance reset");
      SC.route();
    },
    "view-invoice": function () { SC.modal("Invoice preview", "<p>Issued invoice preview. Collection is recorded on Payments.</p>"); },
    "rpt-fav": function () {
      SC.toggleReportFavorite(id);
      SC.toast((SC.ensureReportState().favorites || []).indexOf(id) >= 0 ? "Added to favorites" : "Removed from favorites");
      SC.route();
    },
    "rpt-export-toggle": function () {
      var menu = document.getElementById("rptExportMenu");
      if (menu) menu.hidden = !menu.hidden;
    },
    "rpt-export": function () {
      var menu = document.getElementById("rptExportMenu");
      if (menu) menu.hidden = true;
      var h = SC.parseHash();
      if (h.module === "crm" && SC.liveCrmReportsEnabled && SC.liveCrmReportsEnabled() && h.segs[2] && h.segs[2] !== "builder") {
        var key = h.segs[2];
        var st = SC.ensureReportState();
        var lf = st.liveFilters || {};
        var qs = Object.keys(lf).map(function (k) {
          if (lf[k] === undefined || lf[k] === null || lf[k] === "") return null;
          return encodeURIComponent(k) + "=" + encodeURIComponent(lf[k]);
        }).filter(Boolean);
        qs.push("format=csv");
        window.location.href = SC.crmApiBase() + "reports/" + encodeURIComponent(key) + "/export?" + qs.join("&");
        return;
      }
      SC.toast("Export " + (id || "file") + " prepared (UI only)");
    },
    "rpt-save": function () {
      SC.modal("Save Report",
        '<div class="form-grid">' +
        SC.field("Report Name", "rptSaveName", "My saved report", true) +
        SC.field("Description", "rptSaveDesc", "Saved filters and layout") +
        "</div>",
        '<button class="btn" data-close-modal>Cancel</button>' +
        '<button class="btn btn-primary" data-action="rpt-save-confirm" data-id="' + SC.esc(id || "") + '">Save</button>'
      );
    },
    "rpt-save-confirm": function () {
      var st = SC.ensureReportState();
      var name = SC.inputVal("rptSaveName") || "Saved report";
      var h = SC.parseHash();
      var mod = h.module === "crm" ? "crm" : "sales";
      if (mod === "crm" && SC.liveCrmReportsEnabled && SC.liveCrmReportsEnabled() && SC.crmApi) {
        var reportKey = id || h.segs[2] || "";
        SC.crmApi("reports/saved", {
          method: "POST",
          body: {
            name: name,
            description: SC.inputVal("rptSaveDesc") || "",
            report_key: reportKey,
            filters: st.liveFilters || {},
            columns: []
          }
        }).then(function () {
          SC.state.crmSavedReportsLoaded = false;
          SC.closeModal();
          SC.toast("Report saved · " + name);
          SC.route();
        }).catch(function (err) {
          SC.toast((err && err.message) || "Save failed", true);
        });
        return;
      }
      st.saved = st.saved || [];
      var payload = {
        module: mod,
        name: name,
        description: SC.inputVal("rptSaveDesc") || "",
        report_key: id || (mod === "crm" ? "lead-funnel" : "Opportunities"),
        dataset: id || "",
        filters: st.liveFilters || st.filters || {}
      };
      var api = mod === "crm" && SC.crmApi ? SC.crmApi : SC.api;
      if (api && !(SC.useMockJourney && SC.useMockJourney())) {
        api("reports/saved", { method: "POST", body: payload }).then(function () {
          SC.state.crmSavedReportsLoaded = false;
          SC.closeModal();
          SC.toast("Report saved · " + name);
          SC.route();
        }).catch(function (err) {
          SC.toast((err && err.message) || "Save failed", true);
        });
        return;
      }
      st.saved.unshift({
        id: "sv" + Date.now(),
        name: name,
        module: mod,
        report: id || (mod === "crm" ? "crm-dashboard" : "sales-dashboard"),
        owner: "You",
        last: "Just now"
      });
      SC.saveReportState();
      SC.closeModal();
      SC.toast("Report saved · " + name);
    },
    "rpt-schedule": function () {
      if (SC.parseHash().module === "crm" && SC.liveCrmReportsEnabled && SC.liveCrmReportsEnabled()) {
        SC.toast("Scheduling will be available in the Automation / Notifications phase.");
        return;
      }
      SC.modal("Schedule Report",
        '<div class="form-grid">' +
        SC.selectF("Frequency", "rptSchedFreq", ["Daily", "Weekly", "Monthly"], "Weekly") +
        SC.field("Email to", "rptSchedEmail", "you@company.com") +
        SC.selectF("Format", "rptSchedFmt", ["PDF", "Excel", "CSV"], "PDF") +
        "</div><p class=\"page-sub\">Scheduling is UI-only in this phase.</p>",
        '<button class="btn" data-close-modal>Close</button>'
      );
    },
    "live-rpt-apply": function () {
      var st = SC.ensureReportState();
      st.liveFilters = st.liveFilters || {};
      document.querySelectorAll("[data-live-rpt-filter]").forEach(function (el) {
        var k = el.getAttribute("data-live-rpt-filter");
        st.liveFilters[k] = el.value;
      });
      st.liveFilters.page = 1;
      SC.saveReportState();
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      Object.keys(SC.state.hydratedRecords).forEach(function (k) {
        if (k.indexOf("crmReport:") === 0) delete SC.state.hydratedRecords[k];
      });
      SC.state.crmReportRun = null;
      SC.route();
    },
    "live-rpt-clear": function () {
      var st = SC.ensureReportState();
      st.liveFilters = {};
      SC.saveReportState();
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      Object.keys(SC.state.hydratedRecords).forEach(function (k) {
        if (k.indexOf("crmReport:") === 0) delete SC.state.hydratedRecords[k];
      });
      SC.state.crmReportRun = null;
      SC.route();
    },
    "live-rpt-page": function () {
      var st = SC.ensureReportState();
      st.liveFilters = st.liveFilters || {};
      var page = parseInt(st.liveFilters.page || "1", 10) || 1;
      st.liveFilters.page = id === "next" ? page + 1 : Math.max(1, page - 1);
      SC.saveReportState();
      SC.state.hydratedRecords = SC.state.hydratedRecords || {};
      Object.keys(SC.state.hydratedRecords).forEach(function (k) {
        if (k.indexOf("crmReport:") === 0) delete SC.state.hydratedRecords[k];
      });
      SC.state.crmReportRun = null;
      SC.route();
    },
    "rpt-compare-toggle": function () {
      var st = SC.ensureReportState();
      st.compareOn = !st.compareOn;
      SC.saveReportState();
      SC.route();
    },
    "rpt-more-filters": function () {
      var st = SC.ensureReportState();
      st.moreFilters = !st.moreFilters;
      SC.saveReportState();
      SC.route();
    },
    "rpt-clear-filters": function () {
      var st = SC.ensureReportState();
      st.filters = {};
      st.tableSearch = "";
      st.page = 1;
      SC.saveReportState();
      SC.toast("Filters cleared");
      SC.route();
    },
    "rpt-page": function () {
      var st = SC.ensureReportState();
      if (id === "next") st.page = (st.page || 1) + 1;
      else st.page = Math.max(1, (st.page || 1) - 1);
      SC.saveReportState();
      SC.route();
    },
    "rpt-cols": function () {
      var st = SC.ensureReportState();
      var meta = SC.state.rptColMeta || {};
      var cols = meta.cols && meta.cols.length ? meta.cols : [];
      if (!cols.length) {
        var ths = document.querySelectorAll(".rpt-table-wrap th, .rpt-table-card th");
        ths.forEach(function (th) { if (th.textContent) cols.push(th.textContent.trim()); });
      }
      if (!cols.length) {
        SC.toast("No columns on this report.", true);
        return;
      }
      var reportKey = meta.reportId || SC.currentReportKey();
      st.hiddenCols = st.hiddenCols || {};
      var hidden = st.hiddenCols[reportKey] || [];
      var hide = {};
      hidden.forEach(function (h) { hide[String(h).toLowerCase()] = true; });
      SC.modal("Column chooser",
        '<p class="page-sub">Show or hide columns on this report. Apply updates the table immediately.</p>' +
        '<div class="rpt-builder-opts">' + cols.map(function (c) {
          var on = !hide[String(c).toLowerCase()];
          return '<label class="rpt-opt"><input type="checkbox" data-rpt-col value="' + SC.esc(c) + '"' + (on ? " checked" : "") + "> " + SC.esc(c) + "</label>";
        }).join("") + "</div>",
        '<button type="button" class="btn" data-close-modal>Cancel</button>' +
        '<button type="button" class="btn btn-primary" data-action="rpt-cols-apply">Apply</button>'
      );
    },
    "rpt-cols-apply": function () {
      var st = SC.ensureReportState();
      var meta = SC.state.rptColMeta || {};
      var reportKey = meta.reportId || SC.currentReportKey();
      var all = [];
      var shown = [];
      document.querySelectorAll("[data-rpt-col]").forEach(function (c) {
        all.push(c.value);
        if (c.checked) shown.push(c.value);
      });
      if (!shown.length) {
        SC.toast("Keep at least one column visible.", true);
        return;
      }
      var hideMap = {};
      shown.forEach(function (c) { hideMap[String(c).toLowerCase()] = false; });
      st.hiddenCols = st.hiddenCols || {};
      st.hiddenCols[reportKey] = all.filter(function (c) { return hideMap[String(c).toLowerCase()] !== false; });
      SC.saveReportState();
      if (typeof SC.closeModal === "function") SC.closeModal();
      SC.toast("Columns updated");
      SC.route();
    },
    "rpt-builder-next": function () {
      var st = SC.ensureReportState();
      st.builder = st.builder || {};
      var modRadio = document.querySelector('input[name="bmod"]:checked');
      var ds = document.querySelector('input[name="bds"]:checked');
      var grp = document.querySelector('input[name="bgroup"]:checked');
      var viz = document.querySelector('input[name="bviz"]:checked');
      var cols = [];
      document.querySelectorAll("[data-bcol]:checked").forEach(function (c) { cols.push(c.value); });
      if (cols.length) st.builder.columns = cols;
      if (SC.inputVal("bOwner")) st.builder.owner = SC.inputVal("bOwner");
      if (SC.inputVal("bTerritory")) st.builder.territory = SC.inputVal("bTerritory");
      if (SC.inputVal("bPeriod")) st.builder.period = SC.inputVal("bPeriod");
      if (modRadio) {
        var nextMod = modRadio.value;
        st.builderStep = Math.min(7, (st.builderStep || 1) + 1);
        SC.saveReportState();
        location.hash = "#" + nextMod + "/reports/builder";
        return;
      }
      if (ds) st.builder.dataset = ds.value;
      if (grp) st.builder.group = grp.value;
      if (viz) st.builder.viz = viz.value;
      st.builderStep = Math.min(7, (st.builderStep || 1) + 1);
      SC.saveReportState();
      SC.route();
    },
    "rpt-builder-prev": function () {
      var st = SC.ensureReportState();
      st.builderStep = Math.max(1, (st.builderStep || 1) - 1);
      SC.saveReportState();
      SC.route();
    },
    "rpt-builder-save": function () {
      var st = SC.ensureReportState();
      var name = SC.inputVal("bName") || "Custom Report";
      var desc = SC.inputVal("bDesc") || "";
      var mod = (el && el.getAttribute("data-module")) || (SC.parseHash().module === "crm" ? "crm" : "sales");
      var b = st.builder || {};
      b.name = name;
      b.description = desc;
      var cols = Array.isArray(b.columns) ? b.columns.slice() : [];
      document.querySelectorAll("[data-bcol]:checked").forEach(function (c) { cols.push(c.value); });
      if (!cols.length && Array.isArray(b.columns)) cols = b.columns;
      var payload = {
        module: mod,
        name: name,
        description: desc,
        dataset: b.dataset || (mod === "crm" ? "Leads" : "Opportunities"),
        report_key: b.dataset || (mod === "crm" ? "Leads" : "Opportunities"),
        viz: b.viz || "Table",
        chart_type: b.viz || "Table",
        group_by: b.group || "None",
        columns: cols,
        filters: {
          owner: b.owner || SC.inputVal("bOwner") || "All",
          territory: b.territory || SC.inputVal("bTerritory") || "All",
          period: b.period || SC.inputVal("bPeriod") || "This Month"
        }
      };
      payload.filters = payload.filters || {};
      if (b.group && b.group !== "None") payload.filters.group_by = String(b.group).toLowerCase();
      if (!SC.api || (SC.useMockJourney && SC.useMockJourney())) {
        SC.toast("Sign in via eFactor to save this report.", true);
        return;
      }
      if (el) {
        el.disabled = true;
        el.textContent = "Saving…";
      }
      SC.toast("Saving report…");
      SC.api("reports/saved", { method: "POST", body: payload }).then(function (row) {
        st.builderStep = 1;
        st.builder = {};
        SC.saveReportState();
        SC.state.savedReports = SC.state.savedReports || {};
        SC.state.savedReports[mod] = SC.state.savedReports[mod] || [];
        if (row) SC.state.savedReports[mod].unshift(row);
        SC.state.crmSavedReportsLoaded = false;
        SC.state.salesSavedReportsLoaded = false;
        SC.state.hydratedRecords = SC.state.hydratedRecords || {};
        Object.keys(SC.state.hydratedRecords).forEach(function (k) {
          if (k.indexOf("salesCustom:") === 0 || k.indexOf("crmReport:") === 0) delete SC.state.hydratedRecords[k];
        });
        var rid = row && (row.id || (row.data && row.data.id));
        SC.toast("Custom report saved · " + name);
        location.hash = "#" + mod + "/reports/saved-" + (rid || "");
      }).catch(function (err) {
        if (el) {
          el.disabled = false;
          el.textContent = "Save Report";
        }
        SC.toast((err && err.message) || "Could not save report", true);
      });
    },
    "rpt-pin-dash": function () {
      var mod = (el && el.getAttribute("data-module")) || (SC.parseHash().module === "crm" ? "crm" : "sales");
      var rid = (el && (el.getAttribute("data-id") || el.getAttribute("data-report-id"))) || "";
      var name = (el && el.getAttribute("data-name")) || "";
      var api = SC.dashApi ? SC.dashApi(mod) : SC.api;
      if (!api) return;
      var rkey = (el && el.getAttribute("data-report-key")) || "";
      api("dashboard/pin-report", { method: "POST", body: { module: mod, report_id: Number(rid) || 0, id: Number(rid) || 0, name: name, report_key: rkey || String(rid) } }).then(function (pack) {
        if (typeof SC.applyDashPack === "function") SC.applyDashPack(mod, pack, null);
        SC.toast("Pinned to " + mod.toUpperCase() + " dashboard");
      }).catch(function (err) {
        SC.toast((err && err.message) || "Could not pin report", true);
      });
    },
    "dash-customize": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      SC.state.dashEdit = SC.state.dashEdit || {};
      SC.state.dashEdit[mod] = true;
      SC.route();
    },
    "dash-cancel-edit": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      SC.state.dashEdit = SC.state.dashEdit || {};
      SC.state.dashEdit[mod] = false;
      SC.route();
    },
    "dash-save-layout": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      SC.persistDashLayout(mod, false);
    },
    "dash-reset-layout": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      SC.state.dashLayouts = SC.state.dashLayouts || {};
      SC.state.dashLayouts[mod] = JSON.parse(JSON.stringify((SC.defaultDashLayout && SC.defaultDashLayout[mod]) || { widgets: [] }));
      SC.persistDashLayout(mod, true);
    },
    "dash-add-widget": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      var sel = document.querySelector("[data-dash-add='" + mod + "']");
      var id = sel ? sel.value : "";
      if (!id) { SC.toast("Choose a widget to add"); return; }
      SC.mutateDashLayout(mod, function (lay) {
        var cat = ((SC.state.dashCatalog && SC.state.dashCatalog[mod]) || []).filter(function (c) { return c.id === id; })[0];
        var span = cat && cat.span ? cat.span : (String(id).indexOf("kpi:") === 0 ? 1 : 2);
        lay.widgets.push({ id: id, span: span });
      });
    },
    "dash-remove-widget": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      var wid = el && el.getAttribute("data-wid");
      SC.mutateDashLayout(mod, function (lay) {
        lay.widgets = lay.widgets.filter(function (w) { return w.id !== wid; });
      });
    },
    "dash-move-widget": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      var wid = el && el.getAttribute("data-wid");
      var dir = el && el.getAttribute("data-dir");
      SC.mutateDashLayout(mod, function (lay) {
        var i = -1;
        lay.widgets.forEach(function (w, idx) { if (w.id === wid) i = idx; });
        if (i < 0) return;
        var j = dir === "up" ? i - 1 : i + 1;
        if (j < 0 || j >= lay.widgets.length) return;
        var tmp = lay.widgets[i];
        lay.widgets[i] = lay.widgets[j];
        lay.widgets[j] = tmp;
      });
    },
    "dash-span-widget": function () {
      var mod = (el && el.getAttribute("data-module")) || "sales";
      var wid = el && el.getAttribute("data-wid");
      SC.mutateDashLayout(mod, function (lay) {
        lay.widgets.forEach(function (w) {
          if (w.id !== wid) return;
          if (String(w.id).indexOf("kpi:") === 0) {
            w.span = 1;
            return;
          }
          w.span = w.span === 1 ? 2 : (w.span === 2 ? 4 : 1);
        });
      });
    },
    "theme": function () {
      SC.setAppearance("theme", SC.state.theme === "dark" ? "light" : "dark");
      SC.toast(SC.state.theme === "dark" ? "Dark mode" : "Light mode");
    }
  };
  if (map[act]) map[act](el);
};

SC.bindKanban = function () {
  var dragId = null;
  var dragKind = "deals";
  var dragMoved = false;
  document.body.addEventListener("dragstart", function (e) {
    var card = e.target.closest("[data-kanban-id]");
    if (!card) return;
    dragId = card.getAttribute("data-kanban-id");
    dragKind = card.getAttribute("data-kanban-kind") || "deals";
    dragMoved = false;
    SC._kanbanDidDrag = false;
    card.classList.add("dragging");
    try { e.dataTransfer.setData("text/plain", dragId); e.dataTransfer.effectAllowed = "move"; } catch (err) {}
  });
  document.body.addEventListener("dragend", function () {
    document.querySelectorAll(".kanban-col.drop-on, .k-card.dragging, .kanban-card.dragging").forEach(function (n) {
      n.classList.remove("drop-on", "dragging");
    });
    if (dragMoved) SC._kanbanDidDrag = true;
  });
  document.body.addEventListener("dragover", function (e) {
    var col = e.target.closest(".kanban-col");
    if (!col) return;
    e.preventDefault();
    dragMoved = true;
    document.querySelectorAll(".kanban-col.drop-on").forEach(function (n) { if (n !== col) n.classList.remove("drop-on"); });
    col.classList.add("drop-on");
  });
  document.body.addEventListener("drop", function (e) {
    var col = e.target.closest(".kanban-col");
    document.querySelectorAll(".kanban-col.drop-on").forEach(function (n) { n.classList.remove("drop-on"); });
    if (!col || !dragId) return;
    e.preventDefault();
    SC._kanbanDidDrag = true;
    var stage = col.getAttribute("data-stage");
    var board = e.target.closest("[data-kanban]");
    var type = (board && board.getAttribute("data-kanban")) || dragKind;
    var movedId = dragId;
    dragId = null;
    if (!stage) return;
    if (type === "crm-opps") {
      SC.dropCrmStage(movedId, stage);
      return;
    }
    if (type === "crm-leads") {
      SC.dropCrmLeadStatus(movedId, stage);
      return;
    }
    if (type !== "deals") return;
    var o = SC.oppById(movedId);
    var recId = (o && o.id) || movedId;
    var prevStage = o && o.stage;
    var card = e.target.closest("[data-kanban-id]") || document.querySelector('.k-card[data-kanban-id="' + movedId + '"]');
    var fromCol = card && card.closest(".kanban-col");
    if (card && col && card.parentNode !== col) col.appendChild(card);
    if (stage === "Won" || stage === "Closed Won") { SC.wonModal(recId); return; }
    if (stage === "Lost" || stage === "Closed Lost") { SC.lostModal(recId); return; }
    if (!window.SC.api) { SC.toast("Open Sales from eFactor (/sales/admin) to save.", true); if (card && fromCol) fromCol.appendChild(card); SC.route(); return; }
    SC.api("opportunities/" + encodeURIComponent(recId) + "/stage", { method: "POST", body: { stage: stage } }).then(function (row) {
      SC.invalidateList("opportunities");
      if (row) SC.upsertItem("opportunities", row);
      SC.toast("Deal moved to " + stage + ".");
      SC.route();
    }).catch(function (err) {
      if (o && prevStage) o.stage = prevStage;
      if (card && fromCol) fromCol.appendChild(card);
      SC.toast((err && err.message) || ("Cannot move to " + stage + "."), true);
      SC.route();
    });
  });
};

SC.dropCrmLeadStatus = function (id, stage) {
  if (!id || !stage) return;
  var lead = typeof SC.crmLeadById === "function" ? SC.crmLeadById(id) : null;
  if (/converted/i.test(stage)) {
    SC.toast("Converted happens after Create Opportunity.", true);
    SC.route();
    return;
  }
  if (/^qualified$/i.test(stage) && !(typeof SC.isFinalQualified === "function" && SC.isFinalQualified(lead))) {
    SC.toast("Qualify this lead before moving it to Qualified.", true);
    location.hash = "#crm/leads/" + encodeURIComponent(id) + "?tab=qualify";
    return;
  }
  if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
  SC.crmApi("leads/" + encodeURIComponent(id) + "/status", { method: "POST", body: { status: stage } }).then(function (row) {
    if (row) SC.upsertItem("crmLeads", row);
    SC.invalidateList("crmLeads");
    SC.toast("Lead moved to " + stage + ".");
    SC.route();
  }).catch(function (err) {
    SC.toast((err && err.message) || ("Cannot move to " + stage + "."), true);
    SC.route();
  });
};

SC.dropCrmStage = function (id, stage) {
  if (!stage) return;
  if (/won/i.test(stage)) {
    SC.pendingCrmClose = { id: id, stage: stage };
    SC.modal("Mark won",
      SC.field("Won amount", "crmWonAmount", "") + SC.field("Close date", "crmWonDate", "") + SC.field("Win reason", "crmWonReason", "") +
      '<div class="field"><label>Comment</label><textarea class="textarea" id="crmWonComment" rows="2"></textarea></div>',
      '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="confirm-crm-won">Save won</button>');
    return;
  }
  if (/lost/i.test(stage)) {
    SC.pendingCrmClose = { id: id, stage: stage };
    SC.modal("Mark lost",
      SC.field("Lost reason", "crmLostReason", "", true) + SC.field("Competitor", "crmLostCompetitor", "") +
      '<div class="field"><label>Comment</label><textarea class="textarea" id="crmLostComment" rows="2"></textarea></div>',
      '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="confirm-crm-lost">Save lost</button>');
    return;
  }
  if (!SC.crmApi) { SC.toast("CRM API unavailable", true); return; }
  SC.crmApi("opportunities/" + encodeURIComponent(id) + "/stage", { method: "POST", body: { stage: stage } }).then(function () {
    SC.toast("Opportunity moved to " + stage + ".");
    SC.state.hydratedRecords = {};
    SC.invalidateList("crmOpportunities");
    SC.route();
  }).catch(function (err) {
    SC.toast((err && err.message) || ("Cannot move to " + stage + "."), true);
  });
};

SC.toggleMenu = function (id) {
  var m = document.getElementById(id);
  var open = m.classList.contains("open");
  document.querySelectorAll(".menu.open").forEach(function (x) { x.classList.remove("open"); });
  if (!open) m.classList.add("open");
};

document.addEventListener("DOMContentLoaded", function () {
  SC.applyAppearance();
  var roleSel = document.getElementById("roleSelect");
  if (roleSel) {
    if (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user) {
      var assigned = SALES_BOOTSTRAP.assigned_roles || [];
      if (assigned.length) {
        roleSel.innerHTML = assigned.map(function (r) {
          var name = String(r.role_name || "").replace(/</g, "");
          var key = String(r.role_key || "").replace(/"/g, "");
          var sel = name === String(SALES_BOOTSTRAP.role_name || SALES_BOOTSTRAP.user.role || "") ? " selected" : "";
          return '<option value="' + name + '" data-role-key="' + key + '"' + sel + ">" + name + "</option>";
        }).join("");
      } else if (SALES_BOOTSTRAP.user.role) {
        roleSel.innerHTML = "<option>" + String(SALES_BOOTSTRAP.user.role).replace(/</g, "") + "</option>";
      }
      roleSel.disabled = !assigned.length || assigned.length <= 1;
      roleSel.title = "Assigned Sales role(s) from ERP";
      SC.state.role = SALES_BOOTSTRAP.role_name || SALES_BOOTSTRAP.user.role || SC.state.role;
      if (Array.isArray(SALES_BOOTSTRAP.permissions)) SC.state.permissions = SALES_BOOTSTRAP.permissions;
    } else {
      roleSel.innerHTML = SC_DATA.roles.map(function (r) {
        return "<option" + (SC.state.role === r ? " selected" : "") + ">" + r + "</option>";
      }).join("");
      roleSel.value = SC.state.role;
    }
  }
  SC.syncThemeIcon();
  if (typeof SC.applyProfileToChrome === "function") SC.applyProfileToChrome();
  if (typeof SC.applyCompanyToChrome === "function") SC.applyCompanyToChrome();
  if (typeof SC.ensureCrmSetup === "function") {
    var setup = SC.ensureCrmSetup();
    if (setup.leadStages && setup.leadStages.length) SC.crmStages = setup.leadStages.slice();
    if (typeof SC.applyQualCriteriaToRuntime === "function") SC.applyQualCriteriaToRuntime();
  }
  if (typeof SC.crmApi === "function" && !(window.SC_MOCK_JOURNEY) && typeof SC.moduleEnabled === "function" && SC.moduleEnabled("crm")) {
    SC.crmApi("settings/qualification").then(function (payload) {
      var data = (payload && payload.settings) ? payload.settings : payload;
      if (!data || typeof data !== "object") return;
      var s = SC.ensureCrmSetup();
      if (data.qualThreshold != null) s.qualThreshold = Number(data.qualThreshold);
      if (data.requireBuyingIntent != null) s.requireBuyingIntent = !!data.requireBuyingIntent;
      if (data.requireMandatoryCriteria != null) s.requireMandatoryCriteria = !!data.requireMandatoryCriteria;
      if (Array.isArray(data.qualificationCriteria) && data.qualificationCriteria.length) {
        s.qualificationCriteria = data.qualificationCriteria;
      }
      SC.saveCrmSetup();
      if (typeof SC.applyQualCriteriaToRuntime === "function") SC.applyQualCriteriaToRuntime();
    }).catch(function () {});
    SC.loadCrmCatalog && SC.loadCrmCatalog().catch(function () {});
  }
  if (typeof SC.applySalesSettings === "function") SC.applySalesSettings(SC.loadSalesSettings());
  if (typeof SC.updateBellBadge === "function") SC.updateBellBadge();
  SC.bind();
  if (window.matchMedia) {
    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", function () {
      if (SC.state.appearance.theme === "system") {
        SC.applyAppearance();
        SC.syncThemeIcon();
        SC.icons();
      }
    });
  }
  if (!location.hash || location.hash === "#" || location.hash === "#/") {
    location.hash = window.SC_DEFAULT_HASH || "#sales/dashboard";
  }
  var start = function () { SC.route(); };
  start();
  if (typeof SC.hydrateFromApi === "function") {
    SC.hydrateFromApi().then(function () {
      if (typeof SC.route === "function") SC.route();
    }).catch(function () {});
  }
});
