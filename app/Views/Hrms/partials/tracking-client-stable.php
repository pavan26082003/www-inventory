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
  if(window.ERPTrackingQueue && window.ERPTrackingQueue.build==='20261208-universal-foundation-stage1') return;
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
  window.ERPTrackingQueue={build:'20261208-universal-foundation-stage1',uuid:uuid,push:push,settle:settle,count:count,flush:flush,clear:function(){write([]);}};
})(window);

(function (window, document) {
  'use strict';
  if (window.ERPTrackingClient && window.ERPTrackingClient.build === '20261214-hrms-gps-recovery-stage3-native-handoff') return;
  var nativeStatus = Object.create(null);
  var PHASE_LABELS = {
    connecting_native: 'Connecting to native tracker',
    native_active: 'Native tracking active',
    waiting_first_gps: 'Waiting for first GPS location',
    gps_synced: 'GPS received and synchronized',
    location_permission_required: 'Location permission required',
    authentication_expired: 'Authentication expired',
    native_service_unavailable: 'Native service unavailable',
    browser_fallback_active: 'Browser fallback active',
    tracking_interrupted: 'Tracking interrupted',
    server_session_only: 'Server session active — GPS not confirmed'
  };
  function bridgeAvailable(){return !!(window.EfactorFieldTrackerBridge && typeof window.EfactorFieldTrackerBridge.postMessage==='function');}
  // Container identification only. Independent consumers never invoke native start/stop.
  function externalCollectorEnvironment(){
    var ua=String((window.navigator&&window.navigator.userAgent)||'');
    var android=/Android/i.test(ua)&&(/\bwv\b/i.test(ua)||(/Version\/\d+/i.test(ua)&&/Chrome\//.test(ua)&&!/SamsungBrowser/i.test(ua)));
    return bridgeAvailable() || !!(document.documentElement&&document.documentElement.classList.contains('hrms-native-webview')) || android;
  }
  function nativeDetail(event){var d=event&&event.detail; if(typeof d==='string'){try{d=JSON.parse(d);}catch(e){return null;}} if(!d||typeof d!=='object')return null;var sid=Number(d.session_id);var status=String(d.status||'').toLowerCase();if(!Number.isInteger(sid)||sid<=0||['active','background_permission_needed','failed','auth_expired','stopped'].indexOf(status)<0)return null;return {session_id:sid,status:status,message:String(d.message||d.error||'')};}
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

  function newCorrelationId() {
    var bytes = '';
    try {
      var arr = new Uint8Array(6);
      (window.crypto || window.msCrypto).getRandomValues(arr);
      for (var i = 0; i < arr.length; i++) bytes += ('0' + arr[i].toString(16)).slice(-2);
    } catch (ignore) {
      bytes = Math.random().toString(16).slice(2, 14);
    }
    return ('CL-' + Date.now().toString(36) + '-' + bytes).toUpperCase();
  }

  function jsonFetch(url, payload, correlationId, csrf) {
    var headers = { 'Content-Type': 'application/json' };
    if (correlationId) headers['X-Tracking-Correlation-Id'] = correlationId;
    // Only the owning application grant request receives its CSRF token.
    if (csrf && new URL(url,window.location.href).origin === window.location.origin) {
      headers['X-Requested-With']='XMLHttpRequest';
      if(csrf.hash){headers[csrf.headerName||'X-CSRF-TOKEN']=csrf.hash; headers['X-CSRF-TOKEN']=csrf.hash;
        if(csrf.tokenName)payload=Object.assign({},payload,{[csrf.tokenName]:csrf.hash});}
    }
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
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
          if (!body.success && body.data && typeof body.data.reason === 'string' && /^[a-z0-9_]+$/.test(body.data.reason)) {
            body.message = (body.message || 'Tracking authorization failed.') + ' [' + body.data.reason + ']';
            if (typeof body.data.diagnostic_id === 'string' && /^[A-Za-z0-9._-]{6,48}$/.test(body.data.diagnostic_id)) {
              body.message += ' Ref ' + body.data.diagnostic_id;
            }
          }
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
    var independent=options.independentCollection===true;
    var external=independent && (options.externalCollection===true || externalCollectorEnvironment());

    var state = {
      sessionId: options.sessionId || 0,
      watchId: null,
      heartbeatTimer: null,
      gpsRefreshTimer: null,
      capturePending: null,
      locationIntervalSeconds: options.locationIntervalSeconds || 30,
      heartbeatIntervalSeconds: options.heartbeatIntervalSeconds || 60,
      lastPointSentAt: 0,
      lastLocationId: 0,
      serverGpsConfirmed: false,
      lastServerGpsAt: '',
      lastNativeDetail: null,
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
    // Independent client inside the native app: browser GPS stays off, and the native tracker is told
    // about the server session over the locked EfactorFieldTrackerBridge contract (one-way start / stop).
    var nativeSignalled={};
    function nativeSignal(force){
      if(!independent||!external||!state.active||!state.sessionId||state.disposed)return false;
      var sid=state.sessionId;
      if(nativeSignalled[sid]&&force!==true)return true;
      if(!bridgeAvailable()){setStatus('native_unavailable',{session_id:sid});return false;}
      var ref=state.reference||{};
      var ok=window.HRMSNativeFieldTracker.start(Object.assign({},ref,{
        session_id:sid,
        assignment_id:ref.reference_id||ref.assignment_id,
        base_url:window.location.origin
      }));
      if(ok){nativeSignalled[sid]=true;setStatus('native_handoff_sent',{session_id:sid});}
      else setStatus('native_unavailable',{session_id:sid});
      return ok;
    }
    function nativeRelease(sid){
      sid=parseInt(sid||0,10)||0;
      if(!independent||!external||sid<=0)return false;
      delete nativeSignalled[sid];
      if(!bridgeAvailable())return false;
      return window.HRMSNativeFieldTracker.stop(sid);
    }
    function browserBlocked(){
      if(independent)return external || externalCollectorEnvironment();
      var status=nativeStatus[state.sessionId];
      // Confirmed native ownership / permission / auth problems keep browser off.
      if(status==='active'||status==='auth_expired'||status==='background_permission_needed'||status==='connecting'||status==='timeout')return true;
      // Bridge present but no matching native event yet: do NOT start a competing
      // browser collector (V2.2 duplicate-GPS rule). Timeout stays blocked until
      // native reports failed/stopped or the employee retries native explicitly.
      if(options.nativeHandoff===true && bridgeAvailable() && status!=='failed' && status!=='stopped' && status!=='unavailable')return true;
      return false;
    }
    function applyNativeResult(result){
      result=result||{};
      var status=String(result.status||'');
      var detail=result.detail||{};
      state.lastNativeDetail=detail;
      if(status==='active'){
        nativeStatus[state.sessionId]='active';
        stopBrowser();
        setStatus('native_active',detail);
      }else if(status==='timeout'){
        nativeStatus[state.sessionId]='timeout';
        stopBrowser();
        setStatus('native_timeout',detail);
      }else if(status==='background_permission_needed'){
        nativeStatus[state.sessionId]=status;
        stopBrowser();
        setStatus('native_permission_needed',detail);
      }else if(status==='auth_expired'){
        nativeStatus[state.sessionId]=status;
        stopBrowser();
        setStatus('native_auth_expired',detail);
      }else if(status==='failed'||status==='stopped'){
        nativeStatus[state.sessionId]=status;
        if(!independent && state.browserRequested)startGps();
        setStatus(status==='failed'?'native_failed':'native_stopped',detail);
      }else if(status==='unavailable'){
        nativeStatus[state.sessionId]='unavailable';
        if(!independent && state.browserRequested)startGps();
        setStatus('native_unavailable',detail);
      }else if(status==='independent'){
        setStatus('native_independent',detail);
      }else{
        setStatus('native_'+status,detail);
      }
      return result;
    }
    function requestNative(handoffOpts){
      if(independent)return Promise.resolve({status:'independent',native:false,detail:{}});
      handoffOpts=handoffOpts||{};
      if(!state.active||!state.sessionId){
        return Promise.resolve({status:'unavailable',native:false,detail:{}});
      }
      if(!bridgeAvailable()){
        nativeStatus[state.sessionId]='unavailable';
        // Independent / external collectors must never fall back to browser GPS.
        if(!independent && state.browserRequested)startGps();
        setStatus('native_unavailable',{});
        return Promise.resolve({status:'unavailable',native:false,detail:{}});
      }
      if(nativeOwns() && !handoffOpts.force){
        setStatus('native_active',state.lastNativeDetail||{});
        return Promise.resolve({status:'active',native:true,detail:state.lastNativeDetail||{}});
      }
      var sid=state.sessionId;
      nativeStatus[sid]='connecting';
      stopBrowser();
      setStatus('native_connecting',{session_id:sid});
      return window.HRMSNativeFieldTracker.handoff(Object.assign({},state.reference,{
        session_id:sid,
        assignment_id:state.reference.reference_id||state.reference.assignment_id,
        timeoutMs:handoffOpts.timeoutMs
      })).then(function(result){
        if(state.disposed||state.sessionId!==sid)return result;
        return applyNativeResult(result);
      });
    }
    function retryNative(handoffOpts){
      if(state.sessionId)delete nativeStatus[state.sessionId];
      state.serverGpsConfirmed=false;
      return requestNative(Object.assign({},handoffOpts||{},{force:true}));
    }
    function onNativeStatus(event){
      if(independent&&!external)return;
      var d=nativeDetail(event);
      if(!d||d.session_id!==state.sessionId||!state.active||state.disposed)return;
      if(independent){
        // App collector reports through the bridge; browser GPS stays off.
        state.lastNativeDetail=d;
        var map={active:'native_active',failed:'native_failed',stopped:'native_stopped',auth_expired:'native_auth_expired',background_permission_needed:'native_permission_needed'};
        setStatus(map[d.status]||('native_'+d.status),d);
        return;
      }
      applyNativeResult({status:d.status,detail:d,native:true});
    }
    window.addEventListener('efactor-field-tracker',onNativeStatus);

    function diagnosePhase(){
      var ns=nativeStatus[state.sessionId]||'';
      if(!state.active||!state.sessionId)return 'tracking_interrupted';
      if(independent && external){
        if(ns==='background_permission_needed')return 'location_permission_required';
        if(ns==='auth_expired')return 'authentication_expired';
        if(ns==='failed'||ns==='timeout')return 'native_service_unavailable';
        if(hasFreshGps())return 'gps_synced';
        return ns==='active'?'waiting_first_gps':'server_session_only';
      }
      if(ns==='connecting')return 'connecting_native';
      if(ns==='background_permission_needed')return 'location_permission_required';
      if(ns==='auth_expired')return 'authentication_expired';
      if(ns==='timeout'||ns==='failed')return 'native_service_unavailable';
      if(ns==='active'){
        return (hasFreshGps())?'gps_synced':'waiting_first_gps';
      }
      if(independent)return 'server_session_only';
      if(!bridgeAvailable()){
        if(state.watchId!==null||(state.browserRequested&&!browserBlocked())){
          return (hasFreshGps())?'gps_synced':'browser_fallback_active';
        }
        return 'browser_fallback_active';
      }
      if(ns===''||ns==='pending')return 'connecting_native';
      return 'server_session_only';
    }

    function getDiagnostics(){
      var phase=diagnosePhase();
      if(independent){
        return {
          phase:phase,
          phase_label:PHASE_LABELS[phase]||phase,
          server_session:state.active?'Active':'Inactive',
          browser_collector:browserBlocked()?'Off — external collector':(state.watchId!==null?'Active':'Off'),
          session_id:state.sessionId||0,
          gps_confirmed:!!(hasFreshGps()),
          synchronization:(hasFreshGps())?'Synchronized':'Pending',
          queue_count:window.ERPTrackingQueue?window.ERPTrackingQueue.count():0,
          watch_active:state.watchId!==null,
          message:''
        };
      }
      var ns=nativeStatus[state.sessionId]||'';
      var nativeLabel='Awaiting confirmation';
      if(ns==='active')nativeLabel='Active';
      else if(ns==='connecting')nativeLabel='Connecting';
      else if(ns==='timeout')nativeLabel='No response (timeout)';
      else if(ns==='background_permission_needed')nativeLabel='Background permission needed';
      else if(ns==='auth_expired')nativeLabel='Authentication expired';
      else if(ns==='failed')nativeLabel='Failed';
      else if(ns==='stopped')nativeLabel='Stopped';
      else if(ns==='unavailable'||!bridgeAvailable())nativeLabel=bridgeAvailable()?'Unavailable':'Not in native app';
      var perm=state.permissionState||'unknown';
      var gpsLabel=(hasFreshGps())
        ?(state.lastServerGpsAt?('Confirmed · '+state.lastServerGpsAt):'Confirmed')
        :'No recent location';
      return {
        phase:phase,
        phase_label:PHASE_LABELS[phase]||phase,
        server_session:state.active?'Active':'Inactive',
        native_tracker:nativeLabel,
        native_status:ns||'unknown',
        gps_permission:perm==='granted'?'Granted':(perm==='denied'?'Denied':(perm==='prompt'?'Prompt':'Not confirmed')),
        last_gps_received:gpsLabel,
        browser_collector:browserBlocked()?'Standby':(state.watchId!==null?'Active':'Off'),
        synchronization:(hasFreshGps())?'Synchronized':'Pending',
        session_id:state.sessionId||0,
        gps_confirmed:!!(hasFreshGps()),
        bridge_available:bridgeAvailable(),
        queue_count:window.ERPTrackingQueue?window.ERPTrackingQueue.count():0,
        watch_active:state.watchId!==null,
        message:(state.lastNativeDetail&&state.lastNativeDetail.message)||''
      };
    }

    function parseSessionPayload(body){
      if(!body||typeof body!=='object')return null;
      if(body.session&&typeof body.session==='object')return body.session;
      if(body.data&&body.data.session)return body.data.session;
      if(body.data&&typeof body.data==='object'&&(body.data.id||body.data.status))return body.data;
      return null;
    }

    function parseCaptureUtc(value){
      var v=String(value||'');
      if(/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(v))v=v.replace(' ','T')+'Z';
      if(!/(Z|[+-]\d{2}:\d{2})$/.test(v))return NaN;
      return Date.parse(v);
    }
    function captureIsFresh(value,maxAgeSeconds){
      var ts=parseCaptureUtc(value),age=(Date.now()-ts)/1000;
      return isFinite(age)&&age>=0&&age<=(maxAgeSeconds||120);
    }
    function hasFreshGps(){return state.serverGpsConfirmed&&captureIsFresh(state.lastServerGpsAt,120);}
    function sessionIsFresh(session,maxAgeSeconds){
      return !!(session&&session.status==='active'&&session.gps_confirmed===true&&captureIsFresh(session.fresh_gps_captured_at_utc,maxAgeSeconds));
    }

    function waitForServerGps(waitOpts){
      waitOpts=waitOpts||{};
      var maxMs=parseInt(waitOpts.timeoutMs||20000,10)||20000;
      var intervalMs=parseInt(waitOpts.intervalMs||2500,10)||2500;
      var maxAge=parseInt(waitOpts.maxAgeSeconds||120,10)||120;
      var sid=state.sessionId;
      if(!(sid>0)||!state.active){
        return Promise.resolve({success:false,reason:'no_session'});
      }
      var started=Date.now();
      function once(){
        if(state.disposed||state.sessionId!==sid||!state.active){
          return Promise.resolve({success:false,reason:'cancelled'});
        }
        if(hasFreshGps()){
          setStatus('gps_synced',getDiagnostics());
          return Promise.resolve({success:true,source:'client',diagnostics:getDiagnostics()});
        }
        var base=options.startEndpoint||'/API/V1/Tracking/sessions.php';
        var url=new URL(base,window.location.origin);url.searchParams.set('action','show');url.searchParams.set('session_id',String(sid));
        return fetch(url,{method:'GET',credentials:'same-origin',headers:{Accept:'application/json'}}).then(function(response){
          return response.text().then(function(text){
            var body=null;try{body=JSON.parse(text);}catch(ignore){}
            var session=parseSessionPayload(body);
            if(sessionIsFresh(session,maxAge)){
              state.serverGpsConfirmed=true;
              state.lastServerGpsAt=String(session.fresh_gps_captured_at_utc||'');
              setStatus('gps_synced',{session:session});
              return {success:true,source:'server',session:session,diagnostics:getDiagnostics()};
            }
            if(Date.now()-started>=maxMs){
              setStatus('waiting_first_gps',getDiagnostics());
              return {success:false,reason:'timeout',session:session||null,diagnostics:getDiagnostics()};
            }
            return new Promise(function(resolve){
              window.setTimeout(function(){resolve(once());},intervalMs);
            });
          });
        }).catch(function(){
          if(Date.now()-started>=maxMs){
            return {success:false,reason:'network',diagnostics:getDiagnostics()};
          }
          return new Promise(function(resolve){
            window.setTimeout(function(){resolve(once());},intervalMs);
          });
        });
      }
      setStatus('waiting_first_gps',{session_id:sid});
      return once();
    }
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
      nativeRelease(oldId);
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
      // Do not submit a cached or future observation as a fresh fix.
      if(options.foregroundRecovery===true && (!position || !Number.isFinite(position.timestamp) || now-position.timestamp>120000 || position.timestamp>now+60000)){
        setStatus('location_stale');return Promise.resolve({success:false,message:'Waiting for a fresh GPS observation.'});
      }
      if (!force && now - state.lastPointSentAt < state.locationIntervalSeconds * 1000) {
        return Promise.resolve(null);
      }
      state.lastPointSentAt = now;

      var payload; try {payload=locationPayload(position);} catch(e){setStatus('location_uuid_failed');return Promise.reject(e);}
      state.onLocation(payload);

      // Save the original observation before sending, including while online.
      try {window.ERPTrackingQueue.push(payload);} catch(e){setStatus('location_storage_failed',{message:e.message});return Promise.reject(e);}
      if(!window.navigator.onLine){
        setStatus('location_queued_offline',{queue_count:window.ERPTrackingQueue?window.ERPTrackingQueue.count():0});
        return Promise.resolve({success:false,queued:true,message:'Device is offline. GPS was queued for later sync.'});
      }
      return jsonFetch(options.locationEndpoint || '/API/V1/Tracking/location.php',payload).then(function(result){
        var data=result&&result.data||{};
        if(result&&result.success===true)window.ERPTrackingQueue.settle(payload,{success:true});
        else if(invalidSessionResponse(result)||data.retryable===false||isPermanentFailure(result))window.ERPTrackingQueue.settle(payload,{retryable:false,reason:data.reason||'request_rejected'});
        if(state.disposed||state.sessionId!==payload.session_id)return result;
        if(result&&result.success===true){
          state.lastLocationId=Number(data.point_id||data.location_id||0)||state.lastLocationId;
          if(!data.duplicate&&data.validation&&data.validation.status==='valid'&&payload.accuracy_meters!=null&&Number(payload.accuracy_meters)>=0&&Number(payload.accuracy_meters)<=100&&captureIsFresh(data.captured_at_utc,120)){
            state.serverGpsConfirmed=true;
            state.lastServerGpsAt=String(data.captured_at_utc);
          }
          setStatus('location_synced',data);
          if(hasFreshGps())setStatus('gps_synced',getDiagnostics());
          return result;
        }
        if(invalidSessionResponse(result)){
          stopInactiveSession(result);
          return result;
        }
        var failMessage=String((result&&result.message)||data.message||'');
        var failReason=String(data.reason||'');
        if(!failMessage){
          failMessage=failReason?('GPS upload rejected: '+failReason):'GPS upload was not accepted by the server.';
        }
        setStatus('location_upload_failed',{message:failMessage,reason:failReason,data:data,_httpStatus:result&&result._httpStatus});
        if(!result||typeof result!=='object')result={success:false};
        result.success=false;
        result.message=failMessage;
        result.reason=failReason;
        return result;
      }).catch(function(e){
        if(!state.disposed)setStatus('location_network_failed_queued',{message:e&&e.message?e.message:'Network error'});
        return {success:false,queued:true,message:(e&&e.message)?('Network error — GPS queued: '+e.message):'Network error. GPS was queued for later sync.'};
      });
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
      if (options.foregroundRecovery===true && window.isSecureContext===false) { setStatus('location_insecure_context'); return; }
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
        maximumAge: options.foregroundRecovery===true?0:15000,
        timeout: 30000
      });

      startHeartbeatOnly();
      // watchPosition may not emit while stationary. Refresh from the real sensor,
      // not by replaying coordinates or heartbeats as GPS.
      if(options.foregroundRecovery===true && state.gpsRefreshTimer===null){
        state.gpsRefreshTimer=window.setInterval(function(){
          if(document.hidden || !state.active || state.disposed || browserBlocked() || state.permissionState==='denied' || Date.now()-state.lastPointSentAt<45000)return;
          captureOnce().catch(function(){});
        },30000);
      }
      setStatus('gps_started');
      log('GPS watch started.');
    }

    function captureOnce() {
      if (!state.sessionId || !state.active) {
        return Promise.reject(new Error('No verified active tracking session. Start Visit first.'));
      }
      if (browserBlocked()) return Promise.resolve({success:false,native:true,status:nativeStatus[state.sessionId]||'pending'});
      if(options.foregroundRecovery===true && window.isSecureContext===false){setStatus('location_insecure_context');return Promise.reject(new Error('Browser GPS requires HTTPS or localhost.'));}
      if(state.capturePending)return state.capturePending;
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
              setStatus('location_snapshot', result.data || result);
              resolve(result);
              return;
            }
            if (!result) {
              resolve({success:false,message:'GPS capture produced no upload result.'});
              return;
            }
            if (result.success !== true) {
              setStatus('location_upload_failed', {
                message: result.message || 'GPS upload was not confirmed.',
                reason: result.reason || '',
                data: result.data || {}
              });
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
          maximumAge: options.foregroundRecovery===true?0:60000,
          timeout: 20000
        });
      });
      startHeartbeatOnly();
      state.capturePending=capture;
      return capture.finally(function(){if(state.capturePending===capture)state.capturePending=null;});
    }

    function attachSession(sessionId, verified) {
      stopGps();
      state.sessionId = verified === true ? (parseInt(sessionId, 10) || 0) : 0;
      state.active = state.sessionId > 0;
      state.lastPointSentAt = 0;
      state.lastLocationId=0;state.serverGpsConfirmed=false;state.lastServerGpsAt='';
      setStatus(state.active ? 'session_attached' : 'session_unverified', { session_id: state.sessionId });
      if(state.active)nativeSignal(false);
      return state.active;
    }

    function startSession(payload, extras) {
      extras = extras || {};
      payload = basePayload(payload || {});
      var correlationId = newCorrelationId();
      function begin(body) {
      return jsonFetch(options.startEndpoint || '/API/V1/Tracking/sessions.php?action=start', body, correlationId)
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
          nativeSignal(false);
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
      var moduleName = String(payload.source_module || '').toLowerCase();
      if (!payload.authorization_token) {
        var authUrl = options.authorizeEndpoint || (moduleName === 'hrms' ? '/hrms/admin/tracking/authorize' : '');
        if (!authUrl) return Promise.reject(new Error('An application Tracking authorization endpoint is required.'));
        return jsonFetch(authUrl, Object.assign({ operation: 'start' }, payload), correlationId, typeof options.csrf==='function'?options.csrf():null).then(function (auth) {
          var token = auth && auth.data && auth.data.authorization_token;
          if (!auth || auth.success !== true || !token) {
            throw new Error((auth && auth.message) || 'Tracking authorization was refused.');
          }
          payload.authorization_token = token;
          return begin(payload);
        });
      }
      return begin(payload);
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
          if(state.sessionId){if(!independent){if(bridgeAvailable())window.HRMSNativeFieldTracker.stop(state.sessionId);}else nativeRelease(state.sessionId);}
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
      state.capturePending=null;
      if(state.gpsRefreshTimer!==null){window.clearInterval(state.gpsRefreshTimer);state.gpsRefreshTimer=null;}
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
      if ((independent && browserBlocked()) || !window.ERPTrackingQueue || !state.sessionId || !state.active || state.disposed) {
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

    function onVisibility(){state.appState=document.hidden?'hidden':'foreground';if(!document.hidden&&state.active&&!state.disposed&&!browserBlocked()){sendHeartbeat();flushQueue().catch(function(){});if(options.foregroundRecovery===true&&state.browserRequested){startGps();if(Date.now()-state.lastPointSentAt>=30000&&state.permissionState!=='denied')captureOnce().catch(function(){});}}}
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
      retryNative: retryNative,
      nativeSignal: nativeSignal,
      releaseNative: nativeRelease,
      browserBlocked: browserBlocked,
      startHeartbeatOnly: startHeartbeatOnly,
      captureOnce: captureOnce,
      attachSession: attachSession,
      sendHeartbeat: sendHeartbeat,
      evidenceSummary: evidenceSummary,
      flushQueue: flushQueue,
      waitForServerGps: waitForServerGps,
      getDiagnostics: getDiagnostics,
      diagnosePhase: diagnosePhase,
      state: state
    };
  }

  window.ERPTrackingClient = {
    build: '20261214-hrms-gps-recovery-stage3-native-handoff',
    phaseLabels: PHASE_LABELS,
    create: createClient,
    externalCollectorEnvironment: externalCollectorEnvironment,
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
