@php
    $mapEvents = $shipment->trackingEvents
        ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
        ->map(fn ($e) => [
            'lat' => (float) $e->latitude,
            'lng' => (float) $e->longitude,
            'status' => $e->status,
            'time' => $e->event_time?->format('d M Y, H:i'),
            'place' => $e->location->name ?? null,
            'desc' => $e->description,
        ])->values();
@endphp

<div id="{{ $mapId }}" class="w-full rounded-xl z-0 border border-stone-200" style="height:28rem;min-height:28rem"></div>

<style>
    .ct-pin, .ct-dot, .ct-ship { display:flex; align-items:center; justify-content:center; border-radius:50%; box-shadow:0 2px 6px rgba(0,0,0,.35); }
    .ct-pin { width:32px; height:32px; background:#fff; border:2px solid #0b4635; font-size:17px; }
    .ct-dot { width:22px; height:22px; background:#0b4635; color:#fff; font:700 11px/1 sans-serif; border:2px solid #fff; }
    .ct-ship { position:relative; width:36px; height:36px; background:#fff; border:3px solid var(--c, #0b4635); font-size:19px; }
    .ct-pulse { position:absolute; inset:-7px; border-radius:50%; border:2px solid var(--c, #0b4635); animation:ctPulse 1.8s ease-out infinite; }
    @keyframes ctPulse { 0% { transform:scale(.7); opacity:.9; } 100% { transform:scale(1.7); opacity:0; } }
    .ct-flow { animation:ctFlow 1.1s linear infinite; }
    @keyframes ctFlow { to { stroke-dashoffset:-28; } }
    .ct-legend { background:rgba(255,255,255,.94); padding:8px 10px; border-radius:10px; font:12px/1.5 sans-serif; box-shadow:0 1px 6px rgba(0,0,0,.25); }
    .ct-btn { background:#0b4635; color:#fff; padding:7px 12px; border-radius:10px; font:600 12px sans-serif; border:0; cursor:pointer; box-shadow:0 1px 6px rgba(0,0,0,.3); }
    .ct-btn:hover { background:#062c22; }
</style>

<script>
(function () {
    const el = document.getElementById(@json($mapId));
    if (!el || typeof L === 'undefined') return;

    const origin = [{{ (float) $shipment->origin->latitude }}, {{ (float) $shipment->origin->longitude }}];
    const dest = [{{ (float) $shipment->destination->latitude }}, {{ (float) $shipment->destination->longitude }}];
    const originName = @json($shipment->origin->name);
    const destName = @json($shipment->destination->name);
    const events = @json($mapEvents);
    const status = @json($shipment->current_status);
    const delayed = @json((bool) $shipment->is_delayed);
    const color = delayed ? '#e11d48' : '#0b4635';

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const same = (a, b) => Math.abs(a[0] - b[0]) < 1e-4 && Math.abs(a[1] - b[1]) < 1e-4;

    // ---- Peta dasar: jalan (OSM) dan satelit (Esri) ----
    const street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors', maxZoom: 18 });
    const sat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles © Esri', maxZoom: 18 });
    const map = L.map(el, { layers: [street], scrollWheelZoom: false }).setView(origin, 3);
    map.on('click', () => map.scrollWheelZoom.enable());
    L.control.layers({ '🗺️ Peta': street, '🛰️ Satelit': sat }, null, { position: 'topright' }).addTo(map);

    // ---- Garis lengkung (great-circle) seperti jalur pelayaran/penerbangan ----
    const rad = d => d * Math.PI / 180, deg = r => r * 180 / Math.PI;
    function arc(a, b) {
        const p1 = rad(a[0]), l1 = rad(a[1]), p2 = rad(b[0]), l2 = rad(b[1]);
        const d = 2 * Math.asin(Math.sqrt(Math.pow(Math.sin((p2 - p1) / 2), 2) + Math.cos(p1) * Math.cos(p2) * Math.pow(Math.sin((l2 - l1) / 2), 2)));
        if (d < 1e-4) return [a.slice(), b.slice()];
        const n = Math.max(2, Math.ceil(deg(d) / 2.5));
        const pts = [];
        for (let i = 0; i <= n; i++) {
            const f = i / n, A = Math.sin((1 - f) * d) / Math.sin(d), B = Math.sin(f * d) / Math.sin(d);
            const x = A * Math.cos(p1) * Math.cos(l1) + B * Math.cos(p2) * Math.cos(l2);
            const y = A * Math.cos(p1) * Math.sin(l1) + B * Math.cos(p2) * Math.sin(l2);
            const z = A * Math.sin(p1) + B * Math.sin(p2);
            pts.push([deg(Math.atan2(z, Math.sqrt(x * x + y * y))), deg(Math.atan2(y, x))]);
        }
        for (let i = 1; i < pts.length; i++) {
            while (pts[i][1] - pts[i - 1][1] > 180) pts[i][1] -= 360;
            while (pts[i][1] - pts[i - 1][1] < -180) pts[i][1] += 360;
        }
        return pts;
    }
    function path(points) {
        if (points.length < 2) return points.map(p => p.slice());
        let out = [];
        for (let i = 0; i < points.length - 1; i++) {
            const seg = arc(points[i], points[i + 1]);
            if (out.length) {
                const shift = Math.round((out[out.length - 1][1] - seg[0][1]) / 360) * 360;
                seg.forEach(p => p[1] += shift);
                seg.shift();
            }
            out = out.concat(seg);
        }
        return out;
    }

    // ---- Titik pelacakan nyata (urut waktu) ----
    const trail = [origin];
    events.forEach(e => { const p = [e.lat, e.lng]; if (!same(trail[trail.length - 1], p)) trail.push(p); });

    const doneLine = path(trail);
    const last = trail[trail.length - 1];
    let remaining = [];

    if (doneLine.length > 1) {
        L.polyline(doneLine, { color: color, weight: 9, opacity: 0.15 }).addTo(map);
        L.polyline(doneLine, { color: color, weight: 3.5, opacity: 0.95 }).addTo(map);
    }
    if (status !== 'DELIVERED' && !same(last, dest)) {
        remaining = path([last, dest]);
        L.polyline(remaining, { color: color, weight: 2.5, opacity: 0.65, dashArray: '4 10', className: 'ct-flow' }).addTo(map);
    }

    // ---- Kelompokkan event yang berada di lokasi sama ----
    const groups = [];
    events.forEach(e => {
        const p = [e.lat, e.lng], g = groups[groups.length - 1];
        if (g && same(g.pt, p)) g.items.push(e); else groups.push({ pt: p, items: [e] });
    });
    const listHtml = items => items.map(e =>
        '<div style="margin-top:4px"><b>' + esc(e.status) + '</b> • ' + esc(e.time) + '<br><span style="color:#555">' + esc(e.desc) + '</span></div>').join('');

    let originItems = [], destItems = [], num = 0;
    groups.forEach(g => {
        if (same(g.pt, origin)) { originItems = g.items; return; }
        if (same(g.pt, dest)) { destItems = g.items; return; }
        num++;
        const place = g.items[0].place || 'Checkpoint';
        L.marker(g.pt, {
            icon: L.divIcon({ className: '', html: '<div class="ct-dot">' + num + '</div>', iconSize: [22, 22], iconAnchor: [11, 11] })
        }).addTo(map).bindPopup('<b>Checkpoint ' + num + ': ' + esc(place) + '</b>' + listHtml(g.items));
    });

    const pin = (html, pos, popup) => L.marker(pos, {
        icon: L.divIcon({ className: '', html: '<div class="ct-pin">' + html + '</div>', iconSize: [32, 32], iconAnchor: [16, 16] })
    }).addTo(map).bindPopup(popup);

    pin('⚓', origin, '<b>Asal: ' + esc(originName) + '</b>' + listHtml(originItems));
    const destPos = remaining.length ? remaining[remaining.length - 1] : (status === 'DELIVERED' ? doneLine[doneLine.length - 1] : dest);
    pin(status === 'DELIVERED' ? '✅' : '🏁', destPos, '<b>Tujuan: ' + esc(destName) + '</b>' + listHtml(destItems));

    // ---- Posisi terakhir (berdenyut) ----
    if (status !== 'DELIVERED') {
        const icon = status === 'IN_TRANSIT' ? '🚢' : '📦';
        L.marker(last, {
            zIndexOffset: 900,
            icon: L.divIcon({ className: '', html: '<div class="ct-ship" style="--c:' + color + '"><span class="ct-pulse"></span>' + icon + '</div>', iconSize: [36, 36], iconAnchor: [18, 18] })
        }).addTo(map).bindPopup('<b>Posisi terakhir</b><br>' + esc(status) + (delayed ? '<br><span style="color:#e11d48">Terlambat</span>' : ''));
    }

    // ---- Putar ulang perjalanan ----
    if (doneLine.length > 1) {
        const cum = [0];
        for (let i = 1; i < doneLine.length; i++) cum.push(cum[i - 1] + L.latLng(doneLine[i - 1]).distanceTo(L.latLng(doneLine[i])));
        const total = cum[cum.length - 1];
        const posAt = d => {
            let i = 1;
            while (i < cum.length - 1 && cum[i] < d) i++;
            const f = (d - cum[i - 1]) / ((cum[i] - cum[i - 1]) || 1);
            return [doneLine[i - 1][0] + (doneLine[i][0] - doneLine[i - 1][0]) * f, doneLine[i - 1][1] + (doneLine[i][1] - doneLine[i - 1][1]) * f];
        };
        let ghost = null, frame = null;
        const replay = () => {
            if (frame) cancelAnimationFrame(frame);
            if (ghost) map.removeLayer(ghost);
            ghost = L.marker(doneLine[0], {
                zIndexOffset: 1000,
                icon: L.divIcon({ className: '', html: '<div class="ct-ship" style="--c:' + color + '">🚢</div>', iconSize: [36, 36], iconAnchor: [18, 18] })
            }).addTo(map);
            const t0 = performance.now(), dur = 8000;
            const step = now => {
                const f = Math.min(1, (now - t0) / dur);
                ghost.setLatLng(posAt(total * f));
                if (f < 1) frame = requestAnimationFrame(step);
                else setTimeout(() => { if (ghost) { map.removeLayer(ghost); ghost = null; } }, 700);
            };
            frame = requestAnimationFrame(step);
        };
        const Ctl = L.Control.extend({
            options: { position: 'topleft' },
            onAdd: function () {
                const b = L.DomUtil.create('button', 'ct-btn');
                b.type = 'button';
                b.textContent = '▶ Putar ulang perjalanan';
                L.DomEvent.disableClickPropagation(b);
                L.DomEvent.on(b, 'click', replay);
                return b;
            }
        });
        new Ctl().addTo(map);
    }

    // ---- Legenda ----
    const Legend = L.Control.extend({
        options: { position: 'bottomleft' },
        onAdd: function () {
            const d = L.DomUtil.create('div', 'ct-legend');
            d.innerHTML = '⚓ Asal &nbsp; 🏁 Tujuan &nbsp; <b>①</b> Checkpoint &nbsp; 🚢 Posisi terakhir<br>'
                + '<span style="color:' + color + '">━━</span> Sudah ditempuh &nbsp; <span style="color:' + color + '">┅┅</span> Menuju tujuan';
            return d;
        }
    });
    new Legend().addTo(map);

    map.fitBounds(L.latLngBounds(doneLine.concat(remaining, [origin, destPos])), { padding: [50, 50] });
})();
</script>
