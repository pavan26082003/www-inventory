<?php
/**
 * Procurement documents working page — APIs under /procurement/files/*
 */
?>
<section class="proc-page" data-page="procurement-documents">
    <header class="proc-page-head">
        <div>
            <h2>Procurement Documents</h2>
            <p class="muted">Documents may live in <code>uploads/procurement/…</code> (legacy) or <code>files/users/{user}/{brand}/procrument/…</code> (new vault). Preview/download always go through authenticated links — empty year folders in the new vault are normal when older files were stored under uploads.</p>
        </div>
        <div class="proc-page-actions">
            <button type="button" class="btn secondary" id="procDocsRefresh">Refresh</button>
        </div>
    </header>
    <div id="procDocsAlert" class="proc-alert" style="display:none;"></div>
    <div class="proc-card">
        <div class="proc-table-wrap">
            <table class="proc-table" id="procDocsTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Original name</th>
                        <th>Source</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody><tr><td colspan="7" class="muted">Loading…</td></tr></tbody>
            </table>
        </div>
    </div>
</section>
<script>
(function () {
    var base = (window.PROCUREMENT_BASE || (window.location.origin + '/index.php/procurement')).replace(/\/$/, '');
    function loadList() {
        fetch(base + '/files/list', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
                var tbody = document.querySelector('#procDocsTable tbody');
                if (!tbody) return;
                if (!json || !json.success) {
                    tbody.innerHTML = '<tr><td colspan="7">' + (json && json.message ? json.message : 'Unable to load documents') + '</td></tr>';
                    return;
                }
                var rows = json.data || [];
                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="7" class="muted">No documents stored yet.</td></tr>';
                    return;
                }
                tbody.innerHTML = rows.map(function (row) {
                    var id = row.document_id || row.id || '';
                    return '<tr>' +
                        '<td>' + id + '</td>' +
                        '<td>' + (row.document_type || '') + '</td>' +
                        '<td>' + (row.original_name || row.file_name || '') + '</td>' +
                        '<td>' + (row.source_type || '') + '</td>' +
                        '<td>' + (row.status || '') + '</td>' +
                        '<td>' + (row.created_at || '') + '</td>' +
                        '<td><a class="btn secondary" href="' + base + '/files/preview/' + id + '" target="_blank" rel="noopener">Preview</a> ' +
                        '<a class="btn secondary" href="' + base + '/files/download/' + id + '">Download</a></td>' +
                        '</tr>';
                }).join('');
            });
    }
    var refresh = document.getElementById('procDocsRefresh');
    if (refresh) refresh.addEventListener('click', loadList);
    loadList();
})();
</script>
