<?php
/**
 * TEMPORARY Control Center browser console debug.
 * Remove this file include (and related [CC-DEBUG] markers) after issues are resolved.
 */
?>
<script>
(function (w) {
    if (w.__CC_DEBUG_BOOTSTRAPPED__) { return; }
    w.__CC_DEBUG_BOOTSTRAPPED__ = true;

    // TEMP: set false or remove _debug.php include to disable.
    w.CC_DEBUG = true;

    function stamp() {
        try {
            return new Date().toISOString();
        } catch (e) {
            return String(Date.now());
        }
    }

    w.ccDebug = function () {
        if (!w.CC_DEBUG || !w.console || typeof w.console.log !== 'function') { return; }
        var args = Array.prototype.slice.call(arguments);
        args.unshift('[CC-DEBUG ' + stamp() + ']');
        w.console.log.apply(w.console, args);
    };

    w.ccDebugWarn = function () {
        if (!w.CC_DEBUG || !w.console || typeof w.console.warn !== 'function') { return; }
        var args = Array.prototype.slice.call(arguments);
        args.unshift('[CC-DEBUG ' + stamp() + ']');
        w.console.warn.apply(w.console, args);
    };

    w.ccDebugError = function () {
        if (!w.CC_DEBUG || !w.console || typeof w.console.error !== 'function') { return; }
        var args = Array.prototype.slice.call(arguments);
        args.unshift('[CC-DEBUG ' + stamp() + ']');
        w.console.error.apply(w.console, args);
    };

    w.ccDebugAjax = function (label, settings, xhr, statusText, errorThrown) {
        if (!w.CC_DEBUG) { return; }
        var info = {
            label: label || 'ajax',
            method: (settings && (settings.type || settings.method)) || 'GET',
            url: settings && settings.url,
            data: settings && settings.data,
            status: xhr ? xhr.status : null,
            statusText: statusText || (xhr && xhr.statusText) || '',
            responseText: xhr && xhr.responseText ? String(xhr.responseText).slice(0, 2000) : '',
            errorThrown: errorThrown || ''
        };
        try {
            if (xhr && xhr.responseJSON) {
                info.responseJSON = xhr.responseJSON;
            } else if (info.responseText) {
                info.responseParsed = JSON.parse(info.responseText);
            }
        } catch (e) {}
        if (xhr && xhr.status >= 400) {
            w.ccDebugError(label || 'ajax fail', info);
        } else {
            w.ccDebug(label || 'ajax', info);
        }
    };

    w.ccDebug('Control Center debug console enabled (temporary).');

    if (w.jQuery) {
        w.jQuery(function ($) {
            $(document).ajaxSend(function (event, xhr, settings) {
                var url = String((settings && settings.url) || '');
                if (url.indexOf('control-center') === -1 && url.indexOf('ControlCenter') === -1) { return; }
                settings.__ccDebugId = 'cc_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
                w.ccDebug('ajax send', {
                    id: settings.__ccDebugId,
                    method: settings.type || settings.method || 'GET',
                    url: url,
                    data: settings.data
                });
            });
            $(document).ajaxSuccess(function (event, xhr, settings) {
                var url = String((settings && settings.url) || '');
                if (url.indexOf('control-center') === -1 && url.indexOf('ControlCenter') === -1) { return; }
                w.ccDebugAjax('ajax success', settings, xhr, 'success');
            });
            $(document).ajaxError(function (event, xhr, settings, errorThrown) {
                var url = String((settings && settings.url) || '');
                if (url.indexOf('control-center') === -1 && url.indexOf('ControlCenter') === -1) { return; }
                w.ccDebugAjax('ajax error', settings, xhr, 'error', errorThrown);
            });
        });
    }
})(window);
</script>
