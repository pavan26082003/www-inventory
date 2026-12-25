/**
 * E-Factor Messaging Realtime — protocol v1 (live delivery)
 * ─────────────────────────────────────────────────────
 * REST/DB = durable persistence / history / reconnect reconciliation
 * WebSocket = realtime live delivery (direct UI render)
 *
 * Primary protocol:
 *   system/register, system/registered, system/ack
 *   chat/message.send, chat/message.new
 *
 * Legacy action= packets kept as fallback only.
 *
 * Exposes: window.EfactorMessagingRealtime
 */
(function (global) {
  "use strict";
  // The shell and Messages partial both load this asset; keep one socket singleton.
  if (global.EfactorMessagingRealtime && global.EfactorMessagingRealtime.resume) return;

  var RECONNECT_DELAYS_MS = [1000, 2000, 4000, 8000, 15000, 30000];

  var state = {
    options: null,
    socket: null,
    intentionalClose: false,
    reconnectAttempt: 0,
    reconnectTimer: null,
    registered: false,
    everConnected: false,
    lastRegisterAt: 0,
    socketOpenedAttemptAt: 0,
    /** outbound event_id → { messageId, threadId, createdAt } */
    outboundEvents: {},
    /** message_id → true for ACKs we expect (server may assign its own for_event_id) */
    pendingAckMessageIds: {},
    eventSeq: 0
  };

  function opts() {
    return state.options || {};
  }

  function factorUserId() {
    return Number(opts().factorUserId || 0) || 0;
  }

  function factorIdFromIdentity(raw) {
    var text = raw == null ? "" : String(raw).trim();
    if (!text) return 0;
    if (/^[0-9]+$/.test(text)) return Number(text) || 0;
    var directory = opts().gridDirectory || {};
    if (directory && Object.prototype.hasOwnProperty.call(directory, text)) {
      return Number(directory[text] || 0) || 0;
    }
    if (text === String(opts().gridId || "").trim()) return factorUserId();
    return 0;
  }

  function debugEnabled() {
    return !!opts().debug;
  }

  function log(event, detail) {
    if (!debugEnabled()) return;
    try {
      if (detail !== undefined) console.info("[E-Factor Messaging Realtime]", event, detail);
      else console.info("[E-Factor Messaging Realtime]", event);
    } catch (e) { /* ignore */ }
  }

  function traceLive(label, detail) {
    try {
      if (detail !== undefined) console.info("[HRMS Messaging Realtime]", label, detail);
      else console.info("[HRMS Messaging Realtime]", label);
    } catch (e) { /* ignore */ }
  }

  function clearReconnectTimer() {
    if (state.reconnectTimer) {
      global.clearTimeout(state.reconnectTimer);
      state.reconnectTimer = null;
    }
  }

  function emitStatus(status, extra) {
    var fn = opts().onStatus;
    if (typeof fn === "function") {
      try { fn(status, extra || {}); } catch (e) { /* ignore */ }
    }
  }

  function parseJsonSafe(raw) {
    if (raw == null) return null;
    if (typeof raw === "object") return raw;
    var text = String(raw).trim();
    if (!text) return null;
    try { return JSON.parse(text); } catch (e) { return null; }
  }

  function extractAction(packet) {
    if (!packet || typeof packet !== "object") return "";
    if (packet.action) return String(packet.action).toLowerCase();
    if (packet.url) {
      var url = String(packet.url);
      var match = url.match(/(?:^|[?&])action=([^&]+)/i);
      if (match && match[1]) return decodeURIComponent(match[1]).toLowerCase();
      if (url.indexOf("action=") === 0) return url.slice(7).toLowerCase();
    }
    return "";
  }

  function isIoTNoise(packet) {
    var action = extractAction(packet);
    return action === "auto_get_nodes_params" || action.indexOf("auto_get_") === 0;
  }

  function isV1(packet) {
    return !!(packet && (Number(packet.version) === 1 || packet.domain));
  }

  /**
   * Normalize live chat/message.new (and tolerant legacy shapes) into a signal
   * the Messages page can render. Never execute HTML — page must escape.
   */
  function normalizeRealtimeMessage(packet) {
    if (!packet || typeof packet !== "object") return null;
    if (isIoTNoise(packet)) return null;

    // Generic legacy ack only
    if (packet.response && Object.keys(packet).length === 1) {
      return null;
    }

    var domain = String(packet.domain || "").toLowerCase();
    var eventName = String(packet.event || "").toLowerCase();
    var data = packet.data && typeof packet.data === "object" ? packet.data : {};

    // system/ack — only accept if this session published that message_id
    // (live server assigns its own for_event_id; do not trust foreign ACKs)
    if (domain === "system" && eventName === "ack") {
      var forEventId = data.for_event_id != null ? String(data.for_event_id) : "";
      var ackMsgId = data.message_id != null ? String(data.message_id) : "";
      var trackedByEvent = forEventId && state.outboundEvents[forEventId] ? state.outboundEvents[forEventId] : null;
      var trackedByMessage = ackMsgId && state.pendingAckMessageIds[ackMsgId] ? true : false;
      if (!trackedByEvent && !trackedByMessage) {
        log("system/ack ignored (foreign/unknown)", { forEventId: forEventId, messageId: ackMsgId });
        return {
          kind: "ack_ignored",
          messageId: ackMsgId,
          forEventId: forEventId,
          raw: packet
        };
      }
      if (trackedByEvent) delete state.outboundEvents[forEventId];
      if (ackMsgId) delete state.pendingAckMessageIds[ackMsgId];
      return {
        kind: "ack",
        messageId: ackMsgId || (trackedByEvent ? String(trackedByEvent.messageId || "") : ""),
        status: String(data.status || ""),
        deliveredConnections: Number(data.delivered_connections || 0) || 0,
        forEventId: forEventId,
        raw: packet
      };
    }

    // system/registered
    if (domain === "system" && (eventName === "registered" || eventName === "register")) {
      return {
        kind: "registered",
        factorUserId: Number((data.user_id != null ? data.user_id : packet.user_id) || 0) || 0,
        connectedSessions: Number(data.connected_sessions || 0) || 0,
        raw: packet
      };
    }

    // Prefer protocol v1 chat/message.new (+ updated/deleted)
    var isMessageNew = (domain === "chat" && (eventName === "message.new" || eventName === "message_new"));
    var isMessageUpdated = (domain === "chat" && (eventName === "message.updated" || eventName === "message_updated"));
    var isMessageDeleted = (domain === "chat" && (eventName === "message.deleted" || eventName === "message_deleted"));
    var isReactionUpdated = (domain === "chat" && (eventName === "reaction.updated" || eventName === "reaction_updated"));
    var action = extractAction(packet);
    var legacyChat =
      !isV1(packet) &&
      (action === "chat_event" || action === "message_changed" || action === "chat_send" ||
        eventName === "message.changed" || eventName === "message.new");

    if (isMessageUpdated || isMessageDeleted || isReactionUpdated) {
      return {
        kind: isMessageDeleted ? "message_deleted" : (isReactionUpdated ? "reaction_updated" : "message_updated"),
        event: eventName,
        conversationId: Number(data.conversation_id || data.thread_id || packet.conversation_id || 0) || 0,
        threadId: Number(data.conversation_id || data.thread_id || packet.conversation_id || 0) || 0,
        messageId: data.message_id != null ? String(data.message_id) : "",
        body: data.message != null ? String(data.message) : (data.body != null ? String(data.body) : ""),
        fromUserId: Number(data.sender_id || data.from_user_id || packet.user_id || 0) || 0,
        reactions: data.reactions || null,
        raw: packet
      };
    }

    if (!isMessageNew && !legacyChat && !(domain === "chat" && eventName === "message.send")) {
      // Delivered / read if ever observed
      if (domain === "chat" && (eventName === "message.delivered" || eventName === "message.read")) {
        return {
          kind: eventName === "message.read" ? "read" : "delivered",
          messageId: data.message_id != null ? String(data.message_id) : "",
          conversationId: Number(data.conversation_id || data.thread_id || 0) || 0,
          threadId: Number(data.conversation_id || data.thread_id || 0) || 0,
          fromUserId: Number(data.sender_id || data.from_user_id || packet.user_id || 0) || 0,
          toUserId: Number(data.to_user_id || 0) || 0,
          raw: packet
        };
      }
      if (!legacyChat) return null;
    }

    // Ignore outbound echo of message.send as a render source (server emits message.new)
    if (domain === "chat" && eventName === "message.send") {
      return null;
    }

    var conversationId = Number(
      data.conversation_id != null ? data.conversation_id :
      (packet.conversation_id != null ? packet.conversation_id :
        (packet.thread_id != null ? packet.thread_id : 0))
    ) || 0;
    var messageIdRaw = data.message_id != null ? data.message_id :
      (packet.message_id != null ? packet.message_id : "");
    var messageId = messageIdRaw !== "" && messageIdRaw != null ? String(messageIdRaw) : "";
    var senderId = factorIdFromIdentity(
      data.sender_id != null ? data.sender_id :
      (data.from_user_id != null ? data.from_user_id :
        (packet.from_user_id != null ? packet.from_user_id :
          (packet.user_id != null ? packet.user_id : 0)))
    );
    var toUserId = Number(
      data.to_user_id != null ? data.to_user_id :
      (packet.to_user_id != null ? packet.to_user_id : 0)
    ) || 0;
    var body = "";
    if (data.message != null) body = String(data.message);
    else if (packet.message != null && typeof packet.message === "string") body = String(packet.message);
    else if (data.body != null) body = String(data.body);

    var messageType = String(data.message_type || packet.message_type || "text");
    var createdAt = String(data.created_at || packet.timestamp || packet.created_at || "");
    var attachments = Array.isArray(data.attachments) ? data.attachments : [];
    var status = String(data.status || "sent");
    var replyToId = data.reply_to_message_id != null ? data.reply_to_message_id : (data.reply_to != null ? data.reply_to : null);
    var replyPreview = data.reply_preview != null ? String(data.reply_preview) : "";
    var replySender = data.reply_sender != null ? String(data.reply_sender) : "";

    if (conversationId <= 0) return null;

    return {
      kind: "message",
      event: "message.new",
      conversationId: conversationId,
      threadId: conversationId,
      messageId: messageId,
      fromUserId: senderId,
      senderFactorUserId: senderId,
      toUserId: toUserId,
      toFactorUserId: toUserId,
      messageType: messageType,
      body: body,
      createdAt: createdAt,
      attachments: attachments,
      status: status,
      replyToMessageId: replyToId,
      replyPreview: replyPreview,
      replySenderName: replySender,
      raw: packet
    };
  }

  function sendRaw(payload) {
    if (!state.socket || state.socket.readyState !== 1) return false;
    try {
      state.socket.send(JSON.stringify(payload));
      return true;
    } catch (e) {
      log("send failed", String(e && e.message ? e.message : e));
      return false;
    }
  }

  function register() {
    var uid = factorUserId();
    var gid = String(opts().gridId || "").trim();
    if (uid <= 0) return false;
    var packet = {
      version: 1,
      domain: "system",
      event: "register",
      user_id: String(uid),
      grid_id: gid,
      sender_grid_id: gid,
      data: {
        grid_id: gid,
        sender_grid_id: gid
      }
    };
    var ok = sendRaw(packet);
    if (ok) {
      state.registered = true;
      state.lastRegisterAt = Date.now();
      log("registration sent", packet);
      emitStatus("registered", { factorUserId: uid });
    }
    return ok;
  }

  function scheduleReconnect() {
    if (state.intentionalClose || !opts().enabled) return;
    clearReconnectTimer();
    var idx = Math.min(state.reconnectAttempt, RECONNECT_DELAYS_MS.length - 1);
    var delay = RECONNECT_DELAYS_MS[idx];
    state.reconnectAttempt += 1;
    log("reconnect attempt", { attempt: state.reconnectAttempt, delayMs: delay });
    emitStatus("reconnect_scheduled", { attempt: state.reconnectAttempt, delayMs: delay });
    state.reconnectTimer = global.setTimeout(function () {
      state.reconnectTimer = null;
      openSocket();
    }, delay);
  }

  function dispatchNormalized(event) {
    if (!event) return;

    if (event.kind === "ack_ignored") {
      return;
    }

    if (event.kind === "ack") {
      log("system/ack", event);
      var onAck = opts().onAck;
      if (typeof onAck === "function") {
        try { onAck(event); } catch (e) { /* ignore */ }
      }
      return;
    }

    if (event.kind === "registered") {
      log("system/registered", event);
      return;
    }

    if (event.kind === "message_updated" || event.kind === "message_deleted" || event.kind === "reaction_updated") {
      var onMut = opts().onMessageMutation;
      if (typeof onMut === "function") {
        try { onMut(event); } catch (eM) { /* ignore */ }
      }
      return;
    }

    if (event.kind === "delivered" || event.kind === "read") {
      log(event.kind, event);
      var onStatusMsg = opts().onDeliveryStatus;
      if (typeof onStatusMsg === "function") {
        try { onStatusMsg(event); } catch (e2) { /* ignore */ }
      }
      return;
    }

    if (event.kind !== "message") return;

    // Soft recipient filter when to_user_id is present (live message.new may omit it).
    var me = factorUserId();
    if (event.toUserId > 0 && me > 0 && String(event.toUserId) !== String(me)) {
      // Still allow if we are the sender (echo for other tabs) — page dedupes.
      if (event.fromUserId !== me) {
        traceLive("message ignored (to_user_id mismatch)", {
          toUserId: event.toUserId,
          fromUserId: event.fromUserId,
          factorUserId: me,
          conversationId: event.conversationId,
          messageId: event.messageId
        });
        return;
      }
    }

    traceLive("chat/message.new", {
      conversationId: event.conversationId,
      messageId: event.messageId,
      fromUserId: event.fromUserId,
      toUserId: event.toUserId,
      raw: event.raw || null
    });

    var onMessage = opts().onMessage;
    if (typeof onMessage === "function") {
      try { onMessage(event); } catch (e3) { /* never break page */ }
    }
  }

  function handleInboundPacket(packet) {
    if (!packet) return;
    if (isIoTNoise(packet)) return;

    if (packet.response && Object.keys(packet).length === 1) {
      log("legacy generic ack (non-authoritative)", String(packet.response).slice(0, 80));
      return;
    }

    var domain = String(packet.domain || "").toLowerCase();
    var eventName = String(packet.event || "").toLowerCase();
    if (domain === "chat" && (eventName === "message.new" || eventName === "message_new")) {
      traceLive("socket frame", packet);
    }

    var event = normalizeRealtimeMessage(packet);
    if (!event) {
      if (domain === "chat" && (eventName === "message.new" || eventName === "message_new")) {
        traceLive("message.new was not rendered", packet);
      }
      return;
    }
    dispatchNormalized(event);
  }

  function handleMessage(raw) {
    handleInboundPacket(parseJsonSafe(raw));
  }

  function openSocket() {
    clearReconnectTimer();
    if (!opts().enabled || factorUserId() <= 0) {
      emitStatus("disabled");
      return;
    }
    if (typeof global.WebSocket !== "function") {
      emitStatus("unsupported");
      return;
    }
    var url = String(opts().websocketUrl || "").trim();
    if (!url || (url.indexOf("wss://") !== 0 && url.indexOf("ws://") !== 0)) {
      emitStatus("invalid_url");
      try { console.error("[HRMS Messaging Realtime] Invalid websocket URL", url); } catch (eUrl) {}
      return;
    }
    var gid = String(opts().gridId || "").trim();
    if (gid) {
      url += (url.indexOf("?") === -1 ? "?" : "&") + "gridId=" + encodeURIComponent(gid);
    } else {
      try { console.warn("[HRMS Messaging Realtime] No grid id on this user. The socket may reject registration."); } catch (eGrid) {}
    }

    try {
      if (state.socket) {
        try {
          state.socket.onopen = null;
          state.socket.onclose = null;
          state.socket.onerror = null;
          state.socket.onmessage = null;
        } catch (e1) {}
        try {
          if (state.socket.readyState === 0 || state.socket.readyState === 1) state.socket.close();
        } catch (e2) {}
        state.socket = null;
      }
    } catch (e3) {}

    state.intentionalClose = false;
    state.registered = false;

    var wasReconnect = !!state.everConnected;
    var socket;
    try {
      socket = new global.WebSocket(url);
    } catch (e) {
      scheduleReconnect();
      return;
    }

    state.socket = socket;
    state.socketOpenedAttemptAt = Date.now();
    emitStatus("connecting");

    socket.onopen = function () {
      state.reconnectAttempt = 0;
      state.everConnected = true;
      log("socket opened", url);
      emitStatus("open", { reconnect: wasReconnect });
      register();
      if (wasReconnect) {
        var onReconnect = opts().onReconnect;
        if (typeof onReconnect === "function") {
          try { onReconnect(); } catch (e4) { /* ignore */ }
        }
      }
    };

    socket.onmessage = function (ev) {
      handleMessage(ev && ev.data);
    };

    socket.onerror = function () {
      log("socket error");
      try { console.error("[HRMS Messaging Realtime] socket error", url); } catch (eErr) {}
      emitStatus("error");
    };

    socket.onclose = function () {
      state.registered = false;
      log("socket closed");
      emitStatus("closed");
      state.socket = null;
      if (!state.intentionalClose) scheduleReconnect();
    };
  }

  /**
   * After REST send succeeds: publish chat/message.send per recipient (with body).
   */
  function notifyMessage(payload) {
    payload = payload || {};
    var senderId = Number(payload.senderFactorUserId || factorUserId() || 0) || 0;
    var threadId = Number(payload.threadId || payload.conversationId || 0) || 0;
    var messageId = payload.messageId != null ? String(payload.messageId) : "";
    var body = payload.message != null ? String(payload.message) : (payload.body != null ? String(payload.body) : "");
    var messageType = String(payload.messageType || payload.message_type || "text");
    var recipients = payload.recipientFactorUserIds || payload.recipients || [];
    if (!Array.isArray(recipients)) recipients = [];

    if (senderId <= 0 || threadId <= 0) {
      log("publish skipped", { reason: "missing sender/thread" });
      return { sent: 0, attempted: 0 };
    }
    if (!isConnected()) {
      log("publish skipped", { reason: "socket not connected" });
      return { sent: 0, attempted: 0 };
    }

    var sent = 0;
    var attempted = 0;

    function publishOne(toId) {
      attempted += 1;
      state.eventSeq += 1;
      var eventId = "msg_" + String(senderId) + "_" + String(messageId || "0") + "_" + String(Date.now()) + "_" + String(state.eventSeq);
      if (messageId) {
        state.outboundEvents[eventId] = {
          messageId: messageId,
          threadId: threadId,
          createdAt: Date.now()
        };
        state.pendingAckMessageIds[messageId] = true;
      }
      var gid = String(opts().gridId || "").trim();
      var dataObj = {
        conversation_id: String(threadId),
        to_user_id: String(toId),
        message_id: messageId,
        message_type: messageType,
        message: body,
        attachments: Array.isArray(payload.attachments) ? payload.attachments : [],
        grid_id: gid,
        sender_grid_id: gid
      };
      if (payload.replyToMessageId) {
        dataObj.reply_to_message_id = String(payload.replyToMessageId);
        if (payload.replyPreview) dataObj.reply_preview = String(payload.replyPreview);
        if (payload.replySender) dataObj.reply_sender = String(payload.replySender);
      }
      var packet = {
        version: 1,
        domain: "chat",
        event: "message.send",
        event_id: eventId,
        user_id: String(senderId),
        grid_id: gid,
        sender_grid_id: gid,
        data: dataObj
      };
      if (sendRaw(packet)) {
        sent += 1;
        log("message.send published", {
          to_user_id: String(toId),
          conversation_id: String(threadId),
          message_id: messageId,
          event_id: eventId
        });
      }
    }

    if (recipients.length) {
      recipients.forEach(function (rid) {
        var toId = Number(rid || 0) || 0;
        if (toId <= 0 || toId === senderId) return;
        publishOne(toId);
      });
    } else if (payload.toUserId) {
      publishOne(Number(payload.toUserId) || 0);
    }

    return { sent: sent, attempted: attempted };
  }

  function isConnected() {
    return !!(state.socket && state.socket.readyState === 1);
  }

  function exposeDebugHelper() {
    if (!global.EfactorMessagingRealtime) return;
    if (debugEnabled()) global.EfactorMessagingRealtime.debugInject = debugInject;
    else {
      try { delete global.EfactorMessagingRealtime.debugInject; } catch (e) {
        global.EfactorMessagingRealtime.debugInject = undefined;
      }
    }
  }

  function connect(options) {
    state.options = options || {};
    state.intentionalClose = false;
    state.reconnectAttempt = 0;
    clearReconnectTimer();
    exposeDebugHelper();
    if (!opts().enabled || factorUserId() <= 0) {
      emitStatus("disabled");
      return;
    }
    openSocket();
  }

  function resume(hiddenMs) {
    if (!state.options || !opts().enabled || factorUserId() <= 0 || state.intentionalClose) return;
    var socket = state.socket, ready = socket ? socket.readyState : -1;
    // OPEN may be a half-open transport after OS suspension. Reconnect after a long absence.
    if (ready === 1 && state.registered && Number(hiddenMs || 0) < 30000) return;
    if (ready === 0 && Date.now() - state.socketOpenedAttemptAt < 10000) return;
    clearReconnectTimer();
    openSocket();
  }

  function disconnect() {
    state.intentionalClose = true;
    clearReconnectTimer();
    state.registered = false;
    if (state.socket) {
      try { state.socket.close(); } catch (e) {}
      state.socket = null;
    }
    emitStatus("disconnected");
  }

  function getStatus() {
    return {
      connected: isConnected(),
      registered: !!state.registered,
      reconnectAttempt: state.reconnectAttempt,
      factorUserId: factorUserId(),
      websocketUrl: String(opts().websocketUrl || ""),
      enabled: !!opts().enabled,
      architecture: "ws-live-delivery + rest-persistence",
      protocol: "v1"
    };
  }

  function debugInject(packet) {
    if (!debugEnabled()) {
      try { console.warn("[E-Factor Messaging Realtime] debugInject requires realtimeDebug=true"); } catch (e) {}
      return false;
    }
    log("debugInject", packet);
    handleInboundPacket(packet && typeof packet === "object" ? packet : parseJsonSafe(packet));
    return true;
  }

  global.EfactorMessagingRealtime = {
    connect: connect,
    resume: resume,
    disconnect: disconnect,
    notifyMessage: notifyMessage,
    isConnected: isConnected,
    getStatus: getStatus,
    normalizeRealtimeMessage: normalizeRealtimeMessage,
    _handleInboundPacket: handleInboundPacket
  };

  // Transitional alias so the current HRMS Messages UI can move to the shared
  // asset without a large one-shot frontend rewrite. New modules should use
  // window.EfactorMessagingRealtime directly.
  if (!global.HrmsMessagingRealtime) {
    global.HrmsMessagingRealtime = global.EfactorMessagingRealtime;
  }
})(typeof window !== "undefined" ? window : this);
