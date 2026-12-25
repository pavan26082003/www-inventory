<div class="tracking-page">
    <div class="tracking-shell">
        <header class="tracking-header">
            <div>
                <h1>Tracking Session History</h1>
                <p>Route, proof, events and exceptions for one tracking session.</p>
            </div>
            <div class="tracking-actions">
                <button class="tracking-button" type="button" data-load-route>Load Route</button>
            </div>
        </header>

        <section class="tracking-layout">
            <div class="tracking-panel">
                <h2>Route</h2>
                <div id="trackingSessionMap" class="tracking-map"></div>
            </div>
            <aside class="tracking-panel">
                <h2>Session Details</h2>
                <div class="tracking-list" data-session-details>
                    <div class="tracking-empty">Load route to view details.</div>
                </div>
            </aside>
        </section>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="<?= base_url('TrackingAssets/css/tracking.css') ?>">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= base_url('TrackingAssets/js/tracking-map.js') ?>"></script>
<script>
(function () {
    var sessionId = <?= (int) ($sessionId ?? 0) ?>;
    var map = window.ERPTrackingMap.createMap('trackingSessionMap');
    var details = document.querySelector('[data-session-details]');

    function actorParams() {
        var params = new URLSearchParams(window.location.search);
        return {
            main_user_id: params.get('user_id') || params.get('main_user_id') || '177',
            brand_id: params.get('brand_id') || '1'
        };
    }

    function render(data) {
        window.ERPTrackingMap.drawRoute(map, data.points || []);
        var session = data.session || {};
        details.innerHTML = '';
        var blocks = [
            ['Session', session.session_no || session.id || '-'],
            ['Status', session.live_status || session.status || '-'],
            ['Started', session.started_at || '-'],
            ['Ended', session.ended_at || '-'],
            ['Points', String((data.points || []).length)],
            ['Proofs', String((data.proofs || []).length)],
            ['Events', String((data.events || []).length)],
            ['Exceptions', String((data.exceptions || []).length)]
        ];
        blocks.forEach(function (block) {
            var item = document.createElement('div');
            item.className = 'tracking-list-item';
            item.innerHTML = '<strong>' + block[0] + '</strong><p class="tracking-muted">' + block[1] + '</p>';
            details.appendChild(item);
        });
    }

    function load() {
        var params = new URLSearchParams(actorParams());
        fetch('<?= base_url('API/V1/Tracking/map.php?action=route') ?>&session_id=' + sessionId + '&' + params.toString())
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (result && result.success) {
                    render(result.data || {});
                }
            });
    }

    document.querySelector('[data-load-route]').addEventListener('click', load);
    if (sessionId) {
        load();
    }
})();
</script>
