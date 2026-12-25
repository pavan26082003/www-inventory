<div class="tracking-page">
    <div class="tracking-shell">
        <header class="tracking-header">
            <div>
                <h1>Tracking Demo</h1>
                <p>Use this page to test the reusable ERP tracking engine before connecting HRMS or Inventory pages.</p>
            </div>
            <div class="tracking-actions">
                <button class="tracking-button primary" type="button" data-tracking-start>Start Tracking</button>
                <button class="tracking-button danger" type="button" data-tracking-stop>Stop Tracking</button>
                <button class="tracking-button" type="button" data-tracking-flush>Sync Offline Queue</button>
            </div>
        </header>

        <section class="tracking-grid">
            <article class="tracking-card">
                <span class="tracking-muted">Session</span>
                <strong class="tracking-kpi" data-tracking-session>Not started</strong>
            </article>
            <article class="tracking-card">
                <span class="tracking-muted">Status</span>
                <strong class="tracking-kpi" data-tracking-status>Idle</strong>
            </article>
            <article class="tracking-card">
                <span class="tracking-muted">Last Location</span>
                <strong class="tracking-kpi" data-tracking-location>--</strong>
            </article>
            <article class="tracking-card">
                <span class="tracking-muted">Offline Queue</span>
                <strong class="tracking-kpi" data-tracking-queue>0</strong>
            </article>
        </section>

        <section class="tracking-layout">
            <div class="tracking-panel">
                <h2>Demo Session Payload</h2>
                <p>For HRMS or Inventory pages, these values will come from the module's task/work record.</p>
                <div class="tracking-form-grid">
                    <div class="tracking-field">
                        <label>Source Module</label>
                        <input type="text" data-field="source_module" value="demo">
                    </div>
                    <div class="tracking-field">
                        <label>Purpose</label>
                        <input type="text" data-field="purpose" value="demo_tracking">
                    </div>
                    <div class="tracking-field">
                        <label>Reference Type</label>
                        <input type="text" data-field="reference_type" value="demo_task">
                    </div>
                    <div class="tracking-field">
                        <label>Reference ID</label>
                        <input type="text" data-field="reference_id" value="DEMO-001">
                    </div>
                    <div class="tracking-field">
                        <label>Main User ID</label>
                        <input type="number" data-field="main_user_id" value="177">
                    </div>
                    <div class="tracking-field">
                        <label>Brand ID</label>
                        <input type="number" data-field="brand_id" value="1">
                    </div>
                    <div class="tracking-field">
                        <label>Destination Latitude</label>
                        <input type="text" data-field="destination_lat" value="17.4312283">
                    </div>
                    <div class="tracking-field">
                        <label>Destination Longitude</label>
                        <input type="text" data-field="destination_lng" value="78.5440936">
                    </div>
                    <div class="tracking-field">
                        <label>Destination Radius Meters</label>
                        <input type="number" data-field="destination_radius_meters" value="100">
                    </div>
                    <div class="tracking-field">
                        <label>Display Name</label>
                        <input type="text" data-field="display_name" value="Demo Tracker User">
                    </div>
                </div>
                <div class="tracking-log" data-tracking-log>Ready.</div>
            </div>

            <div class="tracking-panel">
                <h2>Proof Upload</h2>
                <p>Uploads proof with current session and optional GPS metadata.</p>
                <div class="tracking-field">
                    <label>Proof File</label>
                    <input type="file" data-proof-file accept="image/*,.pdf">
                </div>
                <div class="tracking-field">
                    <label>Proof Type</label>
                    <select data-proof-type>
                        <option value="site_photo">Site Photo</option>
                        <option value="selfie">Selfie</option>
                        <option value="delivery_photo">Delivery Photo</option>
                        <option value="completion_photo">Completion Photo</option>
                    </select>
                </div>
                <div class="tracking-actions">
                    <button class="tracking-button" type="button" data-proof-upload>Upload Proof</button>
                </div>
                <div class="tracking-empty">The uploaded proof will be stored in the tracking module. The consuming business module decides whether it is accepted.</div>
            </div>
        </section>
    </div>
</div>

<link rel="stylesheet" href="<?= base_url('TrackingAssets/css/tracking.css') ?>">
<script src="<?= base_url('TrackingAssets/js/tracking-offline-queue.js') ?>"></script>
<script src="<?= base_url('TrackingAssets/js/tracking-client.js') ?>"></script>
<script src="<?= base_url('TrackingAssets/js/tracking-proof.js') ?>"></script>
<script>
(function () {
    var logEl = document.querySelector('[data-tracking-log]');
    var sessionEl = document.querySelector('[data-tracking-session]');
    var statusEl = document.querySelector('[data-tracking-status]');
    var locationEl = document.querySelector('[data-tracking-location]');
    var queueEl = document.querySelector('[data-tracking-queue]');
    var lastLocation = null;

    function log(message) {
        logEl.textContent = '[' + new Date().toLocaleTimeString() + '] ' + message + '\n' + logEl.textContent;
        queueEl.textContent = window.ERPTrackingQueue ? window.ERPTrackingQueue.count() : '0';
    }

    function payloadFromFields() {
        var payload = {};
        document.querySelectorAll('[data-field]').forEach(function (input) {
            payload[input.getAttribute('data-field')] = input.value;
        });
        return payload;
    }

    var client = window.ERPTrackingClient.create({
        actor: payloadFromFields(),
        startEndpoint: '<?= base_url('API/V1/Tracking/sessions.php?action=start') ?>',
        stopEndpoint: '<?= base_url('API/V1/Tracking/sessions.php?action=stop') ?>',
        locationEndpoint: '<?= base_url('API/V1/Tracking/location.php') ?>',
        batchEndpoint: '<?= base_url('API/V1/Tracking/location.php?action=batch') ?>',
        heartbeatEndpoint: '<?= base_url('API/V1/Tracking/heartbeat.php') ?>',
        onLog: log,
        onStatus: function (status) {
            statusEl.textContent = status;
            if (client.state.sessionId) {
                sessionEl.textContent = String(client.state.sessionId);
            }
        },
        onLocation: function (point) {
            lastLocation = point;
            locationEl.textContent = Number(point.latitude).toFixed(5) + ', ' + Number(point.longitude).toFixed(5);
        }
    });

    document.querySelector('[data-tracking-start]').addEventListener('click', function () {
        client.state.actor = payloadFromFields();
        client.startSession(payloadFromFields()).catch(function (error) {
            log(error.message);
        });
    });

    document.querySelector('[data-tracking-stop]').addEventListener('click', function () {
        client.stopSession(lastLocation || {}).catch(function (error) {
            log(error.message);
        });
    });

    document.querySelector('[data-tracking-flush]').addEventListener('click', function () {
        client.flushQueue();
    });

    document.querySelector('[data-proof-upload]').addEventListener('click', function () {
        var fileInput = document.querySelector('[data-proof-file]');
        var file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
        if (!file || !client.state.sessionId) {
            log('Start a session and choose a proof file first.');
            return;
        }
        var payload = Object.assign({}, client.state.actor, lastLocation || {}, {
            session_id: client.state.sessionId,
            proof_type: document.querySelector('[data-proof-type]').value
        });
        window.ERPTrackingProof.upload({ file: file, payload: payload, csrf: { name: <?= json_encode(function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token') ?>, hash: <?= json_encode(function_exists('csrf_hash') ? (string) csrf_hash() : '') ?>, header: 'X-CSRF-TOKEN' }, endpoint: '<?= base_url('API/V1/Tracking/proof.php?action=upload') ?>' }).then(function (result) {
            log(result.message || 'Proof upload completed.');
        }).catch(function (error) {
            log(error.message);
        });
    });
})();
</script>
