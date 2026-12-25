<?php
/**
 * HRMS Field Operations stable Tracking client. Bundled into an authorized
 * view because TrackingAssets/ is not deployable on this server.
 * Based on the existing TrackingAssets/js/tracking-client.js.
 */
?>
<script>
(function(window){
  'use strict';
  if(window.ERPTrackingQueue && window.ERPTrackingQueue.build==='20261207-v2.2') return;
  var KEY='erp_tracking_offline_queue_v1', inflight={};
  function read(){var raw=window.localStorage.getItem(KEY);var list=raw?JSON.parse(raw):[];if(!Array.isArray(list))throw new Error('Invalid tracking queue');return list;}
  function write(list){window.localStorage.setItem(KEY,JSON.stringify(list));}
  function uuid(){if(window.crypto&&typeof window.crypto.randomUUID==='function')return window.crypto.randomUUID();if(!window.crypto||!window.crypto.getRandomValues)throw new Error('Secure GPS UUID generation unavailable');var a=new Uint8Array(16);window.crypto.getRandomValues(a);a[6]=(a[6]&15)|64;a[8]=(a[8]&63)|128;var h=Array.from(a,function(x){return ('0'+x.toString(16)).slice(-2)}).join('');return h.slice(0,8)+'-'+h.slice(8,12)+'-'+h.slice(12,16)+'-'+h.slice(16,20)+'-'+h.slice(20);}
  function push(point){var list=read();if(!point.client_uuid)point.client_uuid=uuid();if(!list.some(function(p){return p&&p.client_uuid===point.client_uuid;}))list.push(point);write(list);return list.length;}
  function settle(point, result){var list=read();var i=list.findIndex(function(p){return p&&p.client_uuid===point.client_uuid&&String(p.session_id)===String(point.session_id);});if(i<0)return;if(result&&result.success===true)list.splice(i,1);else if(result&&result.retryable===false){list[i]._tracking_parked=true;list[i]._tracking_reason=result.reason||'rejected';}write(list);}
  function count(){try{return read().length;}catch(e){return 0;}}
  function flush(opts){opts=opts||{};var sid=String(opts.sessionId||'');if(!sid||sid==='0')return Promise.resolve({success:true,flushed:0});if(inflight[sid])return inflight[sid];
    var selected;try{var list=read();selected=list.filter(function(p){return p&&String(p.session_id)===sid&&!p._tracking_parked&&p.client_uuid;}).slice(0,500);}catch(e){return Promise.reject(e);}
    if(!selected.length)return Promise.resolve({success:true,flushed:0});
    // Legacy observations without UUID remain on device for reconciliation; never relabel them.
    var points=selected.map(function(p){var q=Object.assign({},p);delete q._tracking_parked;delete q._tracking_reason;return q;});
    var payload=Object.assign({},opts.actor||{},opts.reference||{},{session_id:opts.sessionId,batch_id:'WEB-'+Date.now(),points:points});
    inflight[sid]=fetch(opts.endpoint||'/API/V1/Tracking/location.php?action=batch',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(payload)}).then(function(r){return r.json().then(function(j){return {ok:r.ok,body:j};});}).then(function(res){var result=res.body,acks=result&&result.data&&result.data.acknowledgments;if(!res.ok||!result.success||!Array.isArray(acks))return result;var latest=read();acks.forEach(function(a){var p=selected[a.index];if(!p||a.client_uuid!==p.client_uuid)return;var i=latest.findIndex(function(q){return q&&q.client_uuid===p.client_uuid&&String(q.session_id)===sid;});if(i<0)return;if(a.success===true)latest.splice(i,1);else if(a.retryable===false){latest[i]._tracking_parked=true;latest[i]._tracking_reason=a.reason||'rejected';}});write(latest);return result;}).finally(function(){delete inflight[sid];});return inflight[sid];
  }
  window.ERPTrackingQueue={build:'20261207-v2.2',uuid:uuid,push:push,settle:settle,count:count,flush:flush,clear:function(){write([]);}};
})(window);

(function (window, document) {
  'use strict';
  if (window.ERPTrackingClient && window.ERPTrackingClient.build === '20261207-v2.2') return;
  var nativeStatus = Object.create(null);
  function bridgeAvailable(){return !!(window.EfactorFieldTrackerBridge && typeof window.EfactorFieldTrackerBridge.postMessage==='function');}
  function nativeDetail(event){var d=event&&event.detail; if(typeof d==='string'){try{d=JSON.parse(d);}catch(e){return null;}} if(!d||typeof d!=='object')return null;var sid=Number(d.session_id);var status=String(d.status||'').toLowerCase();if(!Number.isInteger(sid)||sid<=0||['active','background_permission_needed','failed','auth_expired','stopped'].indexOf(status)<0)return null;return {session_id:sid,status:status};}
  window.addEventListener('efactor-field-tracker',function(event){var d=nativeDetail(event);if(d)nativeStatus[d.session_id]=d.status;});

  function nowMysql() {
    var date = new Date();
    var pad = function (value) { return String(value).padStart(2, '0'); };
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) + ' ' + pad(date.getHours()) + ':' + pad(date.getMinutes()) + ':' + pad(date.getSeconds());
  }

    /*
   * Reasons the Tracking API can give for a 401. The whitelist means a
   * compromised or stale server can never push arbitrary text to the console.
   */
  var AUTH_REASONS = [
    'no_session_cookie', 'malformed_session_cookie', 'session_store_unavailable',
    'session_not_found', 'session_unreadable', 'session_user_missing',
    'hrms_store_unavailable', 'hrms_user_not_mapped', 'hrms_user_inactive'
  ];

  function logAuthFailure(url, status, body) {
    var reason = body && body.data && body.data.reason ? String(body.data.reason) : '';
    if (AUTH_REASONS.indexOf(reason) === -1) {
      reason = 'unknown';
    }

    /* Path only — the query string can carry ids we would rather not print. */
    var path = String(url).split('?')[0];

    try {
      console.groupCollapsed('[HRMS Tracking Auth] ' + status + ' ' + reason);
      console.error('endpoint: ' + path);
      console.error('status: ' + status);
      console.error('reason: ' + reason);
      if (reason === 'no_session_cookie' || reason === 'session_not_found') {
        console.error('hint: ERP session is missing or expired — sign in to the ERP portal again.');
      } else if (reason === 'hrms_user_not_mapped' || reason === 'hrms_user_inactive') {
        console.error('hint: portal sign-in is valid but Tracking could not resolve the active HRMS employee. Check the Employee Master identity link/current HRMS brand; if the reason is hrms_store_unavailable, verify the Tracking DB user can read the HRMS database or configure HRMS_DB_* for the standalone Tracking API.');
      } else if (reason === 'session_store_unavailable' || reason === 'hrms_store_unavailable') {
        console.error('hint: Tracking API cannot reach a required database — check server configuration.');
      }
      console.groupEnd();
    } catch (ignore) {}
  }

  function jsonFetch(url, payload) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload || {})
    }).then(function (response) {
      var status = response.status;

      /*
       * Read as text first. An error page (PHP fatal, WAF block, login
       * redirect) is not JSON, and response.json() would reject with a parse
       * error that hides the real status from the caller.
       */
      return response.text().then(function (text) {
        var body = null;
        try {
          body = JSON.parse(text);
        } catch (ignore) {}

        if (status === 401) {
          logAuthFailure(url, status, body);
        }

        if (body && typeof body === 'object') {
          body._httpStatus = status;
          return body;
        }

        return {
          success: false,
          message: response.ok
            ? 'Tracking API returned an unreadable response.'
            : 'Tracking request failed (HTTP ' + status + ').',
          data: {}
        };
      });
    });
  }

  function readPermissionState() {
    if (!navigator.permissions || typeof navigator.permissions.query !== 'function') {
      return Promise.resolve('unknown');
    }
    return navigator.permissions.query({ name: 'geolocation' }).then(function (result) {
      return result && result.state ? result.state : 'unknown';
    }).catch(function () {
      return 'unknown';
    });
  }

  function readBatteryInfo() {
    if (!navigator.getBattery || typeof navigator.getBattery !== 'function') {
      return Promise.resolve({ battery_level: null, is_charging: null });
    }
    return navigator.getBattery().then(function (battery) {
      return {
        battery_level: battery && typeof battery.level === 'number' ? Math.round(battery.level * 100) : null,
        is_charging: battery && typeof battery.charging === 'boolean' ? battery.charging : null
      };
    }).catch(function () {
      return { battery_level: null, is_charging: null };
    });
  }

  function createClient(options) {
    options = options || {};

    var state = {
      sessionId: options.sessionId || 0,
      watchId: null,
      heartbeatTimer: null,
      locationIntervalSeconds: options.locationIntervalSeconds || 30,
      heartbeatIntervalSeconds: options.heartbeatIntervalSeconds || 60,
      lastPointSentAt: 0,
      lastLocationId: 0,
      active: false,
      browserRequested: false,
      generation: 0,
      disposed: false,
      appState: document.hidden ? 'hidden' : 'foreground',
      permissionState: 'unknown',
      actor: options.actor || {},
      reference: options.reference || {},
      onLog: typeof options.onLog === 'function' ? options.onLog : function () {},
      onStatus: typeof options.onStatus === 'function' ? options.onStatus : function () {},
      onLocation: typeof options.onLocation === 'function' ? options.onLocation : function () {}
    };

    function log(message, data) {
      state.onLog(message, data || null);
    }

    function setStatus(status, data) {
      state.onStatus(status, data || null);
    }

    function nativeOwns(){return nativeStatus[state.sessionId]==='active';}
    function browserBlocked(){
      var status=nativeStatus[state.sessionId];
      if(status==='active'||status==='auth_expired'||status==='background_permission_needed')return true;
      // In an app with the existing bridge, an unknown/timeout status is not
      // proof that native collection stopped. Wait for a matching event.
      return options.nativeHandoff===true && bridgeAvailable() && status!=='failed' && status!=='stopped';
    }
    function requestNative(){
      if(!state.active||!state.sessionId||!bridgeAvailable()||nativeOwns())return Promise.resolve({status:nativeOwns()?'active':'unavailable'});
      var sid=state.sessionId;
      return window.HRMSNativeFieldTracker.handoff(Object.assign({},state.reference,{session_id:sid,assignment_id:state.reference.reference_id})).then(function(result){
        if(state.disposed||state.sessionId!==sid)return result;
        if(result.status==='active')stopBrowser();
        if(result.status==='failed'||result.status==='stopped') {if(state.browserRequested)startGps();}
        setStatus('native_'+result.status,result.detail);return result;
      });
    }
    function onNativeStatus(event){var d=nativeDetail(event);if(!d||d.session_id!==state.sessionId||!state.active||state.disposed)return;if(browserBlocked())stopBrowser();else if(state.browserRequested)startGps();setStatus('native_'+d.status,d);}
    window.addEventListener('efactor-field-tracker',onNativeStatus);
    function basePayload(extra) {
      return Object.assign({}, state.actor, state.reference || {}, extra || {});
    }

    function invalidSessionResponse(result) {
      var data = result && result.data && typeof result.data === 'object' ? result.data : {};
      var message = String((result && result.message) || data.message || '').toLowerCase();
      var reason = String(data.reason || '').toLowerCase();
      return reason === 'session_inactive' || reason === 'session_not_found' ||
        message.indexOf('tracking session is not active') !== -1 ||
        message.indexOf('tracking session not found') !== -1;
    }

    function stopInactiveSession(result) {
      var oldId = state.sessionId;
      stopGps();
      state.sessionId = 0;
      state.active = false;
      state.lastPointSentAt = 0;
      dispose();
      setStatus('session_inactive', {
        session_id: oldId,
        message: (result && result.message) || 'Tracking session is no longer active. Start or recover the visit.'
      });
      log('Tracking stopped because the server rejected the inactive session.');
    }

    function isPermanentFailure(result) {
      var code = Number(result && result._httpStatus || 0);
      var data=result&&result.data||{}; if(typeof data.retryable==='boolean')return !data.retryable;
      return code >= 400 && code < 500 && code !== 408 && code !== 429 && code !== 401;
    }

    function locationPayload(position) {
      var coords = position.coords || {};
      return basePayload({
        session_id: state.sessionId,
        latitude: coords.latitude,
        longitude: coords.longitude,
        accuracy_meters: coords.accuracy,
        altitude: coords.altitude,
        speed_mps: coords.speed,
        heading: coords.heading,
        captured_at_device: new Date(typeof position.timestamp==='number'?position.timestamp:Date.now()).toISOString(),
        client_uuid: window.ERPTrackingQueue.uuid(),
        app_state: state.appState,
        provider: 'browser_gps'
      });
    }

    function sendLocation(position, force) {
      if (!state.sessionId || !state.active || state.disposed || browserBlocked()) {
        return Promise.resolve({success:false,native:browserBlocked()});
      }

      var now = Date.now();
      if (!force && now - state.lastPointSentAt < state.locationIntervalSeconds * 1000) {
        return Promise.resolve(null);
      }
      state.lastPointSentAt = now;

      var payload; try {payload=locationPayload(position);} catch(e){setStatus('location_uuid_failed');return Promise.reject(e);}
      state.onLocation(payload);

      // Save the original observation before sending, including while online.
      try {window.ERPTrackingQueue.push(payload);} catch(e){setStatus('location_storage_failed',{message:e.message});return Promise.reject(e);}
      if(!window.navigator.onLine)return Promise.resolve({success:false,queued:true});
      return jsonFetch(options.locationEndpoint || '/API/V1/Tracking/location.php',payload).then(function(result){
        var data=result&&result.data||{};
        if(result&&result.success===true)window.ERPTrackingQueue.settle(payload,{success:true});
        else if(invalidSessionResponse(result)||data.retryable===false||isPermanentFailure(result))window.ERPTrackingQueue.settle(payload,{retryable:false,reason:data.reason||'request_rejected'});
        if(state.disposed||state.sessionId!==payload.session_id)return result;
        if(result&&result.success===true){state.lastLocationId=Number(data.point_id||data.location_id||0)||state.lastLocationId;setStatus('location_synced',data);}
        else if(invalidSessionResponse(result))stopInactiveSession(result);
        else setStatus('location_pending',data);
        return result;
      }).catch(function(e){if(!state.disposed)setStatus('location_network_failed_queued',{message:e.message});return {success:false,queued:true};});
    }

    function sendHeartbeat() {
      if (!state.sessionId || !state.active || state.disposed || browserBlocked()) {
        return Promise.resolve(null);
      }

      var sid=state.sessionId;
      return Promise.all([readPermissionState(), readBatteryInfo()]).then(function (parts) {
        if(state.disposed||!state.active||state.sessionId!==sid||browserBlocked())return null;
        if (!state.sessionId || !state.active) return null;
        state.permissionState = parts[0] || 'unknown';
        var battery = parts[1] || {};
        var queueCount = window.ERPTrackingQueue ? window.ERPTrackingQueue.count() : 0;

        var payload = basePayload({
          session_id: state.sessionId,
          app_state: state.appState,
          network_state: window.navigator.onLine ? 'online' : 'offline',
          gps_permission_state: state.permissionState,
          location_permission_state: state.permissionState,
          battery_level: battery.battery_level,
          is_charging: battery.is_charging ? 1 : 0,
          offline_queue_count: queueCount,
          last_location_id: state.lastLocationId || null,
          sent_at_device: new Date().toISOString(),
          provider: 'browser_gps'
        });

        return jsonFetch(options.heartbeatEndpoint || '/API/V1/Tracking/heartbeat.php', payload)
          .then(function (result) {
            if (result && result.success) {
              log('Heartbeat synced.');
              setStatus('heartbeat_synced', result.data || result);
            } else if (state.sessionId===sid && !state.disposed && invalidSessionResponse(result)) {
              stopInactiveSession(result);
            } else if (isPermanentFailure(result)) {
              setStatus('heartbeat_rejected', result || {});
            }
            return result;
          })
          .catch(function () {
            log('Heartbeat failed.');
            setStatus('heartbeat_failed');
          });
      });
    }

    function startHeartbeatOnly() {
      if (!state.active || !state.sessionId || state.disposed || browserBlocked() || state.heartbeatTimer !== null) {
        return;
      }
      state.heartbeatTimer = window.setInterval(function(){sendHeartbeat();flushQueue().catch(function(){});}, state.heartbeatIntervalSeconds * 1000);
      sendHeartbeat();
    }

    function startGps() {
      state.browserRequested=true;
      if (!state.sessionId || !state.active || state.disposed || browserBlocked() || state.watchId !== null) {
        return;
      }
      if (!navigator.geolocation) {
        setStatus('geolocation_unavailable');
        log('Geolocation is not available in this browser.');
        startHeartbeatOnly();
        return;
      }

      readPermissionState().then(function (stateValue) {
        state.permissionState = stateValue || 'unknown';
        setStatus('location_permission_' + state.permissionState, { permission_state: state.permissionState });
      });

      var generation=state.generation;
      state.watchId = navigator.geolocation.watchPosition(function (position) {
        if (!state.active || !state.sessionId || generation!==state.generation || browserBlocked()) return;
        sendLocation(position, false).catch(function(e){setStatus('location_storage_failed',{message:e.message});});
      }, function (error) {
        if(generation!==state.generation||browserBlocked())return;
        var code = error && error.code ? error.code : 0;
        var status = code === 1 ? 'location_permission_denied' : (code === 2 ? 'location_unavailable' : 'location_timeout');
        setStatus(status, error);
        log('Location error: ' + (error && error.message ? error.message : status));
        sendHeartbeat();
      }, {
        enableHighAccuracy: true,
        maximumAge: 15000,
        timeout: 30000
      });

      startHeartbeatOnly();
      setStatus('gps_started');
      log('GPS watch started.');
    }

    function captureOnce() {
      if (!state.sessionId || !state.active) {
        return Promise.reject(new Error('No verified active tracking session. Start Visit first.'));
      }
      if (browserBlocked()) return Promise.resolve({success:false,native:true,status:nativeStatus[state.sessionId]||'pending'});
      if (!navigator.geolocation) {
        setStatus('geolocation_unavailable');
        startHeartbeatOnly();
        return Promise.reject(new Error('Geolocation is not available in this browser.'));
      }
      var generation=state.generation, sid=state.sessionId;
      var capture = new Promise(function (resolve, reject) {
        navigator.geolocation.getCurrentPosition(function (position) {
          if(state.disposed||!state.active||sid!==state.sessionId||generation!==state.generation||browserBlocked()){resolve({success:false,native:browserBlocked(),cancelled:true});return;}
          Promise.resolve(sendLocation(position, true)).then(function (result) {
            if (result && result.success) {
              setStatus('location_snapshot');
            }
            resolve(result);
          }).catch(reject);
        }, function (error) {
          var code = error && error.code ? error.code : 0;
          var status = code === 1 ? 'location_permission_denied' : (code === 2 ? 'location_unavailable' : 'location_timeout');
          setStatus(status, error);
          reject(new Error(error && error.message ? error.message : status));
        }, {
          enableHighAccuracy: true,
          maximumAge: 60000,
          timeout: 20000
        });
      });
      startHeartbeatOnly();
      return capture;
    }

    function attachSession(sessionId, verified) {
      stopGps();
      state.sessionId = verified === true ? (parseInt(sessionId, 10) || 0) : 0;
      state.active = state.sessionId > 0;
      state.lastPointSentAt = 0;
      setStatus(state.active ? 'session_attached' : 'session_unverified', { session_id: state.sessionId });
      return state.active;
    }

    function startSession(payload, extras) {
      extras = extras || {};
      payload = basePayload(payload || {});
      return jsonFetch(options.startEndpoint || '/API/V1/Tracking/sessions.php?action=start', payload)
        .then(function (result) {
          if (!result || !result.success) {
            throw new Error((result && result.message) || 'Unable to start tracking session.');
          }

          var session = result.data && result.data.session ? result.data.session : (result.session || null);
          var data = result.data || {};
          state.sessionId = session && session.id ? parseInt(session.id, 10) : parseInt(data.session_id || 0, 10);
          if (!(state.sessionId > 0) || String((session && session.status) || data.status || '').toLowerCase() !== 'active') {
            state.sessionId = 0;
            state.active = false;
            throw new Error('Tracking API did not confirm an active session.');
          }
          state.active = true;
          setStatus(result.data && result.data.reused ? 'session_reused' : 'session_started', session || result.data || result);
          log((result.data && result.data.reused ? 'Existing tracking session reused: ' : 'Tracking session started: ') + state.sessionId);
          if (extras.startGps === false) {
            if (extras.captureOnce) {
              captureOnce();
            }
          } else {
            startGps();
          }
          return result;
        });
    }

    function stopSession(extraPayload) {
      extraPayload = basePayload(Object.assign({}, extraPayload || {}, { session_id: state.sessionId }));
      return jsonFetch(options.stopEndpoint || '/API/V1/Tracking/sessions.php?action=stop', extraPayload)
        .then(function (result) {
          if (!result || !result.success) {
            if (invalidSessionResponse(result)) stopInactiveSession(result);
            throw new Error((result && result.message) || 'Tracking stop could not be confirmed.');
          }
          stopGps();
          if(state.sessionId && bridgeAvailable())window.HRMSNativeFieldTracker.stop(state.sessionId);
          state.active = false;
          state.sessionId = 0;
          dispose();
          setStatus('session_stopped', result);
          log('Tracking session stopped.');
          return result;
        });
    }

    function evidenceSummary(extraPayload) {
      var payload = basePayload(Object.assign({}, extraPayload || {}, { session_id: state.sessionId }));
      return jsonFetch(options.summaryEndpoint || '/API/V1/Tracking/sessions.php?action=evidence-summary', payload);
    }

    function stopBrowser() {
      state.generation++;
      if (state.watchId !== null) {
        navigator.geolocation.clearWatch(state.watchId);
        state.watchId = null;
      }
      if (state.heartbeatTimer !== null) {
        window.clearInterval(state.heartbeatTimer);
        state.heartbeatTimer = null;
      }
    }

    function stopGps(){state.browserRequested=false;stopBrowser();}
    function dispose(){stopGps();state.disposed=true;state.active=false;window.removeEventListener('efactor-field-tracker',onNativeStatus);document.removeEventListener('visibilitychange',onVisibility);window.removeEventListener('online',onOnline);window.removeEventListener('offline',onOffline);}

    function flushQueue() {
      if (!window.ERPTrackingQueue || !state.sessionId || !state.active || state.disposed) {
        return Promise.resolve({ success: true, flushed: 0 });
      }
      return window.ERPTrackingQueue.flush({
        sessionId: state.sessionId,
        actor: state.actor,
        reference: state.reference,
        endpoint: options.batchEndpoint || '/API/V1/Tracking/location.php?action=batch'
      }).then(function (result) {
        log('Offline queue flush completed.');
        return result;
      });
    }

    function onVisibility(){state.appState=document.hidden?'hidden':'foreground';if(!document.hidden&&state.active&&!state.disposed){sendHeartbeat();flushQueue().catch(function(){});}}
    function onOnline(){if(state.active&&!state.disposed)flushQueue().catch(function(){});}
    function onOffline(){if(state.active&&!state.disposed)setStatus('network_offline');}
    document.addEventListener('visibilitychange',onVisibility);window.addEventListener('online',onOnline);window.addEventListener('offline',onOffline);

    return {
      startSession: startSession,
      stopSession: stopSession,
      startGps: startGps,
      stopGps: stopGps,
      dispose: dispose,
      requestNative: requestNative,
      browserBlocked: browserBlocked,
      startHeartbeatOnly: startHeartbeatOnly,
      captureOnce: captureOnce,
      attachSession: attachSession,
      sendHeartbeat: sendHeartbeat,
      evidenceSummary: evidenceSummary,
      flushQueue: flushQueue,
      state: state
    };
  }

  window.ERPTrackingClient = {
    build: '20261207-v2.2',
    create: createClient,
    nowMysql: nowMysql
  };

  /**
   * WebView bridge to the eFactor native background GPS service.
   * Locked contract: EfactorFieldTrackerBridge postMessage + "efactor-field-tracker" events.
   */
  window.HRMSNativeFieldTracker = {
    isAvailable: function () {
      return !!(window.EfactorFieldTrackerBridge && typeof window.EfactorFieldTrackerBridge.postMessage === 'function');
    },
    post: function (payload) {
      if (!this.isAvailable()) return false;
      try {
        window.EfactorFieldTrackerBridge.postMessage(JSON.stringify(payload || {}));
        return true;
      } catch (ignore) {
        return false;
      }
    },
    start: function (opts) {
      opts = opts || {};
      var sessionId = parseInt(opts.session_id || 0, 10) || 0;
      if (sessionId <= 0) return false;
      var message = {
        action: 'start',
        session_id: sessionId,
        base_url: String(opts.base_url || window.location.origin || '')
      };
      if (opts.assignment_id) message.assignment_id = opts.assignment_id;
      if (opts.reference_type) message.reference_type = String(opts.reference_type);
      if (opts.reference_id) message.reference_id = String(opts.reference_id);
      return this.post(message);
    },
    stop: function (sessionId) {
      var id = parseInt(sessionId || 0, 10) || 0;
      if (id <= 0) return false;
      return this.post({ action: 'stop', session_id: id });
    },
    listen: function (handler) {
      if (typeof handler !== 'function') return function () {};
      function onEvent(event) { handler((event && event.detail) || {}); }
      window.addEventListener('efactor-field-tracker', onEvent);
      return function () { window.removeEventListener('efactor-field-tracker', onEvent); };
    },
    /**
     * Ask native to take background GPS. Resolves:
     *   unavailable | timeout | active | background_permission_needed | failed | auth_expired | stopped
     */
    handoff: function (opts) {
      var self = this;
      opts = opts || {};
      var timeoutMs = parseInt(opts.timeoutMs || 8000, 10) || 8000;
      var expectedSession = parseInt(opts.session_id || 0, 10) || 0;
      if (!self.isAvailable()) {
        return Promise.resolve({ status: 'unavailable', native: false, detail: {} });
      }
      return new Promise(function (resolve) {
        var settled = false;
        function finish(status, detail) {
          if (settled) return;
          settled = true;
          window.clearTimeout(timer);
          window.removeEventListener('efactor-field-tracker', onEvent);
          resolve({ status: status, native: true, detail: detail || {} });
        }
        function onEvent(event) {
          var detail = nativeDetail(event);
          if (!detail || expectedSession <= 0 || Number(detail.session_id) !== expectedSession) {
            return;
          }
          var status = String(detail.status || '');
          if (status === 'active' || status === 'background_permission_needed' || status === 'failed' || status === 'auth_expired' || status === 'stopped') {
            finish(status, detail);
          }
        }
        window.addEventListener('efactor-field-tracker', onEvent);
        var timer = window.setTimeout(function () { finish('timeout', {}); }, timeoutMs);
        if (!self.start(opts)) {
          finish('unavailable', {});
        }
      });
    }
  };
})(window, document);


</script>
