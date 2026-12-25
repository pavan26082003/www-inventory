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
