<?php /* Plan de rues OpenStreetMap + limites des 24 gouvernorats (github.com/mtimet/tnacmaps) */ ?>
<link rel="stylesheet" href="assets/leaflet/leaflet.css">
<style>.tn{position:relative;isolation:isolate}#tn-map{scroll-margin-top:90px;height:640px;max-height:75vh;border-radius:10px}.tn-pin{background:#12786D;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 1px 6px #0006}.tn .leaflet-popup-content p{margin:0 0 4px}.tn .leaflet-popup-content a.btn-primary{color:#fff}</style>
<div class="tn"><div id="tn-map"></div><p class="muted" id="tn-hint" aria-live="polite"></p></div>
<script src="assets/leaflet/leaflet.js"></script>
<script>
var TN = (function () {
    var geo = <?= json_encode(GrvController::governorates(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    var api = { names: Object.keys(geo).sort(function (a, b) { return a.localeCompare(b, 'fr'); }), onGov: null, onPoint: null, onMark: null, strong: false };
    var map = L.map('tn-map'), shapes = {}, selected = '', hint = document.getElementById('tn-hint');
    var tiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, referrerPolicy: 'strict-origin-when-cross-origin', attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(map);
    tiles.on('tileerror', function () { hint.textContent = 'Fond de carte indisponible : vérifiez la connexion Internet.'; });
    var all = L.featureGroup().addTo(map), marks = L.layerGroup().addTo(map);
    function style() {
        var far = map.getZoom() < 11;
        for (var n in shapes) shapes[n].setStyle({ color: n === selected ? '#12786D' : '#0B3C49', weight: n === selected ? 3 : 1, fillOpacity: (n === selected && api.strong) ? 0.25 : (far ? (n === selected ? 0.25 : 0.05) : 0) });
    }
    Object.keys(geo).forEach(function (name) {
        shapes[name] = L.polygon(geo[name].map(function (ring) { return [ring.map(function (c) { return [c[1], c[0]]; })]; })).addTo(all);
        shapes[name].on('click', function () { if (!api.onPoint && map.getZoom() < 11 && api.onGov) api.onGov(name); });
    });
    // Admin : un clic n'est enregistré qu'au niveau des rues
    map.on('click', function (e) {
        if (!api.onPoint) return;
        if (map.getZoom() < 16) { map.setView(e.latlng, Math.min(map.getZoom() + 4, 17)); return; }
        var gov = api.names.filter(function (n) { return shapes[n].getBounds().contains(e.latlng); });
        api.onPoint(e.latlng.lat, e.latlng.lng, gov.length === 1 ? gov[0] : '');
    });
    map.on('zoomend', function () {
        style();
        if (api.onPoint) hint.textContent = map.getZoom() < 16 ? 'Cliquez pour zoomer jusqu’aux rues.' : 'Cliquez sur le cabinet, puis déplacez le repère si nécessaire.';
    });
    function located(l) { return l.latitude !== null && l.longitude !== null; }
    api.select = function (name) {
        api.close(); selected = name;
        map.fitBounds((shapes[name] || all).getBounds(), { animate: false });
        style();
    };
    api.focus = function (l) { map.invalidateSize(); map.setView([l.latitude, l.longitude], 17, { animate: false }); };
    api.fit = function (list) {
        var pts = list.filter(located).map(function (l) { return [l.latitude, l.longitude]; });
        if (pts.length) map.fitBounds(pts, { maxZoom: 17, padding: [30, 30], animate: false });
    };
    api.markers = function (list, activeId) {
        marks.clearLayers();
        list.filter(located).forEach(function (l) {
            var at = [l.latitude, l.longitude];
            if (l.id === 'new') {
                var pin = L.marker(at, { draggable: true, zIndexOffset: 1000, title: 'Position du cabinet', icon: L.divIcon({ className: 'tn-pin', iconSize: [24, 24], iconAnchor: [12, 29] }) }).addTo(marks);
                pin.on('dragend', function () { var p = pin.getLatLng(); api.onPoint(p.lat, p.lng, ''); });
                return;
            }
            var c = L.circleMarker(at, { radius: 9, color: '#fff', weight: 2, fillOpacity: 1, fillColor: String(l.id) === String(activeId) ? '#12786D' : '#EF4444', bubblingMouseEvents: false }).addTo(marks);
            c.on('click', function () { if (api.onMark) api.onMark(l); });
        });
    };
    api.near = function (a, b) { return located(a) && located(b) && map.latLngToLayerPoint([a.latitude, a.longitude]).distanceTo(map.latLngToLayerPoint([b.latitude, b.longitude])) < 18; };
    api.popup = function (l, node) { L.popup({ maxHeight: 300 }).setLatLng([l.latitude, l.longitude]).setContent(node).openOn(map); };
    api.close = function () { map.closePopup(); };
    api.select('');
    return api;
})();
</script>
