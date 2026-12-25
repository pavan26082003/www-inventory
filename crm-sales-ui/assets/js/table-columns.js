/* Shared Sales + CRM table columns. One registry, one admin default, one user preference. */
(function () {
  if (!window.SC) return;

  SC.tableDefinition = function (tableKey) {
    var state = SC.state && SC.state.tableColumnState;
    return state && state.tables ? state.tables[tableKey] : null;
  };

  SC.tableVisibleKeys = function (tableKey, fallback) {
    var table = SC.tableDefinition(tableKey);
    if (!table || !table.resolved || !table.resolved.length) return fallback || null;
    return table.resolved.map(function (column) { return column.key; });
  };

  SC.tableColumnLabel = function (tableKey, key) {
    var table = SC.tableDefinition(tableKey);
    if (!table) return "";
    var list = (table.resolved || []).concat(table.columns || []);
    for (var i = 0; i < list.length; i++) {
      if (list[i].key === key && list[i].label) return list[i].label;
    }
    return "";
  };

  SC.tableColumnWidths = function (tableKey, keys) {
    var table = SC.tableDefinition(tableKey);
    if (!table) return null;
    var map = {};
    (table.resolved || []).forEach(function (column) {
      if (column.width) map[column.key] = column.width;
    });
    return (keys || []).map(function (key) { return map[key] || null; });
  };

  SC.customColumnMeta = function (tableKey, key) {
    var table = SC.tableDefinition(tableKey);
    var columns = (table && table.columns) || [];
    for (var i = 0; i < columns.length; i++) {
      if (columns[i].key === key && columns[i].custom) return columns[i];
    }
    return null;
  };

  SC.ensureCustomValues = function (tableKey) {
    SC.state.tableCustomValues = SC.state.tableCustomValues || {};
    SC.state.tableCustomLoaded = SC.state.tableCustomLoaded || {};
    SC.state.tableCustomLoading = SC.state.tableCustomLoading || {};
    if (SC.state.tableCustomLoaded[tableKey] || SC.state.tableCustomLoading[tableKey]) return;
    if (typeof SC.tableApi !== "function") return;
    SC.state.tableCustomLoading[tableKey] = true;
    SC.tableApi("tables/columns/values?table=" + encodeURIComponent(tableKey)).then(function (data) {
      SC.state.tableCustomValues[tableKey] = (data && data.values) || {};
      SC.state.tableCustomLoaded[tableKey] = true;
      SC.state.tableCustomLoading[tableKey] = false;
      if (SC._tableRouteStarted && typeof SC.route === "function") SC.route();
    }).catch(function () {
      SC.state.tableCustomValues[tableKey] = SC.state.tableCustomValues[tableKey] || {};
      SC.state.tableCustomLoaded[tableKey] = true;
      SC.state.tableCustomLoading[tableKey] = false;
    });
  };

  SC.customColumnCell = function (tableKey, recordId, column) {
    if (!column) return "—";
    SC.ensureCustomValues(tableKey);
    var record = String(recordId || "");
    var stored = SC.state.tableCustomValues && SC.state.tableCustomValues[tableKey];
    var value = stored && stored[record] ? (stored[record][column.key] || "") : "";
    if (!record) return "—";
    var attrs = ' data-custom-value data-table="' + SC.esc(tableKey) + '" data-record="' + SC.esc(record) + '" data-key="' + SC.esc(column.key) + '"';
    if (column.type === "select") {
      var options = '<option value="">—</option>' + (column.options || []).map(function (option) {
        return '<option' + (option === value ? " selected" : "") + ">" + SC.esc(option) + "</option>";
      }).join("");
      return '<select class="select"' + attrs + ">" + options + "</select>";
    }
    var type = column.type === "number" ? "number" : (column.type === "date" ? "date" : "text");
    return '<input class="input" type="' + type + '"' + attrs + ' value="' + SC.esc(value) + '" style="min-width:120px">';
  };

  SC.projectTable = function (tableKey, keys, rows, cols) {
    var visible = SC.tableVisibleKeys(tableKey, keys);
    if (!visible || !visible.length) visible = (keys || []).slice();
    var index = {};
    (keys || []).forEach(function (key, i) { index[key] = i; });
    var custom = {};
    visible.forEach(function (key) {
      var meta = SC.customColumnMeta(tableKey, key);
      if (meta) custom[key] = meta;
    });
    if (Object.keys(custom).length) SC.ensureCustomValues(tableKey);
    var used = visible.filter(function (key) { return index[key] != null || custom[key]; });
    if (!used.length) used = (keys || []).slice();
    var headers = used.map(function (key) {
      return SC.tableColumnLabel(tableKey, key) || (cols && cols[index[key]]) || (custom[key] && custom[key].label) || key;
    });
    var widths = SC.tableColumnWidths(tableKey, used) || [];
    var projected = (rows || []).map(function (row) {
      var cells = used.map(function (key) {
        if (custom[key]) return SC.customColumnCell(tableKey, row.id, custom[key]);
        return (row.cells || [])[index[key]];
      });
      return Object.assign({}, row, { cells: cells });
    });
    return { headers: headers, rows: projected, widths: widths };
  };

  SC.listViewStore = function () {
    try { return JSON.parse(localStorage.getItem("sc_list_views") || "{}"); }
    catch (e) { return {}; }
  };
  SC.listViewSave = function (store) {
    try { localStorage.setItem("sc_list_views", JSON.stringify(store)); } catch (e) {}
  };
  SC.listViewsFor = function (key, name) {
    var store = SC.listViewStore();
    var row = store[key] || { current: "all", custom: [] };
    var builtin = [
      { id: "all", name: "All " + name, pinned: true },
      { id: "mine", name: "My " + name },
      { id: "week", name: "New This Week" },
      { id: "recent", name: "Recently Viewed" }
    ];
    return { current: row.current || "all", builtin: builtin, custom: row.custom || [] };
  };
  SC.listCurrentName = function (key, name) {
    var views = SC.listViewsFor(key, name);
    var all = views.builtin.concat(views.custom);
    var hit = all.filter(function (v) { return v.id === views.current; })[0];
    return hit ? hit.name : ("All " + name);
  };
  SC.listTools = function (meta) {
    meta = meta || {};
    var key = meta.key || "list";
    var name = meta.name || "Records";
    var views = SC.listViewsFor(key, name);
    var current = SC.listCurrentName(key, name);
    function item(id, label, pinned) {
      return '<button type="button" data-action="list-pick" data-list="' + SC.esc(key) + '" data-view="' + SC.esc(id) + '">' +
        (views.current === id ? "✓ " : "") + SC.esc(label) + (pinned ? " (Pinned list)" : "") + "</button>";
    }
    var menu = views.builtin.map(function (v) { return item(v.id, v.name, v.pinned); }).join("") +
      views.custom.map(function (v) { return item(v.id, v.name, false); }).join("");
    var docEntity = { "sales.quotations": "quote", "sales.invoices": "invoice", "sales.proformas": "proforma" }[key] || "";
    var gear = [
      ["list-new", "New"],
      ["list-clone", "Clone"],
      ["list-rename", "Rename"],
      ["list-share", "Sharing Settings"],
      ["table-columns", "Select Fields to Display"],
      ["list-specs", "Column specifications"]
    ];
    if (docEntity) {
      gear.push(["doc-fields", "Customize document fields"]);
      gear.push(["doc-layout", "Document layout"]);
    }
    gear = gear.concat([
      ["list-delete", "Delete"],
      ["list-reset-sort", "Reset Column Sorting"],
      ["list-reset-widths", "Reset Column Widths"]
    ]).map(function (pair) {
      return '<button type="button" data-action="' + pair[0] + '" data-list="' + SC.esc(key) + '" data-table="' + SC.esc(key) + '" data-doc="' + SC.esc(docEntity) + '">' + pair[1] + "</button>";
    }).join("");
    return '<div class="list-tools" data-list-key="' + SC.esc(key) + '" data-list-name="' + SC.esc(name) + '">' +
      '<div class="list-title-row"><button type="button" class="list-name" data-action="list-toggle" data-menu="views">' + SC.esc(current) + ' <span>▾</span></button>' +
      '<div class="list-pop" data-pop="views" hidden>' + menu + "</div></div>" +
      '<div class="list-icons">' +
      '<input class="input list-search" placeholder="Search this list..." data-action="list-search">' +
      '<button type="button" class="list-icon" title="List view settings" data-action="list-toggle" data-menu="gear">⚙</button>' +
      '<div class="list-pop" data-pop="gear" hidden>' + gear + "</div>" +
      '<button type="button" class="list-icon" title="Select fields to display" data-action="table-columns" data-table="' + SC.esc(key) + '">▦</button>' +
      '<button type="button" class="list-icon" title="Refresh" data-action="list-refresh">↻</button>' +
      '<button type="button" class="list-icon" title="Column specifications" data-action="list-specs" data-list="' + SC.esc(key) + '" data-table="' + SC.esc(key) + '">≡</button>' +
      '<button type="button" class="list-icon" title="Filter" data-action="list-filter">⚲</button>' +
      "</div></div>";
  };
  SC.columnToolbar = function (tableKey) {
    var table = SC.tableDefinition(tableKey);
    return SC.listTools({ key: tableKey, name: (table && table.page) || "Records" });
  };
  SC.openColumnSpecs = function (tableKey) {
    var table = SC.tableDefinition(tableKey);
    if (!table) {
      SC.toast("Column specifications are still loading.", true);
      return;
    }
    var shown = {};
    (table.resolved || []).forEach(function (column, index) { shown[column.key] = index + 1; });
    var rows = (table.columns || []).map(function (column) {
      return "<tr><td>" + SC.esc(column.system_label || column.key) + "</td><td>" + SC.esc(column.label || "") + "</td><td>" +
        (shown[column.key] ? "Yes" : "No") + "</td><td>" + (column.locked || column.required ? "Yes" : "No") + "</td><td>" +
        SC.esc(column.width ? String(column.width) : "Auto") + "</td><td>" + SC.esc(column.type || "text") + "</td></tr>";
    }).join("");
    SC.modal("Column specifications",
      '<p class="page-sub">These are the columns registered for this list. Changing them here is done with Select Fields to Display. This does not change the records.</p>' +
      '<div class="card"><div class="table-wrap"><table class="data"><thead><tr><th>Column</th><th>Display name</th><th>Shown</th><th>Locked</th><th>Width</th><th>Type</th></tr></thead><tbody>' +
      (rows || "<tr><td colspan=\"6\">No columns are registered.</td></tr>") + "</tbody></table></div></div>",
      '<button type="button" class="btn" data-close-modal>Close</button><button type="button" class="btn btn-primary" data-action="table-columns" data-table="' + SC.esc(tableKey) + '">Select Fields to Display</button>');
  };
  SC.applyListView = function (bar) {
    if (!bar) return;
    var key = bar.getAttribute("data-list-key");
    var name = bar.getAttribute("data-list-name") || "Records";
    var views = SC.listViewsFor(key, name);
    var node = bar.nextElementSibling;
    var table = null;
    while (node) {
      table = node.querySelector ? node.querySelector("table.data") : null;
      if (table || (node.tagName === "TABLE" && node.classList.contains("data"))) {
        table = table || node;
        break;
      }
      node = node.nextElementSibling;
    }
    if (!table) return;
    var q = ((bar.querySelector(".list-search") || {}).value || "").toLowerCase();
    var me = "";
    try { me = String((window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.name) || "").toLowerCase(); } catch (e) {}
    var week = new Date();
    week.setDate(week.getDate() - 7);
    var recent = [];
    try { recent = JSON.parse(localStorage.getItem("sc_recent_" + key) || "[]"); } catch (e2) {}
    var custom = (views.custom || []).filter(function (v) { return v.id === views.current; })[0];
    table.querySelectorAll("tbody tr").forEach(function (tr) {
      var text = tr.textContent.toLowerCase();
      var show = !q || text.indexOf(q) >= 0;
      if (custom && custom.q && text.indexOf(String(custom.q).toLowerCase()) < 0) show = false;
      if (views.current === "mine" && me) {
        var owner = String(tr.getAttribute("data-owner") || text).toLowerCase();
        if (owner.indexOf(me) < 0) show = false;
      }
      if (views.current === "week") {
        var created = tr.getAttribute("data-created");
        var when = created ? new Date(String(created).replace(" ", "T")) : null;
        if (!when || isNaN(when.getTime()) || when < week) show = false;
      }
      if (views.current === "recent") {
        var id = tr.getAttribute("data-row-id");
        if (recent.indexOf(String(id)) < 0) show = false;
      }
      tr.style.display = show ? "" : "none";
    });
  };

  if (typeof SC.table === "function" && !SC._tableColumnsRenderer) {
    var originalTable = SC.table;
    SC.table = function (cols, rows, opts) {
      opts = opts || {};
      if (opts.table && opts.keys && opts.keys.length) {
        var view = SC.projectTable(opts.table, opts.keys, rows, cols);
        var next = Object.assign({}, opts, { widths: view.widths });
        delete next.table;
        delete next.keys;
        return SC.columnToolbar(opts.table) + originalTable(view.headers, view.rows, next);
      }
      return originalTable(cols, rows, opts);
    };
    SC._tableColumnsRenderer = true;
  }

  SC.tableApi = function (path, options) {
    var sales = (typeof SC.moduleEnabled !== "function" || SC.moduleEnabled("sales")) && typeof SC.api === "function" ? SC.api : null;
    var crm = typeof SC.crmApi === "function" ? SC.crmApi : null;
    if (sales && crm && sales !== crm) {
      return sales(path, options).catch(function () { return crm(path, options); });
    }
    return (sales || crm)(path, options);
  };

  SC.mergeTableColumn = function (described) {
    if (!described || !described.key) return;
    SC.state.tableColumnState = SC.state.tableColumnState || { tables: {} };
    SC.state.tableColumnState.tables = SC.state.tableColumnState.tables || {};
    SC.state.tableColumnState.tables[described.key] = described;
  };

  SC.loadTableColumns = function () {
    if (window.SC_MOCK_JOURNEY || SC._tableColumnsLoading || SC._tableColumnsLoaded) return;
    if (typeof SC.api !== "function" && typeof SC.crmApi !== "function") return;
    SC._tableColumnsLoading = true;
    SC.tableApi("tables/columns").then(function (data) {
      SC.state.tableColumnState = data || { tables: {} };
      SC._tableColumnsLoaded = true;
      if (SC._tableRouteStarted && typeof SC.route === "function") SC.route();
    }).catch(function () {}).then(function () {
      SC._tableColumnsLoading = false;
    });
  };

  function checked(row, attr) {
    var box = row.querySelector("[" + attr + "]");
    return !!(box && box.checked);
  }

  function fieldValue(row, attr) {
    var field = row.querySelector("[" + attr + "]");
    return field ? field.value : "";
  }

  SC.readUserColumns = function () {
    var order = [];
    var hidden = [];
    var widths = {};
    document.querySelectorAll("#userColTable [data-user-col]").forEach(function (row) {
      var key = row.getAttribute("data-key");
      if (!key) return;
      order.push(key);
      if (!checked(row, "data-col-on")) hidden.push(key);
      var width = fieldValue(row, "data-col-width");
      if (width) widths[key] = Number(width);
    });
    return { order: order, hidden: hidden, widths: widths };
  };

  SC.readAdminColumns = function () {
    var columns = [];
    document.querySelectorAll("#adminColTable [data-admin-col]").forEach(function (row, index) {
      columns.push({
        key: row.getAttribute("data-key"),
        label: fieldValue(row, "data-col-label"),
        available: checked(row, "data-col-available"),
        visible: checked(row, "data-col-visible"),
        locked: checked(row, "data-col-locked"),
        width: fieldValue(row, "data-col-width"),
        sort: index + 1
      });
    });
    return columns;
  };

  SC.openColumnPicker = function (tableKey) {
    var table = SC.tableDefinition(tableKey);
    if (!table) {
      SC.toast("Column settings are still loading.", true);
      return;
    }
    var available = (table.columns || []).filter(function (column) { return column.available; });
    var seen = {};
    (table.resolved || []).forEach(function (column, index) {
      seen[column.key] = { width: column.width || "", sort: index };
    });
    available.sort(function (a, b) {
      var as = seen[a.key] ? seen[a.key].sort : 1000 + (a.sort || 0);
      var bs = seen[b.key] ? seen[b.key].sort : 1000 + (b.sort || 0);
      return as - bs;
    });
    var body = available.map(function (column) {
      var on = !!seen[column.key] || column.locked || column.required;
      var locked = !!(column.locked || column.required);
      var width = seen[column.key] ? seen[column.key].width : (column.width || "");
      return '<tr data-user-col data-key="' + SC.esc(column.key) + '">' +
        '<td class="col-handle" draggable="true" title="Drag to reorder">⋮⋮</td>' +
        '<td><label><input type="checkbox" data-col-on' + (on ? " checked" : "") + (locked ? " disabled" : "") + "> " +
        SC.esc(column.label) + (locked ? " <span class=\"page-sub\">Locked</span>" : "") + "</label></td>" +
        '<td><input class="input" data-col-width type="number" min="40" max="600" placeholder="Auto" value="' + SC.esc(String(width || "")) + '" style="width:88px"></td></tr>';
    }).join("");
    SC.modal("Columns",
      '<p class="page-sub">Show, hide, or reorder columns for your account. Locked columns stay visible. This does not change the underlying records.</p>' +
      '<div class="card"><div class="table-wrap"><table class="data" id="userColTable"><thead><tr><th></th><th>Column</th><th>Width</th></tr></thead><tbody>' +
      (body || '<tr><td colspan="3">No columns are available.</td></tr>') +
      "</tbody></table></div></div>",
      '<button type="button" class="btn" data-action="table-columns-reset" data-table="' + SC.esc(tableKey) + '">Reset to default</button>' +
      '<button type="button" class="btn" data-close-modal>Cancel</button>' +
      '<button type="button" class="btn btn-primary" data-action="table-columns-save" data-table="' + SC.esc(tableKey) + '">Save</button>');
  };

  SC.pages.tableColumnSettings = function () {
    var state = (SC.state && SC.state.tableColumnState) || {};
    var tables = state.tables || {};
    var keys = Object.keys(tables);
    if (!SC._tableColumnsLoaded) {
      return SC.crumbs([{ href: "#settings/profile", label: "Settings" }, { href: "#settings/tables", label: "Table & Column Settings" }]) +
        SC.pageHead("Table & Column Settings", "Loading the column registry…");
    }
    if (!keys.length) {
      return SC.crumbs([{ href: "#settings/profile", label: "Settings" }, { href: "#settings/tables", label: "Table & Column Settings" }]) +
        SC.pageHead("Table & Column Settings", "The column registry could not be loaded.");
    }
    var modules = [];
    keys.forEach(function (key) {
      var name = tables[key].module;
      if (modules.indexOf(name) < 0) modules.push(name);
    });
    var moduleName = SC.state.tableModule && modules.indexOf(SC.state.tableModule) >= 0 ? SC.state.tableModule : modules[0];
    var pages = keys.filter(function (key) { return tables[key].module === moduleName; });
    var tableKey = SC.state.tableKey && pages.indexOf(SC.state.tableKey) >= 0 ? SC.state.tableKey : pages[0];
    var table = tables[tableKey];
    var manage = !!state.can_manage;
    var rows = (table.columns || []).slice().sort(function (a, b) { return (a.sort || 0) - (b.sort || 0); }).map(function (column, index) {
      var lock = !!(column.required || column.locked);
      var disabled = manage ? "" : " disabled";
      var required = column.required ? " disabled" : disabled;
      return '<tr data-admin-col data-key="' + SC.esc(column.key) + '">' +
        '<td class="col-handle" draggable="true" title="Drag to reorder">⋮⋮</td>' +
        '<td>' + SC.esc(column.system_label || column.label) +
          (column.custom ? ' <span class="page-sub">Added</span>' : "") + "</td>" +
        '<td><input class="input" data-col-label type="text" maxlength="80" value="' + SC.esc(column.label || "") + '"' + disabled + "></td>" +
        '<td><input type="checkbox" data-col-available' + (column.available ? " checked" : "") + required + "></td>" +
        '<td><input type="checkbox" data-col-visible' + (column.visible ? " checked" : "") + (column.required ? " disabled" : disabled) + "></td>" +
        '<td><input type="checkbox" data-col-locked' + (lock ? " checked" : "") + (column.required ? " disabled" : disabled) + "></td>" +
        '<td data-col-order>' + (index + 1) + "</td>" +
        '<td><input class="input" data-col-width type="number" min="40" max="600" placeholder="Auto" value="' + SC.esc(column.width ? String(column.width) : "") + '"' + disabled + "></td>" +
        "<td>" + (column.custom && manage ? '<button type="button" class="btn btn-sm" data-action="table-column-remove" data-table="' + SC.esc(tableKey) + '" data-key="' + SC.esc(column.key) + '">Remove</button>' : "") + "</td></tr>";
    }).join("");
    return SC.crumbs([{ href: "#settings/profile", label: "Settings" }, { href: "#settings/tables", label: "Table & Column Settings" }]) +
      SC.pageHead("Table & Column Settings", "Choose which columns each list can show, the organisation default, and which columns stay locked. Hiding a column only changes the presentation.") +
      (manage ? "" : '<div class="card" style="margin-bottom:12px"><div class="card-b">An administrator sets these defaults. You can still personalize a list with Columns ⚙ where a column is available and not locked.</div></div>') +
      '<div class="toolbar">' +
        '<label>Module <select class="select" id="tableModule">' + modules.map(function (name) {
          return '<option' + (name === moduleName ? " selected" : "") + ">" + SC.esc(name) + "</option>";
        }).join("") + "</select></label>" +
        '<label>Page <select class="select" id="tablePage">' + pages.map(function (key) {
          return '<option value="' + SC.esc(key) + '"' + (key === tableKey ? " selected" : "") + ">" + SC.esc(tables[key].page) + "</option>";
        }).join("") + "</select></label></div>" +
      '<div class="card"><div class="table-wrap"><table class="data col-cfg" id="adminColTable"><thead><tr>' +
      "<th></th><th>Column</th><th>Display Name</th><th>Available</th><th>Default Visible</th><th>Locked</th><th>Order</th><th>Width</th><th></th>" +
      "</tr></thead><tbody>" + rows + "</tbody></table></div>" +
      (manage
        ? '<div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-primary" data-action="table-admin-save" data-table="' + SC.esc(tableKey) + '">Save Configuration</button>' +
          '<button type="button" class="btn" data-action="table-column-add" data-table="' + SC.esc(tableKey) + '">Add column</button>' +
          '<button type="button" class="btn" data-action="table-admin-reset" data-table="' + SC.esc(tableKey) + '">Reset Default</button></div>'
        : "") +
      "</div>";
  };

  var previousResolve = SC.resolve;
  SC.resolve = function (hash) {
    var segs = (hash && hash.segs) || [];
    if (segs[0] === "settings" && segs[1] === "tables" && typeof SC.pages.tableColumnSettings === "function") {
      return SC.pages.tableColumnSettings();
    }
    return previousResolve.apply(this, arguments);
  };

  var previousAction = SC.handleAction;
  SC.handleAction = function (act, el) {
    var tableKey = el && el.getAttribute("data-table");
    if (act === "list-toggle") {
      var wrap = el.closest ? el.closest(".list-tools") : null;
      if (!wrap) return;
      var which = el.getAttribute("data-menu");
      wrap.querySelectorAll(".list-pop").forEach(function (pop) {
        if (pop.getAttribute("data-pop") === which) pop.hidden = !pop.hidden;
        else pop.hidden = true;
      });
      return;
    }
    if (act === "list-pick") {
      var store = SC.listViewStore();
      var listKey = el.getAttribute("data-list");
      store[listKey] = store[listKey] || { current: "all", custom: [] };
      store[listKey].current = el.getAttribute("data-view") || "all";
      SC.listViewSave(store);
      SC.route();
      return;
    }
    if (act === "list-search") return;
    if (act === "list-refresh") { SC.route(); return; }
    if (act === "list-filter") {
      var bars = document.querySelectorAll(".toolbar");
      if (bars[0]) bars[0].scrollIntoView({ block: "nearest" });
      return;
    }
    if (act === "doc-fields" || act === "doc-layout") {
      var doc = el.getAttribute("data-doc") || "";
      if (!doc) return;
      location.hash = act === "doc-layout"
        ? "#sales/settings?tab=layouts&doc=" + encodeURIComponent(doc)
        : "#sales/settings?tab=documents&doc=" + encodeURIComponent(doc);
      return;
    }
    if (act === "list-specs") {
      SC.openColumnSpecs(el.getAttribute("data-list") || tableKey);
      return;
    }
    if (act === "list-share") {
      SC.modal("Sharing settings", '<p class="page-sub">This list view is private to you. It does not change who can open the records.</p>', '<button type="button" class="btn btn-primary" data-close-modal>Close</button>');
      return;
    }
    if (act === "list-new" || act === "list-clone" || act === "list-rename") {
      SC.modal(act === "list-rename" ? "Rename list" : (act === "list-clone" ? "Clone list" : "New list"),
        SC.field("List name", "listViewName", "", true),
        '<button type="button" class="btn" data-close-modal>Cancel</button><button type="button" class="btn btn-primary" data-action="list-save-name" data-mode="' + SC.esc(act) + '" data-list="' + SC.esc(el.getAttribute("data-list") || "") + '">Save</button>');
      return;
    }
    if (act === "list-save-name") {
      var nameInput = document.getElementById("listViewName");
      var label = nameInput ? nameInput.value.trim() : "";
      if (!label) { SC.toast("Enter a list name.", true); return; }
      var box = SC.listViewStore();
      var idKey = el.getAttribute("data-list");
      box[idKey] = box[idKey] || { current: "all", custom: [] };
      var mode = el.getAttribute("data-mode");
      var search = "";
      document.querySelectorAll('.list-tools[data-list-key="' + idKey + '"] .list-search').forEach(function (input) { search = input.value || search; });
      if (mode === "list-rename") {
        var currentId = box[idKey].current;
        box[idKey].custom = (box[idKey].custom || []).map(function (view) {
          if (view.id === currentId) view.name = label;
          return view;
        });
        if (!box[idKey].custom.some(function (view) { return view.id === currentId; })) {
          SC.toast("Only a list you created can be renamed.", true);
          return;
        }
      } else {
        var fresh = { id: "v" + Date.now(), name: label, q: search };
        box[idKey].custom.push(fresh);
        box[idKey].current = fresh.id;
      }
      SC.listViewSave(box);
      SC.closeModal();
      SC.route();
      return;
    }
    if (act === "list-delete") {
      var saved = SC.listViewStore();
      var delKey = el.getAttribute("data-list");
      var pack = saved[delKey] || { current: "all", custom: [] };
      if (["all", "mine", "week", "recent"].indexOf(pack.current) >= 0) {
        SC.toast("The built-in lists stay. Delete only a list you created.", true);
        return;
      }
      pack.custom = (pack.custom || []).filter(function (view) { return view.id !== pack.current; });
      pack.current = "all";
      saved[delKey] = pack;
      SC.listViewSave(saved);
      SC.route();
      return;
    }
    if (act === "list-reset-sort") {
      document.querySelectorAll('.list-tools[data-list-key="' + (el.getAttribute("data-list") || "") + '"]').forEach(function (bar) {
        var node = bar.nextElementSibling;
        var tableNode = null;
        while (node) {
          tableNode = node.querySelector ? node.querySelector("table.data") : null;
          if (tableNode) break;
          node = node.nextElementSibling;
        }
        if (!tableNode || !tableNode._originalRows) return;
        var body = tableNode.querySelector("tbody");
        tableNode._originalRows.forEach(function (row) { body.appendChild(row); });
        tableNode._sortKey = "";
      });
      SC.toast("Column sorting reset");
      return;
    }
    if (act === "list-reset-widths") {
      var widthKey = el.getAttribute("data-list") || tableKey;
      var defined = SC.tableDefinition(widthKey);
      if (!defined) { SC.toast("Column settings are still loading.", true); return; }
      var order = (defined.resolved || []).map(function (column) { return column.key; });
      var hidden = (defined.columns || []).filter(function (column) {
        return column.available && !order.some(function (key) { return key === column.key; });
      }).map(function (column) { return column.key; });
      SC.tableApi("tables/columns/preference", { method: "POST", body: { table: widthKey, order: order, hidden: hidden, widths: {} } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Column widths reset");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not reset widths", true); });
      return;
    }
    if (act === "table-columns") {
      SC.closeModal && SC.closeModal();
      SC.openColumnPicker(tableKey);
      return;
    }
    if (act === "table-columns-save") {
      var pref = SC.readUserColumns();
      SC.closeModal();
      SC.tableApi("tables/columns/preference", { method: "POST", body: { table: tableKey, order: pref.order, hidden: pref.hidden, widths: pref.widths } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Columns saved");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not save columns", true); });
      return;
    }
    if (act === "table-columns-reset") {
      SC.closeModal();
      SC.tableApi("tables/columns/preference/reset", { method: "POST", body: { table: tableKey } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Columns reset to the organisation default");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not reset columns", true); });
      return;
    }
    if (act === "table-admin-save") {
      var columns = SC.readAdminColumns();
      SC.tableApi("tables/columns", { method: "POST", body: { table: tableKey, columns: columns } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Table configuration saved");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not save the configuration", true); });
      return;
    }
    if (act === "setup-template-save") {
      var typeId = (document.getElementById("tplType") || {}).value || "email";
      var chosen = (SC.templateTypes || []).filter(function (type) { return type.id === typeId; })[0] || { channel: "email", category: "General" };
      var templateName = ((document.getElementById("tplSetupName") || {}).value || "").trim();
      var templateBody = (document.getElementById("tplSetupBody") || {}).value || "";
      var templateSubject = ((document.getElementById("tplSetupSubject") || {}).value || "").trim();
      if (!templateName || !String(templateBody).trim()) {
        SC.toast("Enter a template name and message.", true);
        return;
      }
      var saveTemplate = typeof SC.crmApi === "function" ? SC.crmApi : SC.api;
      saveTemplate("campaigns/templates", { method: "POST", body: {
        name: templateName,
        channel: chosen.channel,
        category: chosen.category,
        subject: templateSubject,
        body: templateBody,
        language: "en"
      }}).then(function () {
        SC.state.crmMessageTemplates = null;
        SC.state.templateType = typeId;
        SC.toast(chosen.label + " template saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Could not save the template", true); });
      return;
    }
    if (act === "table-column-add") {
      SC.state.pendingColumnTable = tableKey;
      SC.modal("Add column",
        '<p class="page-sub">This column is added for the selected page. Type a value in the list and it is saved on that row.</p>' +
        '<div class="field"><label>Column name</label><input class="input" id="newColName" style="width:100%"></div>' +
        '<div class="field"><label>Type</label><select class="select" id="newColType" style="width:100%"><option value="text">Text</option><option value="number">Number</option><option value="date">Date</option><option value="select">Dropdown</option></select></div>' +
        '<div class="field" id="newColChoices" hidden><label>Choices</label><textarea class="textarea" id="newColOptions" rows="3" placeholder="One choice per line"></textarea></div>' +
        '<label><input type="checkbox" id="newColVisible" checked> Show by default</label>',
        '<button type="button" class="btn" data-close-modal>Cancel</button><button type="button" class="btn btn-primary" data-action="table-column-create">Add column</button>');
      return;
    }
    if (act === "table-column-create") {
      var name = (document.getElementById("newColName") || {}).value || "";
      var type = (document.getElementById("newColType") || {}).value || "text";
      var options = (document.getElementById("newColOptions") || {}).value || "";
      var visible = !!((document.getElementById("newColVisible") || {}).checked);
      var targetTable = SC.state.pendingColumnTable;
      SC.closeModal();
      SC.tableApi("tables/columns/custom", { method: "POST", body: { table: targetTable, label: name.trim(), type: type, options: options, visible: visible } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.state.tableCustomLoaded = SC.state.tableCustomLoaded || {};
          SC.state.tableCustomLoaded[targetTable] = false;
          SC.toast("Column added");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not add the column", true); });
      return;
    }
    if (act === "table-column-remove") {
      var removeKey = el && el.getAttribute("data-key");
      SC.tableApi("tables/columns/custom/remove", { method: "POST", body: { table: tableKey, key: removeKey } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Column removed");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not remove the column", true); });
      return;
    }
    if (act === "table-admin-reset") {
      SC.tableApi("tables/columns/reset", { method: "POST", body: { table: tableKey } })
        .then(function (described) {
          SC.mergeTableColumn(described);
          SC.toast("Organisation default restored");
          SC.route();
        }).catch(function (err) { SC.toast((err && err.message) || "Could not reset the configuration", true); });
      return;
    }
    return previousAction.apply(this, arguments);
  };

  var tableRoute = SC.route;
  if (typeof tableRoute === "function" && !SC._tableRouteWrapped) {
    SC.route = function () {
      SC._tableRouteStarted = true;
      return tableRoute.apply(this, arguments);
    };
    SC._tableRouteWrapped = true;
  }

  document.addEventListener("change", function (e) {
    var target = e.target;
    if (!target) return;
    if (target.id === "tableModule") {
      SC.state.tableModule = target.value;
      SC.state.tableKey = "";
      SC.route();
      return;
    }
    if (target.id === "tablePage") {
      SC.state.tableKey = target.value;
      SC.route();
      return;
    }
    if (target.id === "tplType") {
      SC.state.templateType = target.value;
      return;
    }
    if (target.id === "newColType") {
      var choices = document.getElementById("newColChoices");
      if (choices) choices.hidden = target.value !== "select";
      return;
    }
    if (target.hasAttribute("data-custom-value")) {
      var valueTable = target.getAttribute("data-table");
      var valueRecord = target.getAttribute("data-record");
      var valueKey = target.getAttribute("data-key");
      SC.tableApi("tables/columns/values", { method: "POST", body: { table: valueTable, record: valueRecord, key: valueKey, value: target.value } })
        .then(function (saved) {
          SC.state.tableCustomValues = SC.state.tableCustomValues || {};
          SC.state.tableCustomValues[valueTable] = SC.state.tableCustomValues[valueTable] || {};
          SC.state.tableCustomValues[valueTable][valueRecord] = SC.state.tableCustomValues[valueTable][valueRecord] || {};
          SC.state.tableCustomValues[valueTable][valueRecord][valueKey] = saved.value;
        }).catch(function (err) { SC.toast((err && err.message) || "Could not save this value", true); });
      return;
    }
    var row = target.closest ? target.closest("tr") : null;
    if (!row) return;
    if (target.hasAttribute("data-col-available") && !target.checked) {
      ["data-col-visible", "data-col-locked"].forEach(function (attr) {
        var box = row.querySelector("[" + attr + "]");
        if (box && !box.disabled) box.checked = false;
      });
    }
    if ((target.hasAttribute("data-col-visible") || target.hasAttribute("data-col-locked")) && target.checked) {
      var available = row.querySelector("[data-col-available]");
      if (available && !available.disabled) available.checked = true;
    }
  });

  var dragRow = null;
  document.addEventListener("dragstart", function (e) {
    var handle = e.target.closest ? e.target.closest(".col-handle") : null;
    var row = handle && handle.closest("tr");
    if (!row || (!row.hasAttribute("data-user-col") && !row.hasAttribute("data-admin-col"))) return;
    dragRow = row;
    if (e.dataTransfer) e.dataTransfer.effectAllowed = "move";
  });
  document.addEventListener("dragover", function (e) {
    if (!dragRow) return;
    var row = e.target.closest ? e.target.closest("tr") : null;
    if (!row || row === dragRow || row.parentNode !== dragRow.parentNode) return;
    e.preventDefault();
    var box = row.getBoundingClientRect();
    row.parentNode.insertBefore(dragRow, e.clientY > box.top + box.height / 2 ? row.nextSibling : row);
  });
  document.addEventListener("dragend", function () {
    if (dragRow && dragRow.parentNode) {
      dragRow.parentNode.querySelectorAll("[data-col-order]").forEach(function (cell, index) {
        cell.textContent = String(index + 1);
      });
    }
    dragRow = null;
  });

  document.addEventListener("click", function (e) {
    if (e.target.closest && e.target.closest(".list-tools")) return;
    document.querySelectorAll(".list-pop").forEach(function (pop) { pop.hidden = true; });
  });
  document.addEventListener("input", function (e) {
    if (!e.target.classList || !e.target.classList.contains("list-search")) return;
    var bar = e.target.closest(".list-tools");
    SC.applyListView(bar);
  });
  document.addEventListener("click", function (e) {
    var link = e.target.closest ? e.target.closest("tr[data-row-id] a") : null;
    if (!link) return;
    var tr = link.closest("tr");
    var block = tr.closest(".list-tools") ? null : tr.parentElement;
    var bar = tr.closest("table") && tr.closest("table").previousElementSibling;
    var tools = null;
    var node = tr.closest("table");
    while (node) {
      if (node.classList && node.classList.contains("list-tools")) { tools = node; break; }
      if (node.previousElementSibling && node.previousElementSibling.classList && node.previousElementSibling.classList.contains("list-tools")) {
        tools = node.previousElementSibling;
        break;
      }
      node = node.parentElement;
    }
    if (!tools) return;
    var key = tools.getAttribute("data-list-key");
    var id = tr.getAttribute("data-row-id");
    var recent = [];
    try { recent = JSON.parse(localStorage.getItem("sc_recent_" + key) || "[]"); } catch (err) {}
    recent = [String(id)].concat(recent.filter(function (item) { return item !== String(id); })).slice(0, 30);
    try { localStorage.setItem("sc_recent_" + key, JSON.stringify(recent)); } catch (err2) {}
  });
  document.addEventListener("click", function (e) {
    var th = e.target.closest ? e.target.closest("table.data th") : null;
    if (!th || e.target.closest("button, a, input")) return;
    var tableNode = th.closest("table");
    var body = tableNode.querySelector("tbody");
    if (!body) return;
    if (!tableNode._originalRows) tableNode._originalRows = Array.prototype.slice.call(body.querySelectorAll("tr"));
    var index = Array.prototype.indexOf.call(th.parentNode.children, th);
    var dir = tableNode._sortKey === index ? -(tableNode._sortDir || 1) : 1;
    tableNode._sortKey = index;
    tableNode._sortDir = dir;
    var rows = Array.prototype.slice.call(body.querySelectorAll("tr"));
    rows.sort(function (a, b) {
      var av = (a.children[index] && a.children[index].textContent || "").trim().toLowerCase();
      var bv = (b.children[index] && b.children[index].textContent || "").trim().toLowerCase();
      if (av < bv) return -1 * dir;
      if (av > bv) return 1 * dir;
      return 0;
    });
    rows.forEach(function (row) { body.appendChild(row); });
  });
  if (typeof SC.route === "function" && !SC._listRoute) {
    var listRoute = SC.route;
    SC.route = function () {
      var result = listRoute.apply(this, arguments);
      setTimeout(function () {
        document.querySelectorAll(".list-tools").forEach(function (bar) { SC.applyListView(bar); });
      }, 0);
      return result;
    };
    SC._listRoute = true;
  }

  SC.loadTableColumns();
})();
