<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">📍 Pelacakan Kargo, Cuaca & Waktu Lokal</h1>
                <p class="text-sm text-gray-500">Pilih pengiriman untuk memantau kondisi cuaca 3 hari ke depan dan jam waktu lokal pelabuhan.</p>
            </div>

            <form method="GET" action="{{ route('tracking.index') }}" class="flex items-center gap-2">
                <select name="shipment_id" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-sm font-semibold">
                    @foreach($shipments as $sh)
                        <option value="{{ $sh->id }}" {{ $selectedShipment?->id === $sh->id ? 'selected' : '' }}>
                            {{ $sh->shipment_number }} ({{ $sh->origin->name }} → {{ $sh->destination->name }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        @if($selectedShipment)
            <!-- Kartu Cuaca & Jam Waktu Lokal (Asal vs Tujuan) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach([
                    ['title' => 'Lokasi Asal (Origin)', 'loc' => $selectedShipment->origin, 'weather' => $originWeather, 'id' => 'originClock'],
                    ['title' => 'Lokasi Tujuan (Destination)', 'loc' => $selectedShipment->destination, 'weather' => $destinationWeather, 'id' => 'destClock']
                ] as $card)
                    <div class="bg-gradient-to-br from-[#062c22] to-[#0f513e] text-white p-6 rounded-2xl shadow-md">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="text-[11px] uppercase tracking-wider text-emerald-300 font-bold">{{ $card['title'] }}</span>
                                <h3 class="text-lg font-extrabold mt-0.5">{{ $card['loc']->name }}</h3>
                                <div class="text-xs text-emerald-200/80">{{ $card['loc']->address }}</div>
                            </div>
                            @if($card['weather']['available'])
                                <div class="text-right bg-black/25 px-3 py-2 rounded-xl border border-white/10">
                                    <div class="text-[10px] text-emerald-300 uppercase">Waktu Lokal ({{ $card['weather']['timezone'] }})</div>
                                    <div id="{{ $card['id'] }}" data-tz="{{ $card['weather']['timezone'] }}" class="text-base font-mono font-bold text-white">--:--:--</div>
                                </div>
                            @endif
                        </div>

                        @if($card['weather']['available'])
                            <div class="mt-5 flex items-center gap-6 pb-4 border-b border-white/15">
                                <div class="text-4xl font-extrabold text-emerald-300">{{ $card['weather']['temperature_c'] }}°C</div>
                                <div class="text-xs space-y-1 text-emerald-100">
                                    <div>💨 Angin: <b>{{ $card['weather']['windspeed_kmh'] }} km/h</b></div>
                                    <div>💧 Kelembapan: <b>{{ $card['weather']['humidity'] }}%</b></div>
                                    <div>🌧️ Curah Hujan: <b>{{ $card['weather']['precipitation'] }} mm</b></div>
                                </div>
                            </div>

                            <!-- Prakiraan 3 Hari -->
                            <div class="mt-4">
                                <div class="text-[11px] uppercase tracking-wider text-emerald-200/80 mb-2">Prakiraan Cuaca 3 Hari</div>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach($card['weather']['forecast'] as $day)
                                        <div class="bg-white/10 rounded-xl p-2.5 text-center">
                                            <div class="text-[11px] text-emerald-200">{{ \Carbon\Carbon::parse($day['date'])->format('d M') }}</div>
                                            <div class="text-sm font-bold mt-1">{{ $day['min'] }}° / {{ $day['max'] }}°C</div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <p class="mt-4 text-sm text-amber-300">{{ $card['weather']['message'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Peta & Timeline -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                    <h3 class="text-base font-bold text-gray-900 mb-3">Peta Rute & Titik Checkpoint</h3>
                    @include('partials.route-map', ['mapId' => 'trackingMap', 'shipment' => $selectedShipment])
                </div>

                <div class="lg:col-span-5 bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-gray-900">Riwayat Perjalanan</h3>
                        <a href="{{ route('shipments.show', $selectedShipment) }}" class="text-xs font-bold text-emerald-700 hover:underline">Kelola di Detail →</a>
                    </div>
                    <div class="border-l-2 border-emerald-300 ml-3 space-y-4">
                        @forelse($selectedShipment->trackingEvents as $ev)
                            <div class="relative pl-5">
                                <span class="absolute -left-2 top-1.5 w-3.5 h-3.5 rounded-full bg-emerald-700 border-2 border-white"></span>
                                <div class="text-xs font-bold text-emerald-800">{{ $ev->status }} • {{ $ev->event_time->format('d M Y, H:i') }}</div>
                                <div class="text-sm text-gray-800 mt-0.5">{{ $ev->description }}</div>
                                @if($ev->location)
                                    <div class="text-xs text-gray-500">📍 {{ $ev->location->name }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="pl-5 text-sm text-gray-500">Belum ada riwayat tracking.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <script>
                function updateClocks() {
                    ['originClock', 'destClock'].forEach(id => {
                        const el = document.getElementById(id);
                        if (el && el.dataset.tz) {
                            try {
                                el.textContent = new Date().toLocaleTimeString('id-ID', { timeZone: el.dataset.tz });
                            } catch (e) {}
                        }
                    });
                }
                setInterval(updateClocks, 1000);
                updateClocks();

            </script>
        @endif
    </div>
</x-app-layout>