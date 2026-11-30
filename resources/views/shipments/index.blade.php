<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">📦 Manajemen Pengiriman</h1>
                <p class="text-sm text-gray-500">Kelola daftar kargo, rute perjalanan, jadwal ETA, dan konversi biaya logistik.</p>
            </div>
        </div>

        <!-- Kalkulator Kurs & Nilai Tukar Rupiah (Live API) -->
        <div class="bg-gradient-to-r from-[#062c22] to-[#0f513e] text-white p-6 rounded-2xl shadow-md"
            x-data="{
                amount: 1000,
                currency: 'USD',
                rates: {{ json_encode($exchangeRates['rates_to_idr']) }},
                get converted() {
                    return (this.amount * (this.rates[this.currency] || 1)).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                <div>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-400/20 text-emerald-200 text-xs font-semibold">
                        💱 Kalkulator Kurs Logistik • Update: {{ $exchangeRates['updated_at'] }}
                    </span>
                    <h2 class="text-lg font-bold mt-2">Konversi Mata Uang Asing ke Rupiah (IDR)</h2>
                    <p class="text-xs text-emerald-100/80 mt-0.5">Hitung estimasi biaya freight, bea masuk, dan asuransi kargo internasional.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-white/10 p-4 rounded-xl border border-white/15 backdrop-blur-sm">
                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-emerald-200 mb-1">Nominal</label>
                        <input type="number" x-model="amount" min="0" step="any"
                            class="w-full rounded-lg border-0 bg-white text-gray-900 text-sm font-bold px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-emerald-200 mb-1">Mata Uang Asal</label>
                        <select x-model="currency" class="w-full rounded-lg border-0 bg-white text-gray-900 text-sm font-bold px-3 py-2">
                            <template x-for="(rate, code) in rates" :key="code">
                                <option :value="code" x-text="code"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] uppercase tracking-wider text-emerald-200 mb-1">Hasil Konversi (IDR)</label>
                        <div class="bg-emerald-950/70 border border-emerald-400/30 rounded-lg px-3 py-2 text-sm font-extrabold text-emerald-300">
                            Rp <span x-text="converted"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Buat Pengiriman Baru (Admin & Operator) -->
        @if(in_array(Auth::user()->role, ['admin', 'operator']))
            <div x-data="{ openForm: false }" class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                <div class="flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Registrasi Pengiriman Baru</h3>
                        <p class="text-xs text-gray-500">Tambahkan data booking kargo dan inisialisasi jadwal ETA.</p>
                    </div>
                    <button @click="openForm = !openForm" class="px-4 py-2 bg-[#0b4635] hover:bg-[#062c22] text-white text-sm font-semibold rounded-xl transition">
                        <span x-text="openForm ? 'Tutup Form' : '+ Tambah Pengiriman'"></span>
                    </button>
                </div>

                <form x-show="openForm" method="POST" action="{{ route('shipments.store') }}" class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4 border-t pt-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Customer</label>
                        <select name="customer_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Perusahaan Pengiriman (Carrier)</label>
                        <select name="carrier_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                            @foreach($carriers as $carrier)
                                <option value="{{ $carrier->id }}">{{ $carrier->name }} ({{ $carrier->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Jenis Kargo</label>
                        <input type="text" name="cargo_type" placeholder="Contoh: FCL 40ft - Komoditas Ekspor" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Lokasi Asal</label>
                        <select name="origin_location_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Lokasi Tujuan</label>
                        <select name="destination_location_id" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ $loop->last ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Berat (kg)</label>
                            <input type="number" step="0.01" name="weight" value="5000" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700">Volume (m³)</label>
                            <input type="number" step="0.01" name="volume" value="25" class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Jadwal Berangkat</label>
                        <input type="datetime-local" name="expected_departure" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Estimasi Tiba (ETA)</label>
                        <input type="datetime-local" name="expected_arrival" required class="mt-1 block w-full rounded-xl border-gray-300 text-sm">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold rounded-xl transition">
                            Simpan Pengiriman
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Search & Filter -->
        <div class="bg-white p-4 rounded-2xl shadow-sm border border-stone-200/80">
            <form method="GET" action="{{ route('shipments.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Nomor Resi / Shipment..." class="rounded-xl border-gray-300 text-sm">
                <select name="status" class="rounded-xl border-gray-300 text-sm">
                    <option value="">Semua Status</option>
                    @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <select name="carrier_id" class="rounded-xl border-gray-300 text-sm">
                    <option value="">Semua Carrier</option>
                    @foreach($carriers as $c)
                        <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <select name="delayed" class="rounded-xl border-gray-300 text-sm">
                    <option value="">Semua Jadwal</option>
                    <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Terlambat Saja</option>
                    <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>Tepat Waktu</option>
                </select>
                <select name="origin_location_id" class="rounded-xl border-gray-300 text-sm"><option value="">Semua Asal</option>@foreach($locations as $l)<option value="{{ $l->id }}" {{ request('origin_location_id') == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach</select>
                <select name="destination_location_id" class="rounded-xl border-gray-300 text-sm"><option value="">Semua Tujuan</option>@foreach($locations as $l)<option value="{{ $l->id }}" {{ request('destination_location_id') == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach</select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border-gray-300 text-sm" title="Berangkat dari">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-xl border-gray-300 text-sm" title="Berangkat sampai">
                <select name="sort" class="rounded-xl border-gray-300 text-sm">@foreach(['id'=>'Terbaru','shipment_number'=>'No. Pengiriman','expected_arrival'=>'Jadwal Tiba','current_eta'=>'ETA'] as $k=>$v)<option value="{{ $k }}" {{ request('sort') === $k ? 'selected' : '' }}>Urut: {{ $v }}</option>@endforeach</select>
                <select name="dir" class="rounded-xl border-gray-300 text-sm"><option value="desc">Menurun</option><option value="asc" {{ request('dir') === 'asc' ? 'selected' : '' }}>Menaik</option></select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-[#0b4635] text-white text-sm font-semibold rounded-xl hover:bg-[#062c22]">Filter</button>
                    <a href="{{ route('shipments.index') }}" class="px-3 py-2 bg-stone-100 text-gray-700 text-sm rounded-xl hover:bg-stone-200">Reset</a>
                </div>
            </form>
        </div>

        <!-- Tabel Pengiriman -->
        <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-stone-200/80">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-stone-50">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">No. Pengiriman</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Rute Asal → Tujuan</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Carrier</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                            <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">ETA Terkini</th>
                            <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white">
                        @forelse($shipments as $shipment)
                            <tr class="hover:bg-emerald-50/40 transition">
                                <td class="px-6 py-4">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="font-bold text-emerald-800 hover:underline">
                                        {{ $shipment->shipment_number }}
                                    </a>
                                    <div class="text-xs text-gray-500">{{ $shipment->cargo_type }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-gray-800">{{ $shipment->origin->name }}</div>
                                    <div class="text-xs text-gray-500">→ {{ $shipment->destination->name }}</div>
                                </td>
                                <td class="px-6 py-4 text-gray-700">{{ $shipment->carrier->name }}</td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                                        {{ $shipment->current_status }}
                                    </span>
                                    @if($shipment->is_delayed)
                                        <span class="ml-1 px-2 py-0.5 text-xs font-bold rounded-full bg-rose-100 text-rose-800">
                                            TERLAMBAT ({{ $shipment->delay_severity }})
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-700">{{ $shipment->current_eta?->format('d M Y, H:i') }}</td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 hover:bg-emerald-100 font-semibold text-xs">
                                        Detail & Lacak →
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">Belum ada data pengiriman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t">{{ $shipments->links() }}</div>
        </div>
    </div>
</x-app-layout>