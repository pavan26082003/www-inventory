(function (window) {
    'use strict';

    var permissions = [];
    var roleKeys = [];

    function normalizeKey(value) {
        return String(value || '').trim().toLowerCase();
    }

    function variants(moduleKey, actionKey) {
        var module = normalizeKey(moduleKey);
        var action = normalizeKey(actionKey);
        var keys = [
            module + '.' + action,
            module.replace(/-/g, '_') + '.' + action,
            module.replace(/_/g, '-') + '.' + action
        ];

        if (action === 'edit') {
            keys.push(module + '.update');
            keys.push(module.replace(/-/g, '_') + '.update');
        }
        if (action === 'update') {
            keys.push(module + '.edit');
            keys.push(module.replace(/-/g, '_') + '.edit');
        }

        return keys;
    }

    function can(moduleKey, actionKey) {
        if (permissions.indexOf('*') >= 0) {
            return true;
        }

        if (roleKeys.indexOf('admin') >= 0) {
            return true;
        }

        var keys = variants(moduleKey, actionKey || 'view');
        for (var i = 0; i < keys.length; i += 1) {
            if (permissions.indexOf(keys[i]) >= 0) {
                return true;
            }
        }

        return false;
    }

    function canPage(pageKey, actionKey) {
        return can(pageKey, actionKey || 'view');
    }

    function init(config) {
        config = config || {};
        permissions = Array.isArray(config.permissions) ? config.permissions.slice() : [];
        roleKeys = Array.isArray(config.role_keys) ? config.role_keys.slice() : [];
    }

    window.FinCorePermissions = {
        init: init,
        can: can,
        canPage: canPage,
        list: function () {
            return permissions.slice();
        }
    };
})(window);
