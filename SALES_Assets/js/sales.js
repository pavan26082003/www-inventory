/**
 * Sales & CRM Admin Shell
 * Hash SPA routing, theme, sidebar, premium chrome.
 */
(function () {
  "use strict";

  var ROUTES = {
    dashboard: { title: "Home", group: null, partial: "dashboard", space: "crm" },
    leads: { title: "Leads", group: "sales", partial: "leads", space: "crm" },
    contacts: { title: "Contacts", group: "sales", partial: "contacts", space: "crm" },
    accounts: { title: "Accounts", group: "sales", partial: "accounts", space: "crm" },
    deals: { title: "Deals", group: "sales", partial: "deals", space: "crm" },
    forecasts: { title: "Forecasts", group: "sales", partial: "forecasts", space: "crm" },
    documents: { title: "Documents", group: "sales", partial: "documents", space: "crm" },
    campaigns: { title: "Campaigns", group: "sales", partial: "campaigns", space: "crm" },
    activities: { title: "Activities", group: "activities", partial: "activities", space: "crm" },
    tasks: { title: "Tasks", group: "activities", partial: "tasks", space: "crm" },
    meetings: { title: "Meetings", group: "activities", partial: "meetings", space: "crm" },
    calls: { title: "Calls", group: "activities", partial: "calls", space: "crm" },
    "follow-ups": { title: "Follow-ups", group: "activities", partial: "follow-ups", space: "crm" },
    products: { title: "Products", group: "inventory", partial: "products", space: "crm" },
    "price-books": { title: "Price Books", group: "inventory", partial: "price-books", space: "crm" },
    quotes: { title: "Quotes", group: "inventory", partial: "quotes", space: "crm" },
    orders: { title: "Sales Orders", group: "inventory", partial: "orders", space: "crm" },
    "purchase-orders": { title: "Purchase Orders", group: "inventory", partial: "purchase-orders", space: "crm" },
    invoices: { title: "Invoices", group: "inventory", partial: "invoices", space: "crm" },
    vendors: { title: "Vendors", group: "inventory", partial: "vendors", space: "crm" },
    cases: { title: "Cases", group: "support", partial: "cases", space: "crm" },
    solutions: { title: "Solutions", group: "support", partial: "solutions", space: "crm" },
    salesinbox: { title: "SalesInbox", group: null, partial: "salesinbox", space: "inbox" },
    visits: { title: "Visits", group: null, partial: "visits", space: "inbox" },
    social: { title: "Social", group: null, partial: "social", space: "social" },
    projects: { title: "Projects", group: null, partial: "projects", space: "projects" },
    reports: { title: "Reports", group: null, partial: "reports", space: "analytics" },
    analytics: { title: "Dashboards", group: null, partial: "analytics", space: "analytics" },
    workflow: { title: "Blueprint", group: null, partial: "workflow", space: "setup" },
    integrations: { title: "ERP Connectors", group: null, partial: "integrations", space: "setup" },
    settings: { title: "Setup", group: null, partial: "settings", space: "setup" },
    "integ-zoho": { title: "Zoho", group: null, partial: "integ-zoho", space: "marketplace" },
    "integ-google": { title: "Google", group: null, partial: "integ-google", space: "marketplace" },
    "integ-microsoft": { title: "Microsoft", group: null, partial: "integ-microsoft", space: "marketplace" },
    "integ-extension": { title: "Extension Builder", group: null, partial: "integ-extension", space: "marketplace" },
    "integ-facebook": { title: "Facebook Lead Chain", group: null, partial: "integ-facebook", space: "marketplace" },
    "integ-linkedin": { title: "LinkedIn", group: null, partial: "integ-linkedin", space: "marketplace" },
    "integ-tiktok": { title: "TikTok", group: null, partial: "integ-tiktok", space: "marketplace" },
    "marketplace-all": { title: "Marketplace", group: null, partial: "marketplace-all", space: "marketplace" },
    "marketplace-installed": { title: "Installed", group: null, partial: "marketplace-installed", space: "marketplace" },
    "marketplace-updates": { title: "Updates", group: null, partial: "marketplace-updates", space: "marketplace" }
  };

  var requestId = 0;

  document.addEventListener("DOMContentLoaded", boot);

  function boot() {
    initTheme();
    initClock();
    initNav();
    initMobile();
    initPopovers();
    initGlobalSearch();
    initModuleSearch();
    initRail();
    initRouting();
    refreshIcons();
    exposeApi();
  }

  function initTheme() {
    var mode = readTheme();
    applyTheme(mode, false);
    var btn = document.getElementById("salesThemeToggle");
    if (btn) {
      btn.addEventListener("click", function () {
        applyTheme(readTheme() === "dark" ? "light" : "dark", true);
      });
    }
  }

  function readTheme() {
    try {
      return localStorage.getItem("sales_theme_mode") === "dark" ? "dark" : "light";
    } catch (e) {
      return "light";
    }
  }

  function applyTheme(mode, persist) {
    mode = mode === "dark" ? "dark" : "light";
    document.documentElement.setAttribute("data-theme", mode);
    document.body.setAttribute("data-theme", mode);
    document.documentElement.classList.toggle("dark", mode === "dark");
    if (persist) {
      try { localStorage.setItem("sales_theme_mode", mode); } catch (e) {}
    }
    var btn = document.getElementById("salesThemeToggle");
    if (btn) {
      btn.setAttribute("aria-pressed", mode === "dark" ? "true" : "false");
      var label = btn.querySelector("[data-theme-label]");
      var icon = btn.querySelector("[data-theme-icon]");
      if (label) label.textContent = mode === "dark" ? "Dark" : "Light";
      if (icon) icon.innerHTML = mode === "dark" ? '<i data-lucide="moon"></i>' : '<i data-lucide="sun"></i>';
      refreshIcons();
    }
  }

  function initClock() {
    var timeEl = document.getElementById("salesNowTime");
    var dateEl = document.getElementById("salesNowDate");
    function tick() {
      var now = new Date();
      if (timeEl) {
        timeEl.textContent = now.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" });
      }
      if (dateEl) {
        dateEl.textContent = now.toLocaleDateString([], { month: "short", day: "numeric" });
      }
    }
    tick();
    setInterval(tick, 30000);
  }

  function initNav() {
    document.querySelectorAll(".sales-nav-parent").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var group = btn.getAttribute("data-group");
        var sub = document.getElementById("group-" + group);
        var open = !btn.classList.contains("is-open");
        btn.classList.toggle("is-open", open);
        btn.setAttribute("aria-expanded", open ? "true" : "false");
        if (sub) sub.classList.toggle("is-open", open);
      });
    });
  }

  function initMobile() {
    var app = document.getElementById("salesApp");
    var btn = document.getElementById("salesMobileMenu");
    var backdrop = document.getElementById("salesBackdrop");
    function close() {
      if (app) app.classList.remove("is-nav-open");
      if (backdrop) backdrop.classList.remove("is-open");
    }
    if (btn) {
      btn.addEventListener("click", function () {
        if (!app) return;
        app.classList.toggle("is-nav-open");
        if (backdrop) backdrop.classList.toggle("is-open", app.classList.contains("is-nav-open"));
      });
    }
    if (backdrop) backdrop.addEventListener("click", close);
    window.addEventListener("hashchange", close);
  }

  function initPopovers() {
    document.addEventListener("click", function (event) {
      var notifBtn = event.target.closest("[data-sales-notifications]");
      var userBtn = event.target.closest("[data-sales-account]");
      var notif = document.querySelector("[data-sales-notif-menu]");
      var account = document.querySelector("[data-sales-account-menu]");

      if (notifBtn) {
        event.preventDefault();
        togglePopover(notif, notifBtn);
        hidePopover(account);
        return;
      }
      if (userBtn) {
        event.preventDefault();
        togglePopover(account, userBtn);
        hidePopover(notif);
        return;
      }
      if (notif && !event.target.closest("[data-sales-notif-menu]")) hidePopover(notif);
      if (account && !event.target.closest("[data-sales-account-menu]")) hidePopover(account);
    });

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        hidePopover(document.querySelector("[data-sales-notif-menu]"));
        hidePopover(document.querySelector("[data-sales-account-menu]"));
        closeOverlays();
      }
    });
  }

  function togglePopover(el, anchor) {
    if (!el) return;
    if (!el.hidden) {
      hidePopover(el);
      return;
    }
    var rect = anchor.getBoundingClientRect();
    el.hidden = false;
    el.classList.add("is-open");
    el.style.top = (rect.bottom + 8) + "px";
    el.style.right = Math.max(12, window.innerWidth - rect.right) + "px";
  }

  function hidePopover(el) {
    if (!el) return;
    el.hidden = true;
    el.classList.remove("is-open");
  }

  function initGlobalSearch() {
    var input = document.getElementById("salesGlobalSearch");
    if (!input) return;
    input.addEventListener("keydown", function (event) {
      if (event.key !== "Enter") return;
      var q = String(input.value || "").trim();
      if (!q) return;
      window.location.hash = "leads";
      setTimeout(function () {
        var local = document.querySelector("[data-crm-search]");
        if (local) {
          local.value = q;
          local.dispatchEvent(new Event("input"));
        }
      }, 400);
    });
  }

  function initModuleSearch() {
    document.querySelectorAll("[data-module-search]").forEach(function (input) {
      input.addEventListener("input", function () {
        var panel = input.closest("[data-space-panel]");
        if (!panel) return;
        var q = String(input.value || "").toLowerCase().trim();
        panel.querySelectorAll(".sales-nav-sub a, .sales-nav-link").forEach(function (el) {
          var text = String(el.textContent || "").toLowerCase();
          el.hidden = !!(q && text.indexOf(q) === -1);
        });
        panel.querySelectorAll(".sales-nav-parent").forEach(function (btn) {
          var group = btn.getAttribute("data-group");
          var sub = document.getElementById("group-" + group);
          if (!sub) return;
          var any = false;
          sub.querySelectorAll("a").forEach(function (a) { if (!a.hidden) any = true; });
          if (q) {
            btn.hidden = !any;
            if (any) {
              btn.classList.add("is-open");
              sub.classList.add("is-open");
            }
          } else {
            btn.hidden = false;
          }
        });
      });
    });
  }

  function initRail() {
    document.addEventListener("click", function (event) {
      var btn = event.target.closest(".sales-iconrail [data-crm-create]");
      if (!btn) return;
      event.preventDefault();
      openCreateModal(btn.getAttribute("data-crm-create") || "Lead");
    });
  }

  function initRouting() {
    window.addEventListener("hashchange", renderCurrentRoute);
    renderCurrentRoute();
  }

  function getRouteKey() {
    return (window.location.hash || "").replace(/^#/, "") || "dashboard";
  }

  async function renderCurrentRoute() {
    var id = ++requestId;
    var key = getRouteKey();
    var route = ROUTES[key] || ROUTES.dashboard;
    var routeKey = ROUTES[key] ? key : "dashboard";
    setActiveNav(routeKey, route.group);
    updateTitle(route.title);

    var content = document.getElementById("appContent");
    if (!content) return;
    content.innerHTML = '<div class="sales-loading"><div class="sales-spinner"></div><div>Loading ' + escapeHtml(route.title) + '…</div></div>';

    try {
      var html = await fetchPartial(route.partial || routeKey);
      if (id !== requestId) return;
      content.innerHTML = html;
      refreshIcons();
      initModule(content);
      content.dispatchEvent(new CustomEvent("sales:page-loaded", { bubbles: true, detail: { routeKey: routeKey } }));
    } catch (err) {
      if (id !== requestId) return;
      content.innerHTML = '<div class="crm-error-banner">Could not load this page. ' + escapeHtml(err.message || "") + "</div>";
    }
  }

  async function fetchPartial(name) {
    var url = getPageEndpoint() + "/" + encodeURIComponent(name);
    var res = await fetch(url, {
      method: "GET",
      credentials: "same-origin",
      headers: { "X-Requested-With": "XMLHttpRequest", Accept: "text/html" }
    });
    var text = await res.text();
    if (!res.ok) throw new Error("Page request failed (" + res.status + ")");
    return text;
  }

  function getPageEndpoint() {
    var c = window.SALES_ADMIN && window.SALES_ADMIN.endpoints && window.SALES_ADMIN.endpoints.page;
    if (c) return String(c).replace(/\/+$/, "");
    var base = String((window.SALES_ADMIN && window.SALES_ADMIN.baseUrl) || "/").replace(/\/+$/, "");
    if (base.indexOf("/index.php") !== -1) return base + "/sales/admin/page";
    return base + "/sales/admin/page";
  }

  function setActiveNav(routeKey, group) {
    var route = ROUTES[routeKey] || ROUTES.dashboard;
    var space = route.space || "crm";
    var app = document.getElementById("salesApp");
    if (app) app.setAttribute("data-space", space);

    document.querySelectorAll("[data-space-panel]").forEach(function (panel) {
      panel.hidden = panel.getAttribute("data-space-panel") !== space;
    });

    document.querySelectorAll(".sales-iconrail [data-space]").forEach(function (el) {
      el.classList.toggle("is-active", el.getAttribute("data-space") === space);
    });

    document.querySelectorAll(".sales-nav-link, .sales-nav-sub a").forEach(function (el) {
      el.classList.toggle("is-active", el.getAttribute("data-route") === routeKey);
    });

    document.querySelectorAll(".sales-nav-parent").forEach(function (btn) {
      var g = btn.getAttribute("data-group");
      if (g === group) {
        btn.classList.add("is-open");
        var sub = document.getElementById("group-" + g);
        if (sub) sub.classList.add("is-open");
      }
    });
  }

  function updateTitle(title) {
    document.title = title + " · Sales & CRM";
    var el = document.getElementById("salesPageTitle");
    if (el) el.textContent = title;
  }

  function initModule(root) {
    bindFilters(root);
    bindViewSwitch(root);
    bindRows(root);
    bindKanban(root);
    bindCreate(root);
    bindSettings(root);
    bindSetupSearch(root);
    bindSwitches(root);
  }

  function bindFilters(root) {
    var search = root.querySelector("[data-crm-search]");
    var tabs = root.querySelectorAll("[data-crm-tab]");
    function apply() {
      var q = (search && search.value ? search.value : "").toLowerCase().trim();
      var tab = "";
      tabs.forEach(function (t) { if (t.classList.contains("is-active")) tab = (t.getAttribute("data-crm-tab") || "").toLowerCase(); });
      root.querySelectorAll("[data-crm-row]").forEach(function (row) {
        var hay = (row.getAttribute("data-search") || row.textContent || "").toLowerCase();
        var stage = (row.getAttribute("data-stage") || "").toLowerCase();
        var owner = (row.getAttribute("data-owner") || "").toLowerCase();
        var ok = !q || hay.indexOf(q) !== -1;
        if (ok && tab && tab !== "all") {
          if (tab === "mine") ok = owner.indexOf("aisha") !== -1;
          else if (tab === "today" || tab === "open") ok = stage.indexOf("new") !== -1 || stage.indexOf("open") !== -1 || stage.indexOf("due") !== -1;
          else ok = stage.indexOf(tab) !== -1 || hay.indexOf(tab) !== -1;
        }
        row.hidden = !ok;
      });
      root.querySelectorAll("[data-crm-card]").forEach(function (card) {
        var hay = (card.getAttribute("data-search") || card.textContent || "").toLowerCase();
        card.hidden = !!(q && hay.indexOf(q) === -1);
      });
    }
    if (search) search.addEventListener("input", apply);
    tabs.forEach(function (tab) {
      tab.addEventListener("click", function () {
        tabs.forEach(function (t) { t.classList.remove("is-active"); });
        tab.classList.add("is-active");
        apply();
      });
    });
  }

  function bindViewSwitch(root) {
    var buttons = root.querySelectorAll("[data-crm-view]");
    var list = root.querySelector("[data-view-list]");
    var kanban = root.querySelector("[data-view-kanban]");
    var chart = root.querySelector("[data-view-chart]");
    buttons.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var view = btn.getAttribute("data-crm-view");
        buttons.forEach(function (b) { b.classList.toggle("is-active", b === btn); });
        if (list) list.hidden = view !== "list";
        if (kanban) kanban.hidden = view !== "kanban";
        if (chart) chart.hidden = view !== "chart";
      });
    });
  }

  function bindRows(root) {
    root.querySelectorAll("[data-crm-row], [data-crm-card]").forEach(function (row) {
      row.addEventListener("click", function () {
        openDrawer(collectRecord(row));
      });
    });
  }

  function collectRecord(el) {
    return {
      id: el.getAttribute("data-id") || "",
      name: el.getAttribute("data-name") || el.querySelector("strong") && el.querySelector("strong").textContent || "Record",
      company: el.getAttribute("data-company") || "",
      email: el.getAttribute("data-email") || "",
      phone: el.getAttribute("data-phone") || "",
      stage: el.getAttribute("data-stage") || "",
      owner: el.getAttribute("data-owner") || "",
      amount: el.getAttribute("data-amount") || "",
      city: el.getAttribute("data-city") || "",
      source: el.getAttribute("data-source") || "",
      subtitle: el.getAttribute("data-subtitle") || ""
    };
  }

  function openDrawer(rec) {
    ensureDrawer();
    var body = document.querySelector("[data-crm-drawer-body]");
    var title = document.querySelector("[data-crm-drawer-title]");
    if (title) title.textContent = rec.name;
    if (body) {
      body.innerHTML =
        personBlock(rec.name, rec.company || rec.subtitle) +
        kv("Record ID", rec.id) +
        kv("Company", rec.company) +
        kv("Email", rec.email) +
        kv("Phone", rec.phone) +
        kv("Stage", rec.stage) +
        kv("Owner", rec.owner) +
        kv("Value", rec.amount) +
        kv("City", rec.city) +
        kv("Source", rec.source) +
        '<div class="crm-hero-actions" style="margin-top:8px">' +
        '<button type="button" class="crm-btn" data-crm-toast="Note saved to timeline">Log activity</button>' +
        '<button type="button" class="crm-btn-ghost" data-crm-toast="Follow-up scheduled">Follow up</button>' +
        "</div>";
    }
    showOverlay("drawer");
    refreshIcons();
  }

  function personBlock(name, sub) {
    var init = String(name || "A").charAt(0).toUpperCase();
    return '<div class="crm-person" style="margin-bottom:8px"><span class="crm-avatar">' + escapeHtml(init) + "</span><div><strong>" + escapeHtml(name) + "</strong><span>" + escapeHtml(sub || "") + "</span></div></div>";
  }

  function kv(k, v) {
    if (!v) return "";
    return '<div class="crm-kv"><span>' + escapeHtml(k) + "</span><strong>" + escapeHtml(v) + "</strong></div>";
  }

  function bindKanban(root) {
    root.querySelectorAll("[data-crm-card]").forEach(function (card) {
      card.setAttribute("draggable", "true");
      card.addEventListener("dragstart", function (e) {
        e.dataTransfer.setData("text/plain", card.getAttribute("data-id") || "");
        card.style.opacity = "0.5";
      });
      card.addEventListener("dragend", function () {
        card.style.opacity = "1";
      });
    });
    root.querySelectorAll(".crm-kanban-col").forEach(function (col) {
      col.addEventListener("dragover", function (e) { e.preventDefault(); });
      col.addEventListener("drop", function (e) {
        e.preventDefault();
        var id = e.dataTransfer.getData("text/plain");
        var card = root.querySelector('[data-crm-card][data-id="' + id + '"]');
        if (card) col.appendChild(card);
        toast("Stage updated");
      });
    });
  }

  function bindCreate(root) {
    root.querySelectorAll("[data-crm-create]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        openCreateModal(btn.getAttribute("data-crm-create") || "Record");
      });
    });
    document.addEventListener("click", function (event) {
      var toastBtn = event.target.closest("[data-crm-toast]");
      if (toastBtn) toast(toastBtn.getAttribute("data-crm-toast") || "Saved");
      if (event.target.closest("[data-crm-close]")) closeOverlays();
    });
  }

  function openCreateModal(label) {
    ensureModal();
    var title = document.querySelector("[data-crm-modal-title]");
    var body = document.querySelector("[data-crm-modal-body]");
    if (title) title.textContent = "Create " + label;
    if (body) {
      body.innerHTML =
        field("Name") + field("Company") + field("Email") + field("Phone") +
        field("Owner") + field("Value") +
        '<button type="button" class="crm-btn" data-crm-close data-crm-toast="' + escapeHtml(label) + ' created">Save ' + escapeHtml(label) + "</button>";
    }
    showOverlay("modal");
  }

  function field(label) {
    return '<div class="crm-field"><label>' + escapeHtml(label) + '</label><input type="text" placeholder="' + escapeHtml(label) + '"></div>';
  }

  function bindSettings(root) {
    var nav = root.querySelectorAll("[data-settings-tab]");
    var panes = root.querySelectorAll("[data-settings-pane]");
    nav.forEach(function (btn) {
      btn.addEventListener("click", function () {
        var key = btn.getAttribute("data-settings-tab");
        nav.forEach(function (b) { b.classList.toggle("is-active", b === btn); });
        panes.forEach(function (p) { p.hidden = p.getAttribute("data-settings-pane") !== key; });
      });
    });
  }

  function bindSetupSearch(root) {
    var input = root.querySelector("[data-setup-search]");
    if (!input) return;
    input.addEventListener("input", function () {
      var q = String(input.value || "").toLowerCase().trim();
      root.querySelectorAll("[data-setup-card]").forEach(function (card) {
        var hay = String(card.getAttribute("data-search") || card.textContent || "").toLowerCase();
        card.hidden = !!(q && hay.indexOf(q) === -1);
      });
      root.querySelectorAll("[data-setup-item]").forEach(function (item) {
        var hay = String(item.textContent || "").toLowerCase();
        item.hidden = !!(q && hay.indexOf(q) === -1);
      });
    });
  }

  function bindSwitches(root) {
    root.querySelectorAll("[data-crm-switch]").forEach(function (el) {
      el.addEventListener("click", function () {
        el.classList.toggle("is-on");
        toast(el.classList.contains("is-on") ? "Enabled" : "Disabled");
      });
    });
  }

  function ensureDrawer() {
    if (document.querySelector("[data-crm-drawer]")) return;
    var wrap = document.createElement("div");
    wrap.innerHTML =
      '<div class="crm-drawer-bg" data-crm-close hidden></div>' +
      '<aside class="crm-drawer" data-crm-drawer hidden><div class="crm-drawer-h"><div><div class="crm-kicker">Record</div><h3 data-crm-drawer-title>Details</h3></div><button class="sales-icon-btn" data-crm-close aria-label="Close"><i data-lucide="x"></i></button></div><div class="crm-drawer-b" data-crm-drawer-body></div></aside>';
    document.body.appendChild(wrap);
  }

  function ensureModal() {
    if (document.querySelector("[data-crm-modal]")) return;
    var wrap = document.createElement("div");
    wrap.innerHTML =
      '<div class="crm-modal-bg" data-crm-close hidden></div>' +
      '<div class="crm-modal" data-crm-modal hidden><div class="crm-modal-h"><h3 data-crm-modal-title>Create</h3><button class="sales-icon-btn" data-crm-close aria-label="Close"><i data-lucide="x"></i></button></div><div class="crm-modal-b" data-crm-modal-body></div></div>';
    document.body.appendChild(wrap);
  }

  function showOverlay(kind) {
    var bg = document.querySelector(kind === "modal" ? ".crm-modal-bg" : ".crm-drawer-bg");
    var el = document.querySelector(kind === "modal" ? "[data-crm-modal]" : "[data-crm-drawer]");
    if (bg) bg.hidden = false;
    if (el) el.hidden = false;
    refreshIcons();
  }

  function closeOverlays() {
    document.querySelectorAll(".crm-drawer-bg, .crm-modal-bg, [data-crm-drawer], [data-crm-modal]").forEach(function (el) {
      el.hidden = true;
    });
  }

  function toast(message) {
    var stack = document.querySelector(".sales-toast-stack");
    if (!stack) {
      stack = document.createElement("div");
      stack.className = "sales-toast-stack";
      document.body.appendChild(stack);
    }
    var el = document.createElement("div");
    el.className = "sales-toast";
    el.textContent = message;
    stack.appendChild(el);
    setTimeout(function () { el.remove(); }, 2400);
  }

  function refreshIcons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      window.lucide.createIcons();
    }
  }

  function escapeHtml(v) {
    return String(v == null ? "" : v)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;")
      .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }

  function exposeApi() {
    window.SALES_ADMIN = window.SALES_ADMIN || {};
    window.SALES_ADMIN.navigate = function (key) {
      window.location.hash = key;
    };
    window.SALES_ADMIN.applyTheme = applyTheme;
    window.SALES_ADMIN.toast = toast;
  }
})();
