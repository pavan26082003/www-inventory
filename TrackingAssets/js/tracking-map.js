(function (window, document) {
  'use strict';

  var COLOR_PLANNED = '#2563eb';
  var COLOR_ACTUAL = '#16a34a';
  var COLOR_RADIUS = '#f59e0b';

  function ensureStyles() {
    if (document.getElementById('erpTrackingMapStyles')) return;
    var style = document.createElement('style');
    style.id = 'erpTrackingMapStyles';
    style.textContent = [
      '.erp-tracking-route-legend{background:var(--ems-surface,#fff);border:1px solid var(--ems-border-card,#dbe3ef);border-radius:8px;box-shadow:var(--ems-shadow-card,0 12px 32px rgba(15,23,42,.12));padding:8px 10px;color:var(--ems-text,#334155);font:12px Outfit,system-ui,sans-serif;line-height:1.55;}',
      '.erp-tracking-route-legend strong{display:block;color:var(--ems-text-deep,#0f172a);font-weight:600;margin-bottom:3px;}',
      '.erp-tracking-route-legend span{display:block;white-space:nowrap;}',
      '.erp-tracking-route-legend i{display:inline-block;width:20px;margin-right:5px;font-style:normal;text-align:center;}',
      '.erp-tracking-debug-pin{border:2px solid #fff;border-radius:999px;box-shadow:0 7px 20px rgba(15,23,42,.24);}',
      '.erp-tracking-checkpoint-tooltip{font:12px Outfit,system-ui,sans-serif;line-height:1.45;}',
      '.erp-tracking-checkpoint-tooltip strong{display:block;font-weight:600;margin-bottom:2px;}'
    ].join('\n');
    document.head.appendChild(style);
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function createRoutePane(map) {
    if (!map || !window.L) return;
    if (!map.getPane || !map.getPane('erpRoutePane')) {
      try {
        map.createPane('erpRoutePane');
        map.getPane('erpRoutePane').style.zIndex = 650;
        map.getPane('erpRoutePane').style.pointerEvents = 'auto';
      } catch (ignore) {}
    }
  }

  function createMap(elementId, options) {
    options = options || {};
    if (!window.L) {
      throw new Error('Leaflet is required for tracking maps.');
    }

    ensureStyles();
    var center = options.center || [17.385044, 78.486671];
    var map = window.L.map(elementId).setView(center, options.zoom || 12);
    createRoutePane(map);

    window.L.tileLayer(options.tileUrl || 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: options.attribution || '&copy; OpenStreetMap contributors'
    }).addTo(map);

    return map;
  }

  function validPoint(point) {
    if (!point) return false;
    var lat = point.lat != null ? point.lat : point.latitude;
    var lng = point.lng != null ? point.lng : point.longitude;
    lat = parseFloat(lat);
    lng = parseFloat(lng);
    return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180 && !(lat === 0 && lng === 0);
  }

  function latLng(point) {
    return [parseFloat(point.lat != null ? point.lat : point.latitude), parseFloat(point.lng != null ? point.lng : point.longitude)];
  }

  function pointsToLatLngs(points) {
    return (points || []).filter(validPoint).map(latLng);
  }

  function popupText(point, fallback) {
    point = point || {};
    var lines = ['<strong>' + escapeHtml(point.label || fallback || 'Location') + '</strong>'];
    if (point.time) lines.push('Time: ' + escapeHtml(point.time));
    if (point.accuracy_meters) lines.push('Accuracy: ' + escapeHtml(point.accuracy_meters) + ' m');
    if (point.address) lines.push(escapeHtml(point.address));
    return lines.join('<br>');
  }

  function formatCheckpointTime(value) {
    var raw = String(value || '').trim();
    if (!raw) return 'Time not recorded';
    var normalized = raw.indexOf('T') >= 0 ? raw : raw.replace(' ', 'T');
    var parsed = new Date(normalized);
    if (!isNaN(parsed.getTime())) {
      return parsed.toLocaleString([], { year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }
    return raw;
  }

  function formatSpeed(value) {
    var speed = parseFloat(value);
    if (!isFinite(speed) || speed < 0) return 'Not captured';
    return Math.round(speed * 3.6) + ' km/h';
  }

  function checkpointTooltip(point, title) {
    point = point || {};
    var accuracy = point.accuracy_meters !== undefined && point.accuracy_meters !== null && point.accuracy_meters !== '' ? Math.round(parseFloat(point.accuracy_meters)) + ' m' : 'Not captured';
    var rows = [
      '<strong>' + escapeHtml(title || point.label || 'GPS checkpoint') + '</strong>',
      'Exact GPS time: ' + escapeHtml(formatCheckpointTime(point.time || point.captured_at_device || point.received_at_server)),
      'Accuracy: ' + escapeHtml(accuracy),
      'Speed: ' + escapeHtml(formatSpeed(point.speed_mps))
    ];
    if (point.app_state) rows.push('App state: ' + escapeHtml(String(point.app_state).replace(/_/g, ' ')));
    return '<div class="erp-tracking-checkpoint-tooltip">' + rows.join('<br>') + '</div>';
  }

  function nearestPoint(map, latlng, points) {
    if (!map || !latlng || !points || !points.length) return null;
    var best = null;
    points.forEach(function (point, index) {
      if (!validPoint(point)) return;
      var p = latLng(point);
      var distance = Infinity;
      try { distance = map.distance(latlng, p); } catch (ignore) {}
      if (!best || distance < best.distance) best = { point: point, index: index, distance: distance, latlng: p };
    });
    return best;
  }

  function fitLayers(map, latLngs) {
    latLngs = (latLngs || []).filter(function (p) {
      return p && isFinite(parseFloat(p[0])) && isFinite(parseFloat(p[1]));
    });
    if (!map || !latLngs.length) return;
    window.setTimeout(function () {
      try {
        if (typeof map.invalidateSize === 'function') map.invalidateSize(true);
        if (latLngs.length === 1) {
          map.setView(latLngs[0], Math.max(map.getZoom() || 13, 15));
          return;
        }
        map.fitBounds(window.L.latLngBounds(latLngs), { padding: [48, 48], maxZoom: 16 });
      } catch (ignore) {}
    }, 80);
  }

  function drawDirectPolyline(map, latLngs, type, meta) {
    if (!map || !window.L || !latLngs || latLngs.length < 2) return [];
    createRoutePane(map);

    var isActual = type === 'actual';
    var color = isActual ? COLOR_ACTUAL : COLOR_PLANNED;
    var dash = isActual ? null : '10 8';
    var layers = [];

    // White shadow first, like the Inventory demo style but more visible on dense OSM maps.
    var shadowOptions = {
      color: '#ffffff',
      weight: isActual ? 9 : 8,
      opacity: 0.95,
      lineCap: 'round',
      lineJoin: 'round',
      interactive: false
    };
    var lineOptions = {
      color: color,
      weight: isActual ? 5 : 5,
      opacity: 0.98,
      lineCap: 'round',
      lineJoin: 'round',
      interactive: true
    };
    if (dash) {
      shadowOptions.dashArray = dash;
      lineOptions.dashArray = dash;
    }
    if (map.getPane && map.getPane('erpRoutePane')) {
      shadowOptions.pane = 'erpRoutePane';
      lineOptions.pane = 'erpRoutePane';
    }

    var shadow = window.L.polyline(latLngs, shadowOptions).addTo(map);
    var line = window.L.polyline(latLngs, lineOptions).addTo(map);
    try { if (shadow.bringToFront) shadow.bringToFront(); } catch (ignore1) {}
    try { if (line.bringToFront) line.bringToFront(); } catch (ignore2) {}
    if (isActual && meta && meta.rawPoints && meta.rawPoints.length) {
      line.on('mousemove click', function (event) {
        var nearest = nearestPoint(map, event.latlng, meta.rawPoints);
        if (!nearest || !nearest.point) return;
        try { line.bindTooltip(checkpointTooltip(nearest.point, nearest.distance <= 35 ? 'Nearest exact GPS checkpoint' : 'Nearest GPS checkpoint'), { sticky: true, direction: 'top' }).openTooltip(event.latlng); } catch (ignore) {}
      });
      line.bindPopup('Actual travelled route. Hover or click the route to inspect nearest GPS time.');
    } else {
      line.bindPopup(isActual ? 'Actual travelled route' : 'Planned source to destination route');
    }
    layers.push(shadow, line);
    return layers;
  }

  function addCircleMarker(map, position, label, color) {
    if (!map || !window.L || !position) return null;
    var marker = window.L.circleMarker(position, {
      radius: 7,
      color: '#ffffff',
      weight: 3,
      fillColor: color || COLOR_PLANNED,
      fillOpacity: 1,
      pane: (map.getPane && map.getPane('erpRoutePane')) ? 'erpRoutePane' : undefined,
      className: 'erp-tracking-debug-pin'
    }).addTo(map).bindPopup(escapeHtml(label || 'Location'));
    try { if (marker.bringToFront) marker.bringToFront(); } catch (ignore) {}
    return marker;
  }

  function addLegend(map) {
    if (!window.L || !map || map._erpTrackingLegend) return null;
    var legend = window.L.control({ position: 'bottomleft' });
    legend.onAdd = function () {
      var div = window.L.DomUtil.create('div', 'erp-tracking-route-legend');
      div.innerHTML = '<strong>Route Legend</strong>' +
        '<span><i style="color:' + COLOR_RADIUS + '">●</i>Destination / radius</span>' +
        '<span><i style="color:' + COLOR_PLANNED + '">○</i>Current/start location</span>' +
        '<span><i style="color:' + COLOR_PLANNED + '">--</i>Planned route</span>' +
        '<span><i style="color:' + COLOR_ACTUAL + '">━</i>Actual travelled route</span>' +
        '<span><i style="color:' + COLOR_ACTUAL + '">··</i>Raw GPS fallback</span>';
      return div;
    };
    legend.addTo(map);
    map._erpTrackingLegend = legend;
    return legend;
  }

  function drawRoute(map, points) {
    var latLngs = pointsToLatLngs(points || []);
    if (!latLngs.length) return null;
    var routeLayers = latLngs.length > 1 ? drawDirectPolyline(map, latLngs, 'actual') : [];
    window.L.marker(latLngs[0]).addTo(map).bindPopup('Start');
    window.L.marker(latLngs[latLngs.length - 1]).addTo(map).bindPopup('Latest');
    fitLayers(map, latLngs);
    return routeLayers.length ? routeLayers[routeLayers.length - 1] : null;
  }

  function addSessionMarker(map, session) {
    if (!session || !session.last_lat || !session.last_lng) return null;
    var marker = window.L.marker([parseFloat(session.last_lat), parseFloat(session.last_lng)]).addTo(map);
    marker.bindPopup([
      '<strong>' + escapeHtml(session.display_name || 'Tracked User') + '</strong>',
      'Status: ' + escapeHtml(session.live_status || session.status || 'unknown'),
      'Last seen: ' + escapeHtml(session.last_seen_at || 'Not available')
    ].join('<br>'));
    return marker;
  }

  function drawPlannedRoute(map, source, destination, options) {
    options = options || {};
    ensureStyles();
    createRoutePane(map);
    var layers = [];
    var allLatLngs = [];

    if (!validPoint(destination)) return { status: 'destination_missing', layers: layers };

    var destLatLng = latLng(destination);
    var destMarker = window.L.marker(destLatLng).addTo(map).bindPopup(popupText(destination, options.destinationLabel || 'Destination'));
    layers.push(destMarker);
    layers.push(addCircleMarker(map, destLatLng, 'Destination', COLOR_RADIUS));
    allLatLngs.push(destLatLng);

    var radius = parseFloat(destination.radius_meters || destination.destination_radius_meters || 0);
    if (isFinite(radius) && radius > 0) {
      layers.push(window.L.circle(destLatLng, {
        radius: radius,
        color: COLOR_RADIUS,
        weight: 2,
        opacity: 0.95,
        fillColor: COLOR_RADIUS,
        fillOpacity: 0.08
      }).addTo(map));
    }

    if (!validPoint(source)) {
      addLegend(map);
      fitLayers(map, allLatLngs);
      return { status: 'waiting_for_gps', layers: layers };
    }

    var sourceLatLng = latLng(source);
    var sourceMarker = window.L.marker(sourceLatLng).addTo(map).bindPopup(popupText(source, options.sourceLabel || 'Current / Start'));
    layers.push(sourceMarker);
    layers.push(addCircleMarker(map, sourceLatLng, 'Current / Start', COLOR_PLANNED));
    allLatLngs.push(sourceLatLng);

    layers = layers.concat(drawDirectPolyline(map, [sourceLatLng, destLatLng], 'planned'));
    addLegend(map);
    if (!options.skipFitBounds) fitLayers(map, allLatLngs);
    return { status: 'planned_route_drawn', layers: layers.filter(Boolean) };
  }

  function drawRouteSummary(map, summary) {
    summary = summary || {};
    ensureStyles();
    createRoutePane(map);
    var layers = [];
    var allLatLngs = [];
    var source = summary.source || null;
    var destination = summary.destination || null;
    var planned = summary.planned_route && Array.isArray(summary.planned_route.points) ? summary.planned_route.points : [];
    var actualDisplayRoute = (summary.actual_route_matched && summary.actual_route_matched.is_road_matched && Array.isArray(summary.actual_route_matched.points) && summary.actual_route_matched.points.length >= 2)
      ? summary.actual_route_matched
      : (summary.actual_route || {});
    var actual = Array.isArray(actualDisplayRoute.points) ? actualDisplayRoute.points : [];

    var destLatLng = null;
    var sourceLatLng = null;

    if (validPoint(destination)) {
      destLatLng = latLng(destination);
      layers.push(window.L.marker(destLatLng).addTo(map).bindPopup(popupText(destination, 'Destination')));
      layers.push(addCircleMarker(map, destLatLng, 'Destination', COLOR_RADIUS));
      allLatLngs.push(destLatLng);
      var radius = parseFloat(destination.radius_meters || 0);
      if (isFinite(radius) && radius > 0) {
        layers.push(window.L.circle(destLatLng, {
          radius: radius,
          color: COLOR_RADIUS,
          weight: 2,
          opacity: 0.95,
          fillColor: COLOR_RADIUS,
          fillOpacity: 0.08
        }).addTo(map));
      }
    }

    if (validPoint(source)) {
      sourceLatLng = latLng(source);
      layers.push(window.L.marker(sourceLatLng).addTo(map).bindPopup(popupText(source, 'Current / Start')));
      layers.push(addCircleMarker(map, sourceLatLng, 'Current / Start', COLOR_PLANNED));
      allLatLngs.push(sourceLatLng);
    }

    var plannedLatLngs = pointsToLatLngs(planned);
    if (plannedLatLngs.length < 2 && sourceLatLng && destLatLng) plannedLatLngs = [sourceLatLng, destLatLng];
    if (plannedLatLngs.length >= 2) {
      layers = layers.concat(drawDirectPolyline(map, plannedLatLngs, 'planned'));
      allLatLngs = allLatLngs.concat(plannedLatLngs);
    }

    var actualLatLngs = pointsToLatLngs(actual);
    if (actualLatLngs.length >= 2) {
      var rawPoints = summary.actual_route && Array.isArray(summary.actual_route.points) ? summary.actual_route.points : actual;
      layers = layers.concat(drawDirectPolyline(map, actualLatLngs, 'actual', { rawPoints: rawPoints }));
      allLatLngs = allLatLngs.concat(actualLatLngs);
      layers.push(addCircleMarker(map, actualLatLngs[0], 'Actual route start', COLOR_ACTUAL));
      layers.push(addCircleMarker(map, actualLatLngs[actualLatLngs.length - 1], 'Latest / stop point', COLOR_ACTUAL));
      var markerStep = rawPoints.length > 180 ? Math.ceil(rawPoints.length / 180) : 1;
      rawPoints.forEach(function (point, index) {
        if (!validPoint(point) || (index !== 0 && index !== rawPoints.length - 1 && index % markerStep !== 0)) return;
        var marker = window.L.circleMarker(latLng(point), {
          radius: index === 0 || index === rawPoints.length - 1 ? 5 : 3.5,
          color: '#ffffff',
          weight: 2,
          fillColor: COLOR_ACTUAL,
          fillOpacity: 0.92,
          interactive: true,
          pane: (map.getPane && map.getPane('erpRoutePane')) ? 'erpRoutePane' : undefined
        }).addTo(map).bindTooltip(checkpointTooltip(point, 'Exact GPS checkpoint'), { direction: 'top', sticky: true }).bindPopup(checkpointTooltip(point, 'Exact GPS checkpoint'));
        layers.push(marker);
      });
    } else if (actualLatLngs.length === 1) {
      layers.push(addCircleMarker(map, actualLatLngs[0], 'Only one GPS point received so far', COLOR_ACTUAL));
      allLatLngs.push(actualLatLngs[0]);
    }

    addLegend(map);
    fitLayers(map, allLatLngs);
    return layers.filter(Boolean);
  }

  window.ERPTrackingMap = {
    createMap: createMap,
    drawRoute: drawRoute,
    addSessionMarker: addSessionMarker,
    drawRouteSummary: drawRouteSummary,
    drawPlannedRoute: drawPlannedRoute
  };
})(window, document);
