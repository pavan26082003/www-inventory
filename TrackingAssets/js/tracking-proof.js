(function (window) {
  'use strict';

  function uploadProof(options) {
    options = options || {};
    var file = options.file;
    if (!file) {
      return Promise.reject(new Error('Proof file is required.'));
    }

    var formData = new FormData();
    Object.keys(options.payload || {}).forEach(function (key) {
      formData.append(key, options.payload[key]);
    });
    formData.append('proof_file', file);
    var csrf = options.csrf || (window.HRMS_ADMIN && window.HRMS_ADMIN.csrf) || {};
    var headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };
    if (csrf.hash) {
      var tokenName = csrf.name || csrf.tokenName || 'rise_csrf_token';
      if (!formData.has(tokenName)) formData.append(tokenName, csrf.hash);
      headers[csrf.header || csrf.headerName || 'X-CSRF-TOKEN'] = csrf.hash;
    }

    return fetch(options.endpoint || '/API/V1/Tracking/proof.php?action=upload', {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: formData
    }).then(function (response) {
      return response.json();
    });
  }

  window.ERPTrackingProof = {
    upload: uploadProof
  };
})(window);
