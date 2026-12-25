/* DMS Secure PDF Viewer
 *
 * Renders PDFs with PDF.js instead of the browser's built-in plugin so that
 * download, print, copy and annotation affordances follow DMS permissions
 * rather than whatever toolbar the browser decides to show.
 *
 * Pages are painted to canvas without a text layer, so view-only documents
 * expose no selectable text to copy and no annotation tools.
 *
 * Usage:
 *   DMSSecurePdf.mount(element, { url: '...', canDownload: false, ... });
 *   DMSSecurePdf.hydrate(rootEl);   // mounts every [data-dms-secure-pdf] inside
 */
(function (window, document) {
  'use strict';

  var SCRIPT_SRC = (function () {
    if (document.currentScript && document.currentScript.src) return document.currentScript.src;
    var tags = document.getElementsByTagName('script');
    for (var i = tags.length - 1; i >= 0; i--) {
      if (tags[i].src && tags[i].src.indexOf('dms-secure-pdf.js') !== -1) return tags[i].src;
    }
    return '';
  }());

  // .../dms_assets/js/dms-secure-pdf.js -> .../dms_assets
  var ASSET_BASE = SCRIPT_SRC.replace(/\/js\/dms-secure-pdf\.js.*$/, '');
  var WORKER_SRC = ASSET_BASE + '/vendor/pdfjs/pdf.worker.min.js';
  var LIB_SRC = ASSET_BASE + '/vendor/pdfjs/pdf.min.js';

  var ZOOM_STEPS = [0.5, 0.67, 0.8, 1, 1.25, 1.5, 2, 3, 4];
  var libPromise = null;

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function loadLibrary() {
    if (window.pdfjsLib) {
      window.pdfjsLib.GlobalWorkerOptions.workerSrc = WORKER_SRC;
      return Promise.resolve(window.pdfjsLib);
    }
    if (libPromise) return libPromise;
    libPromise = new Promise(function (resolve, reject) {
      var tag = document.createElement('script');
      tag.src = LIB_SRC;
      tag.async = true;
      tag.onload = function () {
        if (!window.pdfjsLib) { reject(new Error('PDF engine failed to initialise.')); return; }
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = WORKER_SRC;
        resolve(window.pdfjsLib);
      };
      tag.onerror = function () { reject(new Error('PDF engine could not be loaded.')); };
      document.head.appendChild(tag);
    });
    return libPromise;
  }

  function toolbarHtml(options) {
    // Download lives in the outer file-viewer header — keep this toolbar for
    // page/zoom controls only so users never see two Download buttons.
    var actions = '';
    if (options.canDownload && options.showPrint !== false) {
      actions += '<button type="button" class="dms-spdf__btn" data-spdf="print">Print</button>';
    }
    var badge = options.canDownload
      ? ''
      : '<span class="dms-spdf__badge">View only · download, print &amp; copy disabled</span>';
    var signed = '';
    if (options.signed) {
      signed = '<span class="dms-spdf__signed-pill" title="' + esc(options.signerName || 'Digitally signed') + '">'
        + '<span aria-hidden="true">✓</span> Signed'
        + '</span>';
    }

    return '<div class="dms-spdf__toolbar">'
      + '<button type="button" class="dms-spdf__btn" data-spdf="prev" title="Previous page">&#8249;</button>'
      + '<span class="dms-spdf__pageinfo">'
      + '<input type="text" class="dms-spdf__pageinput" data-spdf="pagenum" value="1" aria-label="Page number">'
      + '<span>/ <span data-spdf="pagecount">?</span></span>'
      + '</span>'
      + '<button type="button" class="dms-spdf__btn" data-spdf="next" title="Next page">&#8250;</button>'
      + '<button type="button" class="dms-spdf__btn" data-spdf="zoomout" title="Zoom out">&minus;</button>'
      + '<span class="dms-spdf__zoom" data-spdf="zoomlabel">100%</span>'
      + '<button type="button" class="dms-spdf__btn" data-spdf="zoomin" title="Zoom in">+</button>'
      + '<button type="button" class="dms-spdf__btn" data-spdf="fit" title="Fit to width">Fit width</button>'
      + '<button type="button" class="dms-spdf__btn" data-spdf="rotate" title="Rotate">&#8635;</button>'
      + '<span class="dms-spdf__spacer"></span>'
      + signed
      + badge
      + actions
      + '</div>';
  }

  function signedBadgeHtml(options) {
    // Signature appearance comes from the stamped PDF only.
    // An HTML overlay here caused a second "Signed by" block on the page.
    return '';
  }

  function watermarkHtml(text) {
    if (!text) return '';
    var cells = '';
    for (var i = 0; i < 8; i++) cells += '<span>' + esc(text) + '</span>';
    return '<div class="dms-spdf__watermark">' + cells + '</div>';
  }

  function Viewer(element, options) {
    this.el = element;
    this.options = options;
    this.pdf = null;
    this.pageCount = 0;
    this.currentPage = 1;
    this.zoomIndex = 3;
    this.rotation = 0;
    this.fitWidth = true;
    this.pageEls = [];
    this.rendered = {};
    this.renderToken = 0;
  }

  Viewer.prototype.build = function () {
    this.el.classList.add('dms-spdf');
    if (!this.options.canDownload) this.el.classList.add('dms-spdf--noprint');
    this.el.innerHTML = toolbarHtml(this.options)
      + '<div class="dms-spdf__scroll" data-spdf="scroll">'
      + '<div class="dms-spdf__status"><span class="dms-spdf__spinner"></span><span>Loading secure preview…</span></div>'
      + '</div>';
    this.scrollEl = this.el.querySelector('[data-spdf="scroll"]');
    this.bindToolbar();
    this.bindRestrictions();
  };

  Viewer.prototype.query = function (name) {
    return this.el.querySelector('[data-spdf="' + name + '"]');
  };

  Viewer.prototype.bindToolbar = function () {
    var self = this;
    this.el.addEventListener('click', function (event) {
      var btn = event.target.closest ? event.target.closest('[data-spdf]') : null;
      if (!btn || btn.tagName !== 'BUTTON') return;
      var action = btn.getAttribute('data-spdf');
      if (action === 'prev') self.goToPage(self.currentPage - 1);
      else if (action === 'next') self.goToPage(self.currentPage + 1);
      else if (action === 'zoomin') self.setZoom(self.zoomIndex + 1);
      else if (action === 'zoomout') self.setZoom(self.zoomIndex - 1);
      else if (action === 'fit') self.applyFitWidth();
      else if (action === 'rotate') self.rotate();
      else if (action === 'download') self.download();
      else if (action === 'print') self.print();
    });

    var pageInput = this.query('pagenum');
    if (pageInput) {
      pageInput.addEventListener('change', function () {
        self.goToPage(parseInt(pageInput.value, 10) || 1);
      });
    }

    if (this.scrollEl) {
      this.scrollEl.addEventListener('scroll', function () {
        self.syncCurrentPage();
        self.renderVisiblePages();
      });
    }
  };

  // Suppress the shortcuts and gestures a restricted viewer must not offer.
  Viewer.prototype.bindRestrictions = function () {
    var self = this;
    if (this.options.canDownload) return;

    this.el.addEventListener('contextmenu', function (event) { event.preventDefault(); });
    this.el.addEventListener('dragstart', function (event) { event.preventDefault(); });
    this.el.addEventListener('copy', function (event) { event.preventDefault(); });
    document.addEventListener('keydown', function (event) {
      if (!self.el.isConnected) return;
      var key = String(event.key || '').toLowerCase();
      if ((event.ctrlKey || event.metaKey) && (key === 's' || key === 'p' || key === 'c' || key === 'u')) {
        event.preventDefault();
      }
    });
  };

  Viewer.prototype.load = function () {
    var self = this;
    return loadLibrary().then(function (pdfjsLib) {
      var task = pdfjsLib.getDocument({
        url: self.options.url,
        withCredentials: true,
        isEvalSupported: false
      });
      return task.promise;
    }).then(function (pdf) {
      self.pdf = pdf;
      self.pageCount = pdf.numPages;
      var countEl = self.query('pagecount');
      if (countEl) countEl.textContent = String(self.pageCount);
      return self.buildPages();
    }).catch(function (error) {
      self.showError(error && error.message ? error.message : 'This document could not be opened.');
    });
  };

  Viewer.prototype.showError = function (message) {
    if (!this.scrollEl) return;
    this.scrollEl.innerHTML = '<div class="dms-spdf__status"><span>' + esc(message) + '</span></div>';
  };

  Viewer.prototype.buildPages = function () {
    var self = this;
    this.scrollEl.innerHTML = '';
    this.pageEls = [];
    this.rendered = {};

    return this.pdf.getPage(1).then(function (page) {
      self.baseViewport = page.getViewport({ scale: 1 });
      if (self.fitWidth) self.zoomIndex = self.nearestFitZoomIndex();
      for (var i = 1; i <= self.pageCount; i++) {
        var holder = document.createElement('div');
        holder.className = 'dms-spdf__page';
        holder.setAttribute('data-page', String(i));
        holder.innerHTML = '<div class="dms-spdf__page-placeholder">Page ' + i + '</div>'
          + watermarkHtml(self.options.watermark)
          + (i === self.pageCount ? signedBadgeHtml(self.options) : '')
          + '<span class="dms-spdf__page-no">' + i + ' / ' + self.pageCount + '</span>';
        self.scrollEl.appendChild(holder);
        self.pageEls.push(holder);
      }
      self.layoutPages();
      self.renderVisiblePages();
    });
  };

  Viewer.prototype.scale = function () {
    return ZOOM_STEPS[this.zoomIndex] || 1;
  };

  Viewer.prototype.nearestFitZoomIndex = function () {
    if (!this.baseViewport || !this.scrollEl) return 3;
    var available = this.scrollEl.clientWidth - 32;
    var rotated = (this.rotation / 90) % 2 !== 0;
    var naturalWidth = rotated ? this.baseViewport.height : this.baseViewport.width;
    if (available <= 0 || !naturalWidth) return 3;
    var target = available / naturalWidth;
    var best = 0;
    for (var i = 0; i < ZOOM_STEPS.length; i++) {
      if (ZOOM_STEPS[i] <= target) best = i;
    }
    return best;
  };

  // Reserve correct box size up-front so scrolling stays stable while pages render lazily.
  Viewer.prototype.layoutPages = function () {
    if (!this.baseViewport) return;
    var rotated = (this.rotation / 90) % 2 !== 0;
    var width = (rotated ? this.baseViewport.height : this.baseViewport.width) * this.scale();
    var height = (rotated ? this.baseViewport.width : this.baseViewport.height) * this.scale();
    for (var i = 0; i < this.pageEls.length; i++) {
      this.pageEls[i].style.width = Math.round(width) + 'px';
      this.pageEls[i].style.height = Math.round(height) + 'px';
    }
    var label = this.query('zoomlabel');
    if (label) label.textContent = Math.round(this.scale() * 100) + '%';
  };

  Viewer.prototype.renderVisiblePages = function () {
    if (!this.pdf || !this.scrollEl) return;
    var top = this.scrollEl.scrollTop - this.scrollEl.clientHeight;
    var bottom = this.scrollEl.scrollTop + this.scrollEl.clientHeight * 2;
    for (var i = 0; i < this.pageEls.length; i++) {
      var holder = this.pageEls[i];
      var start = holder.offsetTop - this.scrollEl.offsetTop;
      var end = start + holder.offsetHeight;
      if (end >= top && start <= bottom) this.renderPage(i + 1);
    }
  };

  Viewer.prototype.renderPage = function (pageNumber) {
    var self = this;
    var key = pageNumber + '@' + this.scale() + '@' + this.rotation;
    if (this.rendered[key]) return;
    this.rendered[key] = true;

    var token = this.renderToken;
    var holder = this.pageEls[pageNumber - 1];
    if (!holder) return;

    this.pdf.getPage(pageNumber).then(function (page) {
      if (token !== self.renderToken) return;
      var viewport = page.getViewport({ scale: self.scale(), rotation: self.rotation });
      // Back the canvas at device resolution so text stays sharp on HiDPI screens.
      var ratio = window.devicePixelRatio || 1;
      var canvas = document.createElement('canvas');
      canvas.width = Math.floor(viewport.width * ratio);
      canvas.height = Math.floor(viewport.height * ratio);
      canvas.style.width = '100%';

      var context = canvas.getContext('2d');
      if (ratio !== 1) context.scale(ratio, ratio);

      return page.render({ canvasContext: context, viewport: viewport }).promise.then(function () {
        if (token !== self.renderToken) return;
        var placeholder = holder.querySelector('.dms-spdf__page-placeholder');
        if (placeholder) placeholder.remove();
        var previous = holder.querySelector('canvas');
        if (previous) previous.remove();
        holder.insertBefore(canvas, holder.firstChild);
      });
    }).catch(function () {
      self.rendered[key] = false;
    });
  };

  Viewer.prototype.invalidate = function () {
    this.renderToken++;
    this.rendered = {};
    for (var i = 0; i < this.pageEls.length; i++) {
      var canvas = this.pageEls[i].querySelector('canvas');
      if (canvas) canvas.remove();
      if (!this.pageEls[i].querySelector('.dms-spdf__page-placeholder')) {
        var placeholder = document.createElement('div');
        placeholder.className = 'dms-spdf__page-placeholder';
        placeholder.textContent = 'Page ' + (i + 1);
        this.pageEls[i].insertBefore(placeholder, this.pageEls[i].firstChild);
      }
    }
    this.layoutPages();
    this.renderVisiblePages();
  };

  Viewer.prototype.setZoom = function (index) {
    index = Math.max(0, Math.min(ZOOM_STEPS.length - 1, index));
    if (index === this.zoomIndex) return;
    this.zoomIndex = index;
    this.fitWidth = false;
    this.invalidate();
  };

  Viewer.prototype.applyFitWidth = function () {
    this.fitWidth = true;
    this.zoomIndex = this.nearestFitZoomIndex();
    this.invalidate();
  };

  Viewer.prototype.rotate = function () {
    this.rotation = (this.rotation + 90) % 360;
    if (this.fitWidth) this.zoomIndex = this.nearestFitZoomIndex();
    this.invalidate();
  };

  Viewer.prototype.goToPage = function (pageNumber) {
    pageNumber = Math.max(1, Math.min(this.pageCount || 1, pageNumber || 1));
    var holder = this.pageEls[pageNumber - 1];
    if (!holder || !this.scrollEl) return;
    this.scrollEl.scrollTop = holder.offsetTop - this.scrollEl.offsetTop - 8;
    this.currentPage = pageNumber;
    this.updatePageInput();
  };

  Viewer.prototype.syncCurrentPage = function () {
    if (!this.scrollEl) return;
    var middle = this.scrollEl.scrollTop + this.scrollEl.clientHeight / 2;
    for (var i = 0; i < this.pageEls.length; i++) {
      var start = this.pageEls[i].offsetTop - this.scrollEl.offsetTop;
      var end = start + this.pageEls[i].offsetHeight;
      if (middle >= start && middle < end) {
        if (this.currentPage !== i + 1) {
          this.currentPage = i + 1;
          this.updatePageInput();
        }
        return;
      }
    }
  };

  Viewer.prototype.updatePageInput = function () {
    var input = this.query('pagenum');
    if (input && document.activeElement !== input) input.value = String(this.currentPage);
  };

  Viewer.prototype.download = function () {
    if (!this.options.canDownload || !this.options.downloadUrl) return;
    if (typeof this.options.onDownload === 'function') { this.options.onDownload(); return; }
    var link = document.createElement('a');
    link.href = this.options.downloadUrl;
    link.rel = 'noopener';
    link.target = '_blank';
    if (this.options.fileName) link.download = this.options.fileName;
    document.body.appendChild(link);
    link.click();
    link.remove();
  };

  Viewer.prototype.print = function () {
    // Prints from the inline stream; the download route sends an attachment
    // disposition, which an iframe would save instead of render.
    if (!this.options.canDownload || !this.options.url) return;
    var frame = document.createElement('iframe');
    frame.style.position = 'fixed';
    frame.style.right = '0';
    frame.style.bottom = '0';
    frame.style.width = '0';
    frame.style.height = '0';
    frame.style.border = '0';
    frame.src = this.options.url;
    frame.onload = function () {
      try { frame.contentWindow.print(); } catch (e) { window.open(frame.src, '_blank', 'noopener'); }
    };
    document.body.appendChild(frame);
  };

  function normalizeOptions(options) {
    options = options || {};
    return {
      url: String(options.url || ''),
      downloadUrl: String(options.downloadUrl || ''),
      fileName: String(options.fileName || 'document.pdf'),
      canDownload: !!options.canDownload,
      showPrint: options.showPrint !== false,
      watermark: options.watermark == null ? '' : String(options.watermark),
      signed: !!options.signed,
      signerName: String(options.signerName || ''),
      signedAt: String(options.signedAt || ''),
      onDownload: typeof options.onDownload === 'function' ? options.onDownload : null
    };
  }

  function mount(element, options) {
    if (!element) return null;
    var opts = normalizeOptions(options);
    if (!opts.url) return null;
    var viewer = new Viewer(element, opts);
    viewer.build();
    viewer.load();
    element.__dmsSecurePdf = viewer;

    if (window.ResizeObserver) {
      var observer = new ResizeObserver(function () {
        if (viewer.fitWidth && viewer.pageEls.length) {
          var next = viewer.nearestFitZoomIndex();
          if (next !== viewer.zoomIndex) { viewer.zoomIndex = next; viewer.invalidate(); }
        }
      });
      observer.observe(element);
    }
    return viewer;
  }

  // Mounts every placeholder inside root that has not been mounted yet.
  function hydrate(root) {
    root = root || document;
    var nodes = root.querySelectorAll('[data-dms-secure-pdf]');
    for (var i = 0; i < nodes.length; i++) {
      var node = nodes[i];
      if (node.__dmsSecurePdf) continue;
      mount(node, {
        url: node.getAttribute('data-src') || '',
        downloadUrl: node.getAttribute('data-download-url') || '',
        fileName: node.getAttribute('data-file-name') || 'document.pdf',
        canDownload: node.getAttribute('data-can-download') === '1',
        watermark: node.getAttribute('data-watermark') || '',
        signed: node.getAttribute('data-signed') === '1',
        signerName: node.getAttribute('data-signer') || '',
        signedAt: node.getAttribute('data-signed-at') || ''
      });
    }
  }

  window.DMSSecurePdf = { mount: mount, hydrate: hydrate, assetBase: ASSET_BASE };

  document.addEventListener('DOMContentLoaded', function () { hydrate(document); });
}(window, document));
