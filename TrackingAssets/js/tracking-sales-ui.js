/* Sales presentation for the existing Tracking APIs. No Tracking backend changes. */
(function () {
  "use strict";
  var map = null;
  var layer = null;
  var root = null;
  var refreshTimer = null;
  var sizeObserver = null;
  var generation = 0;
  var liveToken = 0;
  var routeToken = 0;
  var liveAbort = null;
  var routeAbort = null;
  var routeBusy = false;
  var loadedLiveKey = "";
  var loadedFor = 0;
  var settingsFailed = false;
  var sessions = [];
  var points = [];
  var events = [];
  var proofs = [];
  var selected = 0;
  var sessionRecord = null;

  function $(sel) { return root ? root.querySelector(sel) : null; }
  function $all(sel) { return root ? Array.prototype.slice.call(root.querySelectorAll(sel)) : []; }
  function safe(v) { return v == null ? "" : String(v); }
  function asDate(v) {
    var d = new Date(safe(v).replace(" ", "T"));
    return isNaN(+d) ? null : d;
  }
  function time(v) {
    var d = asDate(v);
    return d ? d.toLocaleString() : (v ? safe(v) : "—");
  }
  function finiteCoord(value) {
    if (value == null || value === "") return null;
    var n = Number(value);
    return Number.isFinite(n) ? n : null;
  }
  function lat(p) {
    if (!p) return null;
    if (p.latitude != null && p.latitude !== "") return finiteCoord(p.latitude);
    if (p.lat != null && p.lat !== "") return finiteCoord(p.lat);
    return null;
  }
  function lon(p) {
    if (!p) return null;
    if (p.longitude != null && p.longitude !== "") return finiteCoord(p.longitude);
    if (p.lng != null && p.lng !== "") return finiteCoord(p.lng);
    if (p.lon != null && p.lon !== "") return finiteCoord(p.lon);
    return null;
  }
  function valid(p) {
    var a = lat(p);
    var b = lon(p);
    return a != null && b != null && Math.abs(a) <= 90 && Math.abs(b) <= 180 && !(a === 0 && b === 0);
  }
  function recorded(p) {
    return p.captured_at_device || p.time || p.received_at_server || p.captured_at || p.created_at || "";
  }
  function format(v, n) { return Number.isFinite(Number(v)) ? Number(v).toFixed(n) : "—"; }
  function status(message) {
    var node = $(".tui-status");
    if (node) node.textContent = message;
  }
  function text(id, value) {
    var node = document.getElementById(id);
    if (node) node.textContent = value;
  }

  function freshAbort() {
    if (typeof AbortController !== "function") return { abort: function () {}, signal: undefined };
    return new AbortController();
  }

  var salesGrant = null;
  function salesTrackingGrant() {
    if (salesGrant && salesGrant.exp > Date.now() + 20000) return Promise.resolve(salesGrant.token);
    var moduleName = (root && root.dataset.module) || "crm";
    return fetch("/api/v1/sales/field-tracking/authorize", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json", Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
      body: JSON.stringify({ operation: "live", source_module: moduleName })
    }).then(function (response) {
      return response.json().then(function (body) {
        if (!response.ok || !body || body.success === false) throw new Error((body && body.message) || "Tracking authorization was refused.");
        var data = body.data || {};
        var expires = Date.parse(String(data.expires_at || "").replace(" ", "T"));
        salesGrant = { token: data.authorization_token || "", exp: expires || (Date.now() + 600000) };
        if (!salesGrant.token) throw new Error("Tracking authorization was empty.");
        return salesGrant.token;
      });
    });
  }

  function fetchApi(path, params, signal) {
    if (!root) return Promise.reject(new Error("Tracking screen is closed."));
    return salesTrackingGrant().then(function (token) {
    params = Object.assign({}, params || {}, { authorization_token: token });
    var api = (root.dataset.api || "/API/V1/Tracking").replace(/\/$/, "");
    var url = api + "/" + path + ".php?" + new URLSearchParams(params).toString();
    return fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" }, signal: signal }).then(function (r) {
      if (!r.ok) throw new Error("Tracking API HTTP " + r.status);
      return r.json();
    }).then(function (j) {
      if (!j || j.success === false || j.status === "error") throw new Error((j && j.message) || "Tracking API declined the request");
      return j.data || j.payload || j;
    });
    });
  }

  function destroy() {
    generation += 1;
    liveToken += 1;
    routeToken += 1;
    routeBusy = false;
    loadedLiveKey = "";
    loadedFor = 0;
    if (liveAbort) {
      try { liveAbort.abort(); } catch (e) {}
    }
    if (routeAbort) {
      try { routeAbort.abort(); } catch (e) {}
    }
    liveAbort = null;
    routeAbort = null;
    if (refreshTimer) clearInterval(refreshTimer);
    refreshTimer = null;
    if (sizeObserver) {
      try { sizeObserver.disconnect(); } catch (e) {}
    }
    sizeObserver = null;
    if (map) {
      try { map.remove(); } catch (e) {}
    }
    map = null;
    layer = null;
    root = null;
    sessions = [];
    points = [];
    events = [];
    proofs = [];
    selected = 0;
    sessionRecord = null;
  }

  function initMap() {
    if (!root || !window.L) return;
    var el = $("#tuiMap");
    if (!el) return;
    if (map && map.getContainer && map.getContainer() !== el) {
      try { map.remove(); } catch (e) {}
      map = null;
      layer = null;
    }
    if (map && el._leaflet_id) return;
    if (el._leaflet_id) {
      try { if (map) map.remove(); } catch (e) {}
      el._leaflet_id = null;
      el.innerHTML = "";
    }
    if (map && map.getContainer && map.getContainer() === el) return;
    map = window.L.map(el, { zoomControl: true }).setView([17.385, 78.487], 11);
    window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);
    layer = window.L.featureGroup().addTo(map);
    if (window.ResizeObserver) {
      if (sizeObserver) {
        try { sizeObserver.disconnect(); } catch (e) {}
      }
      sizeObserver = new ResizeObserver(function () {
        try { if (map) map.invalidateSize(); } catch (e) {}
      });
      sizeObserver.observe(el);
    }
    var gen = generation;
    setTimeout(function () {
      if (gen !== generation || !map) return;
      try { map.invalidateSize(); } catch (e) {}
    }, 60);
  }

  function fit() {
    if (!map || !layer || !layer.getLayers().length) return;
    var bounds = layer.getBounds();
    if (bounds.isValid()) map.fitBounds(bounds.pad(0.12), { maxZoom: 16 });
  }

  function gapReason(a, b) {
    var t1 = asDate(recorded(a));
    var t2 = asDate(recorded(b));
    var limit = Number(($("#tuiGap") || {}).value || 300);
    if (!t1 || !t2) return "Unknown timestamp";
    var seconds = (t2 - t1) / 1000;
    if (seconds < 0) return "Time order";
    if (seconds > limit) return "Time gap";
    var dist = map.distance([lat(a), lon(a)], [lat(b), lon(b)]);
    if (seconds > 0 && dist / seconds > 55) return "Implausible GPS jump";
    var acc = Math.max(Number(a.accuracy_meters != null ? a.accuracy_meters : a.accuracy) || 0, Number(b.accuracy_meters != null ? b.accuracy_meters : b.accuracy) || 0);
    if (acc > 200) return "Low accuracy";
    return "";
  }

  function accuracyOf(p) {
    if (!p) return null;
    var raw = p.accuracy_meters != null && p.accuracy_meters !== "" ? p.accuracy_meters : p.accuracy;
    if (raw == null || raw === "") return null;
    var n = Number(raw);
    return Number.isFinite(n) ? n : null;
  }
  function accuracyText(p) {
    var n = accuracyOf(p);
    return n == null ? "—" : format(n, 0) + " m";
  }
  function gpsKey(session) {
    if (!session) return "";
    return [
      session.id || "",
      session.last_seen_at || "",
      session.last_lat || "",
      session.last_lng || "",
      session.last_accuracy_meters || ""
    ].join("|");
  }
  function gpsKeyKnown(session) {
    return !!(session && (session.last_seen_at || session.last_lat || session.last_lng));
  }

  function prefs() {
    var saved = window.SC && SC.state && SC.state.salesSettingsDb && SC.state.salesSettingsDb.fieldTracking;
    var display = (saved && saved.display) || {};
    var on = function (key, fallback) {
      if (!Object.prototype.hasOwnProperty.call(display, key)) return fallback;
      return display[key] !== false && display[key] !== 0 && display[key] !== "0" && display[key] !== "false";
    };
    return {
      markers: on("showEmployeeMarkers", true),
      routes: on("showRoutes", true),
      visits: on("showCustomerVisits", true),
      freshness: on("showFreshness", true),
      status: on("showTrackingStatus", true)
    };
  }

  function draw(opts) {
    opts = opts || {};
    initMap();
    if (!layer) return;
    layer.clearLayers();
    var view = prefs();
    var part = [];
    var parts = [];
    var gaps = {};
    points.forEach(function (p, i) {
      var ll = [lat(p), lon(p)];
      var reason = i ? gapReason(points[i - 1], p) : "";
      if (reason) {
        if (part.length) parts.push(part);
        part = [];
        gaps[i] = reason;
        if (view.routes) {
          window.L.circleMarker(ll, { radius: 6, color: "#d97706", fillColor: "#fff", fillOpacity: 1 }).bindPopup("Route gap: " + reason).addTo(layer);
        }
      }
      part.push(ll);
    });
    if (part.length) parts.push(part);
    if (view.routes) {
      parts.forEach(function (segment) {
        if (segment.length > 1) window.L.polyline(segment, { color: "#0b8f80", weight: 5, opacity: 0.9 }).addTo(layer);
      });
    }
    if (points.length) {
      var first = [lat(points[0]), lon(points[0])];
      var last = [lat(points[points.length - 1]), lon(points[points.length - 1])];
      if (view.markers) {
        window.L.circleMarker(first, { radius: 8, color: "#fff", weight: 3, fillColor: "#16a34a", fillOpacity: 1 }).bindPopup("First available GPS point").addTo(layer);
      }
      window.L.circleMarker(last, { radius: 8, color: "#fff", weight: 3, fillColor: "#2563eb", fillOpacity: 1 }).bindPopup("Last available GPS point").addTo(layer);
      if (opts.refit === false && map && map.getBounds && !map.getBounds().contains(last)) map.panTo(last);
    }
    if (view.visits && sessionRecord) {
      var vlat = finiteCoord(sessionRecord.destination_lat);
      var vlng = finiteCoord(sessionRecord.destination_lng);
      if (vlat != null && vlng != null && Math.abs(vlat) <= 90 && Math.abs(vlng) <= 180 && !(vlat === 0 && vlng === 0)) {
        window.L.circleMarker([vlat, vlng], { radius: 8, color: "#7c3aed", fillColor: "#ddd6fe", fillOpacity: 1 }).bindPopup(safe(sessionRecord.destination_name || "Customer visit")).addTo(layer);
      }
    }
    if (opts.refit !== false) fit();
    renderPoints(gaps);
  }

  function renderPoints(gaps) {
    var body = $("#tuiPoints");
    if (!body) return;
    body.replaceChildren();
    if (!points.length) {
      var tr = document.createElement("tr");
      var td = document.createElement("td");
      td.colSpan = 7;
      td.textContent = "No GPS points returned for this session.";
      tr.appendChild(td);
      body.appendChild(tr);
      return;
    }
    points.forEach(function (p, i) {
      var tr = document.createElement("tr");
      var speed = p.speed_mps == null ? null : Number(p.speed_mps) * 3.6;
      [i + 1, time(recorded(p)), format(lat(p), 6), format(lon(p), 6), accuracyText(p), speed == null ? "—" : format(speed, 1) + " km/h", gaps[i] || "Continuous"].forEach(function (value, j) {
        var td = document.createElement("td");
        if (j === 0) {
          var btn = document.createElement("button");
          btn.type = "button";
          btn.textContent = value;
          btn.title = "Focus GPS point";
          btn.addEventListener("click", function () {
            showTab("live");
            if (!map) return;
            map.setView([lat(p), lon(p)], Math.max(map.getZoom(), 16));
            window.L.popup().setLatLng([lat(p), lon(p)]).setContent("Point " + (i + 1) + " · " + time(recorded(p))).openOn(map);
          });
          td.appendChild(btn);
        } else {
          td.textContent = value;
        }
        tr.appendChild(td);
      });
      body.appendChild(tr);
    });
  }

  function renderEvents(note) {
    var target = $("#tuiWarnings");
    if (!target) return;
    target.replaceChildren();
    if (note) {
      var err = document.createElement("p");
      err.className = "tui-empty";
      err.textContent = note;
      target.appendChild(err);
    } else if (!events.length) {
      var empty = document.createElement("p");
      empty.className = "tui-empty";
      empty.textContent = "No tracking events were returned for this session.";
      target.appendChild(empty);
    }
    events.forEach(function (ev) {
      var el = document.createElement("div");
      el.className = "tui-item";
      var name = document.createElement("strong");
      name.textContent = safe(ev.event_type || ev.type || "Tracking event");
      var desc = document.createElement("small");
      desc.textContent = time(ev.event_at || ev.created_at) + " · " + safe(ev.message || ev.description || ev.status || "");
      el.appendChild(name);
      el.appendChild(desc);
      target.appendChild(el);
    });
    text("tuiEvents", String(events.length));
  }

  function renderProofs() {
    var target = $("#tuiProofs");
    if (!target) return;
    target.replaceChildren();
    if (!proofs.length) {
      var empty = document.createElement("p");
      empty.className = "tui-empty";
      empty.textContent = "No proof files were returned with this Tracking route.";
      target.appendChild(empty);
      return;
    }
    proofs.forEach(function (proof) {
      var el = document.createElement("div");
      el.className = "tui-proof";
      el.textContent = safe(proof.file_name || proof.original_name || proof.proof_type || ("Proof " + (proof.id || "")));
      target.appendChild(el);
    });
  }

  function distanceLabel(session, returnedCount, capped) {
    var meters = session && (session.distance_meters != null ? session.distance_meters : session.route_distance_meters);
    var textValue = "Tracking did not include a distance field on this response.";
    if (meters != null && meters !== "" && Number.isFinite(Number(meters))) {
      textValue = "Tracking distance: " + (Number(meters) / 1000).toFixed(2) + " km";
    }
    if (capped) textValue += " · The returned route is not complete. Tracking sent the oldest 5,000 points, so newer points may be missing.";
    else textValue += " · " + returnedCount + " GPS points drawn. Gaps are not connected.";
    var node = document.getElementById("tuiDistance");
    if (node) node.textContent = textValue;
    var cap = document.getElementById("tuiCap");
    if (cap) {
      cap.hidden = !capped;
      cap.textContent = capped ? "This is not the complete route. Tracking returns the oldest 5,000 points first, so newer GPS points may be missing from the map and the table." : "";
    }
  }

  function personPanel(session) {
    var node = document.getElementById("tuiPerson");
    if (!node) return;
    if (!session) {
      node.innerHTML = "<p>Select a session to see who is reporting.</p>";
      return;
    }
    var view = prefs();
    var gpsAt = session.last_seen_at || "";
    var beatAt = session.last_heartbeat_at || "";
    var gpsDate = asDate(gpsAt);
    var fresh = gpsDate && (Date.now() - gpsDate.getTime()) <= 15 * 60000;
    var lines = [
      session.employee_name || session.display_name || session.name || ("Session " + session.id),
      "Session #" + session.id + (view.status ? " · " + safe(session.status || "unknown") : ""),
      view.freshness ? (gpsDate ? (fresh ? "GPS reported in the last 15 minutes" : "No fresh GPS update") : "No GPS timestamp on this session") : "",
      "Last GPS: " + (gpsAt ? time(gpsAt) : "—"),
      beatAt && beatAt !== gpsAt ? ("Last activity: " + time(beatAt)) : "",
      session.started_at ? ("Started: " + time(session.started_at)) : ""
    ].filter(Boolean);
    node.innerHTML = lines.map(function (line, i) {
      return i === 0 ? "<strong>" + line.replace(/[&<>]/g, "") + "</strong>" : "<p>" + line.replace(/[&<>]/g, "") + "</p>";
    }).join("");
  }

  function selectSession(id, opts) {
    opts = opts || {};
    id = Number(id);
    if (!Number.isInteger(id) || id <= 0 || !root) return;
    var gen = generation;
    var previous = selected;
    var quiet = !!opts.quiet;
    var keepZoom = quiet && points.length > 0 && previous === id;
    selected = id;
    renderSessions();
    if (!quiet && previous !== id) {
      points = [];
      events = [];
      proofs = [];
      sessionRecord = null;
      loadedLiveKey = "";
      loadedFor = 0;
      if (layer) layer.clearLayers();
      renderPoints({});
      renderEvents();
    }
    if (quiet && routeBusy) return;
    var current = sessions.filter(function (s) { return Number(s.id) === id; })[0];
    if (quiet && keepZoom && loadedFor === id && current && gpsKeyKnown(current) && gpsKey(current) === loadedLiveKey) return;
    if (quiet && keepZoom && loadedFor === id && current && !gpsKeyKnown(current)) return;
    if (routeAbort) {
      try { routeAbort.abort(); } catch (e) {}
    }
    routeAbort = freshAbort();
    var token = ++routeToken;
    var signal = routeAbort.signal;
    var keyAtStart = gpsKey(current || { id: id });
    routeBusy = true;
    if (!quiet) status("Loading GPS history for session " + id + "…");
    var settle = function (promise) {
      return promise.then(function (data) {
        return { ok: true, data: data };
      }, function (err) {
        if (err && err.name === "AbortError") throw err;
        return { ok: false, error: err };
      });
    };
    Promise.all([
      settle(fetchApi("map", { action: "route", session_id: id, limit: 5000 }, signal)),
      settle(fetchApi("map", { action: "events", session_id: id }, signal))
    ]).then(function (res) {
      if (token !== routeToken || gen !== generation || !root) return;
      routeBusy = false;
      if (selected !== id) return;
      var routeRes = res[0] || { ok: false };
      var eventRes = res[1] || { ok: false };
      if (!routeRes.ok) {
        var message = (routeRes.error && routeRes.error.message) || "The route request failed.";
        if (loadedFor === id && points.length) {
          status("The route could not be refreshed. The map still shows the last GPS loaded for this session.");
          return;
        }
        points = [];
        events = [];
        proofs = [];
        sessionRecord = null;
        loadedLiveKey = "";
        loadedFor = 0;
        if (layer) layer.clearLayers();
        renderPoints({});
        renderEvents();
        renderProofs();
        personPanel(null);
        status("Cannot load the route for session " + id + ". " + message);
        return;
      }
      var data = routeRes.data || {};
      var raw = Array.isArray(data.points) ? data.points : [];
      var capped = raw.length >= 5000;
      var nextPoints = raw.filter(valid).sort(function (a, b) {
        var x = asDate(recorded(a));
        var y = asDate(recorded(b));
        return (x ? +x : 0) - (y ? +y : 0) || (Number(a.id) || 0) - (Number(b.id) || 0);
      });
      var skipped = raw.length - nextPoints.length;
      points = nextPoints;
      proofs = Array.isArray(data.proofs) ? data.proofs : [];
      sessionRecord = data.session || sessions.filter(function (s) { return Number(s.id) === id; })[0] || { id: id };
      loadedLiveKey = keyAtStart;
      loadedFor = id;
      draw({ refit: !keepZoom });
      renderProofs();
      personPanel(sessionRecord);
      distanceLabel(sessionRecord, points.length, capped);
      var count = document.getElementById("tuiRouteCount");
      if (count) {
        count.textContent = points.length + " valid GPS points" +
          (capped ? " · oldest 5,000 returned, newer points may be missing" : "") +
          (skipped ? " · " + skipped + " without coordinates" : "");
      }
      var routeNote = capped
        ? "Session " + id + " loaded. This is not the complete route: newer points may be missing."
        : "Session " + id + " loaded from Tracking. Disconnected GPS samples are not joined.";
      if (eventRes.ok) {
        var eventData = eventRes.data || {};
        events = Array.isArray(eventData.events) ? eventData.events : (Array.isArray(data.events) ? data.events : []);
        renderEvents();
      } else {
        events = [];
        renderEvents("Tracking events could not be loaded. The route and GPS history are still shown.");
        routeNote += " Events could not be loaded.";
      }
      if (!quiet || !eventRes.ok) status(routeNote);
    }).catch(function (err) {
      if (!err || err.name === "AbortError") return;
      if (token !== routeToken || gen !== generation || !root) return;
      routeBusy = false;
      if (selected !== id) return;
      points = [];
      events = [];
      proofs = [];
      sessionRecord = null;
      loadedLiveKey = "";
      loadedFor = 0;
      if (layer) layer.clearLayers();
      renderPoints({});
      renderEvents();
      renderProofs();
      status("Cannot load the route for session " + id + ". " + (err.message || "The route request failed."));
    });
  }

  function renderSessions() {
    var list = $("#tuiSessionList");
    if (!list) return;
    var query = (($("#tuiSearch") || {}).value || "").toLowerCase().trim();
    list.replaceChildren();
    var found = sessions.filter(function (s) {
      return !query || JSON.stringify([s.id, s.employee_name, s.display_name, s.name, s.factor_user_id, s.reference_id]).toLowerCase().indexOf(query) >= 0;
    });
    if (!found.length) {
      var empty = document.createElement("p");
      empty.className = "tui-empty";
      empty.textContent = query
        ? "No authorized active sessions match this search."
        : "No active or paused Tracking sessions. A field visit or field report stays on its own record until Tracking has a live session.";
      list.appendChild(empty);
      return;
    }
    found.forEach(function (s) {
      var view = prefs();
      var gpsSeen = asDate(s.last_seen_at);
      var fresh = gpsSeen && (Date.now() - gpsSeen.getTime()) <= 15 * 60000;
      var el = document.createElement("button");
      el.type = "button";
      el.className = "tui-item" + (Number(s.id) === selected ? " selected" : "");
      var title = document.createElement("strong");
      title.textContent = s.employee_name || s.display_name || s.name || ("Session " + s.id);
      var meta = document.createElement("small");
      var bits = ["#" + s.id];
      if (view.status) bits.push(safe(s.status || ""));
      if (view.freshness) bits.push(gpsSeen ? (fresh ? "GPS fresh" : "GPS stale") : "No GPS yet");
      bits.push(gpsSeen ? time(s.last_seen_at) : (s.last_heartbeat_at ? "Activity " + time(s.last_heartbeat_at) : time(s.started_at)));
      meta.textContent = bits.filter(Boolean).join(" · ");
      el.appendChild(title);
      el.appendChild(meta);
      el.addEventListener("click", function () { selectSession(s.id); });
      list.appendChild(el);
    });
  }

  function loadLive(opts) {
    opts = opts || {};
    if (!root) return;
    var gen = generation;
    var quiet = !!opts.quiet;
    if (liveAbort) {
      try { liveAbort.abort(); } catch (e) {}
    }
    liveAbort = freshAbort();
    var token = ++liveToken;
    var signal = liveAbort.signal;
    var source = root.dataset.module || "crm";
    if (!quiet) status("Loading authorized " + (root.dataset.source || "sales") + " sessions from Tracking (" + source + ")…");
    fetchApi("map", { action: "live", source_module: source }, signal).then(function (d) {
      if (token !== liveToken || gen !== generation || !root) return;
      sessions = Array.isArray(d.sessions) ? d.sessions : [];
      var cutoff = Date.now() - 15 * 60000;
      var recent = sessions.filter(function (s) {
        var seen = asDate(s.last_seen_at);
        return seen && seen.getTime() >= cutoff;
      }).length;
      text("tuiActive", String(sessions.length));
      text("tuiRecent", String(recent));
      text("tuiStale", String(Math.max(0, sessions.length - recent)));
      renderSessions();
      if (!quiet) status("Loaded " + sessions.length + " active or paused sessions. Stopped sessions are not in this live list.");
      if (selected) selectSession(selected, { quiet: points.length > 0 && loadedFor === selected });
    }).catch(function (err) {
      if (!err || err.name === "AbortError") return;
      if (token !== liveToken || gen !== generation || !root) return;
      sessions = [];
      status("Live sessions unavailable: " + (err && err.message ? err.message : "request failed"));
      var list = $("#tuiSessionList");
      if (list) {
        list.replaceChildren();
        var empty = document.createElement("p");
        empty.className = "tui-empty";
        empty.textContent = "Sessions could not be loaded.";
        list.appendChild(empty);
      }
    });
  }

  function showTab(tab) {
    $all("[data-tab]").forEach(function (x) { x.classList.toggle("active", x.dataset.tab === tab); });
    $all("[data-pane]").forEach(function (x) { x.classList.toggle("active", x.dataset.pane === tab); });
    if (tab === "live") {
      initMap();
      var gen = generation;
      setTimeout(function () {
        if (gen !== generation || !map) return;
        map.invalidateSize();
        if (!points.length) fit();
      }, 60);
    }
  }

  function restart() {
    if (refreshTimer) clearInterval(refreshTimer);
    refreshTimer = null;
    var n = Number(($("#tuiRefreshInterval") || {}).value || 0);
    if (n > 0) refreshTimer = setInterval(function () { loadLive({ quiet: true }); }, n);
  }

  function settingsBundle() {
    return window.SC && SC.state && SC.state.salesSettingsDb;
  }

  function permissionsKnown() {
    var saved = settingsBundle();
    return !!(window.SC && SC.state && SC.state.salesSettingsLoaded && saved && Object.prototype.hasOwnProperty.call(saved, "can_manage"));
  }

  function canManageSettings() {
    return permissionsKnown() && settingsBundle().can_manage !== false;
  }

  function whenSettings() {
    if (!window.SC) return Promise.resolve(null);
    SC.state = SC.state || {};
    if (SC.state.salesSettingsLoaded && SC.state.salesSettingsDb) return Promise.resolve(SC.state.salesSettingsDb);
    if (SC.state._salesSettingsPromise) return SC.state._salesSettingsPromise;
    if (typeof SC.api !== "function") return Promise.resolve(null);
    SC.state._salesSettingsPromise = SC.api("settings").then(function (data) {
      SC.state.salesSettingsDb = data || {};
      SC.state.salesSettingsLoaded = true;
      if (typeof SC.applySalesSettings === "function") SC.applySalesSettings(data || {});
      return SC.state.salesSettingsDb;
    }).catch(function (err) {
      SC.state._salesSettingsPromise = null;
      throw err;
    });
    return SC.state._salesSettingsPromise;
  }

  function applySavedDisplay() {
    var saved = settingsBundle();
    var loaded = !!(window.SC && SC.state && SC.state.salesSettingsLoaded);
    var display = saved && saved.fieldTracking && saved.fieldTracking.display;
    var refresh = $("#tuiRefreshInterval");
    var gap = $("#tuiGap");
    var note = $("#tuiSettingsNote");
    var known = permissionsKnown();
    var locked = !known || saved.can_manage === false;
    if (loaded && display) {
      if (refresh && display.refreshMs != null) refresh.value = String(display.refreshMs);
      if (gap && display.gapSeconds != null) gap.value = String(display.gapSeconds);
    }
    if (refresh) refresh.disabled = locked;
    if (gap) gap.disabled = locked;
    if (note) {
      note.hidden = known && saved.can_manage !== false;
      if (!loaded && !settingsFailed) note.textContent = "Loading saved display preferences.";
      else if (settingsFailed || !known) note.textContent = "Display preferences could not be confirmed. These controls stay read-only.";
      else note.textContent = "You can view these display preferences. Saving requires permission to manage Sales settings.";
    }
  }

  function saveDisplay() {
    if (!window.SC || typeof SC.persistSalesSettings !== "function" || typeof SC.loadSalesSettings !== "function") return;
    if (!canManageSettings()) {
      applySavedDisplay();
      if (window.SC.toast) SC.toast("Display preferences are read-only for this account.", true);
      return;
    }
    var cfg = SC.loadSalesSettings();
    cfg.fieldTracking = cfg.fieldTracking || {};
    cfg.fieldTracking.display = cfg.fieldTracking.display || {};
    cfg.fieldTracking.display.refreshMs = Number(($("#tuiRefreshInterval") || {}).value || 30000);
    cfg.fieldTracking.display.gapSeconds = Number(($("#tuiGap") || {}).value || 300);
    if (cfg.fieldTracking.stationary) cfg.fieldTracking.stationary.monitoring = "inactive";
    delete cfg.fieldTracking.stationaryPolicy;
    SC.persistSalesSettings(cfg, "field-tracking").then(function () {
      applySavedDisplay();
      restart();
      if (points.length) draw({ refit: false });
      if (window.SC.toast) SC.toast("Display preferences saved");
    }).catch(function (err) {
      applySavedDisplay();
      restart();
      if (points.length) draw({ refit: false });
      if (window.SC.toast) SC.toast((err && err.message) || "Display preferences were not saved.", true);
    });
  }

  function mount(el) {
    destroy();
    root = el || document.getElementById("trackingSalesUI");
    if (!root || !window.L) {
      status("Map library is not available.");
      return;
    }
    selected = Number(root.dataset.sessionId) || 0;
    if (!/^[1-9][0-9]*$/.test(String(root.dataset.sessionId || ""))) selected = 0;
    if (!(window.SC && SC.state && SC.state.salesSettingsLoaded)) settingsFailed = false;
    applySavedDisplay();
    $all("[data-tab]").forEach(function (b) {
      b.addEventListener("click", function () { showTab(b.dataset.tab); });
    });
    $all("[data-action]").forEach(function (b) {
      b.addEventListener("click", function () {
        if (b.dataset.action === "refresh") loadLive();
        if (b.dataset.action === "refresh-route" && selected) selectSession(selected);
        if (b.dataset.action === "fit") fit();
      });
    });
    var search = $("#tuiSearch");
    if (search) search.addEventListener("input", renderSessions);
    var gap = $("#tuiGap");
    if (gap) gap.addEventListener("change", function () { saveDisplay(); });
    var refresh = $("#tuiRefreshInterval");
    if (refresh) refresh.addEventListener("change", function () { saveDisplay(); });
    initMap();
    var gen = generation;
    var begin = function () {
      if (gen !== generation || !root) return;
      if (window.SC && SC.state && SC.state.salesSettingsLoaded) settingsFailed = false;
      applySavedDisplay();
      restart();
      loadLive();
    };
    if (window.SC && SC.state && SC.state.salesSettingsLoaded && SC.state.salesSettingsDb) begin();
    else whenSettings().then(begin).catch(function () {
      if (gen !== generation || !root) return;
      settingsFailed = true;
      begin();
    });
  }

  window.TrackingSalesUI = {
    mount: mount,
    destroy: destroy,
    openSession: selectSession
  };
})();
