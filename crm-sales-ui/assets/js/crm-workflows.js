(function () {
  if (typeof SC === "undefined") return;

  SC.crmIsManager = function () {
    var ctx = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.context) || {};
    var perms = (ctx.permissions || []).map(function (p) { return String(p).toLowerCase(); });
    if (perms.indexOf("sales.*") >= 0 || perms.indexOf("crm.*") >= 0 || perms.indexOf("leads.assign") >= 0 || perms.indexOf("*") >= 0) return true;
    if (ctx.is_admin) return true;
    var scope = String(ctx.access_scope || "").toLowerCase();
    return ["organisation", "company", "all", "admin"].indexOf(scope) >= 0;
  };

  function busy(el, on) {
    if (!el) return;
    el.disabled = !!on;
    if (on) el.setAttribute("data-busy", "1");
    else el.removeAttribute("data-busy");
  }

  function companyForm(a) {
    a = a || {};
    return '<div class="card"><div class="card-b">' +
      "<h3 class=\"card-h\" style=\"padding:0 0 10px\">Company details</h3>" +
      '<div class="form-grid">' +
      SC.field("Company Name", "name", a.name || "", true) +
      SC.field("Industry", "industry", a.industry || "") +
      SC.field("Website", "website", a.website || "") +
      SC.field("Company Email", "email", a.email || "") +
      SC.field("Phone", "phone", a.phone || "") +
      SC.field("Alternate Phone", "alt_phone", a.alt_phone || "") +
      SC.field("Address Line 1", "address_line1", a.address_line1 || a.billing_street || "") +
      SC.field("Address Line 2", "address_line2", a.address_line2 || "") +
      SC.field("City", "city", a.city || "") +
      SC.field("State", "state", a.state || "") +
      SC.field("Country", "country", a.country || "") +
      SC.field("Postal Code", "pincode", a.pincode || "") +
      SC.selectF("Company Type", "account_type", ["Prospect", "Customer", "Partner", "Vendor"], a.account_type || a.customer_type || "Prospect") +
      SC.field("Lead Source", "source", a.source || "") +
      SC.field("Description / Notes", "notes", a.description || a.notes || "") +
      "</div></div></div>";
  }

  SC.pages.crmAccounts = function () {
    var list = typeof SC.applyScope === "function" ? SC.applyScope(SC_DATA.crmAccounts || []) : (SC_DATA.crmAccounts || []);
    var q = (SC.state && SC.state.q) || "";
    var rows = list.filter(function (a) {
      if (!q) return true;
      var blob = [a.name, a.email, a.phone, a.city, a.industry].join(" ").toLowerCase();
      return blob.indexOf(q.toLowerCase()) >= 0;
    }).map(function (a) {
      var id = a.id || a.numeric_id;
      return { id: id, owner: a.owner || a.owner_name || "", created: a.created_at || a.created || "", cells: [
        '<a href="#crm/accounts/' + SC.esc(String(id)) + '"><strong>' + SC.esc(a.name) + "</strong></a>",
        SC.esc(a.industry || "—"),
        SC.esc(a.primary_contact || "—"),
        SC.esc(a.phone || "—"),
        SC.esc(a.email || "—"),
        SC.esc(a.website || "—"),
        SC.esc([a.city, a.state].filter(Boolean).join(", ") || "—"),
        SC.statusChip(a.status || "Active"),
        SC.esc(a.account_type || a.customer_type || "Prospect"),
        SC.esc(a.owner || a.owner_user_id || "—"),
        String(a.open_opps || 0),
        SC.inr(a.pipeline_value || 0),
        SC.esc(a.last_activity_at || "—"),
        SC.esc(a.next_follow_up || "—"),
        SC.esc(a.created_at || ""),
        '<a class="btn btn-sm" href="#crm/accounts/' + SC.esc(String(id)) + '">View</a> ' +
        '<a class="btn btn-sm" href="#crm/accounts/' + SC.esc(String(id)) + '?tab=overview&edit=1">Edit</a> ' +
        '<a class="btn btn-sm" href="#crm/customer-360?account=' + SC.esc(String(id)) + '">360°</a>'
      ]};
    });
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/accounts", label: "Accounts" }]) +
      SC.pageHead("Accounts", "Companies and customer accounts in CRM. Sales customers stay a separate record until a deal is won.",
        '<a class="btn btn-primary btn-sm" href="#crm/accounts/new">New</a>') +
      (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
      '<div class="toolbar"><input class="input" data-list-q placeholder="Search accounts…" value="' + SC.esc(q) + '" style="min-width:220px"></div>' +
      (rows.length
        ? SC.table(["Company Name", "Industry", "Primary Contact", "Phone", "Email", "Website", "Location", "Status", "Type", "Assigned Salesperson", "Open Opportunities", "Pipeline Value", "Last Activity", "Next Follow-up", "Created", "Actions"], rows, {
            table: "crm.accounts",
            keys: ["company", "industry", "contact", "phone", "email", "website", "location", "status", "type", "owner", "opportunities", "revenue", "last_activity", "next_follow_up", "created", "actions"]
          })
        : '<div class="card"><div class="card-b page-sub">No accounts yet. <a href="#crm/accounts/new">New</a></div></div>');
  };

  SC.pages.crmAccountNew = function () {
    return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/new", label: "New" }]) +
      SC.pageHead("New account", "Creates a CRM account — not a Sales customer.") +
      companyForm({}) +
      '<div class="form-actions"><a class="btn" href="#crm/accounts">Cancel</a> ' +
      '<button class="btn btn-primary" data-action="save-crm-company">Save</button></div>';
  };

  function companySalesperson(a, dossier) {
    var asg = (dossier && dossier.assignment) || (a && a.assignment) || {};
    var name = String(asg.salesperson_name || (a && a.owner) || "").trim();
    if (name && !/^user\s*#/i.test(name) && !/^\d+$/.test(name)) return name;
    return "Unassigned";
  }

  function loadCompanyRecord(id) {
    SC.state = SC.state || {};
    var key = String(id);
    if (SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && SC.state._acctLoading !== key) {
      var current = (SC_DATA.crmAccounts || []).find(function (x) { return String(x.id) === key || String(x.numeric_id) === key; });
      if (!current || !current._detail) {
        SC.state._acctLoading = key;
        SC.crmApi("accounts/" + encodeURIComponent(id)).then(function (row) {
          SC.state._acctLoading = null;
          row._detail = true;
          SC.upsertItem("crmAccounts", row);
          SC.route();
        }).catch(function () { SC.state._acctLoading = null; });
      }
    }
    SC.state.accountDossier = SC.state.accountDossier || {};
    if (SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && !SC.state.accountDossier[key] && SC.state._acctDossierLoading !== key) {
      SC.state._acctDossierLoading = key;
      SC.crmApi("customer-360/" + encodeURIComponent(id)).then(function (data) {
        SC.state._acctDossierLoading = null;
        SC.state.accountDossier[key] = data || { _empty: true };
        SC.route();
      }).catch(function () {
        SC.state._acctDossierLoading = null;
        SC.state.accountDossier[key] = { _empty: true };
        SC.route();
      });
    }
  }

  SC.pages.crmAccountDetail = function (id) {
    var a = (SC_DATA.crmAccounts || []).find(function (x) { return String(x.id) === String(id) || String(x.numeric_id) === String(id); });
    loadCompanyRecord(id);
    var dossier = (SC.state && SC.state.accountDossier && SC.state.accountDossier[String(id)]) || null;
    if (!a) return SC.empty("Loading account…");
    var h = SC.parseHash();
    var tab = (h.q && h.q.tab) || "overview";
    var editing = h.q && h.q.edit === "1";
    var tabs = {
      overview: "Overview", contacts: "Contacts", opportunities: "Opportunities",
      activities: "Activities / Follow-ups", timeline: "Timeline", customer360: "Customer 360"
    };
    var sum = (dossier && dossier.summary) || {};
    var contacts = (a._detail && a.contacts) || (dossier && dossier.contacts) || [];
    var opps = (dossier && dossier.opportunities && dossier.opportunities.length) ? dossier.opportunities : ((a._detail && a.opportunities) || []);
    var handoffs = (dossier && dossier.handoffs) || [];
    var followups = (dossier && dossier.followups) || [];
    var timeline = (dossier && dossier.timeline) || [];
    var waiting = (!a._detail || !dossier) ? '<p class="page-sub">Loading this company record…</p>' : "";
    var body = "";
    if (tab === "overview") {
      body = editing
        ? (companyForm(a) + '<div class="form-actions"><button class="btn btn-primary" data-action="save-crm-company" data-id="' + SC.esc(String(a.id)) + '">Save changes</button></div>')
        : (waiting + '<div class="kv">' +
          "<dt>Industry</dt><dd>" + SC.esc(a.industry || "—") + "</dd>" +
          "<dt>Type</dt><dd>" + SC.esc(a.account_type || a.customer_type || "Prospect") + "</dd>" +
          "<dt>Status</dt><dd>" + SC.statusChip(a.status || "Active") + "</dd>" +
          "<dt>Phone / Email</dt><dd>" + SC.esc(a.phone || "—") + " · " + SC.esc(a.email || "—") + "</dd>" +
          "<dt>Website</dt><dd>" + SC.esc(a.website || "—") + "</dd>" +
          "<dt>Location</dt><dd>" + SC.esc([a.city, a.state, a.country].filter(Boolean).join(", ") || "—") + "</dd>" +
          "<dt>Primary contact</dt><dd>" + SC.esc(a.primary_contact || (contacts[0] && contacts[0].name) || "—") + "</dd>" +
          "<dt>Assigned salesperson</dt><dd>" + SC.esc(companySalesperson(a, dossier)) + "</dd>" +
          "<dt>Open pipeline</dt><dd>" + SC.inr(a.pipeline_value || 0) + " · " + String(sum.open_opps != null ? sum.open_opps : (a.open_opps || 0)) + " open</dd>" +
          "<dt>Won</dt><dd>" + String(sum.won_opps || 0) + " · " + SC.inr(sum.won_value || 0) + "</dd>" +
          "</div>");
    } else if (tab === "contacts") {
      body = waiting || (contacts.length
        ? SC.table(["Contact", "Phone", "Email"], contacts.map(function (c) {
            var label = SC.esc(c.name || "Contact");
            var link = c.id ? ('<a href="#crm/contacts/' + encodeURIComponent(c.id) + '">' + label + "</a>") : label;
            return { cells: [link, SC.esc(c.phone || c.mobile || ""), SC.esc(c.email || "")] };
          }))
        : '<p class="page-sub">No contacts linked.</p>');
      body += '<div class="form-grid" style="margin-top:12px">' +
        SC.field("Name", "contact_name", "", true) + SC.field("Phone", "contact_phone", "") + SC.field("Email", "contact_email", "") +
        '</div><button class="btn btn-primary btn-sm" data-action="save-crm-contact" data-id="' + SC.esc(String(a.id)) + '">Add Contact</button>';
    } else if (tab === "opportunities") {
      body = waiting || ((opps.length
        ? SC.table(["Opportunity", "Stage", "Value", "Handoff"], opps.map(function (o) {
            var ref = o.id || o.opp_no || o.numeric_id;
            var value = o.offer || o.won_value || o.expected_value || o.amount || 0;
            return { cells: [
              '<a href="#crm/opportunities/' + encodeURIComponent(ref) + '">' + SC.esc(o.name || ref) + "</a>",
              SC.statusChip(o.stage || o.status),
              SC.inr(value),
              o.handoff ? SC.statusChip(o.handoff.status) : "—"
            ]};
          }))
        : '<p class="page-sub">No opportunities yet.</p>') +
        (handoffs.length
          ? '<h3 style="margin-top:16px">Sales handoffs</h3>' + SC.table(["Handoff", "Status", "Value", "Sales"], handoffs.map(function (hh) {
              return { cells: [
                SC.esc(hh.handoff_no || String(hh.id)),
                SC.statusChip(hh.status),
                SC.inr(hh.final_value || 0),
                hh.open_in_sales ? '<a class="btn btn-sm" href="' + SC.esc(hh.open_in_sales) + '">Open in Sales</a>' : SC.esc(hh.sales_record_ref || "—")
              ]};
            }))
          : "") +
        '<p style="margin-top:10px"><a class="btn btn-sm" href="#crm/opportunities">Add Opportunity</a></p>');
    } else if (tab === "activities") {
      body = '<button class="btn btn-sm" data-action="follow-up" data-id="' + SC.esc(String(a.id)) + '" data-related-type="account">Add Follow-up</button>' +
        (waiting || (followups.length
          ? '<div style="margin-top:12px">' + SC.table(["Subject", "Related", "Due", "Status", "Following up"], followups.map(function (f) {
              return { cells: [
                SC.esc(f.subject || "Follow-up"),
                SC.esc(f.related_label || f.related_entity_type || "—"),
                SC.esc(f.due_at || f.when || "—"),
                SC.statusChip(f.display_status || f.status || "Scheduled"),
                SC.esc(f.follower || "Unassigned")
              ]};
            })) + "</div>"
          : '<p class="page-sub" style="margin-top:10px">No follow-ups for this company yet.</p>'));
    } else if (tab === "timeline") {
      body = waiting || (typeof SC.renderJourneyTimeline === "function"
        ? SC.renderJourneyTimeline(timeline)
        : '<p class="page-sub">No timeline events yet.</p>');
    } else {
      location.hash = "#crm/customer-360?account=" + encodeURIComponent(a.id);
      body = "";
    }
    return SC.crumbs([{ href: "#crm/accounts", label: "Accounts" }, { href: "#crm/accounts/" + id, label: a.name }]) +
      SC.pageHead(a.name, (a.account_no || a.id) + " · Company") +
      '<div class="lead-actions" style="margin-bottom:12px">' +
        '<a class="btn btn-sm" href="#crm/accounts/' + SC.esc(String(id)) + '?tab=overview&edit=1">Edit</a>' +
        '<a class="btn btn-sm" href="#crm/customer-360?account=' + SC.esc(String(id)) + '">Open Customer 360</a>' +
        '<button class="btn btn-sm" data-action="follow-up" data-id="' + SC.esc(String(id)) + '" data-related-type="account">Add Follow-up</button>' +
      "</div>" +
      '<div class="tabs">' + Object.keys(tabs).map(function (t) {
        var href = t === "customer360" ? ("#crm/customer-360?account=" + encodeURIComponent(id)) : ("#crm/accounts/" + id + "?tab=" + t);
        return '<a class="tab' + (tab === t ? " active" : "") + '" href="' + href + '">' + tabs[t] + "</a>";
      }).join("") + "</div><div class=\"card\"><div class=\"card-b\">" + body + "</div></div>";
  };

  var origLeadDetail = SC.pages.crmLeadDetail;
  SC.pages.crmLeadDetail = function (id) {
    var html = origLeadDetail ? origLeadDetail(id) : "";
    var l = SC.crmLeadById(id);
    if (!l || !html) return html;
    var h = SC.parseHash();
    var tab = (h.q && h.q.tab) || "overview";
    if (l.is_available !== false && !l.contacted_by) {
      html = html.replace(
        '<div class="lead-actions">',
        '<div class="lead-actions"><button class="btn btn-sm btn-primary" data-action="contact-crm-lead" data-id="' + SC.esc(String(l.id)) + '">Contact this Lead</button>'
      );
    } else if (l.contacted_by_name) {
      html = html.replace(
        '<div class="page-sub">Company:',
        '<div class="page-sub">Contacted by <strong>' + SC.esc(l.contacted_by_name) + "</strong>" +
          (l.contacted_at ? (" · " + SC.esc(l.contacted_at)) : "") + "<br>Company:"
      );
    }
    if (tab === "requirements" && html.indexOf("Requirements") < 0 && typeof SC.pages.crmLeadRequirementsCard === "function") {
      html += SC.pages.crmLeadRequirementsCard(l);
    }
    return html;
  };

  var origDash = SC.pages.crmDashboard;
  SC.pages.crmDashboard = function () {
    var html = origDash ? origDash() : "";
    var ws = (SC.state && SC.state.crmDashboard && SC.state.crmDashboard.workspace) || SC.state.crmWorkspace || null;
    if (!ws && SC.crmApi && !(SC.useMockJourney && SC.useMockJourney()) && !(SC.state && SC.state._wsLoading)) {
      SC.state = SC.state || {};
      SC.state._wsLoading = true;
      SC.crmApi("users/workspace").then(function (data) {
        SC.state._wsLoading = false;
        SC.state.crmWorkspace = data;
        SC.route();
      }).catch(function () { SC.state._wsLoading = false; });
    }
    if (!ws || ws.is_manager) return html;
    var mine = ws.my_performance || {};
    var metrics = mine.metrics || {};
    var fu = ws.followups || {};
    var extra = '<div class="card" style="margin-top:14px"><div class="card-h">My work today</div><div class="card-b">';
    extra += '<div class="grid g-4" style="margin-bottom:12px">' +
      SC.kpi("Available Leads", String(ws.available_leads || 0), "#crm/leads") +
      SC.kpi("My Leads", String(ws.my_leads || 0), "#crm/leads") +
      SC.kpi("Today's Follow-ups", String(fu.today || 0), "#crm/activities") +
      SC.kpi("Overdue Follow-ups", String(fu.overdue || 0), "#crm/activities") +
      "</div>";
    function metricCard(label, m) {
      m = m || {};
      return "<div><strong>" + SC.esc(label) + "</strong><div>" +
        SC.esc(String(m.actual != null ? m.actual : 0)) + " / " + SC.esc(String(m.target || 0)) +
        " · " + SC.esc(String(m.progress_pct || 0)) + "% · " + SC.esc(m.status || "") + "</div></div>";
    }
    extra += '<div class="grid g-3">' +
      metricCard("Lead Contacts", metrics.lead_contacts) +
      metricCard("Follow-ups", metrics.followups) +
      metricCard("Revenue", metrics.revenue) +
      "</div>";
    if ((ws.assigned_customers || []).length) {
        extra += '<h4 style="margin-top:16px">Customer Assigned by Manager</h4>' +
        SC.table(["Customer", "Assigned by", "Assigned", "Open"], ws.assigned_customers.map(function (c) {
          return { cells: [
            '<a href="#crm/customer-360?account=' + c.account_id + '">' + SC.esc(c.account_name || ("#" + c.account_id)) + "</a>",
            SC.esc(c.assigned_by_name || "Manager"),
            SC.esc(c.assigned_at || ""),
            '<a class="btn btn-sm" href="#crm/customer-360?account=' + c.account_id + '">Open Customer 360</a>'
          ]};
        }));
    }
    extra += "</div></div>";
    return html + extra;
  };

  function followUpRelated(a) {
    var label = a.related_label || ((a.related_entity_type || "Record") + (a.related_entity_id ? (" #" + a.related_entity_id) : ""));
    var type = String(a.related_entity_type || "").toLowerCase();
    var id = a.related_entity_id;
    var href = "";
    if ((type === "lead" || type === "sales_lead") && id) href = "#crm/leads/" + id;
    else if ((type === "account" || type === "customer" || type === "company") && id) href = "#crm/accounts/" + id;
    else if ((type === "deal" || type === "opportunity" || type === "sales_deal") && id) href = "#sales/opportunities/" + id;
    else if (type === "crm_opportunity" && id) href = "#crm/opportunities/" + id;
    return href ? ('<a href="' + href + '">' + SC.esc(label) + "</a>") : SC.esc(label);
  }

  function followUpRows(items) {
    items = items || [];
    if (!items.length) return '<div class="card"><div class="card-b page-sub">None</div></div>';
    return SC.table(["Subject", "Lead", "Due", "Status", "Following up", "Actions"], items.map(function (a) {
      var aid = a.numeric_id || a.id;
      var done = /completed|cancelled/i.test(String(a.status || ""));
      var follower = a.follower || "Unassigned";
      return { cells: [
        SC.esc(a.subject || a.type || "Follow-up"),
        followUpRelated(a),
        SC.esc(a.due_at || a.when || "—"),
        SC.statusChip(a.display_status || a.status || "Scheduled"),
        SC.esc(follower),
        done ? "—" : (
          '<button class="btn btn-sm" data-action="open-complete-followup" data-id="' + SC.esc(String(aid)) + '">Complete</button> ' +
          '<button class="btn btn-sm" data-action="open-reschedule-followup" data-id="' + SC.esc(String(aid)) + '">Reschedule</button>'
        )
      ]};
    }));
  }

  function activityFilterHref(bucket, owner) {
    var parts = [];
    if (bucket && bucket !== "all") parts.push("bucket=" + encodeURIComponent(bucket));
    if (owner) parts.push("owner=" + encodeURIComponent(owner));
    return "#crm/activities" + (parts.length ? "?" + parts.join("&") : "");
  }

  if (!SC._fuFilterBound) {
    SC._fuFilterBound = true;
    document.body.addEventListener("change", function (e) {
      if (!e.target || e.target.id !== "fuFollower") return;
      var q = (typeof SC.parseHash === "function" ? SC.parseHash().q : {}) || {};
      location.hash = activityFilterHref(q.bucket || "all", e.target.value || "");
    });
  }

  SC.pages.crmActivities = function () {
    var buckets = SC.state && SC.state.crmFollowups;
    if (!buckets && SC.crmApi && !(SC.state && SC.state._fuLoading)) {
      SC.state = SC.state || {};
      SC.state._fuLoading = true;
      SC.crmApi("follow-ups").then(function (data) {
        SC.state._fuLoading = false;
        SC.state.crmFollowups = data;
        SC.route();
      }).catch(function (err) {
        SC.state._fuLoading = false;
        SC.state.crmFollowupsError = (err && err.message) || "Unable to load follow-ups";
        SC.route();
      });
      return SC.pageHead("Activities / Follow-ups", "Today, overdue, upcoming and completed") +
        '<div class="card"><div class="card-b page-sub">Loading follow-ups…</div></div>';
    }
    if (SC.state && SC.state.crmFollowupsError) {
      return SC.pageHead("Activities / Follow-ups", "") +
        '<div class="card"><div class="card-b" style="color:var(--danger)">' + SC.esc(SC.state.crmFollowupsError) + "</div></div>";
    }
    var items = (buckets && buckets.items) ? buckets.items : buckets;
    items = items || {};
    if (typeof SC.applyScope === "function") {
      ["today", "overdue", "upcoming", "completed", "completed_today"].forEach(function (key) {
        if (items[key]) items[key] = SC.applyScope(items[key]);
      });
    }
    var q = (typeof SC.parseHash === "function" ? SC.parseHash().q : {}) || {};
    var bucket = q.bucket || "all";
    if (bucket === "completed_today") bucket = "completed";
    var owner = q.owner || "";
    function pool(list) {
      list = list || [];
      if (!owner) return list;
      return list.filter(function (a) {
        var id = String(a.follower_user_id || "0");
        if (owner === "unassigned") return id === "0";
        return id === String(owner);
      });
    }
    var groups = {
      today: pool(items.today),
      overdue: pool(items.overdue),
      upcoming: pool(items.upcoming),
      completed: pool(items.completed || items.completed_today)
    };
    var people = {};
    ["today", "overdue", "upcoming", "completed"].forEach(function (key) {
      (items[key] || (key === "completed" ? items.completed_today : []) || []).forEach(function (a) {
        var id = String(a.follower_user_id || "");
        if (!id || id === "0") return;
        if (a.follower && a.follower !== "Unassigned") people[id] = a.follower;
      });
    });
    var filters = [["all", "All"], ["today", "Today"], ["overdue", "Overdue"], ["upcoming", "Upcoming"], ["completed", "Completed"]];
    var bar = '<div class="card" style="margin-bottom:14px"><div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">' +
      filters.map(function (f) {
        var count = f[0] === "all"
          ? (groups.today.length + groups.overdue.length + groups.upcoming.length + groups.completed.length)
          : groups[f[0]].length;
        var active = bucket === f[0];
        return '<a class="btn btn-sm' + (active ? " btn-primary" : "") + '" href="' + activityFilterHref(f[0], owner) + '">' + f[1] + " (" + count + ")</a>";
      }).join("") +
      '<select class="select" id="fuFollower" style="margin-left:auto;min-width:180px"><option value="">Everyone following up</option>' +
      Object.keys(people).map(function (id) {
        return '<option value="' + SC.esc(id) + '"' + (String(owner) === String(id) ? " selected" : "") + ">" + SC.esc(people[id]) + "</option>";
      }).join("") +
      "</select></div></div>";
    var shown = bucket === "all"
      ? groups.overdue.concat(groups.today, groups.upcoming, groups.completed)
      : (groups[bucket] || []);
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/activities", label: "Activities" }]) +
      SC.pageHead("Activities / Follow-ups", "Filter by overdue, upcoming and completed. Each row shows who is following that lead.",
        '<button class="btn btn-primary btn-sm" data-action="follow-up">Add Follow-up</button>') +
      (typeof SC.filtersBar === "function" ? SC.filtersBar() : "") +
      bar + followUpRows(shown);
  };

  SC.pages.crmUsers = function () {
    var data = (SC.state && SC.state.crmUsers) || null;
    if (!data && SC.crmApi && !(SC.state && SC.state._usersLoading)) {
      SC.state = SC.state || {};
      SC.state._usersLoading = true;
      SC.crmApi("users").then(function (res) {
        SC.state._usersLoading = false;
        SC.state.crmUsers = res;
        SC.route();
      }).catch(function (err) {
        SC.state._usersLoading = false;
        SC.state.crmUsersError = (err && err.message) || "Unable to load users";
        SC.route();
      });
      return SC.pageHead("Users", "Sales employee performance and customer assignment") +
        '<div class="card"><div class="card-b page-sub">Loading users…</div></div>';
    }
    if (SC.state && SC.state.crmUsersError) {
      return SC.pageHead("Users", "") + '<div class="card"><div class="card-b" style="color:var(--danger)">' + SC.esc(SC.state.crmUsersError) + "</div></div>";
    }
    var items = (data && data.items) || [];
    return SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/users", label: "Users" }]) +
      SC.pageHead("Users", "Administration · salesperson targets, customers and performance") +
      (items.length
        ? SC.table(["Employee", "Contacts today", "Follow-ups today", "Revenue", "Assigned Customers", "Active Leads", "Overdue", "Pipeline", "Status"], items.map(function (u) {
            var m = u.metrics || {};
            return { cells: [
              '<a href="#crm/users/' + u.user_id + '"><strong>' + SC.esc(u.name || ("User #" + u.user_id)) + "</strong></a>",
              m.lead_contacts ? (m.lead_contacts.actual + " / " + m.lead_contacts.target) : "—",
              m.followups ? (m.followups.actual + " / " + m.followups.target) : "—",
              m.revenue ? (SC.inr(m.revenue.actual) + " / " + SC.inr(m.revenue.target)) : "—",
              String(u.assigned_customers || 0),
              String(u.active_leads || 0),
              String(u.overdue_followups || 0),
              SC.inr(u.pipeline_value || 0),
              SC.esc(u.status || "")
            ]};
          }))
        : '<div class="card"><div class="card-b page-sub">No salespeople found yet. They appear after CRM activity.</div></div>');
  };

  SC.pages.crmUserDetail = function (id) {
    var data = (SC.state && SC.state.crmUserDetail && String(SC.state.crmUserDetail.user_id) === String(id))
      ? SC.state.crmUserDetail : null;
    if (!data && SC.crmApi && !(SC.state && SC.state._userDLoading === String(id))) {
      SC.state = SC.state || {};
      SC.state._userDLoading = String(id);
      SC.crmApi("users/" + encodeURIComponent(id)).then(function (res) {
        SC.state._userDLoading = null;
        SC.state.crmUserDetail = res;
        SC.route();
      }).catch(function () { SC.state._userDLoading = null; });
      return SC.empty("Loading employee…");
    }
    if (!data) return SC.empty("User not found");
    var t = data.targets || {};
    var m = data.metrics || {};
    var customers = data.customers || [];
    var accounts = SC_DATA.crmAccounts || [];
    var related = data.related || {};
    var leadRows = related.leads || [];
    var oppRows = related.opportunities || [];
    return SC.crumbs([{ href: "#crm/users", label: "Users" }, { href: "#crm/users/" + id, label: data.name || id }]) +
      SC.pageHead(data.name || ("User #" + id), (data.role || "Salesperson") + (data.email ? " · " + data.email : "") + " · records owned by this person") +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">Leads</div><div class="card-b">' +
        (leadRows.length
          ? SC.table(["Lead", "Company", "Status"], leadRows.map(function (l) {
              var href = (l.origin === "sales") ? "#sales/inquiries/" + l.id : "#crm/leads/" + l.id;
              return { cells: [
                '<a href="' + href + '">' + SC.esc(l.lead_no || l.name || ("#" + l.id)) + "</a>",
                SC.esc(l.company || l.name || "—"),
                SC.esc(l.status || "—")
              ]};
            }))
          : '<p class="page-sub">No leads are owned by this salesperson.</p>') +
      "</div></div>" +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">Opportunities</div><div class="card-b">' +
        (oppRows.length
          ? SC.table(["Opportunity", "Status", "Value"], oppRows.map(function (o) {
              return { cells: [
                '<a href="#crm/opportunities/' + o.id + '">' + SC.esc(o.name || ("#" + o.id)) + "</a>",
                SC.esc(o.status || "—"),
                SC.inr(o.value || 0)
              ]};
            }))
          : '<p class="page-sub">No opportunities are owned by this salesperson.</p>') +
      "</div></div>" +
      '<div class="grid g-3" style="margin-bottom:12px">' +
        SC.kpi("Lead Contacts", (m.lead_contacts ? m.lead_contacts.actual + " / " + m.lead_contacts.target : "0")) +
        SC.kpi("Follow-ups", (m.followups ? m.followups.actual + " / " + m.followups.target : "0")) +
        SC.kpi("Revenue", m.revenue ? (SC.inr(m.revenue.actual) + " / " + SC.inr(m.revenue.target)) : "—") +
      "</div>" +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">Daily targets</div><div class="card-b"><div class="form-grid">' +
        SC.field("Daily Lead Contact Target", "lead_contact_target", String(t.lead_contact_target || 0)) +
        SC.field("Daily Follow-up Completion Target", "followup_completion_target", String(t.followup_completion_target || 0)) +
        SC.field("Daily Revenue Target", "revenue_target", String(t.revenue_target || 0)) +
      '</div><button class="btn btn-primary" data-action="save-crm-targets" data-id="' + SC.esc(String(id)) + '">Save targets</button></div></div>' +
      '<div class="card" style="margin-bottom:12px"><div class="card-h">Assigned customers</div><div class="card-b">' +
        (customers.length
          ? SC.table(["Customer", "Assigned", "Notes"], customers.map(function (c) {
              return { cells: [
                '<a href="#crm/customer-360?account=' + c.account_id + '">' + SC.esc(c.account_name || ("#" + c.account_id)) + "</a>",
                SC.esc(c.assigned_at || ""),
                SC.esc(c.notes || "")
              ]};
            }))
          : '<p class="page-sub">No customers assigned.</p>') +
        '<div class="form-grid" style="margin-top:12px">' +
          '<label>Assign Customer<select class="select" id="assignAccount">' +
            '<option value="">Select company</option>' +
            accounts.map(function (a) {
              return '<option value="' + SC.esc(String(a.id || a.numeric_id)) + '">' + SC.esc(a.name) + "</option>";
            }).join("") +
          "</select></label>" +
          SC.field("Assignment notes", "assign_notes", "") +
        '</div><button class="btn btn-primary" data-action="assign-crm-customer" data-id="' + SC.esc(String(id)) + '">Assign Customer</button>' +
      "</div></div>" +
      ((data.assignment_history || []).length
        ? '<div class="card"><div class="card-h">Customer assignment history</div><div class="card-b">' +
          SC.table(["Customer", "Salesperson", "Previous", "By", "When", "Status"], data.assignment_history.map(function (h) {
            return { cells: [
              String(h.account_id || ""),
              SC.esc(h.salesperson_name || String(h.salesperson_user_id || "")),
              SC.esc(h.previous_salesperson_name || "—"),
              SC.esc(h.assigned_by_name || ""),
              SC.esc(h.assigned_at || ""),
              SC.esc(h.status || "")
            ]};
          })) + "</div></div>"
        : "");
  };

  var orig360 = SC.pages.crmCustomer360;
  SC.pages.crmCustomer360 = function () {
    var html = orig360 ? orig360() : "";
    var live = SC.state && SC.state.customer360;
    if (!live || !html) return html;
      var asg = live.assignment || {};
    if (asg.salesperson_user_id || asg.salesperson_name) {
      var block = '<div class="card" style="margin-bottom:12px"><div class="card-h">Customer assignment</div><div class="card-b"><div class="kv">' +
        "<dt>Assigned salesperson</dt><dd>" + SC.esc(asg.salesperson_name || String(asg.salesperson_user_id || "—")) + "</dd>" +
        "<dt>Assigned by</dt><dd>" + SC.esc(asg.assigned_by_name || String(asg.assigned_by || "—")) + "</dd>" +
        "<dt>Assigned date</dt><dd>" + SC.esc(asg.assigned_at || "—") + "</dd></div></div></div>";
      html = html.replace('<div class="grid g-4"', block + '<div class="grid g-4"');
    }
    if ((live.assignment_history || []).length) {
      html += '<div class="card" style="margin-top:12px"><div class="card-h">Assignment history</div><div class="card-b">' +
        SC.table(["Salesperson", "Previous", "Status", "By", "When"], live.assignment_history.map(function (h) {
          return { cells: [
            SC.esc(h.salesperson_name || String(h.salesperson_user_id || "")),
            SC.esc(h.previous_salesperson_name || String(h.previous_salesperson_user_id || "—")),
            h.status === "active" ? "Current" : (h.ended_at || "Ended"),
            SC.esc(h.assigned_by_name || String(h.assigned_by || "")),
            SC.esc(h.assigned_at || "")
          ]};
        })) + "</div></div>";
    }
    return html;
  };

  SC.crmWorkflowActions = {
    "follow-up": function (el) {
      var id = el && el.getAttribute("data-id");
      var rel = (el && el.getAttribute("data-related-type")) || "";
      SC.openActivityModal("follow_up", id, rel);
    },
    "open-complete-followup": function (el) {
      var id = el && el.getAttribute("data-id");
      if (!id) return;
      SC.modal("Complete follow-up",
        SC.field("Outcome", "fu_outcome", "") +
        SC.field("Customer response", "fu_response", "") +
        SC.field("Objection", "fu_objection", "") +
        SC.field("Next action", "fu_next_action", "") +
        '<div class="field full"><label>Notes</label><textarea class="textarea" id="fu_notes"></textarea></div>' +
        '<label style="display:flex;gap:8px;align-items:center;margin-top:10px"><input type="checkbox" id="fu_schedule_next"> Schedule another follow-up?</label>' +
        SC.field("Next date", "fu_next_date", "") +
        SC.field("Next time", "fu_next_time", "09:00"),
        '<button class="btn" data-close-modal>Cancel</button>' +
        '<button class="btn btn-primary" data-action="complete-crm-followup" data-id="' + SC.esc(String(id)) + '">Save</button>'
      );
    },
    "open-reschedule-followup": function (el) {
      var id = el && el.getAttribute("data-id");
      if (!id) return;
      SC.modal("Reschedule follow-up",
        '<div class="field"><label class="req">New date</label><input class="input" type="date" id="rs_date"></div>' +
        '<div class="field"><label class="req">New time</label><input class="input" type="time" id="rs_time" value="09:00"></div>' +
        '<div class="field full"><label>Notes</label><textarea class="textarea" id="rs_notes"></textarea></div>',
        '<button class="btn" data-close-modal>Cancel</button>' +
        '<button class="btn btn-primary" data-action="reschedule-crm-followup" data-id="' + SC.esc(String(id)) + '">Save</button>'
      );
    },
    "reschedule-crm-followup": function (el) {
      var id = el && el.getAttribute("data-id");
      var date = SC.inputVal("rs_date");
      if (!date) { SC.toast("New date is required", true); return; }
      SC.crmApi("activities/" + encodeURIComponent(id) + "/reschedule", {
        method: "POST",
        body: { followup_date: date, followup_time: SC.inputVal("rs_time") || "09:00", notes: SC.inputVal("rs_notes") }
      }).then(function () {
        SC.closeModal && SC.closeModal();
        SC.state.crmFollowups = null;
        SC.toast("Follow-up rescheduled");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to reschedule", true); });
    },
    "contact-crm-lead": function (el) {
      if (el && el.getAttribute("data-busy")) return;
      var id = el && el.getAttribute("data-id");
      if (!id) return;
      busy(el, true);
      SC.crmApi("leads/" + encodeURIComponent(id) + "/contact", { method: "POST", body: {} }).then(function (row) {
        busy(el, false);
        SC.upsertItem("crmLeads", row);
        SC.invalidateList && SC.invalidateList("crmLeads");
        SC.toast("Lead contacted");
        SC.route();
      }).catch(function (err) {
        busy(el, false);
        SC.toast((err && err.message) || "This lead is already being handled by another salesperson.", true);
      });
    },
    "save-crm-company": function (el) {
      if (el && el.getAttribute("data-busy")) return;
      var name = SC.inputVal("name");
      if (!name) { SC.toast("Company name is required", true); return; }
      var id = el && el.getAttribute("data-id");
      var body = {
        name: name,
        industry: SC.inputVal("industry"),
        website: SC.inputVal("website"),
        email: SC.inputVal("email"),
        phone: SC.inputVal("phone"),
        alt_phone: SC.inputVal("alt_phone"),
        address_line1: SC.inputVal("address_line1"),
        address_line2: SC.inputVal("address_line2"),
        city: SC.inputVal("city"),
        state: SC.inputVal("state"),
        country: SC.inputVal("country"),
        pincode: SC.inputVal("pincode"),
        account_type: SC.inputVal("account_type") || "Prospect",
        source: SC.inputVal("source"),
        notes: SC.inputVal("notes"),
        force: !!(SC.state && SC.state._forceCompany)
      };
      busy(el, true);
      var path = id ? ("accounts/" + encodeURIComponent(id)) : "accounts";
      SC.crmApi(path, { method: "POST", body: body }).then(function (res) {
        busy(el, false);
        SC.state._forceCompany = false;
        var item = (res && res.item) ? res.item : res;
        SC.upsertItem("crmAccounts", item);
        SC.invalidateList && SC.invalidateList("crmAccounts");
        SC.toast(id ? "Company updated" : "Company created");
        location.hash = "#crm/accounts/" + encodeURIComponent(item.id || item.numeric_id || id || "");
      }).catch(function (err) {
        busy(el, false);
        var data = (err && err.data) || {};
        if (data.duplicate && !data.blocked) {
          if (window.confirm((err.message || "Possible duplicate.") + "\n\nCreate anyway?")) {
            SC.state._forceCompany = true;
            SC.crmWorkflowActions["save-crm-company"](el);
          }
          return;
        }
        SC.toast((err && err.message) || "Unable to save company", true);
      });
    },
    "save-crm-contact": function (el) {
      var accountId = el && el.getAttribute("data-id");
      var name = SC.inputVal("contact_name");
      if (!name) { SC.toast("Contact name is required", true); return; }
      SC.crmApi("contacts", { method: "POST", body: {
        name: name,
        phone: SC.inputVal("contact_phone"),
        email: SC.inputVal("contact_email"),
        account_id: Number(accountId)
      }}).then(function () {
        SC.toast("Contact added");
        SC.state._acctLoading = null;
        location.hash = "#crm/accounts/" + encodeURIComponent(accountId) + "?tab=contacts";
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to add contact", true); });
    },
    "assign-crm-customer": function (el) {
      var userId = el && el.getAttribute("data-id");
      var sel = document.getElementById("assignAccount");
      var accountId = sel ? sel.value : "";
      if (!accountId) { SC.toast("Select a customer / company", true); return; }
      SC.crmApi("users/" + encodeURIComponent(userId) + "/assign-customer", {
        method: "POST",
        body: { account_id: Number(accountId), notes: SC.inputVal("assign_notes") }
      }).then(function () {
        SC.toast("Customer assigned");
        SC.state.crmUserDetail = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to assign customer", true); });
    },
    "save-crm-targets": function (el) {
      var userId = el && el.getAttribute("data-id");
      SC.crmApi("users/" + encodeURIComponent(userId) + "/targets", {
        method: "POST",
        body: {
          lead_contact_target: Number(SC.inputVal("lead_contact_target") || 0),
          followup_completion_target: Number(SC.inputVal("followup_completion_target") || 0),
          revenue_target: Number(SC.inputVal("revenue_target") || 0)
        }
      }).then(function (row) {
        SC.state.crmUserDetail = row;
        SC.toast("Targets saved");
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to save targets", true); });
    },
    "complete-crm-followup": function (el) {
      var id = el && el.getAttribute("data-id");
      SC.crmApi("activities/" + encodeURIComponent(id) + "/complete", {
        method: "POST",
        body: {
          outcome: SC.inputVal("fu_outcome"),
          customer_response: SC.inputVal("fu_response"),
          objection: SC.inputVal("fu_objection"),
          notes: SC.inputVal("fu_notes"),
          next_action: SC.inputVal("fu_next_action"),
          schedule_next: !!(document.getElementById("fu_schedule_next") && document.getElementById("fu_schedule_next").checked),
          next_date: SC.inputVal("fu_next_date"),
          next_time: SC.inputVal("fu_next_time")
        }
      }).then(function () {
        SC.closeModal && SC.closeModal();
        SC.toast("Follow-up completed");
        SC.state.crmFollowups = null;
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Unable to complete follow-up", true); });
    }
  };

  if (typeof SC.handleAction === "function") {
    var origHandle = SC.handleAction;
    SC.handleAction = function (act, el) {
      if (SC.crmWorkflowActions[act]) return SC.crmWorkflowActions[act](el);
      return origHandle.apply(this, arguments);
    };
  }
})();
