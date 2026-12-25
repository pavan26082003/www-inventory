/**
 * Shared Field / WFH / Hybrid / Office self attendance.
 * Check-in/out requires server-verified face recognition + GPS.
 * Live photo is evidence only; identity comes from face_descriptor.
 * Policy and next action come from GET hrms/admin/attendance/self/context.
 */
(function () {
  if (window.HRMSSelfAttendance && window.HRMSSelfAttendance.version >= 9) return;

  var roots = [];
  var states = typeof WeakMap === "function" ? new WeakMap() : null;
  var stateList = [];
  var refreshTimer = 0;
  var listenersBound = false;

  function stateFor(root) {
    if (states) {
      if (!states.get(root)) states.set(root, blankState());
      return states.get(root);
    }
    for (var i = 0; i < stateList.length; i++) {
      if (stateList[i].root === root) return stateList[i].state;
    }
    var created = blankState();
    stateList.push({ root: root, state: created });
    return created;
  }

  function blankState() {
    return {
      context: null,
      action: "",
      location: null,
      locationAt: 0,
      stream: null,
      photoBlob: null,
      faceDescriptor: null,
      previewUrl: "",
      busy: false,
      loading: false,
      intent: null,
      faceModelsReady: false
    };
  }

  function node(root, selector) {
    return root ? root.querySelector(selector) : null;
  }

  function appendAuth(url) {
    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function") {
      return window.HRMS_ADMIN.appendAuthQuery(url);
    }
    return url;
  }

  function attendanceTime(value) {
    value = String(value || "").trim();
    if (!value) return "Not recorded";
    var normalized = value.indexOf("T") === -1 ? value.replace(" ", "T") : value;
    var date = new Date(normalized);
    return isNaN(date.getTime())
      ? value
      : date.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
  }

  function labelize(value) {
    value = String(value || "").replace(/_/g, " ").trim();
    if (!value) return "Not recorded";
    return value.replace(/\b\w/g, function (ch) { return ch.toUpperCase(); });
  }

  function locationRequired(state) {
    var policy = state.context && state.context.policy ? state.context.policy : {};
    return policy.location_required === true || policy.location_required === 1 || policy.location_required === "1";
  }

  function faceRequired(state) {
    var policy = state.context && state.context.policy ? state.context.policy : {};
    return policy.face_required === true || policy.face_required === 1 || policy.face_required === "1";
  }

  function faceEnrolled(state) {
    var face = state.context && state.context.face ? state.context.face : {};
    return !!(face.face_enrolled === true || face.face_enrolled === 1 || face.face_enrolled === "1");
  }

  function photoRequired(state) {
    var policy = state.context && state.context.policy ? state.context.policy : {};
    if (faceRequired(state)) return true;
    if (state.action === "check_out") {
      return policy.check_out_photo_required === true || policy.check_out_photo_required === 1 || policy.check_out_photo_required === "1";
    }
    return policy.check_in_photo_required === true || policy.check_in_photo_required === 1 || policy.check_in_photo_required === "1";
  }

  function loadFaceAssets(root) {
    return new Promise(function (resolve, reject) {
      var modelUrl = root.getAttribute("data-face-model-url") || "";
      var scriptUrl = root.getAttribute("data-face-js-url") || "";
      function models() {
        if (!modelUrl || !window.faceapi) {
          reject(new Error("Face recognition assets are unavailable."));
          return;
        }
        Promise.all([
          faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
          faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
          faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl)
        ]).then(function () { resolve(true); }).catch(function () {
          reject(new Error("Unable to load face recognition models."));
        });
      }
      if (window.faceapi) { models(); return; }
      if (!scriptUrl) { reject(new Error("Face recognition script is unavailable.")); return; }
      var existing = document.querySelector('script[data-hrms-sa-face-api="1"]');
      if (existing) {
        existing.addEventListener("load", models);
        existing.addEventListener("error", function () { reject(new Error("Unable to load face recognition.")); });
        return;
      }
      var script = document.createElement("script");
      script.src = scriptUrl;
      script.async = true;
      script.setAttribute("data-hrms-sa-face-api", "1");
      script.onload = models;
      script.onerror = function () { reject(new Error("Unable to load face recognition.")); };
      document.head.appendChild(script);
    });
  }

  function maxAccuracy(state) {
    var policy = state.context && state.context.policy ? state.context.policy : {};
    var max = parseFloat(policy.maximum_accuracy_meters || 150);
    if (!isFinite(max) || max < 20) max = 150;
    return max;
  }

  function setProof(root, selector, message, kind) {
    var el = node(root, selector);
    if (!el) return;
    el.textContent = message || "";
    el.className = "er-proof-state" + (kind === "ready" ? " is-ready" : (kind === "error" ? " is-error" : ""));
  }

  function setError(root, message) {
    var inline = node(root, ".sa-premium [data-sa-inline-error]");
    if (inline) { inline.textContent = message || ""; inline.hidden = !message; }
    var el = node(root, "[data-er-attendance-error]");
    if (!el) return;
    el.textContent = message || "";
    el.hidden = !message;
  }

  function icons() {
    if (window.lucide && typeof window.lucide.createIcons === "function") {
      try { window.lucide.createIcons(); } catch (e) {}
    }
  }

  function revealSurfaces(root, eligible) {
    root.querySelectorAll("[data-sa-surface]").forEach(function (el) {
      el.hidden = !eligible;
    });
    var slotStatus = node(root, "[data-hrms-sa-status]");
    if (slotStatus) slotStatus.hidden = !!eligible;
  }

  function render(root) {
    var state = stateFor(root);
    var context = state.context || {};
    var today = context.today || {};
    var policy = context.policy || {};
    var eligible = !!context.eligible;
    var action = eligible ? String(today.next_action || "") : "";
    state.action = action;

    var message = node(root, "[data-er-attendance-message]");
    var mode = node(root, "[data-er-attendance-mode]");
    var proof = node(root, "[data-er-attendance-proof]");
    var checkIn = node(root, "[data-er-attendance-in]");
    var checkOut = node(root, "[data-er-attendance-out]");
    var status = node(root, "[data-er-attendance-status]");
    var review = node(root, "[data-er-attendance-review]");
    var button = node(root, "[data-er-attendance-open]");
    var label = button ? button.querySelector("span") : null;
    var card = node(root, "[data-er-self-attendance]");
    var slotStatus = node(root, "[data-hrms-sa-status]");

    var profileLayout = card && (card.classList.contains("sa-layout") || card.classList.contains("sa-clock-page"));
    if (card && !profileLayout) card.hidden = !eligible;
    revealSurfaces(root, eligible);

    if (slotStatus && !eligible) {
      slotStatus.hidden = false;
      slotStatus.textContent = context.message || (state.loading
        ? "Checking self-attendance eligibility…"
        : "Self attendance is not available for today. Office attendance stays on the processed record above.");
    }

    if (message) {
      message.textContent = context.message || (eligible
        ? "Self attendance is available for today."
        : "Self attendance is not assigned for today.");
    }
    if (mode) {
      mode.textContent = eligible ? (context.mode_label || "Assigned mode") : "Not eligible";
      mode.className = "er-chip" + (eligible ? " is-info" : "");
    }
    if (proof) {
      proof.textContent = !eligible
        ? "Read only"
        : (!faceEnrolled(state) && faceRequired(state)
          ? "Face enrollment required"
          : "Face recognition + GPS");
    }
    var blankTime = profileLayout ? "---" : "Not recorded";
    if (checkIn) checkIn.textContent = today.check_in_at ? attendanceTime(today.check_in_at) : blankTime;
    if (checkOut) checkOut.textContent = today.check_out_at ? attendanceTime(today.check_out_at) : blankTime;
    var hours = node(root, "[data-er-attendance-hours]");
    if (hours) {
      var mins = parseInt(today.work_minutes, 10);
      if (!isFinite(mins) || mins < 0) mins = 0;
      hours.textContent = (profileLayout || mins > 0)
        ? (Math.floor(mins / 60) + "h " + ("0" + (mins % 60)).slice(-2) + "m")
        : "---";
    }
    var sessions = node(root, "[data-er-attendance-sessions]");
    if (sessions) {
      var sessionCount = parseInt(today.completed_sessions, 10);
      if (!isFinite(sessionCount)) sessionCount = today.checked_out ? 1 : 0;
      sessions.textContent = String(Math.max(0, sessionCount));
    }
    var breakCaption = node(root, "[data-er-attendance-break-caption]");
    var summaryLine = node(root, "[data-er-attendance-session-summary]");
    var hasMulti = !!policy.multiple_sessions && today.break_minutes != null;
    var minutesLabel = function(n){n=Math.max(0,Number(n)||0); return Math.floor(n/60)+"h "+("0"+(n%60)).slice(-2)+"m";};
    if (breakCaption) breakCaption.textContent = hasMulti ? "Recorded breaks: "+minutesLabel(today.break_minutes) : "Calculated by HRMS";
    if (summaryLine) { summaryLine.hidden=!hasMulti; summaryLine.textContent=hasMulti ? minutesLabel(today.work_minutes)+" worked · "+minutesLabel(today.break_minutes)+" break · "+(Number(today.completed_sessions)||0)+" completed sessions" : ""; }
    var punchList = node(root, "[data-er-attendance-punches]");
    if (punchList && !node(root, ".sa-premium")) {
      var punches = Array.isArray(today.punches) ? today.punches : [];
      if (!punches.length) {
        punchList.innerHTML = "<p>No punches recorded yet.</p>";
      } else {
        punchList.innerHTML = punches.map(function (punch) {
          var name = punch.action === "check_out" ? "Check out" : "Check in";
          return "<div><b>" + name + "</b><span>" + attendanceTime(punch.at) + "</span></div>";
        }).join("");
      }
    }
    var dateLine = node(root, "[data-er-attendance-date]");
    if (dateLine && !dateLine.textContent) {
      dateLine.textContent = new Date().toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" });
    }
    if (status) status.textContent = today.status ? labelize(today.status) : "Not processed yet";
    var reviewRequired = !!policy.requires_manager_review;
    if (review) {
      review.textContent = profileLayout
        ? (reviewRequired ? "Required" : "Not Required")
        : (reviewRequired
          ? (today.approval_status ? labelize(today.approval_status) : "Manager review required")
          : (today.evidence_status ? labelize(today.evidence_status) : "No manager review required"));
      review.className = profileLayout ? ("sa-badge" + (reviewRequired ? " is-required" : "")) : review.className;
    }
    var locationPolicy = node(root, "[data-er-attendance-location-policy]");
    var photoPolicy = node(root, "[data-er-attendance-photo-policy]");
    var photoNeeded = !!(policy.live_photo_required || policy.check_in_photo_required || policy.check_out_photo_required || policy.face_required);
    if (locationPolicy) {
      locationPolicy.textContent = locationRequired(state) ? "Required" : "Not Required";
      locationPolicy.className = "sa-badge" + (locationRequired(state) ? " is-required" : "");
    }
    if (photoPolicy) {
      photoPolicy.textContent = faceRequired(state) ? "Face + photo" : (photoNeeded ? "Required" : "Not Required");
      photoPolicy.className = "sa-badge" + ((faceRequired(state) || photoNeeded) ? " is-required" : "");
    }
    var ready = node(root, "[data-er-attendance-ready]");
    var readyLabel = node(root, "[data-er-attendance-ready-label]");
    var banner = node(root, "[data-er-attendance-banner]");
    if (readyLabel) {
      readyLabel.textContent = state.loading
        ? "Checking eligibility"
        : (!eligible
          ? "Not available today"
          : (action === "check_out" ? "Ready to Check Out" : (action === "completed" ? "Attendance completed" : "Ready to Check In")));
    }
    if (ready) {
      ready.className = "sa-ready " + (state.loading ? "is-loading" : (!eligible ? "is-muted" : (action === "completed" ? "is-done" : "is-ready")));
    }
    if (banner) {
      banner.className = "sa-banner " + (eligible && !state.loading ? "is-approved" : (state.loading ? "is-loading" : "is-muted"));
    }
    if (message) {
      var wfh = context.wfh_request || {};
      if (state.loading) message.textContent = "Checking today’s eligibility…";
      else if (eligible && String(wfh.status || "") === "approved") message.textContent = (context.mode_label || "Work From Home") + " · Approved today";
      else if (eligible && faceRequired(state) && !faceEnrolled(state)) message.textContent = context.message || "Face enrollment is required before self attendance. Contact HR.";
      else if (eligible && action === "review") message.textContent = context.message || "Attendance requires HR review.";
      else if (eligible) message.textContent = (context.mode_label || "Self attendance") + " · Face + GPS required";
      else message.textContent = context.message || "Self attendance is not available today.";
    }
    if (button && label) {
      var actionable = eligible && (action === "check_in" || action === "check_out") && (!faceRequired(state) || faceEnrolled(state));
      button.disabled = !actionable || state.loading;
      button.hidden = profileLayout ? (!state.loading && !actionable && !eligible) : !eligible;
      if (profileLayout && !eligible && !state.loading) button.hidden = true;
      label.textContent = state.loading
        ? "Checking…"
        : (action === "check_out" ? "Check Out" : (action === "check_in" ? (today.next_action_label || "Check In") : (action === "review" ? "Review required" : "Completed")));
      var actionIcon = button.querySelector("i");
      var iconName = action === "check_out" ? "log-out" : "log-in";
      if (!actionIcon && node(root, ".sa-premium")) {
        var renderedIcon = button.querySelector("svg");
        if (renderedIcon && !renderedIcon.classList.contains("lucide-" + iconName)) {
          actionIcon = document.createElement("i");
          actionIcon.setAttribute("aria-hidden", "true");
          renderedIcon.replaceWith(actionIcon);
        }
      }
      if (actionIcon) actionIcon.setAttribute("data-lucide", iconName);
    }
    var premium = node(root, ".sa-premium");
    if (premium) {
      var known = !state.loading && context.available === true;
      var phase = state.loading ? "loading" : (!eligible ? "unavailable" : (action === "check_out" ? "working" : (action === "completed" ? "done" : (action === "review" ? "unavailable" : "ready"))));
      premium.setAttribute("data-sa-state", phase);
      var dateEl = node(premium, "[data-sa-report-date]");
      if (dateEl) dateEl.textContent = context.date || "Today";
      var availableHours = known && today.work_minutes != null && isFinite(Number(today.work_minutes));
      if (hours && !availableHours) hours.textContent = "—";
      if (sessions && (!known || today.completed_sessions == null)) sessions.textContent = "—";
      if (checkIn) checkIn.textContent = known && today.check_in_at ? attendanceTime(today.check_in_at) : "—";
      if (checkOut) checkOut.textContent = known && today.check_out_at ? attendanceTime(today.check_out_at) : "—";
      if (status) status.textContent = known ? (today.status ? labelize(today.status) : "Not processed yet") : "Unavailable";
      var stepIn = node(premium, '[data-sa-step="in"]');
      var stepOut = node(premium, '[data-sa-step="out"]');
      if (stepIn) stepIn.classList.toggle("is-recorded", known && !!today.check_in_at);
      if (stepOut) stepOut.classList.toggle("is-recorded", known && !!today.check_out_at);
      var count = node(premium, "[data-sa-punch-count]");
      var recorded = known && Array.isArray(today.punches) ? today.punches : [];
      if (count) count.textContent = known ? String(recorded.length) + (recorded.length === 1 ? " punch" : " punches") : "—";
      if (punchList) {
        punchList.textContent = "";
        if (!recorded.length) {
          var empty = document.createElement("p");
          empty.className = "sa-empty-history";
          empty.textContent = state.loading ? "Loading attendance activity…" : (known ? "No self attendance punches recorded today." : "Attendance activity is unavailable.");
          punchList.appendChild(empty);
        } else {
          recorded.forEach(function (punch) {
            var row = document.createElement("div");
            row.className = "sa-punch-row";
            var out = punch.action === "check_out";
            row.setAttribute("data-kind", out ? "out" : "in");
            var marker = document.createElement("i");
            marker.className = "sa-punch-dot";
            marker.setAttribute("aria-hidden", "true");
            var name = document.createElement("b");
            name.textContent = out ? "Check out" : "Check in";
            var time = document.createElement("span");
            time.textContent = attendanceTime(punch.at);
            row.appendChild(marker); row.appendChild(name); row.appendChild(time);
            punchList.appendChild(row);
          });
        }
      }
      if (button && label && state.busy) { button.disabled = true; label.textContent = "Saving…"; }
    }
    root.dispatchEvent(new CustomEvent("hrms-sa-rendered", { bubbles: true }));
    icons();
  }

  function ensureDialog(root) {
    var existing = node(root, "[data-er-attendance-dialog]");
    if (existing && existing.getAttribute("data-sa-dialog-version") !== "2") {
      var oldBackdrop = node(root, "[data-er-attendance-backdrop]");
      if (oldBackdrop) oldBackdrop.parentNode.removeChild(oldBackdrop);
      existing.parentNode.removeChild(existing);
      existing = null;
    }
    if (existing) return;
    var wrap = document.createElement("div");
    wrap.innerHTML =
      '<div class="er-attendance-backdrop" data-er-attendance-backdrop hidden></div>' +
      '<div class="er-attendance-dialog hrms-sa-sheet sa-face-dialog" data-er-attendance-dialog data-sa-dialog-version="2" hidden role="dialog" aria-modal="true">' +
        '<div class="er-attendance-dialog-head">' +
          '<div class="sa-face-heading"><span class="sa-face-icon" aria-hidden="true"><i data-lucide="scan-face"></i></span>' +
          '<div><div class="sa-face-kicker">SELF ATTENDANCE</div><h3 data-er-attendance-dialog-title>Check in</h3></div></div>' +
          '<button type="button" class="er-btn sa-face-close" data-er-attendance-close aria-label="Close"><i data-lucide="x"></i></button>' +
        '</div>' +
        '<div class="er-attendance-dialog-body">' +
          '<div class="sa-face-steps" aria-hidden="true"><span class="is-current">1. Location</span><span>2. Face</span><span>3. Submit</span></div>' +
          '<div class="er-proof-grid">' +
            '<section class="er-proof sa-face-proof" data-er-location-proof>' +
              '<strong>Current location</strong>' +
              '<p>We need your live GPS position within the allowed accuracy.</p>' +
              '<div class="er-proof-actions"><button type="button" class="er-btn" data-er-location-capture><i data-lucide="map-pin"></i><span>Capture location</span></button></div>' +
              '<div class="er-proof-state" data-er-location-state>Waiting for location.</div>' +
            '</section>' +
            '<section class="er-proof sa-face-proof" data-er-photo-proof>' +
              '<strong>Face recognition</strong>' +
              '<p>Look straight at the camera. Your face is matched to your enrollment.</p>' +
              '<div class="sa-camera-frame" data-sa-camera-frame>' +
                '<video class="er-camera" data-er-camera autoplay playsinline muted></video>' +
                '<img class="er-photo-preview" data-er-photo-preview alt="" hidden>' +
                '<div class="sa-face-guide" aria-hidden="true"></div>' +
                '<div class="sa-face-camera-tag"><i data-lucide="camera"></i><span>Live camera</span></div>' +
              '</div>' +
              '<div class="er-proof-actions">' +
                '<button type="button" class="er-btn" data-er-camera-start><i data-lucide="video"></i><span>Start camera</span></button>' +
                '<button type="button" class="er-btn is-primary" data-er-photo-capture disabled><i data-lucide="scan-face"></i><span>Capture &amp; recognize</span></button>' +
                '<button type="button" class="er-btn" data-er-photo-retake hidden><i data-lucide="refresh-cw"></i><span>Retake</span></button>' +
              '</div>' +
              '<div class="er-proof-state" data-er-photo-state>Waiting for face capture.</div>' +
            '</section>' +
          '</div>' +
          '<div class="sa-face-privacy"><i data-lucide="shield-check"></i><span>Location and face match are verified on the server. The live photo is kept only as attendance evidence.</span></div>' +
          '<div class="er-attendance-error" data-er-attendance-error hidden></div>' +
        '</div>' +
        '<div class="er-attendance-dialog-foot">' +
          '<button type="button" class="er-btn" data-er-attendance-close>Cancel</button>' +
          '<button type="button" class="er-btn is-primary" data-er-attendance-submit disabled><i data-lucide="check"></i><span>Submit attendance</span></button>' +
        '</div>' +
      '</div>';
    while (wrap.firstChild) root.appendChild(wrap.firstChild);
  }

  function setCameraCaptured(root, captured) {
    var frame = node(root, "[data-sa-camera-frame]");
    if (frame) frame.classList.toggle("is-captured", !!captured);
  }

  function stopCamera(root) {
    var state = stateFor(root);
    if (state.stream) {
      state.stream.getTracks().forEach(function (track) { track.stop(); });
      state.stream = null;
    }
    var video = node(root, "[data-er-camera]");
    if (video) video.srcObject = null;
  }

  function clearPhoto(root) {
    var state = stateFor(root);
    state.photoBlob = null;
    state.faceDescriptor = null;
    if (state.previewUrl) {
      URL.revokeObjectURL(state.previewUrl);
      state.previewUrl = "";
    }
    var preview = node(root, "[data-er-photo-preview]");
    var video = node(root, "[data-er-camera]");
    var retake = node(root, "[data-er-photo-retake]");
    var capture = node(root, "[data-er-photo-capture]");
    if (preview) {
      preview.removeAttribute("src");
      preview.alt = "";
      preview.hidden = true;
    }
    if (video) video.hidden = false;
    if (retake) retake.hidden = true;
    if (capture) { capture.hidden = false; capture.disabled = !state.stream; }
    var startCam = node(root, "[data-er-camera-start]");
    if (startCam) startCam.hidden = false;
    setCameraCaptured(root, false);
  }

  function updateSubmit(root) {
    var state = stateFor(root);
    var submit = node(root, "[data-er-attendance-submit]");
    if (!submit) return;
    var limit = maxAccuracy(state);
    var fresh = state.location && state.locationAt && (Date.now() - state.locationAt) < 120000;
    var locationReady = !locationRequired(state) || (fresh && state.location.accuracy <= limit);
    var photoReady = !photoRequired(state) || !!state.photoBlob;
    var faceReady = !faceRequired(state) || (Array.isArray(state.faceDescriptor) && state.faceDescriptor.length >= 128);
    submit.disabled = state.busy || !locationReady || !photoReady || !faceReady;
  }

  function locationErrorMessage(error) {
    var code = error && error.code;
    if (code === 1) return "Location permission was denied. Allow location for this site, then retry.";
    if (code === 2) return "Location services are unavailable on this device.";
    if (code === 3) return "Location timed out. Move to a clearer signal and retry.";
    return "Current location could not be captured.";
  }

  function captureLocation(root) {
    var state = stateFor(root);
    state.location = null;
    state.locationAt = 0;
    if (!navigator.geolocation) {
      setProof(root, "[data-er-location-state]", "This browser cannot provide a location.", "error");
      updateSubmit(root);
      return;
    }
    setProof(root, "[data-er-location-state]", "Capturing current location…", "");
    navigator.geolocation.getCurrentPosition(function (position) {
      var accuracy = position.coords.accuracy;
      var age = position.timestamp ? Date.now() - position.timestamp : 0;
      if (age > 120000) {
        state.location = null;
        setProof(root, "[data-er-location-state]", "The location reading is stale. Retry location.", "error");
        updateSubmit(root);
        return;
      }
      state.location = {
        latitude: position.coords.latitude,
        longitude: position.coords.longitude,
        accuracy: accuracy
      };
      state.locationAt = Date.now();
      var limit = maxAccuracy(state);
      if (accuracy > limit) {
        setProof(root, "[data-er-location-state]", "Accuracy " + Math.round(accuracy) + "m. Required " + Math.round(limit) + "m or better.", "error");
      } else {
        setProof(root, "[data-er-location-state]", "Location ready · " + Math.round(accuracy) + "m accuracy", "ready");
      }
      updateSubmit(root);
    }, function (error) {
      state.location = null;
      state.locationAt = 0;
      setProof(root, "[data-er-location-state]", locationErrorMessage(error), "error");
      updateSubmit(root);
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  }

  function startCamera(root) {
    var state = stateFor(root);
    if (!photoRequired(state) && !faceRequired(state)) return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      setProof(root, "[data-er-photo-state]", "This browser cannot open a camera.", "error");
      return;
    }
    stopCamera(root);
    setProof(root, "[data-er-photo-state]", faceRequired(state) ? "Starting camera for face recognition…" : "Starting camera…", "");
    var prepare = faceRequired(state) ? loadFaceAssets(root) : Promise.resolve(true);
    prepare.then(function () {
      state.faceModelsReady = true;
      return navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
    }).then(function (stream) {
        var activeDialog = node(root,"[data-er-attendance-dialog]");
        if (!activeDialog || activeDialog.hidden || !state.intent) { stream.getTracks().forEach(function(track){track.stop();}); return; }
        state.stream = stream;
        var video = node(root, "[data-er-camera]");
        var capture = node(root, "[data-er-photo-capture]");
        if (video) { video.hidden = false; video.srcObject = stream; }
        if (capture) capture.disabled = false;
        setProof(root, "[data-er-photo-state]", faceRequired(state) ? "Camera ready. Look straight at the camera, then capture." : "Camera ready. Capture a fresh live photo.", "");
      })
      .catch(function (error) {
        setProof(root, "[data-er-photo-state]", (error && error.message) ? error.message : "Camera permission was denied. Allow the camera, then retry.", "error");
      });
  }

  function capturePhoto(root) {
    var state = stateFor(root);
    var video = node(root, "[data-er-camera]");
    if (!video || !video.videoWidth || !video.videoHeight) {
      setProof(root, "[data-er-photo-state]", "Camera is not ready yet.", "error");
      return;
    }
    var canvas = document.createElement("canvas");
    var ratio = Math.min(1, 960 / video.videoWidth);
    canvas.width = Math.max(160, Math.round(video.videoWidth * ratio));
    canvas.height = Math.max(160, Math.round(video.videoHeight * ratio));
    canvas.getContext("2d").drawImage(video, 0, 0, canvas.width, canvas.height);

    function finish(blob, descriptor) {
      if (!blob) {
        setProof(root, "[data-er-photo-state]", "Unable to capture the photo. Retry.", "error");
        return;
      }
      if (faceRequired(state) && (!Array.isArray(descriptor) || descriptor.length < 128)) {
        setProof(root, "[data-er-photo-state]", "No clear face detected. Center your face and retake.", "error");
        return;
      }
      if (state.previewUrl) URL.revokeObjectURL(state.previewUrl);
      state.photoBlob = blob;
      state.faceDescriptor = Array.isArray(descriptor) ? descriptor : null;
      state.previewUrl = URL.createObjectURL(blob);
      var preview = node(root, "[data-er-photo-preview]");
      var capture = node(root, "[data-er-photo-capture]");
      var retake = node(root, "[data-er-photo-retake]");
      var startCam = node(root, "[data-er-camera-start]");
      if (preview) {
        preview.alt = "Captured attendance photo";
        preview.src = state.previewUrl;
        preview.hidden = false;
      }
      video.hidden = true;
      if (capture) capture.hidden = true;
      if (startCam) startCam.hidden = true;
      if (retake) retake.hidden = false;
      setCameraCaptured(root, true);
      stopCamera(root);
      setProof(root, "[data-er-photo-state]", faceRequired(state) ? "Face captured for recognition." : "Live photo captured.", "ready");
      updateSubmit(root);
      icons();
    }

    if (!faceRequired(state)) {
      canvas.toBlob(function (blob) { finish(blob, null); }, "image/jpeg", 0.86);
      return;
    }

    setProof(root, "[data-er-photo-state]", "Recognizing face…", "");
    loadFaceAssets(root).then(function () {
      var options = new faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.65 });
      return faceapi.detectAllFaces(canvas, options).withFaceLandmarks().withFaceDescriptors();
    }).then(function (detections) {
      if (!detections || detections.length !== 1) {
        throw new Error(detections && detections.length > 1
          ? "Multiple faces detected. Only you should be in the frame."
          : "No clear face detected. Center your face and retake.");
      }
      var descriptor = Array.from(detections[0].descriptor || []);
      canvas.toBlob(function (blob) { finish(blob, descriptor); }, "image/jpeg", 0.86);
    }).catch(function (error) {
      state.faceDescriptor = null;
      setProof(root, "[data-er-photo-state]", (error && error.message) ? error.message : "Face recognition failed. Retake.", "error");
      updateSubmit(root);
    });
  }

  function openDialog(root) {
    var state = stateFor(root);
    if (state.busy || state.loading || (state.action !== "check_in" && state.action !== "check_out")) return;
    if (faceRequired(state) && !faceEnrolled(state)) {
      setError(root, "Face enrollment is required before self attendance. Contact HR.");
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
        window.HRMS_ADMIN.showToast("Face enrollment is required before self attendance. Contact HR.", "error");
      }
      return;
    }
    state.intent = {action:state.action, date:String((state.context || {}).date || ""), last:String(((state.context || {}).today || {}).last_event_id || 0)};
    if (!photoRequired(state) && !locationRequired(state) && !faceRequired(state)) {
      submit(root);
      return;
    }
    ensureDialog(root);
    state.location = null;
    state.locationAt = 0;
    state.busy = false;
    clearPhoto(root);
    var dialog = node(root, "[data-er-attendance-dialog]");
    var backdrop = node(root, "[data-er-attendance-backdrop]");
    var title = node(root, "[data-er-attendance-dialog-title]");
    var submitText = node(root, "[data-er-attendance-submit] span");
    var photoProof = node(root, "[data-er-photo-proof]");
    var locationProof = node(root, "[data-er-location-proof]");
    if (title) title.textContent = state.action === "check_out" ? "Check out" : "Check in";
    if (submitText) submitText.textContent = state.action === "check_out" ? "Submit check out" : "Submit check in";
    if (photoProof) photoProof.hidden = !(photoRequired(state) || faceRequired(state));
    if (locationProof) locationProof.hidden = !locationRequired(state);
    var steps = node(root, ".sa-face-steps");
    if (steps) {
      var marks = steps.querySelectorAll("span");
      if (marks[0]) marks[0].classList.toggle("is-current", true);
      if (marks[1]) marks[1].classList.toggle("is-current", !!(photoRequired(state) || faceRequired(state)));
      if (marks[2]) marks[2].classList.remove("is-current");
    }
    var startCam = node(root, "[data-er-camera-start]");
    if (startCam) startCam.hidden = false;
    setCameraCaptured(root, false);
    if (dialog) dialog.hidden = false;
    if (backdrop) backdrop.hidden = false;
    document.documentElement.classList.add("has-er-attendance-dialog");
    setProof(root, "[data-er-photo-state]", faceRequired(state) ? "Waiting for face capture." : "Waiting for live photo.", "");
    setError(root, "");
    updateSubmit(root);
    icons();
    if (locationRequired(state)) captureLocation(root);
    if (photoRequired(state) || faceRequired(state)) startCamera(root);
  }

  function closeDialog(root) {
    var dialog = node(root, "[data-er-attendance-dialog]");
    var backdrop = node(root, "[data-er-attendance-backdrop]");
    if (dialog) dialog.hidden = true;
    if (backdrop) backdrop.hidden = true;
    document.documentElement.classList.remove("has-er-attendance-dialog");
    stopCamera(root);
    clearPhoto(root);
    var state = stateFor(root);
    state.busy = false;
    state.intent = null;
    state.location = null;
    state.locationAt = 0;
  }

  function deviceId() {
    var key = "hrms_self_attendance_device_id";
    try {
      var value = localStorage.getItem(key);
      if (value) return value;
      value = "browser-" + Date.now() + "-" + Math.random().toString(16).slice(2);
      localStorage.setItem(key, value);
      return value;
    } catch (e) {
      return "browser-session-" + Date.now();
    }
  }

  function readJson(response) {
    return response.text().then(function (text) {
      var json = null;
      try { json = text ? JSON.parse(text) : {}; } catch (e) { json = null; }
      if (!response.ok || !json || json.success === false) {
        throw new Error(json && json.message ? json.message : "Unable to complete attendance.");
      }
      return json;
    });
  }

  function refresh(root) {
    var endpoint = root.getAttribute("data-self-attendance-context-url") || "";
    var state = stateFor(root);
    if (!endpoint) return Promise.resolve();
    state.loading = true;
    render(root);
    return fetch(appendAuth(endpoint), {
      method: "GET",
      credentials: "same-origin",
      headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" }
    }).then(readJson).then(function (json) {
      state.loading = false;
      state.context = json.data || {};
      render(root);
      return state.context;
    }).catch(function (error) {
      state.loading = false;
      state.context = {
        eligible: false,
        message: error && error.message ? error.message : "Unable to load self attendance."
      };
      render(root);
    });
  }

  function submit(root) {
    var state = stateFor(root);
    var endpoint = root.getAttribute("data-self-attendance-punch-url") || "";
    if (state.busy || !endpoint || !state.action || !state.intent) return;
    var current = state.context || {};
    if (state.intent.action !== state.action || state.intent.date !== String(current.date || "") || state.intent.last !== String((current.today || {}).last_event_id || 0)) {
      closeDialog(root); refresh(root); return;
    }
    if (photoRequired(state) && !state.photoBlob) { setError(root,"Capture your face first."); return; }
    if (faceRequired(state) && (!Array.isArray(state.faceDescriptor) || state.faceDescriptor.length < 128)) {
      setError(root, "Face recognition is required. Capture your face clearly and try again.");
      return;
    }
    if (locationRequired(state)) {
      if (!state.location || (Date.now() - state.locationAt) >= 120000) {
        setError(root, "Location is required. Capture location again.");
        updateSubmit(root);
        return;
      }
    }
    state.busy = true;
    if (node(root, ".sa-premium")) render(root);
    updateSubmit(root);
    setError(root, "");
    var data = new FormData();
    data.append("action", state.intent.action);
    data.append("expected_last_event_id", state.intent.last);
    data.append("expected_attendance_date", state.intent.date);
    if (state.location) {
      data.append("latitude", String(state.location.latitude));
      data.append("longitude", String(state.location.longitude));
      data.append("accuracy_meters", String(state.location.accuracy));
    }
    data.append("captured_at_device", new Date().toISOString());
    data.append("device_id", deviceId());
    if (state.photoBlob) data.append("live_photo", state.photoBlob, "live-camera.jpg");
    if (Array.isArray(state.faceDescriptor) && state.faceDescriptor.length) {
      data.append("face_descriptor", JSON.stringify(state.faceDescriptor));
    }
    var csrfName = root.getAttribute("data-csrf-name") || "";
    var csrfHash = root.getAttribute("data-csrf-hash") || "";
    if (csrfName && csrfHash) data.append(csrfName, csrfHash);
    fetch(appendAuth(endpoint), {
      method: "POST",
      credentials: "same-origin",
      headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "application/json" },
      body: data
    }).then(readJson).then(function (json) {
      state.busy = false;
      closeDialog(root);
      if (json.data && json.data.context) {
        state.context = json.data.context;
        render(root);
      } else {
        refresh(root);
      }
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
        window.HRMS_ADMIN.showToast(json.message || "Attendance saved.", "success");
      }
      document.dispatchEvent(new CustomEvent("hrms-self-attendance-updated", { detail: { root: root } }));
      if (root.hasAttribute("data-hrms-dashboard") && window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
        window.setTimeout(function () { window.HRMS_ADMIN.renderCurrentRoute(); }, 400);
      }
    }).catch(function (error) {
      state.busy = false;
      if (node(root, ".sa-premium")) render(root);
      setError(root, error && error.message ? error.message : "Unable to save attendance.");
      updateSubmit(root);
    });
  }

  function onClick(event) {
    var root = event.target.closest("[data-self-attendance-context-url]");
    if (!root || roots.indexOf(root) === -1) return;
    if (event.target.closest("[data-er-attendance-open]")) { openDialog(root); return; }
    if (event.target.closest("[data-er-attendance-close]")) { closeDialog(root); return; }
    if (event.target.closest("[data-er-location-capture]")) { captureLocation(root); return; }
    if (event.target.closest("[data-er-camera-start]")) { startCamera(root); return; }
    if (event.target.closest("[data-er-photo-capture]")) { capturePhoto(root); return; }
    if (event.target.closest("[data-er-photo-retake]")) { clearPhoto(root); startCamera(root); updateSubmit(root); return; }
    if (event.target.closest("[data-er-attendance-submit]")) { submit(root); }
  }

  function bindGlobal() {
    if (listenersBound) return;
    listenersBound = true;
    document.addEventListener("click", function (event) {
      onClick(event);
      if (event.target && event.target.closest && event.target.closest("[data-er-attendance-open],[data-er-attendance-submit]")) {
        event.stopImmediatePropagation();
      }
    }, true);
    document.addEventListener("keydown", function (event) {
      if (event.key !== "Escape") return;
      roots.forEach(function (root) {
        var dialog = node(root, "[data-er-attendance-dialog]");
        if (dialog && !dialog.hidden) closeDialog(root);
      });
    });
    function foreground() {
      window.clearTimeout(refreshTimer);
      refreshTimer = window.setTimeout(function () {
        roots = roots.filter(function (root) { return root.isConnected; });
        roots.forEach(function (root) { refresh(root); });
      }, 600);
    }
    function background() {
      roots.forEach(function (root) {
        var dialog = node(root, "[data-er-attendance-dialog]");
        if (dialog && !dialog.hidden) closeDialog(root);
        else stopCamera(root);
      });
    }
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) background();
      else foreground();
    });
    window.addEventListener("efactor-webview-visible", foreground);
    window.addEventListener("efactor-webview-hidden", background);
  }

  function tickClocks() {
    var now = new Date();
    var hours = now.getHours();
    var minutes = now.getMinutes();
    var seconds = now.getSeconds();
    var label = now.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
    document.querySelectorAll("[data-er-attendance-clock]").forEach(function (el) {
      el.textContent = label;
    });
    document.querySelectorAll("[data-er-attendance-date]").forEach(function (el) {
      el.textContent = now.toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" });
    });
    document.querySelectorAll("[data-er-attendance-analog]").forEach(function (clock) {
      var hourHand = clock.querySelector(".is-hour");
      var minuteHand = clock.querySelector(".is-minute");
      var secondHand = clock.querySelector(".is-second");
      if (hourHand) hourHand.style.transform = "translateX(-50%) rotate(" + (((hours % 12) * 30) + (minutes * 0.5)) + "deg)";
      if (minuteHand) minuteHand.style.transform = "translateX(-50%) rotate(" + (minutes * 6) + "deg)";
      if (secondHand) secondHand.style.transform = "translateX(-50%) rotate(" + (seconds * 6) + "deg)";
    });
  }

  if (!window.__hrmsSaClock) {
    window.__hrmsSaClock = window.setInterval(tickClocks, 1000);
  }

  function attach(root) {
    if (!root || roots.indexOf(root) !== -1) {
      if (root) refresh(root);
      return;
    }
    roots.push(root);
    ensureDialog(root);
    bindGlobal();
    var backdrop = node(root, "[data-er-attendance-backdrop]");
    if (backdrop && !backdrop.getAttribute("data-sa-bound")) {
      backdrop.setAttribute("data-sa-bound", "1");
      backdrop.addEventListener("click", function () { closeDialog(root); });
    }
    tickClocks();
    refresh(root);
  }

  window.HRMSSelfAttendance = {
    version: 9,
    attach: attach,
    refresh: refresh,
    open: openDialog,
    close: closeDialog,
    captureLocation: captureLocation,
    startCamera: startCamera,
    capturePhoto: capturePhoto,
    retake: function (root) { clearPhoto(root); startCamera(root); updateSubmit(root); },
    submit: submit
  };
})();
