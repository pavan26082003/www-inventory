/* Additive calendar, saved replies, and FAQ links. Does not change ticket workflow. */
(function () {
  if (!window.SC) return;

  var TYPES = ["Meeting", "Call", "Customer Callback", "Service Visit", "Follow-up", "Other"];

  function pad(n) { return n < 10 ? "0" + n : String(n); }
  function iso(d) { return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()); }
  function weekStart(anchor) {
    var d = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate());
    d.setDate(d.getDate() - d.getDay());
    return d;
  }
  function addDays(d, n) { var x = new Date(d.getTime()); x.setDate(x.getDate() + n); return x; }
  function labelRange(start) {
    var end = addDays(start, 6);
    var months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
    if (start.getMonth() === end.getMonth()) return start.getDate() + "–" + end.getDate() + " " + months[start.getMonth()] + " " + start.getFullYear();
    return start.getDate() + " " + months[start.getMonth()] + " – " + end.getDate() + " " + months[end.getMonth()] + " " + end.getFullYear();
  }
  function hm(value) {
    var m = String(value || "").match(/(\d{2}:\d{2})/);
    return m ? m[1] : "";
  }

  SC.calendarState = SC.calendarState || { start: weekStart(new Date()), items: null, error: "" };

  SC.calendarPage = function (kind) {
    var start = SC.calendarState.start || weekStart(new Date());
    var end = addDays(start, 6);
    var crumbs = kind === "crm"
      ? SC.crumbs([{ href: "#crm/dashboard", label: "CRM" }, { href: "#crm/activities", label: "Activities" }])
      : SC.crumbs([{ href: "#sales/dashboard", label: "Sales" }, { href: "#sales/activities", label: "Activities" }]);
    var tabs = kind === "crm"
      ? '<div class="toolbar"><div class="seg"><a class="seg-btn" href="#crm/activities?tab=tasks&view=list"><strong>List</strong></a><a class="seg-btn selected" href="#crm/activities?view=calendar"><strong>Calendar</strong></a></div></div>' +
        '<div class="tabs">' + [["tasks", "Tasks"], ["calls", "Calls"], ["meetings", "Meetings"], ["followups", "Follow-ups"], ["calendar", "Calendar"]].map(function (t) {
          var href = t[0] === "calendar" ? "#crm/activities?view=calendar" : "#crm/activities?tab=" + t[0] + "&view=list";
          return '<a class="tab' + (t[0] === "calendar" ? " active" : "") + '" href="' + href + '">' + t[1] + "</a>";
        }).join("") + "</div>"
      : '<div class="tabs">' + [["list", "List"], ["today", "Today"], ["upcoming", "Upcoming"], ["overdue", "Overdue"], ["completed", "Completed"], ["calendar", "Calendar"]].map(function (t) {
        return '<a class="tab' + (t[0] === "calendar" ? " active" : "") + '" href="#sales/activities?tab=' + t[0] + '">' + t[1] + "</a>";
      }).join("") + "</div>";
    var body = '<div class="card"><div class="card-b page-sub">Loading calendar…</div></div>';
    if (SC.calendarState.error) body = '<div class="card"><div class="card-b">' + SC.esc(SC.calendarState.error) + "</div></div>";
    else if (SC.calendarState.items) body = SC.calendarGrid(SC.calendarState.items, start);
    if (!SC.calendarState.items && !SC.calendarState.loading) {
      SC.calendarState.loading = true;
      SC.api("calendar?from=" + iso(start) + "&to=" + iso(end)).then(function (rows) {
        SC.calendarState.items = rows || [];
        SC.calendarState.loading = false;
        SC.calendarState.error = "";
        SC.route();
      }).catch(function (err) {
        SC.calendarState.loading = false;
        SC.calendarState.error = (err && err.message) || "Calendar could not be loaded.";
        SC.route();
      });
    }
    return crumbs +
      SC.pageHead("Calendar", "Events can be linked to a ticket, customer, order, or product. Saving or completing an event does not change the ticket.",
        '<button type="button" class="btn btn-sm" data-action="cal-prev">Previous</button>' +
        '<button type="button" class="btn btn-sm" data-action="cal-today">Today</button>' +
        '<button type="button" class="btn btn-sm" data-action="cal-next">Next</button>' +
        '<button type="button" class="btn btn-primary btn-sm" data-action="cal-new">New Event</button>') +
      '<div class="page-sub" style="margin-bottom:8px">' + SC.esc(labelRange(start)) + "</div>" +
      tabs + body;
  };

  SC.calendarGrid = function (items, start) {
    var days = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
    var cols = days.map(function (name, i) {
      var day = addDays(start, i);
      var key = iso(day);
      var mine = (items || []).filter(function (ev) {
        var s = String(ev.starts_at || "").slice(0, 10);
        var e = String(ev.ends_at || "").slice(0, 10) || s;
        return s <= key && e >= key;
      });
      var cards = mine.map(function (ev) {
        var when = ev.all_day ? "All day" : hm(ev.starts_at);
        return '<button type="button" class="cal-event cal-' + SC.esc(ev.status || "scheduled") + '" data-action="cal-open" data-id="' + Number(ev.id) + '">' +
          '<strong>' + SC.esc(when + " " + (ev.subject || "")) + "</strong>" +
          '<span>' + SC.esc(ev.event_type || "") + (ev.ticket_ref ? " · " + ev.ticket_ref : "") + "</span></button>";
      }).join("");
      return '<div class="cal-day"><div class="cal-day-h">' + name + " " + day.getDate() + "</div>" + (cards || '<div class="page-sub">—</div>') + "</div>";
    }).join("");
    return '<div class="cal-week">' + cols + "</div>";
  };

  function peopleOptions(selected) {
    var people = (typeof SC.supportPeople === "function" ? SC.supportPeople() : (SC_DATA.owners || []));
    return '<option value="0">Unassigned</option>' + people.map(function (p) {
      var id = Number(p.user_id || p.id || 0);
      if (!id) return "";
      return '<option value="' + id + '"' + (id === Number(selected) ? " selected" : "") + ">" + SC.esc(p.name || ("User " + id)) + "</option>";
    }).join("");
  }

  function eventForm(ev, preset) {
    ev = ev || {};
    preset = preset || {};
    var startDate = (ev.starts_at || "").slice(0, 10) || iso(new Date());
    var endDate = (ev.ends_at || "").slice(0, 10) || startDate;
    var startTime = hm(ev.starts_at) || "09:00";
    var endTime = hm(ev.ends_at) || "10:00";
    return '<p class="page-sub">This event is only a calendar record. It will not move, resolve, close, or reopen a ticket.</p><div class="form-grid">' +
      SC.field("Subject", "calSubject", ev.subject || preset.subject || "", true) +
      SC.selectF("Type", "calType", TYPES, ev.event_type || preset.event_type || "Meeting") +
      '<div class="field full"><label>Description</label><textarea class="textarea" id="calDesc">' + SC.esc(ev.description || "") + "</textarea></div>" +
      SC.field("Start date", "calStartDate", startDate, true) +
      SC.field("Start time", "calStartTime", startTime) +
      SC.field("End date", "calEndDate", endDate, true) +
      SC.field("End time", "calEndTime", endTime) +
      '<div class="field"><label>All-day</label><select class="select" id="calAllDay"><option value="0"' + (ev.all_day ? "" : " selected") + '>No</option><option value="1"' + (ev.all_day ? " selected" : "") + ">Yes</option></select></div>" +
      SC.field("Location", "calLocation", ev.location || "") +
      SC.selectF("Show as", "calShow", ["busy", "free"], ev.show_as || "busy") +
      '<div class="field"><label>Private</label><select class="select" id="calPrivate"><option value="0"' + (ev.is_private ? "" : " selected") + '>No</option><option value="1"' + (ev.is_private ? " selected" : "") + ">Yes</option></select></div>" +
      '<div class="field"><label>Assigned to</label><select class="select" id="calWho">' + peopleOptions(ev.assigned_user_id) + "</select></div>" +
      SC.field("Ticket", "calTicket", ev.ticket_ref || preset.ticket_ref || "") +
      SC.field("Customer account id", "calAccount", ev.account_id || preset.account_id || "") +
      SC.field("Contact", "calContact", ev.contact_name || preset.contact_name || "") +
      SC.field("Order", "calOrder", ev.order_no || preset.order_no || "") +
      SC.field("Product", "calProduct", ev.product_name || preset.product_name || "") +
      "</div>";
  }

  function readEvent() {
    var val = function (id) { var n = document.getElementById(id); return n ? n.value : ""; };
    return {
      subject: val("calSubject"),
      event_type: val("calType"),
      description: val("calDesc"),
      start_date: val("calStartDate"),
      start_time: val("calStartTime"),
      end_date: val("calEndDate"),
      end_time: val("calEndTime"),
      all_day: val("calAllDay") === "1" ? 1 : 0,
      location: val("calLocation"),
      show_as: val("calShow") || "busy",
      is_private: val("calPrivate") === "1" ? 1 : 0,
      assigned_user_id: Number(val("calWho") || 0),
      ticket_ref: val("calTicket"),
      account_id: Number(val("calAccount") || 0),
      contact_name: val("calContact"),
      order_no: val("calOrder"),
      product_name: val("calProduct")
    };
  }

  function refresh() {
    SC.calendarState.items = null;
    SC.calendarState.loading = false;
    SC.route();
  }

  if (SC.pages.salesActivities) {
    var salesActivities = SC.pages.salesActivities;
    SC.pages.salesActivities = function (tab) {
      if ((tab || "list") !== "calendar") return salesActivities.apply(this, arguments);
      return SC.calendarPage("sales");
    };
  }
  if (SC.pages.crmActivities) {
    var crmActivities = SC.pages.crmActivities;
    SC.pages.crmActivities = function () {
      var h = SC.parseHash();
      if (!h.q || (h.q.view !== "calendar" && h.q.tab !== "calendar")) return crmActivities.apply(this, arguments);
      return SC.calendarPage("crm");
    };
  }
  if (SC.supportTicketView) {
    var ticketView = SC.supportTicketView;
    SC.supportTicketView = function (t) {
      return ticketView(t) + eventSection(t) + knowledgeSection(t);
    };
  }

  function eventSection(t) {
    var rows = t.events || [];
    var list = rows.length ? rows.map(function (ev) {
      return '<div class="page-sub">' + SC.esc(ev.starts_at) + " · " + SC.esc(ev.event_type) + " · " + SC.esc(ev.subject) + " · " + SC.esc(ev.status) +
        ' <button type="button" class="btn btn-sm" data-action="cal-open" data-id="' + Number(ev.id) + '">Open</button></div>';
    }).join("") : '<p class="page-sub">No events linked to this ticket.</p>';
    return '<h3>Calendar</h3><p class="page-sub">A callback or service visit stays on the calendar. It does not change this ticket.</p>' +
      '<button type="button" class="btn btn-sm" data-action="cal-new" data-ticket="' + SC.esc(t.id || "") + '" data-account="' + SC.esc(String(t.account_id || "")) + '" data-contact="' + SC.esc(t.contact || "") + '" data-order="' + SC.esc(t.order || "") + '" data-product="' + SC.esc(t.product || "") + '">New Event</button>' +
      list;
  }

  function knowledgeSection(t) {
    var faqs = ((SC.state.supportDesk || {}).faqs) || [];
    var links = t.knowledge || [];
    var options = '<option value="">Choose an existing FAQ</option>' + faqs.map(function (faq) {
      return '<option value="' + Number(faq.id) + '">' + SC.esc((faq.category ? faq.category + " — " : "") + faq.question) + "</option>";
    }).join("");
    var list = links.length ? links.map(function (row) {
      return '<div class="card" style="margin-top:8px"><div class="card-b"><strong>' + SC.esc(row.question) + '</strong><p>' + SC.esc(row.answer) + '</p>' +
        '<button type="button" class="btn btn-sm" data-action="cal-unlink" data-id="' + Number(row.id) + '" data-ticket="' + SC.esc(t.id || "") + '">Remove link</button></div></div>';
    }).join("") : '<p class="page-sub">No FAQ is linked yet. Linking does not publish, archive, or rewrite the FAQ.</p>';
    return '<h3>Related knowledge</h3><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><select class="select" id="calFaq">' + options + '</select>' +
      '<button type="button" class="btn btn-sm" data-action="cal-link" data-ticket-id="' + Number(t.numeric_id || t.ticket_id || 0) + '" data-ticket="' + SC.esc(t.id || "") + '">Link FAQ</button></div>' + list;
  }

  var origAction = SC.handleAction;
  SC.handleAction = function (act, el) {
    if (act === "cal-prev" || act === "cal-next" || act === "cal-today") {
      var start = SC.calendarState.start || weekStart(new Date());
      SC.calendarState.start = act === "cal-today" ? weekStart(new Date()) : addDays(start, act === "cal-next" ? 7 : -7);
      refresh();
      return;
    }
    if (act === "cal-new") {
      SC.modal("New Event", eventForm(null, {
        ticket_ref: el.getAttribute("data-ticket") || "",
        account_id: el.getAttribute("data-account") || "",
        contact_name: el.getAttribute("data-contact") || "",
        order_no: el.getAttribute("data-order") || "",
        product_name: el.getAttribute("data-product") || "",
        subject: el.getAttribute("data-ticket") ? ("Follow-up " + el.getAttribute("data-ticket")) : ""
      }), '<button class="btn" data-close-modal>Cancel</button><button class="btn btn-primary" data-action="cal-save" data-id="0">Save</button>', true);
      return;
    }
    if (act === "cal-open") {
      var id = Number(el.getAttribute("data-id") || 0);
      var ev = (SC.calendarState.items || []).filter(function (row) { return Number(row.id) === id; })[0];
      if (!ev && SC.state) {
        Object.keys(SC.state).forEach(function (key) {
          var row = SC.state[key];
          if (!ev && row && row.events) ev = (row.events || []).filter(function (item) { return Number(item.id) === id; })[0];
        });
      }
      if (!ev) { SC.toast("Open the event from the calendar week.", true); return; }
      SC.modal("Event", eventForm(ev),
        '<button class="btn" data-close-modal>Cancel</button>' +
        '<button class="btn" data-action="cal-status" data-id="' + id + '" data-status="completed">Complete</button>' +
        '<button class="btn" data-action="cal-status" data-id="' + id + '" data-status="cancelled">Cancel event</button>' +
        '<button class="btn btn-primary" data-action="cal-save" data-id="' + id + '">Save</button>', true);
      return;
    }
    if (act === "cal-save") {
      var payload = readEvent();
      var eid = Number(el.getAttribute("data-id") || 0);
      SC.api(eid ? "calendar/" + eid : "calendar", { method: "POST", body: payload }).then(function () {
        SC.closeModal();
        SC.toast("Event saved. The ticket was not changed.");
        SC.supportClear && SC.supportClear();
        refresh();
      }).catch(function (err) { SC.toast((err && err.message) || "Not saved", true); });
      return;
    }
    if (act === "cal-status") {
      SC.api("calendar/" + Number(el.getAttribute("data-id")) + "/status", { method: "POST", body: { status: el.getAttribute("data-status") } }).then(function () {
        SC.closeModal();
        SC.toast("Event updated. The ticket was not changed.");
        SC.supportClear && SC.supportClear();
        refresh();
      }).catch(function (err) { SC.toast((err && err.message) || "Not updated", true); });
      return;
    }
    if (act === "cal-link") {
      var faq = document.getElementById("calFaq");
      SC.api("calendar/knowledge", { method: "POST", body: { ticket_id: Number(el.getAttribute("data-ticket-id") || 0), faq_id: faq ? Number(faq.value) : 0 } }).then(function () {
        SC.toast("FAQ linked. The ticket was not changed.");
        SC.supportClear && SC.supportClear();
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Not linked", true); });
      return;
    }
    if (act === "cal-unlink") {
      SC.api("calendar/knowledge/remove", { method: "POST", body: { id: Number(el.getAttribute("data-id") || 0) } }).then(function () {
        SC.toast("FAQ link removed.");
        SC.supportClear && SC.supportClear();
        SC.route();
      }).catch(function (err) { SC.toast((err && err.message) || "Not removed", true); });
      return;
    }
    if (act === "support-ticket-reply" || act === "support-ticket-note") {
      origAction(act, el);
      var box = document.querySelector("#modalBack .modal-b");
      if (box && !document.getElementById("calQuick")) {
        var picker = document.createElement("div");
        picker.innerHTML = '<label class="page-sub">Saved reply</label><select class="select" id="calQuick" style="width:100%;margin-bottom:8px"><option value="">Insert a saved reply</option></select>';
        box.insertBefore(picker, box.firstChild);
        SC.api("calendar/quick-texts").then(function (rows) {
          var sel = document.getElementById("calQuick");
          if (!sel) return;
          (rows || []).forEach(function (row) {
            var opt = document.createElement("option");
            opt.value = row.body || "";
            opt.textContent = row.title || "Reply";
            sel.appendChild(opt);
          });
          var saveOpt = document.createElement("option");
          saveOpt.value = "__save__";
          saveOpt.textContent = "Save the text below as a new reply";
          sel.appendChild(saveOpt);
          sel.addEventListener("change", function () {
            if (sel.value === "__save__") {
              var body = document.getElementById("stBody");
              var title = window.prompt("Name this saved reply");
              if (!title || !body || !body.value) { sel.value = ""; return; }
              SC.api("calendar/quick-texts", { method: "POST", body: { title: title, body: body.value } }).then(function () {
                SC.toast("Saved reply stored.");
                sel.value = "";
              }).catch(function (err) { SC.toast((err && err.message) || "Not stored", true); });
              return;
            }
            var area = document.getElementById("stBody");
            if (area && sel.value) area.value = sel.value;
          });
        }).catch(function () {});
      }
      return;
    }
    return origAction(act, el);
  };

  var style = document.createElement("style");
  style.textContent = ".cal-week{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}.cal-day{background:#fff;border:1px solid var(--line,#e5e7eb);border-radius:12px;padding:8px;min-height:140px}.cal-day-h{font-size:12px;color:var(--muted,#6b7280);margin-bottom:6px}.cal-event{display:block;width:100%;text-align:left;border:0;border-radius:8px;background:#eff6ff;color:#1e3a8a;padding:6px;margin-bottom:6px;cursor:pointer}.cal-event span{display:block;font-size:11px}.cal-event.cal-completed{background:#dcfce7;color:#166534}.cal-event.cal-cancelled{background:#f3f4f6;color:#6b7280;text-decoration:line-through}@media(max-width:900px){.cal-week{grid-template-columns:1fr}}";
  document.head.appendChild(style);
})();
