<x-app-layout>
    <div class="space-y-6">
        <!-- Hero Banner Hijau Tua -->
        <div class="bg-gradient-to-r from-[#062c22] via-[#0b4635] to-[#115e48] rounded-2xl p-6 md:p-8 text-white shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-emerald-200 text-xs font-semibold mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Sistem Visibilitas Rantai Pasok Global
                </span>
                <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight">Dashboard Operasional CargoTrace</h1>
                <p class="text-sm text-emerald-100/80 mt-1">Pantau pergerakan armada, estimasi tiba (ETA), insiden pengiriman, dan berita logistik terkini.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('shipments.index') }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-emerald-950 font-bold text-sm transition shadow">
                    + Kelola Pengiriman
                </a>
                <a href="{{ route('tracking.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-semibold text-sm border border-white/20 transition">
                    📍 Lacak & Cuaca
                </a>
            </div>
        </div>

        <!-- 5 Kartu KPI -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Pengiriman</div>
                <div class="mt-2 text-3xl font-extrabold text-gray-900">{{ $totalShipments }}</div>
                <div class="mt-1 text-xs text-emerald-700 font-medium">Semua rute aktif</div>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="text-xs font-bold uppercase tracking-wider text-teal-600">Dalam Perjalanan</div>
                <div class="mt-2 text-3xl font-extrabold text-teal-700">{{ $inTransitCount }}</div>
                <div class="mt-1 text-xs text-gray-500">Status IN_TRANSIT</div>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="text-xs font-bold uppercase tracking-wider text-emerald-600">Terkirim</div>
                <div class="mt-2 text-3xl font-extrabold text-emerald-700">{{ $deliveredCount }}</div>
                <div class="mt-1 text-xs text-gray-500">Selesai tepat tujuan</div>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-600">Terlambat</div>
                <div class="mt-2 text-3xl font-extrabold text-amber-600">{{ $delayedCount }}</div>
                <div class="mt-1 text-xs text-gray-500">Melewati jadwal ETA</div>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80 col-span-2 lg:col-span-1">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-600">Pengecualian Aktif</div>
                <div class="mt-2 text-3xl font-extrabold text-rose-600">{{ $openExceptionsCount }}</div>
                <div class="mt-1 text-xs text-gray-500">Butuh penanganan</div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-stone-200/80"><span class="text-xs font-bold uppercase text-amber-600">Delay Rate</span> <span class="ml-2 text-xl font-extrabold">{{ $delayRate }}%</span></div>
            <div class="bg-white p-4 rounded-2xl border border-stone-200/80"><span class="text-xs font-bold uppercase text-rose-600">Exception Rate</span> <span class="ml-2 text-xl font-extrabold">{{ $exceptionRate }}%</span></div>
        </div>

        <!-- Kurs Mata Uang (data nyata) -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="text-base font-bold text-gray-900">💱 Kurs Mata Uang terhadap Rupiah</h3>
                <span class="text-[11px] {{ !empty($exchangeRates['offline']) ? 'text-rose-600 font-semibold' : 'text-gray-500' }}">
                    Update: {{ $exchangeRates['updated_at'] }} • Sumber: {{ $exchangeRates['source'] ?? '-' }}
                </span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                @foreach(['USD', 'EUR', 'SGD', 'CNY', 'JPY', 'AUD'] as $code)
                    @if(isset($exchangeRates['rates_to_idr'][$code]))
                        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200">
                            <div class="text-[11px] font-bold text-emerald-800">1 {{ $code }}</div>
                            <div class="text-sm font-extrabold text-gray-900">Rp {{ number_format($exchangeRates['rates_to_idr'][$code], 2, ',', '.') }}</div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- Peta Persebaran Pengiriman Global -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80" x-data="{ filterStatus: 'ALL' }">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">🗺️ Peta Persebaran Pengiriman Global</h2>
                    <p class="text-xs text-gray-500">Posisi terakhir kapal dan jalur pelayaran dari titik pelacakan. <b id="mapCount">0</b> pengiriman ditampilkan. 🚢 = posisi terakhir (lingkaran merah = terlambat).</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <button @click="filterStatus = 'ALL'; renderGlobalMap('ALL')"
                        :class="filterStatus === 'ALL' ? 'bg-[#0b4635] text-white' : 'bg-stone-100 text-gray-700'"
                        class="px-3 py-1.5 rounded-lg font-semibold transition">Semua Rute</button>
                    <button @click="filterStatus = 'IN_TRANSIT'; renderGlobalMap('IN_TRANSIT')"
                        :class="filterStatus === 'IN_TRANSIT' ? 'bg-[#0b4635] text-white' : 'bg-stone-100 text-gray-700'"
                        class="px-3 py-1.5 rounded-lg font-semibold transition">In Transit</button>
                    <button @click="filterStatus = 'DELAYED'; renderGlobalMap('DELAYED')"
                        :class="filterStatus === 'DELAYED' ? 'bg-rose-600 text-white' : 'bg-stone-100 text-gray-700'"
                        class="px-3 py-1.5 rounded-lg font-semibold transition">Terlambat</button>
                </div>
            </div>
            <div id="globalMap" class="w-full rounded-xl border border-stone-200 z-0" style="height:34rem;min-height:34rem"></div>
        </div>

        <!-- Grafik Operasional (Chart.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                <h3 class="text-base font-bold text-gray-900 mb-4">Distribusi Status Pengiriman</h3>
                <div class="h-64">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                <h3 class="text-base font-bold text-gray-900 mb-4">Kategori Pengecualian & Kendala</h3>
                <div class="h-64">
                    <canvas id="exceptionChart"></canvas>
                </div>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80 lg:col-span-2">
                <h3 class="text-base font-bold text-gray-900 mb-4">Shipment per Carrier</h3>
                <div class="h-64"><canvas id="carrierChart"></canvas></div>
            </div>
        </div>

        <!-- Pengecualian Terbaru & Berita Logistik -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Pengecualian Terbaru -->
            <div class="lg:col-span-5 bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-900">⚠️ Pengecualian Terbaru</h3>
                    <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat Semua →</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentExceptions as $ex)
                        <div class="p-3.5 rounded-xl bg-stone-50 border border-stone-200/80">
                            <div class="flex items-center justify-between">
                                <a href="{{ route('shipments.show', $ex->shipment) }}" class="font-bold text-sm text-emerald-800 hover:underline">
                                    {{ $ex->shipment->shipment_number }}
                                </a>
                                <span class="px-2 py-0.5 text-[11px] font-bold rounded-full {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $ex->status }}
                                </span>
                            </div>
                            <div class="text-xs font-semibold text-gray-700 mt-1">{{ str_replace('_', ' ', $ex->exception_type) }}</div>
                            <p class="text-xs text-gray-500 mt-1">{{ $ex->description }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Tidak ada pengecualian aktif.</p>
                    @endforelse
                </div>
            </div>

            <!-- Berita Logistik & Transportasi -->
            <div class="lg:col-span-7 bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80" x-data="newsBox()">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                    <h3 class="text-base font-bold text-gray-900">📰 Berita Logistik & Ekonomi Global</h3>
                    <div class="flex flex-wrap gap-1.5 text-[11px]" x-show="results === null">
                        @foreach(['Semua', 'Logistik', 'Transportasi', 'Ekonomi', 'Dunia'] as $cat)
                            <button @click="activeCat = '{{ $cat }}'"
                                :class="activeCat === '{{ $cat }}' ? 'bg-[#0b4635] text-white' : 'bg-stone-100 text-gray-600'"
                                class="px-2.5 py-1 rounded-lg font-semibold transition">{{ $cat }}</button>
                        @endforeach
                    </div>
                </div>
                <form x-on:submit.prevent="search()" class="flex gap-2 mb-3">
                    <input type="search" x-model="q" maxlength="80" autocomplete="off"
                        placeholder="Cari berita: pelabuhan, tarif kontainer, Suez, ekspor..."
                        class="flex-1 min-w-0 rounded-xl border-gray-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
                    <button type="submit" x-bind:disabled="loading"
                        class="px-4 py-2 rounded-xl bg-[#0b4635] text-white text-sm font-semibold hover:bg-[#062c22] disabled:opacity-60 whitespace-nowrap">
                        <span x-show="!loading">🔍 Cari</span>
                        <span x-show="loading">Mencari...</span>
                    </button>
                    <button type="button" x-show="results !== null" x-on:click="clear()"
                        class="px-3 py-2 rounded-xl bg-stone-100 text-gray-700 text-sm font-semibold whitespace-nowrap">Hapus</button>
                </form>
                <div x-show="error" x-text="error" class="mb-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700"></div>
                <div x-show="results !== null" x-text="statusText" class="mb-3 text-xs text-gray-500"></div>
                @if(!empty($news[0]['offline']))
                    <div class="mb-3 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                        Tidak dapat mengambil berita terbaru (offline). Menampilkan contoh berita.
                    </div>
                @endif
                @php $newsIcons = ['Logistik' => '🚛', 'Transportasi' => '🚢', 'Ekonomi' => '📈', 'Dunia' => '🌍']; @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-show="results === null" style="max-height:54rem;overflow-y:auto;padding-right:4px">
                    @foreach($news as $item)
                        <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                            x-show="activeCat === 'Semua' || activeCat === '{{ $item['category'] }}'"
                            class="flex flex-col rounded-2xl overflow-hidden border border-stone-200/80 bg-white hover:shadow-lg hover:border-emerald-300 transition">
                            <div style="position:relative;height:150px;background:linear-gradient(135deg,#0b4635,#14b8a6);overflow:hidden">
                                <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:44px;opacity:.9">{{ $newsIcons[$item['category']] ?? '📰' }}</div>
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="" loading="lazy" referrerpolicy="no-referrer"
                                        style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"
                                        onerror="this.style.display='none'">
                                @endif
                                <span style="position:absolute;left:10px;top:10px;z-index:2;background:rgba(6,44,34,.85);color:#d1fae5;font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px">{{ $item['category'] }}</span>
                            </div>
                            <div class="p-4 flex flex-col flex-1">
                                <div class="text-[11px] text-gray-500 mb-1.5">
                                    <b class="text-emerald-800">{{ $item['source'] }}</b>@if(!empty($item['time'])) • {{ $item['time'] }}@endif
                                </div>
                                <h4 class="font-bold text-sm text-gray-900 leading-snug" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">{{ $item['title'] }}</h4>
                                @if(!empty($item['summary']))
                                    <p class="text-xs text-gray-600 mt-1.5" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ $item['summary'] }}</p>
                                @endif
                                @if(!empty($item['url']))
                                    <span class="mt-auto pt-3 text-[11px] font-bold text-emerald-700">Baca selengkapnya ↗</span>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>

                <!-- Hasil pencarian -->
                <div x-show="results !== null" class="grid grid-cols-1 sm:grid-cols-2 gap-4" style="max-height:54rem;overflow-y:auto;padding-right:4px">
                    <template x-for="n in (results || [])" x-bind:key="n.url">
                        <a x-bind:href="n.url" target="_blank" rel="noopener noreferrer"
                            class="flex flex-col rounded-2xl overflow-hidden border border-stone-200/80 bg-white hover:shadow-lg hover:border-emerald-300 transition">
                            <div style="position:relative;height:150px;background:linear-gradient(135deg,#0b4635,#14b8a6);overflow:hidden">
                                <div style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:44px;opacity:.9">📰</div>
                                <img x-show="n.image" x-bind:src="n.image" alt="" loading="lazy" referrerpolicy="no-referrer"
                                    style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover"
                                    x-on:error="$el.style.display='none'">
                                <span x-text="n.category" style="position:absolute;left:10px;top:10px;z-index:2;background:rgba(6,44,34,.85);color:#d1fae5;font-size:10px;font-weight:700;padding:3px 8px;border-radius:999px"></span>
                            </div>
                            <div class="p-4 flex flex-col flex-1">
                                <div class="text-[11px] text-gray-500 mb-1.5">
                                    <b class="text-emerald-800" x-text="n.source"></b>
                                    <span x-show="n.time" x-text="' • ' + n.time"></span>
                                </div>
                                <h4 class="font-bold text-sm text-gray-900 leading-snug" x-text="n.title" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden"></h4>
                                <p x-show="n.summary" x-text="n.summary" class="text-xs text-gray-600 mt-1.5" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"></p>
                                <span class="mt-auto pt-3 text-[11px] font-bold text-emerald-700">Baca selengkapnya ↗</span>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <script>
        function newsBox() {
            return {
                activeCat: 'Semua', q: '', loading: false, results: null, error: '', lastQuery: '',
                get statusText() {
                    if (this.results === null) return '';
                    return this.results.length
                        ? this.results.length + ' hasil untuk "' + this.lastQuery + '"'
                        : 'Tidak ada berita untuk "' + this.lastQuery + '". Coba kata kunci lain.';
                },
                async search() {
                    const term = this.q.trim();
                    if (term.length < 2) { this.error = 'Ketik minimal 2 karakter.'; return; }
                    this.error = '';
                    this.loading = true;
                    try {
                        const res = await fetch('{{ route('news.search') }}?q=' + encodeURIComponent(term), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        });
                        if (res.status === 429) throw new Error('Terlalu banyak pencarian. Coba lagi sebentar lagi.');
                        if (!res.ok) throw new Error('Pencarian gagal. Periksa koneksi internet.');
                        const data = await res.json();
                        this.results = data.items;
                        this.lastQuery = term;
                    } catch (e) {
                        this.error = e.message || 'Pencarian gagal.';
                    } finally {
                        this.loading = false;
                    }
                },
                clear() { this.q = ''; this.results = null; this.error = ''; }
            };
        }
    </script>

    <script>
        // 1. Peta Global Leaflet.js
        const locationsData = @json($locations);
        const shipmentsData = @json($allShipments);
        const globalMap = L.map('globalMap').setView([15, 55], 2);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(globalMap);

        let routeLayerGroup = L.layerGroup().addTo(globalMap);

        // Marker semua lokasi fasilitas
        locationsData.forEach(loc => {
            L.circleMarker([loc.latitude, loc.longitude], {
                radius: 6,
                color: '#062c22',
                fillColor: '#10b981',
                fillOpacity: 0.9,
                weight: 2
            }).addTo(globalMap).bindPopup(`<b>${loc.name}</b><br><small>${loc.type}</small>`);
        });

        const statusLabel = { CREATED: 'Dibuat', BOOKED: 'Dipesan', PICKED_UP: 'Diambil', IN_TRANSIT: 'Dalam perjalanan', DELIVERED: 'Terkirim' };
        const shipIcon = (delayed) => L.divIcon({
            className: '',
            html: `<div style="font-size:22px;filter:drop-shadow(0 2px 3px rgba(0,0,0,.45));${delayed ? 'outline:2px solid #e11d48;border-radius:50%;background:#fff1f2;' : ''}">🚢</div>`,
            iconSize: [26, 26], iconAnchor: [13, 13]
        });

        function renderGlobalMap(filter) {
            routeLayerGroup.clearLayers();
            let shown = 0;
            shipmentsData.forEach(sh => {
                if (filter === 'IN_TRANSIT' && sh.current_status !== 'IN_TRANSIT') return;
                if (filter === 'DELAYED' && !sh.is_delayed) return;
                if (!sh.origin || !sh.destination) return;
                shown++;

                const origin = [parseFloat(sh.origin.latitude), parseFloat(sh.origin.longitude)];
                const dest = [parseFloat(sh.destination.latitude), parseFloat(sh.destination.longitude)];
                const events = (sh.tracking_events || [])
                    .filter(e => e.latitude !== null && e.longitude !== null)
                    .map(e => [parseFloat(e.latitude), parseFloat(e.longitude)]);

                const color = sh.is_delayed ? '#e11d48' : '#0b4635';
                const delivered = sh.current_status === 'DELIVERED';
                const info = `<b>${sh.shipment_number}</b><br>${sh.origin.name} → ${sh.destination.name}<br>`
                    + `Status: <b>${statusLabel[sh.current_status] || sh.current_status}</b>`
                    + (sh.is_delayed ? `<br><span style="color:#e11d48">Terlambat (${sh.delay_severity})</span>` : '')
                    + `<br><a href="/shipments/${sh.id}" style="color:#0b4635;font-weight:bold">Lihat detail →</a>`;

                // Jalur yang sudah ditempuh (garis solid) lewat titik pelacakan nyata
                const travelled = events.length ? events : [origin];
                if (travelled.length > 1) {
                    L.polyline(travelled, { color, weight: 3, opacity: .9 }).addTo(routeLayerGroup).bindPopup(info);
                }

                // Sisa jalur ke tujuan (putus-putus)
                if (!delivered) {
                    const last = travelled[travelled.length - 1];
                    L.polyline([last, dest], { color, weight: 2, dashArray: '6, 8', opacity: .6 }).addTo(routeLayerGroup).bindPopup(info);
                }

                // Posisi terakhir kapal
                const current = travelled[travelled.length - 1];
                if (sh.current_status === 'IN_TRANSIT') {
                    L.marker(current, { icon: shipIcon(sh.is_delayed) }).addTo(routeLayerGroup).bindPopup(info);
                }
            });
            document.getElementById('mapCount').textContent = shown;
        }
        renderGlobalMap('ALL');

        // 2. Chart.js (Tema Hijau Tua)
        const statusData = @json($statusBreakdown);
        const exceptionData = @json($exceptionBreakdown);

        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: Object.keys(statusData),
                datasets: [{
                    data: Object.values(statusData),
                    backgroundColor: ['#64748b', '#0d9488', '#059669', '#062c22', '#10b981'],
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });

        new Chart(document.getElementById('exceptionChart'), {
            type: 'bar',
            data: {
                labels: Object.keys(exceptionData).map(k => k.replace('_', ' ')),
                datasets: [{
                    label: 'Jumlah Kejadian',
                    data: Object.values(exceptionData),
                    backgroundColor: '#0b4635',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
        new Chart(document.getElementById('carrierChart'), {
            type: 'bar',
            data: { labels: Object.keys(@json($carrierBreakdown)), datasets: [{ label: 'Shipments', data: Object.values(@json($carrierBreakdown)), backgroundColor: '#0d9488', borderRadius: 8 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });
    </script>
</x-app-layout>