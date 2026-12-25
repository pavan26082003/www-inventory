<?php
$page = isset($branch_page) && is_array($branch_page) ? $branch_page : array();
$branches = isset($page['branches']) && is_array($page['branches']) ? $page['branches'] : array();
$unsynced = array();
$blocker = (string) ($page['create_blocker'] ?? '');
$syncUrl = site_url('hrms/admin/settings/branches/sync');
$statusUrl = site_url('hrms/admin/settings/branches/status');
$dataUrl = site_url('hrms/admin/settings/branches/data');
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';

if (!function_exists('hrms_branch_e')) {
    function hrms_branch_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<section class="hbl-page" data-hbl-page
    data-sync-url="<?= hrms_branch_e($syncUrl) ?>"
    data-status-url="<?= hrms_branch_e($statusUrl) ?>"
    data-data-url="<?= hrms_branch_e($dataUrl) ?>"
    data-csrf-name="<?= hrms_branch_e($csrfName) ?>"
    data-csrf-hash="<?= hrms_branch_e($csrfHash) ?>">
    <style>
        .hbl-page {
            width: 100%;
            max-width: 1360px;
            margin: 0 auto;
            padding: clamp(16px, 2vw, 28px);
            color: var(--ems-text);
            font-family: "Outfit", var(--ems-font, system-ui, sans-serif);
            overflow-x: hidden;
        }
        .hbl-page * { box-sizing: border-box; }
        .hbl-head, .hbl-note, .hbl-card {
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .hbl-head {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            flex-wrap: wrap;
            padding: 18px;
            margin-bottom: 14px;
        }
        .hbl-kicker {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 0 8px;
            border-radius: 5px;
            background: var(--ems-primary-soft);
            color: var(--ems-primary);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .hbl-head h1 {
            margin: 8px 0 4px;
            color: var(--ems-text-deep);
            font-size: clamp(22px, 2vw, 28px);
            font-weight: 600;
            letter-spacing: -.03em;
        }
        .hbl-head p, .hbl-note p, .hbl-card p { margin: 0; color: var(--ems-muted); font-size: 13px; line-height: 1.5; }
        .hbl-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .hbl-btn {
            min-height: 36px;
            padding: 0 12px;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-surface);
            color: var(--ems-text);
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }
        .hbl-btn:hover { background: var(--ems-control-hover-bg); }
        .hbl-btn:disabled { opacity: .55; cursor: not-allowed; }
        .hbl-btn.is-primary { background: var(--ems-primary); border-color: transparent; color: var(--ems-surface); }
        .hbl-note, .hbl-card { padding: 16px 18px; margin-bottom: 14px; }
        .hbl-note { background: var(--ems-surface-soft); }
        .hbl-status { min-height: 20px; margin-top: 8px; font-size: 13px; color: var(--ems-muted); }
        .hbl-table-wrap { width: 100%; overflow-x: auto; }
        .hbl-table { width: 100%; border-collapse: collapse; min-width: 760px; }
        .hbl-table th, .hbl-table td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--ems-border-light);
            text-align: left;
            vertical-align: top;
            font-size: 13px;
        }
        .hbl-table th { font-size: 11px; font-weight: 600; color: var(--ems-muted); background: var(--ems-surface-soft); }
        .hbl-table strong { display: block; color: var(--ems-text-deep); font-weight: 600; }
        .hbl-table small { color: var(--ems-muted); }
        .hbl-chip {
            display: inline-flex;
            align-items: center;
            min-height: 22px;
            padding: 0 7px;
            border-radius: 5px;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: 11px;
            font-weight: 600;
        }
        .hbl-chip.is-on { background: var(--ems-green-soft); color: var(--ems-green); }
        .hbl-chip.is-off { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .hbl-empty { padding: 28px 12px; text-align: center; color: var(--ems-muted); }
        .hbl-modal[hidden] { display: none; }
        .hbl-modal {
            position: fixed;
            inset: 0;
            z-index: 40;
            display: grid;
            place-items: center;
            padding: 18px;
            background: var(--ems-backdrop-bg, rgba(0,0,0,.35));
        }
        .hbl-dialog {
            width: min(440px, 100%);
            padding: 18px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .hbl-dialog h2 { margin: 0 0 8px; font-size: 18px; font-weight: 600; color: var(--ems-text-deep); }
        .hbl-dialog-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
        @media (max-width: 720px) {
            .hbl-head { flex-direction: column; }
            .hbl-actions, .hbl-btn { width: 100%; }
            .hbl-btn { justify-content: center; }
        }
    </style>

    <header class="hbl-head">
        <div>
            <span class="hbl-kicker">Settings</span>
            <h1>Branches & Locations</h1>
            <p>Factor owns branch identity. This screen does not create or edit branches.</p>
        </div>
        <div class="hbl-actions">
            <a class="hbl-btn" href="#settings" data-route="settings">Company settings</a>
            <a class="hbl-btn is-primary" href="<?= hrms_branch_e(site_url('control-center/branches')) ?>">Open Factor Control Center</a>
        </div>
    </header>

    <div class="hbl-note">
        <p><?= hrms_branch_e($blocker) ?></p>
        <p class="hbl-status" data-hbl-status role="status"></p>
    </div>

    <section class="hbl-card">
        <div class="hbl-table-wrap">
            <table class="hbl-table">
                <thead>
                    <tr>
                        <th>Branch</th>
                        <th>Code</th>
                        <th>Head Office</th>
                        <th>Status</th>
                        <th>ERP sync</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody data-hbl-body>
                    <?php if (!$branches): ?>
                        <tr><td class="hbl-empty" colspan="7">No HRMS branches yet. Synchronize the ERP Head Office to create the default location.</td></tr>
                    <?php else: foreach ($branches as $branch): ?>
                        <tr>
                            <td><strong><?= hrms_branch_e($branch['branch_name'] ?? '') ?></strong></td>
                            <td><?= hrms_branch_e($branch['branch_code'] ?? '') ?></td>
                            <td><?= !empty($branch['is_head_office']) ? 'Head Office' : '—' ?></td>
                            <td><span class="hbl-chip <?= (($branch['status'] ?? '') === 'active') ? 'is-on' : 'is-off' ?>"><?= hrms_branch_e($branch['status'] ?? '') ?></span></td>
                            <td><?= hrms_branch_e(str_replace('_', ' ', (string) ($branch['sync_state'] ?? ''))) ?></td>
                            <td><?= hrms_branch_e(($branch['location'] ?? '') !== '' ? $branch['location'] : '—') ?></td>
                            <td>
                                <?php if (($branch['status'] ?? '') === 'active'): ?>
                                    <button type="button" class="hbl-btn" data-hbl-status-target="<?= hrms_branch_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['hrms_branch_id'] ?? '')) ?>" data-next-status="inactive">Deactivate</button>
                                <?php else: ?>
                                    <button type="button" class="hbl-btn" data-hbl-status-target="<?= hrms_branch_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['hrms_branch_id'] ?? '')) ?>" data-next-status="active">Activate</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="hbl-card">
        <h2 style="margin:0 0 6px;font-size:16px;font-weight:600;color:var(--ems-text-deep);">ERP branches not yet in HRMS</h2>
        <p>These active ERP branches can be synchronized without replacing branches that already exist.</p>
        <div class="hbl-table-wrap" style="margin-top:12px;">
            <table class="hbl-table">
                <thead><tr><th>ERP branch</th><th>Code</th><th>Head Office</th><th>Location</th></tr></thead>
                <tbody data-hbl-unsynced>
                    <?php if (!$unsynced): ?>
                        <tr><td class="hbl-empty" colspan="4">Every active ERP branch already has an HRMS mapping.</td></tr>
                    <?php else: foreach ($unsynced as $branch): ?>
                        <tr>
                            <td><strong><?= hrms_branch_e($branch['branch_name'] ?? '') ?></strong><small>ERP id <?= hrms_branch_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['erp_branch_id'] ?? '')) ?></small></td>
                            <td><?= hrms_branch_e($branch['branch_code'] ?? '') ?></td>
                            <td><?= !empty($branch['is_head_office']) ? 'Head Office' : '—' ?></td>
                            <td><?= hrms_branch_e(($branch['location'] ?? '') !== '' ? $branch['location'] : '—') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="hbl-modal" data-hbl-modal hidden>
        <div class="hbl-dialog" role="dialog" aria-modal="true" aria-labelledby="hbl-dialog-title">
            <h2 id="hbl-dialog-title" data-hbl-dialog-title>Update branch</h2>
            <p data-hbl-dialog-copy>Active employee assignments block deactivation. The branch record is kept.</p>
            <div class="hbl-dialog-actions">
                <button type="button" class="hbl-btn" data-hbl-cancel>Cancel</button>
                <button type="button" class="hbl-btn is-primary" data-hbl-confirm>Confirm</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var root = document.currentScript ? document.currentScript.closest('[data-hbl-page]') : document.querySelector('[data-hbl-page]');
            if (!root || root.dataset.bound === '1') return;
            root.dataset.bound = '1';
            var statusNode = root.querySelector('[data-hbl-status]');
            var modal = root.querySelector('[data-hbl-modal]');
            var pending = null;
            function say(message) { if (statusNode) statusNode.textContent = message || ''; }
            function tokenBody(extra) {
                var body = new FormData();
                var name = root.dataset.csrfName || '';
                var hash = root.dataset.csrfHash || '';
                if (name && hash) body.append(name, hash);
                Object.keys(extra || {}).forEach(function (key) { body.append(key, extra[key]); });
                return body;
            }
            function post(url, extra) {
                return fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': root.dataset.csrfHash || '' },
                    body: tokenBody(extra)
                }).then(function (res) {
                    return res.json().then(function (json) {
                        if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed.');
                        return json;
                    });
                });
            }
            var syncButton = root.querySelector('[data-hbl-sync]');
            if (syncButton) {
                syncButton.addEventListener('click', function () {
                    syncButton.disabled = true;
                    say('Synchronizing ERP branches…');
                    post(root.dataset.syncUrl, {}).then(function (json) {
                        say(json.message || 'Branches synchronized.');
                        window.location.hash = 'settings-branches';
                        window.location.reload();
                    }).catch(function (error) {
                        say(error.message || 'Synchronization failed.');
                        syncButton.disabled = false;
                    });
                });
            }
            root.addEventListener('click', function (event) {
                var button = event.target.closest('[data-hbl-status-target]');
                if (!button || !modal) return;
                pending = button;
                var next = button.getAttribute('data-next-status');
                root.querySelector('[data-hbl-dialog-title]').textContent = next === 'inactive' ? 'Deactivate branch' : 'Activate branch';
                root.querySelector('[data-hbl-dialog-copy]').textContent = next === 'inactive'
                    ? 'Deactivation is blocked while employees are still assigned here. The branch and its history stay in HRMS.'
                    : 'Activate this HRMS location. ERP branch identity is not changed.';
                modal.hidden = false;
            });
            root.querySelector('[data-hbl-cancel]').addEventListener('click', function () {
                pending = null;
                modal.hidden = true;
            });
            root.querySelector('[data-hbl-confirm]').addEventListener('click', function () {
                if (!pending) return;
                var button = pending;
                var branchId = button.getAttribute('data-hbl-status-target');
                var next = button.getAttribute('data-next-status');
                button.disabled = true;
                modal.hidden = true;
                say('Saving branch status…');
                post(root.dataset.statusUrl, { hrms_branch_id: branchId, status: next }).then(function (json) {
                    say(json.message || 'Branch updated.');
                    window.location.reload();
                }).catch(function (error) {
                    say(error.message || 'The branch status was not changed.');
                    button.disabled = false;
                    pending = null;
                });
            });
        })();
    </script>
</section>
