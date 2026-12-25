/* CRM Field Operations — HRMS-style work list, live map, My Field Work; proof + field lead are common. */
window.SC = window.SC || {};
SC.pages = SC.pages || {};

SC.canCreateCrmLead = function () {
  var pack = SC.state && SC.state.fieldTrackCurrent;
  if (pack && (pack.can_create_lead || (pack.my_jobs && pack.my_jobs.length))) return true;
  return !!(SC.isField && SC.isField()) || !!(SC.isAdmin && SC.isAdmin());
};

SC.fieldFoPack = function () {
  return SC.state.fieldTrackCurrent || {};
};

SC.fieldFoIsManager = function () {
  var pack = SC.fieldFoPack();
  return !!(pack.can_assign || pack.is_admin || pack.is_manager || (SC.isAdmin && SC.isAdmin()) || (SC.canManageFieldWork && SC.canManageFieldWork()));
};

SC.fieldJobOwnedByViewer = function (job) {
  if (!job) return false;
  if (SC.canManageFieldWork && SC.canManageFieldWork()) return true;
  var uid = window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id;
  if (uid && job.assigned_user_id && String(job.assigned_user_id) === String(uid)) return true;
  return (SC.fieldFoPack().my_jobs || []).some(function (row) { return String(row.id) === String(job.id); });
};

SC.fieldMapsDirUrl = function (lat, lng, fromLat, fromLng, address) {
  var dest = (lat && lng) ? (lat + "," + lng) : (address || "");
  if (!dest) return "";
  var url = "https://www.google.com/maps/dir/?api=1&destination=" + encodeURIComponent(dest) + "&travelmode=driving";
  if (fromLat && fromLng) url += "&origin=" + encodeURIComponent(fromLat + "," + fromLng);
  return url;
};

SC.fieldTrackStopWatch = function () {
  if (SC.state && SC.state.fieldWatchId != null && navigator.geolocation) {
    try { navigator.geolocation.clearWatch(SC.state.fieldWatchId); } catch (e) {}
  }
  if (SC.state && SC.state.fieldOfflineTimer) {
    clearInterval(SC.state.fieldOfflineTimer);
  }
  if (SC.state) {
    SC.state.fieldWatchId = null;
    SC.state.fieldWatchSessionId = null;
    SC.state.fieldOfflineTimer = null;
  }
};

SC.fieldApplyLocation = function (data) {
  if (!data) return;
  SC.state.fieldSession = data;
  if (SC.state.fieldTrackCurrent) SC.state.fieldTrackCurrent.session = data;
  var box = document.getElementById("fieldLocationNotice");
  if (box) box.outerHTML = SC.fieldLocationNoticeHtml(data);
};

SC.fieldLocationNoticeHtml = function (session) {
  session = session || {};
  var state = session.location_state || "";
  var alert = session.open_alert || null;
  var showAlert = alert && (alert.status === "open" || alert.status === "acknowledged");
  var showState = state === "gps_offline" || state === "excluded" || state === "stationary";
  if (!showAlert && !showState) return '<div id="fieldLocationNotice"></div>';
  var title = (showAlert && alert.label) || session.location_label || "Field location";
  var copy = session.location_label || "";
  if (showAlert && alert.notice && copy.indexOf("misconduct") < 0) {
    copy = (copy ? copy + " " : "") + alert.notice;
  }
  var form = "";
  if (alert && alert.status === "open") {
    form = '<div class="field" style="margin-top:8px"><label>Reason, if you have one</label><textarea class="textarea" id="fieldAlertNote" placeholder="Optional"></textarea></div>' +
      '<button type="button" class="btn btn-sm btn-primary" data-action="field-alert-ack" data-id="' + alert.id + '">Acknowledge</button>';
  } else if (alert && alert.salesperson_note) {
    form = '<p class="page-sub">Your note: ' + SC.esc(alert.salesperson_note) + "</p>";
  }
  return '<div id="fieldLocationNotice" class="card" style="margin-bottom:12px"><div class="card-h">' + SC.esc(title) + '</div><div class="card-b"><p style="margin:0">' + SC.esc(copy) + "</p>" + form + "</div></div>";
};

SC.fieldPositiveId = function (value) {
  var raw = String(value == null ? "" : value).trim();
  return /^[1-9][0-9]*$/.test(raw) ? Number(raw) : 0;
};

SC.fieldTrackingIdFromResult = function (result) {
  var data = result && result.data ? result.data : {};
  var session = data.session || (result && result.session) || null;
  return SC.fieldPositiveId(session && session.id) || SC.fieldPositiveId(data.session_id) || SC.fieldPositiveId(result && result.session_id);
};

SC.fieldRememberSharedSession = function (id, jobId) {
  id = SC.fieldPositiveId(id);
  if (!id) return 0;
  SC.state.fieldSharedSessionId = id;
  if (jobId) SC.state.fieldSharedJobId = SC.fieldPositiveId(jobId);
  return id;
};

SC.fieldPendingKey = function (jobId) {
  return "sc-shared-track-" + SC.fieldPositiveId(jobId);
};

SC.fieldPendingSharedId = function (jobId) {
  try {
    return SC.fieldPositiveId(window.sessionStorage && sessionStorage.getItem(SC.fieldPendingKey(jobId)));
  } catch (e) {
    return 0;
  }
};

SC.fieldStorePending = function (jobId, id) {
  id = SC.fieldPositiveId(id);
  if (!id) return;
  try { sessionStorage.setItem(SC.fieldPendingKey(jobId), String(id)); } catch (e) {}
};

SC.fieldClearPending = function (jobId) {
  try { sessionStorage.removeItem(SC.fieldPendingKey(jobId)); } catch (e) {}
};

SC.fieldVisitFinished = function (job) {
  return /completed|done|failed|cancelled|manager_review|approved/.test(String(job && job.status || ""));
};

SC.fieldCanStartSharedVisit = function (job) {
  var status = String(job && job.status || "");
  if (SC.fieldVisitFinished(job) || status === "at_site") return false;
  return !status || status === "assigned" || status === "open" || /travelling|tracking_active|in_progress/.test(status);
};

SC.fieldKnownSharedId = function (job) {
  return SC.verifiedTrackingSessionId(job) || SC.fieldPendingSharedId(job && job.id);
};

SC.fieldGpsLines = function (crmSession, trackingId) {
  var state = SC.state || {};
  var tid = SC.fieldPositiveId(trackingId);
  var fix = state.fieldSharedApiFix || null;
  var lines = [];
  lines.push("Browser GPS runs only while this tab is open and location is allowed. Closing the tab, denying location, or the browser suspending the page stops it. This is not background tracking.");
  if (state.fieldGpsOffline) {
    lines.push("GPS is offline. No coordinates were sent. The field-work service requires a latitude and longitude, so an offline ping is not submitted.");
  }
  if (state.fieldPingError) lines.push("Field-work GPS: " + state.fieldPingError);
  else if (state.fieldPingOkAt) lines.push("Field-work record last updated " + new Date(state.fieldPingOkAt).toLocaleString() + ".");
  else if (crmSession && crmSession.last_seen_at) lines.push("Field-work record last updated " + crmSession.last_seen_at + ".");
  else lines.push("Field-work GPS has not reported during this visit yet.");
  if (state.fieldSharedLinkError) lines.push(state.fieldSharedLinkError);
  if (tid) {
    var shared = "Shared Tracking session " + tid + ".";
    if (fix && (fix.at || fix.lat)) {
      shared += " Last Tracking GPS " + (fix.at || "time unavailable");
      if (fix.lat != null && fix.lng != null && fix.lat !== "" && fix.lng !== "") shared += " at " + fix.lat + ", " + fix.lng;
      shared += ".";
    } else if (state.fieldSharedGpsAt) {
      shared += " Last successful GPS update " + new Date(state.fieldSharedGpsAt).toLocaleString() + ".";
    } else {
      shared += " Waiting for a Tracking GPS response.";
    }
    if (state.fieldSharedStatus) shared += " Reporting status: " + state.fieldSharedStatus + ".";
    if (state.fieldSharedError) shared += " " + state.fieldSharedError;
    lines.push(shared);
  } else {
    lines.push("No shared Tracking session is linked. Opening this page does not start one. Live Tracking lists sessions returned for CRM.");
  }
  if (state.fieldRouteError) lines.push(state.fieldRouteError);
  return lines;
};

SC.fieldGpsStatusHtml = function (crmSession, trackingId) {
  var lines = SC.fieldGpsLines(crmSession, trackingId).map(function (line) {
    return '<p class="page-sub" style="margin:0 0 6px">' + SC.esc(line) + "</p>";
  }).join("");
  return '<div class="card" id="fieldGpsStatus" style="margin-bottom:12px"><div class="card-h">GPS reporting</div><div class="card-b" id="fieldGpsStatusBody">' + lines + "</div></div>";
};

SC.fieldPaintGpsStatus = function () {
  var body = document.getElementById("fieldGpsStatusBody");
  if (!body || !SC.fieldGpsLines) return;
  var pack = SC.fieldFoPack ? SC.fieldFoPack() : {};
  var session = (SC.state.fieldJobDetail && SC.state.fieldJobDetail.session) || pack.session || SC.state.fieldSession;
  var tid = SC.fieldKnownSharedId(SC.state.fieldJobDetail || {});
  if (!tid) {
    (pack.my_jobs || []).some(function (job) {
      tid = SC.fieldKnownSharedId(job);
      return !!tid;
    });
  }
  body.innerHTML = SC.fieldGpsLines(session, tid).map(function (line) {
    return '<p class="page-sub" style="margin:0 0 6px">' + SC.esc(line) + "</p>";
  }).join("");
};

SC.fieldNoteSharedStatus = function (status, data) {
  SC.state.fieldSharedStatus = status || "";
  if (status === "location_synced") {
    SC.state.fieldSharedGpsAt = Date.now();
    SC.state.fieldSharedError = "";
  } else if (status === "location_permission_denied" || status === "geolocation_unavailable") {
    SC.state.fieldSharedError = "The browser stopped location updates. GPS is not running in the background.";
    SC.fieldStopBrowserGps();
  } else if (status === "location_sync_failed_queued" || status === "location_network_failed_queued" || status === "heartbeat_failed" || status === "location_unavailable" || status === "location_timeout") {
    var message = data && data.message ? data.message : status;
    SC.state.fieldSharedError = String(message);
  }
  SC.fieldPaintGpsStatus();
};

SC.fieldStopSharedGps = function () {
  var client = SC.state && SC.state.erpTrackClient;
  try { if (client && client.stopGps) client.stopGps(); } catch (e) {}
};

SC.fieldStopBrowserGps = function () {
  if (typeof SC.fieldTrackStopWatch === "function") SC.fieldTrackStopWatch();
  SC.fieldStopSharedGps();
  if (SC.state) SC.state.fieldSharedStatus = "browser_gps_stopped";
};

if (!SC._fieldGpsStopBound) {
  SC._fieldGpsStopBound = true;
  window.addEventListener("pagehide", function () { SC.fieldStopBrowserGps(); });
}

SC.fieldEnsureSharedGps = function (trackingSessionId) {
  var id = SC.fieldPositiveId(trackingSessionId);
  if (!id || !window.ERPTrackingClient) return;
  var current = SC.state.erpTrackClient;
  if (current && SC.fieldPositiveId(current.state && current.state.sessionId) === id && current.state.watchId != null) return;
  try { if (current && current.stopGps) current.stopGps(); } catch (e) {}
  var client = window.ERPTrackingClient.create({
    sessionId: id,
    onStatus: SC.fieldNoteSharedStatus
  });
  if (client.attachSession) client.attachSession(id);
  if (client.startGps) client.startGps();
  SC.state.erpTrackClient = client;
  SC.fieldRememberSharedSession(id);
};

SC.fieldApplyTrackedFix = function (session, points) {
  session = session || {};
  var last = null;
  (points || []).forEach(function (point) {
    if (point && (point.latitude != null || point.lat != null)) last = point;
  });
  SC.state.fieldSharedApiFix = {
    at: session.last_seen_at || (last && (last.captured_at_device || last.received_at_server)) || "",
    lat: session.last_lat != null && session.last_lat !== "" ? session.last_lat : (last && (last.latitude != null ? last.latitude : last.lat)),
    lng: session.last_lng != null && session.last_lng !== "" ? session.last_lng : (last && (last.longitude != null ? last.longitude : last.lng))
  };
};

SC.fieldResumeVerifiedGps = function (job, trackingSessionId) {
  var id = SC.fieldPositiveId(trackingSessionId);
  if (!id || !SC.trackingApi) return;
  if (job && SC.fieldVisitFinished(job)) return;
  var current = SC.state.erpTrackClient;
  if (current && SC.fieldPositiveId(current.state && current.state.sessionId) === id && current.state.watchId != null) return;
  if (SC.state.fieldResumeFor === id) return;
  SC.state.fieldResumeFor = id;
  SC.trackingApi("sessions.php", "show", { session_id: id }).then(function (data) {
    SC.state.fieldResumeFor = 0;
    var session = (data && data.session) || data || {};
    var status = String(session.status || "");
    var returned = SC.fieldPositiveId(session.id);
    var sameVisit = !job || !session.reference_id || String(session.reference_id) === String(job.id);
    if (returned !== id || String(session.source_module || "") !== "crm" || !sameVisit || (status !== "active" && status !== "paused")) {
      SC.state.fieldSharedError = "Tracking session " + id + " is not an active CRM session for this visit, so GPS was not resumed.";
      SC.fieldStopSharedGps();
      SC.fieldPaintGpsStatus();
      return;
    }
    SC.fieldApplyTrackedFix(session, []);
    SC.fieldEnsureSharedGps(id);
    SC.fieldPaintGpsStatus();
  }).catch(function (err) {
    SC.state.fieldResumeFor = 0;
    SC.state.fieldSharedError = (err && err.message) || "Tracking did not allow this session, so GPS was not resumed.";
    SC.fieldStopSharedGps();
    SC.fieldPaintGpsStatus();
  });
};

SC.fieldResumeKnownGps = function (jobs) {
  (jobs || []).forEach(function (job) {
    if (!job || SC.fieldVisitFinished(job)) return;
    var id = SC.fieldKnownSharedId(job);
    if (id) SC.fieldResumeVerifiedGps(job, id);
  });
};

SC.fieldLinkSharedSession = function (job, jobId, trackingSessionId) {
  var sid = SC.fieldPositiveId(trackingSessionId);
  if (!sid) return Promise.reject(new Error("Tracking did not return a session id."));
  if (!SC.fieldCanStartSharedVisit(job)) {
    return Promise.reject(new Error("This visit is on site or finished. Its status was not changed to travelling."));
  }
  var gps = SC.state.fieldGps || {};
  return SC.crmApi("field-tracking/jobs/" + encodeURIComponent(jobId) + "/start-travel", {
    method: "POST",
    body: {
      tracking_session_id: sid,
      latitude: gps.latitude,
      longitude: gps.longitude,
      accuracy: gps.accuracy
    }
  }).then(function (data) {
    SC.fieldClearPending(jobId);
    job.tracking_session_id = sid;
    SC.state.fieldSharedLinkError = "";
    SC.state.fieldSharedError = "";
    SC.state.fieldSharedStartFor = 0;
    if (data && data.maps_dir_url) window.open(data.maps_dir_url, "_blank", "noopener");
    if (SC.toast) SC.toast("Visit started. Browser GPS reports only while this tab can run it.");
    SC.state.fieldTrackRefresh = true;
    SC.state.fieldTrackCurrent = null;
    if (typeof SC.route === "function") SC.route();
    return data;
  });
};

SC.fieldBeginSharedVisit = function (job, jobId) {
  job = job || {};
  jobId = SC.fieldPositiveId(jobId || job.id);
  if (!jobId) {
    if (SC.toast) SC.toast("Choose a field visit first.", true);
    return;
  }
  if (!SC.fieldCanStartSharedVisit(job)) {
    if (SC.toast) SC.toast("This visit is on site or finished. Tracking was not started, and the visit status was left unchanged.", true);
    return;
  }
  if (SC.state.fieldSharedStartFor === jobId) return;
  var existing = SC.fieldKnownSharedId(job);
  if (existing) {
    SC.state.fieldSharedStartFor = jobId;
    SC.fieldLinkSharedSession(job, jobId, existing).catch(function (err) {
      SC.state.fieldSharedStartFor = 0;
      SC.state.fieldSharedLinkError = ((err && err.message) || "The visit was not linked.") + " No second session was started.";
      SC.state.fieldSharedError = SC.state.fieldSharedLinkError;
      if (SC.toast) SC.toast(SC.state.fieldSharedLinkError, true);
      SC.fieldPaintGpsStatus();
    });
    return;
  }
  if (!window.ERPTrackingClient) {
    if (SC.toast) SC.toast("Tracking API is not loaded.", true);
    return;
  }
  SC.state.fieldSharedStartFor = jobId;
  var gps = SC.state.fieldGps || {};
  var client = window.ERPTrackingClient.create({ onStatus: SC.fieldNoteSharedStatus });
  client.startSession({
    source_module: "crm",
    purpose: "field_work",
    reference_type: "crm_field_assignment",
    reference_id: String(jobId),
    destination_name: job.title || job.site_name || job.address || "",
    destination_lat: job.dest_lat || null,
    destination_lng: job.dest_lng || null,
    latitude: gps.latitude || null,
    longitude: gps.longitude || null
  }).then(function (result) {
    var sid = SC.fieldTrackingIdFromResult(result) || SC.fieldPositiveId(client.state && client.state.sessionId);
    if (!sid) throw new Error("Tracking did not return a session id. The field-work number was not used.");
    SC.state.erpTrackClient = client;
    SC.fieldRememberSharedSession(sid, jobId);
    SC.fieldStorePending(jobId, sid);
    job.tracking_session_id = sid;
    return SC.fieldLinkSharedSession(job, jobId, sid);
  }).catch(function (err) {
    var kept = SC.fieldPendingSharedId(jobId);
    SC.state.fieldSharedStartFor = 0;
    if (kept) {
      SC.state.fieldSharedLinkError = ((err && err.message) || "The visit was not linked.") + " Tracking session " + kept + " was kept. No second session was started.";
      SC.state.fieldSharedError = SC.state.fieldSharedLinkError;
    } else {
      SC.state.fieldSharedError = (err && err.message) || "Could not start the shared Tracking session.";
    }
    if (SC.toast) SC.toast(SC.state.fieldSharedError, true);
    SC.fieldPaintGpsStatus();
  });
};

SC.fieldSendOffline = function () {
  SC.state.fieldGpsOffline = true;
  SC.state.fieldPingError = "GPS is offline. The last field-work update was kept. A ping without coordinates is rejected by the server.";
  SC.fieldPaintGpsStatus();
};

SC.trackingApi = function (file, action, body, signal) {
  var isForm = body instanceof FormData;
  return fetch("/API/V1/Tracking/" + file + "?action=" + encodeURIComponent(action || "show"), {
    method: "POST",
    credentials: "same-origin",
    headers: isForm ? { Accept: "application/json" } : { Accept: "application/json", "Content-Type": "application/json" },
    body: isForm ? body : JSON.stringify(body || {}),
    signal: signal
  }).then(function (res) { return res.json(); }).then(function (json) {
    if (!json || json.success === false) {
      throw new Error((json && json.message) || "Tracking API failed.");
    }
    return json.data || {};
  });
};

SC.fieldStartErpClient = function (trackingSessionId, job) {
  SC.fieldResumeVerifiedGps(job || null, trackingSessionId);
};

SC.fieldTrackWatch = function (sessionId) {
  if (!navigator.geolocation) return;
  SC.state = SC.state || {};
  sessionId = sessionId || 0;
  if (SC.state.fieldWatchId != null && Number(SC.state.fieldWatchSessionId || 0) === Number(sessionId)) return;
  SC.fieldTrackStopWatch();
  SC.state.fieldWatchSessionId = sessionId;
  SC.state.fieldWatchId = navigator.geolocation.watchPosition(function (pos) {
    var body = {
      session_id: sessionId || (SC.state.fieldSession && SC.state.fieldSession.id) || 0,
      latitude: pos.coords.latitude,
      longitude: pos.coords.longitude,
      accuracy: pos.coords.accuracy,
      app_state: document.hidden ? "hidden" : "foreground"
    };
    SC.state.fieldGps = body;
    var line = document.getElementById("fieldLiveGps");
    if (line) {
      line.textContent = Number(body.latitude).toFixed(5) + ", " + Number(body.longitude).toFixed(5) +
        (body.accuracy ? (" · ±" + Math.round(body.accuracy) + " m") : "");
    }
    var live = SC.state.fieldSession && SC.state.fieldSession.status === "active";
    if (!live || !SC.crmApi || !body.session_id) return;
    var lat = Number(body.latitude);
    var lng = Number(body.longitude);
    if (!Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) {
      SC.state.fieldGpsOffline = true;
      SC.state.fieldPingError = "GPS coordinates are missing. The field-work update was not sent.";
      SC.fieldPaintGpsStatus();
      return;
    }
    var last = SC.state.fieldPingAt || 0;
    if (Date.now() - last < 20000) return;
    SC.state.fieldPingAt = Date.now();
    SC.state.fieldGpsOffline = false;
    SC.crmApi("field-tracking/ping", { method: "POST", body: body }).then(function (data) {
      SC.state.fieldPingOkAt = Date.now();
      SC.state.fieldPingError = "";
      SC.fieldApplyLocation(data);
      SC.fieldPaintGpsStatus();
      if (document.getElementById("fieldLiveMap") || document.getElementById("fieldJobRouteMap")) {
        SC.updateFieldMapLayers();
      }
    }).catch(function (err) {
      SC.state.fieldPingError = (err && err.message) || "Field-work GPS update failed.";
      SC.fieldPaintGpsStatus();
    });
  }, function () {
    SC.fieldSendOffline(sessionId);
  }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 });
  SC.state.fieldOfflineTimer = setInterval(function () {
    var ok = SC.state.fieldPingOkAt || 0;
    if (!ok || Date.now() - ok > 180000) SC.fieldSendOffline(sessionId);
  }, 60000);
};

SC.destroyFieldMaps = function () {
  SC._fieldHistoryGen = (SC._fieldHistoryGen || 0) + 1;
  SC._visitRouteGen = (SC._visitRouteGen || 0) + 1;
  if (SC._fieldHistoryAbort) {
    try { SC._fieldHistoryAbort.abort(); } catch (e) {}
    SC._fieldHistoryAbort = null;
  }
  if (SC._visitRouteAbort) {
    try { SC._visitRouteAbort.abort(); } catch (e) {}
    SC._visitRouteAbort = null;
  }
  if (SC.state) SC.state.fieldVisitRoute = null;
  Object.keys(SC._fieldMaps || {}).forEach(function (id) {
    try { SC._fieldMaps[id].off(); SC._fieldMaps[id].remove(); } catch (e) {}
  });
  SC._fieldMaps = {};
  SC._fieldMapLayers = {};
  if (SC.state) SC.state.fieldHistoryView = null;
  try { if (SC._assignMap) { SC._assignMap.off(); SC._assignMap.remove(); } } catch (e2) {}
  SC._assignMap = null;
  SC._assignMarker = null;
};

SC.fieldMapCenter = function () {
  var gps = SC.state && SC.state.fieldGps;
  if (gps && gps.latitude && gps.longitude) return [Number(gps.latitude), Number(gps.longitude)];
  return [17.385044, 78.486671];
};

SC.getOrCreateMap = function (elId) {
  var el = document.getElementById(elId);
  if (!el || !window.L) return null;
  SC._fieldMaps = SC._fieldMaps || {};
  if (SC._fieldMaps[elId] && el._leaflet_id) return SC._fieldMaps[elId];
  if (el._leaflet_id) {
    try { if (SC._fieldMaps[elId]) SC._fieldMaps[elId].remove(); } catch (e) {}
    try { delete el._leaflet_id; } catch (e2) { el._leaflet_id = undefined; }
    el.innerHTML = "";
  }
  var map = window.L.map(el, { zoomControl: true, attributionControl: true }).setView(SC.fieldMapCenter(), 13);
  window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap"
  }).addTo(map);
  SC._fieldMaps[elId] = map;
  return map;
};

SC.renderRouteMap = function (elId, points, dest) {
  var map = SC.getOrCreateMap(elId);
  if (!map) return;
  SC._fieldMapLayers = SC._fieldMapLayers || {};
  if (SC._fieldMapLayers[elId]) {
    try { map.removeLayer(SC._fieldMapLayers[elId]); } catch (e) {}
  }
  var group = window.L.layerGroup();
  var latlngs = (points || []).filter(function (p) { return p.lat && p.lng; }).map(function (p) {
    return [Number(p.lat), Number(p.lng)];
  });
  var bounds = [];
  if (latlngs.length) {
    var segment = [latlngs[0]];
    for (var i = 1; i < latlngs.length; i++) {
      var jump = map.distance(latlngs[i - 1], latlngs[i]);
      if (jump > 500) {
        if (segment.length > 1) window.L.polyline(segment, { color: "#0b8f80", weight: 4 }).addTo(group);
        window.L.circleMarker(latlngs[i], { radius: 5, color: "#d97706" }).addTo(group).bindPopup("Gap in the available points");
        segment = [latlngs[i]];
      } else {
        segment.push(latlngs[i]);
      }
    }
    if (segment.length > 1) window.L.polyline(segment, { color: "#0b8f80", weight: 4 }).addTo(group);
    window.L.circleMarker(latlngs[0], { radius: 7, color: "#16a34a", fillOpacity: 1 }).addTo(group).bindPopup("First point");
    window.L.circleMarker(latlngs[latlngs.length - 1], { radius: 7, color: "#2563eb", fillOpacity: 1 }).addTo(group).bindPopup("Last point");
    bounds = bounds.concat(latlngs);
  }
  if (elId === "fieldStaffMap") {
    (SC.fieldFoPack().live_staff || []).forEach(function (s) {
      if (s.last_lat && s.last_lng) {
        var here = [Number(s.last_lat), Number(s.last_lng)];
        window.L.circleMarker(here, { radius: 8, color: "#16a34a" }).addTo(group).bindPopup(s.owner || "Employee");
        bounds.push(here);
      }
    });
  }
  var gps = SC.state.fieldGps;
  if (gps && gps.latitude && gps.longitude) {
    var me = [Number(gps.latitude), Number(gps.longitude)];
    window.L.circleMarker(me, { radius: 7, color: "#15803d" }).addTo(group).bindPopup("You");
    bounds.push(me);
  }
  if (dest && dest.lat && dest.lng) {
    var d = [Number(dest.lat), Number(dest.lng)];
    window.L.circleMarker(d, { radius: 9, color: "#2563eb", fillColor: "#2563eb", fillOpacity: 0.9 })
      .addTo(group).bindPopup(dest.label || "Destination");
    bounds.push(d);
  }
  group.addTo(map);
  SC._fieldMapLayers[elId] = group;
  setTimeout(function () {
    try { map.invalidateSize(); } catch (e) {}
    if (bounds.length) {
      try { map.fitBounds(bounds, { padding: [28, 28], maxZoom: 16 }); } catch (e2) {}
    }
  }, 80);
};

SC.updateFieldMapLayers = function () {
  var pack = SC.fieldFoPack();
  var session = pack.session || SC.state.fieldSession;
  if (document.getElementById("fieldLiveMap")) {
    SC.renderRouteMap("fieldLiveMap", (session && session.points) || [], session && session.dest_lat
      ? { lat: session.dest_lat, lng: session.dest_lng, label: session.dest_address || "Site" } : null);
  }
  if (document.getElementById("fieldJobRouteMap") && SC.state.fieldJobDetail && SC.fieldVisitRefresh) {
    SC.fieldVisitRefresh();
  }
};

SC.fieldVisitCoord = function (lat, lng) {
  var latN = SC.fieldHistoryFiniteCoord(lat);
  var lngN = SC.fieldHistoryFiniteCoord(lng);
  if (latN == null || lngN == null || Math.abs(latN) > 90 || Math.abs(lngN) > 180 || (latN === 0 && lngN === 0)) return null;
  return [latN, lngN];
};

SC.fieldVisitDestination = function (job) {
  return SC.fieldVisitCoord(job && job.dest_lat, job && job.dest_lng);
};

SC.fieldVisitStart = function (prepared) {
  var segments = (prepared && prepared.segments) || [];
  var i;
  for (i = 0; i < segments.length; i++) {
    if (segments[i].length) return segments[i][0];
  }
  var gps = SC.state && SC.state.fieldGps;
  var live = gps && SC.fieldVisitCoord(gps.latitude, gps.longitude);
  if (live) return live;
  var fix = SC.state && SC.state.fieldSharedApiFix;
  return fix ? SC.fieldVisitCoord(fix.lat, fix.lng) : null;
};

SC.fieldVisitLatest = function (prepared) {
  var gps = SC.state && SC.state.fieldGps;
  var live = gps && SC.fieldVisitCoord(gps.latitude, gps.longitude);
  if (live) return live;
  var fix = SC.state && SC.state.fieldSharedApiFix;
  var api = fix && SC.fieldVisitCoord(fix.lat, fix.lng);
  if (api) return api;
  var segments = (prepared && prepared.segments) || [];
  for (var i = segments.length - 1; i >= 0; i--) {
    if (segments[i].length) return segments[i][segments[i].length - 1];
  }
  return null;
};

SC.fieldVisitOsrmUrl = function (from, to) {
  return "https://router.project-osrm.org/route/v1/driving/" +
    from[1] + "," + from[0] + ";" + to[1] + "," + to[0] +
    "?overview=full&geometries=geojson";
};

SC.fieldVisitOsrmPath = function (json) {
  var route = json && json.code === "Ok" && json.routes && json.routes[0];
  var coords = route && route.geometry && route.geometry.coordinates;
  if (!coords || !coords.length) return null;
  var path = [];
  coords.forEach(function (pair) {
    if (!pair || pair.length < 2) return;
    var point = SC.fieldVisitCoord(pair[1], pair[0]);
    if (point) path.push(point);
  });
  return path.length > 1 ? path : null;
};

SC.fieldVisitRouteNote = function (state) {
  state = state || {};
  var actualOk = state.actual === "ready";
  var suggestOk = state.suggested === "ready";
  if (state.actual === "loading" && state.suggested !== "ready" && state.suggested !== "error") return "Loading visit routes…";
  if (state.actual === "loading") return "Loading the tracked route…";
  if (state.suggested === "loading") return "Loading the suggested route. The tracked route stays on the map.";
  if (actualOk && suggestOk) return "Blue is the suggested driving route. Red is the tracked GPS route.";
  if (actualOk && state.suggested === "error") return "Suggested route could not be loaded. The tracked GPS route is shown.";
  if (actualOk) return "The tracked GPS route is shown. The suggested route needs a start position and a destination.";
  if (suggestOk) return "Tracked GPS route is not available. The suggested route is shown.";
  return "Neither route could be drawn. Start, destination, and the latest position are shown when coordinates are available.";
};

SC.fieldVisitLegendHtml = function () {
  return '<ul class="visit-route-legend" id="fieldVisitLegend">' +
    '<li><i class="vr-suggest" aria-hidden="true"></i>Blue = Suggested route</li>' +
    '<li><i class="vr-actual" aria-hidden="true"></i>Red = Actual route followed</li>' +
    '<li><i class="vr-start" aria-hidden="true"></i>Start</li>' +
    '<li><i class="vr-dest" aria-hidden="true"></i>Destination</li>' +
    '<li><i class="vr-latest" aria-hidden="true"></i>Latest position</li>' +
    "</ul>";
};

SC.fieldVisitPaint = function () {
  if (!document.getElementById("fieldJobRouteMap") || !window.L) return;
  var job = SC.state && SC.state.fieldJobDetail;
  var state = SC.state && SC.state.fieldVisitRoute;
  if (!job || !state) return;
  var map = SC.getOrCreateMap("fieldJobRouteMap");
  if (!map || map._visitPainting) return;
  map._visitPainting = true;
  try {
    SC._fieldMapLayers = SC._fieldMapLayers || {};
    if (SC._fieldMapLayers.fieldJobRouteMap) {
      try { map.removeLayer(SC._fieldMapLayers.fieldJobRouteMap); } catch (e) {}
    }
    var prepared = SC.fieldHistoryPrepare(state.rawPoints || [], SC.fieldHistoryGapSeconds());
    var group = window.L.layerGroup();
    var bounds = [];
    var remember = function (latlng) {
      if (latlng) bounds.push(latlng);
    };
    if (state.suggestPath && state.suggestPath.length > 1) {
      window.L.polyline(state.suggestPath, { color: "#2563eb", weight: 5, opacity: 0.85 }).addTo(group);
      state.suggestPath.forEach(remember);
    }
    (prepared.segments || []).forEach(function (segment) {
      if (segment.length > 1) {
        window.L.polyline(segment, { color: "#dc2626", weight: 4, opacity: 0.95 }).addTo(group);
        segment.forEach(remember);
      }
    });
    var start = SC.fieldVisitStart(prepared);
    var dest = SC.fieldVisitDestination(job);
    var latest = SC.fieldVisitLatest(prepared);
    var pin = function (latlng, color, label, radius) {
      if (!latlng) return;
      window.L.circleMarker(latlng, { radius: radius, color: color, fillColor: color, fillOpacity: 0.95, weight: 2 })
        .addTo(group).bindPopup(label);
      remember(latlng);
    };
    var destLabel = job.title ? ("Destination · " + job.title) : "Destination";
    pin(start, "#16a34a", "Start", 8);
    pin(dest, "#1d4ed8", SC.esc ? SC.esc(destLabel) : destLabel, 9);
    pin(latest, "#f59e0b", "Latest position", 7);
    group.addTo(map);
    SC._fieldMapLayers.fieldJobRouteMap = group;
    var note = document.getElementById("fieldVisitRouteNote");
    if (note) note.textContent = SC.fieldVisitRouteNote(state);
    var fitKey = (state.rawPoints || []).length + ":" + ((state.suggestPath && state.suggestPath.length) || 0) + ":" + (dest ? "d" : "");
    map._visitPendingFit = map._visitFitKey !== fitKey ? bounds.slice() : null;
    if (map._visitPendingFit) map._visitFitKey = fitKey;
    setTimeout(function () {
      var current = SC._fieldMaps && SC._fieldMaps.fieldJobRouteMap;
      if (!current) return;
      try { current.invalidateSize(); } catch (e2) {}
      var fit = current._visitPendingFit;
      current._visitPendingFit = null;
      if (!fit || !fit.length) return;
      try {
        if (fit.length === 1) current.setView(fit[0], 15);
        else current.fitBounds(fit, { padding: [28, 28], maxZoom: 16 });
      } catch (e3) {}
    }, 80);
  } finally {
    map._visitPainting = false;
  }
};

SC.fieldVisitRequestSuggested = function (job, prepared, gen) {
  var state = SC.state.fieldVisitRoute;
  if (!state || gen !== SC._visitRouteGen) return;
  var dest = SC.fieldVisitDestination(job);
  var start = SC.fieldVisitStart(prepared);
  if (!dest || !start) {
    state.suggested = "unavailable";
    state.suggestPath = null;
    SC.fieldVisitPaint();
    return;
  }
  var apart = SC.fieldHistoryMeters({ latN: start[0], lngN: start[1] }, { latN: dest[0], lngN: dest[1] });
  if (apart != null && apart < 30) {
    state.suggested = "unavailable";
    state.suggestPath = null;
    SC.fieldVisitPaint();
    return;
  }
  var key = start[0].toFixed(5) + "," + start[1].toFixed(5) + ">" + dest[0].toFixed(5) + "," + dest[1].toFixed(5);
  if (SC._visitSuggestKey === key && SC._visitSuggestPath && SC._visitSuggestPath.length > 1) {
    state.suggested = "ready";
    state.suggestPath = SC._visitSuggestPath;
    SC.fieldVisitPaint();
    return;
  }
  state.suggested = "loading";
  SC.fieldVisitPaint();
  fetch(SC.fieldVisitOsrmUrl(start, dest), { headers: { Accept: "application/json" } }).then(function (res) {
    if (!res.ok) throw new Error("Suggested route could not be loaded.");
    return res.json();
  }).then(function (json) {
    if (gen !== SC._visitRouteGen) return;
    var path = SC.fieldVisitOsrmPath(json);
    if (!path) throw new Error("Suggested route could not be loaded.");
    SC._visitSuggestKey = key;
    SC._visitSuggestPath = path;
    state.suggested = "ready";
    state.suggestPath = path;
    SC.fieldVisitPaint();
  }).catch(function () {
    if (gen !== SC._visitRouteGen) return;
    state.suggested = "error";
    state.suggestPath = null;
    SC.fieldVisitPaint();
  });
};

SC.fieldVisitLoadRoute = function (job, opts) {
  opts = opts || {};
  if (!job || !document.getElementById("fieldJobRouteMap")) return;
  var previous = SC.state.fieldVisitRoute;
  var same = previous && String(previous.jobId) === String(job.id);
  var gen = (SC._visitRouteGen || 0) + 1;
  SC._visitRouteGen = gen;
  if (SC._visitRouteAbort) {
    try { SC._visitRouteAbort.abort(); } catch (e) {}
  }
  var abort = typeof AbortController === "function" ? new AbortController() : null;
  SC._visitRouteAbort = abort;
  var trackId = SC.fieldKnownSharedId(job);
  if (!(opts.keep && same)) {
    SC.state.fieldVisitRoute = {
      jobId: String(job.id),
      trackId: trackId || "",
      rawPoints: [],
      actual: trackId ? "loading" : "empty",
      suggested: "idle",
      suggestPath: null,
      error: "",
      loadedAt: 0
    };
    SC.fieldVisitPaint();
  }
  var finish = function (points, err) {
    if (gen !== SC._visitRouteGen) return;
    var state = SC.state.fieldVisitRoute;
    if (!state) return;
    state.rawPoints = points || [];
    state.loadedAt = Date.now();
    state.error = err || "";
    var prepared = SC.fieldHistoryPrepare(state.rawPoints, SC.fieldHistoryGapSeconds());
    var hasLine = (prepared.segments || []).some(function (segment) { return segment.length > 1; });
    state.actual = err ? "error" : (hasLine ? "ready" : "empty");
    SC.state.fieldRouteError = err || "";
    if (err) SC.fieldPaintGpsStatus();
    SC.fieldVisitRequestSuggested(job, prepared, gen);
    SC.fieldVisitPaint();
  };
  if (!trackId || typeof SC.trackingApi !== "function") {
    finish([], "");
    return;
  }
  SC.trackingApi("map.php", "route", { session_id: trackId, limit: 5000 }, abort && abort.signal).then(function (data) {
    var raw = (data && data.points) || [];
    SC.fieldApplyTrackedFix((data && data.session) || {}, raw);
    finish(raw, "");
  }).catch(function (err) {
    if (gen !== SC._visitRouteGen || (err && err.name === "AbortError")) return;
    finish([], (err && err.message) || "The Tracking route could not be loaded.");
  });
};

SC.fieldVisitRefresh = function () {
  var job = SC.state && SC.state.fieldJobDetail;
  if (!job || !document.getElementById("fieldJobRouteMap")) return;
  var state = SC.state.fieldVisitRoute;
  if (!state || String(state.jobId) !== String(job.id)) {
    SC.fieldVisitLoadRoute(job);
    return;
  }
  if (state.actual === "loading" || state.suggested === "loading") {
    SC.fieldVisitPaint();
    return;
  }
  if (!state.loadedAt || Date.now() - state.loadedAt > 30000) SC.fieldVisitLoadRoute(job, { keep: true });
  else SC.fieldVisitPaint();
};

SC.fieldHistoryGapSeconds = function () {
  var cfg = typeof SC.loadSalesSettings === "function" ? SC.loadSalesSettings() : {};
  var display = cfg.fieldTracking && cfg.fieldTracking.display;
  var n = Number(display && display.gapSeconds);
  if (!Number.isFinite(n) || n < 30) return 300;
  return n;
};

SC.fieldHistoryClock = function (ms) {
  if (!Number.isFinite(ms) || ms < 0) return "";
  var total = Math.floor(ms / 1000);
  var h = Math.floor(total / 3600);
  var m = Math.floor((total % 3600) / 60);
  if (h && m) return h + " hr " + m + " min";
  if (h) return h + " hr";
  if (m) return m + " min";
  return total + " sec";
};

SC.fieldHistorySpan = function (start, end) {
  var a = start ? Date.parse(String(start).replace(" ", "T")) : NaN;
  var b = end ? Date.parse(String(end).replace(" ", "T")) : NaN;
  if (!Number.isFinite(a) || !Number.isFinite(b) || b < a) return null;
  return b - a;
};

SC.fieldHistoryStatusText = function (status) {
  var raw = String(status || "");
  var key = raw.toLowerCase();
  if (!key) return { label: "", detail: "Status was not returned", tone: "" };
  if (key === "active") return { label: "Active", detail: "Active", tone: "ok" };
  if (key === "paused") return { label: "Paused", detail: "Paused", tone: "warn" };
  if (key === "completed" || key === "cancelled" || key === "stopped") return { label: "Stopped", detail: "Stopped", tone: "" };
  if (key === "failed") return { label: "Historical", detail: "Historical — Tracking ended unexpectedly", tone: "warn" };
  return { label: "Historical", detail: "Historical", tone: "" };
};

SC.fieldHistoryLabel = function (status) {
  return SC.fieldHistoryStatusText(status).label;
};

SC.fieldHistoryAccuracyBand = function (acc) {
  var n = typeof acc === "number" ? acc : Number(acc);
  if (acc == null || acc === "" || !Number.isFinite(n) || n < 0) return { key: "unknown", label: "Unknown" };
  if (n <= 25) return { key: "good", label: "Good" };
  if (n <= 50) return { key: "moderate", label: "Moderate" };
  if (n <= 100) return { key: "low", label: "Low" };
  return { key: "very-low", label: "Very low" };
};

SC.fieldHistoryAccuracyText = function (acc, kind) {
  if (kind === "invalid") return "Invalid";
  if (kind === "missing" || acc == null || acc === "") return "Unknown";
  if (typeof acc === "string" && acc.trim() === "") return "Unknown";
  if (typeof acc === "string" && !/^[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?$/.test(acc.trim())) return "Invalid";
  var n = typeof acc === "number" ? acc : Number(String(acc).trim());
  if (!Number.isFinite(n) || n < 0) return "Invalid";
  var shown = Math.round(n * 10) / 10;
  var text = (Math.abs(shown - Math.round(shown)) < 0.05 ? String(Math.round(shown)) : shown.toFixed(1)) + " m";
  return text + " · " + SC.fieldHistoryAccuracyBand(n).label;
};

SC.fieldHistoryPick = function (point, primary, alias) {
  if (point && Object.prototype.hasOwnProperty.call(point, primary)) return point[primary];
  if (point && Object.prototype.hasOwnProperty.call(point, alias)) return point[alias];
  return undefined;
};

SC.fieldHistoryFiniteCoord = function (raw) {
  if (raw == null || typeof raw === "boolean") return null;
  if (typeof raw === "string") {
    var text = raw.trim();
    if (!text || !/^[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?$/.test(text)) return null;
    var parsed = Number(text);
    return Number.isFinite(parsed) ? parsed : null;
  }
  if (typeof raw !== "number" || !Number.isFinite(raw)) return null;
  return raw;
};

SC.fieldHistoryReadAccuracy = function (point) {
  var hasMeters = point && Object.prototype.hasOwnProperty.call(point, "accuracy_meters");
  var raw = hasMeters ? point.accuracy_meters : (point && Object.prototype.hasOwnProperty.call(point, "accuracy") ? point.accuracy : undefined);
  if (raw == null || (typeof raw === "string" && raw.trim() === "")) return { acc: null, accKind: "missing" };
  if (typeof raw === "boolean") return { acc: null, accKind: "invalid" };
  if (typeof raw === "string" && !/^[-+]?(?:\d+\.?\d*|\.\d+)(?:[eE][-+]?\d+)?$/.test(raw.trim())) return { acc: null, accKind: "invalid" };
  var n = typeof raw === "number" ? raw : Number(String(raw).trim());
  if (!Number.isFinite(n) || n < 0) return { acc: null, accKind: "invalid" };
  return { acc: n, accKind: "value" };
};

SC.fieldHistoryMeters = function (a, b) {
  if (!a || !b || !a.valid || !b.valid) return null;
  var r = 6371000;
  var p1 = a.latN * Math.PI / 180;
  var p2 = b.latN * Math.PI / 180;
  var dLat = (b.latN - a.latN) * Math.PI / 180;
  var dLng = (b.lngN - a.lngN) * Math.PI / 180;
  var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(p1) * Math.cos(p2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
  return r * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
};

SC.fieldHistoryNormalize = function (point, index) {
  point = point || {};
  var rawLat = SC.fieldHistoryPick(point, "latitude", "lat");
  var rawLng = SC.fieldHistoryPick(point, "longitude", "lng");
  var latN = SC.fieldHistoryFiniteCoord(rawLat);
  var lngN = SC.fieldHistoryFiniteCoord(rawLng);
  var valid = latN != null && lngN != null && Math.abs(latN) <= 90 && Math.abs(lngN) <= 180 && !(latN === 0 && lngN === 0);
  var accuracy = SC.fieldHistoryReadAccuracy(point);
  var speedRaw = point.speed_mps != null && point.speed_mps !== "" ? point.speed_mps : null;
  var speed = speedRaw == null ? null : Number(speedRaw);
  if (speed != null && !Number.isFinite(speed)) speed = null;
  var validation = point.validation_status != null && point.validation_status !== "" ? String(point.validation_status) : "";
  var when = point.captured_at_device || point.received_at_server || point.captured_at || "";
  var time = when ? Date.parse(String(when).replace(" ", "T")) : NaN;
  return {
    index: index,
    sourceIndex: index,
    sourceSeq: index + 1,
    id: point.id,
    rawLat: rawLat,
    rawLng: rawLng,
    latN: valid ? latN : null,
    lngN: valid ? lngN : null,
    valid: valid,
    acc: accuracy.acc,
    accKind: accuracy.accKind,
    speed: speed,
    validation: validation,
    when: when,
    time: time,
    timeAnomaly: false,
    excludeLine: /reject|invalid|fail|discard/i.test(validation) || (accuracy.accKind === "value" && accuracy.acc > 100),
    continuity: ""
  };
};

SC.fieldHistoryPrepare = function (rawPoints, gapSeconds) {
  var gapMs = (Number(gapSeconds) > 0 ? Number(gapSeconds) : 300) * 1000;
  var points = (rawPoints || []).map(function (raw, i) {
    return SC.fieldHistoryNormalize(raw, i);
  });
  var maxTime = null;
  points.forEach(function (p) {
    if (maxTime != null && Number.isFinite(p.time) && p.time + 1000 < maxTime) p.timeAnomaly = true;
    if (Number.isFinite(p.time) && (maxTime == null || p.time > maxTime)) maxTime = p.time;
  });
  points.sort(function (a, b) {
    var at = Number.isFinite(a.time) ? a.time : Infinity;
    var bt = Number.isFinite(b.time) ? b.time : Infinity;
    if (at !== bt) return at - bt;
    return (Number(a.id) || 0) - (Number(b.id) || 0);
  });
  points.forEach(function (p, i) { p.index = i; });
  var gaps = [];
  var segments = [];
  var segment = [];
  var breakSegment = function () {
    if (segment.length) segments.push(segment);
    segment = [];
  };
  var addPoint = function (p) {
    if (p.valid && !p.excludeLine && !p.timeAnomaly) segment.push([p.latN, p.lngN]);
  };
  points.forEach(function (p, i) {
    if (!i) {
      p.continuity = !p.valid ? "Invalid coordinate" : (p.timeAnomaly ? "Source timestamp is out of order" : "Start");
      addPoint(p);
      return;
    }
    var prev = points[i - 1];
    var reason = "";
    if (!prev.valid || !p.valid) reason = "Invalid coordinate";
    else if (!Number.isFinite(prev.time) || !Number.isFinite(p.time)) reason = "Timestamp unavailable";
    else if (p.timeAnomaly) reason = "Source timestamp is out of order";
    else if (p.time - prev.time > gapMs) reason = "GPS reporting gap";
    else if (prev.excludeLine || p.excludeLine) reason = "Left off the drawn route";
    else {
      var dist = SC.fieldHistoryMeters(prev, p);
      var dt = (p.time - prev.time) / 1000;
      if (dist != null && ((dt > 0 && dist / dt > 55) || (dt <= 1 && dist > 150))) reason = "Implausible jump";
    }
    if (reason) {
      p.continuity = reason;
      if (reason === "GPS reporting gap") {
        gaps.push({
          n: gaps.length + 1,
          from: prev,
          to: p,
          ms: p.time - prev.time
        });
      }
      breakSegment();
    } else {
      p.continuity = "Continuous";
    }
    addPoint(p);
  });
  breakSegment();
  return { points: points, gaps: gaps, segments: segments };
};

SC.fieldHistoryEntries = function (pack) {
  pack = pack || {};
  var seen = {};
  var rows = [];
  (pack.jobs || []).concat(pack.my_jobs || []).forEach(function (job) {
    var id = SC.verifiedTrackingSessionId(job);
    if (!id || seen[id]) return;
    seen[id] = true;
    rows.push({
      trackingId: id,
      title: job.title || job.site_name || ("Visit " + job.id),
      owner: job.owner || ""
    });
  });
  return rows;
};

SC.fieldHistoryVisit = function (id) {
  var rows = SC.fieldHistoryEntries(SC.fieldFoPack ? SC.fieldFoPack() : {});
  var i;
  for (i = 0; i < rows.length; i++) {
    if (rows[i].trackingId === id) return rows[i];
  }
  return null;
};

SC.fieldHistoryHtml = function (pack) {
  var rows = SC.fieldHistoryEntries(pack);
  var list = rows.length
    ? '<div class="fh-table-scroll fh-list-scroll"><table class="data"><thead><tr><th>Sales visit</th><th>Employee</th><th>Tracking session</th><th>Status</th><th>Started</th><th>Last GPS</th><th></th></tr></thead><tbody>' +
      rows.map(function (row) {
        return "<tr><td>" + SC.esc(row.title) + "</td><td>" + SC.esc(row.owner || "—") + "</td><td>" + row.trackingId +
          '</td><td id="fhStatus-' + row.trackingId + '">Loading status</td><td id="fhStart-' + row.trackingId + '">—</td><td id="fhGps-' + row.trackingId + '">—</td><td>' +
          '<button type="button" class="btn btn-primary btn-sm" data-action="field-history-open" data-tracking-session="' + row.trackingId + '">View Route</button></td></tr>';
      }).join("") + "</tbody></table></div>"
    : '<p class="hfo-empty">No loaded Sales visit has a Tracking session id. Enter a Tracking session id you already have. A field-work record number is not accepted here.</p>';
  return '<section class="card" id="fieldHistory"><div class="card-h">Session history</div><div class="card-b">' +
    '<p class="page-sub" id="fieldHistoryIntro">Closed Tracking sessions stay in this list when Live Tracking has no active session. The list uses Sales visits that already store a Tracking session id, up to the 200 visits returned by the field-work API. A session that was never saved on one of those visits can still be opened by its Tracking session id.</p>' +
    '<div id="fieldHistoryOpen" class="fh-open">' +
      '<label class="field">Tracking session id<input class="input" id="fieldHistoryId" inputmode="numeric" placeholder="Tracking session id"></label>' +
      '<button type="button" class="btn btn-primary" data-action="field-history-open">Open session</button>' +
    "</div>" +
    '<div id="fieldHistoryList">' + list + "</div>" +
    '<div id="fieldHistoryResult"></div></div></section>';
};

SC.fieldHistoryVisible = function () {
  var view = SC.state && SC.state.fieldHistoryView;
  if (!view || !view.prepared) return [];
  var q = String(view.query || "").trim().toLowerCase();
  if (!q) return view.prepared.points;
  return view.prepared.points.filter(function (p) {
    return String(p.index + 1).indexOf(q) >= 0 || String(p.when || "").toLowerCase().indexOf(q) >= 0;
  });
};

SC.fieldHistoryReportedDistance = function (session) {
  session = session || {};
  var route = session.route_distance_meters;
  var plain = session.distance_meters;
  if (route != null && route !== "" && Number.isFinite(Number(route))) {
    return { value: Math.round(Number(route)) + " m", note: "Distance returned by Tracking." };
  }
  if (plain != null && plain !== "" && Number.isFinite(Number(plain))) {
    return { value: Math.round(Number(plain)) + " m", note: "Distance returned by Tracking. Sales did not recalculate it." };
  }
  return { value: "—", note: "Tracking did not return a distance for this session." };
};

SC.fieldHistoryCard = function (label, value, note) {
  return '<article class="fh-card"><span>' + SC.esc(label) + "</span><strong>" + SC.esc(value) + "</strong><small>" + SC.esc(note) + "</small></article>";
};

SC.fieldHistoryLegend = function (view) {
  var prepared = view.prepared;
  var items = [];
  if (prepared.points.some(function (p) { return p.valid; })) items.push(["start", "Start"]);
  if (prepared.segments.some(function (seg) { return seg.length > 1; })) items.push(["route", "Recorded route"]);
  if (prepared.gaps.length) items.push(["gap", "GPS reporting gap"]);
  if (prepared.points.length > 1 && prepared.points[prepared.points.length - 1].valid) items.push(["end", "End"]);
  if (view.selectedIndex >= 0) items.push(["selected", "Selected GPS point"]);
  if (prepared.points.some(function (p) { return p.acc != null && p.acc > 50; })) items.push(["low", "Low-accuracy sample"]);
  if (!items.length) return "";
  return '<ul class="fh-legend">' + items.map(function (item) {
    return '<li><i class="fh-swatch fh-swatch-' + item[0] + '" aria-hidden="true"></i>' + item[1] + "</li>";
  }).join("") + "</ul>";
};

SC.fieldHistoryRenderInspector = function () {
  var node = document.getElementById("fhInspector");
  var view = SC.state && SC.state.fieldHistoryView;
  if (!node || !view) return;
  var point = view.prepared.points[view.selectedIndex];
  if (!point) {
    node.innerHTML = '<p class="page-sub">' + SC.esc(view.selectionNote || "Select a GPS point to see its time, coordinates, and accuracy.") + "</p>";
    return;
  }
  node.innerHTML = "<p><strong>Point " + (point.index + 1) + "</strong> · " + SC.esc(point.when || "Timestamp unavailable") +
    " · source " + point.sourceSeq + (point.id != null && point.id !== "" ? " · id " + SC.esc(point.id) : "") + "</p>" +
    "<p>" + SC.esc(point.valid ? (point.latN + ", " + point.lngN) : "Invalid coordinate") + "</p>" +
    "<p>Accuracy " + SC.esc(SC.fieldHistoryAccuracyText(point.acc, point.accKind)) +
    " · Speed " + SC.esc(point.speed == null ? "—" : (Math.round(point.speed * 10) / 10 + " m/s")) +
    " · Validation " + SC.esc(point.validation || "—") + "</p>" +
    "<p>" + SC.esc(point.continuity || "—") + "</p>" +
    (view.showAccuracy !== false && point.acc != null && point.acc > 0
      ? '<p class="page-sub">The circle is the approximate reported location uncertainty. It is not a boundary around the employee.</p>'
      : "");
};

SC.fieldHistoryRenderTable = function () {
  var body = document.getElementById("fhPointBody");
  var pager = document.getElementById("fhPager");
  var view = SC.state && SC.state.fieldHistoryView;
  if (!body || !view) return;
  var visible = SC.fieldHistoryVisible();
  var pageSize = 20;
  var pages = Math.max(1, Math.ceil(visible.length / pageSize));
  if (view.page >= pages) view.page = pages - 1;
  if (view.page < 0) view.page = 0;
  var slice = visible.slice(view.page * pageSize, view.page * pageSize + pageSize);
  body.innerHTML = slice.length ? slice.map(function (p) {
    var selected = p.index === view.selectedIndex ? " is-selected" : "";
    return '<tr id="fhRow-' + p.index + '" class="fh-row' + selected + '" tabindex="0" data-action="field-history-point" data-index="' + p.index + '">' +
      "<td>" + (p.index + 1) + "</td><td>" + SC.esc(p.when || "—") + "</td><td>" + SC.esc(p.valid ? p.latN : "Invalid coordinate") +
      "</td><td>" + SC.esc(p.valid ? p.lngN : "Invalid coordinate") + "</td><td>" + SC.esc(SC.fieldHistoryAccuracyText(p.acc, p.accKind)) +
      "</td><td>" + SC.esc(p.speed == null ? "—" : (Math.round(p.speed * 10) / 10 + " m/s")) +
      "</td><td>" + SC.esc(p.validation || "—") + "</td><td>" + SC.esc(p.continuity || "—") + "</td></tr>";
  }).join("") : '<tr><td colspan="8">No GPS point matches that search. The returned history is still loaded.</td></tr>';
  if (pager) {
    pager.innerHTML = '<span>Showing ' + (slice.length ? (view.page * pageSize + 1) : 0) + "–" + (view.page * pageSize + slice.length) + " of " + visible.length + "</span>" +
      '<button type="button" class="btn btn-sm" data-action="field-history-page" data-page="' + (view.page - 1) + '"' + (view.page <= 0 ? " disabled" : "") + ">Previous</button>" +
      '<button type="button" class="btn btn-sm" data-action="field-history-page" data-page="' + (view.page + 1) + '"' + (view.page >= pages - 1 ? " disabled" : "") + ">Next</button>";
  }
  var scroller = document.getElementById("fhTableScroll");
  var row = document.getElementById("fhRow-" + view.selectedIndex);
  if (scroller && row) scroller.scrollTop = Math.max(0, row.offsetTop - 36);
};

SC.fieldHistoryPaintMap = function (opts) {
  opts = opts || {};
  var view = SC.state && SC.state.fieldHistoryView;
  if (!view || !view.map || !window.L) return;
  var map = view.map;
  if (map._fhPainting) return;
  map._fhPainting = true;
  var refit = false;
  try {
    if (view.layer) {
      try { map.removeLayer(view.layer); } catch (e) {}
    }
    var L = window.L;
    var group = L.layerGroup();
    var prepared = view.prepared;
    prepared.segments.forEach(function (seg) {
      if (seg.length > 1) L.polyline(seg, { color: "#0d9488", weight: 4, opacity: 0.92 }).addTo(group);
    });
    var pin = function (latlng, kind, title, index) {
      var marker = L.marker(latlng, {
        keyboard: true,
        title: title,
        alt: title,
        zIndexOffset: kind === "selected" ? 900 : 500,
        icon: L.divIcon({
          className: "fh-pin fh-pin-" + kind,
          html: "<span>" + title + "</span>",
          iconSize: kind === "selected" ? [22, 22] : [18, 18],
          iconAnchor: kind === "selected" ? [11, 11] : [9, 9]
        })
      });
      marker.on("click", function () { SC.fieldHistorySelect(index, { fromMap: true }); });
      marker.addTo(group);
    };
    var points = prepared.points;
    if (points.length && points[0].valid) pin([points[0].latN, points[0].lngN], "start", "Start", points[0].index);
    var last = points.length ? points[points.length - 1] : null;
    if (last && last.valid && points.length > 1) pin([last.latN, last.lngN], "end", "End", last.index);
    prepared.gaps.forEach(function (gap) {
      [gap.from, gap.to].forEach(function (p) {
        if (p && p.valid) pin([p.latN, p.lngN], "gap", "Gap", p.index);
      });
    });
    var showDots = !!view.showPoints || map.getZoom() >= 16;
    if (showDots) {
      var bounds = map.getBounds();
      var drawn = 0;
      points.forEach(function (p) {
        if (!p.valid || p.index === view.selectedIndex || drawn >= 200) return;
        if (!view.showPoints && !bounds.contains([p.latN, p.lngN])) return;
        drawn += 1;
        L.circleMarker([p.latN, p.lngN], {
          radius: p.acc != null && p.acc > 50 ? 4 : 3,
          color: p.acc != null && p.acc > 50 ? "#e37400" : "#0f766e",
          weight: 1,
          fillOpacity: 0.9
        }).on("click", function () { SC.fieldHistorySelect(p.index, { fromMap: true }); }).addTo(group);
      });
    }
    var selected = points[view.selectedIndex];
    if (selected && selected.valid) {
      pin([selected.latN, selected.lngN], "selected", "Selected", selected.index);
      if (view.showAccuracy !== false && selected.acc != null && selected.acc > 0) {
        L.circle([selected.latN, selected.lngN], {
          radius: selected.acc,
          color: "#e37400",
          weight: 1,
          dashArray: "4 4",
          fillColor: "#e37400",
          fillOpacity: 0.12
        }).addTo(group).bindTooltip("Approximate reported location uncertainty", { sticky: true });
      }
    }
    group.addTo(map);
    view.layer = group;
    SC._fieldMapLayers = SC._fieldMapLayers || {};
    SC._fieldMapLayers.fieldHistoryMap = group;
    if (opts.fit) {
      var fit = [];
      points.forEach(function (p) { if (p.valid) fit.push([p.latN, p.lngN]); });
      if (fit.length) {
        try { map.fitBounds(fit, { padding: [28, 28], maxZoom: 16 }); } catch (e2) {}
        refit = true;
      }
    } else if (opts.focus && opts.focus.valid) {
      map.setView([opts.focus.latN, opts.focus.lngN], Math.max(map.getZoom(), 16));
      refit = true;
    }
  } finally {
    map._fhPainting = false;
  }
  if (refit) SC.fieldHistoryPaintMap();
};

SC.fieldHistorySelect = function (index, opts) {
  opts = opts || {};
  var view = SC.state && SC.state.fieldHistoryView;
  if (!view || !view.prepared || !view.prepared.points[index]) return;
  var pos = -1;
  var visible = SC.fieldHistoryVisible();
  visible.forEach(function (p, i) { if (p.index === index) pos = i; });
  if (pos < 0) {
    view.query = "";
    var input = document.getElementById("fhSearch");
    if (input) input.value = "";
    pos = index;
  }
  view.selectedIndex = index;
  view.selectedId = view.prepared.points[index].id;
  view.selectionNote = "";
  view.page = Math.floor(pos / 20);
  SC.fieldHistoryRenderTable();
  SC.fieldHistoryRenderInspector();
  var legend = document.getElementById("fhLegend");
  if (legend) legend.innerHTML = SC.fieldHistoryLegend(view);
  if (opts.keepView || !view.prepared.points[index].valid) SC.fieldHistoryPaintMap();
  else SC.fieldHistoryPaintMap({ focus: view.prepared.points[index] });
};

SC.fieldHistoryCommand = function (cmd, value) {
  var view = SC.state && SC.state.fieldHistoryView;
  if (!view) return;
  if (cmd === "fit") {
    SC.fieldHistoryPaintMap({ fit: true });
    return;
  }
  if (cmd === "first" && view.prepared.points.length) {
    SC.fieldHistorySelect(0);
    return;
  }
  if (cmd === "last" && view.prepared.points.length) {
    SC.fieldHistorySelect(view.prepared.points.length - 1);
    return;
  }
  if (cmd === "reset") {
    view.selectedIndex = -1;
    view.selectedId = null;
    view.selectionNote = "";
    SC.fieldHistoryRenderTable();
    SC.fieldHistoryRenderInspector();
    var legend = document.getElementById("fhLegend");
    if (legend) legend.innerHTML = SC.fieldHistoryLegend(view);
    SC.fieldHistoryPaintMap();
    return;
  }
  if (cmd === "points") {
    view.showPoints = !view.showPoints;
    var pointBtn = document.getElementById("fhPointToggle");
    if (pointBtn) pointBtn.textContent = view.showPoints ? "Hide route points" : "Show route points";
    SC.fieldHistoryPaintMap();
    return;
  }
  if (cmd === "accuracy") {
    view.showAccuracy = view.showAccuracy === false;
    var accBtn = document.getElementById("fhAccuracyToggle");
    if (accBtn) accBtn.textContent = view.showAccuracy === false ? "Show accuracy circle" : "Hide accuracy circle";
    SC.fieldHistoryRenderInspector();
    SC.fieldHistoryPaintMap();
    return;
  }
  if (cmd === "search") {
    view.query = String(value || "");
    view.page = 0;
    SC.fieldHistoryRenderTable();
    return;
  }
  if (cmd === "page") {
    view.page = Number(value) || 0;
    SC.fieldHistoryRenderTable();
    return;
  }
  if (cmd === "gap") {
    var gap = view.prepared.gaps[(Number(value) || 1) - 1];
    if (!gap || !view.map) return;
    var pair = [gap.from, gap.to].filter(function (p) { return p && p.valid; });
    view.map._fhPainting = true;
    try {
      if (pair.length === 2) view.map.fitBounds([[pair[0].latN, pair[0].lngN], [pair[1].latN, pair[1].lngN]], { padding: [48, 48], maxZoom: 16 });
      else if (pair.length === 1) view.map.setView([pair[0].latN, pair[0].lngN], 16);
    } catch (e) {}
    view.map._fhPainting = false;
    SC.fieldHistorySelect(gap.to.index, { keepView: true });
  }
};

SC.fieldHistoryBind = function () {
  var search = document.getElementById("fhSearch");
  if (search && !search._fhBound) {
    search._fhBound = true;
    search.addEventListener("input", function () { SC.fieldHistoryCommand("search", search.value); });
  }
  var body = document.getElementById("fhPointBody");
  if (body && !body._fhBound) {
    body._fhBound = true;
    body.addEventListener("keydown", function (e) {
      if (e.key !== "Enter" && e.key !== " ") return;
      var row = e.target.closest ? e.target.closest("[data-index]") : null;
      if (!row) return;
      e.preventDefault();
      SC.fieldHistorySelect(Number(row.getAttribute("data-index")));
    });
  }
};

SC.fieldHistoryFindPoint = function (points, id) {
  if (id == null || id === "") return -1;
  var i;
  for (i = 0; i < (points || []).length; i++) {
    if (points[i].id != null && points[i].id !== "" && String(points[i].id) === String(id)) return i;
  }
  return -1;
};

SC.fieldHistoryApply = function (id, data, opts) {
  opts = opts || {};
  var box = document.getElementById("fieldHistoryResult");
  if (!box) return;
  var session = (data && data.session) || {};
  var rawPoints = (data && data.points) || [];
  var proofs = (data && data.proofs) || [];
  var gapSeconds = SC.fieldHistoryGapSeconds();
  var prepared = SC.fieldHistoryPrepare(rawPoints, gapSeconds);
  var previous = SC.state.fieldHistoryView || {};
  var keep = !!(opts.keepMap && previous.map && document.getElementById("fieldHistoryMap") && previous.sessionId === id);
  var selected = -1;
  var selectionNote = "";
  if (opts.preserveSelection && previous.selectedIndex >= 0) {
    var wantedId = previous.selectedId;
    if ((wantedId == null || wantedId === "") && previous.prepared && previous.prepared.points[previous.selectedIndex]) {
      wantedId = previous.prepared.points[previous.selectedIndex].id;
    }
    if (wantedId == null || wantedId === "") {
      selectionNote = "The previously selected GPS point had no id, so the selection was cleared.";
    } else {
      selected = SC.fieldHistoryFindPoint(prepared.points, wantedId);
      if (selected < 0) selectionNote = "The previously selected GPS point is not in this response.";
    }
  }
  var view = {
    sessionId: id,
    session: session,
    proofs: proofs,
    prepared: prepared,
    gapSeconds: gapSeconds,
    truncated: rawPoints.length >= 5000,
    selectedIndex: selected,
    selectedId: selected >= 0 ? prepared.points[selected].id : null,
    selectionNote: selectionNote,
    showPoints: keep ? !!previous.showPoints : false,
    showAccuracy: keep ? previous.showAccuracy !== false : true,
    query: keep ? (previous.query || "") : "",
    page: keep ? (previous.page || 0) : 0,
    map: keep ? previous.map : null,
    layer: keep ? previous.layer : null
  };
  SC.state.fieldHistoryView = view;
  var list = document.getElementById("fieldHistoryList");
  var opener = document.getElementById("fieldHistoryOpen");
  if (list) list.hidden = true;
  if (opener) opener.hidden = true;
  var status = SC.fieldHistoryStatusText(session.status);
  var visit = SC.fieldHistoryVisit(id);
  var employee = session.display_name || session.employee_name || (visit && visit.owner) || "—";
  var endStamp = session.ended_at || "";
  var elapsedMs = SC.fieldHistorySpan(session.started_at, endStamp || session.last_seen_at || "");
  var elapsedNote = endStamp
    ? "Clock time from session start to the end time Tracking returned. This is not travel time or stationary time."
    : (session.last_seen_at ? "Clock time from session start through the last GPS time. This is not travel time or stationary time." : "Tracking did not return enough times to measure this.");
  var distance = SC.fieldHistoryReportedDistance(session);
  var bands = { good: 0, moderate: 0, low: 0, veryLow: 0, unknown: 0 };
  prepared.points.forEach(function (p) {
    var key = SC.fieldHistoryAccuracyBand(p.acc).key;
    if (key === "very-low") bands.veryLow += 1;
    else if (bands[key] != null) bands[key] += 1;
    else bands.unknown += 1;
  });
  var accParts = [];
  if (bands.good) accParts.push(bands.good + " good");
  if (bands.moderate) accParts.push(bands.moderate + " moderate");
  if (bands.low) accParts.push(bands.low + " low");
  if (bands.veryLow) accParts.push(bands.veryLow + " very low");
  if (bands.unknown) accParts.push(bands.unknown + " unknown");
  var accValue = prepared.points.length ? (accParts.join(", ") || "—") : "—";
  var accNote = prepared.points.length
    ? "Counts use the points in this response. The bands are display labels. Each row still shows the reported metres."
    : "Tracking did not return GPS points for this session.";
  var gapNote = "Intervals longer than " + Math.round(gapSeconds / 60) + " minutes between saved GPS times. Location was unavailable. This is not confirmed stationary time.";
  if (view.truncated) gapNote += " This summary covers the returned points only.";
  var cards = SC.fieldHistoryCard("Session start", session.started_at || "—", "Time returned by Tracking.") +
    SC.fieldHistoryCard("Session end", endStamp || "—", endStamp ? "End time returned by Tracking." : "Tracking did not return an end time.") +
    SC.fieldHistoryCard("Last successful GPS", session.last_seen_at || "—", session.last_lat != null && session.last_lat !== "" ? (session.last_lat + ", " + session.last_lng + " · " + SC.fieldHistoryAccuracyText(session.last_accuracy_meters)) : "Tracking did not return a last GPS position.") +
    SC.fieldHistoryCard("Elapsed session time", elapsedMs == null ? "—" : SC.fieldHistoryClock(elapsedMs), elapsedNote) +
    SC.fieldHistoryCard("GPS records", String(prepared.points.length), view.truncated ? "Only the earliest 5,000 GPS points were returned. Newer history may be unavailable." : "Points returned for this session.") +
    SC.fieldHistoryCard("Tracking-reported distance", distance.value, distance.note) +
    SC.fieldHistoryCard("GPS reporting gaps", prepared.gaps.length ? String(prepared.gaps.length) : "None", gapNote) +
    SC.fieldHistoryCard("Location accuracy", accValue, accNote);
  var gapRows = prepared.gaps.map(function (gap) {
    return "<tr><td>" + gap.n + "</td><td>" + SC.esc(gap.from.when || "—") + "</td><td>" + SC.esc(gap.to.when || "—") +
      "</td><td>GPS reporting interrupted — " + SC.esc(SC.fieldHistoryClock(gap.ms)) + "</td><td>" +
      '<button type="button" class="btn btn-sm" data-action="field-history-gap" data-gap="' + gap.n + '">Inspect on map</button></td></tr>';
  }).join("");
  var proofHtml = proofs.length ? proofs.map(function (proof) {
    var name = proof.file_original_name || proof.file_stored_name || proof.proof_type || ("Proof " + (proof.id || ""));
    var when = proof.captured_at_device || proof.uploaded_at_server || "";
    var where = proof.latitude != null && proof.latitude !== "" && proof.longitude != null && proof.longitude !== "" ? (" · " + proof.latitude + ", " + proof.longitude) : "";
    return "<p>" + SC.esc(proof.proof_type || "Proof") + " · " + SC.esc(name) + (when ? " · " + SC.esc(when) : "") + SC.esc(where) +
      (proof.accuracy_meters != null && proof.accuracy_meters !== "" ? " · " + SC.esc(SC.fieldHistoryAccuracyText(Number(proof.accuracy_meters))) : "") +
      (proof.verification_status ? " · " + SC.esc(proof.verification_status) : "") +
      (proof.remarks ? " · " + SC.esc(proof.remarks) : "") + "</p>";
  }).join("") : '<p class="page-sub">No proof files were returned for this Tracking session.</p>';
  var head = '<div class="fh-head" id="fhHead"><div><p class="fh-kicker">Session history / Session detail</p><h2>' + SC.esc(visit && visit.title ? visit.title : ("Tracking session " + id)) + "</h2>" +
    "<p>" + SC.esc(employee) + " · Tracking session " + id +
    (session.session_no ? " · " + SC.esc(session.session_no) : "") +
    (visit ? "" : " · No loaded Sales visit stores this Tracking session id.") + "</p>" +
    '<p><span class="hfo-badge ' + status.tone + '">' + SC.esc(status.label || "Status was not returned") + "</span> " +
    '<span class="page-sub">' + SC.esc(status.detail) + (session.status ? " · Tracking status " + SC.esc(session.status) : "") + "</span></p></div>" +
    '<div class="fh-actions"><button type="button" class="btn" data-action="field-history-back">Back to Session History</button>' +
    '<button type="button" class="btn" data-action="field-history-refresh">Refresh route</button>' +
    '<button type="button" class="btn btn-primary" data-action="field-history-fit">Fit route</button></div></div>';
  var controls = '<div class="fh-controls" id="fhControls">' +
    '<button type="button" class="btn btn-sm" data-action="field-history-first">Focus first GPS point</button>' +
    '<button type="button" class="btn btn-sm" data-action="field-history-last">Focus last GPS point</button>' +
    '<button type="button" class="btn btn-sm" data-action="field-history-reset">Reset selection</button>' +
    '<button type="button" class="btn btn-sm" id="fhPointToggle" data-action="field-history-points">' + (view.showPoints ? "Hide route points" : "Show route points") + "</button>" +
    '<button type="button" class="btn btn-sm" id="fhAccuracyToggle" data-action="field-history-accuracy">' + (view.showAccuracy === false ? "Show accuracy circle" : "Hide accuracy circle") + "</button>" +
    "</div>";
  var banner = view.truncated ? '<p class="fh-banner" id="fhBanner">Only the earliest 5,000 GPS points were returned. Newer history may be unavailable. The route and gap summary below are not a complete session.</p>' : '<p id="fhBanner" hidden></p>';
  var gapsHtml = '<div id="fhGaps"><h3>GPS reporting gaps</h3>' +
    (prepared.gaps.length
      ? '<div class="fh-table-scroll"><table class="data"><thead><tr><th>#</th><th>Last recorded GPS</th><th>Next recorded GPS</th><th>Missing interval</th><th></th></tr></thead><tbody>' + gapRows + "</tbody></table></div>"
      : '<p class="page-sub">No GPS reporting gap over ' + Math.round(gapSeconds / 60) + " minutes was found in the returned points.</p>") +
    "</div>";
  var tableHtml = '<div class="fh-tools"><label class="field">Find a point<input class="input" id="fhSearch" value="' + SC.esc(view.query) + '" placeholder="Point number or timestamp"></label></div>' +
    '<div class="fh-table-scroll" id="fhTableScroll"><table class="data fh-points"><thead><tr><th>Sequence</th><th>GPS timestamp</th><th>Latitude</th><th>Longitude</th><th>Accuracy</th><th>Speed</th><th>Validation</th><th>Continuity</th></tr></thead><tbody id="fhPointBody"></tbody></table></div>' +
    '<div class="fh-pager" id="fhPager"></div>';
  if (!keep) {
    if (SC._fieldMaps && SC._fieldMaps.fieldHistoryMap) {
      try { SC._fieldMaps.fieldHistoryMap.off(); SC._fieldMaps.fieldHistoryMap.remove(); } catch (e) {}
      delete SC._fieldMaps.fieldHistoryMap;
    }
    box.innerHTML = head + banner + '<div class="fh-cards" id="fhCards">' + cards + "</div>" + controls +
      '<div id="fhLegend">' + SC.fieldHistoryLegend(view) + "</div>" +
      '<div class="field-map" id="fieldHistoryMap" role="application" aria-label="Recorded route map"></div>' +
      gapsHtml + '<div class="fh-inspector" id="fhInspector" aria-live="polite"></div>' + tableHtml +
      '<div id="fhProof"><h3>Proof</h3>' + proofHtml + "</div>";
    view.map = window.L && document.getElementById("fieldHistoryMap") ? SC.getOrCreateMap("fieldHistoryMap") : null;
    if (view.map && !view.map._fhBound) {
      view.map._fhBound = true;
      view.map.on("moveend", function () {
        if (view.map._fhPainting) return;
        if (!SC.state || !SC.state.fieldHistoryView || SC.state.fieldHistoryView.map !== view.map) return;
        SC.fieldHistoryPaintMap();
      });
    }
    SC.state.fieldHistoryView = view;
    SC.fieldHistoryPaintMap({ fit: selected < 0 });
    if (selected >= 0) SC.fieldHistorySelect(selected, { keepView: true });
  } else {
    var center = view.map.getCenter();
    var zoom = view.map.getZoom();
    document.getElementById("fhHead").outerHTML = head;
    var bannerNode = document.getElementById("fhBanner");
    if (bannerNode) bannerNode.outerHTML = banner;
    document.getElementById("fhCards").innerHTML = cards;
    document.getElementById("fhControls").outerHTML = controls;
    document.getElementById("fhLegend").innerHTML = SC.fieldHistoryLegend(view);
    document.getElementById("fhGaps").outerHTML = gapsHtml;
    document.getElementById("fhProof").innerHTML = "<h3>Proof</h3>" + proofHtml;
    var oldSearch = view.query;
    var tools = box.querySelector(".fh-tools");
    if (tools) tools.outerHTML = tableHtml.split('<div class="fh-table-scroll"')[0];
    view.map._fhPainting = true;
    view.map.setView(center, zoom, { animate: false });
    view.map._fhPainting = false;
    SC.state.fieldHistoryView = view;
    SC.fieldHistoryPaintMap();
    view.query = oldSearch;
    if (selected >= 0) SC.fieldHistorySelect(selected, { keepView: true });
  }
  SC.fieldHistoryRenderTable();
  SC.fieldHistoryRenderInspector();
  SC.fieldHistoryBind();
  var badge = document.getElementById("fhStatus-" + id);
  if (badge) badge.textContent = status.label ? (status.detail) : "Status was not returned";
};

SC.fieldOpenHistory = function (raw, opts) {
  opts = opts || {};
  var id = SC.fieldPositiveId(raw);
  var box = document.getElementById("fieldHistoryResult");
  if (!id) {
    if (box) box.innerHTML = '<p class="page-sub">Enter a Tracking session id. A field-work record number is not a Tracking session.</p>';
    return;
  }
  if (!SC.trackingApi) return;
  var input = document.getElementById("fieldHistoryId");
  if (input) input.value = String(id);
  var keep = !!(opts.refresh && SC.state.fieldHistoryView && SC.state.fieldHistoryView.sessionId === id && document.getElementById("fieldHistoryMap"));
  if (!opts.refresh && SC.state.fieldHistoryCache && SC.state.fieldHistoryCache[id]) {
    SC.fieldHistoryApply(id, SC.state.fieldHistoryCache[id], { keepMap: false });
    return;
  }
  if (SC._fieldHistoryAbort) {
    try { SC._fieldHistoryAbort.abort(); } catch (e) {}
  }
  var abort = typeof AbortController === "function" ? new AbortController() : null;
  SC._fieldHistoryAbort = abort;
  var gen = (SC._fieldHistoryGen || 0) + 1;
  SC._fieldHistoryGen = gen;
  if (box && !keep) box.innerHTML = '<p class="page-sub">Loading Tracking session ' + id + "…</p>";
  SC.trackingApi("map.php", "route", { session_id: id, limit: 5000 }, abort && abort.signal).then(function (data) {
    if (gen !== SC._fieldHistoryGen) return;
    var session = data && data.session;
    if (!session || SC.fieldPositiveId(session.id) !== id) {
      if (box) box.innerHTML = '<p class="page-sub">Tracking did not return session ' + id + ".</p>";
      return;
    }
    SC.state.fieldHistoryCache = SC.state.fieldHistoryCache || {};
    SC.state.fieldHistoryCache[id] = data;
    SC.fieldHistoryApply(id, data, { keepMap: keep, preserveSelection: !!opts.refresh });
  }).catch(function (err) {
    if (err && err.name === "AbortError") return;
    if (gen !== SC._fieldHistoryGen) return;
    if (box) box.innerHTML = '<p class="page-sub">' + SC.esc((err && err.message) || "Tracking did not return this session.") + "</p>";
  });
};

SC.fieldHistoryMetaStore = function () {
  SC.state = SC.state || {};
  SC.state.fieldHistoryMeta = SC.state.fieldHistoryMeta || {};
  return SC.state.fieldHistoryMeta;
};

SC.fieldHistoryPaintMeta = function (id) {
  var meta = SC.fieldHistoryMetaStore()[id];
  var statusNode = document.getElementById("fhStatus-" + id);
  var startNode = document.getElementById("fhStart-" + id);
  var gpsNode = document.getElementById("fhGps-" + id);
  if (!meta || !statusNode) return;
  if (meta.failed) {
    statusNode.textContent = "Status unavailable";
    return;
  }
  if (!meta.ok) return;
  var session = meta.session || {};
  var status = SC.fieldHistoryStatusText(session.status);
  statusNode.textContent = session.status ? status.detail : "Status was not returned";
  if (startNode) startNode.textContent = session.started_at || "—";
  if (gpsNode) gpsNode.textContent = session.last_seen_at || "—";
};

SC.fieldHistoryRowWanted = function (id) {
  var node = document.getElementById("fhStatus-" + id);
  if (!node || !node.getBoundingClientRect) return false;
  var scroller = node.closest ? node.closest(".fh-list-scroll") : null;
  if (scroller && scroller.offsetParent === null) return false;
  var rect = node.getBoundingClientRect();
  if (!rect || (rect.width === 0 && rect.height === 0)) return false;
  var box = scroller && scroller.getBoundingClientRect ? scroller.getBoundingClientRect() : { top: 0, bottom: 800 };
  var height = Math.max(120, (box.bottom || 0) - (box.top || 0));
  return rect.bottom >= box.top - height && rect.top <= box.bottom + height;
};

SC.fieldHistoryPump = function () {
  var wait = SC._fieldHistoryWait || [];
  var meta = SC.fieldHistoryMetaStore();
  var limit = 4;
  while ((SC._fieldHistoryActive || 0) < limit && wait.length) {
    var row = wait.shift();
    var current = meta[row.trackingId];
    if (current && (current.ok || current.failed || current.pending)) continue;
    meta[row.trackingId] = { pending: true };
    SC._fieldHistoryActive = (SC._fieldHistoryActive || 0) + 1;
    (function (id) {
      SC.trackingApi("sessions.php", "show", { session_id: id }).then(function (data) {
        meta[id] = { ok: true, session: (data && data.session) || {} };
        SC.fieldHistoryPaintMeta(id);
      }, function () {
        meta[id] = { failed: true };
        SC.fieldHistoryPaintMeta(id);
      }).then(function () {
        SC._fieldHistoryActive = Math.max(0, (SC._fieldHistoryActive || 1) - 1);
        SC.fieldHistoryPump();
      });
    })(row.trackingId);
  }
};

SC.fieldHydrateHistory = function () {
  var list = document.getElementById("fieldHistoryList");
  var scroller = list && list.querySelector ? list.querySelector(".fh-list-scroll") : null;
  if (scroller && !scroller._fhScroll) {
    scroller._fhScroll = true;
    scroller.addEventListener("scroll", function () { SC.fieldHydrateHistory(); });
  }
  var rows = SC.fieldHistoryEntries(SC.fieldFoPack());
  var meta = SC.fieldHistoryMetaStore();
  var wait = [];
  rows.forEach(function (row) {
    var known = meta[row.trackingId];
    if (known && (known.ok || known.failed)) {
      SC.fieldHistoryPaintMeta(row.trackingId);
      return;
    }
    if (known && known.pending) return;
    var statusNode = document.getElementById("fhStatus-" + row.trackingId);
    if (!SC.fieldHistoryRowWanted(row.trackingId)) {
      if (statusNode && (!known || !known.pending)) statusNode.textContent = "Not loaded yet";
      return;
    }
    if (statusNode) statusNode.textContent = "Loading status";
    wait.push(row);
  });
  SC._fieldHistoryWait = wait;
  SC.fieldHistoryPump();
};

SC.fieldMountHistory = function () {
  if (!document.getElementById("fieldHistory")) return;
  SC.fieldHydrateHistory();
  var query = (typeof SC.parseHash === "function" && SC.parseHash().q) || {};
  if (SC.fieldPositiveId(query.session)) SC.fieldOpenHistory(query.session);
};


SC.mountFieldWorkMaps = function () {
  SC.fieldMountHistory();
  if (!window.L) return;
  var pack = SC.fieldFoPack();
  var session = pack.session || SC.state.fieldSession;
  if (document.getElementById("fieldLiveMap")) {
    var dest = session && (session.job && session.job.dest_lat
      ? { lat: session.job.dest_lat, lng: session.job.dest_lng, label: session.job.title }
      : (session && session.dest_lat ? { lat: session.dest_lat, lng: session.dest_lng, label: session.dest_address } : null));
    SC.renderRouteMap("fieldLiveMap", (session && session.points) || [], dest);
  }
  if (document.getElementById("fieldStaffMap")) {
    var jobs = (pack.jobs || []).filter(function (j) { return j.dest_lat && j.dest_lng; });
    var paintStaff = function (sessions) {
      var pts = [];
      (sessions || []).forEach(function (s) {
        (s.points || []).forEach(function (p) {
          pts.push({ lat: p.latitude || p.lat, lng: p.longitude || p.lng });
        });
        if (s.last_lat && s.last_lng) pts.push({ lat: s.last_lat, lng: s.last_lng });
      });
      (pack.live_staff || []).forEach(function (s) {
        (s.points || []).forEach(function (p) {
          pts.push({ lat: p.latitude || p.lat, lng: p.longitude || p.lng });
        });
      });
      SC.state.trackingLive = sessions || [];
      var first = jobs[0];
      SC.renderRouteMap("fieldStaffMap", pts, first ? { lat: first.dest_lat, lng: first.dest_lng, label: first.title } : null);
      var layer = SC._fieldMapLayers && SC._fieldMapLayers.fieldStaffMap;
      if (layer && window.L) {
        jobs.slice(1).forEach(function (j) {
          window.L.circleMarker([Number(j.dest_lat), Number(j.dest_lng)], { radius: 8, color: "#2563eb" })
            .addTo(layer).bindPopup(SC.esc(j.title) + (j.owner ? " · " + SC.esc(j.owner) : ""));
        });
        (sessions || []).forEach(function (s) {
          if (s.last_lat && s.last_lng) {
            window.L.circleMarker([Number(s.last_lat), Number(s.last_lng)], { radius: 8, color: "#16a34a" })
              .addTo(layer).bindPopup(s.display_name || s.session_no || "Employee");
          }
        });
      }
    };
    if (typeof SC.trackingApi === "function") {
      SC.trackingApi("map.php", "live", { source_module: "crm" }).then(function (data) {
        paintStaff((data && data.sessions) || []);
      }).catch(function () { paintStaff([]); });
    } else {
      paintStaff([]);
    }
  }
  if (document.getElementById("fieldMyDestMap")) {
    var pins = (pack.my_jobs || pack.jobs || []).filter(function (j) { return j.dest_lat && j.dest_lng; });
    SC.renderRouteMap("fieldMyDestMap", [], pins[0] ? { lat: pins[0].dest_lat, lng: pins[0].dest_lng, label: pins[0].title } : null);
    var map = SC._fieldMaps && SC._fieldMaps.fieldMyDestMap;
    pins.slice(1).forEach(function (j) {
      if (map && window.L && SC._fieldMapLayers && SC._fieldMapLayers.fieldMyDestMap) {
        window.L.circleMarker([Number(j.dest_lat), Number(j.dest_lng)], { radius: 8, color: "#2563eb" })
          .addTo(SC._fieldMapLayers.fieldMyDestMap).bindPopup(j.title);
      }
    });
  }
  if (document.getElementById("fieldSessionMap") && SC.state.fieldTrackDetail) {
    var run = SC.state.fieldTrackDetail;
    SC.renderRouteMap("fieldSessionMap", run.points || [], run.dest_lat ? { lat: run.dest_lat, lng: run.dest_lng } : null);
  }
  if (document.getElementById("fieldJobRouteMap") && SC.state.fieldJobDetail) {
    SC.fieldVisitLoadRoute(SC.state.fieldJobDetail);
  }
  var modal = document.getElementById("fieldAssignCard");
  if (modal && modal.style.display !== "none" && document.getElementById("fieldAssignMap")) {
    SC.fieldInitAssignMap();
  }
  if (typeof SC.loadTrackingProofs === "function") SC.loadTrackingProofs();
};

SC.loadTrackingProofs = function () {
  var session = (SC.fieldFoPack && SC.fieldFoPack().session) || SC.state.fieldSession || {};
  var job = SC.state.fieldJobDetail || {};
  var sid = (SC.state.erpTrackClient && SC.state.erpTrackClient.state && SC.state.erpTrackClient.state.sessionId)
    || session.tracking_session_id || job.tracking_session_id;
  if (!sid || typeof SC.trackingApi !== "function" || !document.getElementById("fieldSavedProofs")) return;
  SC.trackingApi("proof.php", "list", { session_id: Number(sid) }).then(function (data) {
    SC.state.trackingProofList = data.proofs || [];
    var box = document.getElementById("fieldSavedProofs");
    if (box) box.innerHTML = SC.fieldProofHtml(session.proofs, SC.state.trackingProofList);
  }).catch(function () {});
};

SC.fieldInitAssignMap = function () {
  var el = document.getElementById("fieldAssignMap");
  if (!el || !window.L) return;
  if (SC._assignMap && el._leaflet_id) {
    setTimeout(function () { try { SC._assignMap.invalidateSize(); } catch (e) {} }, 80);
    return;
  }
  if (el._leaflet_id) {
    try { if (SC._assignMap) SC._assignMap.remove(); } catch (e) {}
    try { delete el._leaflet_id; } catch (e2) { el._leaflet_id = undefined; }
    el.innerHTML = "";
  }
  var lat = parseFloat((document.getElementById("fieldJobLat") || {}).value || "") || 17.385044;
  var lng = parseFloat((document.getElementById("fieldJobLng") || {}).value || "") || 78.486671;
  var map = window.L.map(el, { zoomControl: true }).setView([lat, lng], 13);
  window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: "&copy; OpenStreetMap"
  }).addTo(map);
  var marker = window.L.marker([lat, lng], { draggable: true }).addTo(map);
  function apply(ll) {
    var latEl = document.getElementById("fieldJobLat");
    var lngEl = document.getElementById("fieldJobLng");
    if (latEl) latEl.value = Number(ll.lat).toFixed(6);
    if (lngEl) lngEl.value = Number(ll.lng).toFixed(6);
  }
  apply({ lat: lat, lng: lng });
  marker.on("dragend", function () { apply(marker.getLatLng()); });
  map.on("click", function (e) { marker.setLatLng(e.latlng); apply(e.latlng); });
  SC._assignMap = map;
  SC._assignMarker = marker;
  setTimeout(function () { try { map.invalidateSize(); } catch (e) {} }, 120);
};

SC._attachFiles = SC._attachFiles || {};

SC.attachTray = function (id) {
  return '<div class="attach-tray">' +
    '<button type="button" class="btn" data-action="attach-pick" data-id="' + id + '">Add files</button>' +
    '<input type="file" multiple id="' + id + '" style="display:none">' +
    '<div class="attach-chips" id="' + id + 'Chips"></div></div>';
};

SC.attachRender = function (id) {
  var box = document.getElementById(id + "Chips");
  if (!box) return;
  var empty = document.getElementById(id + "Empty");
  if (empty) empty.style.display = (SC._attachFiles[id] || []).length ? "none" : "";
  box.innerHTML = (SC._attachFiles[id] || []).map(function (f, i) {
    var thumb = /^image\//.test(f.type || "")
      ? '<img src="' + URL.createObjectURL(f) + '" alt="">'
      : "<strong>FILE</strong>";
    return '<div class="attach-chip">' + thumb + "<span>" + SC.esc(f.name) + '</span>' +
      '<button type="button" class="attach-x" data-action="attach-remove" data-id="' + id + '" data-index="' + i + '" title="Remove">×</button></div>';
  }).join("");
};

if (!SC._attachBound) {
  SC._attachBound = true;
  document.addEventListener("change", function (e) {
    var input = e.target;
    if (!input || input.type !== "file" || !input.id || !document.getElementById(input.id + "Chips")) return;
    var list = SC._attachFiles[input.id] || [];
    Array.prototype.forEach.call(input.files || [], function (f) { list.push(f); });
    if (input.id === "fieldClaimFiles" && list.length > 5) {
      list = list.slice(0, 5);
      if (typeof SC.toast === "function") SC.toast("You can attach up to five bills.", true);
    }
    SC._attachFiles[input.id] = list;
    SC.attachRender(input.id);
    input.value = "";
  });
}

SC.fieldProofHtml = function (proofs, tracking) {
  var cards = (proofs || []).map(function (p) {
    var src = SC.crmApiBase ? (SC.crmApiBase() + p.url) : p.url;
    return '<div class="field-proof-card"><a href="' + SC.esc(src) + '" target="_blank" rel="noopener">' +
      (String(p.mime || "").indexOf("image/") === 0 ? '<img src="' + SC.esc(src) + '" alt="">' : SC.esc(p.file_name)) +
      '</a><div class="page-sub">' + SC.esc(p.captured_at || "") + (p.note ? (" · " + SC.esc(p.note)) : "") +
      '</div><button type="button" class="btn btn-sm" data-action="field-proof-remove" data-source="crm" data-id="' + p.id + '">Remove</button></div>';
  }).concat((tracking || []).map(function (p) {
    return '<div class="field-proof-card"><strong>' + SC.esc(p.file_original_name || p.file_stored_name || "File") + "</strong>" +
      '<div class="page-sub">' + SC.esc(p.uploaded_at_server || p.captured_at_device || "") + (p.remarks ? (" · " + SC.esc(p.remarks)) : "") +
      '</div><button type="button" class="btn btn-sm" data-action="field-proof-remove" data-source="tracking" data-id="' + p.id + '">Remove</button></div>';
  }));
  if (!cards.length) return '<p class="page-sub">No files yet. Add any photos or documents, then remove the ones you do not want before uploading.</p>';
  return '<div class="field-proof-grid">' + cards.join("") + "</div>";
};

SC.fieldCommonProofLead = function (live, session) {
  return '<div class="card" style="margin-top:14px"><div class="card-h">Proof of work</div><div class="card-b">' +
    SC.attachTray("fieldProofFile") +
    '<input class="input" id="fieldProofNote" placeholder="What was done at this site?" style="margin-top:8px">' +
    '<div style="margin-top:10px"><button type="button" class="btn btn-primary" data-action="field-proof-upload">Upload files</button></div>' +
    '<div style="margin-top:12px" id="fieldSavedProofs">' + SC.fieldProofHtml(session && session.proofs, SC.state.trackingProofList) + "</div></div></div>" +
    '<div class="card" style="margin-top:14px"><div class="card-h">Create field lead</div><div class="card-b">' +
    '<p class="page-sub">Proof of work and field lead are shared on every visit — manager, HR, and employee see the same capture.</p>' +
    '<div class="form-grid">' +
    SC.field("Contact name", "fieldLeadName", "", true) +
    SC.field("Company", "fieldLeadCompany", "") +
    SC.field("Phone", "fieldLeadPhone", "", true) +
    SC.field("Email", "fieldLeadEmail", "") +
    SC.field("Product interest", "fieldLeadProduct", "") +
    SC.field("Notes", "fieldLeadNotes", "") +
    "</div>" +
    '<div class="field" style="margin-top:10px"><span>Files for this lead</span>' + SC.attachTray("fieldLeadProof") + "</div>" +
    '<div style="margin-top:12px;text-align:right"><button type="button" class="btn btn-primary" data-action="field-lead-save">Save field lead</button></div></div></div>';
};

SC.fieldStatusChip = function (job) {
  return '<span>' + SC.esc(job.status_label || job.status || "") + "</span>";
};

SC.fieldAssignPeople = function (pack) {
  var people = (pack && pack.people) ? pack.people.slice() : [];
  if (!people.length && window.SC_DATA && SC_DATA.owners) {
    SC_DATA.owners.forEach(function (o) {
      var uid = o.user_id || o.factor_user_id || o.erp_user_id || String(o.id || "").replace(/\D/g, "");
      if (uid) people.push({ user_id: uid, name: o.name || o.employee_name || ("User " + uid), role: o.role || "" });
    });
  }
  return people;
};

SC.fieldAssignForm = function (pack) {
  var people = SC.fieldAssignPeople(pack);
  var opts = people.map(function (p) {
    return '<option value="' + p.user_id + '">' + SC.esc(p.name) + (p.role ? (" (" + SC.esc(p.role) + ")") : "") + "</option>";
  }).join("");
  var types = (pack.work_types || ["General"]).map(function (t) { return "<option>" + SC.esc(t) + "</option>"; }).join("");
  var today = new Date().toISOString().slice(0, 10);
  return '<div class="card" id="fieldAssignCard" style="margin-top:14px;display:none"><div class="card-h">New Field Assignment</div><div class="card-b">' +
    '<div class="fo-assign-grid">' +
    '<div class="field"><span>Employee</span><select class="select" id="fieldJobUser">' + opts + "</select></div>" +
    '<div class="field"><span>Manager</span><select class="select" id="fieldJobManager">' + opts + "</select></div>" +
    '<div class="field"><span>Work Type</span><select class="select" id="fieldJobType">' + types + "</select></div>" +
    '<div class="field"><span>Main Date</span><input class="input" type="date" id="fieldJobDate" value="' + today + '"></div>' +
    '<div class="field"><span>Trip End Date</span><input class="input" type="date" id="fieldJobEnd" value="' + today + '"></div>' +
    SC.field("Title", "fieldJobTitle", "") +
    SC.field("Site Name", "fieldJobSite", "") +
    SC.field("Client Name", "fieldJobCustomer", "") +
    "</div>" +
    SC.field("Search landmark / client / address", "fieldJobAddress", "") +
    '<div class="field-job-actions"><button type="button" class="btn" data-action="field-job-geocode">Search</button></div>' +
    '<div class="fo-assign-map field-map" id="fieldAssignMap"></div>' +
    '<p class="page-sub">Click the map or drag the pin to the exact gate / building.</p>' +
    '<div class="fo-assign-grid">' +
    SC.field("Latitude", "fieldJobLat", "") +
    SC.field("Longitude", "fieldJobLng", "") +
    SC.field("Notes", "fieldJobNotes", "") +
    "</div>" +
    '<div class="field-job-actions"><button type="button" class="btn btn-primary" data-action="field-job-assign">Save Assignment</button></div></div></div>';
};

SC.foGroup = function (job) {
  var st = String((job && job.status) || "");
  if (/manager_review|failed/.test(st)) return "review";
  if (/completed|done|approved/.test(st)) return "completed";
  if (/travelling|tracking|at_site|in_progress/.test(st)) return "active";
  return "upcoming";
};

SC.foBadge = function (job) {
  var g = SC.foGroup(job);
  var cls = g === "completed" ? "hfo-badge ok" : g === "review" ? "hfo-badge warn" : g === "active" ? "hfo-badge live" : "hfo-badge";
  var label = (job && (job.status_label || job.status)) || "";
  var linked = !!(job && /^[1-9][0-9]*$/.test(String(job.tracking_session_id == null ? "" : job.tracking_session_id).trim()));
  var title = "";
  if (/tracking active/i.test(String(label))) {
    if (linked) {
      title = "A Tracking session is linked. Live Tracking lists it only while that session is still active or paused.";
    } else {
      label = "Visit in progress";
      title = "This field-work visit is in progress. It is not a live Tracking session, so Live Tracking can be empty.";
    }
  }
  return '<span class="' + cls + '"' + (title ? ' title="' + SC.esc(title) + '"' : "") + ">" + SC.esc(label) + "</span>";
};

SC.foMoney = function (n) {
  var v = Number(n || 0);
  return "₹" + v.toLocaleString("en-IN", { maximumFractionDigits: 0 });
};

SC.foClaims = function () {
  var pack = SC.fieldFoPack();
  return pack.claims || { items: [], summary: {} };
};

SC.pages.crmFieldTracking = function () {
  if (!SC.fieldFoIsManager() && /#crm\/field-(tracking|ops)(\/work)?\/?$/.test((location.hash || "").split("?")[0])) {
    location.hash = "#crm/field-ops/my";
    return SC.empty("Opening My Field Work…");
  }
  var pack = SC.fieldFoPack();
  var err = SC.state.fieldTrackError;
  if (!pack.jobs && !err && pack.session === undefined && !pack.can_assign) return SC.empty("Loading Field Work…");
  if (err) return SC.pageHead("Field Work", "") + '<div class="card"><div class="card-b" style="color:var(--danger)">' + SC.esc(err) + "</div></div>";
  var tab = (SC.state.fieldFoTab || "all");
  var jobs = (pack.jobs || []).filter(function (j) {
    if (tab === "upcoming") return j.status === "assigned";
    if (tab === "active") return /travelling|tracking|at_site|in_progress/.test(j.status);
    if (tab === "completed") return /completed|done/.test(j.status);
    if (tab === "review") return /review|failed/.test(j.status);
    return true;
  });
  var list = jobs.length
    ? jobs.map(function (j) {
        return '<a class="hfo-work-row" href="#crm/field-ops/job/' + j.id + '">' +
          '<span class="hfo-work-copy"><strong>' + SC.esc(j.title) + "</strong><span>" + SC.esc(j.site_name || j.address || "Destination not set") + "</span><span>" + SC.esc(j.work_code || "") + "</span></span>" +
          '<span class="hfo-work-owner"><strong>' + SC.esc(j.owner || "Unassigned") + "</strong><small>" + SC.esc(j.planned_date || j.due_at || "Schedule not set") + "</small></span>" +
          "<span>" + SC.foBadge(j) + "</span></a>";
      }).join("")
    : '<div class="hfo-empty">No field work is available in your authorized scope.</div>';
  var session = pack.session;
  var live = session && session.status === "active";
  SC.fieldTrackWatch(live && session ? session.id : 0);
  return SC.crumbs([{ href: "#crm/field-ops/overview", label: "Field Operations" }, { href: "#crm/field-ops/work", label: "Field Work" }]) +
    SC.pageHead("Field Work", "Create, assign, monitor, and complete field work. Open a visit for proof of work and lead creation.",
      '<button type="button" class="btn" data-action="field-fo-refresh">Refresh</button> ' +
      (pack.can_assign ? '<button type="button" class="btn btn-primary" data-action="field-assign-toggle">New Assignment</button>' : "") +
      ' <a class="btn" href="#crm/field-ops/reviews">Reviews</a> <a class="btn" href="#crm/field-ops/records">Records</a>') +
    '<div class="fo-filters">' +
      '<input class="input" id="fieldFoSearch" placeholder="Search work ID, title, customer…">' +
      '<input class="input" type="date" id="fieldFoDate">' +
      '<select class="select" id="fieldFoEmp"><option value="">All employees</option>' +
        (pack.people || []).map(function (p) { return '<option value="' + p.user_id + '">' + SC.esc(p.name) + "</option>"; }).join("") +
      "</select></div>" +
    '<div class="fo-tabs">' +
      [["all", "All " + (pack.jobs || []).length], ["upcoming", "Upcoming"], ["active", "Active"], ["completed", "Completed"], ["review", "Needs Review"]].map(function (t) {
        return '<button type="button" class="fo-tab' + (tab === t[0] ? " is-on" : "") + '" data-action="field-fo-tab" data-id="' + t[0] + '">' + t[1] + "</button>";
      }).join("") +
    "</div>" +
    '<div class="card"><div class="card-h">Field Work List</div><div class="card-b">' +
      '<div class="hfo-work-row hfo-work-head"><span>Assignment / Site</span><span>Employee / Schedule</span><span>Status</span></div>' +
      list + "</div></div>" +
    (pack.can_assign ? SC.fieldAssignForm(pack) : "");
};

SC.pages.crmFieldOverview = function () {
  var pack = SC.fieldFoPack();
  var o = pack.overview || {};
  var claims = SC.foClaims().summary || {};
  var attention = (pack.jobs || []).filter(function (j) { return SC.foGroup(j) === "review"; });
  var team = {};
  (pack.jobs || []).forEach(function (j) {
    var key = String(j.assigned_user_id || j.owner || "");
    if (!team[key]) team[key] = { name: j.owner || "Unassigned", title: j.title, status: j.status_label || j.status };
  });
  (pack.live_staff || []).forEach(function (s) {
    var key = String(s.user_id || s.owner || "");
    team[key] = team[key] || { name: s.owner || "Employee", title: "Live session", status: "Live" };
    team[key].live = true;
  });
  var teamRows = Object.keys(team).map(function (k) { return team[k]; });
  return SC.crumbs([{ href: "#crm/field-ops/overview", label: "Field Operations" }, { href: "#crm/field-ops/overview", label: "Overview" }]) +
    SC.pageHead("Operational Overview", "See today's field work, exceptions, live status, and reimbursement activity at a glance.",
      '<a class="btn btn-primary" href="#crm/field-ops/work">New Assignment</a>') +
    '<div class="hfo-kpis">' +
      [["Today's Work", o.today || 0, "Assigned field visits"], ["Active", o.active || 0, "Live work sessions"], ["Needs Attention", attention.length || o.needs_attention || 0, "Open exceptions"], ["Completed", o.completed || 0, "Completed work"]].map(function (k) {
        return '<article class="hfo-kpi"><div><span>' + k[0] + "</span><strong>" + k[1] + "</strong><small>" + k[2] + "</small></div></article>";
      }).join("") +
    "</div>" +
    '<div class="hfo-split">' +
      '<article class="card"><div class="card-h">Field Team Locations <a href="#crm/field-ops/live">View full map</a></div><div class="card-b"><div class="field-map field-map-lg" id="fieldStaffMap"></div></div></article>' +
      '<article class="card"><div class="card-h">Today\'s Activity <a href="#crm/field-ops/work">View all</a></div><div class="card-b hfo-stream">' +
        ((pack.jobs || []).slice(0, 8).map(function (j) {
          return '<a class="hfo-stream-row" href="#crm/field-ops/job/' + j.id + '"><strong>' + SC.esc(j.title) + "</strong><span>" + SC.esc(j.owner || "") + " · " + SC.esc(j.site_name || j.work_type || "") + "</span>" + SC.foBadge(j) + "</a>";
        }).join("") || '<p class="hfo-empty">No current field activity is available for this operational view.</p>') +
      "</div></article></div>" +
    '<div class="hfo-split">' +
      '<article class="card"><div class="card-h">Needs Attention <a href="#crm/field-ops/reviews">Open reviews</a></div><div class="card-b hfo-stream">' +
        (attention.length ? attention.map(function (j) {
          return '<a class="hfo-stream-row" href="#crm/field-ops/job/' + j.id + '"><strong>' + SC.esc(j.title) + "</strong><span>" + SC.esc(j.owner || "") + " · " + SC.esc(j.site_name || "") + "</span>" + SC.foBadge(j) + "</a>";
        }).join("") : '<p class="hfo-empty">No current field-work exceptions require attention.</p>') +
      "</div></article>" +
      '<article class="card"><div class="card-h">Expense Claims <a href="#crm/field-ops/claims">Expense Claims</a></div><div class="card-b hfo-metrics">' +
        '<div><span>Total claims</span><strong>' + (claims.total || 0) + "</strong></div>" +
        '<div><span>Pending review</span><strong>' + (claims.pending || 0) + "</strong></div>" +
        '<div><span>Returned</span><strong>' + (claims.returned || 0) + "</strong></div>" +
        '<div><span>Done amount</span><strong>' + SC.foMoney(claims.done_amount || 0) + "</strong></div>" +
      "</div></article></div>" +
    '<article class="card"><div class="card-h">Field Team <a href="#crm/field-ops/work">Manage field work</a></div><div class="card-b hfo-stream">' +
      (teamRows.length ? teamRows.map(function (p) {
        return '<div class="hfo-stream-row"><strong>' + SC.esc(p.name) + "</strong><span>" + SC.esc(p.title || "") + "</span><span class=\"hfo-badge" + (p.live ? " live" : "") + "\">" + SC.esc(p.status || "") + "</span></div>";
      }).join("") : '<p class="hfo-empty">No field team is in the current scope.</p>') +
    "</div></article>";
};

SC.pages.crmFieldLive = function () {
  var pack = SC.fieldFoPack();
  var err = SC.state.fieldTrackError;
  SC.fieldResumeKnownGps(pack.my_jobs || []);
  var session = pack.session;
  var trackingId = 0;
  (pack.my_jobs || []).some(function (job) {
    trackingId = SC.fieldKnownSharedId(job);
    return !!trackingId;
  });
  return SC.crumbs([{ href: "#crm/field-ops/overview", label: "Field Operations" }, { href: "#crm/field-ops/live", label: "Live Tracking" }]) +
    SC.pageHead("Live Tracking", "This map lists shared Tracking sessions returned for CRM. Opening this page does not start a session.") +
    (err ? '<div class="card" style="margin-bottom:12px"><div class="card-b" style="color:var(--danger)">' + SC.esc(err) + "</div></div>" : "") +
    SC.fieldGpsStatusHtml(session, trackingId) +
    SC.fieldHistoryHtml(pack) +
    '<div id="crmTrackingHost"><p class="page-sub">Loading shared tracking…</p></div>';
};

SC.pages.crmFieldMyWork = function () {
  var pack = SC.fieldFoPack();
  var jobs = pack.my_jobs || [];
  var session = pack.session;
  var live = session && session.status === "active";
  SC.fieldTrackWatch(live && session ? session.id : 0);
  var list = jobs.length
    ? jobs.map(function (j) {
        var nav = j.maps_dir_url || SC.fieldMapsDirUrl(j.dest_lat, j.dest_lng, (SC.state.fieldGps || {}).latitude, (SC.state.fieldGps || {}).longitude, j.address);
        var linked = SC.fieldKnownSharedId(j);
        var cta = (j.status === "assigned" || j.status === "open")
          ? '<button type="button" class="btn btn-primary btn-sm" data-action="field-job-start-travel" data-id="' + j.id + '">Ready to start</button>'
          : (/travelling|tracking_active|in_progress/.test(j.status) && !SC.verifiedTrackingSessionId(j)
            ? '<button type="button" class="btn btn-primary btn-sm" data-action="field-job-start-travel" data-id="' + j.id + '">' + (linked ? "Link Tracking session" : "Start visit") + "</button>"
            : (/travelling|tracking/.test(j.status)
            ? '<button type="button" class="btn btn-primary btn-sm" data-action="field-job-checkin" data-id="' + j.id + '">Check in at site</button>'
            : '<a class="btn btn-sm" href="#crm/field-tracking/job/' + j.id + '">Open visit</a>'));
        return '<a class="hfo-visit" href="#crm/field-ops/job/' + j.id + '"><div><span>VISIT ' + SC.esc(j.work_code || ("#" + j.id)) + "</span><strong>" + SC.esc(j.title) + "</strong><small>" + SC.esc(j.site_name || j.customer_name || "Field site") + "</small></div>" +
          SC.foBadge(j) + '<p>' + SC.esc(j.address || j.site_name || "Destination not set") + "</p>" +
          '<div class="field-job-actions">' + cta +
          (nav ? ' <a class="btn btn-sm" href="' + SC.esc(nav) + '" target="_blank" rel="noopener">Maps to site</a>' : "") +
          "</div></a>";
      }).join("")
    : '<div class="hfo-empty">No visits here. Assigned field visits appear in this list.</div>';
  var activeN = jobs.filter(function (j) { return SC.foGroup(j) === "active"; }).length;
  var doneN = jobs.filter(function (j) { return SC.foGroup(j) === "completed"; }).length;
  var trackingId = 0;
  jobs.some(function (job) {
    trackingId = SC.fieldKnownSharedId(job);
    return !!trackingId;
  });
  SC.fieldResumeKnownGps(jobs);
  return SC.crumbs([{ href: "#crm/field-ops/my", label: "Field Operations" }, { href: "#crm/field-ops/my", label: "My Field Work" }]) +
    SC.pageHead("My Field Work", "Open a visit to track the trip, add your summary and proof, then create the lead.",
      '<a class="btn" href="#crm/field-ops/my-claims">My Claims</a>') +
    '<p class="page-sub">A visit in progress on this page is the field-work record. Browser GPS stops when this tab closes. Live Tracking shows a person only after Tracking returns an active CRM session.</p>' +
    '<div class="hfo-kpis">' +
      [["Today's Work", jobs.length, "Assigned to you"], ["In Progress", activeN, "Travel or on site"], ["Completed", doneN, "Finished visits"], ["Upcoming", jobs.filter(function (j) { return SC.foGroup(j) === "upcoming"; }).length, "Not started"]].map(function (k) {
        return '<article class="hfo-kpi"><div><span>' + k[0] + "</span><strong>" + k[1] + "</strong><small>" + k[2] + "</small></div></article>";
      }).join("") +
    "</div>" +
    SC.fieldLocationNoticeHtml(session) +
    SC.fieldGpsStatusHtml(session, trackingId) +
    '<div class="hfo-split"><div class="hfo-visits">' + list + "</div>" +
    '<div class="card"><div class="card-h">Destinations</div><div class="card-b"><div class="field-map field-map-lg" id="fieldMyDestMap"></div></div></div></div>' +
    SC.fieldCommonProofLead(live, session);
};

SC.pages.crmFieldJobDetail = function (id) {
  if (SC.state && SC.state.fieldJobDenied) return SC.noAccess();
  var job = SC.state.fieldJobDetail;
  if (!job || String(job.id) !== String(id)) return SC.empty("Loading visit…");
  if (!SC.fieldJobOwnedByViewer(job)) return SC.noAccess();
  var session = job.session || SC.fieldFoPack().session;
  var live = session && session.status === "active";
  var mine = (SC.fieldFoPack().my_jobs || []).some(function (row) { return String(row.id) === String(job.id); });
  var trackingId = SC.fieldKnownSharedId(job);
  if (trackingId && mine && !SC.fieldVisitFinished(job)) SC.fieldResumeVerifiedGps(job, trackingId);
  SC.fieldTrackWatch(live && session ? session.id : 0);
  var nav = job.maps_dir_url || SC.fieldMapsDirUrl(job.dest_lat, job.dest_lng, (SC.state.fieldGps || {}).latitude, (SC.state.fieldGps || {}).longitude, job.address);
  return SC.crumbs([
      (SC.canManageFieldWork && SC.canManageFieldWork())
        ? { href: "#crm/field-ops/work", label: "Field Work" }
        : { href: "#crm/field-ops/my", label: "My Field Work" },
      { href: "#crm/field-ops/job/" + id, label: job.title || ("Visit " + id) }
    ]) +
    SC.pageHead(job.title || "Field Work", SC.esc(job.owner || "") + " · " + SC.esc(job.work_code || "") + " · " + SC.esc(job.site_name || job.address || ""),
      (nav ? '<a class="btn btn-primary" href="' + SC.esc(nav) + '" target="_blank" rel="noopener">Maps to site</a> ' : "") +
      (SC.verifiedTrackingSessionId(job) ? '<a class="btn" href="#crm/field-ops/live?session=' + SC.verifiedTrackingSessionId(job) + '" data-go="#crm/field-ops/live?session=' + SC.verifiedTrackingSessionId(job) + '">View Tracking Route</a> ' : "") +
      (SC.fieldCanStartSharedVisit(job) && !SC.verifiedTrackingSessionId(job) ? '<button type="button" class="btn" data-action="field-job-start-travel" data-id="' + job.id + '">' + (SC.fieldPendingSharedId(job.id) ? "Link Tracking session" : "Start visit") + "</button> " : "") +
      (SC.fieldFoIsManager && SC.fieldFoIsManager() && SC.foGroup(job) === "review"
        ? '<button type="button" class="btn" data-action="field-job-review" data-id="' + job.id + '" data-decision="approve">Approve</button> <button type="button" class="btn" data-action="field-job-review" data-id="' + job.id + '" data-decision="return">Return</button>'
        : "")) +
    SC.fieldLocationNoticeHtml(session) +
    SC.fieldGpsStatusHtml(session, trackingId) +
    '<div class="hfo-kpis"><article class="hfo-kpi"><div><span>Status</span><strong>' + SC.esc(job.status_label || job.status || "") + "</strong><small>" + SC.esc(job.work_type || "General") + "</small></div></article>" +
      '<article class="hfo-kpi"><div><span>Employee</span><strong>' + SC.esc(job.owner || "—") + "</strong><small>" + SC.esc(job.planned_date || "") + "</small></div></article></div>" +
    '<div class="card"><div class="card-h">Visit route</div><div class="card-b">' + SC.fieldVisitLegendHtml() +
    '<p class="page-sub" id="fieldVisitRouteNote">Loading visit routes…</p>' +
    '<div class="field-map field-map-lg" id="fieldJobRouteMap"></div></div></div>' +
    SC.fieldCommonProofLead(live, session || job);
};

SC.foClaimDate = function (value) {
  if (!value) return "—";
  var d = new Date(String(value).replace(" ", "T"));
  if (isNaN(d.getTime())) return String(value).slice(0, 10);
  var months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
  return d.getDate() + " " + months[d.getMonth()] + " " + d.getFullYear();
};

SC.foClaimTime = function (value) {
  var d = new Date(String(value || "").replace(" ", "T"));
  if (isNaN(d.getTime())) return "";
  var h = d.getHours();
  var m = d.getMinutes();
  var ap = h >= 12 ? "pm" : "am";
  h = h % 12 || 12;
  return h + ":" + (m < 10 ? "0" : "") + m + " " + ap;
};

SC.foClaimMoney = function (n) {
  return "₹" + Number(n || 0).toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

SC.foClaimInitials = function (text) {
  var parts = String(text || "").trim().split(/\s+/).slice(0, 2);
  var out = parts.map(function (w) { return w.charAt(0); }).join("");
  return (out || "EX").toUpperCase();
};

SC.foClaimStatusText = function (status) {
  var map = {
    draft: ["Draft", "Not yet submitted"],
    submitted: ["Submitted", "Awaiting manager review"],
    returned: ["Returned", "Needs correction"],
    done: ["Done", "Manager review complete"],
    rejected: ["Rejected", "Rejected"]
  };
  return map[status] || [status || "Submitted", status || ""];
};

SC.claimScope = function (manager) {
  var items = (SC.foClaims().items || []).slice();
  if (!manager) {
    var me = (window.SALES_BOOTSTRAP && SALES_BOOTSTRAP.user && SALES_BOOTSTRAP.user.id) || 0;
    items = items.filter(function (c) { return !me || Number(c.user_id) === Number(me); });
  }
  return items;
};

SC.claimVisible = function (manager) {
  var tab = SC.state.claimTab || "all";
  var q = String(SC.state.claimQ || "").toLowerCase();
  return SC.claimScope(manager).filter(function (c) {
    if (tab !== "all" && c.status !== tab) return false;
    if (!q) return true;
    var blob = [c.claim_no, c.title, c.owner, c.category, c.notes].join(" ").toLowerCase();
    return blob.indexOf(q) >= 0;
  });
};

SC.foClaimDocs = function (files) {
  if (!files || !files.length) return '<p class="xcl-empty">No receipt selected.</p>';
  return '<div class="xcl-receipts">' + files.map(function (f) {
    var src = (typeof SC.crmApiBase === "function" ? SC.crmApiBase() : "") + (f.url || "");
    var img = String(f.mime || "").indexOf("image/") === 0;
    return '<a class="xcl-receipt" href="' + SC.esc(src) + '" target="_blank" rel="noopener">' +
      (img ? '<img src="' + SC.esc(src) + '" alt="">' : '<span class="xcl-file">FILE</span>') +
      "<strong>" + SC.esc(f.original_name || "File") + "</strong><small>" + SC.esc(f.kind_label || "Document") + "</small></a>";
  }).join("") + "</div>";
};

SC.claimListHtml = function (manager) {
  var rows = SC.claimVisible(manager);
  if (!rows.length) return '<div class="xcl-empty">No expenses in this view.</div>';
  return rows.map(function (c) {
    var label = SC.foClaimStatusText(c.status);
    var on = String(SC.state.claimId) === String(c.id) ? " is-on" : "";
    return '<button type="button" class="xcl-case' + on + '" data-action="field-claim-open" data-id="' + c.id + '">' +
      '<span class="xcl-avatar">' + SC.esc(SC.foClaimInitials(c.title)) + "</span>" +
      '<span class="xcl-case-main"><strong>' + SC.esc(c.claim_no || ("Claim " + c.id)) + "</strong><span>" + SC.esc(c.title) + "</span><small>" +
        (manager ? SC.esc(c.owner || "") + " · " : "") + "1 expense · " + SC.esc(SC.foClaimDate(c.expense_date || c.created_at)) + "</small></span>" +
      '<span class="xcl-case-side"><b>' + SC.foClaimMoney(c.amount) + '</b><em class="xcl-pill ' + SC.esc(c.status) + '">' + SC.esc(label[0]) + "</em></span></button>";
  }).join("");
};

SC.claimDetailHtml = function (claim, manager) {
  if (!claim) {
    return '<div class="xcl-detail-empty"><strong>Select an expense</strong><p>Choose a claim on the left to see its bills, amount, and review status.</p></div>';
  }
  var label = SC.foClaimStatusText(claim.status);
  var pane = SC.state.claimPane || "overview";
  var files = claim.files || [];
  var jobs = SC.fieldFoPack().jobs || [];
  var job = jobs.filter(function (j) { return String(j.id) === String(claim.assignment_id); })[0];
  var workCode = job && job.work_code ? job.work_code : "";
  var managerName = (job && job.manager) || "Your manager";
  var steps = ["Draft", "Submitted", "Review in progress", "Done"];
  var idx = { draft: 0, submitted: 1, returned: 2, done: 3, rejected: 2 }[claim.status];
  if (idx == null) idx = 1;
  var stepper = steps.map(function (name, i) {
    var cls = i < idx ? "done" : i === idx ? (claim.status === "rejected" || claim.status === "returned" ? "problem" : "current") : "";
    return '<div class="xcl-step ' + cls + '"><strong>' + name + "</strong><small>" + (i < idx || (i === idx && claim.status === "done") ? SC.esc(SC.foClaimDate(claim.created_at)) : "—") + "</small></div>";
  }).join("");
  var tabs = [["overview", "Overview"], ["expenses", "Expenses (1)"], ["receipts", "Receipts (" + files.length + ")"], ["timeline", "Timeline"]].map(function (t) {
    return '<button type="button" class="xcl-dtab' + (pane === t[0] ? " is-on" : "") + '" data-action="field-claim-pane" data-id="' + t[0] + '">' + t[1] + "</button>";
  }).join("");
  var body = "";
  if (pane === "expenses" || pane === "overview") {
    var table = '<div class="xcl-card"><div class="xcl-card-h"><h3>Expense Breakdown</h3><strong>Total: ' + SC.foClaimMoney(claim.amount) + "</strong></div>" +
      '<table class="xcl-table"><thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th></tr></thead><tbody><tr>' +
      "<td>" + SC.esc(SC.foClaimDate(claim.expense_date || claim.created_at)) + "</td><td>" + SC.esc(claim.category || "") + "</td><td>" + SC.esc(claim.title) + (workCode ? "<small>" + SC.esc(workCode) + "</small>" : "") + "</td><td>" + SC.foClaimMoney(claim.amount) + "</td></tr></tbody></table></div>";
    if (pane === "expenses") body = table;
  }
  if (pane === "receipts") body = '<div class="xcl-card"><div class="xcl-card-h"><h3>Receipts & Bills</h3><strong>' + files.length + " file" + (files.length === 1 ? "" : "s") + "</strong></div>" + SC.foClaimDocs(files) + "</div>";
  if (pane === "timeline") {
    body = '<div class="xcl-card"><div class="xcl-card-h"><h3>Timeline</h3></div><div class="xcl-time"><div><strong>Claim created</strong><span>' + SC.esc(SC.foClaimDate(claim.created_at) + " " + SC.foClaimTime(claim.created_at)) + "</span></div><div><strong>" + SC.esc(label[1]) + "</strong><span>" + SC.esc(claim.review_note || label[0]) + "</span></div></div></div>";
  }
  if (pane === "overview") {
    body = '<div class="xcl-overview"><div class="xcl-card"><div class="xcl-card-h"><h3>Claim Information</h3></div>' +
      '<div class="xcl-info"><span>Claim Number</span><strong>' + SC.esc(claim.claim_no) + "</strong></div>" +
      '<div class="xcl-info"><span>Purpose</span><strong>' + SC.esc(claim.title) + "</strong></div>" +
      '<div class="xcl-info"><span>Manager</span><strong>' + SC.esc(managerName) + "</strong></div>" +
      '<div class="xcl-info"><span>Description / Note</span><strong>' + SC.esc(claim.notes || "No additional note.") + "</strong></div></div>" +
      '<div class="xcl-card"><div class="xcl-card-h"><h3>Claim Status</h3></div><div class="xcl-stepper">' + stepper + "</div>" +
      '<div class="xcl-card-h" style="margin-top:14px"><h3>Receipts & Bills</h3><strong>' + files.length + " file" + (files.length === 1 ? "" : "s") + "</strong></div>" + SC.foClaimDocs(files) + "</div></div>" + table;
  }
  var review = manager
    ? '<div class="xcl-review"><button type="button" class="btn btn-primary btn-sm" data-action="field-claim-status" data-id="' + claim.id + '" data-status="done">Mark done</button> <button type="button" class="btn btn-sm" data-action="field-claim-status" data-id="' + claim.id + '" data-status="returned">Return</button> <button type="button" class="btn btn-sm" data-action="field-claim-status" data-id="' + claim.id + '" data-status="rejected">Reject</button></div>'
    : "";
  return '<div class="xcl-detail-head"><span class="xcl-avatar">' + SC.esc(SC.foClaimInitials(claim.title)) + '</span><div><h2>' + SC.esc(claim.claim_no) + "</h2><p>" + SC.esc(claim.title) + "</p></div><div class=\"xcl-detail-status\"><em class=\"xcl-pill " + SC.esc(claim.status) + "\">" + SC.esc(label[0]) + "</em><small>Submitted " + SC.esc(SC.foClaimDate(claim.created_at)) + "</small></div></div>" +
    '<div class="xcl-strip"><div><span>Claim Number</span><strong>' + SC.esc(claim.claim_no) + "</strong></div><div><span>Purpose</span><strong>" + SC.esc(claim.title) + "</strong><small>1 expense</small></div><div><span>Total Amount</span><strong>" + SC.foClaimMoney(claim.amount) + "</strong><small>" + files.length + " proof</small></div><div><span>Submitted On</span><strong>" + SC.esc(SC.foClaimDate(claim.created_at)) + "</strong><small>" + SC.esc(SC.foClaimTime(claim.created_at)) + "</small></div></div>" +
    '<div class="xcl-dtabs">' + tabs + "</div><div class=\"xcl-detail-body\">" + body + review + "</div>";
};

SC.claimModalHtml = function () {
  if (!SC.state.claimModal) return "";
  var jobs = (SC.fieldFoPack().my_jobs || SC.fieldFoPack().jobs || []);
  var today = new Date().toISOString().slice(0, 10);
  var cats = ["Travel / Transport", "Food", "Lodging", "Fuel", "Delivery", "Other"];
  return '<div class="xcl-modal"><div class="xcl-scrim" data-action="field-claim-cancel"></div><div class="xcl-modal-card">' +
    '<div class="xcl-modal-head"><div><p class="xcl-kicker">New expense</p><h3>Add expense & receipt</h3><p>One form. Submit directly to your manager.</p></div><button type="button" class="xcl-x" data-action="field-claim-cancel" aria-label="Close">×</button></div>' +
    '<div class="xcl-form"><div class="field"><span>Expense date *</span><input class="input" id="fieldClaimDate" type="date" value="' + today + '"></div>' +
    '<div class="field"><span>Category *</span><select class="select" id="fieldClaimCategory">' + cats.map(function (c) { return "<option>" + SC.esc(c) + "</option>"; }).join("") + "</select></div>" +
    '<div class="field"><span>Amount (₹) *</span><input class="input" id="fieldClaimAmount" inputmode="decimal" placeholder="0.00"></div>' +
    '<div class="field"><span>Related field work (optional)</span><select class="select" id="fieldClaimJob"><option value="">Not linked</option>' +
      jobs.map(function (j) { return '<option value="' + j.id + '">' + SC.esc(j.title) + "</option>"; }).join("") + "</select></div>" +
    '<div class="field xcl-full"><span>Expense details *</span><textarea class="input" id="fieldClaimTitle" placeholder="Example: Auto fare to customer site"></textarea></div>' +
    '<div class="field xcl-full"><span>Bills or receipts *</span><div class="xcl-upload">' + SC.attachTray("fieldClaimFiles") +
    '<p class="page-sub">Up to five JPG, PNG, WEBP or PDF files, 10 MB each. Kept private and only with authorized reviewers.</p><p class="xcl-empty" id="fieldClaimFilesEmpty">No receipt selected</p></div></div></div>' +
    '<div class="xcl-modal-foot"><button type="button" class="btn" data-action="field-claim-cancel">Cancel</button><button type="button" class="btn btn-primary" data-action="field-claim-save">Submit to Manager</button></div></div></div>';
};

SC.claimWorkspace = function (manager) {
  var all = SC.claimScope(manager);
  var counts = { all: all.length, draft: 0, submitted: 0, returned: 0, done: 0, rejected: 0 };
  all.forEach(function (c) { if (counts[c.status] != null) counts[c.status]++; });
  var tab = SC.state.claimTab || "all";
  var visible = SC.claimVisible(manager);
  if (!visible.some(function (c) { return String(c.id) === String(SC.state.claimId); })) {
    SC.state.claimId = visible[0] ? visible[0].id : 0;
  }
  var selected = all.filter(function (c) { return String(c.id) === String(SC.state.claimId); })[0] || null;
  var filters = [["all", "All"], ["draft", "Draft"], ["submitted", "Submitted"], ["returned", "Returned"], ["done", "Done"], ["rejected", "Rejected"]];
  var pipes = [["draft", "Not yet submitted"], ["submitted", "Awaiting manager review"], ["returned", "Needs correction"], ["done", "Manager review complete"]];
  var title = manager ? "Expense Claims" : "My Claims";
  var crumb = manager
    ? [{ href: "#crm/field-ops/overview", label: "Field Operations" }, { href: "#crm/field-ops/claims", label: "Expense Claims" }]
    : [{ href: "#crm/field-ops/my", label: "My Field Work" }, { href: "#crm/field-ops/my-claims", label: "My Claims" }];
  return SC.crumbs(crumb) +
    '<div class="xcl">' +
      '<div class="xcl-pipes">' + pipes.map(function (p) {
        return '<button type="button" class="xcl-pipe' + (tab === p[0] ? " is-on" : "") + '" data-action="field-claim-filter" data-id="' + p[0] + '"><span>' + p[1] + "</span><strong>" + counts[p[0]] + "</strong></button>";
      }).join("") + "</div>" +
      '<div class="xcl-toolbar"><div><strong>' + title + "</strong><span>" + (manager ? "Review employee expenses and attached bills." : "Add an expense and send the bill to your manager.") + "</span></div>" +
        '<div class="xcl-toolbar-actions"><button type="button" class="btn" data-action="field-claim-refresh">Refresh</button>' +
        (manager ? "" : '<button type="button" class="btn btn-primary" data-action="field-claim-add">+ Add Expense</button>') +
      "</div></div>" +
      '<div class="xcl-workspace"><section class="xcl-queue"><div class="xcl-queue-head"><div class="xcl-queue-title"><strong>' + (manager ? "Expenses" : "My Expenses") + "</strong><span id=\"xclShown\">" + visible.length + " shown</span></div>" +
        '<div class="xcl-tabs">' + filters.map(function (f) {
          return '<button type="button" class="xcl-tab' + (tab === f[0] ? " is-on" : "") + '" data-action="field-claim-filter" data-id="' + f[0] + '">' + f[1] + " " + counts[f[0]] + "</button>";
        }).join("") + "</div>" +
        '<input class="input" id="xclSearch" placeholder="Search claim number or purpose..." value="' + SC.esc(SC.state.claimQ || "") + '"></div>' +
        '<div class="xcl-list" id="xclList">' + SC.claimListHtml(manager) + "</div></section>" +
        '<section class="xcl-detail" id="xclDetail">' + SC.claimDetailHtml(selected, manager) + "</section></div>" +
      (manager ? "" : SC.claimModalHtml()) +
    "</div>";
};

SC.pages.crmFieldClaims = function () {
  return SC.claimWorkspace(true);
};

SC.pages.crmFieldMyClaims = function () {
  return SC.claimWorkspace(false);
};

if (!SC._claimSearchBound) {
  SC._claimSearchBound = true;
  document.addEventListener("input", function (e) {
    if (!e.target || e.target.id !== "xclSearch") return;
    SC.state.claimQ = e.target.value || "";
    var manager = /#crm\/field-ops\/claims$/.test((location.hash || "").split("?")[0]);
    var list = document.getElementById("xclList");
    var shown = document.getElementById("xclShown");
    if (!list) return;
    var visible = SC.claimVisible(manager);
    if (shown) shown.textContent = visible.length + " shown";
    if (!visible.some(function (c) { return String(c.id) === String(SC.state.claimId); })) SC.state.claimId = visible[0] ? visible[0].id : 0;
    list.innerHTML = SC.claimListHtml(manager);
    var detail = document.getElementById("xclDetail");
    var selected = SC.claimScope(manager).filter(function (c) { return String(c.id) === String(SC.state.claimId); })[0] || null;
    if (detail) detail.innerHTML = SC.claimDetailHtml(selected, manager);
  });
}

SC.pages.crmFieldReviews = function () {
  var jobs = (SC.fieldFoPack().jobs || []).filter(function (j) { return SC.foGroup(j) === "review"; });
  return SC.crumbs([{ href: "#crm/field-ops/work", label: "Field Work" }, { href: "#crm/field-ops/reviews", label: "Reviews" }]) +
    SC.pageHead("Field Work Reviews", "Review submitted field work and its supporting evidence.") +
    '<div class="card"><div class="card-b">' + (jobs.length ? jobs.map(function (j) {
      return '<div class="hfo-claim"><div><strong>' + SC.esc(j.title) + "</strong><span>" + SC.esc(j.owner || "") + " · " + SC.esc(j.site_name || "") + "</span></div><div>" + SC.foBadge(j) +
        ' <a class="btn btn-sm" href="#crm/field-ops/job/' + j.id + '">Open proof</a> <button type="button" class="btn btn-sm btn-primary" data-action="field-job-review" data-id="' + j.id + '" data-decision="approve">Approve</button> <button type="button" class="btn btn-sm" data-action="field-job-review" data-id="' + j.id + '" data-decision="return">Return</button></div></div>';
    }).join("") : '<p class="hfo-empty">No field work is waiting for review.</p>') + "</div></div>";
};

SC.pages.crmFieldRecords = function () {
  var jobs = (SC.fieldFoPack().jobs || []).filter(function (j) { return SC.foGroup(j) === "completed"; });
  return SC.crumbs([{ href: "#crm/field-ops/work", label: "Field Work" }, { href: "#crm/field-ops/records", label: "Records" }]) +
    SC.pageHead("Field Work Records", "Find completed work, route evidence, and proof history.") +
    '<div class="card"><div class="card-b">' + (jobs.length ? jobs.map(function (j) {
      return '<a class="hfo-work-row" href="#crm/field-ops/job/' + j.id + '"><span class="hfo-work-copy"><strong>' + SC.esc(j.title) + "</strong><span>" + SC.esc(j.site_name || j.address || "") + "</span></span><span class=\"hfo-work-owner\"><strong>" + SC.esc(j.owner || "") + "</strong><small>" + SC.esc(j.planned_date || "") + "</small></span>" + SC.foBadge(j) + "</a>";
    }).join("") : '<p class="hfo-empty">No completed field work is in this scope yet.</p>') + "</div></div>";
};

SC.pages.crmFieldSettings = function () {
  var types = (SC.fieldFoPack().work_types || []);
  if (!SC.state.fieldTrackCurrent && !SC.state.fieldTrackError) {
    return SC.crumbs([{ href: "#crm/settings", label: "Setup" }, { href: "#crm/settings/tracking", label: "Tracking Settings" }]) +
      SC.empty("Loading tracking settings…");
  }
  return SC.crumbs([{ href: "#crm/settings", label: "Setup" }, { href: "#crm/settings/tracking", label: "Tracking Settings" }]) +
    SC.pageHead("Tracking Settings", "Work types for CRM visits. Stationary rules for the field team are in Sales Settings → Field Tracking, not HRMS.") +
    '<div class="card" style="margin-bottom:12px"><div class="card-b"><a class="btn btn-primary" href="#sales/settings?tab=field-tracking">Open Sales Field Tracking settings</a></div></div>' +
    '<div class="hfo-split"><article class="card"><div class="card-h">Work types</div><div class="card-b hfo-stream">' +
      (types.length ? types.map(function (t) { return '<div class="hfo-stream-row"><strong>' + SC.esc(t) + "</strong><span>Available when assigning field work</span></div>"; }).join("") : '<p class="hfo-empty">No work types configured.</p>') +
    '</div></article><article class="card"><div class="card-h">Proof and leads</div><div class="card-b"><p>Every visit can take proof of work and create a CRM lead. Proof files can be added or removed before upload, and the lead is saved on the same visit.</p><p class="page-sub">Open My Field Work or a visit from Field Work to capture them.</p></div></article></div>';
};

SC.verifiedTrackingSessionId = function (record) {
  if (!record || typeof record !== "object") return 0;
  var candidates = [];
  if (record.job && record.job.tracking_session_id != null) candidates.push(record.job.tracking_session_id);
  if (record.tracking_session_id != null) candidates.push(record.tracking_session_id);
  var i;
  for (i = 0; i < candidates.length; i++) {
    var raw = String(candidates[i]).trim();
    if (!/^[1-9][0-9]*$/.test(raw)) continue;
    return Number(raw);
  }
  return 0;
};

SC.liveTrackingHash = function (record) {
  var id = SC.verifiedTrackingSessionId(record);
  return id ? "#crm/field-ops/live?session=" + id : "#crm/field-ops/live";
};

SC.pages.crmFieldReports = function () {
  var data = SC.state.fieldTrackReport;
  var err = SC.state.fieldTrackReportError;
  var filters = SC.state.fieldReportFilters || {};
  var filterBar = '<div class="card" style="margin-bottom:12px"><div class="card-b" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">' +
    '<label class="field">From<input class="input" id="frFrom" type="date" value="' + SC.esc(filters.from || "") + '"></label>' +
    '<label class="field">To<input class="input" id="frTo" type="date" value="' + SC.esc(filters.to || "") + '"></label>' +
    '<button type="button" class="btn btn-primary" data-action="field-report-apply">Apply</button>' +
    '<a class="btn" href="#crm/field-ops/live" data-go="#crm/field-ops/live">Open Live Tracking map</a></div></div>';
  if (!data && !err) return filterBar + SC.empty("Loading field reports…");
  if (err) return filterBar + SC.pageHead("Field reports", "") + '<div class="card"><div class="card-b" style="color:var(--danger)">' + SC.esc(err) + "</div></div>";
  var sum = data.summary || {};
  var items = data.items || [];
  var table = items.length
    ? SC.table(["Person", "Started", "Status", "Sales km", "Minutes", "Proofs", "Leads", "Tracking route", "Detail"], items.map(function (s) {
        var trackId = SC.verifiedTrackingSessionId(s);
        return { cells: [
          SC.esc(s.owner || ("#" + s.user_id)),
          SC.esc(s.started_at || ""),
          SC.statusChip(s.status),
          String(s.distance_km || 0),
          String(s.duration_min || 0),
          String(s.proofs_count || 0),
          String(s.leads_count || 0),
          trackId ? '<a href="#crm/field-ops/live?session=' + trackId + '" data-go="#crm/field-ops/live?session=' + trackId + '">View Tracking Route</a>' : "—",
          '<a href="#crm/field-reports/' + s.id + '">Detail</a>'
        ] };
      }))
    : '<div class="empty">No field-work activity in this period.</div>';
  return SC.pageHead("Field Reports", "Sales field-work activity, including customer visits and proofs. Kilometres on this report belong to the field-work record. Current locations stay on Live Tracking.") +
    filterBar +
    '<div class="rpt-kpi-row">' +
      SC.rptKpi("Sessions", String(sum.sessions || 0)) +
      SC.rptKpi("Sales distance", (sum.distance_km || 0) + " km") +
      SC.rptKpi("Proofs", String(sum.proofs || 0)) +
      SC.rptKpi("Field leads", String(sum.leads || 0)) +
    "</div>" + table;
};

SC.pages.crmFieldReportDetail = function (id) {
  var run = SC.state.fieldTrackDetail;
  if (!run || String(run.id) !== String(id)) return SC.empty("Loading session…");
  var pointCount = (run.points || []).length;
  var trackId = SC.verifiedTrackingSessionId(run);
  var href = SC.liveTrackingHash(run);
  var openBtn = trackId
    ? '<a class="btn btn-primary" href="' + href + '" data-go="' + href + '">View Tracking Route</a>'
    : '<a class="btn" href="#crm/field-ops/live" data-go="#crm/field-ops/live">Open Live Tracking</a>';
  return SC.pageHead("Field work", (run.owner || "") + " · " + (run.distance_km || 0) + " km on this field-work record", openBtn) +
    '<div class="card"><div class="card-b"><p>This is the field-work record, including proofs. The kilometre figure belongs to this record.' +
    (trackId ? " View Tracking Route opens Tracking session " + trackId + "." : " This report number is not a Tracking session, so no Tracking route is opened from it.") +
    " This record returned " + pointCount + " location samples and may stop at 500.</p><p>" + openBtn + "</p></div></div>" +
    '<div class="card" style="margin-top:14px"><div class="card-h">Proof of work</div><div class="card-b">' + SC.fieldProofHtml(run.proofs) + "</div></div>";
};
