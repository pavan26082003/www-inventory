/**
 * E-Factor Messaging REST client.
 * Shared by HRMS/PMS/CRM/etc. New module UIs should depend on this rather than
 * hard-coding module-specific messaging endpoints.
 */
(function (global) {
  "use strict";

  function trimSlash(value) {
    return String(value || "").replace(/\/+$/, "");
  }

  function MessagingClient(options) {
    options = options || {};
    this.apiBase = trimSlash(options.apiBase || "/api/v1/messaging");
    this.csrfName = options.csrfName || "";
    this.csrfHash = options.csrfHash || "";
    this.credentials = options.credentials || "same-origin";
  }

  MessagingClient.prototype.request = function (path, options) {
    options = options || {};
    var method = String(options.method || "GET").toUpperCase();
    var headers = options.headers || {};
    var body = options.body;

    if (method !== "GET" && method !== "HEAD" && this.csrfName && this.csrfHash && body instanceof FormData) {
      if (!body.has(this.csrfName)) body.append(this.csrfName, this.csrfHash);
    }

    return fetch(this.apiBase + "/" + String(path || "").replace(/^\/+/, ""), {
      method: method,
      headers: headers,
      body: body,
      credentials: this.credentials
    }).then(function (response) {
      return response.json().catch(function () { return null; }).then(function (payload) {
        if (!response.ok || !payload || payload.success === false) {
          var message = payload && payload.message ? payload.message : ("Messaging request failed (" + response.status + ")");
          var error = new Error(message);
          error.status = response.status;
          error.payload = payload;
          throw error;
        }
        return payload;
      });
    });
  };

  MessagingClient.prototype.init = function () {
    return this.request("init");
  };
  MessagingClient.prototype.conversations = function (query) {
    return this.request("threads" + (query ? ("?q=" + encodeURIComponent(query)) : ""));
  };
  MessagingClient.prototype.conversation = function (id, params) {
    var qs = params ? ("?" + new URLSearchParams(params).toString()) : "";
    return this.request("thread/" + Number(id) + qs);
  };
  MessagingClient.prototype.searchUsers = function (query) {
    return this.request("users/search?q=" + encodeURIComponent(String(query || "")));
  };
  MessagingClient.prototype.startDirect = function (targetFactorUserId) {
    var data = new FormData();
    data.append("target_factor_user_id", String(targetFactorUserId));
    return this.request("start-direct", { method: "POST", body: data });
  };
  MessagingClient.prototype.send = function (conversationId, bodyText, extra) {
    extra = extra || {};
    var data = new FormData();
    data.append("thread_id", String(conversationId));
    data.append("body", String(bodyText || ""));
    if (extra.replyToMessageId) data.append("reply_to_message_id", String(extra.replyToMessageId));
    (extra.attachments || []).forEach(function (file) { data.append("attachments[]", file); });
    return this.request("send", { method: "POST", body: data });
  };
  MessagingClient.prototype.markRead = function (conversationId, lastMessageId) {
    var data = new FormData();
    data.append("last_message_id", String(lastMessageId || 0));
    return this.request("thread/" + Number(conversationId) + "/read", { method: "POST", body: data });
  };

  global.EfactorMessagingClient = MessagingClient;
})(typeof window !== "undefined" ? window : this);
