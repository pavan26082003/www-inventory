/**
 * Shared Messaging UI hook layer.
 * Build 01 intentionally keeps HRMS's proven view intact. PMS/CRM can attach
 * their own view while reusing the central REST/realtime clients.
 */
(function (global) {
  "use strict";

  global.EfactorMessagingUI = {
    createClient: function (options) {
      if (!global.EfactorMessagingClient) {
        throw new Error("EfactorMessagingClient is not loaded.");
      }
      return new global.EfactorMessagingClient(options || {});
    },
    realtime: function () {
      return global.EfactorMessagingRealtime || null;
    }
  };
})(typeof window !== "undefined" ? window : this);
