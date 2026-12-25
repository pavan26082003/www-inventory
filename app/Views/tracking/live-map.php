<div class="tracking-page">
    <div class="tracking-shell">
        <header class="tracking-header">
            <div>
                <h1>ERP Tracking Live Map</h1>
                <p>Common live map for active tracking sessions. Module-specific pages can build their own UI using the same API.</p>
            </div>
            <div class="tracking-actions">
                <button class="tracking-button" type="button" data-refresh-live>Reload</button>
            </div>
        </header>

        <section class="tracking-layout">
            <div class="tracking-panel">
                <h2>Live Map</h2>
                <div id="trackingLiveMap" class="tracking-map"></div>
            </div>
            <aside class="tracking-panel">
                <h2>Active Sessions</h2>
                <div class="tracking-list" data-live-list>
                    <div class="tracking-empty">No active tracking sessions loaded yet.</div>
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
    var map = window.ERPTrackingMap.createMap('trackingLiveMap');
    var list = document.querySelector('[data-live-list]');
    var markers = [];

    function actorParams() {
        var params = new URLSearchParams(window.location.search);
        return {
            main_user_id: params.get('user_id') || params.get('main_user_id') || '177',
            brand_id: params.get('brand_id') || '1',
            source_module: params.get('source_module') || ''
        };
    }

    function clearMarkers() {
        markers.forEach(function (marker) { map.removeLayer(marker); });
        markers = [];
    }

    function renderSessions(sessions) {
        clearMarkers();
        list.innerHTML = '';
        if (!sessions.length) {
            list.innerHTML = '<div class="tracking-empty">No active tracking sessions found.</div>';
            return;
        }
        sessions.forEach(function (session) {
            var marker = window.ERPTrackingMap.addSessionMarker(map, session);
            if (marker) {
                markers.push(marker);
            }
            var item = document.createElement('div');
            item.className = 'tracking-list-item';
            item.innerHTML = '<strong>' + (session.display_name || 'Tracked User') + '</strong>' +
                '<span class="tracking-chip ' + (session.live_status || session.status || '') + '">' + (session.live_status || session.status || 'unknown') + '</span>' +
                '<p class="tracking-muted">Session ' + session.id + ' · ' + (session.source_module || '-') + ' · ' + (session.last_seen_at || 'No sync') + '</p>';
            list.appendChild(item);
        });
    }

    function refresh() {
        var params = new URLSearchParams(actorParams());
        fetch('<?= base_url('API/V1/Tracking/map.php?action=live') ?>&' + params.toString())
            .then(function (response) { return response.json(); })
            .then(function (result) {
                renderSessions((result.data && result.data.sessions) || []);
            });
    }

    document.querySelector('[data-refresh-live]').addEventListener('click', refresh);
    refresh();
    window.setInterval(refresh, 30000);
})();
</script>
