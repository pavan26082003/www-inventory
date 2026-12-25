(function (global) {
    'use strict';

    var runtimePromise = null;
    var DEFAULT_VERSION = '2.47.11';
    var profiles = {
        letter: [
            ['undo', 'redo'],
            ['formatBlock'],
            ['bold', 'underline', 'italic', 'strike'],
            ['list', 'align', 'outdent', 'indent'],
            ['lineHeight', 'blockquote', 'horizontalRule'],
            ['table', 'link'],
            ['removeFormat'],
            ['preview', 'fullScreen']
        ],
        email: [
            ['undo', 'redo'],
            ['formatBlock'],
            ['bold', 'underline', 'italic'],
            ['list', 'align'],
            ['blockquote', 'horizontalRule'],
            ['link'],
            ['removeFormat'],
            ['preview', 'fullScreen']
        ],
        notes: [
            ['undo', 'redo'],
            ['bold', 'underline', 'italic'],
            ['list', 'blockquote'],
            ['link'],
            ['removeFormat']
        ]
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character];
        });
    }

    function appendStyle(href) {
        return new Promise(function (resolve, reject) {
            var existing = document.querySelector('link[data-erp-rte-href="' + href.replace(/"/g, '\\"') + '"]');
            if (existing) { resolve(); return; }
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            link.dataset.erpRteHref = href;
            link.onload = resolve;
            link.onerror = function () { reject(new Error('Unable to load the rich-text editor stylesheet from CDN.')); };
            document.head.appendChild(link);
        });
    }

    function appendScript(src) {
        return new Promise(function (resolve, reject) {
            if (global.SUNEDITOR && typeof global.SUNEDITOR.create === 'function') { resolve(); return; }
            var existing = document.querySelector('script[data-erp-rte-src="' + src.replace(/"/g, '\\"') + '"]');
            if (existing) {
                existing.addEventListener('load', resolve, { once: true });
                existing.addEventListener('error', function () { reject(new Error('Unable to load the rich-text editor runtime from CDN.')); }, { once: true });
                return;
            }
            var script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.dataset.erpRteSrc = src;
            script.onload = resolve;
            script.onerror = function () { reject(new Error('Unable to load the rich-text editor runtime from CDN.')); };
            document.head.appendChild(script);
        });
    }

    function loadRuntime(options) {
        options = options || {};
        if (global.SUNEDITOR && typeof global.SUNEDITOR.create === 'function') return Promise.resolve();
        if (runtimePromise) return runtimePromise;
        var version = options.version || DEFAULT_VERSION;
        var cdnRoot = options.cdnRoot || ('https://cdn.jsdelivr.net/npm/suneditor@' + version);
        runtimePromise = Promise.all([
            appendStyle(cdnRoot + '/dist/css/suneditor.min.css'),
            appendScript(cdnRoot + '/dist/suneditor.min.js')
        ]).then(function () {
            if (!global.SUNEDITOR || typeof global.SUNEDITOR.create !== 'function') {
                throw new Error('The rich-text editor CDN runtime did not initialize.');
            }
        });
        return runtimePromise;
    }

    function normalizeOptions(options) {
        options = options || {};
        var profile = options.profile && profiles[options.profile] ? options.profile : 'letter';
        return {
            plugins: global.SUNEDITOR && global.SUNEDITOR.plugins ? global.SUNEDITOR.plugins : undefined,
            buttonList: options.buttonList || profiles[profile],
            width: '100%',
            height: options.height || (profile === 'letter' ? '430px' : '340px'),
            minHeight: options.minHeight || (profile === 'letter' ? '300px' : '240px'),
            resizingBar: options.resizingBar !== false,
            showPathLabel: false,
            charCounter: options.charCounter !== false,
            maxCharCount: Number(options.maxCharCount || 300000),
            strictMode: true,
            strictHTMLValidation: true,
            defaultTag: 'p',
            linkTargetNewWindow: true,
            shortcutsDisable: ['save'],
            placeholder: options.placeholder || 'Write the template content…',
            mode: 'classic'
        };
    }

    function mount(element, options) {
        if (!element) return Promise.reject(new Error('A rich-text editor host element is required.'));
        options = options || {};
        return loadRuntime(options).then(function () {
            var shell = element.closest('.erp-rte') || element.parentNode;
            if (shell && shell.classList) shell.classList.add('erp-rte', 'erp-rte-ready');
            var editor = global.SUNEDITOR.create(element, normalizeOptions(options));
            var initial = String(options.value == null ? element.value || '' : options.value);
            if (initial) editor.setContents(initial);
            if (typeof options.onChange === 'function') editor.onChange = options.onChange;
            return {
                raw: editor,
                source: 'cdn',
                version: DEFAULT_VERSION,
                getHTML: function () { return editor.getContents(true); },
                setHTML: function (html) { editor.setContents(String(html || '')); },
                insertHTML: function (html) { editor.insertHTML(String(html || ''), true, true); editor.core.focus(); },
                insertText: function (text) { editor.insertHTML(escapeHtml(text), true, true); editor.core.focus(); },
                focus: function () { editor.core.focus(); },
                sync: function () { element.value = editor.getContents(true); return element.value; },
                destroy: function () { try { editor.destroy(); } catch (error) {} }
            };
        });
    }

    global.ERPRichTextEditor = {
        version: DEFAULT_VERSION,
        source: 'cdn',
        load: loadRuntime,
        mount: mount,
        profiles: profiles
    };
}(window));
